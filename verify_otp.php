<?php
require_once __DIR__ . '/config/bootstrap.php';
require_once __DIR__ . '/lib/otp.php';

$uid = $_SESSION['pending_uid'] ?? null;
if (!$uid) redirect('login.php');
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) $error = 'Invalid request.';
    elseif (isset($_POST['resend'])) {
        $r = issue_otp((int) $uid);
        flash($r === 'sent' ? 'success' : 'error', match ($r) {
            'sent' => 'A new code has been sent.', 'throttled' => 'Please wait a minute before requesting another code.',
            default => 'We could not send the email. Try again shortly.' });
        redirect('verify_otp.php');
    } else {
        $code = preg_replace('/\D/', '', (string) ($_POST['code'] ?? ''));
        if (strlen($code) !== 6) $error = 'Enter the 6-digit code.';
        else {
            $res = check_otp((int) $uid, $code);
            if ($res === 'ok') {
                $st = db()->prepare('SELECT * FROM users WHERE id = ?');
                $st->execute([$uid]);
                complete_login($st->fetch());
            }
            $error = match ($res) { 'expired' => 'Code expired. Request a new one.', 'locked' => 'Too many attempts. Request a new code.', default => 'Incorrect code.' };
        }
    }
}
$title = 'Verify Email';
include __DIR__ . '/includes/header.php';
?>
<main class="flex-1 flex items-center justify-center p-4">
  <div class="card w-full max-w-md p-6 sm:p-8 text-center">
    <div class="text-4xl">📧</div>
    <h1 class="text-2xl font-bold text-brand-800 mt-2">Verify your email</h1>
    <p class="text-sm text-gray-600 mt-1">Enter the 6-digit code we sent to your email.</p>
    <?php if ($error): ?><p class="mt-3 text-sm bg-red-100 text-red-800 px-3 py-2 rounded-lg"><?= e($error) ?></p><?php endif; ?>
    <form method="post" class="mt-5 space-y-4">
      <?= csrf_field() ?>
      <input class="input text-center text-2xl tracking-[.5em]" name="code" inputmode="numeric" maxlength="6" autocomplete="one-time-code" placeholder="••••••" required autofocus>
      <button class="btn btn-primary w-full">Verify &amp; continue</button>
    </form>
    <form method="post" class="mt-3"><?= csrf_field() ?><button name="resend" value="1" class="text-sm text-brand-700 font-semibold">Resend code</button></form>
    <a href="<?= url('login.php') ?>" class="block mt-3 text-xs text-gray-500">Back to login</a>
  </div>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
</body></html>