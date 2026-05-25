<?php
require_once __DIR__ . '/connect.php';

$sql = "SELECT * FROM Customers LIMIT 10";
$customers = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Test Database</title>
</head>
<body>
    <h2>Danh sách khách hàng</h2>
    <p>Số khách hàng lấy được: <?= count($customers) ?></p>

    <table border="1" cellpadding="8">
        <tr>
            <th>ID</th>
            <th>Tên khách hàng</th>
            <th>SĐT</th>
            <th>Địa chỉ</th>
        </tr>

        <?php foreach ($customers as $c): ?>
            <tr>
                <td><?= $c['CustomerID'] ?></td>
                <td><?= htmlspecialchars($c['CustomerName']) ?></td>
                <td><?= htmlspecialchars($c['Phone']) ?></td>
                <td><?= htmlspecialchars($c['Address']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
</body>
</html>