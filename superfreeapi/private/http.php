<?php
declare(strict_types=1);

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function json_out(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function bearer_token(): string
{
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if ($header === '' && function_exists('getallheaders')) {
        $headers = getallheaders();
        foreach ($headers as $name => $value) {
            if (strtolower((string)$name) === 'authorization') {
                $header = (string)$value;
                break;
            }
        }
    }
    return str_starts_with($header, 'Bearer ') ? trim(substr($header, 7)) : '';
}

function base_path(): string
{
    $script = (string)($_SERVER['SCRIPT_NAME'] ?? '');
    if ($script === '' || !str_ends_with($script, '.php')) {
        // PHP built-in router server sets SCRIPT_NAME to the requested static file.
        $docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
        $appDir = realpath(__DIR__ . '/..');
        if ($docRoot !== false && $appDir !== false && str_starts_with($appDir, $docRoot)) {
            return rtrim(str_replace('\\', '/', substr($appDir, strlen($docRoot))), '/');
        }
        return '';
    }
    $dir = rtrim(str_replace('\\', '/', dirname($script)), '/');
    return $dir === '.' || $dir === '/' ? '' : $dir;
}

function route_path(): string
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $path = is_string($path) ? $path : '/';
    $base = base_path();
    if ($base !== '' && ($path === $base || str_starts_with($path, $base . '/'))) {
        $path = substr($path, strlen($base));
    }
    $path = '/' . trim($path, '/');
    return $path === '//' ? '/' : $path;
}

function method(): string
{
    return strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
}

function go(string $path): never
{
    $base = base_path();
    $target = $base . (str_starts_with($path, '/') ? $path : '/' . $path);
    header('Location: ' . $target);
    exit;
}
