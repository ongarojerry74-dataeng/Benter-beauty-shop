<?php
$st = db()->prepare("SELECT b.*, c.full_name cname, c.email cemail, c.phone cphone, GROUP_CONCAT(sv.name SEPARATOR ', ') services
  FROM bookings b JOIN users c ON c.id = b.client_id
  JOIN booking_services bs ON bs.booking_id = b.id JOIN services sv ON sv.id = bs.service_id
  WHERE b.saloonist_id = ? AND b.status <> 'awaiting_payment' GROUP BY b.id
  ORDER BY (b.status='pending') DESC, b.appointment_date, b.appointment_time");
$st->execute([$u['id']]); $rows = $st->fetchAll();
?>
<h1 class="text-2xl font-bold text-brand-800">Appointments</h1>
<div class="mt-6 space-y-4">
<?php if (!$rows): ?><div class="card p-6 text-gray-500">No appointment requests yet.</div><?php endif; ?>
<?php foreach ($rows as $r): ?>
  <div class="card p-5">
    <div class="flex flex-wrap justify-between gap-2">
      <p class="font-semibold text-brand-700"><?= date('D, j M Y', strtotime($r['appointment_date'])) ?> · <?= date('g:i A', strtotime($r['appointment_time'])) ?></p>
      <?= badge($r['status']) ?>
    </div>
    <div class="grid sm:grid-cols-2 gap-3 mt-3 text-sm">
      <div><p class="text-gray-500">Client</p><p class="font-medium"><?= e($r['cname']) ?></p><p><?= e($r['cphone']) ?> · <?= e($r['cemail']) ?></p></div>
      <div><p class="text-gray-500">Services</p><p class="font-medium"><?= e($r['services']) ?></p><p>Total <?= money($r['total_amount']) ?> · Deposit <?= money($r['deposit_amount']) ?></p></div>
    </div>
    <?php if ($r['status'] === 'pending'): ?>
      <div class="mt-4 flex gap-2">
        <button class="btn btn-primary text-sm" data-act="appointment_action.php" data-id="<?= $r['id'] ?>" data-action="confirm">✔ Confirm</button>
        <button class="btn btn-outline text-sm" data-act="appointment_action.php" data-id="<?= $r['id'] ?>" data-action="decline" data-confirm="Decline this appointment? The client will be told to expect a refund.">✖ Decline</button>
      </div>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
</div>