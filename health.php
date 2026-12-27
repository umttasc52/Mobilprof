<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$healthy = false;
$config = dirname(__DIR__) . '/config/database.php';
if (is_file($config)) {
    try {
        require_once $config;
        db()->query('SELECT 1');
        $healthy = true;
    } catch (Throwable $error) {
        error_log('MobilProf health: ' . $error->getMessage());
    }
}

$status = [
    'success' => $healthy,
    'status' => $healthy ? 'ok' : 'unavailable',
    'service' => 'mobilprof',
    'database' => $healthy ? 'ok' : 'unavailable',
    'time' => gmdate('c'),
];
if (!$healthy) {
    http_response_code(503);
}
echo json_encode($status, JSON_UNESCAPED_SLASHES);
