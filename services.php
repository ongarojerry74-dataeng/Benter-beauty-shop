<?php
require_once __DIR__ . '/config/bootstrap.php';
$title = 'Services';
$rows = db()->query('SELECT s.*, sp.name AS speciality FROM services s JOIN specialities sp ON sp.id = s.speciality_id WHERE s.is_active = 1 ORDER BY sp.name, s.price')->fetchAll();
$groups = [];
foreach ($rows as $r) $groups[$r['speciality']][] = $r;
$u = user();
include __DIR__ . '/includes/header.php';
?>
<main class="max-w-7xl mx-auto px-4 py-10 flex-1 w-full">
  <h1 class="text-3xl font-bold text-brand-800">Our Services</h1>
  <p class="text-gray-600 mt-1">Browse freely. You'll need an account to book.</p>
  <?php foreach ($groups as $name => $items): ?>
    <h2 class="mt-10 mb-4 text-xl font-semibold text-brand-700"><?= e($name) ?></h2>
    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
      <?php foreach ($items as $s): ?>
        <div class="card p-5 flex flex-col">
          <h3 class="font-semibold"><?= e($s['name']) ?></h3>
          <p class="text-sm text-gray-600 mt-1 flex-1"><?= e($s['description']) ?></p>
          <p class="text-xs text-gray-500 mt-2">⏱ <?= (int) $s['duration_minutes'] ?> min</p>
          <div class="mt-3 flex items-center justify-between">
            <span class="font-bold text-brand-800"><?= money($s['price']) ?></span>
            <?php if ($u && $u['role'] === 'client'): ?>
              <a href="<?= url('client/dashboard.php#book') ?>" class="btn btn-primary text-sm">Book</a>
            <?php else: ?>
              <button class="btn btn-primary text-sm" onclick="document.getElementById('bookModal').classList.remove('hidden')">Book</button>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endforeach; ?>
</main>

<div id="bookModal" class="hidden fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
  <div class="card p-6 max-w-sm w-full text-center">
    <h3 class="text-xl font-bold text-brand-700">Create an account to book</h3>
    <p class="text-sm text-gray-600 mt-2">Register or log in to choose a saloonist, pick a time and book your service.</p>
    <div class="mt-5 flex flex-col gap-2">
      <a href="<?= url('register.php') ?>" class="btn btn-primary">Register</a>
      <a href="<?= url('login.php') ?>" class="btn btn-outline">I already have an account</a>
      <button class="text-sm text-gray-500 mt-1" onclick="document.getElementById('bookModal').classList.add('hidden')">Keep browsing</button>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
</body></html>