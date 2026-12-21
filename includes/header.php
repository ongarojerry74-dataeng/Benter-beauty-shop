<?php
// Expects: $title (string). Optional: $dash (bool) for dashboard header.
$u = user();
$dash = $dash ?? false;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Benter Beauty Shop') ?> | Benter Beauty Shop</title>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Questrial&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<script>
tailwind.config = { theme: { extend: {
  colors: { brand: { 50:'#faf5ff',100:'#f3e8ff',200:'#e9d5ff',300:'#d8b4fe',400:'#c084fc',500:'#a855f7',600:'#9333ea',700:'#7e22ce',800:'#6b21a8',900:'#581c87' } },
  fontFamily: { heading: ['"Century Gothic"','Questrial','sans-serif'], body: ['Montserrat','sans-serif'] }
}}};
</script>
<style>
  body{font-family:'Montserrat',sans-serif;overflow-x:hidden}
  h1,h2,h3,h4,.font-heading{font-family:'Century Gothic',Questrial,sans-serif}
  .btn{display:inline-flex;align-items:center;justify-content:center;gap:.5rem;padding:.65rem 1.25rem;border-radius:.75rem;font-weight:600;transition:.2s}
  .btn-primary{background:#7e22ce;color:#fff}.btn-primary:hover{background:#6b21a8}
  .btn-outline{border:2px solid #7e22ce;color:#7e22ce}.btn-outline:hover{background:#f3e8ff}
  .input{width:100%;border:1px solid #d8b4fe;border-radius:.75rem;padding:.65rem .9rem;background:#fff}
  .input:focus{outline:2px solid #a855f7;border-color:transparent}
  .card{background:#fff;border-radius:1rem;box-shadow:0 4px 18px rgba(126,34,206,.08);border:1px solid #f3e8ff}
  .password-field{position:relative}
  .password-field .input{padding-right:5rem}
  .password-toggle{position:absolute;right:.65rem;top:50%;transform:translateY(-50%);display:inline-flex;align-items:center;gap:.25rem;color:#6b21a8;font-size:.75rem;font-weight:600;background:transparent;border:0;cursor:pointer;padding:.25rem}
  .password-toggle:focus-visible{outline:2px solid #a855f7;outline-offset:2px;border-radius:.25rem}
  .chat-launcher{position:fixed;right:1.25rem;bottom:1.25rem;z-index:60;width:3.5rem;height:3.5rem;border:0;border-radius:9999px;background:#7e22ce;color:#fff;font-size:1.5rem;box-shadow:0 8px 24px rgba(88,28,135,.35);cursor:pointer}
  .chat-launcher:hover{background:#6b21a8}
  .chat-panel{position:fixed;right:1.25rem;bottom:5.5rem;z-index:60;width:min(360px,calc(100vw - 2.5rem));height:min(520px,calc(100vh - 7rem));background:#fff;border:1px solid #e9d5ff;border-radius:1rem;box-shadow:0 12px 40px rgba(88,28,135,.25);overflow:hidden;display:flex;flex-direction:column}
  .chat-panel[hidden]{display:none}
  .chat-header{display:flex;justify-content:space-between;align-items:center;padding:.9rem 1rem;background:#7e22ce;color:#fff}
  .chat-header strong,.chat-header small{display:block}.chat-header small{margin-top:.15rem;color:#e9d5ff;font-size:.7rem}
  .chat-header button{border:0;background:transparent;color:#fff;font-size:1.5rem;cursor:pointer}
  .chat-messages{flex:1;overflow-y:auto;padding:1rem;background:#faf5ff}
  .chat-message{max-width:85%;margin-bottom:.75rem;padding:.65rem .8rem;border-radius:.75rem;font-size:.875rem;line-height:1.45;white-space:pre-wrap}
  .chat-user{margin-left:auto;background:#7e22ce;color:#fff;border-bottom-right-radius:.25rem}
  .chat-assistant{background:#fff;color:#374151;border:1px solid #e9d5ff;border-bottom-left-radius:.25rem}
  .chat-error{color:#991b1b;background:#fee2e2;border-color:#fecaca}
  .chat-form{display:flex;gap:.5rem;padding:.75rem;border-top:1px solid #e9d5ff}
  .chat-form input{min-width:0;flex:1;border:1px solid #d8b4fe;border-radius:.75rem;padding:.65rem .75rem}
  .chat-form input:focus{outline:2px solid #a855f7;border-color:transparent}
  .chat-form button{border:0;border-radius:.75rem;padding:.65rem .85rem;background:#7e22ce;color:#fff;font-weight:600;cursor:pointer}
  .chat-form button:disabled,.chat-form input:disabled{opacity:.65;cursor:not-allowed}
  @media(max-width:480px){
    .header-brand{font-size:1.05rem}
    .header-actions{gap:.35rem}
    .header-actions .btn{padding:.5rem .65rem;font-size:.78rem}
    .chat-panel{right:0;bottom:0;width:100vw;height:100dvh;border-radius:0;border:0}
    .chat-launcher{right:.75rem;bottom:.75rem}
    .chat-form{padding-bottom:max(.75rem,env(safe-area-inset-bottom))}
  }
</style>
</head>
<body class="bg-brand-50 text-gray-800 min-h-screen flex flex-col">

<header class="sticky top-0 z-40 bg-white/95 backdrop-blur border-b border-brand-100">
  <div class="max-w-7xl mx-auto px-4 h-16 flex items-center justify-between">
    <div class="flex items-center gap-3">
      <?php if ($dash): ?>
        <button id="menuBtn" class="lg:hidden p-2 rounded-lg hover:bg-brand-100" aria-label="Menu">☰</button>
      <?php endif; ?>
      <a href="<?= url() ?>" class="header-brand font-heading text-xl font-bold text-brand-700">💜 Benter Beauty</a>
    </div>

    <?php if (!$dash): ?>
    <nav class="hidden md:flex items-center gap-6 text-sm font-medium">
      <a class="hover:text-brand-700" href="<?= url('index.php') ?>">Home</a>
      <a class="hover:text-brand-700" href="<?= url('index.php#about') ?>">Our Story</a>
      <a class="hover:text-brand-700" href="<?= url('services.php') ?>">Services</a>
    </nav>
    <?php endif; ?>

    <div class="header-actions flex items-center gap-2">
      <?php if ($u): ?>
        <?php if (!$dash): ?><a class="btn btn-outline text-sm" href="<?= url($u['role'] . '/dashboard.php') ?>">Dashboard</a><?php endif; ?>
        <span class="hidden sm:inline text-sm text-gray-600"><?= e($u['name']) ?></span>
        <form method="post" action="<?= url('logout.php') ?>"><?= csrf_field() ?><button class="btn btn-primary text-sm">Logout</button></form>
      <?php else: ?>
        <a class="btn btn-outline text-sm" href="<?= url('login.php') ?>">Login</a>
        <a class="btn btn-primary text-sm" href="<?= url('register.php') ?>">Register</a>
      <?php endif; ?>
    </div>
  </div>
  <?php if (!$dash): ?>
  <nav class="md:hidden flex justify-center gap-6 text-sm font-medium pb-2">
    <a href="<?= url('index.php') ?>">Home</a><a href="<?= url('index.php#about') ?>">Our Story</a><a href="<?= url('services.php') ?>">Services</a>
  </nav>
  <?php endif; ?>
</header>

<div id="toast" class="fixed top-20 right-4 z-50 space-y-2"></div>
<script>window.BENTER_CHAT = {
  url: <?= json_encode(url('api/chat.php')) ?>,
  csrf: <?= json_encode(csrf()) ?>,
  uid: <?= json_encode($u['id'] ?? 0) ?>,
  name: <?= json_encode(explode(' ', $u['name'] ?? '')[0] ?: '') ?>
};</script>
<script src="<?= url('assets/js/password-toggle.js') ?>?v=2"></script>
<script src="<?= url('chatbot/chatbot.js') ?>?v=3" defer></script>
<?php foreach (flashes() as [$t, $m]): ?>
  <div class="max-w-2xl mx-auto mt-4 w-[92%] px-4 py-3 rounded-xl text-sm <?= $t === 'error' ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800' ?>"><?= e($m) ?></div>
<?php endforeach; ?>