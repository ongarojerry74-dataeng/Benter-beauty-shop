<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
require_once dirname(__DIR__) . '/lib/account.php';

$u = user();
if (!$u) { http_response_code(401); exit('Please log in.'); }
header('Cache-Control: no-store');

$st = db()->prepare('SELECT * FROM users WHERE id = ?');
$st->execute([$u['id']]);
$r = $st->fetch();
$av = avatar_url($r['avatar'] ?? null);
$initials = '';
foreach (array_slice(preg_split('/\s+/', trim($r['full_name'])), 0, 2) as $w) $initials .= mb_strtoupper(mb_substr($w, 0, 1));
?>
<h1 class="text-2xl font-bold text-brand-800">My Profile</h1>
<p class="text-gray-600 text-sm">View and update your details. Your photo is optional.</p>

<div class="grid xl:grid-cols-3 gap-6 mt-6">
  <!-- Photo + account summary -->
  <div class="card p-5 text-center h-fit">
    <div id="pf-avatar" class="w-28 h-28 mx-auto rounded-full overflow-hidden border-4 border-brand-200 bg-brand-100 flex items-center justify-center text-3xl font-bold text-brand-700">
      <?php if ($av): ?><img src="<?= e($av) ?>" alt="Profile photo" class="w-full h-full object-cover"><?php else: ?><?= e($initials) ?><?php endif; ?>
    </div>
    <h2 class="mt-3 font-semibold text-brand-800"><?= e($r['full_name']) ?></h2>
    <p class="text-xs text-gray-500"><?= e(ucfirst($r['role'])) ?></p>

    <form data-pf="photo.php" class="mt-4 space-y-2">
      <input id="pf-photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="block w-full text-xs file:mr-2 file:rounded-lg file:border-0 file:bg-brand-100 file:px-3 file:py-2 file:text-brand-700">
      <button type="submit" class="btn btn-primary w-full text-sm">Upload photo</button>
    </form>
    <?php if ($av): ?>
      <button type="button" data-pf-btn="photo_remove.php" data-confirm="Remove your profile photo?" class="btn btn-outline w-full text-sm mt-2">Remove photo</button>
    <?php endif; ?>

    <dl class="mt-5 text-left text-xs space-y-1 text-gray-600 border-t border-brand-100 pt-3">
      <div class="flex justify-between"><dt>Member since</dt><dd><?= date('j M Y', strtotime($r['created_at'])) ?></dd></div>
      <div class="flex justify-between"><dt>Email verified</dt><dd><?= $r['email_verified_at'] ? '✅ Yes' : '⏳ Pending' ?></dd></div>
      <div class="flex justify-between"><dt>Last updated</dt><dd><?= !empty($r['updated_at']) ? date('j M Y, g:i A', strtotime($r['updated_at'])) : '—' ?></dd></div>
    </dl>
  </div>

  <div class="xl:col-span-2 space-y-6">
    <!-- Details -->
    <form data-pf="update.php" class="card p-5 space-y-3">
      <h2 class="font-semibold text-brand-700">Personal details</h2>
      <div class="grid sm:grid-cols-2 gap-3">
        <label class="text-sm">Full name<input class="input mt-1" name="full_name" value="<?= e($r['full_name']) ?>" required maxlength="100"></label>
        <label class="text-sm">Phone<input class="input mt-1" name="phone" value="<?= e($r['phone']) ?>" required></label>
      </div>
      <label class="text-sm block">Email<input class="input mt-1" type="email" name="email" value="<?= e($r['email']) ?>" required></label>
      <label class="text-sm block">Current password <span class="text-gray-500">(only needed if you change your email)</span>
        <input class="input mt-1" type="password" name="current_password" autocomplete="current-password"></label>
      <button type="submit" class="btn btn-primary">Save changes</button>
    </form>

    <!-- Password -->
    <form data-pf="password.php" data-reset class="card p-5 space-y-3">
      <h2 class="font-semibold text-brand-700">Change password</h2>
      <input class="input" type="password" name="current_password" placeholder="Current password" required autocomplete="current-password">
      <div class="grid sm:grid-cols-2 gap-3">
        <input class="input" type="password" name="new_password" placeholder="New password (8+ chars, letters & numbers)" required autocomplete="new-password">
        <input class="input" type="password" name="confirm_password" placeholder="Confirm new password" required autocomplete="new-password">
      </div>
      <button type="submit" class="btn btn-primary">Update password</button>
    </form>
  </div>
</div>