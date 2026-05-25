<?php
require_once __DIR__ . '/connect.php';
$activePage = 'logistics';
$pageTitle = 'Xe / Tuyến giao hàng';
$pageSubtitle = 'Điều phối xe, tuyến và trạng thái vận chuyển';
$columns = [['key'=>'AssignmentID','label'=>'Mã phân công'],['key'=>'LicensePlate','label'=>'Biển số'],['key'=>'DriverName','label'=>'Tài xế'],['key'=>'ShipmentStatus','label'=>'Trạng thái'],['key'=>'PlanDate','label'=>'Ngày kế hoạch'],['key'=>'StartLocation','label'=>'Điểm đầu'],['key'=>'EndLocation','label'=>'Điểm cuối'],['key'=>'TotalDistance','label'=>'Khoảng cách'],['key'=>'CreatedAt','label'=>'Ngày tạo']];
$moneyColumns = [];
$errorMessage = null;
$rows = [];

try {
    $sql = <<<'SQL'
SELECT 
    va.AssignmentID,
    v.LicensePlate,
    u.FullName AS DriverName,
    ss.StatusName AS ShipmentStatus,
    rp.PlanDate,
    sl.LocationName AS StartLocation,
    el.LocationName AS EndLocation,
    r.TotalDistance,
    va.CreatedAt
FROM VehicleAssignments va
LEFT JOIN Vehicles v ON va.VehicleID = v.VehicleID
LEFT JOIN Users u ON va.DriverID = u.UserID
LEFT JOIN ShipmentStatuses ss ON va.ShipmentStatusID = ss.ShipmentStatusID
LEFT JOIN RoutePlans rp ON va.PlanID = rp.PlanID
LEFT JOIN Routes r ON rp.RouteID = r.RouteID
LEFT JOIN Locations sl ON r.StartLocationID = sl.LocationID
LEFT JOIN Locations el ON r.EndLocationID = el.LocationID
WHERE va.IsDeleted = 0
ORDER BY va.CreatedAt DESC
LIMIT 200
SQL;
    $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $errorMessage = $e->getMessage();
}

function h($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function renderValue($key, $value, $moneyColumns) {
    if ($value === null || $value === '') return '<span class="text-muted">-</span>';
    if (in_array($key, $moneyColumns, true)) {
        return '<span class="text-money">₫' . number_format((float)$value, 0, ',', '.') . '</span>';
    }
    if (preg_match('/At$|Date$/', $key) && strtotime((string)$value)) {
        return date('d/m/Y H:i', strtotime((string)$value));
    }
    return h($value);
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PVCFC DMS - <?= h($pageTitle) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/app.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f4f6f9; }
        .sidebar { min-height: 100vh; background-color: #343a40; }
        .sidebar a { color: #c2c7d0; text-decoration: none; padding: 10px 15px; display: block; border-radius: 5px; margin-bottom: 2px; }
        .sidebar a:hover, .sidebar a.active { background-color: #007bff; color: white; }
        .sidebar-heading { color: #6c757d; font-size: 0.8rem; text-transform: uppercase; padding: 10px 15px; margin-top: 10px; }
        .card-box { border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); border: none; }
        .table td, .table th { vertical-align: middle; }
        .text-money { font-weight: 700; color: #198754; }
        .small-muted { color: #6c757d; font-size: 0.875rem; }
    </style>

</head>
<body>
<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm px-4">
    <a class="navbar-brand fw-bold text-primary" href="dashboard.php"><i class="fas fa-leaf text-success"></i> PVCFC DMS</a>
    <div class="ms-auto"><span class="badge bg-secondary p-2"><i class="fas fa-database"></i> dms_fertilizer</span></div>
</nav>
<div class="container-fluid">
    <div class="row">
        <?php include __DIR__ . '/sidebar.php'; ?>
        <main class="col-md-10 ms-sm-auto px-md-4 py-4">
            <div class="d-flex justify-content-between align-items-center pb-2 mb-4 border-bottom">
                <div>
                    <h1 class="h3 mb-1"><?= h($pageTitle) ?></h1>
                    <div class="small-muted"><?= h($pageSubtitle) ?></div>
                </div>
                <a href="dashboard.php" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left"></i> Dashboard</a>
            </div>

            <?php if ($errorMessage): ?>
                <div class="alert alert-danger">
                    <b>Lỗi truy vấn:</b> <?= h($errorMessage) ?>
                </div>
            <?php endif; ?>

            <div class="card card-box">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <b><i class="fas fa-table me-1"></i> Dữ liệu</b>
                    <span class="badge bg-primary"><?= count($rows) ?> dòng</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered align-middle mb-0">
                            <thead class="table-dark">
                                <tr>
                                    <?php foreach ($columns as $col): ?>
                                        <th><?= h($col['label']) ?></th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($rows) > 0): ?>
                                    <?php foreach ($rows as $row): ?>
                                        <tr>
                                            <?php foreach ($columns as $col): ?>
                                                <td><?= renderValue($col['key'], $row[$col['key']] ?? null, $moneyColumns) ?></td>
                                            <?php endforeach; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="<?= count($columns) ?>" class="text-center text-muted py-4">Chưa có dữ liệu hoặc bảng đang rỗng.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
