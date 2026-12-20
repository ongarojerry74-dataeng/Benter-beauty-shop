<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
$allowed = [
    'client'    => ['overview' => 'overview', 'book' => 'book', 'appointments' => 'appointments'],
    'saloonist' => ['overview' => 'overview', 'appointments' => 'appointments', 'clients' => 'client'],
    'admin'     => ['overview' => 'overview', 'saloonists' => 'saloonist', 'availability' => 'availability', 'clients' => 'client'],
];
$role = $_GET['r'] ?? ''; $s = $_GET['s'] ?? '';
if (!isset($allowed[$role][$s])) { http_response_code(404); exit('Section not found.'); }
$u = require_role($role, true);
$file = $allowed[$role][$s];
require dirname(__DIR__) . "/sections/$role/$file.php";