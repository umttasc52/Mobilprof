<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/http.php';
require_once __DIR__ . '/vault.php';
require_once __DIR__ . '/catalog.php';
require_once __DIR__ . '/quota.php';

function gateway_config(): array
{
    static $cfg = null;
    if (is_array($cfg)) {
        return $cfg;
    }
    $path = __DIR__ . '/../config.php';
    if (is_file($path)) {
        $loaded = require $path;
        $cfg = is_array($loaded) ? $loaded : [];
    } else {
        $cfg = [];
    }
    return $cfg;
}

function gateway_cooldown_seconds(): int
{
    $cfg = gateway_config();
    $v = (int)($cfg['cooldown_seconds'] ?? 60);
    return $v > 0 ? $v : 60;
}

function gateway_quota_cooldown_seconds(): int
{
    // Ücretsiz günlük kota genelde UTC 00:00'da sıfırlanır; o ana kadar bekle.
    $midnight = strtotime('tomorrow 00:00 UTC');
    $secs = $midnight !== false ? $midnight - time() : 12 * 3600;
    return max(3600, min(24 * 3600, $secs));
}

function gateway_is_quota_error(int $status, string $detail): bool
{
    if ($status === 429) return true;
    $hay = strtolower($detail);
    foreach ([
        'quota', 'rate limit', 'ratelimit', 'resource_exhausted', 'daily limit',
        'limit exceeded', 'insufficient', 'credit', 'too many requests',
        'free tier', 'billing', 'hard limit', 'tokens per day', 'requests per day',
        'exhausted', 'kota', 'limit dol',
    ] as $needle) {
        if (str_contains($hay, $needle)) return true;
    }
    return false;
}

function gateway_cooldown_active(int $userId, int $providerId): bool
{
    $row = db()->prepare('SELECT `until` FROM cooldowns WHERE user_id = ? AND provider_id = ? LIMIT 1')
        ->execute([$userId, $providerId])
        ->fetch();
    if (!$row) {
        return false;
    }
    $until = strtotime((string)$row['until']);
    return $until !== false && $until > time();
}

function gateway_set_cooldown(int $userId, int $providerId, int $keyId, int $seconds, string $reason): void
{
    $seconds = max(1, $seconds);
    $until = gmdate('Y-m-d H:i:s', time() + $seconds);
    // MySQL/MariaDB UPSERT; assumes unique key on (user_id, provider_id)
    db()->prepare(
        'INSERT INTO cooldowns (user_id, provider_id, user_provider_key_id, `until`, reason)
         VALUES (?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE user_provider_key_id = VALUES(user_provider_key_id), `until` = VALUES(`until`), reason = VALUES(reason)'
    )->execute([$userId, $providerId, $keyId, $until, $reason]);
}

function gateway_clear_cooldown(int $userId, int $providerId): void
{
    db()->prepare('DELETE FROM cooldowns WHERE user_id = ? AND provider_id = ?')
        ->execute([$userId, $providerId]);
}

function gateway_log(int $userId, int $providerId, string $modelId, int $status, bool $isStream, ?int $promptTokens, ?int $completionTokens, int $latencyMs, ?string $error): void
{
    $isFailure = ($status >= 400 || $status === 0 || ($error !== null && trim($error) !== '')) ? 1 : 0;
    $promptTokens = $promptTokens ?? 0;
    $completionTokens = $completionTokens ?? 0;

    db()->prepare(
        'INSERT INTO usage_stats (user_id, provider_id, model_id, status, is_stream, prompt_tokens, completion_tokens, latency_ms, error, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())'
    )->execute([
        $userId,
        $providerId,
        $modelId,
        $status,
        $isStream ? 1 : 0,
        $promptTokens,
        $completionTokens,
        $latencyMs,
        $error,
    ]);

    // UPSERT usage_totals; assumes unique key on (user_id, provider_id, model_id)
    db()->prepare(
        'INSERT INTO usage_totals (user_id, provider_id, model_id, requests, failures, prompt_tokens, completion_tokens, last_status, last_used_at)
         VALUES (?, ?, ?, 1, ?, ?, ?, ?, NOW())
         ON DUPLICATE KEY UPDATE
            requests = requests + 1,
            failures = failures + VALUES(failures),
            prompt_tokens = prompt_tokens + VALUES(prompt_tokens),
            completion_tokens = completion_tokens + VALUES(completion_tokens),
            last_status = VALUES(last_status),
            last_used_at = NOW()'
    )->execute([
        $userId,
        $providerId,
        $modelId,
        $isFailure,
        $promptTokens,
        $completionTokens,
        $status,
    ]);
}

function gateway_parse_retry_after(string $value): ?int
{
    $value = trim($value);
    if ($value === '') {
        return null;
    }
    if (ctype_digit($value)) {
        return max(1, (int)$value);
    }
    $ts = strtotime($value);
    if ($ts === false) {
        return null;
    }
    $delta = $ts - time();
    return $delta > 0 ? $delta : 1;
}

function gateway_record_latency(int $providerId, int $metricMs): void
{
    $metricMs = max(1, min(600000, $metricMs));
    db()->prepare('UPDATE providers SET avg_latency_ms = IF(avg_latency_ms IS NULL, ?, ROUND(avg_latency_ms * 0.7 + ? * 0.3)), latency_at = NOW() WHERE id = ?')
        ->execute([$metricMs, $metricMs, $providerId]);
}

function gateway_cache_ttl(): int
{
    $cfg = gateway_config();
    $v = isset($cfg['cache_ttl_seconds']) ? (int)$cfg['cache_ttl_seconds'] : 300;
    return max(0, min(3600, $v));
}

function gateway_cache_key(int $userId, array $body, bool $isStream): string
{
    $norm = $body;
    $norm['model'] = 'superfreeapi';
    unset($norm['stream'], $norm['stream_options']);
    $normalize = static function ($value) use (&$normalize) {
        if (!is_array($value)) return $value;
        if ($value !== [] && !array_is_list($value)) ksort($value);
        foreach ($value as $k => $v) $value[$k] = $normalize($v);
        return $value;
    };
    $norm = $normalize($norm);
    $json = json_encode($norm, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    return hash('sha256', $userId . '|' . ($isStream ? 's' : 'j') . '|' . ($json === false ? serialize($norm) : $json));
}

function gateway_cache_get(string $key): ?string
{
    $row = db()->prepare('SELECT response_body, expires_at FROM response_cache WHERE cache_key = ? LIMIT 1')
        ->execute([$key])->fetch();
    if (!$row) return null;
    if (strtotime((string)$row['expires_at']) <= time()) return null;
    return (string)$row['response_body'];
}

function gateway_cache_put(string $key, bool $isStream, string $body, int $ttl): void
{
    if ($key === '' || $ttl <= 0 || $body === '') return;
    $expires = gmdate('Y-m-d H:i:s', time() + $ttl);
    db()->prepare(
        'INSERT INTO response_cache (cache_key, is_stream, response_body, created_at, expires_at)
         VALUES (?, ?, ?, NOW(), ?)
         ON DUPLICATE KEY UPDATE response_body = VALUES(response_body), is_stream = VALUES(is_stream), created_at = NOW(), expires_at = VALUES(expires_at)'
    )->execute([$key, $isStream ? 1 : 0, $body, $expires]);
    if (random_int(1, 20) === 1) {
        db()->prepare('DELETE FROM response_cache WHERE expires_at < NOW()')->execute();
    }
}

function gateway_error_payload(string $code, string $message, array $extra = []): array
{
    return array_merge(['error' => ['code' => $code, 'message' => $message]], $extra);
}

function gateway_handle(array $user, string $path, string $method): never
{
    $userId = (int)($user['id'] ?? 0);
    $method = strtoupper($method);
    $path = '/' . ltrim($path, '/');

    if ($method === 'GET' && $path === '/v1/models') {
        // Dışarıya yalnızca tek sanal model gösterilir; alt sağlayıcı/modeller gizlidir.
        json_out([
            'object' => 'list',
            'data' => [[
                'id' => 'superfreeapi',
                'object' => 'model',
                'owned_by' => 'superfreeapi',
                'display_name' => 'SuperFreeAPI',
                'description' => 'Tüm ücretsiz rotalar arasında otomatik geçiş',
            ]],
        ]);
    }

    if ($method === 'GET' && $path === '/v1/providers/status') {
        $active = 0;
        foreach (vault_user_keys($userId) as $k) {
            if (!gateway_cooldown_active($userId, (int)($k['provider_id'] ?? 0))) {
                $active++;
            }
        }
        json_out([
            'service' => 'superfreeapi',
            'model' => 'superfreeapi',
            'status' => $active > 0 ? 'ok' : 'unavailable',
            'active_routes' => $active,
        ]);
    }

    if ($method === 'POST' && $path === '/v1/chat/completions') {
        gateway_handle_chat($user);
    }

    json_out(gateway_error_payload('not_found', 'Not found.'), 404);
}

function gateway_error_out(array $payload, int $status, bool $isStream = false): never
{
    if ($isStream) {
        $msg = (string)($payload['error']['message'] ?? 'İstek başarısız.');
        $type = (string)($payload['error']['type'] ?? 'upstream_error');
        $id = 'chatcmpl-sfapi-err-' . bin2hex(random_bytes(5));
        gateway_sse_headers('error');
        echo 'data: ' . json_encode([
            'id' => $id,
            'object' => 'chat.completion.chunk',
            'created' => time(),
            'model' => 'superfreeapi',
            'error' => ['message' => $msg, 'type' => $type],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n\n";
        echo 'data: ' . json_encode([
            'id' => $id,
            'object' => 'chat.completion.chunk',
            'created' => time(),
            'model' => 'superfreeapi',
            'choices' => [['index' => 0, 'delta' => new stdClass(), 'finish_reason' => 'stop']],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n\n";
        echo "data: [DONE]\n\n";
        if (function_exists('flush')) @flush();
        exit;
    }
    json_out($payload, $status);
}

function gateway_sse_headers(string $routeLabel): void
{
    if (headers_sent()) {
        return;
    }
    http_response_code(200);
    header('Content-Type: text/event-stream; charset=utf-8');
    header('Cache-Control: no-cache, no-transform');
    header('Connection: keep-alive');
    header('X-Accel-Buffering: no');
}

function gateway_handle_chat(array $user): never
{
    $userId = (int)($user['id'] ?? 0);
    $raw = file_get_contents('php://input');
    $body = json_decode($raw ?: '{}', true);
    if (!is_array($body)) {
        gateway_error_out(gateway_error_payload('invalid_request_error', 'Request body must be valid JSON.'), 400, false);
    }
    $requestedModel = trim((string)($body['model'] ?? ''));
    $isStream = !empty($body['stream']);
    if ($requestedModel === '') {
        gateway_error_out(gateway_error_payload('invalid_request_error', 'The model field is required.'), 400, $isStream);
    }
    if ($requestedModel !== 'superfreeapi' && $requestedModel !== 'auto') {
        gateway_error_out(gateway_error_payload('model_not_found', 'Kullanılabilir tek model: superfreeapi'), 404, $isStream);
    }
    if (!isset($body['messages']) || !is_array($body['messages']) || $body['messages'] === []) {
        gateway_error_out(gateway_error_payload('invalid_request_error', 'messages alanı zorunludur.'), 400, $isStream);
    }

    // Aynı istek gövdesi için kısa süreli yanıt önbelleği (upstream kotasını harcamamak için).
    $cacheTtl = gateway_cache_ttl();
    $cacheKey = $cacheTtl > 0 ? gateway_cache_key($userId, $body, $isStream) : '';
    if ($cacheKey !== '') {
        $cached = gateway_cache_get($cacheKey);
        if ($cached !== null) {
            if ($isStream) {
                gateway_sse_headers('superfreeapi');
                echo $cached;
            } else {
                if (!headers_sent()) {
                    http_response_code(200);
                    header('Content-Type: application/json; charset=utf-8');
                }
                echo $cached;
            }
            if (function_exists('flush')) @flush();
            exit;
        }
    }

    $routes = catalog_routes_for_user($userId, 'auto');
    if ($routes === []) {
        gateway_error_out(gateway_error_payload(
            'model_not_found',
            'Aktif ücretsiz rota bulunamadı. Panelden en az bir sağlayıcı anahtarı ekleyin.'
        ), 404, $isStream);
    }
    if (count($routes) > 1) {
        // Hızlı ve kotası tükenmemiş sağlayıcıyı önce dene: (1) kotası bitmişler sona, (2) ortalama gecikme (TTFT) artan.
        $remainingMap = sfapi_quota_remaining_map($userId);
        $indexed = [];
        foreach ($routes as $i => $route) {
            $pid = (int)$route['provider']['id'];
            $rem = array_key_exists($pid, $remainingMap) ? $remainingMap[$pid] : null;
            $exhausted = ($rem !== null && $rem <= 0) ? 1 : 0;
            $lat = $route['provider']['avg_latency_ms'] ?? null;
            $latScore = $lat !== null ? (int)$lat : 150; // ölçülmemiş sağlayıcı ilk denemede umut verici sayılır
            $indexed[] = [$route, $exhausted, $latScore, $i];
        }
        usort($indexed, static fn(array $a, array $b): int => ($a[1] <=> $b[1]) ?: ($a[2] <=> $b[2]) ?: ($a[3] <=> $b[3]));
        $routes = array_map(static fn(array $x): array => $x[0], $indexed);
    }

    $errors = [];
    $exhaustedProviders = [];

    foreach ($routes as $route) {
        if (isset($exhaustedProviders[(int)$route['provider']['id']])) continue;
        $provider = $route['provider'];
        $modelRow = $route['model'];
        $keyPlain = (string)$route['key_plain'];
        $routeLabel = $provider['slug'] . '/' . $modelRow['model_id'];
        if ($isStream && (int)$modelRow['supports_stream'] !== 1) {
            $errors[] = $routeLabel . ': streaming desteklenmiyor';
            continue;
        }

        $url = rtrim((string)$provider['base_url'], '/') . '/chat/completions';
        $headers = ['Content-Type: application/json'];
        $authHeader = trim((string)($provider['auth_header'] ?? 'Authorization'));
        $authPrefix = trim((string)($provider['auth_prefix'] ?? 'Bearer'));
        $keyless = $authHeader === '' || $authPrefix === ''
            || in_array(strtolower($keyPlain), ['free', 'none', 'anonymous', 'dummy', 'no-key'], true);
        if (!$keyless) {
            $headers[] = ($authHeader ?: 'Authorization') . ': ' . ($authPrefix ?: 'Bearer') . ' ' . $keyPlain;
        }
        $extra = json_decode((string)($provider['extra_headers'] ?? '{}'), true);
        if (is_array($extra)) {
            foreach ($extra as $name => $value) {
                if (is_string($name) && is_scalar($value)) {
                    $headers[] = $name . ': ' . (string)$value;
                }
            }
        }
        if ($isStream) {
            $headers[] = 'Accept: text/event-stream';
        }
        $payload = $body;
        $payload['model'] = $modelRow['model_id'];
        $payloadJson = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($payloadJson === false) {
            $payloadJson = '{}';
        }

        $retryAfter = null;
        $upstreamStatus = 0;
        $sseSent = false;
        $errorBuffer = '';
        $sseError = '';
        $usage = ['prompt_tokens' => null, 'completion_tokens' => null];
        $sawFinishReason = false;
        $sawContent = false;
        $contentFilter = false;
        $streamHold = true;
        $streamBuffer = '';
        $lineBuffer = '';
        $streamId = '';
        $streamModel = (string)$modelRow['model_id'];
        $pendingDone = false;
        $cacheBody = '';
        $firstContentMs = null;
        $started = microtime(true);

        $quotaHeaders = [];
        $headerCb = static function ($ch, string $line) use (&$retryAfter, &$upstreamStatus, &$quotaHeaders): int {
            if (preg_match('#^HTTP/\S+\s+(\d+)#', $line, $m)) {
                $upstreamStatus = (int)$m[1];
            }
            if (stripos($line, 'Retry-After:') === 0) {
                $retryAfter = gateway_parse_retry_after(substr(trim($line), 12));
            }
            $colon = strpos($line, ':');
            if ($colon !== false) {
                $name = strtolower(trim(substr($line, 0, $colon)));
                if (in_array($name, [
                    'x-ratelimit-remaining-requests', 'x-ratelimit-remaining', 'ratelimit-remaining',
                    'x-ratelimit-remaining-tokens', 'x-ratelimit-reset', 'x-ratelimit-reset-requests',
                ], true)) {
                    $quotaHeaders[$name] = trim(substr($line, $colon + 1));
                }
            }
            return strlen($line);
        };

        $ch = curl_init($url);
        $opts = [
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_POSTFIELDS => $payloadJson,
            CURLOPT_TIMEOUT => 300,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_HEADERFUNCTION => $headerCb,
        ];

        if ($isStream) {
            $opts[CURLOPT_WRITEFUNCTION] = static function ($ch, string $chunk) use (
                &$upstreamStatus, &$sseSent, &$errorBuffer, &$sseError, &$usage,
                &$sawFinishReason, &$sawContent, &$contentFilter, &$streamHold, &$streamBuffer,
                &$lineBuffer, &$streamId, &$streamModel, &$pendingDone, &$cacheBody, &$firstContentMs, $started, $routeLabel
            ): int {
                $consumed = strlen($chunk);
                if ($upstreamStatus >= 400 && !$sseSent) {
                    $errorBuffer .= $chunk;
                    return $consumed;
                }
                // SSE'yi katı OpenAI biçimine normalize et: yalnızca "data: <JSON>\n\n" ve "[DONE]".
                $chunk = str_replace(["\r\n", "\r"], "\n", $chunk);
                $lineBuffer .= $chunk;
                $lines = explode("\n", $lineBuffer);
                $lineBuffer = (string)array_pop($lines);
                $out = '';
                foreach ($lines as $line) {
                    $trimmed = trim($line);
                    if ($trimmed === '' || !str_starts_with($trimmed, 'data:')) {
                        continue; // yorumlar, event:/id:/retry: ve boş satırlar istemciyi bozmasın
                    }
                    $payload = trim(substr($trimmed, 5));
                    if ($payload === '' || $payload === '[DONE]') {
                        if ($payload === '[DONE]') $pendingDone = true;
                        continue;
                    }
                    $eventData = json_decode($payload, true);
                    if (!is_array($eventData)) {
                        continue; // bozuk/JSON olmayan satırı iletme
                    }
                    // Bazı ücretsiz uçlar hata metnini düz string gönderir; OpenCode error.message bekler.
                    if (isset($eventData['error'])) {
                        $err = $eventData['error'];
                        $msg = is_array($err)
                            ? (string)($err['message'] ?? json_encode($err, JSON_UNESCAPED_UNICODE))
                            : (is_scalar($err) ? (string)$err : json_encode($err, JSON_UNESCAPED_UNICODE));
                        $eventData['error'] = ['message' => $msg, 'type' => 'upstream_error'];
                        if ($sseError === '') $sseError = $msg;
                    }
                    // OpenCode reasoning alanının string olmasını bekler.
                    if (isset($eventData['choices']) && is_array($eventData['choices'])) {
                        foreach ($eventData['choices'] as &$c) {
                            if (!is_array($c)) continue;
                            $delta = $c['delta'] ?? null;
                            if (!is_array($delta)) continue;
                            if (isset($delta['reasoning']) && !is_string($delta['reasoning'])) {
                                $delta['reasoning'] = is_scalar($delta['reasoning'])
                                    ? (string)$delta['reasoning']
                                    : json_encode($delta['reasoning'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                            }
                            if (isset($delta['reasoning_content']) && !is_string($delta['reasoning_content'])) {
                                unset($delta['reasoning_content']);
                            }
                            $c['delta'] = $delta;
                        }
                        unset($c);
                    }
                    // Katı OpenAI SSE şeması: ücretsiz uçlara özgü ek alanları ayıkla.
                    $eventData = array_intersect_key($eventData, array_flip(['id', 'object', 'created', 'model', 'choices', 'usage', 'system_fingerprint']));
                    if (isset($eventData['choices']) && is_array($eventData['choices'])) {
                        foreach ($eventData['choices'] as &$c) {
                            if (!is_array($c)) continue;
                            $c = array_intersect_key($c, array_flip(['index', 'delta', 'finish_reason', 'message']));
                            if (isset($c['delta']) && is_array($c['delta'])) {
                                $c['delta'] = array_intersect_key($c['delta'], array_flip(['role', 'content', 'reasoning', 'reasoning_content', 'tool_calls', 'function_call', 'refusal']));
                                if ($c['delta'] === []) $c['delta'] = new stdClass();
                            } elseif (!isset($c['delta']) || !is_object($c['delta'])) {
                                $c['delta'] = new stdClass();
                            }
                            if (!isset($c['finish_reason']) || !is_string($c['finish_reason'])) {
                                $c['finish_reason'] = null;
                            }
                        }
                        unset($c);
                    }
                    $eventData['model'] = 'superfreeapi';
                    $canonical = json_encode($eventData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    if ($canonical === false) continue;
                    $out .= 'data: ' . $canonical . "\n\n";

                    if (isset($eventData['id']) && is_string($eventData['id'])) $streamId = $eventData['id'];
                    if (isset($eventData['usage']) && is_array($eventData['usage'])) {
                        $usage['prompt_tokens'] = isset($eventData['usage']['prompt_tokens']) ? (int)$eventData['usage']['prompt_tokens'] : null;
                        $usage['completion_tokens'] = isset($eventData['usage']['completion_tokens']) ? (int)$eventData['usage']['completion_tokens'] : null;
                    }
                    foreach ((array)($eventData['choices'] ?? []) as $choice) {
                        if (!is_array($choice)) continue;
                        if (!empty($choice['finish_reason'])) {
                            $sawFinishReason = true;
                            if ($choice['finish_reason'] === 'content_filter') $contentFilter = true;
                        }
                        $delta = (array)($choice['delta'] ?? $choice['message'] ?? []);
                        if (
                            (isset($delta['content']) && $delta['content'] !== '')
                            || !empty($delta['tool_calls'])
                            || !empty($delta['function_call'])
                            || (isset($delta['reasoning']) && $delta['reasoning'] !== '')
                            || (isset($delta['reasoning_content']) && $delta['reasoning_content'] !== '')
                            || (isset($choice['text']) && $choice['text'] !== '')
                        ) {
                            $sawContent = true;
                            if ($firstContentMs === null) {
                                $firstContentMs = (int)round((microtime(true) - $started) * 1000);
                            }
                        }
                    }
                }
                if (strlen($lineBuffer) > 65536) {
                    $lineBuffer = '';
                }
                if ($out !== '') $cacheBody .= $out;
                // İçerik gelene kadar akışı geri tut: boş yanıt gelirse diğer rotaya geçebilelim.
                if ($streamHold) {
                    $streamBuffer .= $out;
                    if ($sawContent && $sseError === '') {
                        $streamHold = false;
                        gateway_sse_headers($routeLabel);
                        $sseSent = true;
                        echo $streamBuffer;
                        $streamBuffer = '';
                        if (function_exists('flush')) {
                            @flush();
                        }
                    }
                    return $consumed;
                }
                if ($out !== '') {
                    echo $out;
                    if (function_exists('flush')) {
                        @flush();
                    }
                }
                return $consumed;
            };
        } else {
            $opts[CURLOPT_RETURNTRANSFER] = true;
        }
        curl_setopt_array($ch, $opts);
        $response = curl_exec($ch);
        $curlError = curl_error($ch);
        $latency = (int)round((microtime(true) - $started) * 1000);
        if ($upstreamStatus === 0) {
            $upstreamStatus = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        }
        if ($quotaHeaders !== []) {
            sfapi_quota_save_headers((int)$provider['id'], $quotaHeaders);
        }

        $bodyError = false;
        $emptyJson = false;
        $errorDetail = '';
        if (!$isStream && is_string($response) && $response !== '') {
            $decodedEarly = json_decode($response, true);
            if (is_array($decodedEarly) && isset($decodedEarly['error'])) {
                $bodyError = true;
                $err = $decodedEarly['error'];
                $errorDetail = is_array($err) ? (string)($err['message'] ?? '') : (string)$err;
            }
            if (is_array($decodedEarly)) {
                $choiceEarly = (array)($decodedEarly['choices'][0] ?? []);
                $msgEarly = (array)($choiceEarly['message'] ?? []);
                $hasEarlyContent = (
                    (isset($msgEarly['content']) && $msgEarly['content'] !== '')
                    || !empty($msgEarly['tool_calls'])
                    || !empty($msgEarly['function_call'])
                    || (isset($msgEarly['reasoning']) && $msgEarly['reasoning'] !== '')
                    || (isset($msgEarly['reasoning_content']) && $msgEarly['reasoning_content'] !== '')
                    || (isset($choiceEarly['text']) && $choiceEarly['text'] !== '')
                );
                if (!$hasEarlyContent || ($choiceEarly['finish_reason'] ?? null) === 'content_filter') {
                    $emptyJson = true;
                }
            }
        }
        $failed = (
            $response === false
            || $curlError !== ''
            || $upstreamStatus >= 400
            || (!$isStream && trim((string)$response) === '')
            || $bodyError
            || $emptyJson
            || $contentFilter
            || ($isStream && $sseError !== '')
        );
        if ($emptyJson && !$bodyError) $errorDetail = 'boş yanıt veya içerik filtresi';
        if ($failed) {
            $failureDetail = $errorBuffer . ' ' . $errorDetail . ' ' . $sseError;
            $quotaHit = gateway_is_quota_error($upstreamStatus, $failureDetail);
            $authError = in_array($upstreamStatus, [401, 403], true);
            $cooldown = ($quotaHit || $authError)
                ? gateway_quota_cooldown_seconds()
                : ($retryAfter !== null ? $retryAfter : gateway_cooldown_seconds());
            $reasonTag = $quotaHit ? ' kota dolu' : ($authError ? ' anahtar geçersiz' : '');
            gateway_set_cooldown($userId, (int)$provider['id'], (int)$route['key_id'], $cooldown, $routeLabel . $reasonTag . ' HTTP ' . $upstreamStatus);
            if ($quotaHit || $authError) $exhaustedProviders[(int)$provider['id']] = true;
            $errorText = $curlError !== '' ? $curlError : ('HTTP ' . $upstreamStatus . ' ' . mb_substr($failureDetail, 0, 200));
            gateway_log($userId, (int)$provider['id'], (string)$modelRow['model_id'], $upstreamStatus, $isStream, null, null, $latency, $errorText);
            $errors[] = $routeLabel . ': ' . ($sseError !== '' ? mb_substr($sseError, 0, 120) : ($curlError !== '' ? $curlError : ('HTTP ' . $upstreamStatus . ($errorDetail !== '' ? ' ' . mb_substr($errorDetail, 0, 120) : ''))));
            if ($sseSent) {
                $midMsg = $sseError !== '' ? mb_substr($sseError, 0, 200) : 'Upstream connection failed mid-stream.';
                echo "data: " . json_encode(['error' => ['message' => $midMsg, 'type' => 'upstream_error'], 'model' => 'superfreeapi'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n\n";
                echo "data: [DONE]\n\n";
                if (function_exists('flush')) {
                    @flush();
                }
                exit;
            }
            continue;
        }

        if ($isStream && !$sawContent && !$sseSent) {
            // Upstream SSE'yi hiç içerik üretmeden bitirdi: başlık gönderilmedi, sonraki rotaya geç.
            $emptySseDetail = trim($errorBuffer) !== '' ? mb_substr(trim($errorBuffer), 0, 200) : '';
            $emptySseMsg = 'HTTP ' . $upstreamStatus . ($emptySseDetail !== '' ? ' ' . $emptySseDetail : ' boş SSE yanıtı');
            $blankStream = $upstreamStatus >= 200 && $upstreamStatus < 300;
            $quotaHit = $blankStream || gateway_is_quota_error($upstreamStatus, $emptySseDetail . ' ' . $sseError);
            $authError = in_array($upstreamStatus, [401, 403], true);
            $cooldown = $blankStream ? 900
                : (($quotaHit || $authError)
                    ? gateway_quota_cooldown_seconds()
                    : ($retryAfter !== null ? $retryAfter : gateway_cooldown_seconds()));
            $reasonTag = $blankStream ? ' boş SSE (kota?)' : ($quotaHit ? ' kota dolu' : ($authError ? ' anahtar geçersiz' : ''));
            gateway_set_cooldown($userId, (int)$provider['id'], (int)$route['key_id'], $cooldown, $routeLabel . $reasonTag . ' ' . $emptySseMsg);
            if ($quotaHit || $authError) $exhaustedProviders[(int)$provider['id']] = true;
            gateway_log($userId, (int)$provider['id'], (string)$modelRow['model_id'], $upstreamStatus, true, null, null, $latency, $emptySseMsg);
            $errors[] = $routeLabel . ': ' . $emptySseMsg;
            continue;
        }

        if ($isStream) {
            if (!$sseSent) {
                gateway_sse_headers($routeLabel);
                $sseSent = true;
            }
            // Bazı ücretsiz upstream'ler SSE'yi finish_reason olmadan kapatır; istemciler bunu hata sayar.
            $cacheTail = '';
            if (!$sawFinishReason) {
                $finalChunk = [
                    'id' => $streamId !== '' ? $streamId : ('chatcmpl-sfapi-' . bin2hex(random_bytes(6))),
                    'object' => 'chat.completion.chunk',
                    'created' => time(),
                    'model' => 'superfreeapi',
                    'choices' => [['index' => 0, 'delta' => new stdClass(), 'finish_reason' => 'stop']],
                ];
                $finalLine = "data: " . json_encode($finalChunk, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n\n";
                $cacheTail .= $finalLine;
                echo $finalLine;
            }
            $cacheTail .= "data: [DONE]\n\n";
            echo "data: [DONE]\n\n";
            if (function_exists('flush')) {
                @flush();
            }
            gateway_cache_put($cacheKey, true, $cacheBody . $cacheTail, $cacheTtl);
            gateway_record_latency((int)$provider['id'], $firstContentMs ?? $latency);
            gateway_log($userId, (int)$provider['id'], (string)$modelRow['model_id'], $upstreamStatus, true, $usage['prompt_tokens'], $usage['completion_tokens'], $latency, null);
            exit;
        }

        $decoded = json_decode((string)$response, true);
        $promptTokens = is_array($decoded) && isset($decoded['usage']['prompt_tokens']) ? (int)$decoded['usage']['prompt_tokens'] : null;
        $completionTokens = is_array($decoded) && isset($decoded['usage']['completion_tokens']) ? (int)$decoded['usage']['completion_tokens'] : null;
        gateway_log($userId, (int)$provider['id'], (string)$modelRow['model_id'], $upstreamStatus, false, $promptTokens, $completionTokens, $latency, $upstreamStatus >= 400 ? mb_substr((string)$response, 0, 300) : null);
        $outJson = (string)$response;
        if (is_array($decoded)) {
            $decoded['model'] = 'superfreeapi';
            $encoded = json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($encoded !== false) $outJson = $encoded;
        }
        gateway_cache_put($cacheKey, false, $outJson, $cacheTtl);
        gateway_record_latency((int)$provider['id'], $latency);
        if (!headers_sent()) {
            http_response_code($upstreamStatus >= 200 && $upstreamStatus < 600 ? $upstreamStatus : 502);
            header('Content-Type: application/json; charset=utf-8');
        }
        echo $outJson;
        exit;
    }

    gateway_error_out([
        'error' => [
            'message' => 'Ücretsiz rotalar şu anda yanıt veremiyor; lütfen biraz sonra tekrar deneyin.',
            'type' => 'upstream_unavailable',
            'model' => 'superfreeapi',
        ],
    ], 503, $isStream);
}
