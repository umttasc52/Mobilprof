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
    $subscription = $notification['subscriptionNotification'] ?? null;
    $voided = $notification['voidedPurchaseNotification'] ?? null;
    if (!is_array($oneTime) && !is_array($subscription) && !is_array($voided)) { rtdnRespond(204); }

    $pdo = db();
    $appQuery = $pdo->prepare('SELECT app_name,slug,package_name,billing_product_id,billing_enabled,billing_offline_enabled FROM apps WHERE package_name=? LIMIT 1');
    $appQuery->execute([$package]);
    $app = $appQuery->fetch(PDO::FETCH_ASSOC);
    if (!$app) { rtdnRespond(204); }

    $token = '';
    $product = '';
    $eventType = 'GOOGLE_PLAY_NOTIFICATION';
    if (is_array($voided)) {
        $token = trim((string)($voided['purchaseToken'] ?? ''));
        $productType = (int)($voided['productType'] ?? 0);
        $refundType = (int)($voided['refundType'] ?? 0);
        if ($token === '' || strlen($token) > 4096) { rtdnRespond(204); }
        $eventType = 'PURCHASE_VOIDED';
        $tokenHash = hash('sha256',$token);
        $event = $pdo->prepare('INSERT INTO app_purchase_events(app_slug,message_id,event_type,purchase_token_hash,payload_hash) VALUES(?,?,?,?,?)');
        try { $event->execute([$app['slug'],$messageId,$eventType,$tokenHash,hash('sha256',$raw)]); }
        catch (PDOException $duplicate) { if ((string)$duplicate->getCode()==='23000') { rtdnRespond(204); } throw $duplicate; }
        $revoke = $pdo->prepare("UPDATE app_purchases SET purchase_state='REVOKED',revoked_at=COALESCE(revoked_at,NOW()),last_checked_at=NOW() WHERE app_slug=? AND package_name=? AND purchase_token_hash=?");
        $revoke->execute([$app['slug'],$package,$tokenHash]);
    } else {
        if (is_array($oneTime)) {
            $product = trim((string)($oneTime['sku'] ?? ''));
            $token = trim((string)($oneTime['purchaseToken'] ?? ''));
            $noticeType = (int)($oneTime['notificationType'] ?? 0);
            $eventType = 'ONE_TIME_NOTIFICATION_'.$noticeType;
        } else {
            $product = trim((string)($subscription['subscriptionId'] ?? ''));
            $token = trim((string)($subscription['purchaseToken'] ?? ''));
            $noticeType = (int)($subscription['notificationType'] ?? 0);
            $eventType = 'SUBSCRIPTION_NOTIFICATION_'.$noticeType;
        }
        if ($product === '' || $token === '' || strlen($token)>4096) { rtdnRespond(204); }
        $event = $pdo->prepare('INSERT INTO app_purchase_events(app_slug,message_id,event_type,purchase_token_hash,payload_hash) VALUES(?,?,?,?,?)');
        try { $event->execute([$app['slug'],$messageId,$eventType,hash('sha256',$token),hash('sha256',$raw)]); }
        catch (PDOException $duplicate) { if ((string)$duplicate->getCode()==='23000') { rtdnRespond(204); } throw $duplicate; }

        $productQuery = $pdo->prepare('SELECT product_id,product_type,entitlement_key,offline_enabled,is_active FROM app_billing_products WHERE app_slug=? AND product_id=? LIMIT 1');
        $productQuery->execute([$app['slug'],$product]);
        $configured = $productQuery->fetch(PDO::FETCH_ASSOC);
        if (!$configured || (int)$configured['is_active']!==1) {
            // Legacy one-time product remains supported for existing installations.
            if (!is_array($oneTime) || !hash_equals((string)($app['billing_product_id']??''),$product)) { rtdnRespond(204); }
            try { verifyGooglePlayLifetimePurchase($pdo,$app,['purchase_token'=>$token,'package_name'=>$package]); }
            catch (InvalidArgumentException $expectedLifecycleState) {}
        } else {
            require_once __DIR__.'/includes/google_play_products.php';
            try {
                verifyGooglePlayConfiguredProduct($pdo,$app,['purchase_token'=>$token,'package_name'=>$package,'product_id'=>$product]);
            } catch (InvalidArgumentException $inactivePurchase) {
                $terminalOneTime = is_array($oneTime) && $noticeType === 2;
                $terminalSubscription = is_array($subscription) && in_array($noticeType,[3,5,10,12,13,17],true);
                if ($terminalOneTime || $terminalSubscription) {
                    $revoke=$pdo->prepare("UPDATE app_purchases SET purchase_state='REVOKED',revoked_at=COALESCE(revoked_at,NOW()),last_checked_at=NOW() WHERE app_slug=? AND package_name=? AND product_id=? AND purchase_token_hash=?");
                    $revoke->execute([$app['slug'],$package,$product,hash('sha256',$token)]);
                }
            }
        }
    }
    rtdnRespond(204);
} catch (Throwable $error) {
    error_log('MobilProf RTDN: ' . $error->getMessage());
    rtdnRespond(503,['success'=>false,'error'=>'notification_processing_unavailable']);
}
