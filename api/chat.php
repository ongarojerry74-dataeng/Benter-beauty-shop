<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    json_out(['ok' => false, 'message' => 'Method not allowed.'], 405);
}

$payload = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($payload)) json_out(['ok' => false, 'message' => 'Invalid request.'], 400);

$csrf = (string) ($payload['csrf'] ?? '');
if ($csrf === '' || !hash_equals($_SESSION['csrf'] ?? '', $csrf)) {
    json_out(['ok' => false, 'message' => 'Invalid request. Refresh and try again.'], 403);
}

$message = trim((string) ($payload['message'] ?? ''));
if ($message === '' || strlen($message) > 2000) {
    json_out(['ok' => false, 'message' => 'Enter a message between 1 and 2000 characters.'], 422);
}

$history = $payload['history'] ?? [];
if (!is_array($history) || count($history) > 12) {
    json_out(['ok' => false, 'message' => 'Conversation history is invalid.'], 422);
}

$messages = [[
    'role' => 'system',
    'content' => 'You are the Benter Beauty Shop assistant. Help with beauty services, booking, account, '
        . 'payment, and shop questions. Never ask for passwords, card details, or other secrets. '
        . 'Do not invent prices, availability, or policies. When unsure, advise the user to use the '
        . 'site dashboard or contact Benter Beauty Shop staff.',
]];
foreach ($history as $entry) {
    if (!is_array($entry)) json_out(['ok' => false, 'message' => 'Conversation history is invalid.'], 422);
    $role = (string) ($entry['role'] ?? '');
    $content = trim((string) ($entry['content'] ?? ''));
    if (!in_array($role, ['user', 'assistant'], true) || $content === '' || strlen($content) > 2000) {
        json_out(['ok' => false, 'message' => 'Conversation history is invalid.'], 422);
    }
    $messages[] = ['role' => $role, 'content' => $content];
}
$messages[] = ['role' => 'user', 'content' => $message];

$apiKey = trim((string) env('GROQ_API_KEY', ''));
if ($apiKey === '') json_out(['ok' => false, 'message' => 'Chat is not configured yet.'], 503);

$ch = curl_init('https://api.groq.com/openai/v1/chat/completions');
$curlOptions = [
    CURLOPT_POST           => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_TIMEOUT        => 45,
    CURLOPT_HTTPHEADER     => [
        'Authorization: Bearer ' . $apiKey,
        'Content-Type: application/json',
    ],
    CURLOPT_POSTFIELDS     => json_encode([
        'model' => (string) env('GROQ_MODEL', 'openai/gpt-oss-safeguard-20b'),
        'messages' => $messages,
        'temperature' => 1,
        'max_completion_tokens' => 2048,
        'top_p' => 1,
        'reasoning_effort' => 'medium',
        'stream' => false,
    ]),
];
$caFile = (string) env('HTTP_CAFILE', (string) env('MAIL_CAFILE', ''));
if ($caFile !== '' && is_file($caFile)) {
    $curlOptions[CURLOPT_CAINFO] = $caFile;
}
curl_setopt_array($ch, $curlOptions);
$response = curl_exec($ch);
$status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

if ($response === false) {
    error_log('Groq request failed: ' . $curlError);
    json_out(['ok' => false, 'message' => 'The chatbot is temporarily unavailable.'], 502);
}

$data = json_decode($response, true);
$reply = trim((string) ($data['choices'][0]['message']['content'] ?? ''));
if ($status < 200 || $status >= 300 || $reply === '') {
    error_log('Groq API error: HTTP ' . $status . ' ' . $response);
    json_out(['ok' => false, 'message' => 'The chatbot could not respond. Please try again.'], 502);
}

json_out(['ok' => true, 'message' => $reply]);
