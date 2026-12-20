<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
require_role('admin', true);
post_guard();
$sid = (int) ($_POST['saloonist_id'] ?? 0);
$days = (array) ($_POST['days'] ?? []);

$chk = db()->prepare("SELECT id FROM users WHERE id = ? AND role = 'saloonist'"); $chk->execute([$sid]);
if (!$chk->fetch()) json_out(['ok' => false, 'message' => 'Saloonist not found.']);

$up = db()->prepare('INSERT INTO saloonist_availability (saloonist_id, day_of_week, start_time, end_time, is_available)
    VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE start_time = VALUES(start_time), end_time = VALUES(end_time), is_available = VALUES(is_available)');
for ($d = 0; $d <= 6; $d++) {
    $row = $days[$d] ?? [];
    $start = $row['start'] ?? '09:00'; $end = $row['end'] ?? '17:00';
    if (!preg_match('/^\d{2}:\d{2}$/', $start) || !preg_match('/^\d{2}:\d{2}$/', $end) || $start >= $end)
        json_out(['ok' => false, 'message' => 'End time must be after start time for every day.']);
    $up->execute([$sid, $d, $start . ':00', $end . ':00', isset($row['on']) ? 1 : 0]);
}
json_out(['ok' => true, 'message' => 'Availability saved.']);