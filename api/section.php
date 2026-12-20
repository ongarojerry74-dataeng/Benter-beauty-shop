<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
$allowed = [
    'client'    => ['overview', 'book', 'appointments'],
    'saloonist' => ['overview', 'appointments', 'clients'],
    'admin'     => ['overview', 'saloonists', 'availability', 'clients'],
];
$role = $_GET['r'] ?? ''; $s = $_GET['s'] ?? '';
if (!isset($allowed[$role]) || !in_array($s, $allowed[$role], true)) { http_response_code(404); exit('Section not found.'); }
$u = require_role($role, true);
$file = $role === 'admin' && $s === 'saloonists' ? 'saloonist' : $s;
require dirname(__DIR__) . "/sections/$role/$file.php";