<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
require_once dirname(__DIR__) . '/lib/account.php';

$u = user();
if (!$u) json_out(['ok' => false, 'message' => 'Please log in again.', 'login' => true], 401);
post_guard();

$cur = (string) ($_POST['current_password'] ?? '');
$new = (string) ($_POST['new_password'] ?? '');
$cnf = (string) ($_POST['confirm_password'] ?? '');

$st = db()->prepare('SELECT password_hash, email, full_name FROM users WHERE id = ?');
$st->execute([$u['id']]);
$row = $st->fetch();

if (!password_verify($cur, $row['password_hash'])) json_out(['ok' => false, 'message' => 'Your current password is incorrect.']);
if (!strong_password($new)) json_out(['ok' => false, 'message' => 'New password must be 8+ characters with letters and numbers.']);
if ($new !== $cnf) json_out(['ok' => false, 'message' => 'New passwords do not match.']);
if ($new === $cur) json_out(['ok' => false, 'message' => 'Choose a password different from your current one.']);

db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $u['id']]);
session_regenerate_id(true);
password_changed_email($row['email'], $row['full_name']);
json_out(['ok' => true, 'message' => 'Password updated. A confirmation email has been sent.']);