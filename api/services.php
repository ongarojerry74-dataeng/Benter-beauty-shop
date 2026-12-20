<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
require_role('client', true);
$sid = (int) ($_GET['saloonist_id'] ?? 0);
$st = db()->prepare('SELECT s.id, s.name, s.price, s.duration_minutes FROM services s
    JOIN saloonist_profiles p ON p.speciality_id = s.speciality_id AND p.user_id = ? AND p.is_active = 1
    WHERE s.is_active = 1 ORDER BY s.name');
$st->execute([$sid]);
json_out(['ok' => true, 'services' => $st->fetchAll()]);