<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
require_once dirname(__DIR__) . '/lib/account.php';

$u = user();
if (!$u) json_out(['ok' => false, 'message' => 'Please log in again.', 'login' => true], 401);
post_guard();

$old = db()->prepare('SELECT avatar FROM users WHERE id = ?');
$old->execute([$u['id']]);
$prev = $old->fetchColumn() ?: null;

db()->prepare('UPDATE users SET avatar = NULL WHERE id = ?')->execute([$u['id']]);
delete_avatar_file($prev);
json_out(['ok' => true, 'message' => 'Profile photo removed.', 'user' => ['avatar' => null], 'refresh' => true]);