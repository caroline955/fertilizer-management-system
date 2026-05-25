<?php
require_once __DIR__ . '/connect.php';

function getValue(PDO $pdo, string $sql, $default = 0) {
    try {
        $value = $pdo->query($sql)->fetchColumn();
        return $value === false || $value === null ? $default : $value;
    } catch (Exception $e) {
        return $default;
    }
}

function moneyVnd($amount): string {
    $amount = (float)$amount;
    if ($amount >= 1000000000) {
        return number_format($amount / 1000000000, 1, ',', '.') . ' Tỷ';
    }
    if ($amount >= 1000000) {
        return number_format($amount / 1000000, 1, ',', '.') . ' Triệu';
    }
    return number_format($amount, 0, ',', '.') . ' đ';
}

$totalOrders = getValue($pdo, "SELECT COUNT(*) FROM Orders WHERE IsDeleted = 0");

$totalRevenue = getValue($pdo, "SELECT COALESCE(SUM(TotalAmount), 0) FROM Invoices WHERE IsDeleted = 0");
if ((float)$totalRevenue == 0) {
    $totalRevenue = getValue($pdo, "
        SELECT COALESCE(SUM(od.Quantity * od.UnitPrice), 0)
        FROM OrderDetails od
        JOIN Orders o ON od.OrderID = o.OrderID
        WHERE od.IsDeleted = 0 AND o.IsDeleted = 0
    ");
}

$lowStockCount = getValue($pdo, "
    SELECT COUNT(*)
    FROM InventoryItems ii
    JOIN Products p ON ii.ProductID = p.ProductID
    WHERE ii.IsDeleted = 0
      AND p.IsDeleted = 0
      AND ii.Quantity <= ii.MinStockLevel
");

$activeShipments = getValue($pdo, "
    SELECT COUNT(*)
    FROM VehicleAssignments
    WHERE IsDeleted = 0
");

$recentOrders = [];
try {
    $recentOrders = $pdo->query("
        SELECT
            o.OrderID,
            o.OrderDate,
            c.CustomerName,
            ps.StatusName AS PaymentStatus,
            os.StatusName AS OrderStatus,
            COALESCE(
                i.TotalAmount,
                (SELECT SUM(od.Quantity * od.UnitPrice)
                 FROM OrderDetails od
                 WHERE od.OrderID = o.OrderID AND od.IsDeleted = 0),
                0
            ) AS TotalAmount
        FROM Orders o
        JOIN Customers c ON o.CustomerID = c.CustomerID
        LEFT JOIN PaymentStatuses ps ON o.PaymentStatusID = ps.PaymentStatusID
        LEFT JOIN OrderStatuses os ON o.OrderStatusID = os.OrderStatusID
        LEFT JOIN Invoices i ON o.OrderID = i.OrderID AND i.IsDeleted = 0
        WHERE o.IsDeleted = 0
        ORDER BY o.OrderDate DESC
        LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $recentOrders = [];
}

$stockAlerts = [];
try {
    $stockAlerts = $pdo->query("
        SELECT
            p.ProductName,
            w.WarehouseName,
            ii.Quantity,
            ii.MinStockLevel
        FROM InventoryItems ii
        JOIN Products p ON ii.ProductID = p.ProductID
        JOIN Warehouses w ON ii.WarehouseID = w.WarehouseID
        WHERE ii.IsDeleted = 0
          AND p.IsDeleted = 0
          AND w.IsDeleted = 0
          AND ii.Quantity <= ii.MinStockLevel
        ORDER BY ii.Quantity ASC
        LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $stockAlerts = [];
}

$latestLogs = [];
try {
    $latestLogs = $pdo->query("
        SELECT LogID, UserID, DeviceID, CreatedAt
        FROM MobileAccessLogs
        ORDER BY CreatedAt DESC
        LIMIT 3
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $latestLogs = [];
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PVCFC DMS - Bảng Điều Khiển</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/app.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f4f6f9; }
        .sidebar { min-height: 100vh; background-color: #343a40; }
        .sidebar a { color: #c2c7d0; text-decoration: none; padding: 10px 15px; display: block; border-radius: 5px; margin-bottom: 2px;}
        .sidebar a:hover, .sidebar a.active { background-color: #007bff; color: white; }
        .sidebar-heading { color: #6c757d; font-size: 0.8rem; text-transform: uppercase; padding: 10px 15px; margin-top: 10px;}
        .card-box { border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); border: none; }
        .icon-box { font-size: 2.5rem; opacity: 0.3; position: absolute; right: 20px; top: 20px; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm px-4">
    <a class="navbar-brand fw-bold text-primary" href="dashboard.php">
        <i class="fas fa-leaf text-success"></i> PVCFC DMS
    </a>
    <div class="ms-auto d-flex align-items-center">
        <span class="badge bg-danger rounded-pill me-3"><?= $lowStockCount ?> cảnh báo</span>
        <span class="ms-2">Admin Cà Mau</span>
    </div>
</nav>

<div class="container-fluid">
    <div class="row">
        <nav class="col-md-2 d-none d-md-block sidebar py-3">
            <div class="position-sticky">
                <ul class="nav flex-column">
                    <li><a href="dashboard.php" class="active"><i class="fas fa-tachometer-alt me-2"></i> Tổng Quan</a></li>
                    <div class="sidebar-heading">1. Hệ thống & Phân quyền</div>
                    <li><a href="#"><i class="fas fa-users-cog me-2"></i> Người dùng & Vai trò</a></li>
                    <li><a href="#"><i class="fas fa-history me-2"></i> Lịch sử truy cập</a></li>
                    <div class="sidebar-heading">2. Khách hàng & Tài chính</div>
                    <li><a href="test_dtb.php"><i class="fas fa-handshake me-2"></i> Đại lý / Khách hàng</a></li>
                    <li><a href="#"><i class="fas fa-file-invoice-dollar me-2"></i> Hóa đơn & Thanh toán</a></li>
                    <div class="sidebar-heading">3. Bán hàng & Đơn hàng</div>
                    <li><a href="orders.php"><i class="fas fa-shopping-cart me-2"></i> Quản lý Đơn hàng</a></li>
                    <div class="sidebar-heading">4. Sản phẩm & Tồn kho</div>
                    <li><a href="inventory.php"><i class="fas fa-boxes me-2"></i> Kho bãi & Tồn kho</a></li>
                </ul>
            </div>
        </nav>

        <main class="col-md-10 ms-sm-auto px-md-4 py-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-2 mb-4 border-bottom">
                <h1 class="h3">Bảng Điều Khiển (Dashboard)</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="orders.php" class="btn btn-sm btn-outline-primary me-2"><i class="fas fa-list"></i> Xem đơn hàng</a>
                    <a href="inventory.php" class="btn btn-sm btn-outline-success"><i class="fas fa-boxes"></i> Xem tồn kho</a>
                </div>
            </div>

            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card card-box bg-primary text-white p-3 position-relative">
                        <h5>Đơn Hàng</h5>
                        <h2 class="mb-0"><?= number_format($totalOrders) ?></h2>
                        <i class="fas fa-shopping-cart icon-box"></i>
                        <small class="mt-2 d-block">Dữ liệu từ bảng <b>Orders</b></small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card card-box bg-success text-white p-3 position-relative">
                        <h5>Doanh Thu</h5>
                        <h2 class="mb-0"><?= moneyVnd($totalRevenue) ?></h2>
                        <i class="fas fa-chart-line icon-box"></i>
                        <small class="mt-2 d-block">Từ <b>Invoices</b> / <b>OrderDetails</b></small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card card-box bg-warning text-dark p-3 position-relative">
                        <h5>Cảnh Báo Tồn Kho</h5>
                        <h2 class="mb-0"><?= number_format($lowStockCount) ?> SKUs</h2>
                        <i class="fas fa-boxes icon-box text-dark"></i>
                        <small class="mt-2 d-block">Bảng <b>InventoryItems</b></small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card card-box bg-danger text-white p-3 position-relative">
                        <h5>Chuyến Xe</h5>
                        <h2 class="mb-0"><?= number_format($activeShipments) ?></h2>
                        <i class="fas fa-truck-moving icon-box"></i>
                        <small class="mt-2 d-block">Bảng <b>VehicleAssignments</b></small>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-8">
                    <div class="card card-box">
                        <div class="card-header bg-white fw-bold d-flex justify-content-between align-items-center">
                            <span>Đơn hàng gần đây</span>
                            <a href="orders.php" class="btn btn-sm btn-primary">Xem tất cả</a>
                        </div>
                        <div class="card-body p-0">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Mã ĐH</th>
                                        <th>Khách hàng</th>
                                        <th>Tổng tiền</th>
                                        <th>Thanh toán</th>
                                        <th>Đơn hàng</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php if (count($recentOrders) > 0): ?>
                                    <?php foreach ($recentOrders as $order): ?>
                                        <tr>
                                            <td>#ORD-<?= htmlspecialchars($order['OrderID']) ?></td>
                                            <td><?= htmlspecialchars($order['CustomerName']) ?></td>
                                            <td><?= number_format((float)$order['TotalAmount'], 0, ',', '.') ?> đ</td>
                                            <td><span class="badge bg-info"><?= htmlspecialchars($order['PaymentStatus'] ?? 'Chưa rõ') ?></span></td>
                                            <td><span class="badge bg-secondary"><?= htmlspecialchars($order['OrderStatus'] ?? 'Chưa rõ') ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="5" class="text-center text-muted py-4">Chưa có dữ liệu đơn hàng.</td></tr>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card card-box mb-3">
                        <div class="card-header bg-white fw-bold">Cảnh báo tồn kho</div>
                        <div class="card-body">
                            <?php if (count($stockAlerts) > 0): ?>
                                <ul class="list-group list-group-flush">
                                    <?php foreach ($stockAlerts as $alert): ?>
                                        <li class="list-group-item px-0">
                                            <i class="fas fa-circle text-danger small me-2"></i>
                                            <?= htmlspecialchars($alert['ProductName']) ?><br>
                                            <small class="text-muted">
                                                Kho: <?= htmlspecialchars($alert['WarehouseName']) ?> | Còn <?= number_format($alert['Quantity']) ?> / Ngưỡng <?= number_format($alert['MinStockLevel']) ?>
                                            </small>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <p class="text-muted mb-0">Không có cảnh báo tồn kho.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="card card-box">
                        <div class="card-header bg-white fw-bold">Mobile Access Logs</div>
                        <div class="card-body">
                            <?php if (count($latestLogs) > 0): ?>
                                <ul class="list-group list-group-flush">
                                    <?php foreach ($latestLogs as $log): ?>
                                        <li class="list-group-item px-0">
                                            <i class="fas fa-mobile-alt text-success me-2"></i>
                                            User #<?= htmlspecialchars($log['UserID']) ?> đăng nhập thiết bị #<?= htmlspecialchars($log['DeviceID']) ?><br>
                                            <small class="text-muted"><?= htmlspecialchars($log['CreatedAt']) ?></small>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <p class="text-muted mb-0">Chưa có log truy cập mobile.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
