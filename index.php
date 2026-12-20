<?php
require_once __DIR__ . '/config/bootstrap.php';
$title = 'Home';
$services = db()->query('SELECT s.name, s.price, s.description FROM services s WHERE s.is_active = 1 ORDER BY s.price DESC LIMIT 6')->fetchAll();
include __DIR__ . '/includes/header.php';
?>
<section class="bg-gradient-to-br from-brand-700 via-brand-600 to-brand-400 text-white">
  <div class="max-w-7xl mx-auto px-4 py-16 sm:py-24 text-center">
    <h1 class="text-4xl sm:text-6xl font-bold">Beauty that feels like you</h1>
    <p class="mt-4 text-lg text-brand-100 max-w-2xl mx-auto">Hair, nails, makeup and skin care by expert saloonists. Book your appointment online in minutes.</p>
    <div class="mt-8 flex flex-wrap justify-center gap-3">
      <a href="<?= url('services.php') ?>" class="btn bg-white text-brand-700">View Services</a>
      <a href="<?= url('register.php') ?>" class="btn border-2 border-white text-white hover:bg-white/10">Create Account</a>
    </div>
  </div>
</section>

<section class="max-w-7xl mx-auto px-4 py-14">
  <h2 class="text-3xl font-bold text-brand-800 text-center">Popular Services</h2>
  <div class="mt-8 grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
    <?php foreach ($services as $s): ?>
      <div class="card p-6">
        <h3 class="text-lg font-semibold text-brand-700"><?= e($s['name']) ?></h3>
        <p class="text-sm text-gray-600 mt-1"><?= e($s['description']) ?></p>
        <p class="mt-4 font-bold text-brand-800"><?= money($s['price']) ?></p>
      </div>
    <?php endforeach; ?>
  </div>
  <div class="text-center mt-8"><a href="<?= url('services.php') ?>" class="btn btn-primary">See all services</a></div>
</section>

<!-- Edit the story below to match the shop's real history -->
<section id="about" class="bg-white border-y border-brand-100">
  <div class="max-w-7xl mx-auto px-4 py-14 grid md:grid-cols-2 gap-10 items-center">
    <div>
      <h2 class="text-3xl font-bold text-brand-800">Our Story</h2>
      <p class="mt-4 text-gray-700 leading-relaxed">Benter Beauty Shop began with a simple belief: every client deserves to leave feeling confident and cared for. What started as a small, passionate one-chair studio has grown into a trusted beauty destination with a team of skilled saloonists, each specialising in their craft.</p>
      <p class="mt-3 text-gray-700 leading-relaxed">Today we combine warm, personal service with the convenience of online booking, so your time with us is all about you.</p>
    </div>
    <div class="card p-6 text-center">
      <img src="<?= url('assets/img/owner.jpg') ?>" alt="Owner of Benter Beauty Shop" class="w-40 h-40 rounded-full object-cover mx-auto border-4 border-brand-200 bg-brand-100"
           onerror="this.src='data:image/svg+xml;utf8,<svg xmlns=%22http://www.w3.org/2000/svg%22 width=%22160%22 height=%22160%22><rect width=%22160%22 height=%22160%22 fill=%22%23e9d5ff%22/><text x=%2280%22 y=%2290%22 font-size=%2248%22 text-anchor=%22middle%22>📷</text></svg>'">
      <h3 class="mt-4 text-xl font-semibold text-brand-700">Benter, Founder &amp; Owner</h3>
      <blockquote class="mt-3 text-gray-600 italic">“Write the owner's personal remarks here. Tell clients what beauty and care mean to you and what they can expect when they visit.”</blockquote>
    </div>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
</body></html>