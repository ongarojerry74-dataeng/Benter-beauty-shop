<?php
// Runs automatically after each page (auto_append_file). Adds the chat widget loader.
if (PHP_SAPI === 'cli') return;
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) exit;   // block direct access

$script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
if (preg_match('#/(api|chatbot|account)/#', $script) || str_ends_with($script, '/logout.php')) return;

foreach (headers_list() as $h) {
    $l = strtolower($h);
    if (str_starts_with($l, 'location:')) return;
    if (str_starts_with($l, 'content-type:') && !str_contains($l, 'text/html')) return;
}

require_once dirname(__DIR__) . '/config/bootstrap.php';   // already loaded on most pages

$cfg = [
    'url'      => url('chatbot/chat.php'),
    'csrf'     => csrf(),
    'uid'      => user()['id'] ?? 0,
    'name'     => explode(' ', user()['name'] ?? '')[0] ?: '',
];
echo '<script>window.BENTER_CHAT=' . json_encode($cfg, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) . ';</script>';
echo '<script src="' . e(url('chatbot/chatbot.js')) . '?v=4" defer></script>';