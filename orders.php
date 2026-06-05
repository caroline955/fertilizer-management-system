<?php
require_once __DIR__ . '/connect.php';
$pageTitle = 'Order List';
$pageSubtitle = 'Priority prototype: order summary view, create-order transaction and order-status update audit';

if (isset($_GET['action'], $_GET['id']) && $_GET['action'] === 'delete') {
    safe_exec("UPDATE Orders SET IsDeleted = 1, UpdatedAt = NOW() WHERE OrderID = :id", [':id' => (int)$_GET['id']]);
    safe_exec("INSERT INTO AuditTrails (UserID, TableName, Action, OldData, NewData, CreatedAt) VALUES (NULL, 'Orders', 'SOFT_DELETE', NULL, :data, NOW())", [':data' => json_encode(['OrderID'=>(int)$_GET['id']], JSON_UNESCAPED_UNICODE)]);
    header('Location: orders.php?msg=deleted');
    exit;
}

$keyword = trim($_GET['q'] ?? '');
$params = [];
$where = "o.IsDeleted = 0";
if ($keyword !== '') {
    $where .= " AND (CAST(o.OrderID AS CHAR) LIKE :kw OR c.CustomerName LIKE :kw OR COALESCE(u.FullName, '') LIKE :kw OR COALESCE(os.StatusName,'') LIKE :kw)";
    $params[':kw'] = '%' . $keyword . '%';
}

// VIEW 1.6 - Tổng hợp đơn hàng
$orders = safe_all("SELECT 
        o.OrderID,
        o.OrderDate,
        c.CustomerID,
        c.CustomerName,
        COALESCE(u.FullName, u.Username, 'System') AS SalesRepName,
        COALESCE(ps.StatusName, 'Unpaid') AS PaymentStatus,
        COALESCE(os.StatusName, 'Pending') AS OrderStatus,
        COALESCE(SUM(od.Quantity * od.UnitPrice), 0) AS TotalAmount,
        COUNT(od.OrderDetailID) AS LineCount
    FROM Orders o
    JOIN Customers c ON o.CustomerID = c.CustomerID
    LEFT JOIN Users u ON o.SaleRepID = u.UserID
    LEFT JOIN PaymentStatuses ps ON o.PaymentStatusID = ps.PaymentStatusID
    LEFT JOIN OrderStatuses os ON o.OrderStatusID = os.OrderStatusID
    LEFT JOIN OrderDetails od ON od.OrderID = o.OrderID AND od.IsDeleted = 0
    WHERE {$where}
    GROUP BY o.OrderID, o.OrderDate, c.CustomerID, c.CustomerName, u.FullName, u.Username, ps.StatusName, os.StatusName
    ORDER BY o.OrderDate DESC
    LIMIT 80", $params);

$customers = safe_all("SELECT CustomerID, CustomerName FROM Customers WHERE IsDeleted = 0 ORDER BY CustomerName LIMIT 200");
$userNameExpr = column_exists('Users', 'FullName') ? 'COALESCE(FullName, Username)' : 'Username';
$userWhere = column_exists('Users', 'IsDeleted') ? 'WHERE COALESCE(IsDeleted,0)=0' : '';
$salesReps = table_exists('Users') ? safe_all("SELECT UserID, $userNameExpr AS FullName FROM Users $userWhere ORDER BY FullName LIMIT 200") : [];
$orderStatuses = table_exists('OrderStatuses') ? safe_all("SELECT OrderStatusID, StatusName FROM OrderStatuses WHERE " . (column_exists('OrderStatuses','IsDeleted') ? "COALESCE(IsDeleted,0)=0" : "1=1") . " ORDER BY OrderStatusID") : [];
$paymentStatuses = table_exists('PaymentStatuses') ? safe_all("SELECT PaymentStatusID, StatusName FROM PaymentStatuses WHERE " . (column_exists('PaymentStatuses','IsDeleted') ? "COALESCE(IsDeleted,0)=0" : "1=1") . " ORDER BY PaymentStatusID") : [];
$productPriceExpr = product_price_expression('p');
$products = table_exists('Products') ? safe_all("SELECT p.ProductID, p.ProductName, $productPriceExpr AS BasePrice FROM Products p WHERE " . (column_exists('Products','IsDeleted') ? "COALESCE(p.IsDeleted,0)=0" : "1=1") . " ORDER BY p.ProductName LIMIT 200") : [];


$totalOrders = count($orders);
$totalAmount = 0;
$pendingOrders = 0;
foreach ($orders as $o) {
    $totalAmount += (float)$o['TotalAmount'];
    if (preg_match('/pending|chờ|new|processing/i', (string)$o['OrderStatus'])) $pendingOrders++;
}

function badge_for_status($status) {
    $s = mb_strtolower((string)$status);
    if (str_contains($s, 'paid') || str_contains($s, 'đã') || str_contains($s, 'delivered') || str_contains($s, 'complete')) return 'badge-success';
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
            <?php if (!empty($_GET['msg'])): ?>
                <div class="alert alert-success border-0 rounded-4 shadow-sm mb-4">
                    <i class="fa-solid fa-circle-check me-2"></i>
                    <?php if ($_GET['msg'] === 'success'): ?>Đơn hàng mới đã được tạo bằng transaction: Orders + OrderDetails + Inventory + Invoice.<?php endif; ?>
                    <?php if ($_GET['msg'] === 'deleted'): ?>Đơn hàng đã được ẩn bằng Soft Delete.<?php endif; ?>
                    <?php if ($_GET['msg'] === 'status_updated'): ?>Trạng thái đơn hàng đã cập nhật và ghi AuditTrails.<?php endif; ?>
                </div>
            <?php endif; ?>

            <section class="kpi-grid">
                <article class="kpi-card"><div class="kpi-icon"><i class="fa-solid fa-list-check"></i></div><div class="kpi-label">Orders shown</div><div class="kpi-value"><?= number_format($totalOrders) ?></div><div class="kpi-foot">VIEW 1.6</div></article>
                <article class="kpi-card"><div class="kpi-icon"><i class="fa-solid fa-sack-dollar"></i></div><div class="kpi-label">Order Value</div><div class="kpi-value"><?= money_vnd($totalAmount) ?></div><div class="kpi-foot">SUM quantity × unit price</div></article>
                <article class="kpi-card"><div class="kpi-icon"><i class="fa-solid fa-hourglass-half"></i></div><div class="kpi-label">Pending</div><div class="kpi-value"><?= number_format($pendingOrders) ?></div><div class="kpi-foot">Status update demo</div></article>
                <article class="kpi-card"><div class="kpi-icon"><i class="fa-solid fa-file-invoice"></i></div><div class="kpi-label">Create Flow</div><div class="kpi-value" style="font-size:1.35rem;">Order→Invoice</div><div class="kpi-foot">Procedure 1.3 prototype</div></article>
            </section>

            <section class="toolbar">
                <form class="filter-form" method="GET" action="orders.php">
                    <input class="form-control-dms" type="search" name="q" value="<?= h($keyword) ?>" placeholder="Search by order ID, customer, sales rep..." style="min-width: 360px;">
                    <button class="btn-dms btn-outline-dms" type="submit"><i class="fa-solid fa-magnifying-glass"></i> Search</button>
                    <?php if ($keyword !== ''): ?><a class="btn-dms btn-outline-dms" href="orders.php">Clear</a><?php endif; ?>
                </form>
                <button id="create-order" class="btn-dms btn-primary-dms" data-bs-toggle="modal" data-bs-target="#addOrderModal"><i class="fa-solid fa-plus"></i> Create New Order</button>
            </section>

            <section class="panel">
                <div class="panel-header"><h3 class="panel-title">Order Summary <span class="badge-dms badge-info">VIEW 1.6</span></h3><span class="badge-dms badge-muted">Showing <?= count($orders) ?> orders</span></div>
                <div class="table-wrap">
                    <table class="table-dms">
                        <thead><tr><th>Order ID</th><th>Created Date</th><th>Customer</th><th>Sales Rep</th><th>Total Amount</th><th>Payment</th><th>Status</th><th class="text-end">Action</th></tr></thead>
                        <tbody>
                        <?php if ($orders): foreach ($orders as $row): ?>
                            <tr>
                                <td><strong>#ORD-<?= h($row['OrderID']) ?></strong><br><small class="text-muted"><?= h($row['LineCount']) ?> lines</small></td>
                                <td><?= h(date('d/m/Y H:i', strtotime($row['OrderDate']))) ?></td>
                                <td><a href="customers.php?q=<?= urlencode($row['CustomerName']) ?>"><?= h($row['CustomerName']) ?></a></td>
                                <td><?= h($row['SalesRepName'] ?: 'System') ?></td>
                                <td><strong><?= money_vnd($row['TotalAmount']) ?></strong></td>
                                <td><span class="badge-dms <?= badge_for_status($row['PaymentStatus']) ?>"><?= h($row['PaymentStatus']) ?></span></td>
                                <td><span class="badge-dms <?= badge_for_status($row['OrderStatus']) ?>"><?= h($row['OrderStatus']) ?></span></td>
                                <td class="text-end">
                                    <button class="btn-dms btn-outline-dms btn-sm" type="button" data-bs-toggle="modal" data-bs-target="#detailModal<?= h($row['OrderID']) ?>"><i class="fa-regular fa-eye"></i></button>
                                    <button class="btn-dms btn-outline-dms btn-sm" type="button" data-bs-toggle="modal" data-bs-target="#statusModal<?= h($row['OrderID']) ?>"><i class="fa-solid fa-pen-to-square"></i></button>
                                    <a class="btn-dms btn-danger-dms btn-sm" href="orders.php?action=delete&id=<?= h($row['OrderID']) ?>" onclick="return confirmSoftDelete('Ẩn đơn hàng này bằng Soft Delete?')"><i class="fa-regular fa-trash-can"></i></a>
                                </td>
                            </tr>
                        <?php endforeach; else: ?>
                            <tr><td colspan="8" class="empty-state">Không tìm thấy đơn hàng phù hợp.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
            <?php if (!empty($GLOBALS['DMS_QUERY_ERRORS'])): ?>
                <section class="panel mt-4"><div class="panel-header"><h3 class="panel-title">Query errors</h3></div><div class="panel-body notice-list"><?php foreach (array_slice($GLOBALS['DMS_QUERY_ERRORS'], 0, 5) as $err): ?><div class="notice-item danger"><span class="notice-dot"></span><div><strong><?= h($err['error']) ?></strong><br><small class="text-muted"><?= h($err['sql']) ?></small></div></div><?php endforeach; ?></div></section>
            <?php endif; ?>
        </main>
    </div>
</div>

<?php foreach ($orders as $row):
    $details = safe_all("SELECT p.ProductName, od.Quantity, od.UnitPrice, od.Quantity * od.UnitPrice AS LineTotal
        FROM OrderDetails od JOIN Products p ON p.ProductID = od.ProductID
        WHERE od.OrderID = :id AND od.IsDeleted = 0", [':id' => $row['OrderID']]);
?>
<div class="modal fade" id="detailModal<?= h($row['OrderID']) ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title"><i class="fa-solid fa-receipt text-success me-2"></i>Order #ORD-<?= h($row['OrderID']) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <div class="grid-3 mb-3"><div class="kpi-card"><div class="kpi-label">Customer</div><div class="fw-bold mt-2"><?= h($row['CustomerName']) ?></div></div><div class="kpi-card"><div class="kpi-label">Payment</div><div class="mt-2"><span class="badge-dms <?= badge_for_status($row['PaymentStatus']) ?>"><?= h($row['PaymentStatus']) ?></span></div></div><div class="kpi-card"><div class="kpi-label">Total</div><div class="fw-bold mt-2"><?= money_vnd($row['TotalAmount']) ?></div></div></div>
            <div class="table-wrap"><table class="table-dms"><thead><tr><th>Product</th><th>Quantity</th><th>Unit Price</th><th>Line Total</th></tr></thead><tbody><?php if ($details): foreach ($details as $d): ?><tr><td><?= h($d['ProductName']) ?></td><td><?= number_format((float)$d['Quantity']) ?></td><td><?= money_vnd($d['UnitPrice']) ?></td><td><strong><?= money_vnd($d['LineTotal']) ?></strong></td></tr><?php endforeach; else: ?><tr><td colspan="4" class="empty-state">Chưa có chi tiết đơn hàng.</td></tr><?php endif; ?></tbody></table></div>
        </div>
        <div class="modal-footer"><button class="btn-dms btn-outline-dms" data-bs-dismiss="modal">Close</button></div>
    </div></div>
</div>
<div class="modal fade" id="statusModal<?= h($row['OrderID']) ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <form action="process_order_status.php" method="POST">
            <div class="modal-header"><h5 class="modal-title"><i class="fa-solid fa-pen-to-square text-success me-2"></i>Update Order Status #ORD-<?= h($row['OrderID']) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <input type="hidden" name="order_id" value="<?= h($row['OrderID']) ?>">
                <label class="form-label">New Order Status</label>
                <select class="form-select-dms w-100" name="order_status_id" required>
                    <?php foreach ($orderStatuses as $st): ?><option value="<?= h($st['OrderStatusID']) ?>" <?= $st['StatusName']===$row['OrderStatus']?'selected':'' ?>><?= h($st['StatusName']) ?></option><?php endforeach; ?>
                </select>
                <small class="text-muted d-block mt-2">Procedure 1.4 prototype: UPDATE Orders + INSERT AuditTrails.</small>
            </div>
            <div class="modal-footer"><button class="btn-dms btn-outline-dms" type="button" data-bs-dismiss="modal">Cancel</button><button class="btn-dms btn-primary-dms" type="submit">Update Status</button></div>
        </form>
    </div></div>
</div>
<?php endforeach; ?>

<div class="modal fade" id="addOrderModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content">
        <form action="process_order.php" method="POST">
            <div class="modal-header"><h5 class="modal-title"><i class="fa-solid fa-plus text-success me-2"></i>Create New Order <span class="badge-dms badge-info">Procedure 1.3</span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Customer</label><select class="form-select-dms w-100" name="customer_id" required><?php foreach ($customers as $c): ?><option value="<?= h($c['CustomerID']) ?>"><?= h($c['CustomerName']) ?></option><?php endforeach; ?></select></div>
                    <div class="col-md-6"><label class="form-label">Sales Rep</label><select class="form-select-dms w-100" name="salerep_id"><option value="">System</option><?php foreach ($salesReps as $u): ?><option value="<?= h($u['UserID']) ?>"><?= h($u['FullName']) ?></option><?php endforeach; ?></select></div>
                    <div class="col-md-6"><label class="form-label">Order Status</label><select class="form-select-dms w-100" name="order_status_id"><?php foreach ($orderStatuses as $s): ?><option value="<?= h($s['OrderStatusID']) ?>"><?= h($s['StatusName']) ?></option><?php endforeach; ?></select></div>
                    <div class="col-md-6"><label class="form-label">Payment Status</label><select class="form-select-dms w-100" name="payment_status_id"><?php foreach ($paymentStatuses as $s): ?><option value="<?= h($s['PaymentStatusID']) ?>"><?= h($s['StatusName']) ?></option><?php endforeach; ?></select></div>
                    <div class="col-md-8"><label class="form-label">Product</label><select class="form-select-dms w-100" name="product_id" required><?php foreach ($products as $p): ?><option value="<?= h($p['ProductID']) ?>"><?= h($p['ProductName']) ?> — <?= money_vnd($p['BasePrice']) ?></option><?php endforeach; ?></select></div>
                    <div class="col-md-4"><label class="form-label">Quantity</label><input class="form-control-dms w-100" type="number" name="quantity" value="1" min="1" required></div>
                </div>
                <div class="alert alert-info border-0 rounded-4 mt-3 mb-0">Transaction sẽ kiểm tra tín dụng, kiểm tra tồn kho, tạo Orders, OrderDetails, giảm InventoryItems và tạo Invoices. Nếu lỗi sẽ rollback.</div>
            </div>
            <div class="modal-footer"><button class="btn-dms btn-outline-dms" type="button" data-bs-dismiss="modal">Cancel</button><button class="btn-dms btn-primary-dms" type="submit">Save Order</button></div>
        </form>
    </div></div>
</div>
<?php include __DIR__ . '/includes/scripts.php'; ?>
</body>
</html>
