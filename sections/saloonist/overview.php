<?php
$st = db()->prepare("SELECT SUM(status='pending') pending, SUM(status='confirmed' AND appointment_date >= CURDATE()) upcoming, COUNT(DISTINCT client_id) clients
  FROM bookings WHERE saloonist_id = ? AND status <> 'awaiting_payment'");
$st->execute([$u['id']]); $s = $st->fetch();
?>
<h1 class="text-2xl font-bold text-brand-800">Welcome, <?= e(explode(' ', $u['name'])[0]) ?> 💇</h1>
<div class="grid sm:grid-cols-3 gap-4 mt-6">
  <div class="card p-5"><p class="text-sm text-gray-500">Awaiting your response</p><p class="text-3xl font-bold text-amber-600"><?= (int) $s['pending'] ?></p></div>
  <div class="card p-5"><p class="text-sm text-gray-500">Upcoming confirmed</p><p class="text-3xl font-bold text-brand-700"><?= (int) $s['upcoming'] ?></p></div>
  <div class="card p-5"><p class="text-sm text-gray-500">Clients served</p><p class="text-3xl font-bold text-brand-700"><?= (int) $s['clients'] ?></p></div>
</div>
<a href="#appointments" class="btn btn-primary mt-6">Review appointments</a>