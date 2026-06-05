<?php
require_once __DIR__ . '/connect.php';
$pageTitle = 'Invoice Details';
$pageSubtitle = 'Priority prototype: invoice list, payment history, debt summary and payment transaction';

$q = trim($_GET['q'] ?? '');
$params = [];
$where = "i.IsDeleted = 0";
if ($q !== '') {
    $where .= " AND (CAST(i.InvoiceID AS CHAR) LIKE :q OR CAST(o.OrderID AS CHAR) LIKE :q OR c.CustomerName LIKE :q)";
    $params[':q'] = '%' . $q . '%';
}

$invoices = safe_all("SELECT
        i.InvoiceID,
        i.OrderID,
        i.IssuedAt,
        c.CustomerID,
        c.CustomerName,
        COALESCE(ins.StatusName, 'Unspecified') AS InvoiceStatus,
        i.TotalAmount,
        COALESCE((SELECT SUM(p.AmountPaid) FROM Payments p WHERE p.InvoiceID = i.InvoiceID), 0) AS PaidAmount,
        i.TotalAmount - COALESCE((SELECT SUM(p.AmountPaid) FROM Payments p WHERE p.InvoiceID = i.InvoiceID), 0) AS DueAmount
    FROM Invoices i
    JOIN Orders o ON o.OrderID = i.OrderID
    JOIN Customers c ON c.CustomerID = o.CustomerID
    LEFT JOIN InvoiceStatuses ins ON ins.InvoiceStatusID = i.InvoiceStatusID
    WHERE {$where}
    ORDER BY i.IssuedAt DESC
    LIMIT 80", $params);

$selectedId = (int)($_GET['invoice_id'] ?? ($invoices[0]['InvoiceID'] ?? 0));
$selected = null;
foreach ($invoices as $inv) if ((int)$inv['InvoiceID'] === $selectedId) $selected = $inv;

$payments = $selectedId ? safe_all("SELECT p.PaymentID, p.CreatedAt, p.AmountPaid, COALESCE(pm.MethodName, 'Unknown') AS MethodName
    FROM Payments p LEFT JOIN PaymentMethods pm ON pm.PaymentMethodID = p.PaymentMethodID
    WHERE p.InvoiceID = :invoice ORDER BY p.CreatedAt DESC", [':invoice' => $selectedId]) : [];
$methods = safe_all("SELECT PaymentMethodID, MethodName FROM PaymentMethods WHERE IsDeleted = 0 ORDER BY MethodName");

$totalInvoice = 0; $totalPaid = 0; $totalDue = 0;
foreach ($invoices as $i) { $totalInvoice += (float)$i['TotalAmount']; $totalPaid += (float)$i['PaidAmount']; $totalDue += (float)$i['DueAmount']; }

function invoice_badge($status, $due = null) {
    if ($due !== null && (float)$due <= 0) return 'badge-success';
    $s = mb_strtolower((string)$status);
    if (str_contains($s, 'paid') || str_contains($s, 'đã')) return 'badge-success';
    if (str_contains($s, 'over') || str_contains($s, 'late') || str_contains($s, 'quá')) return 'badge-danger';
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
            <?php if (!empty($_GET['msg'])): ?><div class="alert alert-success border-0 rounded-4 shadow-sm mb-4"><i class="fa-solid fa-circle-check me-2"></i>Payment transaction completed and status updated.</div><?php endif; ?>

            <section class="kpi-grid">
                <article class="kpi-card"><div class="kpi-icon"><i class="fa-solid fa-file-invoice-dollar"></i></div><div class="kpi-label">Invoice Total</div><div class="kpi-value"><?= money_vnd($totalInvoice) ?></div><div class="kpi-foot">Invoices table</div></article>
                <article class="kpi-card"><div class="kpi-icon"><i class="fa-solid fa-money-check-dollar"></i></div><div class="kpi-label">Paid Amount</div><div class="kpi-value"><?= money_vnd($totalPaid) ?></div><div class="kpi-foot">Payments table</div></article>
                <article class="kpi-card"><div class="kpi-icon"><i class="fa-solid fa-scale-balanced"></i></div><div class="kpi-label">Total Debt</div><div class="kpi-value"><?= money_vnd($totalDue) ?></div><div class="kpi-foot">Invoice - Payment</div></article>
                <article class="kpi-card"><div class="kpi-icon"><i class="fa-solid fa-arrow-right-arrow-left"></i></div><div class="kpi-label">Payment Flow</div><div class="kpi-value" style="font-size:1.25rem;">TX 1.8</div><div class="kpi-foot">SELECT FOR UPDATE + COMMIT/ROLLBACK</div></article>
            </section>

            <section class="toolbar">
                <form class="filter-form" method="GET" action="invoices.php">
                    <input class="form-control-dms" type="search" name="q" value="<?= h($q) ?>" placeholder="Search invoice, order, customer..." style="min-width:360px;">
                    <button class="btn-dms btn-outline-dms" type="submit"><i class="fa-solid fa-magnifying-glass"></i> Search</button>
                    <?php if ($q !== ''): ?><a class="btn-dms btn-outline-dms" href="invoices.php">Clear</a><?php endif; ?>
                </form>
                <?php if ($selected): ?><button class="btn-dms btn-primary-dms" data-bs-toggle="modal" data-bs-target="#paymentModal"><i class="fa-solid fa-plus"></i> Add Payment</button><?php endif; ?>
            </section>

            <section class="grid-2">
                <div class="panel"><div class="panel-header"><h3 class="panel-title">Invoice List</h3><span class="badge-dms badge-info">Transaction 1.8 ready</span></div><div class="table-wrap"><table class="table-dms"><thead><tr><th>Invoice</th><th>Order</th><th>Customer</th><th>Total</th><th>Paid</th><th>Due</th><th>Status</th></tr></thead><tbody><?php if ($invoices): foreach ($invoices as $i): ?><tr><td><a href="invoices.php?invoice_id=<?= h($i['InvoiceID']) ?>"><strong>#INV-<?= h($i['InvoiceID']) ?></strong></a><br><small class="text-muted"><?= h(date('d/m/Y', strtotime($i['IssuedAt']))) ?></small></td><td><a href="orders.php?q=<?= h($i['OrderID']) ?>">#ORD-<?= h($i['OrderID']) ?></a></td><td><a href="customers.php?q=<?= urlencode($i['CustomerName']) ?>"><?= h($i['CustomerName']) ?></a></td><td><?= money_vnd($i['TotalAmount']) ?></td><td><?= money_vnd($i['PaidAmount']) ?></td><td><strong><?= money_vnd($i['DueAmount']) ?></strong></td><td><span class="badge-dms <?= invoice_badge($i['InvoiceStatus'], $i['DueAmount']) ?>"><?= (float)$i['DueAmount'] <= 0 ? 'Paid' : h($i['InvoiceStatus']) ?></span></td></tr><?php endforeach; else: ?><tr><td colspan="7" class="empty-state">Chưa có dữ liệu hóa đơn.</td></tr><?php endif; ?></tbody></table></div></div>

                <div class="panel"><div class="panel-header"><h3 class="panel-title">Invoice Details</h3><span class="badge-dms badge-muted">Payment History</span></div><div class="panel-body"><?php if ($selected): ?><div class="notice-list"><div class="notice-item"><span class="notice-dot"></span><div><strong>Invoice #INV-<?= h($selected['InvoiceID']) ?></strong><br><small class="text-muted">Linked order: #ORD-<?= h($selected['OrderID']) ?> · <?= h($selected['CustomerName']) ?></small></div></div><div class="notice-item warning"><span class="notice-dot"></span><div><strong>Invoice Total</strong><br><?= money_vnd($selected['TotalAmount']) ?></div></div><div class="notice-item"><span class="notice-dot"></span><div><strong>Paid / Due</strong><br><?= money_vnd($selected['PaidAmount']) ?> paid · <?= money_vnd($selected['DueAmount']) ?> due</div></div></div><hr><h6 class="fw-bold">Payment History</h6><div class="notice-list"><?php if ($payments): foreach ($payments as $p): ?><div class="notice-item"><span class="notice-dot"></span><div><strong><?= money_vnd($p['AmountPaid']) ?></strong><br><small class="text-muted"><?= h($p['MethodName']) ?> · <?= h(date('d/m/Y H:i', strtotime($p['CreatedAt']))) ?></small></div></div><?php endforeach; else: ?><div class="empty-state">Chưa có thanh toán.</div><?php endif; ?></div><?php else: ?><div class="empty-state">Chưa có hóa đơn để hiển thị.</div><?php endif; ?></div></div>
            </section>
            <?php if (!empty($GLOBALS['DMS_QUERY_ERRORS'])): ?><section class="panel mt-4"><div class="panel-header"><h3 class="panel-title">Query errors</h3></div><div class="panel-body notice-list"><?php foreach (array_slice($GLOBALS['DMS_QUERY_ERRORS'], 0, 5) as $err): ?><div class="notice-item danger"><span class="notice-dot"></span><div><strong><?= h($err['error']) ?></strong><br><small class="text-muted"><?= h($err['sql']) ?></small></div></div><?php endforeach; ?></div></section><?php endif; ?>
        </main>
    </div>
</div>

<?php if ($selected): ?>
<div class="modal fade" id="paymentModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><form action="process_payment.php" method="POST"><div class="modal-header"><h5 class="modal-title"><i class="fa-solid fa-money-check-dollar text-success me-2"></i>Add Payment <span class="badge-dms badge-info">Transaction 1.8</span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><input type="hidden" name="invoice_id" value="<?= h($selected['InvoiceID']) ?>"><div class="mb-3"><label class="form-label">Amount</label><input class="form-control-dms w-100" type="number" name="amount" min="1" max="<?= h(max(1, (float)$selected['DueAmount'])) ?>" value="<?= h(max(1, (float)$selected['DueAmount'])) ?>" required></div><div class="mb-3"><label class="form-label">Payment Method</label><select class="form-select-dms w-100" name="payment_method_id"><option value="">Unknown</option><?php foreach ($methods as $m): ?><option value="<?= h($m['PaymentMethodID']) ?>"><?= h($m['MethodName']) ?></option><?php endforeach; ?></select></div><div class="alert alert-info rounded-4 border-0 mb-0">Hệ thống sẽ khóa invoice bằng FOR UPDATE, ghi Payments, cập nhật trạng thái nếu đã thanh toán đủ và ghi AuditTrails.</div></div><div class="modal-footer"><button class="btn-dms btn-outline-dms" type="button" data-bs-dismiss="modal">Cancel</button><button class="btn-dms btn-primary-dms" type="submit">Save Payment</button></div></form></div></div></div>
<?php endif; ?>
<?php include __DIR__ . '/includes/scripts.php'; ?>
</body>
</html>
