<?php
$st = db()->prepare("SELECT b.*, s.full_name saloonist, GROUP_CONCAT(sv.name SEPARATOR ', ') services
  FROM bookings b JOIN users s ON s.id = b.saloonist_id
  JOIN booking_services bs ON bs.booking_id = b.id JOIN services sv ON sv.id = bs.service_id
  WHERE b.client_id = ? AND b.status <> 'awaiting_payment' GROUP BY b.id ORDER BY b.appointment_date DESC, b.appointment_time DESC");
$st->execute([$u['id']]); $rows = $st->fetchAll();
?>
<h1 class="text-2xl font-bold text-brand-800">My appointments</h1>
<div class="mt-6 space-y-4">
<?php if (!$rows): ?><div class="card p-6 text-gray-500">No appointments yet. <a href="#book" class="text-brand-700 font-semibold">Book one now</a>.</div><?php endif; ?>
<?php foreach ($rows as $r): ?>
  <div class="card p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div>
      <p class="font-semibold text-brand-700"><?= date('D, j M Y', strtotime($r['appointment_date'])) ?> · <?= date('g:i A', strtotime($r['appointment_time'])) ?></p>
      <p class="text-sm text-gray-600">With <?= e($r['saloonist']) ?> — <?= e($r['services']) ?></p>
      <p class="text-xs text-gray-500 mt-1">Total <?= money($r['total_amount']) ?> · Deposit paid <?= money($r['deposit_amount']) ?></p>
    </div>
    <?= badge($r['status']) ?>
  </div>
<?php endforeach; ?>
</div>