<?php
function http_json(string $method, string $url, array $headers = [], ?array $body = null): array {
    $ch = curl_init($url);
    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_HTTPHEADER     => array_merge(['Content-Type: application/json'], $headers),
    ];
    $caFile = (string) env('HTTP_CAFILE', env('MAIL_CAFILE', ''));
    if ($caFile !== '' && is_file($caFile)) $options[CURLOPT_CAINFO] = $caFile;
    curl_setopt_array($ch, $options);
    if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    $res = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    if ($res === false) {
        error_log("HTTP error ({$method} {$url}): {$error}");
        return [];
    }
    if ($status < 200 || $status >= 300) {
        error_log("HTTP status {$status} ({$method} {$url}): " . substr((string) $res, 0, 500));
        return [];
    }
    $decoded = json_decode($res, true);
    if (!is_array($decoded)) {
        error_log("Invalid JSON response ({$method} {$url}, HTTP {$status}): " . substr($res, 0, 500));
        return [];
    }
    return $decoded;
}

// ---------- Paystack ----------
function paystack_headers(): array { return ['Authorization: Bearer ' . env('PAYSTACK_SECRET_KEY')]; }

function paystack_init(string $email, float $amount, string $reference): ?string {
    $r = http_json('POST', 'https://api.paystack.co/transaction/initialize', paystack_headers(), [
        'email'        => $email,
        'amount'       => (int) round($amount * 100),
        'currency'     => env('PAYSTACK_CURRENCY', 'KES'),
        'reference'    => $reference,
        'callback_url' => url('api/paystack_callback.php'),
    ]);
    return ($r['status'] ?? false) ? ($r['data']['authorization_url'] ?? null) : null;
}

function paystack_verify(string $reference): ?array {
    $r = http_json('GET', 'https://api.paystack.co/transaction/verify/' . rawurlencode($reference), paystack_headers());
    return ($r['status'] ?? false) ? ($r['data'] ?? null) : null;
}

// ---------- Daraja (M-Pesa STK Push) ----------
function daraja_base(): string {
    return env('DARAJA_ENV', 'sandbox') === 'production' ? 'https://api.safaricom.co.ke' : 'https://sandbox.safaricom.co.ke';
}

function daraja_token(): ?string {
    $auth = base64_encode(env('DARAJA_CONSUMER_KEY') . ':' . env('DARAJA_CONSUMER_SECRET'));
    $r = http_json('GET', daraja_base() . '/oauth/v1/generate?grant_type=client_credentials', ['Authorization: Basic ' . $auth]);
    if (!($r['access_token'] ?? null)) error_log('Daraja token error: ' . json_encode($r));
    return $r['access_token'] ?? null;
}

/** returns CheckoutRequestID or null */
function stk_push(string $phone, int $amount, string $reference): ?string {
    $token = daraja_token();
    if (!$token) return null;
    $ts   = date('YmdHis');
    $code = (string) env('DARAJA_SHORTCODE');
    $r = http_json('POST', daraja_base() . '/mpesa/stkpush/v1/processrequest', ['Authorization: Bearer ' . $token], [
        'BusinessShortCode' => $code,
        'Password'          => base64_encode($code . env('DARAJA_PASSKEY') . $ts),
        'Timestamp'         => $ts,
        'TransactionType'   => 'CustomerPayBillOnline',
        'Amount'            => $amount,
        'PartyA'            => $phone,
        'PartyB'            => $code,
        'PhoneNumber'       => $phone,
        'CallBackURL'       => env('DARAJA_CALLBACK_URL'),
        'AccountReference'  => $reference,
        'TransactionDesc'   => 'Benter Beauty deposit',
    ]);
    if (($r['ResponseCode'] ?? '') !== '0') {
        error_log('Daraja STK push error: ' . json_encode($r));
        return null;
    }
    return $r['CheckoutRequestID'] ?? null;
}