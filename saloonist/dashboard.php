<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
require_role('saloonist');
$role = 'saloonist'; $title = 'Saloonist Dashboard';
include dirname(__DIR__) . '/includes/dash_start.php';
include dirname(__DIR__) . '/includes/dash_end.php';