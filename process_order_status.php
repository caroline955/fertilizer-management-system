<?php
require_once __DIR__ . '/connect.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: orders.php');
    exit;
}
if (!$pdo) die('Không thể kết nối database.');

$orderId = (int)($_POST['order_id'] ?? 0);
$newStatusId = (int)($_POST['order_status_id'] ?? 0);

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT OrderStatusID FROM Orders WHERE OrderID = :id AND IsDeleted = 0 FOR UPDATE");
    $stmt->execute([':id' => $orderId]);
    $oldStatusId = $stmt->fetchColumn();
    if ($oldStatusId === false) throw new Exception('Không tìm thấy đơn hàng.');

    $pdo->prepare("UPDATE Orders SET OrderStatusID = :status, UpdatedAt = NOW() WHERE OrderID = :id")
        ->execute([':status' => $newStatusId ?: null, ':id' => $orderId]);

    if (table_exists('AuditTrails')) {
        $pdo->prepare("INSERT INTO AuditTrails (UserID, TableName, Action, OldData, NewData, CreatedAt)
                       VALUES (NULL, 'Orders', 'UPDATE_STATUS', :old_data, :new_data, NOW())")
            ->execute([
                ':old_data' => json_encode(['OrderID' => $orderId, 'OldStatusID' => $oldStatusId], JSON_UNESCAPED_UNICODE),
                ':new_data' => json_encode(['OrderID' => $orderId, 'NewStatusID' => $newStatusId], JSON_UNESCAPED_UNICODE),
            ]);
    }

    $pdo->commit();
    header('Location: orders.php?msg=status_updated');
    exit;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    die('LỖI CẬP NHẬT TRẠNG THÁI: ' . h($e->getMessage()));
}
