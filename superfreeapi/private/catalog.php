<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/vault.php';

function catalog_providers(bool $onlyEnabled = false, ?int $ownerUserId = null): array
{
    $where = $ownerUserId === null ? ['owner_user_id IS NULL'] : ['(owner_user_id IS NULL OR owner_user_id = ?)'];
    $params = $ownerUserId === null ? [] : [$ownerUserId];
    if ($onlyEnabled) {
        $where[] = 'enabled = 1';
    }
    $sql = 'SELECT id, owner_user_id, slug, name, base_url, auth_header, auth_prefix, extra_headers, priority, enabled, avg_latency_ms, created_at FROM providers'
        . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY priority ASC, id ASC';
    return db()->prepare($sql)->execute($params)->fetchAll();
}

function catalog_provider(int|string $idOrSlug, ?int $ownerUserId = null): ?array
{
    $ownerSql = $ownerUserId === null ? 'owner_user_id IS NULL' : '(owner_user_id IS NULL OR owner_user_id = ?)';
    $params = $ownerUserId === null ? [$idOrSlug] : [$idOrSlug, $ownerUserId];
    if (is_int($idOrSlug)) {
        $row = db()->prepare('SELECT id, owner_user_id, slug, name, base_url, auth_header, auth_prefix, extra_headers, priority, enabled, created_at FROM providers WHERE id = ? AND ' . $ownerSql . ' LIMIT 1')
            ->execute($params)
            ->fetch();
        return $row ?: null;
    }
    $row = db()->prepare('SELECT id, owner_user_id, slug, name, base_url, auth_header, auth_prefix, extra_headers, priority, enabled, created_at FROM providers WHERE slug = ? AND ' . $ownerSql . ' LIMIT 1')
        ->execute($params)
        ->fetch();
    return $row ?: null;
}

function catalog_models(int $providerId, bool $onlyEnabled = false): array
{
    $sql = 'SELECT id, provider_id, model_id, display_name, context_window, supports_stream, supports_tools, supports_vision, quota_hint, enabled FROM models WHERE provider_id = ?';
    $params = [$providerId];
    if ($onlyEnabled) {
        $sql .= ' AND enabled = 1';
    }
    $sql .= ' ORDER BY model_id ASC, id ASC';
    return db()->prepare($sql)->execute($params)->fetchAll();
}

function catalog_save_provider(array $d, ?int $id = null): int
{
    $slug = strtolower(trim((string)($d['slug'] ?? '')));
    $name = trim((string)($d['name'] ?? ''));
    $baseUrl = rtrim(trim((string)($d['base_url'] ?? '')), '/');
    $authHeader = trim((string)($d['auth_header'] ?? 'Authorization'));
    $authPrefix = (string)($d['auth_prefix'] ?? 'Bearer');
    $priority = (int)($d['priority'] ?? 100);
    $enabled = (int)($d['enabled'] ?? 1) ? 1 : 0;

    if ($slug === '' || !preg_match('/^[a-z0-9-]+$/', $slug)) {
        throw new RuntimeException('Sağlayıcı slug değeri geçersiz (yalnızca küçük harf, rakam ve tire).');
    }
    if ($name === '') {
        throw new RuntimeException('Sağlayıcı adı zorunludur.');
    }
    if (!preg_match('#^https?://#i', $baseUrl)) {
        throw new RuntimeException('Base URL http:// veya https:// ile başlamalıdır.');
    }
    if ($authHeader === '') {
        $authHeader = 'Authorization';
    }
    if ($authPrefix === '') {
        $authPrefix = 'Bearer';
    }

    $extraHeadersRaw = $d['extra_headers'] ?? '{}';
    if (is_array($extraHeadersRaw)) {
        $encoded = json_encode($extraHeadersRaw, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($encoded === false) {
            throw new RuntimeException('extra_headers JSON olarak kodlanamadı.');
        }
        $extraHeaders = $encoded;
    } else {
        $extraHeaders = trim((string)$extraHeadersRaw);
        if ($extraHeaders === '') {
            $extraHeaders = '{}';
        }
        $decoded = json_decode($extraHeaders, true);
        if (!is_array($decoded) || json_last_error() !== JSON_ERROR_NONE) {
            throw new RuntimeException('extra_headers geçerli bir JSON nesnesi olmalıdır.');
        }
        $extraHeaders = $decoded === [] ? '{}' : json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($extraHeaders === false) {
            throw new RuntimeException('extra_headers JSON olarak kodlanamadı.');
        }
    }

    $ownerId = isset($d['owner_user_id']) && (int)$d['owner_user_id'] > 0 ? (int)$d['owner_user_id'] : null;

    if ($id === null) {
        db()->prepare('INSERT INTO providers (owner_user_id, slug, name, base_url, auth_header, auth_prefix, extra_headers, priority, enabled, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())')
            ->execute([$ownerId, $slug, $name, $baseUrl, $authHeader, $authPrefix, $extraHeaders, $priority, $enabled]);
        return db()->lastInsertId();
    }

    db()->prepare('UPDATE providers SET owner_user_id = ?, slug = ?, name = ?, base_url = ?, auth_header = ?, auth_prefix = ?, extra_headers = ?, priority = ?, enabled = ? WHERE id = ?')
        ->execute([$ownerId, $slug, $name, $baseUrl, $authHeader, $authPrefix, $extraHeaders, $priority, $enabled, $id]);
    return $id;
}

function catalog_custom_model_ids(array $d): array
{
    $ids = [];
    if (isset($d['model_ids']) && is_array($d['model_ids'])) {
        $ids = $d['model_ids'];
    } elseif (isset($d['model_ids']) && is_string($d['model_ids']) && $d['model_ids'] !== '') {
        $ids = explode(',', $d['model_ids']);
    }
    if ($ids === [] && !empty($d['model_id'])) {
        $ids = [$d['model_id']];
    }
    $clean = [];
    foreach ($ids as $id) {
        $id = trim((string)$id);
        if ($id === '' || !preg_match('/^[A-Za-z0-9_.:@ \/-]{1,160}$/', $id)) continue;
        $clean[$id] = true;
    }
    return array_keys($clean);
}

function catalog_sync_custom_models(int $userId, int $providerId, array $modelIds, string $displayName): void
{
    if ($modelIds === []) {
        throw new RuntimeException('En az bir model seçilmelidir.');
    }
    $existing = [];
    foreach (catalog_models($providerId) as $m) {
        $existing[(string)$m['model_id']] = (int)$m['id'];
    }
    foreach ($modelIds as $modelId) {
        if (isset($existing[$modelId])) {
            db()->prepare('UPDATE models SET enabled = 1, display_name = ? WHERE id = ?')
                ->execute([mb_substr($displayName, 0, 160), $existing[$modelId]]);
            unset($existing[$modelId]);
        } else {
            catalog_save_model([
                'provider_id' => $providerId,
                'model_id' => $modelId,
                'display_name' => mb_substr($displayName, 0, 160),
                'enabled' => 1,
            ]);
        }
    }
    // Seçimden çıkarılan modelleri kaldır (kullanım kaydı varsa devre dışı bırak).
    foreach ($existing as $modelId => $id) {
        $used = (int) db()->prepare('SELECT COUNT(*) FROM usage_stats WHERE model_id = ?')->execute([$modelId])->fetchColumn();
        if ($used === 0) {
            catalog_delete_model($id);
        } else {
            db()->prepare('UPDATE models SET enabled = 0 WHERE id = ?')->execute([$id]);
        }
    }
}

function catalog_enable_models(int $providerId, array $modelIds, string $displayName = '', string $hint = ''): int
{
    $added = 0;
    foreach ($modelIds as $modelId) {
        $modelId = trim((string)$modelId);
        if ($modelId === '' || !preg_match('/^[A-Za-z0-9_.: \/-]{1,160}$/', $modelId)) continue;
        $found = db()->prepare('SELECT id FROM models WHERE provider_id = ? AND model_id = ? LIMIT 1')
            ->execute([$providerId, $modelId])->fetch();
        if ($found) {
            db()->prepare('UPDATE models SET enabled = 1 WHERE id = ?')->execute([(int)$found['id']]);
            continue;
        }
        catalog_save_model([
            'provider_id' => $providerId,
            'model_id' => $modelId,
            'display_name' => $displayName !== '' ? mb_substr($displayName, 0, 160) : $modelId,
            'quota_hint' => $hint !== '' ? mb_substr($hint, 0, 80) : null,
            'enabled' => 1,
        ]);
        $added++;
    }
    return $added;
}

function catalog_save_custom_provider(int $userId, array $d): int
{
    $name = trim((string)($d['name'] ?? ''));
    $baseUrl = rtrim(trim((string)($d['base_url'] ?? '')), '/');
    $modelIds = catalog_custom_model_ids($d);
    $apiKey = trim((string)($d['api_key'] ?? ''));

    if ($name === '' || $baseUrl === '' || $modelIds === [] || $apiKey === '') {
        throw new RuntimeException('Ad, Base URL, en az bir model ve API anahtarı zorunludur.');
    }
    if (!preg_match('#^https?://#i', $baseUrl)) {
        throw new RuntimeException('Base URL http:// veya https:// ile başlamalıdır.');
    }

    $slug = 'custom-' . $userId . '-' . substr(hash('sha256', $baseUrl . '|' . $modelIds[0]), 0, 12);
    $existing = db()->prepare('SELECT id FROM providers WHERE owner_user_id = ? AND slug = ? LIMIT 1')
        ->execute([$userId, $slug])->fetch();
    $providerId = $existing ? (int)$existing['id'] : catalog_save_provider([
        'owner_user_id' => $userId,
        'slug' => $slug,
        'name' => mb_substr($name, 0, 120),
        'base_url' => mb_substr($baseUrl, 0, 255),
        'auth_header' => 'Authorization',
        'auth_prefix' => 'Bearer',
        'priority' => 50,
        'enabled' => 1,
    ]);

    catalog_sync_custom_models($userId, $providerId, $modelIds, $name);
    vault_save_key($userId, $providerId, $apiKey, 'Custom');
    return $providerId;
}

function catalog_update_custom_provider(int $userId, int $providerId, array $d): void
{
    $name = trim((string)($d['name'] ?? ''));
    $baseUrl = rtrim(trim((string)($d['base_url'] ?? '')), '/');
    $modelIds = catalog_custom_model_ids($d);
    if ($name === '' || $baseUrl === '' || $modelIds === []) {
        throw new RuntimeException('Ad, Base URL ve en az bir model zorunludur.');
    }
    if (!preg_match('#^https?://#i', $baseUrl)) {
        throw new RuntimeException('Base URL http:// veya https:// ile başlamalıdır.');
    }
    db()->prepare('UPDATE providers SET name = ?, base_url = ? WHERE id = ? AND owner_user_id = ?')
        ->execute([mb_substr($name, 0, 120), mb_substr($baseUrl, 0, 255), $providerId, $userId]);
    catalog_sync_custom_models($userId, $providerId, $modelIds, $name);
}

function catalog_delete_custom_provider(int $userId, int $providerId): void
{
    db()->prepare('DELETE FROM cooldowns WHERE user_id = ? AND provider_id = ?')->execute([$userId, $providerId]);
    db()->prepare('DELETE FROM providers WHERE id = ? AND owner_user_id = ?')->execute([$providerId, $userId]);
}

function catalog_save_model(array $d, ?int $id = null): int
{
    $providerId = (int)($d['provider_id'] ?? 0);
    $modelId = trim((string)($d['model_id'] ?? ''));
    $displayName = trim((string)($d['display_name'] ?? ''));
    $contextWindow = $d['context_window'] ?? null;
    $contextWindow = ($contextWindow === '' || $contextWindow === null) ? null : (int)$contextWindow;
    $supportsStream = (int)($d['supports_stream'] ?? 1) ? 1 : 0;
    $supportsTools = (int)($d['supports_tools'] ?? 0) ? 1 : 0;
    $supportsVision = (int)($d['supports_vision'] ?? 0) ? 1 : 0;
    $quotaHint = $d['quota_hint'] ?? null;
    $quotaHint = ($quotaHint === '' || $quotaHint === null) ? null : (string)$quotaHint;
    $enabled = (int)($d['enabled'] ?? 1) ? 1 : 0;

    if ($providerId <= 0) {
        throw new RuntimeException('Geçerli bir sağlayıcı seçilmelidir.');
    }
    if ($modelId === '') {
        throw new RuntimeException('Model ID zorunludur.');
    }
    if ($displayName === '') {
        $displayName = $modelId;
    }

    if ($id === null) {
        db()->prepare('INSERT INTO models (provider_id, model_id, display_name, context_window, supports_stream, supports_tools, supports_vision, quota_hint, enabled) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$providerId, $modelId, $displayName, $contextWindow, $supportsStream, $supportsTools, $supportsVision, $quotaHint, $enabled]);
        return db()->lastInsertId();
    }

    db()->prepare('UPDATE models SET provider_id = ?, model_id = ?, display_name = ?, context_window = ?, supports_stream = ?, supports_tools = ?, supports_vision = ?, quota_hint = ?, enabled = ? WHERE id = ?')
        ->execute([$providerId, $modelId, $displayName, $contextWindow, $supportsStream, $supportsTools, $supportsVision, $quotaHint, $enabled, $id]);
    return $id;
}

function catalog_delete_provider(int $id): void
{
    db()->prepare('DELETE FROM providers WHERE id = ?')->execute([$id]);
}

function catalog_delete_model(int $id): void
{
    db()->prepare('DELETE FROM models WHERE id = ?')->execute([$id]);
}

/**
 * @return array<int,array{provider:array,model:array,key_id:int,key_plain:string}>
 */
function catalog_routes_for_user(int $userId, string $model): array
{
    $params = [$userId];
    $where = [
        'k.user_id = ?',
        'p.enabled = 1',
        'm.enabled = 1',
        'k.enabled = 1',
        '(c.until IS NULL OR c.until <= NOW())',
        '(p.owner_user_id IS NULL OR p.owner_user_id = ?)',
    ];
    $params[] = $userId;

    if ($model !== 'auto') {
        if (strpos($model, '/') !== false) {
            // Model ID'leri de '/' içerebilir (ör. "openrouter/free", "deepseek/deepseek-r1:free").
            // Hem tam model ID hem "provider_slug/model_id" nitelemesi desteklenir.
            [$providerSlug, $modelId] = explode('/', $model, 2);
            $where[] = '(m.model_id = ? OR (p.slug = ? AND m.model_id = ?))';
            $params[] = $model;
            $params[] = $providerSlug;
            $params[] = $modelId;
        } else {
            $where[] = 'm.model_id = ?';
            $params[] = $model;
        }
    }

    $sql = 'SELECT
            p.id AS p_id, p.owner_user_id AS p_owner_user_id, p.slug AS p_slug, p.name AS p_name, p.base_url AS p_base_url,
            p.auth_header AS p_auth_header, p.auth_prefix AS p_auth_prefix, p.extra_headers AS p_extra_headers,
            p.priority AS p_priority, p.enabled AS p_enabled, p.created_at AS p_created_at,
            p.avg_latency_ms AS p_avg_latency_ms,
            m.id AS m_id, m.provider_id AS m_provider_id, m.model_id AS m_model_id, m.display_name AS m_display_name,
            m.context_window AS m_context_window, m.supports_stream AS m_supports_stream, m.supports_tools AS m_supports_tools,
            m.supports_vision AS m_supports_vision, m.quota_hint AS m_quota_hint, m.enabled AS m_enabled,
            k.id AS k_id, k.key_ciphertext, k.key_iv, k.key_tag
        FROM user_provider_keys k
        INNER JOIN providers p ON p.id = k.provider_id
        INNER JOIN models m ON m.provider_id = p.id
        LEFT JOIN cooldowns c ON c.user_id = k.user_id AND c.provider_id = p.id
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY p.priority ASC, m.model_id ASC, k.id ASC';

    $rows = db()->prepare($sql)->execute($params)->fetchAll();
    $routes = [];
    foreach ($rows as $r) {
        $provider = [
            'id' => (int)$r['p_id'],
            'owner_user_id' => $r['p_owner_user_id'] !== null ? (int)$r['p_owner_user_id'] : null,
            'slug' => (string)$r['p_slug'],
            'name' => (string)$r['p_name'],
            'base_url' => (string)$r['p_base_url'],
            'auth_header' => (string)$r['p_auth_header'],
            'auth_prefix' => (string)$r['p_auth_prefix'],
            'extra_headers' => (string)$r['p_extra_headers'],
            'priority' => (int)$r['p_priority'],
            'enabled' => (int)$r['p_enabled'],
            'avg_latency_ms' => $r['p_avg_latency_ms'] !== null ? (int)$r['p_avg_latency_ms'] : null,
            'created_at' => $r['p_created_at'],
        ];
        $modelRow = [
            'id' => (int)$r['m_id'],
            'provider_id' => (int)$r['m_provider_id'],
            'model_id' => (string)$r['m_model_id'],
            'display_name' => (string)$r['m_display_name'],
            'context_window' => $r['m_context_window'] !== null ? (int)$r['m_context_window'] : null,
            'supports_stream' => (int)$r['m_supports_stream'],
            'supports_tools' => (int)$r['m_supports_tools'],
            'supports_vision' => (int)$r['m_supports_vision'],
            'quota_hint' => $r['m_quota_hint'] !== null ? (string)$r['m_quota_hint'] : null,
            'enabled' => (int)$r['m_enabled'],
        ];
        $routes[] = [
            'provider' => $provider,
            'model' => $modelRow,
            'key_id' => (int)$r['k_id'],
            'key_plain' => vault_decrypt([
                'key_ciphertext' => $r['key_ciphertext'],
                'key_iv' => $r['key_iv'],
                'key_tag' => $r['key_tag'],
            ]),
        ];
    }
    return $routes;
}

function catalog_user_models(int $userId): array
{
    $sql = 'SELECT DISTINCT
            m.model_id,
            m.display_name,
            p.slug AS provider_slug,
            p.name AS provider_name,
            m.context_window,
            m.supports_stream,
            m.supports_tools,
            m.supports_vision,
            m.quota_hint
        FROM user_provider_keys k
        INNER JOIN providers p ON p.id = k.provider_id
        INNER JOIN models m ON m.provider_id = p.id
        LEFT JOIN cooldowns c ON c.user_id = k.user_id AND c.provider_id = p.id
        WHERE k.user_id = ?
          AND p.enabled = 1
          AND m.enabled = 1
          AND k.enabled = 1
          AND (c.until IS NULL OR c.until <= NOW())
        ORDER BY p.priority ASC, m.model_id ASC';
    $rows = db()->prepare($sql)->execute([$userId])->fetchAll();
    $out = [];
    foreach ($rows as $r) {
        $out[] = [
            'id' => (string)$r['model_id'],
            'object' => 'model',
            'owned_by' => (string)$r['provider_slug'],
            'display_name' => (string)$r['display_name'],
            'provider_slug' => (string)$r['provider_slug'],
            'provider_name' => (string)$r['provider_name'],
            'context_window' => $r['context_window'] !== null ? (int)$r['context_window'] : null,
            'supports_stream' => (bool)((int)$r['supports_stream']),
            'supports_tools' => (bool)((int)$r['supports_tools']),
            'supports_vision' => (bool)((int)$r['supports_vision']),
            'quota_hint' => $r['quota_hint'] !== null ? (string)$r['quota_hint'] : null,
        ];
    }
    return $out;
}
