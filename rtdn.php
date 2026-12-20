<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once __DIR__ . '/includes/google_play_billing.php';
header('Cache-Control: no-store');
header('Content-Type: application/json; charset=utf-8');

function rtdnRespond(int $status, array $body = []): never {
    http_response_code($status);
    if ($status !== 204) { echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); }
    exit;
}

function verifyPubsubBearer(): void {
    $audience = trim((string)getenv('GOOGLE_PUBSUB_AUDIENCE'));
    $expectedEmail = strtolower(trim((string)getenv('GOOGLE_PUBSUB_SERVICE_ACCOUNT_EMAIL')));
    $authorization = (string)($_SERVER['HTTP_AUTHORIZATION'] ?? '');
    if ($audience === '' || $expectedEmail === '' || !preg_match('/^Bearer\s+(.+)$/i', $authorization, $match)) {
        rtdnRespond(401, ['success'=>false,'error'=>'unauthorized']);
    }
    $jwt = trim($match[1]);
    if ($jwt === '' || strlen($jwt) > 8192) { rtdnRespond(401, ['success'=>false,'error'=>'unauthorized']); }
    $ch = curl_init('https://oauth2.googleapis.com/tokeninfo?id_token=' . rawurlencode($jwt));
    if ($ch === false) { throw new RuntimeException('Unable to initialize Pub/Sub token verification.'); }
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>8,CURLOPT_TIMEOUT=>15]);
    $body = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    $claims = json_decode((string)$body, true);
    if ($body === false || $status !== 200 || !is_array($claims)) { throw new RuntimeException('Pub/Sub identity verification failed: ' . $curlError); }
    $issuer = (string)($claims['iss'] ?? '');
    $email = strtolower((string)($claims['email'] ?? ''));
    $verified = filter_var($claims['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);
    if (!in_array($issuer,['accounts.google.com','https://accounts.google.com'],true)
        || !hash_equals($audience,(string)($claims['aud'] ?? ''))
        || !hash_equals($expectedEmail,$email)
        || !$verified
        || (int)($claims['exp'] ?? 0) < time()) {
        rtdnRespond(401, ['success'=>false,'error'=>'unauthorized']);
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    rtdnRespond(405, ['success'=>false,'error'=>'method_not_allowed']);
}

try {
    verifyPubsubBearer();
    $raw = file_get_contents('php://input');
    if ($raw === false || strlen($raw) > 65536) { rtdnRespond(413, ['success'=>false,'error'=>'payload_too_large']); }
    $envelope = json_decode($raw, true);
    $encoded = is_array($envelope) ? ($envelope['message']['data'] ?? null) : null;
    $messageId = trim((string)($envelope['message']['messageId'] ?? ''));
    if (!is_string($encoded) || $encoded === '' || $messageId === '' || strlen($messageId) > 255) {
        rtdnRespond(400,['success'=>false,'error'=>'invalid_pubsub_message']);
    }
    $decoded = base64_decode($encoded, true);
    $notification = is_string($decoded) ? json_decode($decoded, true) : null;
    if (!is_array($notification) || json_last_error() !== JSON_ERROR_NONE) {
        rtdnRespond(400,['success'=>false,'error'=>'invalid_notification']);
    }

    $package = trim((string)($notification['packageName'] ?? ''));
    if ($package === '') { rtdnRespond(400,['success'=>false,'error'=>'missing_package_name']); }

    $oneTime = $notification['oneTimeProductNotification'] ?? null;
    $voided = $notification['voidedPurchaseNotification'] ?? null;
    if (!is_array($oneTime) && !is_array($voided)) { rtdnRespond(204); }

    $pdo = db();
    $appQuery = $pdo->prepare('SELECT app_name,slug,package_name,billing_product_id,billing_enabled,billing_offline_enabled FROM apps WHERE package_name=? LIMIT 1');
    $appQuery->execute([$package]);
    $app = $appQuery->fetch(PDO::FETCH_ASSOC);
    if (!$app) { rtdnRespond(204); }

    $token = '';
    $product = '';
    $eventType = '';
    $tokenHash = null;
    $pdo->beginTransaction();
    try {
        if (is_array($voided)) {
            $token = trim((string)($voided['purchaseToken'] ?? ''));
            $productType = (int)($voided['productType'] ?? 0);
            $refundType = (int)($voided['refundType'] ?? 0);
            if ($token === '' || strlen($token) > 4096 || $productType !== 2 || !in_array($refundType,[1,2],true)) {
                $pdo->rollBack();
                rtdnRespond(204);
            }
            $eventType = $refundType === 1 ? 'ONE_TIME_PRODUCT_VOIDED_FULL_REFUND' : 'ONE_TIME_PRODUCT_VOIDED_PARTIAL_REFUND';
            $tokenHash = hash('sha256',$token);
            $event = $pdo->prepare('INSERT INTO app_purchase_events(app_slug,message_id,event_type,purchase_token_hash,payload_hash) VALUES(?,?,?,?,?)');
            try {
                $event->execute([$app['slug'],$messageId,$eventType,$tokenHash,hash('sha256',$raw)]);
            } catch (PDOException $duplicate) {
                if ((string)$duplicate->getCode() === '23000') { $pdo->rollBack(); rtdnRespond(204); }
                throw $duplicate;
            }
            // This product is a single non-consumable entitlement; any voided quantity invalidates it.
            $revoke = $pdo->prepare("UPDATE app_purchases SET purchase_state='REVOKED',revoked_at=COALESCE(revoked_at,NOW()),last_checked_at=NOW() WHERE app_slug=? AND package_name=? AND purchase_token_hash=?");
            $revoke->execute([$app['slug'],$package,$tokenHash]);
        } else {
            $product = trim((string)($oneTime['sku'] ?? ''));
            $token = trim((string)($oneTime['purchaseToken'] ?? ''));
            $type = (int)($oneTime['notificationType'] ?? 0);
            // Current RTDN one-time notification types: 1=purchased, 2=canceled.
            // Refunds/revocations are delivered separately as VoidedPurchaseNotification.
            if ($product === '' || $token === '' || strlen($token) > 4096 || !in_array($type,[1,2],true)) {
                $pdo->rollBack();
                rtdnRespond(204);
            }
            if (!hash_equals((string)($app['billing_product_id'] ?? ''),$product)) {
                $pdo->rollBack();
                rtdnRespond(204);
            }
            $eventType = $type === 1 ? 'ONE_TIME_PRODUCT_PURCHASED' : 'ONE_TIME_PRODUCT_CANCELED';
            $tokenHash = hash('sha256',$token);
            $event = $pdo->prepare('INSERT INTO app_purchase_events(app_slug,message_id,event_type,purchase_token_hash,payload_hash) VALUES(?,?,?,?,?)');
            try {
                $event->execute([$app['slug'],$messageId,$eventType,$tokenHash,hash('sha256',$raw)]);
            } catch (PDOException $duplicate) {
                if ((string)$duplicate->getCode() === '23000') { $pdo->rollBack(); rtdnRespond(204); }
                throw $duplicate;
            }
            try {
                verifyGooglePlayLifetimePurchase($pdo,$app,['purchase_token'=>$token,'package_name'=>$package]);
            } catch (InvalidArgumentException $expectedLifecycleState) {
                // Pending/cancelled purchase states are expected lifecycle outcomes.
            }
        }
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        throw $error;
    }
    rtdnRespond(204);
} catch (Throwable $error) {
    error_log('MobilProf RTDN: ' . $error->getMessage());
    rtdnRespond(503,['success'=>false,'error'=>'notification_processing_unavailable']);
}
