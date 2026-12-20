<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
require_once dirname(__DIR__) . '/lib/booking.php';
require_once dirname(__DIR__) . '/lib/payment.php';

$ref = preg_replace('/[^A-Za-z0-9]/', '', (string) ($_GET['reference'] ?? ''));
$data = $ref ? paystack_verify($ref) : null;

if ($data && ($data['status'] ?? '') === 'success') {
    $ok = finalize_payment($ref, (string) ($data['id'] ?? $ref), ((float) $data['amount']) / 100);
    flash($ok ? 'success' : 'error', $ok ? 'Payment received! Your appointment request has been sent. Check your email.' : 'Payment received, but the slot was taken. You will be refunded.');
} else {
    if ($ref) fail_payment($ref);
    flash('error', 'Payment was not completed. No booking was made.');
}
redirect('client/dashboard.php#appointments');