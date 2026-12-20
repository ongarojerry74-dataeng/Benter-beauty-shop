<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
require_once dirname(__DIR__) . '/lib/mail.php';

require_role('admin', true);
post_guard();

$name  = trim($_POST['full_name'] ?? '');
$email = strtolower(trim($_POST['email'] ?? ''));
$phone = normalize_phone((string) ($_POST['phone'] ?? ''));
$spec  = (int) ($_POST['speciality_id'] ?? 0);
$pw    = (string) ($_POST['password'] ?? '');

if (!preg_match("/^[\p{L}][\p{L} .'-]{1,98}$/u", $name)) json_out(['ok' => false, 'message' => 'Enter a valid name.']);
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) json_out(['ok' => false, 'message' => 'Enter a valid email.']);
if (!$phone) json_out(['ok' => false, 'message' => 'Enter a valid phone number.']);
if (strlen($pw) < 8) json_out(['ok' => false, 'message' => 'Password must be at least 8 characters.']);

$s = db()->prepare('SELECT id FROM specialities WHERE id = ?'); $s->execute([$spec]);
if (!$s->fetch()) json_out(['ok' => false, 'message' => 'Select a speciality.']);
$e = db()->prepare('SELECT id FROM users WHERE email = ?'); $e->execute([$email]);
if ($e->fetch()) json_out(['ok' => false, 'message' => 'Email already in use.']);

$pdo = db(); $pdo->beginTransaction();
$pdo->prepare("INSERT INTO users (full_name,email,phone,password_hash,role,email_verified_at) VALUES (?,?,?,?, 'saloonist', NOW())")
    ->execute([$name, $email, $phone, password_hash($pw, PASSWORD_DEFAULT)]);
$id = (int) $pdo->lastInsertId();
$pdo->prepare('INSERT INTO saloonist_profiles (user_id, speciality_id) VALUES (?,?)')->execute([$id, $spec]);
$av = $pdo->prepare('INSERT INTO saloonist_availability (saloonist_id, day_of_week, is_available) VALUES (?,?,?)');
for ($d = 0; $d <= 6; $d++) $av->execute([$id, $d, $d === 0 ? 0 : 1]);   // default Mon–Sat, 09:00–17:00
$pdo->commit();

send_mail($email, $name, 'Your Benter Beauty saloonist account',
    '<p>Hi ' . htmlspecialchars($name) . ', your saloonist account is ready. Log in at <a href="' . url('login.php') . '">' . url('login.php') . '</a> with this email. The admin will share your password with you.</p>');
json_out(['ok' => true, 'message' => 'Saloonist added.', 'reload' => true, 'reset' => true]);