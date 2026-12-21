<?php
declare(strict_types=1);

/** Google Play one-time product verification. Keep service-account credentials server-side. */
function googlePlayBase64Url(string $value): string {
    return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
}
function googlePlayAccessToken(): string {
    $accountJson = getenv('GOOGLE_PLAY_SERVICE_ACCOUNT_JSON') ?: '';
    if ($accountJson === '') {
        // Hosting layout: account-root/private is a sibling of public_html.
        $credentialsPath = dirname(__DIR__, 2) . '/private/mobilprof-play-billing-cf5db09419ee.json';
        if (is_file($credentialsPath) && is_readable($credentialsPath)) {
            $accountJson = (string)file_get_contents($credentialsPath);
        }
    }
    $account = json_decode($accountJson, true);
    if (!is_array($account) || empty($account['client_email']) || empty($account['private_key'])) {
        throw new RuntimeException('Google Play verification is not configured or credentials file is unreadable/invalid.');
    }
    $now = time();
    $header = googlePlayBase64Url((string)json_encode(['alg'=>'RS256','typ'=>'JWT']));
    $claims = googlePlayBase64Url((string)json_encode(['iss'=>$account['client_email'],'scope'=>'https://www.googleapis.com/auth/androidpublisher','aud'=>'https://oauth2.googleapis.com/token','iat'=>$now,'exp'=>$now+3600]));
    $unsigned = $header.'.'.$claims;
    $key = openssl_pkey_get_private((string)$account['private_key']);
    if ($key === false || !openssl_sign($unsigned,$signature,$key,OPENSSL_ALGO_SHA256)) { throw new RuntimeException('Google Play service-account signing failed.'); }
    $ch = curl_init('https://oauth2.googleapis.com/token');
    if ($ch === false) { throw new RuntimeException('Unable to initialize Google OAuth request.'); }
    curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query(['grant_type'=>'urn:ietf:params:oauth:grant-type:jwt-bearer','assertion'=>$unsigned.'.'.googlePlayBase64Url($signature)]),CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_TIMEOUT=>20]);
    $body = curl_exec($ch); $status = (int)curl_getinfo($ch,CURLINFO_HTTP_CODE); $curlError = curl_error($ch); curl_close($ch);
    $result = json_decode((string)$body,true);
    if ($body === false || $status !== 200 || !is_array($result) || empty($result['access_token'])) { throw new RuntimeException('Google OAuth token request failed (HTTP '.$status.'): '.$curlError); }
    return (string)$result['access_token'];
}
function googlePlayRequest(string $url,string $accessToken,array|object|null $payload=null): array {
    $headers = ['Authorization: Bearer '.$accessToken,'Accept: application/json'];
    $options = [CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_TIMEOUT=>20,CURLOPT_HTTPHEADER=>$headers];
    if ($payload !== null) {
        $encoded = json_encode($payload);
        if ($encoded === false) { throw new RuntimeException('Unable to encode Google Play request.'); }
        $options[CURLOPT_POST] = true; $options[CURLOPT_POSTFIELDS] = $encoded;
        $options[CURLOPT_HTTPHEADER][] = 'Content-Type: application/json';
    }
    $ch = curl_init($url);
    if ($ch === false) { throw new RuntimeException('Unable to initialize Google Play request.'); }
    curl_setopt_array($ch,$options);
    $body = curl_exec($ch); $status = (int)curl_getinfo($ch,CURLINFO_HTTP_CODE); $curlError = curl_error($ch); curl_close($ch);
    // Google Play acknowledge endpoints legitimately return HTTP 204 with an empty body.
    if ($body !== false && $status === 204) { return []; }
    $data = json_decode((string)$body,true);
    if ($body === false || $status < 200 || $status >= 300 || !is_array($data)) {
        $apiMessage = is_array($data) ? (string)($data['error']['message'] ?? $data['error_description'] ?? '') : '';
        // Keep the diagnostic useful without ever logging bearer tokens or service-account secrets.
        $detail = $apiMessage !== '' ? $apiMessage : trim((string)$body);
        if (strlen($detail) > 1200) { $detail = substr($detail, 0, 1200); }
        throw new RuntimeException('Google Play API request failed (HTTP '.$status.'): '.($detail !== '' ? $detail : $curlError));
    }
    return $data;
}
function verifyGooglePlayLifetimePurchase(PDO $pdo,array $app,array $input): array {
    $token = trim((string)($input['purchase_token'] ?? ''));
    $package = trim((string)($input['package_name'] ?? ''));
    $product = trim((string)($app['billing_product_id'] ?? ''));
    if ($token === '' || strlen($token) > 4096 || $product === '' || !hash_equals((string)$app['package_name'],$package)) {
        throw new InvalidArgumentException('Invalid purchase data.');
    }
    $accessToken = googlePlayAccessToken();
    $url = 'https://androidpublisher.googleapis.com/androidpublisher/v3/applications/'.rawurlencode($package).'/purchases/productsv2/tokens/'.rawurlencode($token);
    $purchase = googlePlayRequest($url,$accessToken);
    $state = (string)($purchase['purchaseStateContext']['purchaseState'] ?? '');
    $matchedProduct = false;
    foreach (($purchase['productLineItem'] ?? []) as $item) {
        if (is_array($item) && hash_equals($product,(string)($item['productId'] ?? ''))) { $matchedProduct = true; break; }
    }
    $tokenHash = hash('sha256',$token);
    $existing = $pdo->prepare('SELECT app_slug,package_name,product_id FROM app_purchases WHERE purchase_token_hash=? LIMIT 1');
    $existing->execute([$tokenHash]); $known = $existing->fetch(PDO::FETCH_ASSOC);
    if ($known && ($known['app_slug'] !== $app['slug'] || $known['package_name'] !== $package || $known['product_id'] !== $product)) {
        throw new InvalidArgumentException('Purchase token has already been assigned.');
    }
    if ($state !== 'PURCHASED' || !$matchedProduct) {
        if ($state === 'CANCELLED' && $known) {
            $revoke = $pdo->prepare("UPDATE app_purchases SET purchase_state='CANCELLED',revoked_at=COALESCE(revoked_at,NOW()),last_checked_at=NOW() WHERE purchase_token_hash=? AND app_slug=? AND package_name=? AND product_id=?");
            $revoke->execute([$tokenHash,$app['slug'],$package,$product]);
        }
        throw new InvalidArgumentException('Purchase is not completed or product does not match.');
    }
    $purchaseTime = null;
    if (!empty($purchase['purchaseCompletionTime'])) {
        $timestamp = strtotime((string)$purchase['purchaseCompletionTime']);
        if ($timestamp !== false) { $purchaseTime = $timestamp * 1000; }
    }
    $ackState = (string)($purchase['acknowledgementState'] ?? 'ACKNOWLEDGEMENT_STATE_UNSPECIFIED');
    if ($ackState === 'ACKNOWLEDGEMENT_STATE_PENDING') {
        $ackUrl = 'https://androidpublisher.googleapis.com/androidpublisher/v3/applications/'.rawurlencode($package).'/purchases/products/'.rawurlencode($product).'/tokens/'.rawurlencode($token).':acknowledge';
        googlePlayRequest($ackUrl,$accessToken,new stdClass());
        $ackState = 'ACKNOWLEDGEMENT_STATE_ACKNOWLEDGED';
    }
    $save = $pdo->prepare('INSERT INTO app_purchases(app_slug,package_name,product_id,purchase_token_hash,order_id,purchase_time_ms,purchase_state,acknowledgement_state,last_checked_at,revoked_at) VALUES(?,?,?,?,?,?,?,?,NOW(),NULL) ON DUPLICATE KEY UPDATE order_id=VALUES(order_id),purchase_time_ms=VALUES(purchase_time_ms),purchase_state=VALUES(purchase_state),acknowledgement_state=VALUES(acknowledgement_state),last_checked_at=NOW(),revoked_at=NULL,verified_at=CURRENT_TIMESTAMP');
    $save->execute([$app['slug'],$package,$product,$tokenHash,isset($purchase['orderId'])?(string)$purchase['orderId']:null,$purchaseTime,$state,$ackState]);
    // Re-read after the unique-token upsert to close concurrent cross-app token reuse.
    $ownerCheck=$pdo->prepare('SELECT app_slug,package_name,product_id,revoked_at,purchase_state FROM app_purchases WHERE purchase_token_hash=? LIMIT 1');
    $ownerCheck->execute([$tokenHash]);
    $stored=$ownerCheck->fetch(PDO::FETCH_ASSOC);
    if(!$stored||$stored['app_slug']!==$app['slug']||$stored['package_name']!==$package||$stored['product_id']!==$product||$stored['revoked_at']!==null||$stored['purchase_state']!=='PURCHASED')throw new InvalidArgumentException('Purchase token is already assigned or not active.');
    return ['verified'=>true,'product_id'=>$product,'lifetime'=>true,'offline_enabled'=>(bool)($app['billing_offline_enabled'] ?? false)];
}
