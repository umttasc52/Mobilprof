<?php
declare(strict_types=1);

define('MOBILPROF_ADMIN', true);
if (!defined('MOBILPROF_ROOT')) {
    define('MOBILPROF_ROOT', dirname(__DIR__));
}
if (!defined('MOBILPROF_ADMIN_ROOT')) {
    define('MOBILPROF_ADMIN_ROOT', __DIR__);
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}

require_once MOBILPROF_ROOT . '/src/bootstrap.php';

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return (string)$_SESSION['csrf'];
}

function verify_csrf(): void
{
    if (!hash_equals((string)($_SESSION['csrf'] ?? ''), (string)($_POST['csrf'] ?? ''))) {
        http_response_code(419);
        exit('Oturum doğrulaması başarısız. Sayfayı yenileyin.');
    }
}

function is_logged_in(): bool
{
    return isset($_SESSION['admin_id']);
}

function admin_initial(string $name): string
{
    return mobilprof_initial($name);
}

function admin_asset(string $path): string
{
    $relative = ltrim($path, '/');
    $file = MOBILPROF_ADMIN_ROOT . '/' . $relative;
    $version = is_file($file) ? (int)filemtime($file) : 0;

    return $relative . ($version > 0 ? '?v=' . $version : '');
}
