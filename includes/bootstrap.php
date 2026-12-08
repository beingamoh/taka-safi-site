<?php
declare(strict_types=1);
require_once __DIR__ . '/../config.php';

session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
session_start();

// Fallback so the app also runs where the mbstring extension is off.
if (!function_exists('mb_strlen')) {
    function mb_strlen(string $s): int { return (int)preg_match_all('/./us', $s); }
}

require_once __DIR__ . '/notify.php';

const STATUSES   = ['Submitted', 'Under Review', 'Assigned', 'Resolved', 'Closed'];
const CATEGORIES = ['Missed collection', 'Illegal dumping', 'Overflowing bin or skip', 'Waste blocking a drain', 'Burning of waste', 'Other'];
const DAYS       = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            exit('Could not connect to the database. Start MySQL, import schema.sql, and check config.php.');
        }
    }
    return $pdo;
}

function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function url(string $path = ''): string { return BASE_PATH . '/' . ltrim($path, '/'); }
function redirect(string $path): never { header('Location: ' . url($path)); exit; }
function fmt_dt(string $dt): string { return date('j M Y, g:i a', strtotime($dt)); }

function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }
function take_flash(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Your session expired. Go back, refresh the page and try again.');
    }
}

function current_user(): ?array {
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['uid'])) {
            $st = db()->prepare('SELECT user_id, name, contact, role FROM users WHERE user_id = ?');
            $st->execute([$_SESSION['uid']]);
            $user = $st->fetch() ?: null;
        }
    }
    return $user;
}
function require_login(): array {
    $u = current_user();
    if (!$u) { flash('info', 'Sign in to continue.'); redirect('login.php'); }
    return $u;
}
function require_admin(): array {
    $u = current_user();
    if (!$u) { flash('info', 'Sign in as an administrator to continue.'); redirect('login.php'); }
    if ($u['role'] !== 'admin') { http_response_code(403); exit('Access denied. This area is for administrators only.'); }
    return $u;
}
function locations(): array {
    return db()->query('SELECT location_id, location_name FROM locations WHERE active = 1 ORDER BY location_name')->fetchAll();
}
function status_class(string $s): string { return 's-' . strtolower(str_replace(' ', '-', $s)); }
function status_badge(string $s): string { return '<span class="badge ' . status_class($s) . '">' . e($s) . '</span>'; }
