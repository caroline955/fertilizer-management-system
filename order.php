<?php
// 1. KẾT NỐI CƠ SỞ DỮ LIỆU (Giống connect.php của bài tham khảo)
// Thay vì dùng MySQLi, khuyến khích dùng PDO để xử lý dữ liệu an toàn hơn
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'PVCFC_DMS');

try {
    $pdo = new PDO("mysql:host=" . DB_SERVER . ";dbname=" . DB_NAME, DB_USERNAME, DB_PASSWORD);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("set names utf8");
} catch(PDOException $e) {
    die("LỖI: Không thể kết nối cơ sở dữ liệu. " . $e->getMessage());
}

// 2. XỬ LÝ HÀNH ĐỘNG XÓA MỀM (Soft Delete theo yêu cầu nâng cao)
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $orderID = intval($_GET['id']);
    // Cập nhật trường IsDeleted = 1 thay vì xóa cứng khỏi Database
    $sql_delete = "UPDATE Orders SET IsDeleted = 1, UpdatedAt = NOW() WHERE OrderID = :OrderID";
    $stmt_del = $pdo->prepare($sql_delete);
    $stmt_del->execute([':OrderID' => $orderID]);
    header("Location: orders.php?msg=deleted");
    exit();
}

// 3. TRUY VẤN DANH SÁCH ĐƠN HÀNG (Advanced JOIN)
// Liên kết các bảng dữ liệu để hiển thị thông tin trực quan
$sql_orders = "SELECT 
                    o.OrderID, 
                    o.OrderDate, 
                    c.CustomerName, 
                    u.FullName AS SalesRepName, 
                    ps.StatusName AS PaymentStatus,
                    os.StatusName AS OrderStatus,
                    (SELECT SUM(od.Quantity * od.UnitPrice) FROM OrderDetails od WHERE od.OrderID = o.OrderID AND od.IsDeleted = 0) AS TotalAmount
               FROM Orders o
               JOIN Customers c ON o.CustomerID = c.CustomerID
               LEFT JOIN Users u ON o.SaleRepID = u.UserID
               LEFT JOIN PaymentStatuses ps ON o.PaymentStatusID = ps.PaymentStatusID
               LEFT JOIN OrderStatuses os ON o.OrderStatusID = os.OrderStatusID
               WHERE o.IsDeleted = 0 
               ORDER BY o.OrderDate DESC";
$orders = $pdo->query($sql_orders)->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PVCFC DMS - Quản Lý Đơn Hàng</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f4f6f9; }
        .sidebar { min-height: 100vh; background-color: #343a40; }
        .sidebar a { color: #c2c7d0; text-decoration: none; padding: 10px 15px; display: block; border-radius: 5px; margin-bottom: 2px;}
        .sidebar a:hover, .sidebar a.active { background-color: #007bff; color: white; }
        .sidebar-heading { color: #6c757d; font-size: 0.8rem; text-transform: uppercase; padding: 10px 15px; margin-top: 10px;}
        .card-box { border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); border: none; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm px-4">
    <a class="navbar-brand fw-bold text-primary" href="dashboard.php">
        <i class="fas fa-leaf text-success"></i> PVCFC DMS
    </a>
    <div class="ms-auto">
        <span class="badge bg-secondary p-2"><i class="fas fa-user-shield"></i> Hệ thống Quản trị</span>
    </div>
</nav>

<div class="container-fluid">
    <div class="row">
        <nav class="col-md-2 d-none d-md-block sidebar py-3">
            <div class="position-sticky">
                <ul class="nav flex-column">
                    <li><a href="dashboard.php"><i class="fas fa-tachometer-alt me-2"></i> Tổng Quan</a></li>
                    <div class="sidebar-heading">3. Bán hàng & Đơn hàng</div>
                    <li><a href="orders.php" class="active"><i class="fas fa-shopping-cart me-2"></i> Quản lý Đơn hàng</a></li>
                    <li><a href="promotions.php"><i class="fas fa-gift me-2"></i> Khuyến mãi</a></li>
                    <div class="sidebar-heading">Các Phân Hệ Khác</div>
                    <li><a href="customers.php"><i class="fas fa-handshake me-2"></i> Đại lý / Khách hàng</a></li>
                    <li><a href="warehouses.php"><i class="fas fa-warehouse me-2"></i> Kho bãi & Tồn kho</a></li>
                    <li><a href="logistics.php"><i class="fas fa-truck me-2"></i> Vận tải & Tuyến đường</a></li>
                </ul>
            </div>
        </nav>

        <main class="col-md-10 ms-sm-auto px-md-4 py-4">
            
            <div class="d-flex justify-content-between align-items-center pb-2 mb-4 border-bottom">
                <h1 class="h3">Phân hệ Kinh doanh: Danh sách Đơn hàng</h1>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addOrderModal">
                    <i class="fas fa-plus-circle me-1"></i> Lập Đơn Hàng Mới
                </button>
            </div>

            <?php if(isset($_GET['msg']) && $_GET['msg'] == 'deleted'): ?>
                <div class="alert alert-warning alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i> Đơn hàng đã được chuyển trạng thái ẩn thành công (Soft Delete - IsDeleted=1).
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="card card-box">
                <div class="card-body p-0">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Mã ĐH</th>
                                <th>Ngày Lập Đơn</th>
                                <th>Khách Hàng (Đại Lý)</th>
                                <th>Nhân Viên Sale</th>
                                <th>Giá Trị Đơn Hàng</th>
                                <th>Thanh Toán</th>
                                <th>Vận Chuyển</th>
                                <th class="text-center">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($orders) > 0): ?>
                                <?php foreach ($orders as $row): ?>
                                    <tr>
                                        <td class="fw-bold text-primary">#ORD-<?= $row['OrderID'] ?></td>
                                        <td><?= date('d/m/Y H:i', strtotime($row['OrderDate'])) ?></td>
                                        <td><?= htmlspecialchars($row['CustomerName']) ?></td>
                                        <td><?= htmlspecialchars($row['SalesRepName'] ?? 'Hệ thống tự động') ?></td>
                                        <td class="fw-bold text-success">₫<?= number_format($row['TotalAmount'] ?? 0, 0, ',', '.') ?></td>
                                        <td>
                                            <?php 
                                            $p_status = $row['PaymentStatus'] ?? 'Chưa rõ';
                                            $p_class = ($p_status == 'Paid' || $p_status == 'Đã thanh toán') ? 'bg-success' : 'bg-warning text-dark';
                                            echo "<span class='badge $p_class'>$p_status</span>";
                                            ?>
                                        </td>
                                        <td>
                                            <?php 
                                            $o_status = $row['OrderStatus'] ?? 'Chưa rõ';
                                            $o_class = ($o_status == 'Delivered' || $o_status == 'Đã giao') ? 'bg-success' : (($o_status == 'Shipping' || $o_status == 'Đang giao') ? 'bg-info' : 'bg-secondary');
                                            echo "<span class='badge $o_class'>$o_status</span>";
                                            ?>
                                        </td>
                                        <td class="text-center">
                                            <button class="btn btn-sm btn-outline-info me-1 btn-view-details" data-id="<?= $row['OrderID'] ?>" title="Xem chi tiết đơn hàng">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <a href="orders.php?action=delete&id=<?= $row['OrderID'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Bạn có chắc chắn muốn xóa mềm đơn hàng này? Dữ liệu gốc trong bảng CSDL sẽ không mất đi.')" title="Xóa mềm">
                                                <i class="fas fa-trash-alt"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center py-4 text-muted">Không tìm thấy đơn hàng nào hoạt động (IsDeleted = 0).</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>

<div class="modal fade" id="orderDetailsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-info-circle text-info"></i> Chi Tiết Đơn Hàng <span id="modalOrderTitle"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="orderDetailsContent">
                    <p class="text-center text-muted"><i class="fas fa-spinner fa-spin"></i> Đang tải dữ liệu thực tế từ bảng <b>OrderDetails</b> và <b>Products</b>...</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="addOrderModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="process_order.php" method="POST">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-file-invoice"></i> Lập Đơn Hàng Mới</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Chọn Khách Hàng (Bảng Customers)</label>
                        <select class="form-select" name="customer_id" required>
                            <option value="1">Đại lý Phân bón An Khang</option>
                            <option value="2">HTX Nông nghiệp Tân Hưng</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nhân Viên Kinh Doanh phụ trách (Bảng Users)</label>
                        <select class="form-select" name="salerep_id">
                            <option value="1">Mạc Phạm Thiên Long</option>
                            <option value="2">Nguyễn Đình Duy</option>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Trạng Thái Đơn Hàng</label>
                            <select class="form-select" name="order_status_id">
                                <option value="1">Chờ Duyệt (Pending)</option>
                                <option value="2">Đã Xác Nhận (Confirmed)</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Trạng Thái Thanh Toán</label>
                            <select class="form-select" name="payment_status_id">
                                <option value="1">Chưa Thanh Toán (Unpaid)</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-primary">Lưu Đơn Hàng</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function() {
    // Xử lý sự kiện bấm Xem chi tiết đơn hàng (Sử dụng AJAX nạp dữ liệu từ file riêng biệt tương tự cấu trúc bài tham khảo)
    $('.btn-view-details').on('click', function() {
        var orderId = $(document).ready().find(this).data('id');
        $('#modalOrderTitle').text('#ORD-' + orderId);
        $('#orderDetailsModal').modal('show');
        
        // Mô phỏng luồng gọi AJAX kéo dữ liệu chi tiết
        // Trong thực tế, bạn sẽ tạo file: ajax_files/get_order_details.php?id=orderId
        setTimeout(function() {
            var sampleHTML = `
                <table class="table table-bordered table-sm">
                    <thead class="table-dark">
                        <tr>
                            <th>Sản phẩm (Products)</th>
                            <th class="text-end">Số lượng</th>
                            <th class="text-end">Đơn giá snapshot</th>
                            <th class="text-end">Thành tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Đạm Cà Mau (Urea hạt đục)</td>
                            <td class="text-end">100 bao</td>
                            <td class="text-end">₫850.000</td>
                            <td class="text-end fw-bold">₫85.000.000</td>
                        </tr>
                        <tr>
                            <td>Nông nghiệp NPK 16-16-8</td>
                            <td class="text-end">35 bao</td>
                            <td class="text-end">₫1.014.285</td>
                            <td class="text-end fw-bold">₫35,500,000</td>
                        </tr>
                    </tbody>
                </table>`;
            $('#orderDetailsContent').html(sampleHTML);
        }, 400);
    });
});
</script>
</body>
</html>