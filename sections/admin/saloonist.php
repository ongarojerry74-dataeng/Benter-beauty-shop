<?php
$specs = db()->query('SELECT * FROM specialities ORDER BY name')->fetchAll();
$rows = db()->query("SELECT u.id, u.full_name, u.email, u.phone, p.is_active, sp.name speciality FROM users u
  JOIN saloonist_profiles p ON p.user_id = u.id JOIN specialities sp ON sp.id = p.speciality_id ORDER BY u.full_name")->fetchAll();
?>
<h1 class="text-2xl font-bold text-brand-800">Saloonists</h1>
<div class="grid xl:grid-cols-3 gap-6 mt-6">
  <form class="card p-5 space-y-3 h-fit" data-api="admin_add_saloonist.php">
    <h2 class="font-semibold text-brand-700">Add saloonist</h2>
    <input class="input" name="full_name" placeholder="Full name" required>
    <input class="input" type="email" name="email" placeholder="Email" required>
    <input class="input" name="phone" placeholder="Phone (0712345678)" required>
    <select class="input" name="speciality_id" required><option value="">Speciality</option>
      <?php foreach ($specs as $s): ?><option value="<?= $s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select>
    <div class="password-field">
      <input class="input" type="password" name="password" placeholder="Initial password (8+ chars)" required>
      <button class="password-toggle" type="button" data-password-toggle aria-label="Show password" aria-pressed="false" title="Show password"><span aria-hidden="true">👁</span><span data-password-toggle-label>Show</span></button>
    </div>
    <button class="btn btn-primary w-full">Add saloonist</button>
  </form>
  <div class="card xl:col-span-2 overflow-x-auto">
    <table class="w-full text-sm">
      <thead class="bg-brand-100 text-brand-800 text-left"><tr><th class="p-3">Name</th><th class="p-3">Speciality</th><th class="p-3">Contact</th><th class="p-3">Status</th><th class="p-3"></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr class="border-t border-brand-100">
          <td class="p-3 font-medium"><?= e($r['full_name']) ?></td><td class="p-3"><?= e($r['speciality']) ?></td>
          <td class="p-3"><?= e($r['email']) ?><br><span class="text-gray-500"><?= e($r['phone']) ?></span></td>
          <td class="p-3"><?= $r['is_active'] ? '<span class="text-green-700">Active</span>' : '<span class="text-red-700">Inactive</span>' ?></td>
          <td class="p-3"><button class="btn btn-outline text-xs" data-act="admin_toggle_saloonist.php" data-id="<?= $r['id'] ?>"><?= $r['is_active'] ? 'Deactivate' : 'Activate' ?></button></td>
        </tr>
      <?php endforeach; if (!$rows): ?><tr><td class="p-4 text-gray-500" colspan="5">No saloonists yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>