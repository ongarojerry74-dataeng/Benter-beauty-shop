<?php
require_once __DIR__ . '/config/bootstrap.php';
require_once __DIR__ . '/lib/otp.php';

if (user()) redirect(user()['role'] . '/dashboard.php');
$error = ''; $email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pw = (string) ($_POST['password'] ?? '');
    if (!csrf_ok()) $error = 'Invalid request. Please try again.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $pw === '') $error = 'Enter your email and password.';
    else {
        $st = db()->prepare('SELECT * FROM users WHERE email = ?');
        $st->execute([$email]);
        $u = $st->fetch();
        if (!$u || !password_verify($pw, $u['password_hash'])) $error = 'Incorrect email or password.';
        elseif (!$u['is_active']) $error = 'This account has been deactivated.';
        elseif ($u['role'] === 'client') {
            // Clients must verify by OTP on EVERY login
            session_regenerate_id(true);
            $_SESSION['pending_uid'] = (int) $u['id'];
            $otpResult = issue_otp((int) $u['id']);
            if (in_array($otpResult, ['sent', 'throttled'], true)) redirect('verify_otp.php');
            flash('error', 'We could not send your verification email. Please try again shortly.');
            redirect('login.php');
        } else {
            complete_login($u);
        }
    }
}
$title = 'Login';
include __DIR__ . '/includes/header.php';
?>
<main class="flex-1 flex items-center justify-center p-4">
  <div class="card w-full max-w-md p-6 sm:p-8">
    <h1 class="text-2xl font-bold text-brand-800">Welcome back</h1>
    <?php if ($error): ?><p class="mt-3 text-sm bg-red-100 text-red-800 px-3 py-2 rounded-lg"><?= e($error) ?></p><?php endif; ?>
    <form method="post" class="mt-5 space-y-4" novalidate>
      <?= csrf_field() ?>
      <input class="input" type="email" name="email" placeholder="Email" value="<?= e($email) ?>" required>
      <div class="password-field">
        <input class="input" type="password" name="password" placeholder="Password" required>
        <button class="password-toggle" type="button" data-password-toggle aria-label="Show password" aria-pressed="false" title="Show password"><span aria-hidden="true">👁</span><span data-password-toggle-label>Show</span></button>
      </div>
      <button class="btn btn-primary w-full">Log in</button>
    </form>
    <p class="text-sm text-center mt-4">New here? <a class="text-brand-700 font-semibold" href="<?= url('register.php') ?>">Create an account</a></p>
  </div>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
</body></html>