<?php
$sals = db()->query("SELECT u.id, u.full_name FROM users u JOIN saloonist_profiles p ON p.user_id = u.id ORDER BY u.full_name")->fetchAll();
$days = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
?>
<h1 class="text-2xl font-bold text-brand-800">Saloonist availability</h1>
<p class="text-sm text-gray-600">Set working days and hours. Clients can only book inside these windows.</p>
<div class="grid lg:grid-cols-2 gap-6 mt-6">
<?php foreach ($sals as $s):
  $st = db()->prepare('SELECT * FROM saloonist_availability WHERE saloonist_id = ?'); $st->execute([$s['id']]);
  $av = []; foreach ($st->fetchAll() as $a) $av[$a['day_of_week']] = $a; ?>
  <form class="card p-5" data-api="admin_availability.php">
    <input type="hidden" name="saloonist_id" value="<?= $s['id'] ?>">
    <h2 class="font-semibold text-brand-700 mb-3"><?= e($s['full_name']) ?></h2>
    <div class="space-y-2 text-sm">
    <?php foreach ($days as $i => $d): $a = $av[$i] ?? ['is_available' => 0, 'start_time' => '09:00:00', 'end_time' => '17:00:00']; ?>
      <div class="flex items-center gap-2 flex-wrap">
        <label class="flex items-center gap-2 w-28"><input type="checkbox" name="days[<?= $i ?>][on]" <?= $a['is_available'] ? 'checked' : '' ?>> <?= $d ?></label>
        <input type="time" class="input !w-auto !py-1" name="days[<?= $i ?>][start]" value="<?= substr($a['start_time'], 0, 5) ?>">
        <span>to</span>
        <input type="time" class="input !w-auto !py-1" name="days[<?= $i ?>][end]" value="<?= substr($a['end_time'], 0, 5) ?>">
      </div>
    <?php endforeach; ?>
    </div>
    <button class="btn btn-primary w-full mt-4 text-sm">Save availability</button>
  </form>
<?php endforeach; if (!$sals): ?><div class="card p-6 text-gray-500">Add a saloonist first.</div><?php endif; ?>
</div>