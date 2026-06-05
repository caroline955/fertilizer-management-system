<?php
require_once __DIR__ . '/connect.php';
$pageTitle = 'System Overview';
$pageSubtitle = 'Priority prototype queries: KPI, revenue, top products, low stock and delivery status';

// QUERY 5.3 - Dashboard KPIs
$kpis = safe_all("SELECT
    (SELECT COUNT(*) FROM Orders o WHERE o.IsDeleted = 0) AS TotalOrders,
    (SELECT COUNT(*) FROM Orders o WHERE o.IsDeleted = 0 AND DATE(o.OrderDate) = CURDATE()) AS TodayOrders,
    (SELECT COALESCE(SUM(i.TotalAmount), 0) FROM Invoices i WHERE i.IsDeleted = 0) AS InvoiceRevenue,
    (SELECT COALESCE(SUM(od.Quantity * od.UnitPrice), 0) FROM OrderDetails od JOIN Orders o ON o.OrderID = od.OrderID WHERE od.IsDeleted = 0 AND o.IsDeleted = 0) AS OrderRevenue,
    (SELECT COUNT(*) FROM InventoryItems ii WHERE ii.IsDeleted = 0 AND ii.Quantity <= ii.MinStockLevel) AS LowStock,
    (SELECT COUNT(*) FROM InventoryItems ii WHERE ii.IsDeleted = 0 AND ii.Quantity = 0) AS OutStock,
    (SELECT COUNT(*) FROM Customers c WHERE c.IsDeleted = 0) AS TotalCustomers,
    (SELECT COUNT(*) FROM VehicleAssignments va WHERE va.IsDeleted = 0) AS ActiveDeliveries,
    (SELECT COALESCE(SUM(i.TotalAmount),0) FROM Invoices i WHERE i.IsDeleted=0) - (SELECT COALESCE(SUM(p.AmountPaid),0) FROM Payments p JOIN Invoices i ON i.InvoiceID=p.InvoiceID WHERE i.IsDeleted=0) AS CurrentDebt
");
$kpi = $kpis[0] ?? [];
$totalRevenue = max((float)($kpi['InvoiceRevenue'] ?? 0), (float)($kpi['OrderRevenue'] ?? 0));

// VIEW 1.6 - Tổng hợp đơn hàng
$recentOrders = safe_all("SELECT 
        o.OrderID,
        o.OrderDate,
        c.CustomerID,
        c.CustomerName,
        COALESCE(os.StatusName, 'Pending') AS OrderStatus,
        COALESCE(ps.StatusName, 'Unpaid') AS PaymentStatus,
        COALESCE(SUM(od.Quantity * od.UnitPrice), 0) AS TotalAmount
    FROM Orders o
    JOIN Customers c ON c.CustomerID = o.CustomerID
    LEFT JOIN OrderStatuses os ON os.OrderStatusID = o.OrderStatusID
    LEFT JOIN PaymentStatuses ps ON ps.PaymentStatusID = o.PaymentStatusID
    LEFT JOIN OrderDetails od ON od.OrderID = o.OrderID AND od.IsDeleted = 0
    WHERE o.IsDeleted = 0
    GROUP BY o.OrderID, o.OrderDate, c.CustomerID, c.CustomerName, os.StatusName, ps.StatusName
    ORDER BY o.OrderDate DESC
    LIMIT 6");

// QUERY 1.1 / QUERY 5.4 - Revenue by fertilizer product
$topProducts = safe_all("SELECT
        p.ProductID,
        p.ProductName,
        COALESCE(c.CategoryName, 'Uncategorized') AS CategoryName,
        SUM(od.Quantity) AS TotalQuantity,
        SUM(od.Quantity * od.UnitPrice) AS TotalRevenue
    FROM OrderDetails od
    JOIN Orders o ON o.OrderID = od.OrderID AND o.IsDeleted = 0
    JOIN Products p ON p.ProductID = od.ProductID AND p.IsDeleted = 0
    LEFT JOIN Categories c ON c.CategoryID = p.CategoryID
    WHERE od.IsDeleted = 0
    GROUP BY p.ProductID, p.ProductName, c.CategoryName
    ORDER BY TotalRevenue DESC
    LIMIT 10");
$maxProductRevenue = 0;
foreach ($topProducts as $p) $maxProductRevenue = max($maxProductRevenue, (float)$p['TotalRevenue']);

// QUERY 5.1 - Sales by month
$monthlySales = safe_all("SELECT
        DATE_FORMAT(o.OrderDate, '%m/%Y') AS MonthLabel,
        COUNT(DISTINCT o.OrderID) AS OrderCount,
        COUNT(DISTINCT o.CustomerID) AS CustomerCount,
        COALESCE(SUM(od.Quantity * od.UnitPrice), 0) AS TotalRevenue
    FROM Orders o
    LEFT JOIN OrderDetails od ON od.OrderID = o.OrderID AND od.IsDeleted = 0
    WHERE o.IsDeleted = 0 AND o.OrderDate >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY YEAR(o.OrderDate), MONTH(o.OrderDate), DATE_FORMAT(o.OrderDate, '%m/%Y')
    ORDER BY YEAR(o.OrderDate), MONTH(o.OrderDate)");
$maxMonthly = 0;
foreach ($monthlySales as $m) $maxMonthly = max($maxMonthly, (float)$m['TotalRevenue']);

$notifications = safe_all("SELECT Message, CreatedAt FROM Notifications WHERE IsDeleted = 0 ORDER BY CreatedAt DESC LIMIT 4");
if (!$notifications) {
    $notifications = [
        ['Message' => 'Low-stock query is ready for Inventory prototype filter.', 'CreatedAt' => date('Y-m-d H:i:s')],
        ['Message' => 'Order summary view is connected to Orders page.', 'CreatedAt' => date('Y-m-d H:i:s')],
        ['Message' => 'Dashboard KPIs are loaded directly from MySQL.', 'CreatedAt' => date('Y-m-d H:i:s')],
    ];
}

function status_class($status) {
    $s = mb_strtolower((string)$status);
    if (str_contains($s, 'paid') || str_contains($s, 'delivered') || str_contains($s, 'đã')) return 'badge-success';
    if (str_contains($s, 'ship') || str_contains($s, 'đang')) return 'badge-info';
    if (str_contains($s, 'cancel') || str_contains($s, 'hủy')) return 'badge-danger';
    return 'badge-warning';
}
?>
<!DOCTYPE html>
<html lang="vi">
<head><?php include __DIR__ . '/includes/head.php'; ?></head>
<body>
<div class="app-shell">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <div class="main-wrap">
        <?php include __DIR__ . '/includes/topbar.php'; ?>
        <main class="page-content">
            <section class="hero-panel">
                <h2>Product Distribution Management System</h2>
                <p>Prototype đã ưu tiên các query được chọn: Dashboard KPI, Order Summary, Inventory Alert, Customer Debt, Payment, Delivery Performance.</p>
            </section>

            <section class="kpi-grid">
                <a class="kpi-card" href="orders.php">
                    <div class="kpi-icon"><i class="fa-solid fa-cart-shopping"></i></div>
                    <div class="kpi-label">Orders</div>
                    <div class="kpi-value"><?= number_format((float)($kpi['TotalOrders'] ?? 0)) ?></div>
                    <div class="kpi-foot">Today: <?= number_format((float)($kpi['TodayOrders'] ?? 0)) ?> · Query 5.3</div>
                </a>
                <a class="kpi-card" href="reports.php#sales-report">
                    <div class="kpi-icon"><i class="fa-solid fa-sack-dollar"></i></div>
                    <div class="kpi-label">Revenue</div>
                    <div class="kpi-value"><?= money_vnd($totalRevenue) ?></div>
                    <div class="kpi-foot">Query 1.1 / 5.4</div>
                </a>
                <a class="kpi-card" href="inventory.php?status=alert">
                    <div class="kpi-icon"><i class="fa-solid fa-triangle-exclamation"></i></div>
                    <div class="kpi-label">Low / Out Stock</div>
                    <div class="kpi-value"><?= number_format((float)($kpi['LowStock'] ?? 0)) ?></div>
                    <div class="kpi-foot">Out of stock: <?= number_format((float)($kpi['OutStock'] ?? 0)) ?> · Query 2.1</div>
                </a>
                <a class="kpi-card" href="customers.php#credit-risk">
                    <div class="kpi-icon"><i class="fa-solid fa-handshake"></i></div>
                    <div class="kpi-label">Current Debt</div>
                    <div class="kpi-value"><?= money_vnd($kpi['CurrentDebt'] ?? 0) ?></div>
                    <div class="kpi-foot">Customers: <?= number_format((float)($kpi['TotalCustomers'] ?? 0)) ?> · Query 4.1</div>
                </a>
            </section>

            <section class="grid-2">
                <div class="panel">
                    <div class="panel-header">
                        <h3 class="panel-title">Most recent orders <span class="badge-dms badge-info">VIEW 1.6</span></h3>
                        <a class="btn-dms btn-outline-dms" href="orders.php">View All <i class="fa-solid fa-arrow-right"></i></a>
                    </div>
                    <div class="table-wrap">
                        <table class="table-dms">
                            <thead><tr><th>Order ID</th><th>Customer</th><th>Total Amount</th><th>Payment</th><th>Status</th></tr></thead>
                            <tbody>
                            <?php if ($recentOrders): foreach ($recentOrders as $row): ?>
                                <tr>
                                    <td><a href="orders.php?q=<?= h($row['OrderID']) ?>"><strong>#ORD-<?= h($row['OrderID']) ?></strong></a><br><small class="text-muted"><?= h(date('d/m/Y', strtotime($row['OrderDate']))) ?></small></td>
                                    <td><a href="customers.php?q=<?= urlencode($row['CustomerName']) ?>"><?= h($row['CustomerName']) ?></a></td>
                                    <td><strong><?= money_vnd($row['TotalAmount']) ?></strong></td>
                                    <td><span class="badge-dms <?= status_class($row['PaymentStatus']) ?>"><?= h($row['PaymentStatus']) ?></span></td>
                                    <td><span class="badge-dms <?= status_class($row['OrderStatus']) ?>"><?= h($row['OrderStatus']) ?></span></td>
                                </tr>
                            <?php endforeach; else: ?>
                                <tr><td colspan="5" class="empty-state">Chưa có dữ liệu đơn hàng.</td></tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="panel">
                    <div class="panel-header"><h3 class="panel-title">Monthly Sales <span class="badge-dms badge-muted">Query 5.1</span></h3></div>
                    <div class="panel-body">
                        <?php if ($monthlySales): ?>
                            <div class="chart-box">
                                <?php foreach ($monthlySales as $m): $height = $maxMonthly > 0 ? max(12, round(((float)$m['TotalRevenue'] / $maxMonthly) * 92)) : 12; ?>
                                    <div class="chart-bar" style="height: <?= h($height) ?>%" title="<?= money_vnd($m['TotalRevenue']) ?>"><span><?= h($m['MonthLabel']) ?></span></div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">Chưa có dữ liệu doanh số theo tháng.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </section>

            <section class="grid-2 mt-4">
                <div class="panel" id="top-products">
                    <div class="panel-header"><h3 class="panel-title">Top fertilizer revenue <span class="badge-dms badge-info">Query 1.1 / 5.4</span></h3><a class="btn-dms btn-outline-dms" href="reports.php#top-products">Reports</a></div>
                    <div class="table-wrap">
                        <table class="table-dms">
                            <thead><tr><th>Product</th><th>Category</th><th>Sold Qty</th><th>Revenue</th></tr></thead>
                            <tbody>
                            <?php if ($topProducts): foreach (array_slice($topProducts, 0, 6) as $p): ?>
                                <tr><td><a href="products.php?q=<?= urlencode($p['ProductName']) ?>"><strong><?= h($p['ProductName']) ?></strong></a></td><td><?= h($p['CategoryName']) ?></td><td><?= number_format((float)$p['TotalQuantity']) ?></td><td><strong><?= money_vnd($p['TotalRevenue']) ?></strong></td></tr>
                            <?php endforeach; else: ?>
                                <tr><td colspan="4" class="empty-state">Chưa có dữ liệu sản phẩm bán ra.</td></tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="panel" id="system-alerts">
                    <div class="panel-header"><h3 class="panel-title">System Notifications</h3><span class="badge-dms badge-info"><i class="fa-regular fa-bell"></i> Live alerts</span></div>
                    <div class="panel-body notice-list">
                        <?php foreach ($notifications as $index => $notice): ?>
                            <div class="notice-item <?= $index === 0 ? 'danger' : ($index === 1 ? 'warning' : '') ?>">
                                <span class="notice-dot"></span>
                                <div><strong><?= h($notice['Message']) ?></strong><br><small class="text-muted"><?= h(date('d/m/Y H:i', strtotime($notice['CreatedAt']))) ?></small></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>

            <?php if (!empty($GLOBALS['DMS_QUERY_ERRORS'])): ?>
                <section class="panel mt-4"><div class="panel-header"><h3 class="panel-title">Query errors</h3></div><div class="panel-body notice-list"><?php foreach (array_slice($GLOBALS['DMS_QUERY_ERRORS'], 0, 3) as $err): ?><div class="notice-item danger"><span class="notice-dot"></span><div><strong><?= h($err['error']) ?></strong><br><small class="text-muted"><?= h($err['sql']) ?></small></div></div><?php endforeach; ?></div></section>
            <?php endif; ?>
        </main>
    </div>
</div>
<?php include __DIR__ . '/includes/scripts.php'; ?>
</body>
</html>
