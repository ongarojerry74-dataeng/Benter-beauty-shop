<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
require_role('admin', true);
post_guard();
$id = (int) ($_POST['id'] ?? 0);
db()->prepare("UPDATE saloonist_profiles SET is_active = 1 - is_active WHERE user_id = ?")->execute([$id]);
db()->prepare("UPDATE users u JOIN saloonist_profiles p ON p.user_id = u.id SET u.is_active = p.is_active WHERE u.id = ?")->execute([$id]);
json_out(['ok' => true, 'message' => 'Saloonist status updated.', 'reload' => true]);