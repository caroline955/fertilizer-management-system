<?php
require_once __DIR__ . '/connect.php';
$pageTitle = 'Customer Management';
$pageSubtitle = 'Priority prototype: customer list, revenue by customer, current debt and credit-risk analysis';

if (isset($_GET['action'], $_GET['id']) && $_GET['action'] === 'delete') {
    safe_exec("UPDATE Customers SET IsDeleted = 1, UpdatedAt = NOW() WHERE CustomerID = :id", [':id' => (int)$_GET['id']]);
    header('Location: customers.php?msg=deleted');
    exit();
}

$q = trim($_GET['q'] ?? '');
$params = [];
$where = "c.IsDeleted = 0";
if ($q !== '') {
    $where .= " AND (c.CustomerName LIKE :q OR c.Phone LIKE :q OR c.Address LIKE :q)";
    $params[':q'] = '%' . $q . '%';
}

// QUERY 4.1 + VIEW 4.4 - Customer revenue, credit limit and debt risk
$customers = safe_all("SELECT
        c.CustomerID,
        c.CustomerName,
        c.Phone,
        c.Address,
        c.CreatedAt,
        COALESCE(cl.MaxLimit, 0) AS CreditLimit,
        COUNT(DISTINCT o.OrderID) AS OrderCount,
        COALESCE(SUM(i.TotalAmount), 0) AS InvoiceAmount,
        COALESCE((SELECT SUM(p.AmountPaid)
                  FROM Payments p
                  JOIN Invoices ip ON ip.InvoiceID = p.InvoiceID
                  JOIN Orders op ON op.OrderID = ip.OrderID
                  WHERE op.CustomerID = c.CustomerID AND ip.IsDeleted = 0), 0) AS PaidAmount,
        COALESCE(SUM(i.TotalAmount), 0) - COALESCE((SELECT SUM(p.AmountPaid)
                  FROM Payments p
                  JOIN Invoices ip ON ip.InvoiceID = p.InvoiceID
                  JOIN Orders op ON op.OrderID = ip.OrderID
                  WHERE op.CustomerID = c.CustomerID AND ip.IsDeleted = 0), 0) AS CurrentDebt,
        CASE
            WHEN COALESCE(cl.MaxLimit, 0) = 0 THEN 'No Limit'
            WHEN (COALESCE(SUM(i.TotalAmount), 0) - COALESCE((SELECT SUM(p.AmountPaid)
                  FROM Payments p JOIN Invoices ip ON ip.InvoiceID = p.InvoiceID JOIN Orders op ON op.OrderID = ip.OrderID
                  WHERE op.CustomerID = c.CustomerID AND ip.IsDeleted = 0), 0)) > COALESCE(cl.MaxLimit, 0) THEN 'Over Limit'
            WHEN (COALESCE(SUM(i.TotalAmount), 0) - COALESCE((SELECT SUM(p.AmountPaid)
                  FROM Payments p JOIN Invoices ip ON ip.InvoiceID = p.InvoiceID JOIN Orders op ON op.OrderID = ip.OrderID
                  WHERE op.CustomerID = c.CustomerID AND ip.IsDeleted = 0), 0)) >= COALESCE(cl.MaxLimit, 0) * 0.8 THEN 'Near Limit'
            ELSE 'Good'
        END AS CreditStatus
    FROM Customers c
    LEFT JOIN CreditLimits cl ON cl.CustomerID = c.CustomerID AND cl.IsDeleted = 0
    LEFT JOIN Orders o ON o.CustomerID = c.CustomerID AND o.IsDeleted = 0
    LEFT JOIN Invoices i ON i.OrderID = o.OrderID AND i.IsDeleted = 0
    WHERE {$where}
    GROUP BY c.CustomerID, c.CustomerName, c.Phone, c.Address, c.CreatedAt, cl.MaxLimit
    ORDER BY CurrentDebt DESC, c.CustomerID DESC
    LIMIT 100", $params);

$totalCustomers = safe_one("SELECT COUNT(*) FROM Customers WHERE IsDeleted = 0", [], 0);
$totalCredit = safe_one("SELECT COALESCE(SUM(MaxLimit),0) FROM CreditLimits WHERE IsDeleted = 0", [], 0);
$totalDebt = 0;
$overLimit = 0;
foreach ($customers as $c) {
    $totalDebt += (float)$c['CurrentDebt'];
    if ($c['CreditStatus'] === 'Over Limit') $overLimit++;
}
$selected = $customers[0] ?? null;

function credit_badge($status) {
    if ($status === 'Good') return 'badge-success';
    if ($status === 'Near Limit') return 'badge-warning';
    if ($status === 'Over Limit') return 'badge-danger';
    return 'badge-muted';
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
                <div class="alert alert-success border-0 rounded-4 shadow-sm mb-4"><i class="fa-solid fa-circle-check me-2"></i>Customer action completed.</div>
            <?php endif; ?>

            <section class="kpi-grid">
                <article class="kpi-card"><div class="kpi-icon"><i class="fa-solid fa-users"></i></div><div class="kpi-label">Customers</div><div class="kpi-value"><?= number_format((float)$totalCustomers) ?></div><div class="kpi-foot">Read from Customers</div></article>
                <article class="kpi-card"><div class="kpi-icon"><i class="fa-solid fa-shield-halved"></i></div><div class="kpi-label">Credit Limit</div><div class="kpi-value"><?= money_vnd($totalCredit) ?></div><div class="kpi-foot">Read from CreditLimits</div></article>
                <article class="kpi-card"><div class="kpi-icon"><i class="fa-solid fa-money-bill-wave"></i></div><div class="kpi-label">Current Debt</div><div class="kpi-value"><?= money_vnd($totalDebt) ?></div><div class="kpi-foot">Invoices - Payments</div></article>
                <article class="kpi-card"><div class="kpi-icon"><i class="fa-solid fa-triangle-exclamation"></i></div><div class="kpi-label">Credit Risk</div><div class="kpi-value"><?= number_format($overLimit) ?></div><div class="kpi-foot">Over limit customers</div></article>
            </section>

            <section class="toolbar">
                <form class="filter-form" method="GET" action="customers.php">
                    <input class="form-control-dms" type="search" name="q" value="<?= h($q) ?>" placeholder="Search by customer, phone, address..." style="min-width:360px;">
                    <button class="btn-dms btn-outline-dms" type="submit"><i class="fa-solid fa-magnifying-glass"></i> Search</button>
                    <?php if ($q !== ''): ?><a class="btn-dms btn-outline-dms" href="customers.php">Clear</a><?php endif; ?>
                </form>
                <button class="btn-dms btn-primary-dms" data-bs-toggle="modal" data-bs-target="#addCustomerModal"><i class="fa-solid fa-plus"></i> Add New</button>
            </section>

            <section class="grid-2">
                <div class="panel" id="credit-risk">
                    <div class="panel-header"><h3 class="panel-title">Customer Management <span class="badge-dms badge-info">Query 4.1 / View 4.4</span></h3><span class="badge-dms badge-muted"><?= count($customers) ?> rows</span></div>
                    <div class="table-wrap">
                        <table class="table-dms">
                            <thead><tr><th>Customer</th><th>Phone</th><th>Credit Limit</th><th>Current Debt</th><th>Remaining</th><th>Orders</th><th>Status</th><th>Action</th></tr></thead>
                            <tbody>
                            <?php if ($customers): foreach ($customers as $c): $remaining = (float)$c['CreditLimit'] - (float)$c['CurrentDebt']; ?>
                                <tr>
                                    <td><strong>#CUS-<?= h($c['CustomerID']) ?></strong><br><?= h($c['CustomerName']) ?><br><small class="text-muted"><?= h($c['Address']) ?></small></td>
                                    <td><?= h($c['Phone'] ?: '-') ?></td>
                                    <td><?= money_vnd($c['CreditLimit']) ?></td>
                                    <td><strong><?= money_vnd($c['CurrentDebt']) ?></strong></td>
                                    <td><?= money_vnd($remaining) ?></td>
                                    <td><?= number_format((float)$c['OrderCount']) ?></td>
                                    <td><span class="badge-dms <?= credit_badge($c['CreditStatus']) ?>"><?= h($c['CreditStatus']) ?></span></td>
                                    <td><a class="btn-dms btn-outline-dms btn-sm" href="orders.php?q=<?= urlencode($c['CustomerName']) ?>">View Orders</a></td>
                                </tr>
                            <?php endforeach; else: ?>
                                <tr><td colspan="8" class="empty-state">Không tìm thấy khách hàng.</td></tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="panel">
                    <div class="panel-header"><h3 class="panel-title">Customer Profile</h3><a class="btn-dms btn-outline-dms" href="orders.php">View Order History</a></div>
                    <div class="panel-body">
                        <?php if ($selected): ?>
                            <div class="notice-list">
                                <div class="notice-item"><span class="notice-dot"></span><div><strong><?= h($selected['CustomerName']) ?></strong><br><small class="text-muted"><?= h($selected['Phone']) ?> · <?= h($selected['Address']) ?></small></div></div>
                                <div class="notice-item warning"><span class="notice-dot"></span><div><strong>Credit Limit</strong><br><?= money_vnd($selected['CreditLimit']) ?></div></div>
                                <div class="notice-item <?= $selected['CreditStatus']==='Over Limit' ? 'danger' : '' ?>"><span class="notice-dot"></span><div><strong>Current Debt</strong><br><?= money_vnd($selected['CurrentDebt']) ?> · <span class="badge-dms <?= credit_badge($selected['CreditStatus']) ?>"><?= h($selected['CreditStatus']) ?></span></div></div>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">Chưa có dữ liệu hồ sơ khách hàng trong bảng Customers.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </section>

            <?php if (!empty($GLOBALS['DMS_QUERY_ERRORS'])): ?>
                <section class="panel mt-4"><div class="panel-header"><h3 class="panel-title">Query errors</h3></div><div class="panel-body notice-list"><?php foreach (array_slice($GLOBALS['DMS_QUERY_ERRORS'], 0, 5) as $err): ?><div class="notice-item danger"><span class="notice-dot"></span><div><strong><?= h($err['error']) ?></strong><br><small class="text-muted"><?= h($err['sql']) ?></small></div></div><?php endforeach; ?></div></section>
            <?php endif; ?>
        </main>
    </div>
</div>

<div class="modal fade" id="addCustomerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="process_customer.php" method="POST">
                <div class="modal-header"><h5 class="modal-title"><i class="fa-solid fa-user-plus text-success me-2"></i>Add New Customer</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label">Customer Name</label><input class="form-control-dms w-100" name="customer_name" required></div>
                    <div class="mb-3"><label class="form-label">Phone</label><input class="form-control-dms w-100" name="phone"></div>
                    <div class="mb-3"><label class="form-label">Address</label><input class="form-control-dms w-100" name="address"></div>
                    <div class="mb-3"><label class="form-label">Credit Limit</label><input class="form-control-dms w-100" type="number" name="credit_limit" value="0" min="0"></div>
                </div>
                <div class="modal-footer"><button class="btn-dms btn-outline-dms" data-bs-dismiss="modal" type="button">Cancel</button><button class="btn-dms btn-primary-dms" type="submit">Save Customer</button></div>
            </form>
        </div>
    </div>
</div>
<?php include __DIR__ . '/includes/scripts.php'; ?>
</body>
</html>
