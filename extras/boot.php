<?php
declare(strict_types=1);
/* auto_prepend_file:
   1) Turnstile + honeypot guard on POSTs to register / login / forgot_password
   2) injects extras.js (and profile.js on dashboards) after each HTML page */
if (PHP_SAPI === 'cli') return;
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) exit;

function bb_turnstile_ok(string $secret): bool {
    $token = (string) ($_POST['cf-turnstile-response'] ?? '');
    if ($token === '' || strlen($token) > 2048) return false;
    $ch = curl_init('https://challenges.cloudflare.com/turnstile/v0/siteverify');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_POSTFIELDS     => http_build_query(['secret' => $secret, 'response' => $token, 'remoteip' => $_SERVER['REMOTE_ADDR'] ?? '']),
    ]);
    $res = curl_exec($ch);
    if ($res === false) { error_log('Turnstile cURL error: ' . curl_error($ch)); return false; }
    return (bool) (json_decode($res, true)['success'] ?? false);
}

$bbRoot   = dirname(__DIR__);
$bbScript = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$bbPage   = basename($bbScript);
$bbIsRoot = realpath(dirname($_SERVER['SCRIPT_FILENAME'] ?? '')) === realpath($bbRoot);

// ---- 1) bot guard ----
if ($bbIsRoot && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
    && in_array($bbPage, ['register.php', 'login.php', 'forgot_password.php'], true)) {
    require_once $bbRoot . '/config/bootstrap.php';
    $secret = (string) env('TURNSTILE_SECRET_KEY', '');
    $caught = ($_POST['hp_website'] ?? '') !== '';                       // honeypot filled = bot
    if ($caught || ($secret !== '' && !bb_turnstile_ok($secret))) {
        flash('error', $caught ? 'Request blocked.' : 'Please complete the human verification and try again.');
        redirect($bbPage);
    }
}

// ---- 2) asset injector (runs after the page, even after exit) ----
register_shutdown_function(function () use ($bbRoot, $bbScript, $bbPage) {
    if (preg_match('#/(api|chatbot|account|extras)/#', $bbScript)) return;
    if (http_response_code() >= 300) return;
    foreach (headers_list() as $h) {
        $l = strtolower($h);
        if (str_starts_with($l, 'location:')) return;
        if (str_starts_with($l, 'content-type:') && !str_contains($l, 'text/html')) return;
    }
    if (!function_exists('url') || !function_exists('user')) return;

    $u = user();
    $avatar = null;
    if ($u) {
        try {
            $st = db()->prepare('SELECT avatar FROM users WHERE id = ?');
            $st->execute([$u['id']]);
            $avatar = $st->fetchColumn() ?: null;
        } catch (Throwable $e) { /* migration not run yet */ }
    }
    $cfg = [
        'url'          => rtrim(url(), '/'),
        'csrf'         => csrf(),
        'page'         => $bbPage,
        'turnstileKey' => (string) env('TURNSTILE_SITE_KEY', ''),
        'user'         => $u ? ['name' => $u['name'], 'role' => $u['role'], 'avatar' => $avatar ? url('uploads/avatars/' . $avatar) : null] : null,
    ];
    echo '<script>window.BB_X=' . json_encode($cfg, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) . ';</script>';
    echo '<script src="' . e(url('assets/js/extras.js')) . '" defer></script>';
    if ($u && $bbPage === 'dashboard.php') echo '<script src="' . e(url('assets/js/profile.js')) . '" defer></script>';
});