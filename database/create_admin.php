<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
if (PHP_SAPI !== 'cli') exit('CLI only');

$email = (string) env('ADMIN_EMAIL');
$exists = db()->prepare('SELECT id FROM users WHERE email = ?');
$exists->execute([$email]);
if ($exists->fetch()) exit("Admin already exists.\n");

db()->prepare("INSERT INTO users (full_name,email,phone,password_hash,role,email_verified_at) VALUES (?,?,?,?, 'admin', NOW())")
    ->execute([env('ADMIN_NAME'), $email, normalize_phone((string) env('ADMIN_PHONE')) ?? '254700000000',
        password_hash((string) env('ADMIN_PASSWORD'), PASSWORD_DEFAULT)]);
echo "Admin created: $email\n";