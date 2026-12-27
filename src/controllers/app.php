<?php
declare(strict_types=1);

defined('MOBILPROF_ROOT') || exit;

$slug = (string)($_GET['slug'] ?? '');
$format = ($_GET['format'] ?? '') === 'json' ? 'json' : 'html';

if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
    if ($format === 'json') {
        http_response_code(404);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'error' => 'app_not_found']);
    } else {
        mobilprof_render_error(404, 'Uygulama bulunamadı', 'Bu adrese ait bir uygulama veya oyun kaydı yok.');
    }
    exit;
}

try {
    mobilprof_load_config();
    $pdo = db();
    $row = mobilprof_find_app($pdo, $slug);
    if (!$row) {
        if ($format === 'json') {
            http_response_code(404);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'error' => 'app_not_found']);
        } else {
            mobilprof_render_error(404, 'Uygulama bulunamadı', 'Bu adrese ait bir uygulama veya oyun kaydı yok.');
        }
        exit;
    }
    $payload = mobilprof_app_payload($pdo, $row);
} catch (Throwable $error) {
    error_log('MobilProf app page: ' . $error->getMessage());
    if ($format === 'json') {
        http_response_code(503);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'error' => 'service_unavailable']);
    } else {
        mobilprof_render_error(503, 'Bilgiler şu anda kullanılamıyor', 'Servise geçici olarak ulaşılamıyor. Lütfen biraz sonra tekrar deneyin.');
    }
    exit;
}

if ($format === 'json') {
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');
    header('Cache-Control: public, max-age=60');
    echo json_encode(['success' => true, 'data' => $payload], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

mobilprof_render('app', [
    'payload' => $payload,
    'slug' => $slug,
]);
