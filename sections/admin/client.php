<?php $rows = db()->query("SELECT full_name, email, phone, email_verified_at, created_at FROM users WHERE role='client' ORDER BY created_at DESC")->fetchAll(); ?>
<h1 class="text-2xl font-bold text-brand-800">Registered clients</h1>
<input class="input max-w-sm mt-4" placeholder="Search clients…" data-filter="clientsTable">
<div class="card mt-4 overflow-x-auto">
  <table id="clientsTable" class="w-full text-sm">
    <thead class="bg-brand-100 text-brand-800 text-left"><tr><th class="p-3">Name</th><th class="p-3">Email</th><th class="p-3">Phone</th><th class="p-3">Verified</th><th class="p-3">Joined</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr class="border-t border-brand-100"><td class="p-3 font-medium"><?= e($r['full_name']) ?></td><td class="p-3"><?= e($r['email']) ?></td><td class="p-3"><?= e($r['phone']) ?></td>
      <td class="p-3"><?= $r['email_verified_at'] ? '✅' : '⏳' ?></td><td class="p-3"><?= date('j M Y', strtotime($r['created_at'])) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>