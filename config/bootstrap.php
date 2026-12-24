<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';
date_default_timezone_set('Africa/Nairobi');

// ---- .env loader ----
(function () {
    $f = dirname(__DIR__) . '/.env';
    if (!is_file($f)) return;
    foreach (file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $l) {
        $l = trim($l);
        if ($l === '' || $l[0] === '#' || !str_contains($l, '=')) continue;
        [$k, $v] = explode('=', $l, 2);
        $_ENV[trim($k)] = trim($v, " \t\"'");
    }
})();

function env(string $k, mixed $d = null): mixed { return $_ENV[$k] ?? $d; }
function url(string $p = ''): string {
    $base = rtrim((string) env('APP_URL', ''), '/');
    if ($base !== '' && !preg_match('#^https?://#i', $base)) $base = 'http://' . $base;
    return $base . '/' . ltrim($p, '/');
}

// ---- session ----
if (session_status() === PHP_SESSION_NONE) {
    session_name('benter_sess');
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}

// ---- database (prepared statements everywhere) ----
function db(): PDO {
    static $pdo = null;
    if (!$pdo) {
        $pdo = new PDO(
            'mysql:host=' . env('DB_HOST', '127.0.0.1') . ';dbname=' . env('DB_NAME', 'benter_beauty') . ';charset=utf8mb4',
            (string) env('DB_USER', 'root'),
            (string) env('DB_PASS', ''),
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+03:00'",
            ]
        );
    }
    return $pdo;
}

// ---- helpers ----
function e(?string $s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
function redirect(string $p): never {
    header('Location: ' . (str_starts_with($p, 'http') ? $p : url($p)));
    exit;
}
function money(float|string $n): string { return 'KES ' . number_format((float) $n, 2); }
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf() . '">'; }
function csrf_ok(): bool {
    $t = $_POST['csrf'] ?? '';
    return is_string($t) && hash_equals($_SESSION['csrf'] ?? '', $t);
}
function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }
function flashes(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }
function user(): ?array { return $_SESSION['user'] ?? null; }

function json_out(array $d, int $code = 200): never {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($d);
    exit;
}
function require_role(string $role, bool $json = false): array {
    $u = user();
    if (!$u || $u['role'] !== $role) {
        if ($json) json_out(['ok' => false, 'message' => 'Session expired. Please log in again.', 'login' => true], 401);
        flash('error', 'Please log in to continue.');
        redirect('login.php');
    }
    return $u;
}
function post_guard(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_ok()) {
        json_out(['ok' => false, 'message' => 'Invalid request. Refresh and try again.'], 403);
    }
}
function normalize_phone(string $p): ?string {
    $p = preg_replace('/[\s\-]/', '', $p);
    if (preg_match('/^(?:\+?254|0)([71]\d{8})$/', $p, $m)) return '254' . $m[1];
    return null;
}
function badge(string $status): string {
    $map = [
        'pending' => 'bg-amber-100 text-amber-800', 'confirmed' => 'bg-green-100 text-green-800',
        'declined' => 'bg-red-100 text-red-800', 'cancelled' => 'bg-gray-200 text-gray-700',
        'completed' => 'bg-brand-100 text-brand-800', 'awaiting_payment' => 'bg-gray-100 text-gray-600',
    ];
    return '<span class="px-2.5 py-1 rounded-full text-xs font-semibold ' . ($map[$status] ?? 'bg-gray-100') . '">'
        . e(ucfirst(str_replace('_', ' ', $status))) . '</span>';
}
function complete_login(array $u): never {
    session_regenerate_id(true);
    unset($_SESSION['pending_uid']);
    $_SESSION['user'] = ['id' => (int) $u['id'], 'name' => $u['full_name'], 'role' => $u['role'], 'email' => $u['email']];
    redirect($u['role'] . '/dashboard.php');
}
function nav_for(string $role): array {
    return match ($role) {
        'client'    => ['overview' => ['🏠', 'Overview'], 'book' => ['💄', 'Book Appointment'], 'appointments' => ['📅', 'My Appointments']],
        'saloonist' => ['overview' => ['🏠', 'Overview'], 'appointments' => ['📅', 'Appointments'], 'clients' => ['👥', 'My Clients']],
        'admin'     => ['overview' => ['🏠', 'Overview'], 'saloonists' => ['💇', 'Saloonists'], 'availability' => ['🕒', 'Availability'], 'clients' => ['👥', 'Clients']],
    };
}