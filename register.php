<?php
require_once __DIR__ . '/config/bootstrap.php';
require_once __DIR__ . '/lib/otp.php';

if (user()) redirect(user()['role'] . '/dashboard.php');
$errors = []; $old = ['full_name' => '', 'email' => '', 'phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) { $errors[] = 'Invalid request. Please try again.'; }
    else {
        $old = ['full_name' => trim($_POST['full_name'] ?? ''), 'email' => strtolower(trim($_POST['email'] ?? '')), 'phone' => trim($_POST['phone'] ?? '')];
        $pw = (string) ($_POST['password'] ?? ''); $pw2 = (string) ($_POST['password2'] ?? '');
        $phone = normalize_phone($old['phone']);

        if (!preg_match("/^[\p{L}][\p{L} .'-]{1,98}$/u", $old['full_name'])) $errors[] = 'Enter a valid full name.';
        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || strlen($old['email']) > 150) $errors[] = 'Enter a valid email address.';
        if (!$phone) $errors[] = 'Enter a valid Kenyan phone number (e.g. 0712345678).';
        if (strlen($pw) < 8 || !preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw)) $errors[] = 'Password must be 8+ characters with letters and numbers.';
        if ($pw !== $pw2) $errors[] = 'Passwords do not match.';

        if (!$errors) {
            $chk = db()->prepare('SELECT id FROM users WHERE email = ?');
            $chk->execute([$old['email']]);
            if ($chk->fetch()) $errors[] = 'That email is already registered.';
        }
        if (!$errors) {
            db()->prepare("INSERT INTO users (full_name,email,phone,password_hash,role) VALUES (?,?,?,?, 'client')")
                ->execute([$old['full_name'], $old['email'], $phone, password_hash($pw, PASSWORD_DEFAULT)]);
            $otpResult = issue_otp((int) db()->lastInsertId());
            if ($otpResult === 'sent') {
                flash('success', 'Account created! We emailed you a verification code. Log in to verify your email.');
            } else {
                flash('error', 'Account created, but we could not send the verification email. Log in to try again.');
            }
            redirect('login.php');
        }
    }
}
$title = 'Register';
include __DIR__ . '/includes/header.php';
?>
<main class="flex-1 flex items-center justify-center p-4">
  <div class="card w-full max-w-md p-6 sm:p-8 my-6">
    <h1 class="text-2xl font-bold text-brand-800">Create your account</h1>
    <p class="text-sm text-gray-600 mt-1">Join Benter Beauty to book your appointments.</p>
    <?php foreach ($errors as $er): ?><p class="mt-3 text-sm bg-red-100 text-red-800 px-3 py-2 rounded-lg"><?= e($er) ?></p><?php endforeach; ?>
    <form method="post" class="mt-5 space-y-4" novalidate>
      <?= csrf_field() ?>
      <input class="input" name="full_name" placeholder="Full name" value="<?= e($old['full_name']) ?>" required maxlength="100">
      <input class="input" type="email" name="email" placeholder="Email" value="<?= e($old['email']) ?>" required>
      <input class="input" name="phone" placeholder="Phone (0712345678)" value="<?= e($old['phone']) ?>" required>
      <div class="password-field">
        <input class="input" type="password" name="password" placeholder="Password (8+ chars, letters & numbers)" required>
        <button class="password-toggle" type="button" data-password-toggle aria-label="Show password" aria-pressed="false" title="Show password"><span aria-hidden="true">👁</span><span data-password-toggle-label>Show</span></button>
      </div>
      <div class="password-field">
        <input class="input" type="password" name="password2" placeholder="Confirm password" required>
        <button class="password-toggle" type="button" data-password-toggle aria-label="Show confirmation password" aria-pressed="false" title="Show confirmation password"><span aria-hidden="true">👁</span><span data-password-toggle-label>Show</span></button>
      </div>
      <button class="btn btn-primary w-full">Register</button>
    </form>
    <p class="text-sm text-center mt-4">Already registered? <a class="text-brand-700 font-semibold" href="<?= url('login.php') ?>">Log in</a></p>
  </div>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
</body></html>