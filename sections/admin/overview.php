<?php
$p = db();
$stats = [
  ['👥 Clients', $p->query("SELECT COUNT(*) FROM users WHERE role='client'")->fetchColumn()],
  ['💇 Saloonists', $p->query("SELECT COUNT(*) FROM users WHERE role='saloonist'")->fetchColumn()],
  ['📅 Bookings', $p->query("SELECT COUNT(*) FROM bookings WHERE status <> 'awaiting_payment'")->fetchColumn()],
  ['💰 Deposits collected', money((float) $p->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='success'")->fetchColumn())],
];
?>
<h1 class="text-2xl font-bold text-brand-800">Admin overview</h1>
<div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-4 mt-6">
<?php foreach ($stats as [$l, $v]): ?><div class="card p-5"><p class="text-sm text-gray-500"><?= $l ?></p><p class="text-2xl font-bold text-brand-700 mt-1"><?= e((string) $v) ?></p></div><?php endforeach; ?>
</div>