<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
require_once dirname(__DIR__) . '/lib/account.php';

$u = user();
if (!$u) json_out(['ok' => false, 'message' => 'Please log in again.', 'login' => true], 401);
post_guard();

$name  = trim((string) ($_POST['full_name'] ?? ''));
$email = strtolower(trim((string) ($_POST['email'] ?? '')));
$phone = normalize_phone((string) ($_POST['phone'] ?? ''));
$cur   = (string) ($_POST['current_password'] ?? '');

if (!valid_name($name)) json_out(['ok' => false, 'message' => 'Enter a valid full name.']);
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) json_out(['ok' => false, 'message' => 'Enter a valid email address.']);
if (!$phone) json_out(['ok' => false, 'message' => 'Enter a valid Kenyan phone number (e.g. 0712345678).']);

$st = db()->prepare('SELECT * FROM users WHERE id = ?');
$st->execute([$u['id']]);
$row = $st->fetch();

$emailChanged = $email !== strtolower($row['email']);
if ($emailChanged) {
    if (!password_verify($cur, $row['password_hash'])) json_out(['ok' => false, 'message' => 'Enter your current password to change your email.']);
    $dup = db()->prepare('SELECT id FROM users WHERE email = ? AND id <> ?');
    $dup->execute([$email, $u['id']]);
    if ($dup->fetch()) json_out(['ok' => false, 'message' => 'That email is already in use.']);
}

db()->prepare('UPDATE users SET full_name = ?, email = ?, phone = ? WHERE id = ?')->execute([$name, $email, $phone, $u['id']]);
$_SESSION['user']['name']  = $name;
$_SESSION['user']['email'] = $email;

if ($emailChanged) {
    send_mail($row['email'], $row['full_name'], 'Your email address was changed',
        '<p>Your Benter Beauty account email was changed to <b>' . htmlspecialchars($email) . '</b>.</p>
         <p style="color:#b91c1c">If you did not make this change, contact the shop immediately.</p>');
}
json_out(['ok' => true, 'message' => 'Profile updated successfully.', 'user' => ['name' => $name]]);