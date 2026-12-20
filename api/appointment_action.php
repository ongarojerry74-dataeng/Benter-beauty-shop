<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
require_once dirname(__DIR__) . '/lib/booking.php';

$u = require_role('saloonist', true);
post_guard();
$id = (int) ($_POST['id'] ?? 0);
$action = $_POST['action'] ?? '';
if (!in_array($action, ['confirm', 'decline'], true)) json_out(['ok' => false, 'message' => 'Invalid action.']);

$new = $action === 'confirm' ? 'confirmed' : 'declined';
$st = db()->prepare("UPDATE bookings SET status = ? WHERE id = ? AND saloonist_id = ? AND status = 'pending'");
$st->execute([$new, $id, $u['id']]);
if (!$st->rowCount()) json_out(['ok' => false, 'message' => 'Appointment not found or already handled.']);

$b = booking_details($id);
$when = date('l, j F Y', strtotime($b['appointment_date'])) . ' at ' . date('g:i A', strtotime($b['appointment_time']));
if ($new === 'confirmed') {
    send_mail($b['client_email'], $b['client_name'], 'Your appointment is confirmed',
        '<p>Great news! ' . htmlspecialchars($b['saloonist_name']) . ' confirmed your appointment for <b>' . $when . '</b>.</p>' . services_html($b['services']) .
        '<p>Balance to pay at the shop: <b>' . money($b['total_amount'] - $b['deposit_amount']) . '</b>.</p>');
} else {
    send_mail($b['client_email'], $b['client_name'], 'Appointment update',
        '<p>Unfortunately ' . htmlspecialchars($b['saloonist_name']) . ' cannot take your appointment on <b>' . $when . '</b>. Your deposit of ' .
        money($b['deposit_amount']) . ' will be refunded. Please book another time.</p>');
}
json_out(['ok' => true, 'message' => 'Appointment ' . $new . '.', 'reload' => true]);