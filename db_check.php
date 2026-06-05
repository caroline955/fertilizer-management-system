<?php
require_once __DIR__ . '/connect.php';
$pageTitle = 'Database Check';
$pageSubtitle = 'Kiểm tra kết nối MySQL và số dòng dữ liệu trong các bảng chính';

$requiredTables = [
    'Customers','CreditLimits','Categories','Products','Orders','OrderDetails','OrderStatuses','PaymentStatuses',
    'Invoices','Payments','Warehouses','InventoryItems','InventoryTransactionTypes','InventoryTransactions',
    'RoutePlans','Vehicles','VehicleAssignments','AssignmentDetails','Notifications','AuditTrails'
];
$tableStats = [];
foreach ($requiredTables as $table) {
    $exists = table_exists($table);
    $tableStats[] = [
        'table' => $table,
        'exists' => $exists,
        'count' => $exists ? table_count($table) : null,
    ];
}
$missing = array_values(array_filter($tableStats, fn($x) => !$x['exists']));
$totalRows = array_sum(array_map(fn($x) => (int)($x['count'] ?? 0), $tableStats));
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
                <article class="kpi-card">
                    <div class="kpi-icon"><i class="fa-solid fa-plug-circle-check"></i></div>
                    <div class="kpi-label">Connection</div>
                    <div class="kpi-value"><?= $pdo ? 'OK' : 'FAILED' ?></div>
                    <div class="kpi-foot"><?= $pdo ? 'MySQL connected' : h($dbError ?? 'No database connected') ?></div>
                </article>
                <article class="kpi-card">
                    <div class="kpi-icon"><i class="fa-solid fa-database"></i></div>
                    <div class="kpi-label">Active Database</div>
                    <div class="kpi-value" style="font-size: 24px;"><?= h($GLOBALS['ACTIVE_DB_NAME'] ?? 'None') ?></div>
                    <div class="kpi-foot">Fixed in connect.php</div>
                </article>
                <article class="kpi-card">
                    <div class="kpi-icon"><i class="fa-solid fa-table"></i></div>
                    <div class="kpi-label">Tables Found</div>
                    <div class="kpi-value"><?= count($requiredTables) - count($missing) ?>/<?= count($requiredTables) ?></div>
                    <div class="kpi-foot"><?= count($missing) ?> missing tables</div>
                </article>
                <article class="kpi-card">
                    <div class="kpi-icon"><i class="fa-solid fa-layer-group"></i></div>
                    <div class="kpi-label">Total Rows</div>
                    <div class="kpi-value"><?= number_format($totalRows) ?></div>
                    <div class="kpi-foot">Rows in key demo tables</div>
                </article>
            </section>

            <?php if (!$pdo): ?>
                <div class="alert alert-danger rounded-4 border-0 shadow-sm">
                    Không kết nối được database. Hãy bật <b>Apache</b> và <b>MySQL</b> trong XAMPP, sau đó kiểm tra tên database trong <code>connect.php</code>.
                </div>
            <?php elseif ($totalRows === 0): ?>
                <div class="alert alert-warning rounded-4 border-0 shadow-sm">
                    Đã kết nối database nhưng các bảng chính chưa có dữ liệu. Hãy import file dữ liệu/SQL insert trước, rồi refresh lại trang.
                </div>
            <?php else: ?>
                <div class="alert alert-success rounded-4 border-0 shadow-sm">
                    Kết nối dữ liệu thành công. Các trang Dashboard, Orders, Customers, Inventory, Products, Logistics, Invoices, Reports đang đọc dữ liệu trực tiếp từ database <b><?= h($GLOBALS['ACTIVE_DB_NAME']) ?></b>.
                </div>
            <?php endif; ?>

            <section class="panel">
                <div class="panel-header">
                    <h3 class="panel-title">Table status</h3>
                    <span class="badge-dms badge-info">Live database check</span>
                </div>
                <div class="table-wrap">
                    <table class="table-dms">
                        <thead><tr><th>Table</th><th>Status</th><th>Rows</th></tr></thead>
                        <tbody>
                            <?php foreach ($tableStats as $row): ?>
                                <tr>
                                    <td><strong><?= h($row['table']) ?></strong></td>
                                    <td><span class="badge-dms <?= $row['exists'] ? 'badge-success' : 'badge-danger' ?>"><?= $row['exists'] ? 'FOUND' : 'MISSING' ?></span></td>
                                    <td><?= $row['exists'] ? number_format((int)$row['count']) : '-' ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <?php if (!empty($GLOBALS['DMS_QUERY_ERRORS'])): ?>
                <section class="panel mt-4">
                    <div class="panel-header"><h3 class="panel-title">Recent query errors</h3></div>
                    <div class="panel-body">
                        <?php foreach (array_slice($GLOBALS['DMS_QUERY_ERRORS'], 0, 5) as $err): ?>
                            <div class="notice-item danger"><span class="notice-dot"></span><div><strong><?= h($err['error']) ?></strong><br><small class="text-muted"><?= h($err['sql']) ?></small></div></div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
        </main>
    </div>
</div>
<?php include __DIR__ . '/includes/scripts.php'; ?>
</body>
</html>
