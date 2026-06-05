<?php
require_once __DIR__ . '/connect.php';
$pageTitle = 'Delivery Plan';
$pageSubtitle = 'Priority prototype: route detail, assigned orders and delivery performance';

// QUERY 3.1 / VIEW 3.5 - delivery performance
$deliveryKpis = safe_all("SELECT
    COUNT(DISTINCT va.AssignmentID) AS Trips,
    COALESCE(SUM(DISTINCT r.TotalDistance), 0) AS TotalDistance,
    COUNT(DISTINCT ad.OrderID) AS AssignedOrders,
    COUNT(DISTINCT va.VehicleID) AS VehiclesUsed
    FROM VehicleAssignments va
    LEFT JOIN RoutePlans rp ON rp.PlanID = va.PlanID
    LEFT JOIN Routes r ON r.RouteID = rp.RouteID
    LEFT JOIN AssignmentDetails ad ON ad.AssignmentID = va.AssignmentID AND ad.IsDeleted = 0
    WHERE va.IsDeleted = 0");
$dk = $deliveryKpis[0] ?? [];

// QUERY 3.2 - detailed route and orders to deliver
$assignments = safe_all("SELECT
        va.AssignmentID,
        rp.PlanDate,
        v.LicensePlate,
        v.Capacity,
        COALESCE(u.FullName, u.Username, 'Unassigned driver') AS DriverName,
        COALESCE(ss.StatusName, 'Planned') AS ShipmentStatus,
        COALESCE(rt.TypeName, 'Standard') AS RouteType,
        COALESCE(sl.LocationName, 'Start') AS StartLocation,
        COALESCE(el.LocationName, 'End') AS EndLocation,
        r.TotalDistance,
        COUNT(DISTINCT ad.OrderID) AS OrderCount,
        COALESCE(SUM(od.Quantity * od.UnitPrice), 0) AS AssignedValue,
        MIN(rs.EstimatedArrival) AS FirstETA,
        MAX(rs.ActualArrival) AS LastActual
    FROM VehicleAssignments va
    LEFT JOIN RoutePlans rp ON rp.PlanID = va.PlanID
    LEFT JOIN Routes r ON r.RouteID = rp.RouteID
    LEFT JOIN RouteTypes rt ON rt.RouteTypeID = r.RouteTypeID
    LEFT JOIN Locations sl ON sl.LocationID = r.StartLocationID
    LEFT JOIN Locations el ON el.LocationID = r.EndLocationID
    LEFT JOIN Vehicles v ON v.VehicleID = va.VehicleID
    LEFT JOIN Users u ON u.UserID = va.DriverID
    LEFT JOIN ShipmentStatuses ss ON ss.ShipmentStatusID = va.ShipmentStatusID
    LEFT JOIN AssignmentDetails ad ON ad.AssignmentID = va.AssignmentID AND ad.IsDeleted = 0
    LEFT JOIN Orders o ON o.OrderID = ad.OrderID AND o.IsDeleted = 0
    LEFT JOIN OrderDetails od ON od.OrderID = o.OrderID AND od.IsDeleted = 0
    LEFT JOIN RouteStops rs ON rs.AssignmentID = va.AssignmentID AND rs.IsDeleted = 0
    WHERE va.IsDeleted = 0
    GROUP BY va.AssignmentID, rp.PlanDate, v.LicensePlate, v.Capacity, u.FullName, u.Username, ss.StatusName, rt.TypeName, sl.LocationName, el.LocationName, r.TotalDistance
    ORDER BY rp.PlanDate DESC, va.AssignmentID DESC
    LIMIT 30");

$unassigned = safe_all("SELECT o.OrderID, c.CustomerName, o.OrderDate,
        COALESCE((SELECT SUM(od.Quantity * od.UnitPrice) FROM OrderDetails od WHERE od.OrderID=o.OrderID AND od.IsDeleted=0),0) AS TotalAmount
    FROM Orders o
    JOIN Customers c ON c.CustomerID = o.CustomerID
    WHERE o.IsDeleted = 0
      AND NOT EXISTS (SELECT 1 FROM AssignmentDetails ad WHERE ad.OrderID = o.OrderID AND ad.IsDeleted = 0)
    ORDER BY o.OrderDate DESC LIMIT 10");

function delivery_badge($status) {
    $s = mb_strtolower((string)$status);
    if (str_contains($s, 'delivered') || str_contains($s, 'complete') || str_contains($s, 'đã')) return 'badge-success';
    if (str_contains($s, 'delay') || str_contains($s, 'trễ')) return 'badge-danger';
    if (str_contains($s, 'ship') || str_contains($s, 'progress') || str_contains($s, 'đang')) return 'badge-info';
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
            <section class="kpi-grid">
                <article class="kpi-card"><div class="kpi-icon"><i class="fa-solid fa-route"></i></div><div class="kpi-label">Trips</div><div class="kpi-value"><?= number_format((float)($dk['Trips'] ?? 0)) ?></div><div class="kpi-foot">Vehicle assignments</div></article>
                <article class="kpi-card"><div class="kpi-icon"><i class="fa-solid fa-road"></i></div><div class="kpi-label">Total Distance</div><div class="kpi-value"><?= number_format((float)($dk['TotalDistance'] ?? 0), 1) ?></div><div class="kpi-foot">km · Query 3.1</div></article>
                <article class="kpi-card"><div class="kpi-icon"><i class="fa-solid fa-box-open"></i></div><div class="kpi-label">Assigned Orders</div><div class="kpi-value"><?= number_format((float)($dk['AssignedOrders'] ?? 0)) ?></div><div class="kpi-foot">AssignmentDetails</div></article>
                <article class="kpi-card"><div class="kpi-icon"><i class="fa-solid fa-truck"></i></div><div class="kpi-label">Vehicles Used</div><div class="kpi-value"><?= number_format((float)($dk['VehiclesUsed'] ?? 0)) ?></div><div class="kpi-foot">View 3.5</div></article>
            </section>

            <section class="grid-2">
                <div class="panel"><div class="panel-header"><h3 class="panel-title">Delivery Assignments <span class="badge-dms badge-info">Query 3.2</span></h3><button class="btn-dms btn-primary-dms"><i class="fa-solid fa-plus"></i> Create New Plan</button></div><div class="table-wrap"><table class="table-dms"><thead><tr><th>Trip</th><th>Driver / Vehicle</th><th>Route</th><th>Orders</th><th>Value</th><th>Status</th></tr></thead><tbody><?php if ($assignments): foreach ($assignments as $a): ?><tr><td><strong>#TRIP-<?= h($a['AssignmentID']) ?></strong><br><small class="text-muted"><?= h($a['PlanDate'] ? date('d/m/Y', strtotime($a['PlanDate'])) : '-') ?></small></td><td><?= h($a['DriverName']) ?><br><small class="text-muted"><?= h($a['LicensePlate']) ?> · <?= number_format((float)$a['Capacity']) ?> tấn</small></td><td><strong><?= h($a['StartLocation']) ?> → <?= h($a['EndLocation']) ?></strong><br><small class="text-muted"><?= h($a['RouteType']) ?> · <?= number_format((float)$a['TotalDistance'], 1) ?> km</small></td><td><?= number_format((float)$a['OrderCount']) ?></td><td><?= money_vnd($a['AssignedValue']) ?></td><td><span class="badge-dms <?= delivery_badge($a['ShipmentStatus']) ?>"><?= h($a['ShipmentStatus']) ?></span></td></tr><?php endforeach; else: ?><tr><td colspan="6" class="empty-state">Chưa có dữ liệu điều phối xe.</td></tr><?php endif; ?></tbody></table></div></div>

                <div class="panel"><div class="panel-header"><h3 class="panel-title">Unassigned Orders</h3><span class="badge-dms badge-muted">Need assignment</span></div><div class="panel-body notice-list"><?php if ($unassigned): foreach ($unassigned as $u): ?><div class="notice-item warning"><span class="notice-dot"></span><div><strong><a href="orders.php?q=<?= h($u['OrderID']) ?>">#ORD-<?= h($u['OrderID']) ?></a> · <?= h($u['CustomerName']) ?></strong><br><small class="text-muted"><?= money_vnd($u['TotalAmount']) ?> · <?= h(date('d/m/Y', strtotime($u['OrderDate']))) ?></small></div></div><?php endforeach; else: ?><div class="empty-state">Không có đơn hàng chưa gán chuyến.</div><?php endif; ?></div></div>
            </section>

            <section class="panel mt-4"><div class="panel-header"><h3 class="panel-title">Delivery Performance <span class="badge-dms badge-info">VIEW 3.5</span></h3></div><div class="panel-body"><div class="notice-list"><div class="notice-item"><span class="notice-dot"></span><div><strong>Fleet utilization</strong><br><small class="text-muted">Trips: <?= number_format((float)($dk['Trips'] ?? 0)) ?> · Vehicles used: <?= number_format((float)($dk['VehiclesUsed'] ?? 0)) ?></small></div></div><div class="notice-item"><span class="notice-dot"></span><div><strong>Route workload</strong><br><small class="text-muted">Assigned orders: <?= number_format((float)($dk['AssignedOrders'] ?? 0)) ?> · Total distance: <?= number_format((float)($dk['TotalDistance'] ?? 0), 1) ?> km</small></div></div></div></div></section>
            <?php if (!empty($GLOBALS['DMS_QUERY_ERRORS'])): ?><section class="panel mt-4"><div class="panel-header"><h3 class="panel-title">Query errors</h3></div><div class="panel-body notice-list"><?php foreach (array_slice($GLOBALS['DMS_QUERY_ERRORS'], 0, 5) as $err): ?><div class="notice-item danger"><span class="notice-dot"></span><div><strong><?= h($err['error']) ?></strong><br><small class="text-muted"><?= h($err['sql']) ?></small></div></div><?php endforeach; ?></div></section><?php endif; ?>
        </main>
    </div>
</div>
<?php include __DIR__ . '/includes/scripts.php'; ?>
</body>
</html>
