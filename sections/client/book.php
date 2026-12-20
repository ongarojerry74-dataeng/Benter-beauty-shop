<?php
$sal = db()->query("SELECT u.id, u.full_name, sp.name speciality FROM users u
  JOIN saloonist_profiles p ON p.user_id = u.id AND p.is_active = 1 JOIN specialities sp ON sp.id = p.speciality_id
  WHERE u.is_active = 1 ORDER BY u.full_name")->fetchAll();
?>
<h1 class="text-2xl font-bold text-brand-800">Book an appointment</h1>
<p class="text-gray-600 text-sm">A deposit of <?= (int) env('DEPOSIT_PERCENT', 30) ?>% is paid now to submit your booking.</p>

<form id="bookForm" class="mt-6 grid lg:grid-cols-3 gap-6" data-pct="<?= (float) env('DEPOSIT_PERCENT', 30) ?>">
  <div class="lg:col-span-2 space-y-6">
    <div class="card p-5">
      <h2 class="font-semibold text-brand-700 mb-3">1. Choose your saloonist</h2>
      <select id="saloonist" name="saloonist_id" class="input" required>
        <option value="">Select a saloonist</option>
        <?php foreach ($sal as $s): ?><option value="<?= $s['id'] ?>"><?= e($s['full_name']) ?> — <?= e($s['speciality']) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="card p-5">
      <h2 class="font-semibold text-brand-700 mb-3">2. Select services</h2>
      <div id="services" class="grid sm:grid-cols-2 gap-2 text-sm"><p class="text-gray-500">Pick a saloonist first.</p></div>
    </div>
    <div class="card p-5">
      <h2 class="font-semibold text-brand-700 mb-3">3. Date &amp; time</h2>
      <input type="date" id="date" name="date" class="input max-w-xs" min="<?= date('Y-m-d') ?>" required>
      <input type="hidden" id="time" name="time">
      <div id="slots" class="flex flex-wrap gap-2 mt-4"><p class="text-sm text-gray-500">Choose a saloonist and date to see times.</p></div>
    </div>
  </div>

  <div class="card p-5 h-fit lg:sticky lg:top-24 space-y-4">
    <h2 class="font-semibold text-brand-700">Summary &amp; payment</h2>
    <div class="text-sm space-y-1">
      <div class="flex justify-between"><span>Total</span><b id="total">KES 0</b></div>
      <div class="flex justify-between text-brand-700"><span>Deposit to pay now</span><b id="deposit">KES 0</b></div>
      <div class="flex justify-between text-gray-500"><span>Balance at shop</span><span id="balance">KES 0</span></div>
    </div>
    <div class="space-y-2 text-sm">
      <label class="flex items-center gap-2 p-3 border border-brand-200 rounded-xl cursor-pointer"><input type="radio" name="method" value="mpesa" checked> 📱 M-Pesa (STK push)</label>
      <label class="flex items-center gap-2 p-3 border border-brand-200 rounded-xl cursor-pointer"><input type="radio" name="method" value="paystack"> 💳 Card / Paystack</label>
    </div>
    <input id="phone" name="phone" class="input" placeholder="M-Pesa number (0712345678)">
    <button id="payBtn" class="btn btn-primary w-full">Pay deposit &amp; submit booking</button>
    <p id="payMsg" class="text-sm text-center text-brand-700 hidden"></p>
  </div>
</form>