<?php
require_once __DIR__ . '/connect.php';
$pageTitle = 'Invoice Details';
$pageSubtitle = 'Invoice list, linked order, payment history and customer debt summary';

$invoices = safe_all("SELECT
        i.InvoiceID,
        i.OrderID,
        i.IssuedAt,
        i.TotalAmount,
        c.CustomerName,
        COALESCE(st.StatusName, 'Open') AS InvoiceStatus,
        COALESCE((SELECT SUM(p.AmountPaid) FROM Payments p WHERE p.InvoiceID = i.InvoiceID), 0) AS PaidAmount
    FROM Invoices i
    JOIN Orders o ON o.OrderID = i.OrderID
    JOIN Customers c ON c.CustomerID = o.CustomerID
    LEFT JOIN InvoiceStatuses st ON st.InvoiceStatusID = i.InvoiceStatusID
    WHERE i.IsDeleted = 0
    ORDER BY i.IssuedAt DESC LIMIT 50");

$selectedId = (int)($_GET['id'] ?? ($invoices[0]['InvoiceID'] ?? 0));
$selected = null;
foreach ($invoices as $inv) {
    if ((int)$inv['InvoiceID'] === $selectedId) { $selected = $inv; break; }
}

$payments = $selected ? safe_all("SELECT p.CreatedAt, COALESCE(pm.MethodName, 'Unknown') AS MethodName, p.AmountPaid
    FROM Payments p LEFT JOIN PaymentMethods pm ON pm.PaymentMethodID = p.PaymentMethodID
    WHERE p.InvoiceID = :id ORDER BY p.CreatedAt DESC", [':id' => $selectedId]) : [];

$totalDebt = safe_one("SELECT COALESCE(SUM(i.TotalAmount),0) - COALESCE((SELECT SUM(p.AmountPaid) FROM Payments p JOIN Invoices i2 ON i2.InvoiceID=p.InvoiceID WHERE i2.IsDeleted=0),0) FROM Invoices i WHERE i.IsDeleted=0", [], 0);
$creditCol = table_exists('CreditLimits') ? first_existing_column('CreditLimits', ['MaxLimit','CreditLimit','CreditLimitAmount','LimitAmount','Amount','MaxCredit'], null) : null;
$totalCredit = $creditCol ? safe_one("SELECT COALESCE(SUM(`$creditCol`),0) FROM CreditLimits WHERE " . (column_exists('CreditLimits','IsDeleted') ? "COALESCE(IsDeleted,0)=0" : "1=1"), [], 0) : 0;

function invoice_badge($status) {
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
            <section class="grid-2">
                <div class="panel">
                    <div class="panel-header"><h3 class="panel-title">Invoice List</h3><span class="badge-dms badge-muted">Payments</span></div>
                    <div class="table-wrap">
                        <table class="table-dms">
                            <thead><tr><th>Invoice</th><th>Linked Order</th><th>Customer</th><th>Invoice Total</th><th>Paid</th><th>Status</th></tr></thead>
                            <tbody>
                            <?php if ($invoices): foreach ($invoices as $i): ?>
                                <tr>
                                    <td><a href="invoices.php?id=<?= h($i['InvoiceID']) ?>"><strong>#INV-<?= h($i['InvoiceID']) ?></strong></a><br><small class="text-muted"><?= h(date('d/m/Y', strtotime($i['IssuedAt']))) ?></small></td>
                                    <td>#ORD-<?= h($i['OrderID']) ?></td>
                                    <td><?= h($i['CustomerName']) ?></td>
                                    <td><strong><?= money_vnd($i['TotalAmount']) ?></strong></td>
                                    <td><?= money_vnd($i['PaidAmount']) ?></td>
                                    <td><span class="badge-dms <?= invoice_badge($i['InvoiceStatus']) ?>"><?= h($i['InvoiceStatus']) ?></span></td>
                                </tr>
                            <?php endforeach; else: ?>
                                <tr><td colspan="6" class="empty-state">Chưa có dữ liệu hóa đơn.</td></tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="panel">
                    <div class="panel-header"><h3 class="panel-title">Invoice Details</h3><span class="badge-dms badge-info">Debt Summary</span></div>
                    <div class="panel-body">
                        <?php if ($selected):
                            $due = (float)$selected['TotalAmount'] - (float)$selected['PaidAmount'];
                        ?>
                            <div class="notice-list">
                                <div class="notice-item"><span class="notice-dot"></span><div><strong>Invoice #INV-<?= h($selected['InvoiceID']) ?></strong><br><small class="text-muted">LINKED ORDER: #ORD-<?= h($selected['OrderID']) ?></small></div></div>
                                <div class="kpi-card"><div class="kpi-label">Customer</div><div class="fw-bold mt-2"><?= h($selected['CustomerName']) ?></div></div>
                                <div class="kpi-card"><div class="kpi-label">Payment Due</div><div class="kpi-value"><?= money_vnd($due) ?></div></div>
                                <div class="kpi-card"><div class="kpi-label">Invoice Total</div><div class="kpi-value"><?= money_vnd($selected['TotalAmount']) ?></div></div>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">Chọn một hóa đơn để xem chi tiết.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </section>

            <section class="grid-2 mt-4">
                <div class="panel">
                    <div class="panel-header"><h3 class="panel-title">Payment History</h3></div>
                    <div class="table-wrap">
                        <table class="table-dms">
                            <thead><tr><th>Date</th><th>Method</th><th>Amount</th><th>Notes</th></tr></thead>
                            <tbody>
                            <?php if ($payments): foreach ($payments as $p): ?>
                                <tr><td><?= h(date('d/m/Y H:i', strtotime($p['CreatedAt']))) ?></td><td><?= h($p['MethodName']) ?></td><td><strong><?= money_vnd($p['AmountPaid']) ?></strong></td><td>Recorded payment</td></tr>
                            <?php endforeach; else: ?>
                                <tr><td colspan="4" class="empty-state">Chưa có lịch sử thanh toán cho hóa đơn này.</td></tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="panel">
                    <div class="panel-header"><h3 class="panel-title">Customer Total Debt</h3></div>
                    <div class="panel-body notice-list">
                        <div class="kpi-card"><div class="kpi-label">Credit Limit</div><div class="kpi-value"><?= money_vnd($totalCredit) ?></div></div>
                        <div class="kpi-card"><div class="kpi-label">Total Debt</div><div class="kpi-value"><?= money_vnd($totalDebt) ?></div></div>
                    </div>
                </div>
            </section>
        </main>
    </div>
</div>
<?php include __DIR__ . '/includes/scripts.php'; ?>
</body>
</html>
