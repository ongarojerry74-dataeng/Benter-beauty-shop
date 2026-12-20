<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
require_once dirname(__DIR__) . '/lib/booking.php';

$raw = file_get_contents('php://input');
$cb  = json_decode($raw, true)['Body']['stkCallback'] ?? null;
header('Content-Type: application/json');

if ($cb) {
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