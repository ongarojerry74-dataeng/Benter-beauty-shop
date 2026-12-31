<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
require_once dirname(__DIR__) . '/lib/booking.php';

$raw = file_get_contents('php://input');
$decoded = json_decode($raw, true);
$cb = is_array($decoded) ? ($decoded['Body']['stkCallback'] ?? null) : null;
header('Content-Type: application/json');

if (is_array($cb)) {
    $st = db()->prepare('SELECT reference FROM payments WHERE checkout_request_id = ?');
    $st->execute([$cb['CheckoutRequestID'] ?? '']);
    $ref = $st->fetchColumn();
    if ($ref) {
        if ((int) ($cb['ResultCode'] ?? 1) === 0) {
            $meta = [];
            foreach ($cb['CallbackMetadata']['Item'] ?? [] as $i) $meta[$i['Name']] = $i['Value'] ?? null;
            finalize_payment($ref, (string) ($meta['MpesaReceiptNumber'] ?? ''), (float) ($meta['Amount'] ?? 0));
        } else {
            fail_payment($ref);
        }
    }
}
echo json_encode(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);