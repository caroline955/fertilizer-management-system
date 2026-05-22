<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PVCFC DMS - Bảng Điều Khiển</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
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
    <a class="navbar-brand fw-bold text-primary" href="#">
        <i class="fas fa-leaf text-success"></i> PVCFC DMS
    </a>
    <div class="ms-auto d-flex align-items-center">
        <div class="dropdown">
            <a href="#" class="text-dark text-decoration-none dropdown-toggle" data-bs-toggle="dropdown">
                <i class="fas fa-bell"></i>
                <span class="badge bg-danger rounded-pill">3</span> </a>
        </div>
        <div class="dropdown ms-4">
            <a href="#" class="text-dark text-decoration-none dropdown-toggle" data-bs-toggle="dropdown">
                <img src="https://ui-avatars.com/api/?name=Admin+User&background=0D8ABC&color=fff" class="rounded-circle" width="32">
                <span class="ms-2">Admin Cà Mau</span>
            </a>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="#"><i class="fas fa-user"></i> Hồ sơ (Users)</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item text-danger" href="logout.php"><i class="fas fa-sign-out-alt"></i> Đăng xuất</a></li>
            </ul>
        </div>
    </div>
</nav>

<div class="container-fluid">
    <div class="row">
        <nav class="col-md-2 d-none d-md-block sidebar py-3">
            <div class="position-sticky">
                <ul class="nav flex-column">
                    <li><a href="dashboard.php" class="active"><i class="fas fa-tachometer-alt me-2"></i> Tổng Quan</a></li>
                    
                    <div class="sidebar-heading">1. Hệ thống & Phân quyền</div>
                    <li><a href="users.php"><i class="fas fa-users-cog me-2"></i> Người dùng & Vai trò</a></li>
                    <li><a href="audit_trails.php"><i class="fas fa-history me-2"></i> Lịch sử truy cập</a></li>

                    <div class="sidebar-heading">2. Khách hàng & Tài chính</div>
                    <li><a href="customers.php"><i class="fas fa-handshake me-2"></i> Đại lý / Khách hàng</a></li>
                    <li><a href="invoices.php"><i class="fas fa-file-invoice-dollar me-2"></i> Hóa đơn & Thanh toán</a></li>

                    <div class="sidebar-heading">3. Bán hàng & Đơn hàng</div>
                    <li><a href="orders.php"><i class="fas fa-shopping-cart me-2"></i> Quản lý Đơn hàng</a></li>
                    <li><a href="promotions.php"><i class="fas fa-gift me-2"></i> Khuyến mãi</a></li>

                    <div class="sidebar-heading">4. Sản phẩm & Tồn kho</div>
                    <li><a href="products.php"><i class="fas fa-box me-2"></i> Sản phẩm & Bảng giá</a></li>
                    <li><a href="warehouses.php"><i class="fas fa-warehouse me-2"></i> Kho bãi & Tồn kho</a></li>

                    <div class="sidebar-heading">5-6. Vận tải & Đổi trả</div>
                    <li><a href="logistics.php"><i class="fas fa-truck me-2"></i> Điều phối xe & Tuyến</a></li>
                    <li><a href="returns.php"><i class="fas fa-undo me-2"></i> Quản lý Đổi trả</a></li>

                    <div class="sidebar-heading">7-8. Phân tích & Tích hợp</div>
                    <li><a href="analytics.php"><i class="fas fa-chart-pie me-2"></i> Phân tích Khách hàng</a></li>
                    <li><a href="erp_sync.php"><i class="fas fa-sync me-2"></i> Đồng bộ ERP</a></li>
                </ul>
            </div>
        </nav>

        <main class="col-md-10 ms-sm-auto px-md-4 py-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-2 mb-4 border-bottom">
                <h1 class="h3">Bảng Điều Khiển (Dashboard)</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <button type="button" class="btn btn-sm btn-outline-primary">
                        <i class="fas fa-download"></i> Xuất Báo Cáo
                    </button>
                </div>
            </div>

            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card card-box bg-primary text-white p-3 position-relative">
                        <h5>Đơn Hàng Mới</h5>
                        <h2 class="mb-0">1,245</h2>
                        <i class="fas fa-shopping-cart icon-box"></i>
                        <small class="mt-2 d-block">Truy vấn từ bảng <b>Orders</b></small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card card-box bg-success text-white p-3 position-relative">
                        <h5>Doanh Thu Trực Tiếp</h5>
                        <h2 class="mb-0">45.2 Tỷ</h2>
                        <i class="fas fa-chart-line icon-box"></i>
                        <small class="mt-2 d-block">Truy vấn từ bảng <b>Invoices</b></small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card card-box bg-warning text-dark p-3 position-relative">
                        <h5>Cảnh Báo Tồn Kho</h5>
                        <h2 class="mb-0">12 SKUs</h2>
                        <i class="fas fa-boxes icon-box text-dark"></i>
                        <small class="mt-2 d-block">Bảng <b>InventoryItems</b></small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card card-box bg-danger text-white p-3 position-relative">
                        <h5>Chuyến Xe Đang Chạy</h5>
                        <h2 class="mb-0">34</h2>
                        <i class="fas fa-truck-moving icon-box"></i>
                        <small class="mt-2 d-block">Bảng <b>VehicleAssignments</b></small>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-8">
                    <div class="card card-box">
                        <div class="card-header bg-white fw-bold d-flex justify-content-between align-items-center">
                            <span>Đơn hàng đang xử lý (Recent Orders)</span>
                            <a href="orders.php" class="btn btn-sm btn-primary">Xem tất cả</a>
                        </div>
                        <div class="card-body p-0">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Mã ĐH</th>
                                        <th>Khách hàng</th>
                                        <th>Tổng tiền</th>
                                        <th>Trạng thái (Payment)</th>
                                        <th>Trạng thái (Order)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>#ORD-1001</td>
                                        <td>Đại lý Phân bón An Khang</td>
                                        <td>₫ 120,500,000</td>
                                        <td><span class="badge bg-warning text-dark">Pending</span></td>
                                        <td><span class="badge bg-info">Shipping</span></td>
                                    </tr>
                                    <tr>
                                        <td>#ORD-1002</td>
                                        <td>HTX Tân Hưng</td>
                                        <td>₫ 85,000,000</td>
                                        <td><span class="badge bg-success">Paid</span></td>
                                        <td><span class="badge bg-success">Delivered</span></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card card-box">
                        <div class="card-header bg-white fw-bold">
                            Thông báo & Tích hợp ERP
                        </div>
                        <div class="card-body">
                            <ul class="list-group list-group-flush">
                                <li class="list-group-item px-0">
                                    <i class="fas fa-circle text-success small me-2"></i> 
                                    Đồng bộ ERP thành công <br><small class="text-muted">10 phút trước (Bảng ERPSyncLogs)</small>
                                </li>
                                <li class="list-group-item px-0">
                                    <i class="fas fa-circle text-danger small me-2"></i> 
                                    Kho Cà Mau sắp hết Ure hạt đục <br><small class="text-muted">Khoảng 1 giờ trước (Bảng Notifications)</small>
                                </li>
                                <li class="list-group-item px-0">
                                    <i class="fas fa-circle text-warning small me-2"></i> 
                                    Xe tải 69C-123.45 trễ lịch trình <br><small class="text-muted">Bảng RouteStops (ActualArrival quá hạn)</small>
                                </li>
                            </ul>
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