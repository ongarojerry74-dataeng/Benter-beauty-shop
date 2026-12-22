<?php
require_once __DIR__ . '/config/bootstrap.php';
require_once __DIR__ . '/lib/mail.php';

if (user()) redirect(user()['role'] . '/dashboard.php');

function inbox_link(string $d): ?array {
    $d = strtolower($d);
    if (in_array($d, ['gmail.com', 'googlemail.com'], true)) return ['Open Gmail', 'https://mail.google.com'];
    if (in_array($d, ['outlook.com', 'hotmail.com', 'live.com', 'msn.com'], true)) return ['Open Outlook', 'https://outlook.live.com/mail'];
    if (str_starts_with($d, 'yahoo.') || $d === 'ymail.com') return ['Open Yahoo Mail', 'https://mail.yahoo.com'];
    if (in_array($d, ['icloud.com', 'me.com'], true)) return ['Open iCloud Mail', 'https://www.icloud.com/mail'];
    return null;
}

$error = '';
$sent  = isset($_GET['sent']);

// NOTE: the Turnstile/honeypot check already ran in extras/boot.php before this point.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    if (!csrf_ok()) $error = 'Invalid request. Please try again.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Enter a valid email address.';
    else {
        $_SESSION['reset_domain'] = substr((string) strrchr($email, '@'), 1);
        $st = db()->prepare('SELECT id, full_name, email FROM users WHERE email = ? AND is_active = 1');
        $st->execute([$email]);
        if ($u = $st->fetch()) {
            $c = db()->prepare('SELECT COUNT(*) FROM password_resets WHERE user_id = ? AND created_at > (NOW() - INTERVAL 1 HOUR)');
            $c->execute([$u['id']]);
            if ((int) $c->fetchColumn() < 3) {                       // max 3 requests / hour / account
                $token = bin2hex(random_bytes(32));
                $ttl   = (int) env('RESET_TTL_MINUTES', 30);
                db()->prepare('UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL')->execute([$u['id']]);
                db()->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at, ip) VALUES (?,?,DATE_ADD(NOW(), INTERVAL ? MINUTE),?)')
                    ->execute([$u['id'], hash('sha256', $token), $ttl, $_SERVER['REMOTE_ADDR'] ?? null]);
                $link = url('reset_password.php?token=' . $token);
                send_mail($u['email'], $u['full_name'], 'Verify it’s you – reset your password',
                    '<p>Hi ' . htmlspecialchars($u['full_name']) . ',</p>
                     <p>We received a request to reset your Benter Beauty Shop password. Please confirm it was you:</p>
                     <p style="text-align:center;margin:24px 0"><a href="' . $link . '" style="background:#7e22ce;color:#fff;padding:12px 24px;border-radius:10px;text-decoration:none;font-weight:bold">Verify &amp; reset password</a></p>
                     <p style="font-size:13px">This link expires in ' . $ttl . ' minutes and works once. Or paste this into your browser:<br>' . $link . '</p>
                     <p style="font-size:13px;color:#6b7280">Request made on ' . date('j M Y, g:i A') . ' from IP ' . htmlspecialchars($_SERVER['REMOTE_ADDR'] ?? 'unknown') . '.
                     If this wasn’t you, ignore this email. Your password stays the same.</p>');
            }
        }
        redirect('forgot_password.php?sent=1');                    // same response whether or not the account exists
    }
}

$inbox = $sent ? inbox_link((string) ($_SESSION['reset_domain'] ?? '')) : null;
$title = 'Forgot Password';
include __DIR__ . '/includes/header.php';
?>
<main class="flex-1 flex items-center justify-center p-4">
  <div class="card w-full max-w-md p-6 sm:p-8 text-center">
    <?php if ($sent): ?>
      <div class="text-5xl">📬</div>
      <h1 class="text-2xl font-bold text-brand-800 mt-2">Check your email</h1>
      <p class="text-sm text-gray-600 mt-2">If an account exists for that address, we’ve sent a verification link to reset your password. It expires in <?= (int) env('RESET_TTL_MINUTES', 30) ?> minutes.</p>
      <?php if ($inbox): ?><a href="<?= e($inbox[1]) ?>" target="_blank" rel="noopener" class="btn btn-primary w-full mt-5">📧 <?= e($inbox[0]) ?></a><?php endif; ?>
      <a href="<?= url('login.php') ?>" class="block mt-4 text-sm text-brand-700 font-semibold">Back to login</a>
    <?php else: ?>
      <div class="text-5xl">🔑</div>
      <h1 class="text-2xl font-bold text-brand-800 mt-2">Forgot your password?</h1>
      <p class="text-sm text-gray-600 mt-1">Enter your email and we’ll send you a link to verify it’s you.</p>
      <?php if ($error): ?><p class="mt-3 text-sm bg-red-100 text-red-800 px-3 py-2 rounded-lg"><?= e($error) ?></p><?php endif; ?>
      <form method="post" class="mt-5 space-y-4 text-left" novalidate>
        <?= csrf_field() ?>
        <input class="input" type="email" name="email" placeholder="Your email" required autofocus>
        <button class="btn btn-primary w-full">Send reset link</button>
      </form>
      <a href="<?= url('login.php') ?>" class="block mt-4 text-sm text-brand-700 font-semibold">Back to login</a>
    <?php endif; ?>
  </div>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
</body></html>