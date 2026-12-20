<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function mail_layout(string $title, string $body): string {
    return '<div style="font-family:Montserrat,Arial,sans-serif;background:#faf5ff;padding:24px">
      <div style="max-width:560px;margin:auto;background:#fff;border-radius:16px;overflow:hidden;border:1px solid #e9d5ff">
        <div style="background:#7e22ce;color:#fff;padding:18px 24px;font-size:20px;font-weight:bold">Benter Beauty Shop</div>
        <div style="padding:24px;color:#374151;line-height:1.6"><h2 style="color:#6b21a8;margin-top:0">' . htmlspecialchars($title) . '</h2>' . $body . '</div>
        <div style="padding:14px 24px;background:#f3e8ff;color:#6b21a8;font-size:12px">Thank you for choosing Benter Beauty Shop.</div>
      </div></div>';
}

function send_mail(string $to, string $name, string $subject, string $bodyHtml): bool {
    $m = new PHPMailer(true);
    try {
        $verifyTls = filter_var(env('MAIL_VERIFY_TLS', true), FILTER_VALIDATE_BOOLEAN);
        $m->isSMTP();
        $m->Host       = (string) env('MAIL_HOST');
        $m->SMTPAuth   = true;
        $m->Username   = (string) env('MAIL_USER');
        $m->Password   = (string) env('MAIL_PASS');
        $m->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $m->Port       = (int) env('MAIL_PORT', 587);
        $m->CharSet    = 'UTF-8';
        $smtpOptions = [
            'verify_peer'       => $verifyTls,
            'verify_peer_name'  => $verifyTls,
            'allow_self_signed' => !$verifyTls,
        ];
        $caFile = (string) env('MAIL_CAFILE', '');
        if ($verifyTls && $caFile !== '' && is_file($caFile)) $smtpOptions['cafile'] = $caFile;
        $m->SMTPOptions = ['ssl' => $smtpOptions];
        $m->setFrom((string) env('MAIL_FROM', env('MAIL_USER')), (string) env('MAIL_FROM_NAME', 'Benter Beauty Shop'));
        $m->addAddress($to, $name);
        $m->isHTML(true);
        $m->Subject = $subject;
        $m->Body    = mail_layout($subject, $bodyHtml);
        $m->AltBody = strip_tags($bodyHtml);
        return $m->send();
    } catch (Exception $e) {
        error_log('Mail error: ' . $e->getMessage());
        return false;
    }
}