<?php
require_once __DIR__ . '/connect.php';
$pageTitle = 'Customer Management';
$pageSubtitle = 'Customer list, credit limit, current debt and credit-risk analysis';
$GLOBALS['DMS_QUERY_ERRORS'] = [];

if (isset($_GET['action'], $_GET['id']) && $_GET['action'] === 'delete') {
    safe_exec("UPDATE Customers SET IsDeleted = 1, UpdatedAt = NOW() WHERE CustomerID = :id", [':id' => (int)$_GET['id']]);
    header('Location: customers.php?msg=deleted');
    exit();
}

$nameCol = first_existing_column('Customers', ['CustomerName', 'Name', 'FullName'], 'CustomerName');
$phoneCol = first_existing_column('Customers', ['Phone', 'PhoneNumber', 'ContactPhone'], null);
$addressCol = first_existing_column('Customers', ['Address', 'CustomerAddress'], null);
$createdCol = first_existing_column('Customers', ['CreatedAt', 'CreatedDate', 'JoinDate'], null);

$q = trim($_GET['q'] ?? '');
$params = [];
$where = column_exists('Customers', 'IsDeleted') ? "COALESCE(c.IsDeleted,0)=0" : "1=1";
if ($q !== '') {
    $searchFields = ["c.`$nameCol` LIKE :q"];
    if ($phoneCol) $searchFields[] = "c.`$phoneCol` LIKE :q";
    if ($addressCol) $searchFields[] = "c.`$addressCol` LIKE :q";
    $where .= ' AND (' . implode(' OR ', $searchFields) . ')';
    $params[':q'] = '%' . $q . '%';
}

$phoneSelect = $phoneCol ? "c.`$phoneCol` AS Phone" : "NULL AS Phone";
$addressSelect = $addressCol ? "c.`$addressCol` AS Address" : "NULL AS Address";
$createdSelect = $createdCol ? "c.`$createdCol` AS CreatedAt" : "NULL AS CreatedAt";

$customers = safe_all("SELECT
        c.CustomerID,
        c.`$nameCol` AS CustomerName,
        $phoneSelect,
        $addressSelect,
        $createdSelect
    FROM Customers c
    WHERE $where
    ORDER BY c.CustomerID DESC
    LIMIT 100", $params);

$creditCol = table_exists('CreditLimits') ? first_existing_column('CreditLimits', ['MaxLimit', 'CreditLimit', 'CreditLimitAmount', 'LimitAmount', 'Amount', 'MaxCredit'], null) : null;
$creditCustomerCol = table_exists('CreditLimits') ? first_existing_column('CreditLimits', ['CustomerID', 'CustomerId'], 'CustomerID') : null;
$paymentAmountCol = table_exists('Payments') ? first_existing_column('Payments', ['AmountPaid', 'PaymentAmount', 'Amount', 'PaidAmount'], null) : null;
$invoiceTotalCol = table_exists('Invoices') ? first_existing_column('Invoices', ['TotalAmount', 'InvoiceTotal', 'Amount'], null) : null;

function get_customer_credit_limit(int $customerId, ?string $creditCol, ?string $creditCustomerCol): float {
    if (!$creditCol || !$creditCustomerCol || !table_exists('CreditLimits')) return 0.0;
    $isDel = column_exists('CreditLimits', 'IsDeleted') ? 'AND COALESCE(IsDeleted,0)=0' : '';
    return (float)safe_one("SELECT COALESCE(`$creditCol`,0) FROM CreditLimits WHERE `$creditCustomerCol` = :id $isDel ORDER BY 1 DESC LIMIT 1", [':id' => $customerId], 0);
}

function get_customer_order_count(int $customerId): int {
    if (!table_exists('Orders') || !column_exists('Orders', 'CustomerID')) return 0;
    $isDel = column_exists('Orders', 'IsDeleted') ? 'AND COALESCE(IsDeleted,0)=0' : '';
    return (int)safe_one("SELECT COUNT(*) FROM Orders WHERE CustomerID = :id $isDel", [':id' => $customerId], 0);
}

function get_customer_debt(int $customerId, ?string $invoiceTotalCol, ?string $paymentAmountCol): float {
    if (!table_exists('Orders') || !table_exists('Invoices') || !$invoiceTotalCol) return 0.0;
    $orderDel = column_exists('Orders', 'IsDeleted') ? 'AND COALESCE(o.IsDeleted,0)=0' : '';
    $invoiceDel = column_exists('Invoices', 'IsDeleted') ? 'AND COALESCE(i.IsDeleted,0)=0' : '';
    $invoiceAmount = (float)safe_one("SELECT COALESCE(SUM(i.`$invoiceTotalCol`),0)
        FROM Invoices i JOIN Orders o ON o.OrderID = i.OrderID
        WHERE o.CustomerID = :id $orderDel $invoiceDel", [':id' => $customerId], 0);

    $paidAmount = 0.0;
    if (table_exists('Payments') && $paymentAmountCol) {
        $paidAmount = (float)safe_one("SELECT COALESCE(SUM(p.`$paymentAmountCol`),0)
            FROM Payments p
            JOIN Invoices i ON i.InvoiceID = p.InvoiceID
            JOIN Orders o ON o.OrderID = i.OrderID
            WHERE o.CustomerID = :id $orderDel $invoiceDel", [':id' => $customerId], 0);
    }
    return max(0, $invoiceAmount - $paidAmount);
}

$totalCredit = 0.0;
$totalDebt = 0.0;
$overLimit = 0;
foreach ($customers as &$c) {
    $c['CreditLimit'] = get_customer_credit_limit((int)$c['CustomerID'], $creditCol, $creditCustomerCol);
    $c['OrderCount'] = get_customer_order_count((int)$c['CustomerID']);
    $c['CurrentDebt'] = get_customer_debt((int)$c['CustomerID'], $invoiceTotalCol, $paymentAmountCol);
    if ((float)$c['CreditLimit'] <= 0) $c['CreditStatus'] = 'No Limit';
    elseif ((float)$c['CurrentDebt'] > (float)$c['CreditLimit']) $c['CreditStatus'] = 'Over Limit';
    elseif ((float)$c['CurrentDebt'] >= (float)$c['CreditLimit'] * 0.8) $c['CreditStatus'] = 'Near Limit';
    else $c['CreditStatus'] = 'Good';
    $totalCredit += (float)$c['CreditLimit'];
    $totalDebt += (float)$c['CurrentDebt'];
    if ($c['CreditStatus'] === 'Over Limit') $overLimit++;
}
unset($c);

$totalCustomers = table_count('Customers');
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
                    <div class="panel-header"><h3 class="panel-title">Customer Management <span class="badge-dms badge-info">Safe schema version</span></h3><span class="badge-dms badge-muted"><?= count($customers) ?> rows</span></div>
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
                                <tr><td colspan="8" class="empty-state">Không tìm thấy khách hàng. Hãy kiểm tra: <code>SELECT COUNT(*) FROM Customers;</code></td></tr>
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
                <section class="panel mt-4"><div class="panel-header"><h3 class="panel-title">Query errors</h3></div><div class="panel-body notice-list"><?php foreach (array_slice($GLOBALS['DMS_QUERY_ERRORS'], 0, 5) as $err): ?><div class="notice-item danger"><span class="notice-dot"></span><div><strong><?= h(is_array($err) ? $err['error'] : $err) ?></strong><?php if (is_array($err)): ?><br><small class="text-muted"><?= h($err['sql']) ?></small><?php endif; ?></div></div><?php endforeach; ?></div></section>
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
