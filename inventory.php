<?php
// 1. KẾT NỐI CƠ SỞ DỮ LIỆU BẰNG PDO
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'PVCFC_DMS');

try {
    $pdo = new PDO("mysql:host=" . DB_SERVER . ";dbname=" . DB_NAME, DB_USERNAME, DB_PASSWORD);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("set names utf8");
} catch(PDOException $e) {
    die("LỖI KẾT NỐI: " . $e->getMessage());
}

// 2. LẤY DANH SÁCH KHO ĐỂ LỌC (Dropdown)
$sql_warehouses = "SELECT WarehouseID, WarehouseName FROM Warehouses WHERE IsDeleted = 0";
$warehouses = $pdo->query($sql_warehouses)->fetchAll(PDO::FETCH_ASSOC);

$selected_warehouse = isset($_GET['warehouse_id']) ? intval($_GET['warehouse_id']) : 0;

// 3. TRUY VẤN TỒN KHO THỜI GIAN THỰC (JOIN BẢNG InventoryItems, Products, Warehouses)
$sql_inventory = "SELECT 
                    ii.ItemID,
                    p.ERPProductCode,
                    p.ProductName,
                    w.WarehouseName,
                    ii.Quantity,
                    ii.MinStockLevel,
                    ii.UpdatedAt
                  FROM InventoryItems ii
                  JOIN Products p ON ii.ProductID = p.ProductID
                  JOIN Warehouses w ON ii.WarehouseID = w.WarehouseID
                  WHERE ii.IsDeleted = 0 AND p.IsDeleted = 0";

// Nếu người dùng chọn lọc theo 1 kho cụ thể
if ($selected_warehouse > 0) {
    $sql_inventory .= " AND ii.WarehouseID = $selected_warehouse";
}
$sql_inventory .= " ORDER BY w.WarehouseName ASC, p.ProductName ASC";

$inventory_items = $pdo->query($sql_inventory)->fetchAll(PDO::FETCH_ASSOC);

// 4. TÍNH TOÁN KPI NHANH
$total_skus = count($inventory_items);
$low_stock_count = 0;
$out_of_stock_count = 0;

foreach ($inventory_items as $item) {
    if ($item['Quantity'] == 0) {
        $out_of_stock_count++;
    } elseif ($item['Quantity'] <= $item['MinStockLevel']) {
        $low_stock_count++;
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PVCFC DMS - Quản Lý Tồn Kho</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f4f6f9; }
        .sidebar { min-height: 100vh; background-color: #343a40; }
        .sidebar a { color: #c2c7d0; text-decoration: none; padding: 10px 15px; display: block; border-radius: 5px; margin-bottom: 2px;}
        .sidebar a:hover, .sidebar a.active { background-color: #007bff; color: white; }
        .sidebar-heading { color: #6c757d; font-size: 0.8rem; text-transform: uppercase; padding: 10px 15px; margin-top: 10px;}
        .card-box { border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); border: none; }
        .row-low-stock { background-color: #fff3cd !important; }
        .row-out-stock { background-color: #f8d7da !important; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm px-4">
    <a class="navbar-brand fw-bold text-primary" href="dashboard.php">
        <i class="fas fa-leaf text-success"></i> PVCFC DMS
    </a>
</nav>

<div class="container-fluid">
    <div class="row">
        <nav class="col-md-2 d-none d-md-block sidebar py-3">
            <div class="position-sticky">
                <ul class="nav flex-column">
                    <li><a href="dashboard.php"><i class="fas fa-tachometer-alt me-2"></i> Tổng Quan</a></li>
                    <li><a href="orders.php"><i class="fas fa-shopping-cart me-2"></i> Quản lý Đơn hàng</a></li>
                    <div class="sidebar-heading">4. Sản phẩm & Tồn kho</div>
                    <li><a href="inventory.php" class="active"><i class="fas fa-boxes me-2"></i> Kiểm soát Tồn Kho</a></li>
                    <li><a href="warehouses.php"><i class="fas fa-warehouse me-2"></i> Danh sách Kho</a></li>
                </ul>
            </div>
        </nav>

        <main class="col-md-10 ms-sm-auto px-md-4 py-4">
            
            <div class="d-flex justify-content-between align-items-center pb-2 mb-4 border-bottom">
                <h1 class="h3">Theo dõi Tồn kho (Inventory Tracking)</h1>
                <div>
                    <button type="button" class="btn btn-success me-2" data-bs-toggle="modal" data-bs-target="#stockModal" onclick="setTransactionType('IN')">
                        <i class="fas fa-arrow-down me-1"></i> Nhập Kho
                    </button>
                    <button type="button" class="btn btn-warning text-dark" data-bs-toggle="modal" data-bs-target="#stockModal" onclick="setTransactionType('OUT')">
                        <i class="fas fa-arrow-up me-1"></i> Xuất Kho
                    </button>
                </div>
            </div>

            <div class="row mb-4 align-items-center">
                <div class="col-md-4">
                    <form action="inventory.php" method="GET" class="d-flex">
                        <select name="warehouse_id" class="form-select me-2" onchange="this.form.submit()">
                            <option value="0">-- Xem Tất Cả Các Kho --</option>
                            <?php foreach ($warehouses as $wh): ?>
                                <option value="<?= $wh['WarehouseID'] ?>" <?= ($selected_warehouse == $wh['WarehouseID']) ? 'selected' : '' ?>>
                                    Kho: <?= htmlspecialchars($wh['WarehouseName']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>
                <div class="col-md-8 d-flex justify-content-end gap-3">
                    <span class="badge bg-primary fs-6 p-2"><i class="fas fa-cubes"></i> Tổng SP (SKUs): <?= $total_skus ?></span>
                    <span class="badge bg-warning text-dark fs-6 p-2"><i class="fas fa-exclamation-triangle"></i> Sắp Hết Hàng: <?= $low_stock_count ?></span>
                    <span class="badge bg-danger fs-6 p-2"><i class="fas fa-times-circle"></i> Hết Hàng: <?= $out_of_stock_count ?></span>
                </div>
            </div>

            <div class="card card-box">
                <div class="card-body p-0">
                    <table class="table table-bordered table-hover align-middle mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th>Mã ERP</th>
                                <th>Tên Sản Phẩm</th>
                                <th>Vị trí Kho</th>
                                <th class="text-end">Tồn Hiện Tại</th>
                                <th class="text-end">Ngưỡng Cảnh Báo</th>
                                <th class="text-center">Trạng Thái</th>
                                <th>Cập nhật lần cuối</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($inventory_items) > 0): ?>
                                <?php foreach ($inventory_items as $item): 
                                    // Xử lý logic hiển thị màu sắc dòng (Highlighting)
                                    $row_class = '';
                                    $status_badge = '<span class="badge bg-success">Đủ hàng</span>';
                                    
                                    if ($item['Quantity'] == 0) {
                                        $row_class = 'row-out-stock';
                                        $status_badge = '<span class="badge bg-danger">Hết hàng</span>';
                                    } elseif ($item['Quantity'] <= $item['MinStockLevel']) {
                                        $row_class = 'row-low-stock';
                                        $status_badge = '<span class="badge bg-warning text-dark"><i class="fas fa-exclamation"></i> Sắp hết</span>';
                                    }
                                ?>
                                    <tr class="<?= $row_class ?>">
                                        <td class="fw-bold text-secondary"><?= htmlspecialchars($item['ERPProductCode']) ?></td>
                                        <td class="fw-bold"><?= htmlspecialchars($item['ProductName']) ?></td>
                                        <td><i class="fas fa-map-marker-alt text-danger me-1"></i> <?= htmlspecialchars($item['WarehouseName']) ?></td>
                                        <td class="text-end fs-5 fw-bold"><?= number_format($item['Quantity']) ?></td>
                                        <td class="text-end text-muted"><?= number_format($item['MinStockLevel']) ?></td>
                                        <td class="text-center"><?= $status_badge ?></td>
                                        <td class="text-muted small"><?= date('d/m/Y H:i', strtotime($item['UpdatedAt'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">Chưa có dữ liệu tồn kho tại kho này.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>

<div class="modal fade" id="stockModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="process_inventory.php" method="POST">
                <div class="modal-header">
                    <h5 class="modal-title" id="stockModalTitle">Giao Dịch Kho</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="transaction_type" id="modalTransactionType">
                    
                    <div class="mb-3">
                        <label class="form-label">Chọn Mã Tồn Kho (SKU - Kho)</label>
                        <select class="form-select" name="item_id" required>
                            <?php foreach ($inventory_items as $item): ?>
                                <option value="<?= $item['ItemID'] ?>">
                                    <?= htmlspecialchars($item['ProductName']) ?> (Kho: <?= htmlspecialchars($item['WarehouseName']) ?>) - Đang có: <?= $item['Quantity'] ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Số lượng (Quantity Change)</label>
                        <input type="number" name="quantity_change" class="form-control" min="1" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Lý do / Ghi chú (Reason)</label>
                        <textarea name="reason" class="form-control" rows="2" placeholder="Ví dụ: Nhập hàng từ nhà máy, Xuất hàng hỏng..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-primary" id="btnSubmitTransaction">Xác nhận</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Hàm thay đổi giao diện Modal tùy thuộc vào việc người dùng bấm Nhập hay Xuất
    function setTransactionType(type) {
        document.getElementById('modalTransactionType').value = type;
        if (type === 'IN') {
            document.getElementById('stockModalTitle').innerHTML = '<i class="fas fa-arrow-down text-success"></i> Nhập Kho Hàng Hóa';
            document.getElementById('btnSubmitTransaction').className = 'btn btn-success';
            document.getElementById('btnSubmitTransaction').innerText = 'Lưu Nhập Kho';
        } else {
            document.getElementById('stockModalTitle').innerHTML = '<i class="fas fa-arrow-up text-warning"></i> Xuất Kho Hàng Hóa';
            document.getElementById('btnSubmitTransaction').className = 'btn btn-warning text-dark';
            document.getElementById('btnSubmitTransaction').innerText = 'Lưu Xuất Kho';
        }
    }
</script>
</body>
</html>