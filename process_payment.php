<?php
require_once __DIR__ . '/connect.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: invoices.php');
    exit;
}
if (!$pdo) die('Không thể kết nối database.');

$invoiceId = (int)($_POST['invoice_id'] ?? 0);
$amount = max(1, (float)($_POST['amount'] ?? 0));
$methodId = (int)($_POST['payment_method_id'] ?? 0);

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT i.InvoiceID, i.OrderID, i.TotalAmount, COALESCE((SELECT SUM(p.AmountPaid) FROM Payments p WHERE p.InvoiceID = i.InvoiceID),0) AS PaidAmount
                           FROM Invoices i WHERE i.InvoiceID = :invoice AND i.IsDeleted = 0 FOR UPDATE");
    $stmt->execute([':invoice' => $invoiceId]);
    $invoice = $stmt->fetch();
    if (!$invoice) throw new Exception('Không tìm thấy hóa đơn.');

    $due = (float)$invoice['TotalAmount'] - (float)$invoice['PaidAmount'];
    if ($due <= 0) throw new Exception('Hóa đơn đã thanh toán đủ.');
    if ($amount > $due) throw new Exception('Số tiền thanh toán vượt quá số tiền còn nợ.');

    $pdo->prepare("INSERT INTO Payments (InvoiceID, PaymentMethodID, AmountPaid, CreatedAt)
                   VALUES (:invoice, :method, :amount, NOW())")
        ->execute([':invoice' => $invoiceId, ':method' => $methodId ?: null, ':amount' => $amount]);

    $newPaid = (float)$invoice['PaidAmount'] + $amount;
    if ($newPaid >= (float)$invoice['TotalAmount']) {
        $paidInvoiceStatus = safe_one("SELECT InvoiceStatusID FROM InvoiceStatuses WHERE IsDeleted = 0 AND (LOWER(StatusName) LIKE '%paid%' OR StatusName LIKE '%Đã%' OR StatusName LIKE '%Da%') ORDER BY InvoiceStatusID LIMIT 1", [], null);
        if ($paidInvoiceStatus) {
            $pdo->prepare("UPDATE Invoices SET InvoiceStatusID = :status, UpdatedAt = NOW() WHERE InvoiceID = :invoice")
                ->execute([':status' => $paidInvoiceStatus, ':invoice' => $invoiceId]);
        }
        $paidPaymentStatus = safe_one("SELECT PaymentStatusID FROM PaymentStatuses WHERE IsDeleted = 0 AND (LOWER(StatusName) LIKE '%paid%' OR StatusName LIKE '%Đã%' OR StatusName LIKE '%Da%') ORDER BY PaymentStatusID LIMIT 1", [], null);
        if ($paidPaymentStatus) {
            $pdo->prepare("UPDATE Orders SET PaymentStatusID = :status, UpdatedAt = NOW() WHERE OrderID = :order_id")
                ->execute([':status' => $paidPaymentStatus, ':order_id' => $invoice['OrderID']]);
        }
    }

    if (table_exists('AuditTrails')) {
        $pdo->prepare("INSERT INTO AuditTrails (UserID, TableName, Action, OldData, NewData, CreatedAt)
                       VALUES (NULL, 'Payments', 'INSERT_PAYMENT', :old_data, :new_data, NOW())")
            ->execute([
                ':old_data' => json_encode(['InvoiceID' => $invoiceId, 'PaidAmount' => (float)$invoice['PaidAmount']], JSON_UNESCAPED_UNICODE),
                ':new_data' => json_encode(['InvoiceID' => $invoiceId, 'AddedPayment' => $amount, 'NewPaidAmount' => $newPaid], JSON_UNESCAPED_UNICODE),
            ]);
    }

    $pdo->commit();
    header('Location: invoices.php?msg=paid&invoice_id=' . $invoiceId);
    exit;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    die('LỖI THANH TOÁN: ' . h($e->getMessage()));
}
