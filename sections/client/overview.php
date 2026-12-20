<?php
$pdo = db();
$c = $pdo->prepare("SELECT COUNT(*) total, SUM(status IN ('pending','confirmed') AND appointment_date >= CURDATE()) upcoming FROM bookings WHERE client_id = ? AND status <> 'awaiting_payment'");
$c->execute([$u['id']]); $s = $c->fetch();
$n = $pdo->prepare("SELECT b.*, s.full_name saloonist FROM bookings b JOIN users s ON s.id = b.saloonist_id
  WHERE b.client_id = ? AND b.status IN ('pending','confirmed') AND b.appointment_date >= CURDATE() ORDER BY b.appointment_date, b.appointment_time LIMIT 1");
$n->execute([$u['id']]); $next = $n->fetch();
?>
<h1 class="text-2xl font-bold text-brand-800">Hello, <?= e(explode(' ', $u['name'])[0]) ?> 💜</h1>
<p class="text-gray-600">Ready for your next glow-up?</p>
<div class="grid sm:grid-cols-3 gap-4 mt-6">
  <div class="card p-5"><p class="text-sm text-gray-500">Total bookings</p><p class="text-3xl font-bold text-brand-700"><?= (int) $s['total'] ?></p></div>
  <div class="card p-5"><p class="text-sm text-gray-500">Upcoming</p><p class="text-3xl font-bold text-brand-700"><?= (int) $s['upcoming'] ?></p></div>
  <a href="#book" class="card p-5 bg-brand-700 text-white flex items-center justify-center font-semibold hover:bg-brand-800">💄 Book an appointment</a>
</div>
<div class="card p-5 mt-6">
  <h2 class="font-semibold text-brand-700">Next appointment</h2>
  <?php if ($next): ?>
    <p class="mt-2"><?= date('l, j F Y', strtotime($next['appointment_date'])) ?> at <?= date('g:i A', strtotime($next['appointment_time'])) ?> with <b><?= e($next['saloonist']) ?></b> <?= badge($next['status']) ?></p>
  <?php else: ?><p class="mt-2 text-gray-500">No upcoming appointments.</p><?php endif; ?>
</div>