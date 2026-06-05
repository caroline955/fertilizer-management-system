<?php
require_once __DIR__ . '/connect.php';
$pageTitle = 'Reports';
$pageSubtitle = 'Priority analytics queries: monthly sales, top products, category revenue and inventory alerts';

// QUERY 5.1 - Sales by month
$monthly = safe_all("SELECT
        YEAR(o.OrderDate) AS SalesYear,
        MONTH(o.OrderDate) AS SalesMonth,
        DATE_FORMAT(o.OrderDate, '%m/%Y') AS MonthLabel,
        COUNT(DISTINCT o.OrderID) AS OrderCount,
        COUNT(DISTINCT o.CustomerID) AS CustomerCount,
        COALESCE(SUM(od.Quantity * od.UnitPrice), 0) AS SalesRevenue
    FROM Orders o
    LEFT JOIN OrderDetails od ON od.OrderID = o.OrderID AND od.IsDeleted = 0
    WHERE o.IsDeleted = 0
    GROUP BY YEAR(o.OrderDate), MONTH(o.OrderDate), DATE_FORMAT(o.OrderDate, '%m/%Y')
    ORDER BY SalesYear DESC, SalesMonth DESC
    LIMIT 12");

// QUERY 5.4 - Top 10 products by revenue
$topProducts = safe_all("SELECT
        p.ProductName,
        COALESCE(c.CategoryName, 'Uncategorized') AS CategoryName,
        SUM(od.Quantity) AS SoldQuantity,
        SUM(od.Quantity * od.UnitPrice) AS Revenue
    FROM OrderDetails od
    JOIN Orders o ON o.OrderID = od.OrderID AND o.IsDeleted = 0
    JOIN Products p ON p.ProductID = od.ProductID AND p.IsDeleted = 0
    LEFT JOIN Categories c ON c.CategoryID = p.CategoryID
    WHERE od.IsDeleted = 0
    GROUP BY p.ProductID, p.ProductName, c.CategoryName
    ORDER BY Revenue DESC
    LIMIT 10");

// QUERY 5.5 - revenue by category
$categoryRevenue = safe_all("SELECT
        COALESCE(c.CategoryName, 'Uncategorized') AS CategoryName,
        COUNT(DISTINCT p.ProductID) AS ProductCount,
        COALESCE(SUM(od.Quantity), 0) AS SoldQuantity,
        COALESCE(SUM(od.Quantity * od.UnitPrice), 0) AS Revenue
    FROM Categories c
    LEFT JOIN Products p ON p.CategoryID = c.CategoryID AND p.IsDeleted = 0
    LEFT JOIN OrderDetails od ON od.ProductID = p.ProductID AND od.IsDeleted = 0
    LEFT JOIN Orders o ON o.OrderID = od.OrderID AND o.IsDeleted = 0
    WHERE c.IsDeleted = 0
    GROUP BY c.CategoryID, c.CategoryName
    ORDER BY Revenue DESC");

$alerts = safe_all("SELECT p.ProductName, w.WarehouseName, ii.Quantity, ii.MinStockLevel
    FROM InventoryItems ii JOIN Products p ON p.ProductID=ii.ProductID JOIN Warehouses w ON w.WarehouseID=ii.WarehouseID
    WHERE ii.IsDeleted=0 AND p.IsDeleted=0 AND ii.Quantity <= ii.MinStockLevel
    ORDER BY ii.Quantity ASC LIMIT 10");

$totalSales = 0; $totalOrders = 0; $totalCustomers = 0;
foreach ($monthly as $m) { $totalSales += (float)$m['SalesRevenue']; $totalOrders += (int)$m['OrderCount']; $totalCustomers = max($totalCustomers, (int)$m['CustomerCount']); }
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
            <section class="kpi-grid" id="sales-report">
                <article class="kpi-card"><div class="kpi-icon"><i class="fa-solid fa-file-invoice-dollar"></i></div><div class="kpi-label">Sales Revenue</div><div class="kpi-value"><?= money_vnd($totalSales) ?></div><div class="kpi-foot">Last months in report</div></article>
                <article class="kpi-card"><div class="kpi-icon"><i class="fa-solid fa-cart-shopping"></i></div><div class="kpi-label">Orders</div><div class="kpi-value"><?= number_format($totalOrders) ?></div><div class="kpi-foot">Query 5.1</div></article>
                <article class="kpi-card"><div class="kpi-icon"><i class="fa-solid fa-seedling"></i></div><div class="kpi-label">Top Products</div><div class="kpi-value"><?= number_format(count($topProducts)) ?></div><div class="kpi-foot">Query 5.4</div></article>
                <article class="kpi-card"><div class="kpi-icon"><i class="fa-solid fa-triangle-exclamation"></i></div><div class="kpi-label">Stock Alerts</div><div class="kpi-value"><?= number_format(count($alerts)) ?></div><div class="kpi-foot">Query 2.1 support</div></article>
            </section>

            <section class="grid-2">
                <div class="panel"><div class="panel-header"><h3 class="panel-title">Sales by Month <span class="badge-dms badge-info">Query 5.1</span></h3><button class="btn-dms btn-primary-dms"><i class="fa-solid fa-download"></i> Export Report</button></div><div class="table-wrap"><table class="table-dms"><thead><tr><th>Month</th><th>Orders</th><th>Customers</th><th>Revenue</th></tr></thead><tbody><?php if ($monthly): foreach ($monthly as $m): ?><tr><td><strong><?= h($m['MonthLabel']) ?></strong></td><td><?= number_format((float)$m['OrderCount']) ?></td><td><?= number_format((float)$m['CustomerCount']) ?></td><td><strong><?= money_vnd($m['SalesRevenue']) ?></strong></td></tr><?php endforeach; else: ?><tr><td colspan="4" class="empty-state">Chưa có dữ liệu sales report.</td></tr><?php endif; ?></tbody></table></div></div>
                <div class="panel" id="top-products"><div class="panel-header"><h3 class="panel-title">Top 10 Products <span class="badge-dms badge-info">Query 5.4</span></h3></div><div class="table-wrap"><table class="table-dms"><thead><tr><th>Product</th><th>Category</th><th>Sold</th><th>Revenue</th></tr></thead><tbody><?php if ($topProducts): foreach ($topProducts as $p): ?><tr><td><strong><?= h($p['ProductName']) ?></strong></td><td><?= h($p['CategoryName']) ?></td><td><?= number_format((float)$p['SoldQuantity']) ?></td><td><strong><?= money_vnd($p['Revenue']) ?></strong></td></tr><?php endforeach; else: ?><tr><td colspan="4" class="empty-state">Chưa có dữ liệu sản phẩm bán ra.</td></tr><?php endif; ?></tbody></table></div></div>
            </section>

            <section class="grid-2 mt-4">
                <div class="panel"><div class="panel-header"><h3 class="panel-title">Revenue by Category <span class="badge-dms badge-info">Query 5.5</span></h3></div><div class="table-wrap"><table class="table-dms"><thead><tr><th>Category</th><th>Products</th><th>Sold Qty</th><th>Revenue</th></tr></thead><tbody><?php if ($categoryRevenue): foreach ($categoryRevenue as $c): ?><tr><td><strong><?= h($c['CategoryName']) ?></strong></td><td><?= number_format((float)$c['ProductCount']) ?></td><td><?= number_format((float)$c['SoldQuantity']) ?></td><td><strong><?= money_vnd($c['Revenue']) ?></strong></td></tr><?php endforeach; else: ?><tr><td colspan="4" class="empty-state">Chưa có dữ liệu category.</td></tr><?php endif; ?></tbody></table></div></div>
                <div class="panel"><div class="panel-header"><h3 class="panel-title">Inventory Alerts</h3><a class="btn-dms btn-outline-dms" href="inventory.php?status=alert">Open Inventory</a></div><div class="panel-body notice-list"><?php if ($alerts): foreach ($alerts as $a): ?><div class="notice-item <?= (int)$a['Quantity']===0?'danger':'warning' ?>"><span class="notice-dot"></span><div><strong><?= h($a['ProductName']) ?></strong><br><small class="text-muted"><?= h($a['WarehouseName']) ?> · Stock <?= number_format((float)$a['Quantity']) ?> / Min <?= number_format((float)$a['MinStockLevel']) ?></small></div></div><?php endforeach; else: ?><div class="empty-state">No low-stock alert.</div><?php endif; ?></div></div>
            </section>
            <?php if (!empty($GLOBALS['DMS_QUERY_ERRORS'])): ?><section class="panel mt-4"><div class="panel-header"><h3 class="panel-title">Query errors</h3></div><div class="panel-body notice-list"><?php foreach (array_slice($GLOBALS['DMS_QUERY_ERRORS'], 0, 5) as $err): ?><div class="notice-item danger"><span class="notice-dot"></span><div><strong><?= h($err['error']) ?></strong><br><small class="text-muted"><?= h($err['sql']) ?></small></div></div><?php endforeach; ?></div></section><?php endif; ?>
        </main>
    </div>
</div>
<?php include __DIR__ . '/includes/scripts.php'; ?>
</body>
</html>
