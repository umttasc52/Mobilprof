<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/database.php';
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-MobilProf-Key');
header('Cache-Control: no-store');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'OPTIONS') { http_response_code(204); exit; }
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = preg_replace('#^/api/v1/?#', '', $uri);
$parts = array_values(array_filter(explode('/', trim((string)$path, '/')), 'strlen'));
if (count($parts) < 2 || count($parts) > 3 || $parts[0] !== 'apps' || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $parts[1])) {
    http_response_code(404); echo json_encode(['success'=>false,'error'=>'not_found']); exit;
}
$slug = $parts[1];
$endpoint = $parts[2] ?? 'app';
function respond(int $status, array $data): never {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function enforceAppApiKey(PDO $pdo, string $slug): void {
    $configured = $pdo->prepare('SELECT COUNT(*) FROM app_api_credentials WHERE app_slug=? AND is_active=1 AND revoked_at IS NULL');
    $configured->execute([$slug]);
    if ((int)$configured->fetchColumn() === 0) { return; } // Preserve existing installations until keys are provisioned.
    $provided = trim((string)($_SERVER['HTTP_X_MOBILPROF_KEY'] ?? ''));
    if ($provided === '' || strlen($provided) > 256) { respond(401,['success'=>false,'error'=>'api_key_required']); }
    $hash = hash('sha256', $provided);
    $check = $pdo->prepare('SELECT id FROM app_api_credentials WHERE app_slug=? AND public_key=? AND key_prefix=? AND is_active=1 AND revoked_at IS NULL LIMIT 1');
    $check->execute([$slug,$hash,substr($provided,0,12)]);
    if (!$check->fetchColumn()) { respond(401,['success'=>false,'error'=>'invalid_api_key']); }
}
function enforceApiRateLimit(PDO $pdo, string $slug, string $endpoint, int $limit): void {
    $ipHash = hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    $pdo->beginTransaction();
    try {
        $insert = $pdo->prepare('INSERT INTO api_rate_limits(app_slug,endpoint,ip_hash,window_started_at,request_count) VALUES(?,?,?,NOW(),0) ON DUPLICATE KEY UPDATE app_slug=VALUES(app_slug)');
        $insert->execute([$slug,$endpoint,$ipHash]);
        $select = $pdo->prepare('SELECT IF(window_started_at<DATE_SUB(NOW(),INTERVAL 1 MINUTE),1,0) expired,request_count FROM api_rate_limits WHERE app_slug=? AND endpoint=? AND ip_hash=? FOR UPDATE');
        $select->execute([$slug,$endpoint,$ipHash]);
        $row = $select->fetch(PDO::FETCH_ASSOC);
        if (!$row) { throw new RuntimeException('API rate-limit row could not be locked.'); }
        $expired = (int)$row['expired'] === 1;
        $count = $expired ? 1 : (int)$row['request_count'] + 1;
        $update = $pdo->prepare('UPDATE api_rate_limits SET window_started_at=IF(?,NOW(),window_started_at),request_count=? WHERE app_slug=? AND endpoint=? AND ip_hash=?');
        $update->execute([$expired ? 1 : 0,$count,$slug,$endpoint,$ipHash]);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        throw $error;
    }
    if ($count > $limit) { respond(429,['success'=>false,'error'=>'rate_limited','retry_after'=>60]); }
}
try {
    $pdo = db();
    require_once __DIR__ . '/includes/google_play_billing.php';
    $st = $pdo->prepare('SELECT app_name,slug,package_name,version_name,version_code,email,icon_path,updated_at,play_store_url,admob_app_id,admob_banner_id,admob_interstitial_id,admob_rewarded_id,admob_native_id,admob_app_open_id,billing_product_id,billing_enabled,billing_product_name,billing_price_label,billing_offline_enabled FROM apps WHERE slug=? LIMIT 1');
    $st->execute([$slug]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) { respond(404,['success'=>false,'error'=>'app_not_found']); }

    if (in_array($endpoint,['purchase','restore'],true)) {
        if ($method !== 'POST') { respond(405,['success'=>false,'error'=>'method_not_allowed']); }
        $raw = file_get_contents('php://input');
        if ($raw === false || strlen($raw) > 8192) { respond(413,['success'=>false,'error'=>'payload_too_large']); }
        $input = json_decode($raw,true);
        if (!is_array($input) || json_last_error() !== JSON_ERROR_NONE) { respond(400,['success'=>false,'error'=>'invalid_json']); }
        enforceAppApiKey($pdo,$slug);
        enforceApiRateLimit($pdo,$slug,$endpoint,20);
        if ($endpoint === 'purchase' && (int)($row['billing_enabled'] ?? 0) !== 1) { respond(403,['success'=>false,'error'=>'billing_disabled']); }
        try {
            if (!empty($input['product_id'])) {
                require_once __DIR__ . '/includes/google_play_products.php';
                $result = verifyGooglePlayConfiguredProduct($pdo,$row,$input);
            } else {
                $result = verifyGooglePlayLifetimePurchase($pdo,$row,$input);
            }
            respond(200,['success'=>true,'data'=>$result]);
        } catch (InvalidArgumentException $error) {
            respond(403,['success'=>false,'error'=>'purchase_not_valid']);
        } catch (Throwable $error) {
            error_log('Google Play verification failed: '.$error->getMessage());
            respond(503,['success'=>false,'error'=>'purchase_verification_unavailable']);
        }
    }

    if ($endpoint === 'products') {
        if ($method !== 'GET') { respond(405,['success'=>false,'error'=>'method_not_allowed']); }
        $products = $pdo->prepare('SELECT product_id,product_name,product_type,entitlement_key,price_label,offline_enabled FROM app_billing_products WHERE app_slug=? AND is_active=1 ORDER BY id ASC');
        $products->execute([$slug]);
        respond(200,['success'=>true,'data'=>['app_slug'=>$slug,'products'=>$products->fetchAll(PDO::FETCH_ASSOC)]]);
    }

    if ($endpoint === 'errors') {
        if ($method !== 'POST') { respond(405,['success'=>false,'error'=>'method_not_allowed']); }
        $raw = file_get_contents('php://input');
        if ($raw === false || strlen($raw) > 12000) { respond(413,['success'=>false,'error'=>'payload_too_large']); }
        $input = json_decode($raw,true);
        if (!is_array($input) || json_last_error() !== JSON_ERROR_NONE) { respond(400,['success'=>false,'error'=>'invalid_json']); }
        enforceAppApiKey($pdo,$slug);
        if (!hash_equals((string)$row['package_name'],trim((string)($input['package_name'] ?? '')))) { respond(403,['success'=>false,'error'=>'package_mismatch']); }
        enforceApiRateLimit($pdo,$slug,'errors',60);
        $level = strtolower(trim((string)($input['level'] ?? 'error')));
        if (!in_array($level,['error','warning','fatal','info'],true)) { $level = 'error'; }
        $message = trim((string)($input['message'] ?? ''));
        if ($message === '') { respond(400,['success'=>false,'error'=>'message_required']); }
        $truncate = static function(string $value,int $length): string {
            return function_exists('mb_substr') ? mb_substr($value,0,$length,'UTF-8') : substr($value,0,$length);
        };
        $st = $pdo->prepare('INSERT INTO app_errors(app_slug,level,message,stack,source,app_version,device,created_at) VALUES(?,?,?,?,?,?,?,NOW())');
        $st->execute([$slug,$level,$truncate($message,4000),$truncate((string)($input['stack'] ?? ''),7000),$truncate((string)($input['source'] ?? 'android'),100),$truncate((string)($input['version'] ?? $row['version_name']),50),$truncate((string)($input['device'] ?? ''),180)]);
        respond(201,['success'=>true,'id'=>(int)$pdo->lastInsertId()]);
    }

    if ($method !== 'GET') { respond(405,['success'=>false,'error'=>'method_not_allowed']); }
    $base = 'https://mobilprof.store';
    $app = [
        'app_name'=>$row['app_name'],'slug'=>$row['slug'],'package_name'=>$row['package_name'],
        'version_name'=>$row['version_name'],'version_code'=>(int)$row['version_code'],'email'=>$row['email'],
        'icon_url'=>!empty($row['icon_path']) ? $base.(str_starts_with((string)$row['icon_path'],'/')?'':'/').$row['icon_path'] : null,
        'updated_at'=>$row['updated_at'],'play_store_url'=>$row['play_store_url'],
        'billing'=>['enabled'=>(bool)($row['billing_enabled']??false),'product_id'=>$row['billing_product_id']?:null,'product_name'=>$row['billing_product_name']?:'Reklamsız Sürüm','price_label'=>$row['billing_price_label']?:null,'type'=>'managed','lifetime'=>false,'offline_enabled'=>(bool)($row['billing_offline_enabled']??false)],
        'admob'=>['app_id'=>$row['admob_app_id'],'banner_id'=>$row['admob_banner_id'],'interstitial_id'=>$row['admob_interstitial_id'],'rewarded_id'=>$row['admob_rewarded_id'],'native_id'=>$row['admob_native_id'],'app_open_id'=>$row['admob_app_open_id']],
        'privacy_url'=>$base.'/privacy/'.rawurlencode($slug),'terms_url'=>$base.'/terms/'.rawurlencode($slug),'api_url'=>$base.'/api/v1/apps/'.rawurlencode($slug)
    ];
    if (count($parts) === 2) { respond(200,['success'=>true,'data'=>['app'=>$app,'links'=>['privacy'=>$app['privacy_url'],'terms'=>$app['terms_url']]]]); }
    if (count($parts) === 3 && in_array($endpoint,['privacy','terms'],true)) {
        $st = $pdo->prepare('SELECT body,email,updated_at FROM pages WHERE slug=? AND page_type=? LIMIT 1');
        $st->execute([$slug,$endpoint]);
        $page = $st->fetch(PDO::FETCH_ASSOC);
        if (!$page) { respond(404,['success'=>false,'error'=>'policy_not_found']); }
        respond(200,['success'=>true,'data'=>['app'=>$app,'type'=>$endpoint,'body'=>$page['body'],'email'=>$page['email'],'updated_at'=>$page['updated_at'],'web_url'=>$app[$endpoint.'_url']]]);
    }
    respond(404,['success'=>false,'error'=>'not_found']);
} catch (Throwable $error) {
    error_log('MobilProf API: '.$error->getMessage());
    respond(503,['success'=>false,'error'=>'service_unavailable']);
}
