<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
require_once dirname(__DIR__) . '/lib/booking.php';
require_once dirname(__DIR__) . '/lib/payment.php';

$u = require_role('client', true);
post_guard();

$sid    = (int) ($_POST['saloonist_id'] ?? 0);
$date   = (string) ($_POST['date'] ?? '');
$time   = (string) ($_POST['time'] ?? '');
$method = (string) ($_POST['method'] ?? '');
$ids    = array_values(array_unique(array_map('intval', (array) ($_POST['services'] ?? []))));

if (!$sid || !$ids) json_out(['ok' => false, 'message' => 'Choose a saloonist and at least one service.']);
if (!preg_match('/^\d{2}:\d{2}$/', $time) || !in_array($time, available_slots($sid, $date), true))
    json_out(['ok' => false, 'message' => 'That time is no longer available. Pick another slot.']);
if (!in_array($method, ['paystack', 'mpesa'], true)) json_out(['ok' => false, 'message' => 'Choose a payment method.']);

$phone = null;
if ($method === 'mpesa') {
    $phone = normalize_phone((string) ($_POST['phone'] ?? ''));
    if (!$phone) json_out(['ok' => false, 'message' => 'Enter a valid M-Pesa number.']);
}

// Services must belong to the saloonist's speciality
$in = implode(',', array_fill(0, count($ids), '?'));
$st = db()->prepare("SELECT s.id, s.price FROM services s
    JOIN saloonist_profiles p ON p.speciality_id = s.speciality_id AND p.user_id = ? AND p.is_active = 1
    WHERE s.is_active = 1 AND s.id IN ($in)");
$st->execute(array_merge([$sid], $ids));
$svc = $st->fetchAll();
if (count($svc) !== count($ids)) json_out(['ok' => false, 'message' => 'Invalid service selection.']);

$total   = array_sum(array_column($svc, 'price'));
$deposit = max(1, ceil($total * (float) env('DEPOSIT_PERCENT', 30) / 100));
$ref     = 'BB' . strtoupper(bin2hex(random_bytes(6)));

$pdo = db();
$pdo->beginTransaction();
$pdo->prepare("INSERT INTO bookings (client_id,saloonist_id,appointment_date,appointment_time,total_amount,deposit_amount,status)
               VALUES (?,?,?,?,?,?, 'awaiting_payment')")->execute([$u['id'], $sid, $date, $time, $total, $deposit]);
$bid = (int) $pdo->lastInsertId();
$ins = $pdo->prepare('INSERT INTO booking_services (booking_id, service_id, price) VALUES (?,?,?)');
foreach ($svc as $s) $ins->execute([$bid, $s['id'], $s['price']]);
$pdo->prepare('INSERT INTO payments (booking_id, provider, reference, amount, phone) VALUES (?,?,?,?,?)')
    ->execute([$bid, $method, $ref, $deposit, $phone]);
$pdo->commit();

if ($method === 'paystack') {
    $link = paystack_init($u['email'], (float) $deposit, $ref);
    if (!$link) { fail_payment($ref); json_out(['ok' => false, 'message' => 'Could not start Paystack payment. Try again.']); }
    json_out(['ok' => true, 'method' => 'paystack', 'redirect' => $link]);
}

$checkout = stk_push($phone, (int) $deposit, $ref);
if (!$checkout) { fail_payment($ref); json_out(['ok' => false, 'message' => 'Could not send the M-Pesa prompt. Try again.']); }
$pdo->prepare('UPDATE payments SET checkout_request_id = ? WHERE reference = ?')->execute([$checkout, $ref]);
json_out(['ok' => true, 'method' => 'mpesa', 'booking_id' => $bid, 'message' => 'Check your phone and enter your M-Pesa PIN.']);