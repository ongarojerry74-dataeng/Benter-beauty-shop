<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
require_once dirname(__DIR__) . '/lib/account.php';

$u = user();
if (!$u) json_out(['ok' => false, 'message' => 'Please log in again.', 'login' => true], 401);
post_guard();

[$ok, $res] = save_avatar($_FILES['photo'] ?? [], (int) $u['id']);
if (!$ok) json_out(['ok' => false, 'message' => $res]);

$old = db()->prepare('SELECT avatar FROM users WHERE id = ?');
$old->execute([$u['id']]);
$prev = $old->fetchColumn() ?: null;

db()->prepare('UPDATE users SET avatar = ? WHERE id = ?')->execute([$res, $u['id']]);
delete_avatar_file($prev);
json_out(['ok' => true, 'message' => 'Profile photo updated.', 'user' => ['avatar' => avatar_url($res)], 'refresh' => true]);