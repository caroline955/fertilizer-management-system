<?php
require_once __DIR__ . '/connect.php';

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: inventory.php");
    exit();
}

$item_id = intval($_POST['item_id']);
$quantity_change = intval($_POST['quantity_change']);
$transaction_type = $_POST['transaction_type'];
$reason = $_POST['reason'] ?? '';

if ($quantity_change <= 0) {
    die("Số lượng phải lớn hơn 0.");
}

try {
    $pdo->beginTransaction();

    // Lấy tồn kho hiện tại
    $stmt = $pdo->prepare("SELECT Quantity FROM InventoryItems WHERE ItemID = ? AND IsDeleted = 0");
    $stmt->execute([$item_id]);
    $current_quantity = $stmt->fetchColumn();

    if ($current_quantity === false) {
        throw new Exception("Không tìm thấy mã tồn kho.");
    }

    // Nếu xuất kho thì đổi số lượng thành âm
    if ($transaction_type === 'OUT') {
        if ($current_quantity < $quantity_change) {
            throw new Exception("Không đủ hàng để xuất kho.");
        }

        $final_change = -$quantity_change;
        $type_id = 2;
    } else {
        $final_change = $quantity_change;
        $type_id = 1;
    }

    // Cập nhật tồn kho
    $stmt_update = $pdo->prepare("
        UPDATE InventoryItems 
        SET Quantity = Quantity + ?, UpdatedAt = NOW()
        WHERE ItemID = ?
    ");
    $stmt_update->execute([$final_change, $item_id]);

    // Ghi lịch sử giao dịch kho
    $stmt_log = $pdo->prepare("
        INSERT INTO InventoryTransactions 
        (ItemID, TransactionTypeID, QuantityChange, Reason, CreatedAt)
        VALUES (?, ?, ?, ?, NOW())
    ");
    $stmt_log->execute([$item_id, $type_id, $final_change, $reason]);

    $pdo->commit();

    header("Location: inventory.php?msg=success");
    exit();

} catch (Exception $e) {
    $pdo->rollBack();
    die("Lỗi xử lý tồn kho: " . $e->getMessage());
}
?>