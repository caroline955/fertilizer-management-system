<?php
require_once __DIR__ . '/connect.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: inventory.php');
    exit;
}
if (!$pdo) die('Không thể kết nối database.');

$itemId = (int)($_POST['item_id'] ?? 0);
$type = strtoupper(trim($_POST['transaction_type'] ?? 'IN'));
$quantity = max(1, (int)($_POST['quantity_change'] ?? 1));
$change = $type === 'OUT' ? -$quantity : $quantity;
$reason = trim($_POST['reason'] ?? 'Manual stock transaction');

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT Quantity FROM InventoryItems WHERE ItemID = :id AND IsDeleted = 0 FOR UPDATE");
    $stmt->execute([':id' => $itemId]);
    $current = $stmt->fetchColumn();
    if ($current === false) throw new Exception('Không tìm thấy mã tồn kho.');

    $newQty = (int)$current + $change;
    if ($newQty < 0) throw new Exception('Không đủ tồn kho để xuất.');

    $pdo->prepare("UPDATE InventoryItems SET Quantity = :qty, UpdatedAt = NOW() WHERE ItemID = :id")
        ->execute([':qty' => $newQty, ':id' => $itemId]);

    $typeId = null;
    if (table_exists('InventoryTransactionTypes')) {
        if ($type === 'OUT') {
            $typeId = safe_one("SELECT TransactionTypeID FROM InventoryTransactionTypes WHERE IsDeleted = 0 AND (LOWER(TypeName) LIKE '%out%' OR TypeName LIKE '%Xuất%' OR TypeName LIKE '%xuat%') ORDER BY TransactionTypeID LIMIT 1", [], null);
        } else {
            $typeId = safe_one("SELECT TransactionTypeID FROM InventoryTransactionTypes WHERE IsDeleted = 0 AND (LOWER(TypeName) LIKE '%in%' OR TypeName LIKE '%Nhập%' OR TypeName LIKE '%nhap%') ORDER BY TransactionTypeID LIMIT 1", [], null);
        }
    }

    $pdo->prepare("INSERT INTO InventoryTransactions (ItemID, TransactionTypeID, QuantityChange, Reason, CreatedAt)
        VALUES (:item, :type_id, :change_qty, :reason, NOW())")
        ->execute([':item' => $itemId, ':type_id' => $typeId, ':change_qty' => $change, ':reason' => $reason]);

    if (table_exists('AuditTrails')) {
        $pdo->prepare("INSERT INTO AuditTrails (UserID, TableName, Action, OldData, NewData, CreatedAt)
                       VALUES (NULL, 'InventoryItems', 'UPDATE_STOCK', :old_data, :new_data, NOW())")
            ->execute([
                ':old_data' => json_encode(['ItemID' => $itemId, 'Quantity' => (int)$current], JSON_UNESCAPED_UNICODE),
                ':new_data' => json_encode(['ItemID' => $itemId, 'Quantity' => $newQty, 'Change' => $change], JSON_UNESCAPED_UNICODE),
            ]);
    }

    $pdo->commit();
    header('Location: inventory.php?msg=success&status=alert');
    exit;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    die('LỖI TRANSACTION KHO: ' . h($e->getMessage()));
}
