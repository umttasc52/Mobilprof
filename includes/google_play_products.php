<?php
declare(strict_types=1);

/**
 * Verify an app-scoped Google Play product. The product catalog is authoritative:
 * clients cannot choose a different product type or entitlement.
 */
function verifyGooglePlayConfiguredProduct(PDO $pdo, array $app, array $input): array {
    $token = trim((string)($input['purchase_token'] ?? ''));
    $package = trim((string)($input['package_name'] ?? ''));
    $productId = trim((string)($input['product_id'] ?? ''));
    if ($token === '' || strlen($token) > 4096 || $productId === ''
        || !hash_equals((string)$app['package_name'], $package)) {
        throw new InvalidArgumentException('Invalid purchase request.');
    }

    $find = $pdo->prepare('SELECT product_id,product_name,product_type,entitlement_key,offline_enabled,is_active FROM app_billing_products WHERE app_slug=? AND product_id=? LIMIT 1');
    $find->execute([$app['slug'], $productId]);
    $product = $find->fetch(PDO::FETCH_ASSOC);
    if (!$product || (int)$product['is_active'] !== 1) {
        throw new InvalidArgumentException('Product is not configured for this app.');
    }

    $tokenHash = hash('sha256', $token);
    $known = $pdo->prepare('SELECT app_slug,package_name,product_id,product_type,consumed_at,purchase_state,revoked_at FROM app_purchases WHERE purchase_token_hash=? LIMIT 1');
    $known->execute([$tokenHash]);
    $owner = $known->fetch(PDO::FETCH_ASSOC);
    if ($owner && ($owner['app_slug'] !== $app['slug'] || $owner['package_name'] !== $package || $owner['product_id'] !== $productId)) {
        throw new InvalidArgumentException('Purchase token is already assigned.');
    }
    if ($owner && ($owner['revoked_at'] !== null || $owner['purchase_state'] === 'REVOKED')) {
        throw new InvalidArgumentException('Purchase has been revoked.');
    }
    if ($owner && $product['product_type'] === 'consumable' && $owner['consumed_at'] !== null) {
        throw new InvalidArgumentException('Consumable purchase has already been processed.');
    }

    $accessToken = googlePlayAccessToken();
    $base = 'https://androidpublisher.googleapis.com/androidpublisher/v3/applications/' . rawurlencode($package);
    $state = 'PURCHASED';
    $ackState = 'ACKNOWLEDGEMENT_STATE_UNSPECIFIED';
    $orderId = null;
    $purchaseTimeMs = null;
    $expiresAt = null;
    $purchase = [];

    if ($product['product_type'] === 'subscription') {
        $purchase = googlePlayRequest($base . '/purchases/subscriptionsv2/tokens/' . rawurlencode($token), $accessToken);
        $subscriptionState = (string)($purchase['subscriptionState'] ?? '');
        $activeStates = ['SUBSCRIPTION_STATE_ACTIVE','SUBSCRIPTION_STATE_IN_GRACE_PERIOD'];
        if (!in_array($subscriptionState, $activeStates, true)) {
            throw new InvalidArgumentException('Subscription is not currently entitled.');
        }
        $matched = false;
        foreach (($purchase['lineItems'] ?? []) as $line) {
            if (is_array($line) && hash_equals($productId, (string)($line['productId'] ?? ''))) {
                $matched = true;
                $expiry = strtotime((string)($line['expiryTime'] ?? ''));
                if ($expiry !== false) { $expiresAt = date('Y-m-d H:i:s', $expiry); }
            }
        }
        if (!$matched || $expiresAt === null || strtotime($expiresAt) <= time()) {
            throw new InvalidArgumentException('Subscription product or expiry does not match.');
        }
        $ackState = (string)($purchase['acknowledgementState'] ?? 'ACKNOWLEDGEMENT_STATE_UNSPECIFIED');
        $orderId = isset($purchase['latestOrderId']) ? (string)$purchase['latestOrderId'] : null;
        $start = strtotime((string)($purchase['startTime'] ?? ''));
        if ($start !== false) { $purchaseTimeMs = $start * 1000; }
        if ($ackState === 'ACKNOWLEDGEMENT_STATE_PENDING') {
            googlePlayRequest($base . '/purchases/subscriptions/' . rawurlencode($productId) . '/tokens/' . rawurlencode($token) . ':acknowledge', $accessToken, new stdClass());
            $ackState = 'ACKNOWLEDGEMENT_STATE_ACKNOWLEDGED';
        }
    } else {
        $purchase = googlePlayRequest($base . '/purchases/productsv2/tokens/' . rawurlencode($token), $accessToken);
        $state = (string)($purchase['purchaseStateContext']['purchaseState'] ?? '');
        $matched = false;
        foreach (($purchase['productLineItem'] ?? []) as $line) {
            if (is_array($line) && hash_equals($productId, (string)($line['productId'] ?? ''))) { $matched = true; }
        }
        if ($state !== 'PURCHASED' || !$matched) {
            throw new InvalidArgumentException('One-time product purchase is not completed.');
        }
        $ackState = (string)($purchase['acknowledgementState'] ?? 'ACKNOWLEDGEMENT_STATE_UNSPECIFIED');
        $orderId = isset($purchase['orderId']) ? (string)$purchase['orderId'] : null;
        $start = strtotime((string)($purchase['purchaseCompletionTime'] ?? ''));
        if ($start !== false) { $purchaseTimeMs = $start * 1000; }
        if ($ackState === 'ACKNOWLEDGEMENT_STATE_PENDING') {
            googlePlayRequest($base . '/purchases/products/' . rawurlencode($productId) . '/tokens/' . rawurlencode($token) . ':acknowledge', $accessToken, new stdClass());
            $ackState = 'ACKNOWLEDGEMENT_STATE_ACKNOWLEDGED';
        }
    }

    $save = $pdo->prepare('INSERT INTO app_purchases(app_slug,package_name,product_id,purchase_token_hash,order_id,purchase_time_ms,purchase_state,acknowledgement_state,last_checked_at,revoked_at,product_type,entitlement_key,expires_at,consumed_at) VALUES(?,?,?,?,?,?,?,?,NOW(),NULL,?,?,?,NULL) ON DUPLICATE KEY UPDATE order_id=VALUES(order_id),purchase_time_ms=VALUES(purchase_time_ms),purchase_state=VALUES(purchase_state),acknowledgement_state=VALUES(acknowledgement_state),last_checked_at=NOW(),revoked_at=NULL,product_type=VALUES(product_type),entitlement_key=VALUES(entitlement_key),expires_at=VALUES(expires_at),verified_at=CURRENT_TIMESTAMP');
    $save->execute([$app['slug'],$package,$productId,$tokenHash,$orderId,$purchaseTimeMs,$state,$ackState,$product['product_type'],$product['entitlement_key'],$expiresAt]);

    if ($product['product_type'] === 'consumable') {
        googlePlayRequest($base . '/purchases/products/' . rawurlencode($productId) . '/tokens/' . rawurlencode($token) . ':consume', $accessToken, new stdClass());
        $consumed = $pdo->prepare('UPDATE app_purchases SET consumed_at=NOW() WHERE purchase_token_hash=? AND app_slug=?');
        $consumed->execute([$tokenHash,$app['slug']]);
    }

    return [
        'verified' => true,
        'product_id' => $productId,
        'product_type' => $product['product_type'],
        'entitlement_key' => $product['entitlement_key'],
        'expires_at' => $expiresAt,
        'offline_enabled' => (bool)$product['offline_enabled'],
        'consumable' => $product['product_type'] === 'consumable'
    ];
}
