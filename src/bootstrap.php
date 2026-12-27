<?php
declare(strict_types=1);

if (!defined('MOBILPROF_ROOT')) {
    define('MOBILPROF_ROOT', dirname(__DIR__));
}
if (!defined('MOBILPROF_BASE_URL')) {
    define('MOBILPROF_BASE_URL', 'https://mobilprof.store');
}

require_once MOBILPROF_ROOT . '/src/app-data.php';

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function mobilprof_config_path(): string
{
    return dirname(MOBILPROF_ROOT) . '/config/database.php';
}

function mobilprof_load_config(): void
{
    static $loaded = false;
    if ($loaded) {
        return;
    }

    $path = mobilprof_config_path();
    if (!is_file($path)) {
        throw new RuntimeException('Database configuration is missing.');
    }

    require_once $path;
    $loaded = true;
}

function asset_url(string $path): string
{
    $relative = ltrim($path, '/');
    $file = MOBILPROF_ROOT . '/' . $relative;
    $version = is_file($file) ? (int)filemtime($file) : 0;

    return '/' . $relative . ($version > 0 ? '?v=' . $version : '');
}

function mobilprof_initial(string $name): string
{
    $name = trim($name);
    if ($name === '') {
        return 'M';
    }

    return function_exists('mb_substr')
        ? mb_strtoupper(mb_substr($name, 0, 1, 'UTF-8'), 'UTF-8')
        : strtoupper(substr($name, 0, 1));
}

function mobilprof_render(string $view, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require MOBILPROF_ROOT . '/src/views/' . $view . '.php';
}

function mobilprof_render_error(int $status, string $title, string $message): void
{
    http_response_code($status);
    mobilprof_render('error', [
        'errorStatus' => $status,
        'errorTitle' => $title,
        'errorMessage' => $message,
    ]);
}
