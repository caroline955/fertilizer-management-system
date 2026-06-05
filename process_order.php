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

    $stmtPrice = $pdo->prepare("SELECT ProductName, BasePrice FROM Products WHERE ProductID = :product AND IsDeleted = 0");
    $stmtPrice->execute([':product' => $productId]);
    $product = $stmtPrice->fetch();
    if (!$product) throw new Exception('Sản phẩm không tồn tại hoặc đã bị ẩn.');

    $unitPrice = (float)$product['BasePrice'];
    $lineTotal = $unitPrice * $quantity;

    // Credit validation: current debt + new order must not exceed MaxLimit when limit exists.
    if (table_exists('CreditLimits')) {
        $creditStmt = $pdo->prepare("SELECT MaxLimit FROM CreditLimits WHERE CustomerID = :customer AND IsDeleted = 0 FOR UPDATE");
        $creditStmt->execute([':customer' => $customerId]);
        $maxLimit = $creditStmt->fetchColumn();
        if ($maxLimit !== false && (float)$maxLimit > 0) {
            $debtStmt = $pdo->prepare("SELECT COALESCE(SUM(i.TotalAmount),0) - COALESCE((SELECT SUM(p.AmountPaid) FROM Payments p JOIN Invoices pi ON pi.InvoiceID = p.InvoiceID JOIN Orders po ON po.OrderID = pi.OrderID WHERE po.CustomerID = :customer2 AND pi.IsDeleted = 0), 0)
                                      FROM Invoices i JOIN Orders o ON o.OrderID = i.OrderID
                                      WHERE o.CustomerID = :customer AND i.IsDeleted = 0");
            $debtStmt->execute([':customer' => $customerId, ':customer2' => $customerId]);
            $currentDebt = (float)$debtStmt->fetchColumn();
            if ($currentDebt + $lineTotal > (float)$maxLimit) {
                throw new Exception('Vượt hạn mức tín dụng. Current debt + new order > MaxLimit.');
            }
        }
    }

    // Inventory validation and allocation: choose warehouse with highest available stock.
    $inventoryItemId = null;
    if (table_exists('InventoryItems')) {
        $stockStmt = $pdo->prepare("SELECT ItemID, Quantity FROM InventoryItems WHERE ProductID = :product AND IsDeleted = 0 ORDER BY Quantity DESC LIMIT 1 FOR UPDATE");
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

    $stmtDetail = $pdo->prepare("INSERT INTO OrderDetails
        (OrderID, ProductID, Quantity, UnitPrice, IsDeleted, CreatedAt, UpdatedAt)
        VALUES (:order_id, :product_id, :quantity, :unit_price, 0, NOW(), NOW())");
    $stmtDetail->execute([
        ':order_id' => $newOrderId,
        ':product_id' => $productId,
        ':quantity' => $quantity,
        ':unit_price' => $unitPrice,
    ]);
    $newOrderDetailId = (int)$pdo->lastInsertId();

    if ($inventoryItemId) {
        $pdo->prepare("UPDATE InventoryItems SET Quantity = Quantity - :qty, UpdatedAt = NOW() WHERE ItemID = :item")
            ->execute([':qty' => $quantity, ':item' => $inventoryItemId]);

        if (table_exists('InventoryTransactions')) {
            $typeId = safe_one("SELECT TransactionTypeID FROM InventoryTransactionTypes WHERE IsDeleted = 0 AND (LOWER(TypeName) LIKE '%out%' OR TypeName LIKE '%Xuất%' OR TypeName LIKE '%xuat%') ORDER BY TransactionTypeID LIMIT 1", [], null);
            $pdo->prepare("INSERT INTO InventoryTransactions (ItemID, TransactionTypeID, QuantityChange, Reason, CreatedAt)
                           VALUES (:item, :type_id, :change_qty, :reason, NOW())")
                ->execute([
                    ':item' => $inventoryItemId,
                    ':type_id' => $typeId,
                    ':change_qty' => -$quantity,
                    ':reason' => 'Auto stock out for Order #' . $newOrderId,
                ]);
        }

        if (table_exists('OrderFulfillments')) {
            $warehouseId = safe_one("SELECT WarehouseID FROM InventoryItems WHERE ItemID = :item", [':item' => $inventoryItemId], null);
            if ($warehouseId) {
                $pdo->prepare("INSERT INTO OrderFulfillments (OrderDetailID, WarehouseID, QuantityAllocated, CreatedAt)
                               VALUES (:detail, :warehouse, :qty, NOW())")
                    ->execute([':detail' => $newOrderDetailId, ':warehouse' => $warehouseId, ':qty' => $quantity]);
            }
        }
    }

    if (table_exists('Invoices')) {
        $invoiceStatusId = null;
        if (table_exists('InvoiceStatuses')) {
            $invoiceStatusId = safe_one("SELECT InvoiceStatusID FROM InvoiceStatuses WHERE IsDeleted = 0 ORDER BY InvoiceStatusID LIMIT 1", [], null);
        }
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
    if ($pdo->inTransaction()) $pdo->rollBack();
    die('LỖI TRANSACTION: Đã rollback toàn bộ thao tác. Chi tiết: ' . h($e->getMessage()));
}
