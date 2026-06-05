<?php
$currentPage = basename($_SERVER['PHP_SELF']);
function is_active_page(array $pages): string {
    global $currentPage;
    return in_array($currentPage, $pages, true) ? 'active' : '';
}
?>
<aside class="sidebar">
    <a class="brand-card" href="dashboard.php">
        <img class="brand-logo" src="assets/img/pvcfc-logo.png" alt="PVCFC Logo">
        <div>
            <div class="brand-title">PVCFC DMS</div>
            <div class="brand-subtitle">Distribution Management System</div>
        </div>
    </a>

    <div class="sidebar-search">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input type="search" placeholder="Search for module...">
    </div>

    <div class="nav-section">Main</div>
    <a class="nav-link-dms <?= is_active_page(['dashboard.php']) ?>" href="dashboard.php">
        <i class="fa-solid fa-chart-line"></i><span>Dashboard</span>
    </a>

    <a class="nav-link-dms <?= is_active_page(['orders.php','order.php']) ?>" href="orders.php">
        <i class="fa-solid fa-cart-shopping"></i><span>Orders</span>
    </a>
    <?php if (is_active_page(['orders.php','order.php'])): ?>
        <a class="nav-sub" href="orders.php#create-order">Create New Order</a>
        <a class="nav-sub active" href="orders.php">Order List</a>
        <a class="nav-sub" href="#">Promotions</a>
    <?php endif; ?>

    <a class="nav-link-dms <?= is_active_page(['customers.php']) ?>" href="customers.php">
        <i class="fa-solid fa-users"></i><span>Customers</span>
    </a>
    <?php if (is_active_page(['customers.php'])): ?>
        <a class="nav-sub active" href="customers.php">List</a>
        <a class="nav-sub" href="#credit-risk">Credit Limits</a>
        <a class="nav-sub" href="#credit-risk">Credit Risk</a>
    <?php endif; ?>

    <div class="nav-section">Warehouse & Delivery</div>
    <a class="nav-link-dms <?= is_active_page(['inventory.php']) ?>" href="inventory.php">
        <i class="fa-solid fa-boxes-stacked"></i><span>Inventory</span>
    </a>
    <?php if (is_active_page(['inventory.php'])): ?>
        <a class="nav-sub active" href="inventory.php">View Inventory</a>
        <a class="nav-sub" href="#stockModal">Stock In / Out</a>
        <a class="nav-sub" href="#transaction-history">Transaction History</a>
    <?php endif; ?>

    <a class="nav-link-dms <?= is_active_page(['logistics.php']) ?>" href="logistics.php">
        <i class="fa-solid fa-truck-fast"></i><span>Logistics</span>
    </a>
    <?php if (is_active_page(['logistics.php'])): ?>
        <a class="nav-sub active" href="logistics.php">Route Plans</a>
        <a class="nav-sub" href="#vehicles">Vehicles & Drivers</a>
    <?php endif; ?>

    <div class="nav-section">Finance</div>
    <a class="nav-link-dms <?= is_active_page(['invoices.php']) ?>" href="invoices.php">
        <i class="fa-solid fa-file-invoice-dollar"></i><span>Invoices</span>
    </a>
    <a class="nav-link-dms <?= is_active_page(['reports.php']) ?>" href="reports.php">
        <i class="fa-solid fa-chart-pie"></i><span>Reports</span>
    </a>

    <div class="nav-section">System</div>
    <a class="nav-link-dms <?= is_active_page(['products.php']) ?>" href="products.php">
        <i class="fa-solid fa-seedling"></i><span>Products</span>
    </a>
    <a class="nav-link-dms <?= is_active_page(['db_check.php']) ?>" href="db_check.php">
        <i class="fa-solid fa-database"></i><span>DB Check</span>
    </a>
</aside>
