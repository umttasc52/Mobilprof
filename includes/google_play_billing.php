<?php
declare(strict_types=1);

/**
 * Google Play one-time product verification.
 * Configure GOOGLE_PLAY_SERVICE_ACCOUNT_JSON on the hosting environment.
 * Never put service-account credentials in the Android application.
 */
function googlePlayBase64Url(string $value): string {
    return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
}

function googlePlayAccessToken(): string {
    $raw = getenv('GOOGLE_PLAY_SERVICE_ACCOUNT_JSON') ?: '';
    $account = json_decode($raw, true);
    if (!is_array($account) || empty($account['client_email']) || empty($account['private_key'])) {
        throw new RuntimeException('Google Play verification is not configured.');
    }
    $now = time();
    $header = googlePlayBase64Url(json_encode(['alg'=>'RS256','typ'=>'JWT']));
    $claims = googlePlayBase64Url(json_encode([
        'iss'=>$account['client_email'],
        'scope'=>'https://www.googleapis.com/auth/androidpublisher',
        'aud'=>'https://oauth2.googleapis.com/token',
        'iat'=>$now,
        'exp'=>$now+3600
    ]));
    $unsigned = $header.'.'.$claims;
    $key = openssl_pkey_get_private($account['private_key']);
    if ($key === false || !openssl_sign($unsigned, $signature, $key, OPENSSL_ALGO_SHA256)) {
        throw new RuntimeException('Google Play service-account signing failed.');
    }
    $assertion = $unsigned.'.'.googlePlayBase64Url($signature);
    $ch = curl_init('https://oauth2.googleapis.com/token');
    curl_setopt_array($ch, [
        CURLOPT_POST=>true,
        CURLOPT_POSTFIELDS=>http_build_query([
            'grant_type'=>'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion'=>$assertion
        ]),
        CURLOPT_RETURNTRANSFER=>true,
        CURLOPT_CONNECTTIMEOUT=>10,
        CURLOPT_TIMEOUT=>20
    ]);
    $body = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $result = json_decode((string)$body, true);
    if ($status !== 200 || !is_array($result) || empty($result['access_token'])) {
        throw new RuntimeException('Google Play OAuth token request failed.');
    }
    return (string)$result['access_token'];
}

function googlePlayRequest(string $url, string $accessToken, array|object|null $payload = null): array {
    $headers = ['Authorization: Bearer '.$accessToken, 'Accept: application/json'];
    $options = [
        CURLOPT_RETURNTRANSFER=>true,
        CURLOPT_CONNECTTIMEOUT=>10,
        CURLOPT_TIMEOUT=>20,
        CURLOPT_HTTPHEADER=>$headers
    ];
    if ($payload !== null) {
        $options[CURLOPT_POST] = true;
        $options[CURLOPT_POSTFIELDS] = json_encode($payload);
        $options[CURLOPT_HTTPHEADER][] = 'Content-Type: application/json';
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, $options);
    $body = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $data = json_decode((string)$body, true);
    if ($status < 200 || $status >= 300 || !is_array($data)) {
        throw new RuntimeException('Google Play purchase API rejected the request.');
    }
    return $data;
}

function verifyGooglePlayLifetimePurchase(PDO $pdo, array $app, array $input): array {
    $token = trim((string)($input['purchase_token'] ?? ''));
    $package = trim((string)($input['package_name'] ?? ''));
    $product = (string)($app['billing_product_id'] ?: 'skystack_no_ads');
    if ($token === '' || strlen($token) > 4096 || !hash_equals((string)$app['package_name'], $package)) {
        throw new InvalidArgumentException('Invalid purchase data.');
    }
    $accessToken = googlePlayAccessToken();
    $base = 'https://androidpublisher.googleapis.com/androidpublisher/v3/applications/'
        .rawurlencode($package).'/purchases/productsv2/tokens/'.rawurlencode($token);
    $purchase = googlePlayRequest($base, $accessToken);
    $state = (string)($purchase['purchaseState'] ?? '');
    $lineItems = $purchase['productLineItem'] ?? [];
    $matchedProduct = false;
    if (is_array($lineItems)) {
        foreach ($lineItems as $lineItem) {
            if (is_array($lineItem) && (string)($lineItem['productId'] ?? '') === $product) $matchedProduct = true;
        }
    }
    if ($state !== 'PURCHASED' || !$matchedProduct) {
        throw new InvalidArgumentException('Purchase is not completed or does not match this product.');
    }

    $tokenHash = hash('sha256', $token);
    $pdo->exec("CREATE TABLE IF NOT EXISTS app_purchases (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        app_slug VARCHAR(160) NOT NULL,
        package_name VARCHAR(255) NOT NULL,
        product_id VARCHAR(100) NOT NULL,
        purchase_token_hash CHAR(64) NOT NULL,
        order_id VARCHAR(255) NULL,
        purchase_time_ms BIGINT UNSIGNED NULL,
        purchase_state VARCHAR(32) NOT NULL DEFAULT 'PURCHASED',
        acknowledgement_state VARCHAR(48) NULL,
        last_checked_at DATETIME NULL,
        revoked_at DATETIME NULL,
        verified_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_purchase_token_hash (purchase_token_hash),
        KEY idx_app_purchases_slug (app_slug, verified_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $existing = $pdo->prepare('SELECT app_slug,package_name,product_id FROM app_purchases WHERE purchase_token_hash=? LIMIT 1');
    $existing->execute([$tokenHash]);
    $known = $existing->fetch(PDO::FETCH_ASSOC);
    if ($known && ($known['app_slug'] !== $app['slug'] || $known['package_name'] !== $package || $known['product_id'] !== $product)) {
        throw new InvalidArgumentException('Purchase token has already been assigned.');
    }

    if ((string)($purchase['acknowledgementState'] ?? '') === 'ACKNOWLEDGEMENT_STATE_PENDING') {
        $ackUrl = 'https://androidpublisher.googleapis.com/androidpublisher/v3/applications/'
            .rawurlencode($package).'/purchases/products/'.rawurlencode($product)
            .'/tokens/'.rawurlencode($token).':acknowledge';
        googlePlayRequest($ackUrl, $accessToken, new stdClass());
    }

    $save = $pdo->prepare('INSERT INTO app_purchases(app_slug,package_name,product_id,purchase_token_hash,order_id,purchase_time_ms,purchase_state,acknowledgement_state,last_checked_at) VALUES(?,?,?,?,?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE verified_at=CURRENT_TIMESTAMP,purchase_state=VALUES(purchase_state),acknowledgement_state=VALUES(acknowledgement_state),last_checked_at=NOW()');
    $save->execute([
        $app['slug'], $package, $product, $tokenHash,
        isset($purchase['orderId']) ? (string)$purchase['orderId'] : null,
        isset($purchase['purchaseCompletionTime']) ? (int)(strtotime((string)$purchase['purchaseCompletionTime'])*1000) : null,
        $state, (string)($purchase['acknowledgementState'] ?? 'ACKNOWLEDGEMENT_STATE_UNKNOWN')
    ]);
    return ['verified'=>true,'product_id'=>$product,'lifetime'=>true,'offline_enabled'=>(bool)($app['billing_offline_enabled']??true)];
}
