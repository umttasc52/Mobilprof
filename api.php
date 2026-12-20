<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Cache-Control: public, max-age=60');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    http_response_code(405);
    header('Allow: GET, OPTIONS');
    echo json_encode(['success' => false, 'error' => 'method_not_allowed']);
    exit;
}

$pdo = null;
$slug = '';
$endpoint = 'app';
$logged = false;

function respond(int $status, array $data): never
{
    global $pdo, $slug, $endpoint, $logged;
    if ($pdo instanceof PDO && $slug !== '' && !$logged) {
        $logged = true;
        try {
            $log = $pdo->prepare('INSERT INTO api_requests (app_slug, endpoint, http_status) VALUES (?, ?, ?)');
            $log->execute([$slug, substr($endpoint, 0, 40), $status]);
        } catch (Throwable $ignored) {
            // API responses must remain available even if optional analytics logging fails.
        }
    }
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = preg_replace('#^/api/v1/?#', '', $uri);
$parts = array_values(array_filter(explode('/', trim((string)$path, '/')), 'strlen'));

if (count($parts) < 2 || $parts[0] !== 'apps' || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $parts[1])) {
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => 'not_found']);
    exit;
}

$slug = $parts[1];
$endpoint = isset($parts[2]) ? (string)$parts[2] : 'app';

try {
    $pdo = db();
    $st = $pdo->prepare(
        'SELECT a.app_name, a.slug, a.package_name, a.version_name, a.version_code,
                a.icon_path, a.email, a.updated_at, a.play_store_url, a.admob_app_id,
                a.admob_banner_id, a.admob_interstitial_id, a.admob_rewarded_id,
                a.admob_native_id, a.admob_app_open_id
         FROM apps a
         WHERE a.slug = ? LIMIT 1'
    );
    $st->execute([$slug]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        respond(404, ['success' => false, 'error' => 'app_not_found']);
    }

    $base = 'https://mobilprof.store';
    $app = [
        'app_name' => $row['app_name'],
        'slug' => $row['slug'],
        'package_name' => $row['package_name'],
        'version_name' => $row['version_name'],
        'version_code' => (int)$row['version_code'],
        'email' => $row['email'],
        'updated_at' => $row['updated_at'],
        'icon_url' => $row['icon_path'] ? $base . $row['icon_path'] : null,
        'play_store_url' => $row['play_store_url'],
        'admob' => [
            'app_id' => $row['admob_app_id'],
            'banner_id' => $row['admob_banner_id'],
            'interstitial_id' => $row['admob_interstitial_id'],
            'rewarded_id' => $row['admob_rewarded_id'],
            'native_id' => $row['admob_native_id'],
            'app_open_id' => $row['admob_app_open_id'],
        ],
        'privacy_url' => $base . '/privacy/' . rawurlencode($slug),
        'terms_url' => $base . '/terms/' . rawurlencode($slug),
        'api_url' => $base . '/api/v1/apps/' . rawurlencode($slug),
    ];

    if (count($parts) === 2) {
        respond(200, ['success' => true, 'data' => ['app' => $app, 'links' => ['privacy' => $app['privacy_url'], 'terms' => $app['terms_url']]]]);
    }

    if (count($parts) === 3 && in_array($parts[2], ['privacy', 'terms'], true)) {
        $type = $parts[2];
        $st = $pdo->prepare('SELECT body, email, updated_at FROM pages WHERE slug = ? AND page_type = ? LIMIT 1');
        $st->execute([$slug, $type]);
        $page = $st->fetch(PDO::FETCH_ASSOC);
        if (!$page) {
            respond(404, ['success' => false, 'error' => 'policy_not_found']);
        }
        respond(200, ['success' => true, 'data' => [
            'app' => $app,
            'type' => $type,
            'body' => $page['body'],
            'email' => $page['email'],
            'updated_at' => $page['updated_at'],
            'web_url' => $app[$type . '_url'],
        ]]);
    }

    respond(404, ['success' => false, 'error' => 'not_found']);
} catch (Throwable $e) {
    respond(503, ['success' => false, 'error' => 'service_unavailable']);
}
