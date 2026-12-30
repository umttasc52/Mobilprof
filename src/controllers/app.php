<?php
declare(strict_types=1);
defined('MOBILPROF_ROOT') || exit;
$slug = (string)($_GET['slug'] ?? '');
$format = ($_GET['format'] ?? '') === 'json' ? 'json' : 'html';
if ($format !== 'json') {
    http_response_code(404);
    exit;
}
if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
    http_response_code(404);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'error' => 'app_not_found']);
    exit;
}
try {
    mobilprof_load_config();
    $pdo = db();
    $row = mobilprof_find_app($pdo, $slug);
    if (!$row) {
        http_response_code(404);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'error' => 'app_not_found']);
        exit;
    }
    $payload = mobilprof_app_payload($pdo, $row);
} catch (Throwable $error) {
    error_log('MobilProf app JSON: ' . $error->getMessage());
    http_response_code(503);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'error' => 'service_unavailable']);
    exit;
}
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Cache-Control: public, max-age=60');
echo json_encode(['success' => true, 'data' => $payload], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
