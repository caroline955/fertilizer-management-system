<?php
require_once __DIR__ . '/connect.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: orders.php');
    exit;
}
if (!$pdo) die('Không thể kết nối database.');

$customerId = (int)($_POST['customer_id'] ?? 0);
$saleRepId = (int)($_POST['salerep_id'] ?? 0);
$orderStatusId = (int)($_POST['order_status_id'] ?? 0);
$paymentStatusId = (int)($_POST['payment_status_id'] ?? 0);
$productId = (int)($_POST['product_id'] ?? 0);
$quantity = max(1, (int)($_POST['quantity'] ?? 1));

try {
    $pdo->beginTransaction();

    if (!table_exists('Products')) throw new Exception('Không tìm thấy bảng Products.');
    $productIsDel = column_exists('Products', 'IsDeleted') ? 'AND COALESCE(p.IsDeleted,0)=0' : '';
    $priceExpr = product_price_expression('p');
    $stmtPrice = $pdo->prepare("SELECT p.ProductID, p.ProductName, $priceExpr AS UnitPrice FROM Products p WHERE p.ProductID = :product $productIsDel");
    $stmtPrice->execute([':product' => $productId]);
    $product = $stmtPrice->fetch();
    if (!$product) throw new Exception('Sản phẩm không tồn tại hoặc đã bị ẩn.');

    $unitPrice = (float)($product['UnitPrice'] ?? 0);
    $lineTotal = $unitPrice * $quantity;

    // Credit validation: use whatever credit-limit column exists. If no credit column, skip validation.
    $creditCol = table_exists('CreditLimits') ? first_existing_column('CreditLimits', ['MaxLimit', 'CreditLimit', 'CreditLimitAmount', 'LimitAmount', 'Amount', 'MaxCredit'], null) : null;
    $creditCustomerCol = table_exists('CreditLimits') ? first_existing_column('CreditLimits', ['CustomerID', 'CustomerId'], 'CustomerID') : null;
    if ($creditCol && $creditCustomerCol) {
        $creditDel = column_exists('CreditLimits', 'IsDeleted') ? 'AND COALESCE(IsDeleted,0)=0' : '';
        $creditStmt = $pdo->prepare("SELECT `$creditCol` FROM CreditLimits WHERE `$creditCustomerCol` = :customer $creditDel LIMIT 1 FOR UPDATE");
        $creditStmt->execute([':customer' => $customerId]);
        $maxLimit = $creditStmt->fetchColumn();
        if ($maxLimit !== false && (float)$maxLimit > 0 && table_exists('Invoices') && table_exists('Payments')) {
            $invoiceTotalCol = first_existing_column('Invoices', ['TotalAmount', 'InvoiceTotal', 'Amount'], null);
            $paymentAmountCol = first_existing_column('Payments', ['AmountPaid', 'PaymentAmount', 'Amount', 'PaidAmount'], null);
            if ($invoiceTotalCol) {
                $invoiceDel = column_exists('Invoices', 'IsDeleted') ? 'AND COALESCE(i.IsDeleted,0)=0' : '';
                $orderDel = column_exists('Orders', 'IsDeleted') ? 'AND COALESCE(o.IsDeleted,0)=0' : '';
                $invoiceAmount = (float)safe_one("SELECT COALESCE(SUM(i.`$invoiceTotalCol`),0) FROM Invoices i JOIN Orders o ON o.OrderID = i.OrderID WHERE o.CustomerID = :customer $invoiceDel $orderDel", [':customer' => $customerId], 0);
                $paidAmount = 0.0;
                if ($paymentAmountCol) {
                    $paidAmount = (float)safe_one("SELECT COALESCE(SUM(p.`$paymentAmountCol`),0) FROM Payments p JOIN Invoices i ON i.InvoiceID = p.InvoiceID JOIN Orders o ON o.OrderID = i.OrderID WHERE o.CustomerID = :customer $invoiceDel $orderDel", [':customer' => $customerId], 0);
                }
                $currentDebt = max(0, $invoiceAmount - $paidAmount);
                if ($currentDebt + $lineTotal > (float)$maxLimit) {
                    throw new Exception('Vượt hạn mức tín dụng. Current debt + new order > credit limit.');
                }
            }
        }
    }

    // Inventory validation and allocation: choose warehouse with highest available stock.
    $inventoryItemId = null;
    $itemIdCol = table_exists('InventoryItems') ? first_existing_column('InventoryItems', ['ItemID', 'InventoryID', 'InventoryItemID'], null) : null;
    if ($itemIdCol && table_exists('InventoryItems')) {
        $invDel = column_exists('InventoryItems', 'IsDeleted') ? 'AND COALESCE(IsDeleted,0)=0' : '';
        $stockStmt = $pdo->prepare("SELECT `$itemIdCol` AS ItemID, Quantity FROM InventoryItems WHERE ProductID = :product $invDel ORDER BY Quantity DESC LIMIT 1 FOR UPDATE");
        $stockStmt->execute([':product' => $productId]);
        $stock = $stockStmt->fetch();
        if ($stock) {
            if ((int)$stock['Quantity'] < $quantity) {
                throw new Exception('Không đủ tồn kho để tạo đơn. Tồn hiện tại: ' . (int)$stock['Quantity']);
            }
            $inventoryItemId = (int)$stock['ItemID'];
        }
    }

    $stmtOrder = $pdo->prepare("INSERT INTO Orders
        (CustomerID, SaleRepID, PaymentStatusID, OrderStatusID, OrderDate, IsDeleted, CreatedAt, UpdatedAt)
        VALUES (:customer, :sale_rep, :payment_status, :order_status, NOW(), 0, NOW(), NOW())");
    $stmtOrder->execute([
        ':customer' => $customerId,
        ':sale_rep' => $saleRepId ?: null,
        ':payment_status' => $paymentStatusId ?: null,
        ':order_status' => $orderStatusId ?: null,
    ]);
    $newOrderId = (int)$pdo->lastInsertId();

    $detailPriceCol = first_existing_column('OrderDetails', ['UnitPrice', 'Price'], 'UnitPrice');
    $stmtDetail = $pdo->prepare("INSERT INTO OrderDetails
        (OrderID, ProductID, Quantity, `$detailPriceCol`, IsDeleted, CreatedAt, UpdatedAt)
        VALUES (:order_id, :product_id, :quantity, :unit_price, 0, NOW(), NOW())");
    $stmtDetail->execute([
        ':order_id' => $newOrderId,
        ':product_id' => $productId,
        ':quantity' => $quantity,
        ':unit_price' => $unitPrice,
    ]);
    $newOrderDetailId = (int)$pdo->lastInsertId();

    if ($inventoryItemId && $itemIdCol) {
        $pdo->prepare("UPDATE InventoryItems SET Quantity = Quantity - :qty, UpdatedAt = NOW() WHERE `$itemIdCol` = :item")
            ->execute([':qty' => $quantity, ':item' => $inventoryItemId]);

        if (table_exists('InventoryTransactions')) {
            $typeId = table_exists('InventoryTransactionTypes') ? safe_one("SELECT TransactionTypeID FROM InventoryTransactionTypes WHERE " . (column_exists('InventoryTransactionTypes','IsDeleted') ? "COALESCE(IsDeleted,0)=0 AND" : "") . " (LOWER(TypeName) LIKE '%out%' OR TypeName LIKE '%Xuất%' OR TypeName LIKE '%xuat%') ORDER BY TransactionTypeID LIMIT 1", [], null) : null;
            $pdo->prepare("INSERT INTO InventoryTransactions (ItemID, TransactionTypeID, QuantityChange, Reason, CreatedAt)
                           VALUES (:item, :type_id, :change_qty, :reason, NOW())")
                ->execute([
                    ':item' => $inventoryItemId,
                    ':type_id' => $typeId,
                    ':change_qty' => -$quantity,
                    ':reason' => 'Auto stock out for Order #' . $newOrderId,
                ]);
        }

        if (table_exists('OrderFulfillments') && column_exists('InventoryItems', 'WarehouseID')) {
            $warehouseId = safe_one("SELECT WarehouseID FROM InventoryItems WHERE `$itemIdCol` = :item", [':item' => $inventoryItemId], null);
            if ($warehouseId) {
                $pdo->prepare("INSERT INTO OrderFulfillments (OrderDetailID, WarehouseID, QuantityAllocated, CreatedAt)
                               VALUES (:detail, :warehouse, :qty, NOW())")
                    ->execute([':detail' => $newOrderDetailId, ':warehouse' => $warehouseId, ':qty' => $quantity]);
            }
        }
    }

    if (table_exists('Invoices')) {
        $invoiceStatusId = table_exists('InvoiceStatuses') ? safe_one("SELECT InvoiceStatusID FROM InvoiceStatuses WHERE " . (column_exists('InvoiceStatuses','IsDeleted') ? "COALESCE(IsDeleted,0)=0" : "1=1") . " ORDER BY InvoiceStatusID LIMIT 1", [], null) : null;
        $pdo->prepare("INSERT INTO Invoices (OrderID, InvoiceStatusID, TotalAmount, IssuedAt, IsDeleted, CreatedAt, UpdatedAt)
                       VALUES (:order_id, :invoice_status_id, :total_amount, NOW(), 0, NOW(), NOW())")
            ->execute([':order_id' => $newOrderId, ':invoice_status_id' => $invoiceStatusId, ':total_amount' => $lineTotal]);
    }

    if (table_exists('AuditTrails')) {
        $pdo->prepare("INSERT INTO AuditTrails (UserID, TableName, Action, OldData, NewData, CreatedAt)
                       VALUES (:user_id, 'Orders', 'INSERT', NULL, :new_data, NOW())")
            ->execute([
                ':user_id' => $saleRepId ?: null,
                ':new_data' => json_encode(['OrderID' => $newOrderId, 'ProductID' => $productId, 'Quantity' => $quantity, 'Total' => $lineTotal], JSON_UNESCAPED_UNICODE),
            ]);
    }

    $pdo->commit();
    header('Location: orders.php?msg=success&newid=' . $newOrderId);
    exit;
} catch (Throwable $e) {
    if ($pdo && $pdo->inTransaction()) $pdo->rollBack();
    die('LỖI TRANSACTION: Đã rollback toàn bộ thao tác. Chi tiết: ' . h($e->getMessage()));
}
