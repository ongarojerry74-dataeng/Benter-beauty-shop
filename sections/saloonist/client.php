<?php
$st = db()->prepare("SELECT c.full_name, c.email, c.phone, COUNT(*) visits, MAX(b.appointment_date) last_visit
  FROM bookings b JOIN users c ON c.id = b.client_id
  WHERE b.saloonist_id = ? AND b.status IN ('pending','confirmed','completed') GROUP BY c.id ORDER BY last_visit DESC");
$st->execute([$u['id']]); $rows = $st->fetchAll();
?>
<h1 class="text-2xl font-bold text-brand-800">My clients</h1>
<div class="card mt-6 overflow-x-auto">
  <table class="w-full text-sm">
    <thead class="bg-brand-100 text-brand-800 text-left"><tr><th class="p-3">Name</th><th class="p-3">Email</th><th class="p-3">Phone</th><th class="p-3">Bookings</th><th class="p-3">Last booking</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr class="border-t border-brand-100"><td class="p-3 font-medium"><?= e($r['full_name']) ?></td><td class="p-3"><?= e($r['email']) ?></td><td class="p-3"><?= e($r['phone']) ?></td><td class="p-3"><?= (int) $r['visits'] ?></td><td class="p-3"><?= date('j M Y', strtotime($r['last_visit'])) ?></td></tr>
    <?php endforeach; if (!$rows): ?><tr><td class="p-4 text-gray-500" colspan="5">No clients yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>