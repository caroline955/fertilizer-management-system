<?php
require_once __DIR__ . '/connect.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: customers.php');
    exit();
}

$name = trim($_POST['customer_name'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$address = trim($_POST['address'] ?? '');
$creditLimit = (float)($_POST['credit_limit'] ?? 0);

if ($name === '') {
    die('Customer name is required.');
}

try {
    if (!$pdo) {
        throw new Exception('Database connection failed.');
    }
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("INSERT INTO Customers (CustomerName, Phone, Address, IsDeleted, CreatedAt, UpdatedAt)
                           VALUES (:name, :phone, :address, 0, NOW(), NOW())");
    $stmt->execute([
        ':name' => $name,
        ':phone' => $phone !== '' ? $phone : null,
        ':address' => $address !== '' ? $address : null,
    ]);
    $customerId = (int)$pdo->lastInsertId();

    if (table_exists('CreditLimits')) {
        $stmtCredit = $pdo->prepare("INSERT INTO CreditLimits (CustomerID, MaxLimit, IsDeleted, CreatedAt, UpdatedAt)
                                    VALUES (:customer_id, :max_limit, 0, NOW(), NOW())
                                    ON DUPLICATE KEY UPDATE MaxLimit = VALUES(MaxLimit), IsDeleted = 0, UpdatedAt = NOW()");
        $stmtCredit->execute([
            ':customer_id' => $customerId,
            ':max_limit' => $creditLimit,
        ]);
    }

    $pdo->commit();
    header('Location: customers.php?msg=created');
    exit();
} catch (Throwable $e) {
    if ($pdo && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    die('LỖI LƯU KHÁCH HÀNG: ' . h($e->getMessage()));
}
