<?php
// Expects: $role, $title
$dash = true;
require __DIR__ . '/header.php';
$nav = nav_for($role);
?>
<div class="flex flex-1">
  <div id="overlay" class="fixed inset-0 bg-black/40 z-30 hidden lg:hidden"></div>
  <aside id="sidebar" class="fixed lg:sticky top-16 z-30 h-[calc(100vh-4rem)] w-64 shrink-0 bg-white border-r border-brand-100 p-4 overflow-y-auto transition-transform -translate-x-full lg:translate-x-0">
    <p class="text-xs uppercase tracking-wider text-brand-500 font-semibold mb-3"><?= e(ucfirst($role)) ?> Panel</p>
    <nav class="space-y-1">
      <?php foreach ($nav as $key => [$icon, $label]): ?>
        <a href="#<?= $key ?>" data-nav="<?= $key ?>" class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium text-gray-700 hover:bg-brand-100">
          <span><?= $icon ?></span><?= e($label) ?>
        </a>
      <?php endforeach; ?>
    </nav>
  </aside>
  <main class="flex-1 min-w-0 flex flex-col">
    <div id="section-root" class="flex-1 p-4 sm:p-6 lg:p-8"></div>
    <?php include __DIR__ . '/footer.php'; ?>
  </main>
</div>
<script>window.APP = { url: <?= json_encode(rtrim(url(), '/')) ?>, role: <?= json_encode($role) ?>, csrf: <?= json_encode(csrf()) ?> };</script>
<script src="<?= url('assets/js/app.js') ?>"></script>
<?php if ($role === 'client'): ?><script src="<?= url('assets/js/booking.js') ?>"></script><?php endif; ?>