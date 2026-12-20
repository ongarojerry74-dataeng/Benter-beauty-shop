<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
require_once dirname(__DIR__) . '/lib/booking.php';
require_role('client', true);
json_out(['ok' => true, 'slots' => available_slots((int) ($_GET['saloonist_id'] ?? 0), (string) ($_GET['date'] ?? ''))]);