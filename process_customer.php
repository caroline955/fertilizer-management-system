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

if ($name === '') die('Customer name is required.');

try {
    if (!$pdo) throw new Exception('Database connection failed.');
    if (!table_exists('Customers')) throw new Exception('Không tìm thấy bảng Customers.');

    $pdo->beginTransaction();

    $nameCol = first_existing_column('Customers', ['CustomerName', 'Name', 'FullName'], null);
    if (!$nameCol) throw new Exception('Bảng Customers không có cột tên khách hàng.');
    $phoneCol = first_existing_column('Customers', ['Phone', 'PhoneNumber', 'ContactPhone'], null);
    $addressCol = first_existing_column('Customers', ['Address', 'CustomerAddress'], null);

    $columns = ["`$nameCol`"];
    $placeholders = [':name'];
    $params = [':name' => $name];

    if ($phoneCol) { $columns[] = "`$phoneCol`"; $placeholders[] = ':phone'; $params[':phone'] = $phone !== '' ? $phone : null; }
    if ($addressCol) { $columns[] = "`$addressCol`"; $placeholders[] = ':address'; $params[':address'] = $address !== '' ? $address : null; }
    if (column_exists('Customers', 'IsDeleted')) { $columns[] = '`IsDeleted`'; $placeholders[] = '0'; }
    if (column_exists('Customers', 'CreatedAt')) { $columns[] = '`CreatedAt`'; $placeholders[] = 'NOW()'; }
    if (column_exists('Customers', 'UpdatedAt')) { $columns[] = '`UpdatedAt`'; $placeholders[] = 'NOW()'; }

    $sql = 'INSERT INTO Customers (' . implode(', ', $columns) . ') VALUES (' . implode(', ', $placeholders) . ')';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $customerId = (int)$pdo->lastInsertId();

    if (table_exists('CreditLimits')) {
        $creditCol = first_existing_column('CreditLimits', ['MaxLimit', 'CreditLimit', 'CreditLimitAmount', 'LimitAmount', 'Amount', 'MaxCredit'], null);
        $creditCustomerCol = first_existing_column('CreditLimits', ['CustomerID', 'CustomerId'], 'CustomerID');
        if ($creditCol && $creditCustomerCol && column_exists('CreditLimits', $creditCustomerCol)) {
            $cols = ["`$creditCustomerCol`", "`$creditCol`"];
            $vals = [':customer_id', ':credit_limit'];
            $creditParams = [':customer_id' => $customerId, ':credit_limit' => $creditLimit];
            $updates = ["`$creditCol` = VALUES(`$creditCol`)"];

            if (column_exists('CreditLimits', 'IsDeleted')) { $cols[] = '`IsDeleted`'; $vals[] = '0'; $updates[] = '`IsDeleted` = 0'; }
            if (column_exists('CreditLimits', 'CreatedAt')) { $cols[] = '`CreatedAt`'; $vals[] = 'NOW()'; }
            if (column_exists('CreditLimits', 'UpdatedAt')) { $cols[] = '`UpdatedAt`'; $vals[] = 'NOW()'; $updates[] = '`UpdatedAt` = NOW()'; }

            $sqlCredit = 'INSERT INTO CreditLimits (' . implode(', ', $cols) . ') VALUES (' . implode(', ', $vals) . ') '
                       . 'ON DUPLICATE KEY UPDATE ' . implode(', ', $updates);
            $pdo->prepare($sqlCredit)->execute($creditParams);
        }
    }

    $pdo->commit();
    header('Location: customers.php?msg=created');
    exit();
} catch (Throwable $e) {
    if ($pdo && $pdo->inTransaction()) $pdo->rollBack();
    die('LỖI LƯU KHÁCH HÀNG: ' . h($e->getMessage()));
}
