<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

function vault_key(): string
{
    global $config;
    $secret = (string)($config['app_secret'] ?? '');
    if ($secret === '' || $secret === 'CHANGE_TO_A_LONG_RANDOM_SECRET') {
        throw new RuntimeException('config.php içinde güçlü bir app_secret tanımlanmalıdır.');
    }
    return hash('sha256', $secret, true);
}

function vault_save_key(int $userId, int $providerId, string $plaintext, string $label = ''): int
{
    if ($plaintext === '') {
        throw new RuntimeException('API anahtarı boş olamaz.');
    }
    $iv = random_bytes(12);
    $tag = '';
    $ciphertext = openssl_encrypt($plaintext, 'aes-256-gcm', vault_key(), OPENSSL_RAW_DATA, $iv, $tag);
    if ($ciphertext === false || strlen($tag) !== 16) {
        throw new RuntimeException('Anahtar şifrelenemedi.');
    }
    db()->prepare(
        'INSERT INTO user_provider_keys (user_id, provider_id, label, key_ciphertext, key_iv, key_tag, enabled, health_status)
         VALUES (?, ?, ?, ?, ?, ?, 1, NULL)
         ON DUPLICATE KEY UPDATE
           label = VALUES(label),
           key_ciphertext = VALUES(key_ciphertext),
           key_iv = VALUES(key_iv),
           key_tag = VALUES(key_tag),
           enabled = 1,
           health_status = NULL'
    )->execute([
        $userId,
        $providerId,
        $label === '' ? null : mb_substr($label, 0, 100),
        base64_encode($ciphertext),
        base64_encode($iv),
        base64_encode($tag),
    ]);
    $row = db()->prepare('SELECT id FROM user_provider_keys WHERE user_id = ? AND provider_id = ? LIMIT 1')
        ->execute([$userId, $providerId])
        ->fetch();
    return (int)($row['id'] ?? 0);
}

function vault_delete_key(int $userId, int $providerId): void
{
    db()->prepare('DELETE FROM user_provider_keys WHERE user_id = ? AND provider_id = ?')
        ->execute([$userId, $providerId]);
}

function vault_decrypt(array $keyRow): string
{
    $ciphertext = base64_decode((string)($keyRow['key_ciphertext'] ?? ''), true);
    $iv = base64_decode((string)($keyRow['key_iv'] ?? ''), true);
    $tag = base64_decode((string)($keyRow['key_tag'] ?? ''), true);
    if ($ciphertext === false || $iv === false || $tag === false || strlen($iv) !== 12 || strlen($tag) !== 16) {
        throw new RuntimeException('Şifreli anahtar bozuk.');
    }
    $plain = openssl_decrypt($ciphertext, 'aes-256-gcm', vault_key(), OPENSSL_RAW_DATA, $iv, $tag);
    if ($plain === false) {
        throw new RuntimeException('Anahtar çözülemedi.');
    }
    return $plain;
}

function vault_user_keys(int $userId): array
{
    return db()->prepare(
        'SELECT k.id, k.provider_id, k.label, k.enabled, k.health_status, k.last_used_at, k.created_at,
                p.owner_user_id, p.slug, p.name, p.base_url, p.auth_header, p.auth_prefix, p.extra_headers, p.priority
         FROM user_provider_keys k
         INNER JOIN providers p ON p.id = k.provider_id
         WHERE k.user_id = ?
         ORDER BY p.priority ASC, p.name ASC'
    )->execute([$userId])->fetchAll();
}

function vault_test_key(array $provider, string $plaintext): array
{
    $url = rtrim((string)($provider['base_url'] ?? ''), '/') . '/models';
    $headers = ['Accept: application/json'];
    $authHeader = trim((string)($provider['auth_header'] ?? 'Authorization'));
    $authPrefix = trim((string)($provider['auth_prefix'] ?? 'Bearer'));
    $keyless = $authHeader === '' || $authPrefix === ''
        || in_array(strtolower($plaintext), ['free', 'none', 'anonymous', 'dummy', 'no-key'], true);
    if (!$keyless) {
        $headers[] = ($authHeader ?: 'Authorization') . ': ' . ($authPrefix ?: 'Bearer') . ' ' . $plaintext;
    }
    $extra = json_decode((string)($provider['extra_headers'] ?? '{}'), true);
    if (is_array($extra)) {
        foreach ($extra as $name => $value) {
            if (is_string($name) && is_scalar($value)) {
                $headers[] = $name . ': ' . (string)$value;
            }
        }
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_CONNECTTIMEOUT => 8,
    ]);
    $body = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    if ($body === false) {
        return ['ok' => false, 'status' => 0, 'message' => $error !== '' ? $error : 'Bağlantı kurulamadı.'];
    }
    $decoded = json_decode((string)$body, true);
    $message = is_array($decoded) && isset($decoded['error']['message'])
        ? (string)$decoded['error']['message']
        : mb_substr((string)$body, 0, 180);
    return ['ok' => $status >= 200 && $status < 300, 'status' => $status, 'message' => $message];
}
