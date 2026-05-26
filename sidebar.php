
<nav class="col-md-2 d-none d-md-block sidebar py-3">
    <div class="position-sticky">
        <ul class="nav flex-column">
            <li><a href="dashboard.php" class="<?= $activePage === 'dashboard' ? 'active' : '' ?>"><i class="fas fa-tachometer-alt me-2"></i> Tổng Quan</a></li>
            <div class="sidebar-heading">1. Hệ thống</div>
            <li><a href="users.php" class="<?= $activePage === 'users' ? 'active' : '' ?>"><i class="fas fa-users-cog me-2"></i> Người dùng & Vai trò</a></li>
            <li><a href="audit_trails.php" class="<?= $activePage === 'audit_trails' ? 'active' : '' ?>"><i class="fas fa-history me-2"></i> Audit Trails</a></li>
            <div class="sidebar-heading">2. Khách hàng & Tài chính</div>
            <li><a href="customers.php" class="<?= $activePage === 'customers' ? 'active' : '' ?>"><i class="fas fa-handshake me-2"></i> Đại lý / Khách hàng</a></li>
            <li><a href="invoices.php" class="<?= $activePage === 'invoices' ? 'active' : '' ?>"><i class="fas fa-file-invoice-dollar me-2"></i> Hóa đơn & Thanh toán</a></li>
            <div class="sidebar-heading">3. Bán hàng & Tồn kho</div>
            <li><a href="orders.php" class="<?= $activePage === 'orders' ? 'active' : '' ?>"><i class="fas fa-shopping-cart me-2"></i> Quản lý Đơn hàng</a></li>
            <li><a href="products.php" class="<?= $activePage === 'products' ? 'active' : '' ?>"><i class="fas fa-box me-2"></i> Sản phẩm & Giá</a></li>
            <li><a href="inventory.php" class="<?= $activePage === 'inventory' ? 'active' : '' ?>"><i class="fas fa-boxes me-2"></i> Kiểm soát Tồn kho</a></li>
            <div class="sidebar-heading">4. Vận tải & Đổi trả</div>
            <li><a href="logistics.php" class="<?= $activePage === 'logistics' ? 'active' : '' ?>"><i class="fas fa-truck me-2"></i> Xe / Tuyến giao hàng</a></li>
            <li><a href="returns.php" class="<?= $activePage === 'returns' ? 'active' : '' ?>"><i class="fas fa-undo me-2"></i> Đơn hoàn trả</a></li>
        </ul>
    </div>
</nav>
