<?php
require_once __DIR__ . '/config/bootstrap.php';
require_once __DIR__ . '/lib/account.php';

header('Referrer-Policy: no-referrer');                              // keep the token out of Referer headers
if (user()) redirect(user()['role'] . '/dashboard.php');

$token = (string) ($_GET['token'] ?? $_POST['token'] ?? '');
$valid = strlen($token) === 64 && ctype_xdigit($token);
$row = null;
if ($valid) {
    $st = db()->prepare('SELECT pr.id, pr.user_id, u.email, u.full_name FROM password_resets pr
        JOIN users u ON u.id = pr.user_id
        WHERE pr.token_hash = ? AND pr.used_at IS NULL AND pr.expires_at > NOW() AND u.is_active = 1');
    $st->execute([hash('sha256', $token)]);
    $row = $st->fetch() ?: null;
}

$error = '';
if ($row && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $pw = (string) ($_POST['password'] ?? ''); $pw2 = (string) ($_POST['password2'] ?? '');
    if (!csrf_ok()) $error = 'Invalid request. Please try again.';
    elseif (!strong_password($pw)) $error = 'Password must be 8+ characters with letters and numbers.';
    elseif ($pw !== $pw2) $error = 'Passwords do not match.';
    else {
        $pdo = db();
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($pw, PASSWORD_DEFAULT), $row['user_id']]);
        $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL')->execute([$row['user_id']]);
        $pdo->commit();
        password_changed_email($row['email'], $row['full_name']);   // confirmation email
        flash('success', 'Password changed! Log in with your new password. We also emailed you a confirmation.');
        redirect('login.php');
    }
}

$title = 'Reset Password';
include __DIR__ . '/includes/header.php';
?>
<main class="flex-1 flex items-center justify-center p-4">
  <div class="card w-full max-w-md p-6 sm:p-8">
    <?php if (!$row): ?>
      <div class="text-center">
        <div class="text-5xl">⏰</div>
        <h1 class="text-2xl font-bold text-brand-800 mt-2">Link invalid or expired</h1>
        <p class="text-sm text-gray-600 mt-2">This reset link has expired or was already used.</p>
        <a href="<?= url('forgot_password.php') ?>" class="btn btn-primary w-full mt-5">Request a new link</a>
      </div>
    <?php else: ?>
      <h1 class="text-2xl font-bold text-brand-800">Create a new password</h1>
      <p class="text-sm text-gray-600 mt-1">Hi <?= e(explode(' ', $row['full_name'])[0]) ?>, choose a strong password.</p>
      <?php if ($error): ?><p class="mt-3 text-sm bg-red-100 text-red-800 px-3 py-2 rounded-lg"><?= e($error) ?></p><?php endif; ?>
      <form method="post" class="mt-5 space-y-4" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <input class="input" type="password" name="password" placeholder="New password (8+ chars, letters & numbers)" required autofocus>
        <input class="input" type="password" name="password2" placeholder="Confirm new password" required>
        <button class="btn btn-primary w-full">Save new password</button>
      </form>
    <?php endif; ?>
  </div>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
</body></html>