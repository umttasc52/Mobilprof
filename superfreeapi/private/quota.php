<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

function sfapi_quota_daily_limit(string $hint): ?int
{
    if (preg_match('/([\d.]+)\s*RPD/u', $hint, $m)) {
        return (int)str_replace('.', '', $m[1]);
    }
    if (preg_match('/([\d.]+)\s*istek\/saat/u', $hint, $m)) {
        return (int)str_replace('.', '', $m[1]) * 24;
    }
    if (preg_match('/([\d.]+)\s*istek\/gün/u', $hint, $m)) {
        return (int)str_replace('.', '', $m[1]);
    }
    return null;
}

function sfapi_quota_save_headers(int $providerId, array $headers): void
{
    $remainingReq = null;
    $remainingTok = null;
    $resetsAt = null;
    foreach ($headers as $name => $value) {
        $v = trim((string)$value);
        if ($name === 'x-ratelimit-remaining-requests' || $name === 'x-ratelimit-remaining' || $name === 'ratelimit-remaining') {
            if (is_numeric($v)) $remainingReq = (int)$v;
        } elseif ($name === 'x-ratelimit-remaining-tokens') {
            if (is_numeric($v)) $remainingTok = (int)$v;
        } elseif ($name === 'x-ratelimit-reset' || $name === 'x-ratelimit-reset-requests') {
            if (is_numeric($v)) {
                $ts = (int)$v;
                $resetsAt = gmdate('Y-m-d H:i:s', $ts > time() + 86400 ? time() + $ts : $ts);
            }
        }
    }
    if ($remainingReq === null && $remainingTok === null) return;
    db()->prepare(
        'INSERT INTO provider_quota (provider_id, remaining_requests, remaining_tokens, resets_at, observed_at)
         VALUES (?, ?, ?, ?, NOW())
         ON DUPLICATE KEY UPDATE remaining_requests = VALUES(remaining_requests),
           remaining_tokens = VALUES(remaining_tokens), resets_at = VALUES(resets_at), observed_at = NOW()'
    )->execute([$providerId, $remainingReq, $remainingTok, $resetsAt]);
}

/**
 * @return array<int,array<string,mixed>>
 */
function sfapi_quota_overview(int $userId, bool $allUsers = false, bool $onlyConnected = false): array
{
    $providers = catalog_providers(false, $userId > 0 ? $userId : null);
    $connected = [];
    if ($userId > 0) {
        foreach (db()->prepare('SELECT provider_id FROM user_provider_keys WHERE user_id = ? AND enabled = 1')
            ->execute([$userId])->fetchAll() as $row) {
            $connected[(int)$row['provider_id']] = true;
        }
    }
    $observed = [];
    foreach (db()->query('SELECT * FROM provider_quota')->fetchAll() as $row) {
        $observed[(int)$row['provider_id']] = $row;
    }
    $usedToday = [];
    $sql = 'SELECT provider_id, COUNT(*) AS cnt FROM usage_stats WHERE created_at >= UTC_DATE()'
        . ($allUsers ? '' : ' AND user_id = ?') . ' GROUP BY provider_id';
    $rows = $allUsers ? db()->query($sql)->fetchAll() : db()->prepare($sql)->execute([$userId])->fetchAll();
    foreach ($rows as $row) $usedToday[(int)$row['provider_id']] = (int)$row['cnt'];

    $cooldowns = [];
    $coolSql = 'SELECT provider_id, `until`, reason FROM cooldowns' . ($allUsers ? '' : ' WHERE user_id = ?');
    $coolRows = $allUsers ? db()->query($coolSql)->fetchAll() : db()->prepare($coolSql)->execute([$userId])->fetchAll();
    foreach ($coolRows as $row) {
        $cooldowns[(int)$row['provider_id']] = [
            'until' => (string)$row['until'],
            'reason' => (string)$row['reason'],
            'active' => strtotime((string)$row['until']) > time(),
        ];
    }

    $out = [];
    foreach ($providers as $p) {
        $pid = (int)$p['id'];
        $hasKey = isset($connected[$pid]);
        if ($onlyConnected && !$hasKey) continue;
        $hint = '';
        $limit = null;
        foreach (catalog_models($pid) as $m) {
            $h = (string)($m['quota_hint'] ?? '');
            if ($h === '') continue;
            $parsed = sfapi_quota_daily_limit($h);
            if ($parsed !== null) { $hint = $h; $limit = $parsed; break; }
            if ($hint === '') $hint = $h;
        }
        $today = $usedToday[$pid] ?? 0;
        $obs = $observed[$pid] ?? null;
        $fresh = $obs !== null && strtotime((string)$obs['observed_at']) > time() - 6 * 3600;
        $out[] = [
            'id' => $pid,
            'slug' => (string)$p['slug'],
            'name' => (string)$p['name'],
            'enabled' => (int)$p['enabled'],
            'has_key' => $hasKey,
            'today_requests' => $today,
            'daily_limit' => $limit,
            'remaining_est' => $limit !== null ? max(0, $limit - $today) : null,
            'upstream_remaining_requests' => ($fresh && $obs['remaining_requests'] !== null) ? (int)$obs['remaining_requests'] : null,
            'upstream_remaining_tokens' => ($fresh && $obs['remaining_tokens'] !== null) ? (int)$obs['remaining_tokens'] : null,
            'quota_hint' => $hint,
            'avg_latency_ms' => isset($p['avg_latency_ms']) && $p['avg_latency_ms'] !== null ? (int)$p['avg_latency_ms'] : null,
            'cooldown_until' => $cooldowns[$pid]['until'] ?? null,
            'cooldown_reason' => $cooldowns[$pid]['reason'] ?? null,
            'cooldown_active' => $cooldowns[$pid]['active'] ?? false,
        ];
    }
    return $out;
}

/**
 * Kullanıcının bağlı sağlayıcıları için tahmini kalan istek sayısı (rota sıralamasında kullanılır).
 * @return array<int,?int> provider_id => remaining|null
 */
function sfapi_quota_remaining_map(int $userId): array
{
    $map = [];
    foreach (sfapi_quota_overview($userId, false, true) as $row) {
        $remaining = $row['upstream_remaining_requests'];
        if ($remaining === null) $remaining = $row['remaining_est'];
        $map[(int)$row['id']] = $remaining !== null ? (int)$remaining : null;
    }
    return $map;
}
