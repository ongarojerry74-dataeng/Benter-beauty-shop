<?php
require_once __DIR__ . '/mail.php';

function issue_otp(int $uid): string {
    $pdo = db();
    $u = $pdo->prepare('SELECT full_name, email FROM users WHERE id = ?');
    $u->execute([$uid]);
    $user = $u->fetch();
    if (!$user) return 'error';

    // throttle: one code per 60 seconds
    $t = $pdo->prepare('SELECT COUNT(*) FROM email_otps WHERE user_id = ? AND created_at > (NOW() - INTERVAL 60 SECOND)');
    $t->execute([$uid]);
    if ((int) $t->fetchColumn() > 0) return 'throttled';

    $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $pdo->prepare('UPDATE email_otps SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL')->execute([$uid]);
    $pdo->prepare('INSERT INTO email_otps (user_id, code_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ? MINUTE))')
        ->execute([$uid, password_hash($code, PASSWORD_DEFAULT), (int) env('OTP_TTL_MINUTES', 10)]);
    $otpId = (int) $pdo->lastInsertId();

    $ttl = (int) env('OTP_TTL_MINUTES', 10);
    $html = '<p>Hello ' . htmlspecialchars($user['full_name']) . ',</p>
      <p>Your verification code is:</p>
      <p style="font-size:32px;letter-spacing:8px;font-weight:bold;color:#7e22ce;margin:12px 0">' . $code . '</p>
      <p>It expires in ' . $ttl . ' minutes. If you did not request it, please ignore this email.</p>';
    if (send_mail($user['email'], $user['full_name'], 'Your Benter Beauty verification code', $html)) return 'sent';
    $pdo->prepare('UPDATE email_otps SET used_at = NOW() WHERE id = ?')->execute([$otpId]);
    return 'mail_failed';
}

/** returns ok | invalid | expired | locked */
function check_otp(int $uid, string $code): string {
    $pdo = db();
    $st = $pdo->prepare('SELECT * FROM email_otps WHERE user_id = ? AND used_at IS NULL ORDER BY id DESC LIMIT 1');
    $st->execute([$uid]);
    $row = $st->fetch();
    if (!$row) return 'expired';
    if (strtotime($row['expires_at']) < time()) return 'expired';
    if ((int) $row['attempts'] >= 5) return 'locked';

    if (!password_verify($code, $row['code_hash'])) {
        $pdo->prepare('UPDATE email_otps SET attempts = attempts + 1 WHERE id = ?')->execute([$row['id']]);
        return 'invalid';
    }
    $pdo->prepare('UPDATE email_otps SET used_at = NOW() WHERE id = ?')->execute([$row['id']]);
    $pdo->prepare('UPDATE users SET email_verified_at = COALESCE(email_verified_at, NOW()) WHERE id = ?')->execute([$uid]);
    return 'ok';
}