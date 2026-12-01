<?php
declare(strict_types=1);

/**
 * Study Hub bootstrap: config, session, helpers.
 * Works the same on Windows (Docker / php -S) and Linux Apache.
 */

define('APP_ROOT', dirname(__DIR__));
define('CONTENT_DIR', getenv('STUDYHUB_CONTENT') ?: APP_ROOT . '/content');
define('DATA_DIR', getenv('STUDYHUB_DATA') ?: APP_ROOT . '/data');
define('APP_NAME', 'Study Hub');

date_default_timezone_set(getenv('STUDYHUB_TZ') ?: 'UTC');

if (PHP_SESSION_NONE === session_status()) {
    session_name('studyhub');
    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 60 * 60 * 24 * 30,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => $secure,
    ]);
    ini_set('session.gc_maxlifetime', (string)(60 * 60 * 24 * 30));
    session_start();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/markdown.php';
require_once __DIR__ . '/content.php';
require_once __DIR__ . '/gamify.php';
require_once __DIR__ . '/progress.php';
require_once __DIR__ . '/readiness.php';

/* ---------- helpers ---------- */

function h(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Base path of the app (works in a sub-folder install too). */
function base_path(): string
{
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
    return $dir === '' ? '' : $dir;
}

function url(string $page = 'home', array $params = []): string
{
    $q = array_merge(['p' => $page], $params);
    if ($page === 'home') {
        unset($q['p']);
    }
    return base_path() . '/index.php' . ($q ? '?' . http_build_query($q) : '');
}

function asset(string $path): string
{
    $file = __DIR__ . '/../public/assets/' . $path;
    $v = is_file($file) ? (string)filemtime($file) : '1';
    return base_path() . '/assets/' . $path . '?v=' . $v;
}

function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf'];
}

function csrf_check(): void
{
    $sent = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'error' => 'Session expired. Please refresh the page.']);
        exit;
    }
}

function flash(?string $msg = null, string $type = 'info'): ?array
{
    if ($msg !== null) {
        $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function current_user(): ?array
{
    static $cache = false;
    if ($cache !== false) {
        return $cache;
    }
    $id = $_SESSION['uid'] ?? null;
    if (!$id) {
        return $cache = null;
    }
    $st = db()->prepare('SELECT * FROM users WHERE id = ?');
    $st->execute([$id]);
    $u = $st->fetch() ?: null;
    return $cache = $u;
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        redirect(url('login'));
    }
    return $u;
}

function json_out(array $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function fmt_minutes(int $m): string
{
    if ($m < 60) {
        return $m . ' min';
    }
    $hrs = intdiv($m, 60);
    $rem = $m % 60;
    return $hrs . ' h' . ($rem ? ' ' . $rem . ' min' : '');
}
