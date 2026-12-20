<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
$u = require_role('client', true);
$st = db()->prepare('SELECT p.status FROM payments p JOIN bookings b ON b.id = p.booking_id WHERE b.id = ? AND b.client_id = ? ORDER BY p.id DESC LIMIT 1');
$st->execute([(int) ($_GET['booking_id'] ?? 0), $u['id']]);
json_out(['ok' => true, 'status' => $st->fetchColumn() ?: 'failed']);