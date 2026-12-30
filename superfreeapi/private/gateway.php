<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/http.php';
require_once __DIR__ . '/vault.php';
require_once __DIR__ . '/catalog.php';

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
    $isFailure = ($status >= 400 || $status === 0) ? 1 : 0;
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
        json_out(gateway_error_payload('invalid_request_error', 'Request body must be valid JSON.'), 400);
    }
    $requestedModel = trim((string)($body['model'] ?? ''));
    if ($requestedModel === '') {
        json_out(gateway_error_payload('invalid_request_error', 'The model field is required.'), 400);
    }
    if ($requestedModel !== 'superfreeapi' && $requestedModel !== 'auto') {
        json_out(gateway_error_payload('model_not_found', 'Kullanılabilir tek model: superfreeapi'), 404);
    }
    $isStream = !empty($body['stream']);
    $routes = catalog_routes_for_user($userId, 'auto');
    if ($routes === []) {
        json_out(gateway_error_payload(
            'model_not_found',
            'Aktif ücretsiz rota bulunamadı. Panelden en az bir sağlayıcı anahtarı ekleyin.'
        ), 404);
    }

    $errors = [];

    foreach ($routes as $route) {
        $provider = $route['provider'];
        $modelRow = $route['model'];
        $keyPlain = (string)$route['key_plain'];
        $routeLabel = $provider['slug'] . '/' . $modelRow['model_id'];
        if ($isStream && (int)$modelRow['supports_stream'] !== 1) {
            $errors[] = $routeLabel . ': streaming desteklenmiyor';
            continue;
        }

        $url = rtrim((string)$provider['base_url'], '/') . '/chat/completions';
        $headers = [
            (string)($provider['auth_header'] ?: 'Authorization') . ': ' . (string)($provider['auth_prefix'] ?? 'Bearer') . ' ' . $keyPlain,
            'Content-Type: application/json',
        ];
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
        $eventBuffer = '';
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
        $started = microtime(true);

        $headerCb = static function ($ch, string $line) use (&$retryAfter, &$upstreamStatus): int {
            if (preg_match('#^HTTP/\S+\s+(\d+)#', $line, $m)) {
                $upstreamStatus = (int)$m[1];
            }
            if (stripos($line, 'Retry-After:') === 0) {
                $retryAfter = gateway_parse_retry_after(substr(trim($line), 12));
            }
            return strlen($line);
        };

        $ch = curl_init($url);
        $opts = [
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_POSTFIELDS => $payloadJson,
            CURLOPT_TIMEOUT => 120,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_HEADERFUNCTION => $headerCb,
        ];

        if ($isStream) {
            $opts[CURLOPT_WRITEFUNCTION] = static function ($ch, string $chunk) use (
                &$upstreamStatus, &$sseSent, &$errorBuffer, &$eventBuffer, &$usage,
                &$sawFinishReason, &$sawContent, &$contentFilter, &$streamHold, &$streamBuffer,
                &$lineBuffer, &$streamId, &$streamModel, &$pendingDone, $routeLabel
            ): int {
                if ($upstreamStatus >= 400 && !$sseSent) {
                    $errorBuffer .= $chunk;
                    return strlen($chunk);
                }
                // Satırları tamponla: [DONE] geri tutulur, model alanı 'superfreeapi' olarak maskelenir.
                $lineBuffer .= $chunk;
                $lines = explode("\n", $lineBuffer);
                $lineBuffer = (string)array_pop($lines);
                $out = '';
                foreach ($lines as $line) {
                    if (trim($line) === 'data: [DONE]') {
                        $pendingDone = true;
                        continue;
                    }
                    if (str_starts_with($line, 'data: ')) {
                        $eventData = json_decode(substr($line, 6), true);
                        if (is_array($eventData)) {
                            $eventData['model'] = 'superfreeapi';
                            $line = 'data: ' . json_encode($eventData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                        }
                    }
                    $out .= $line . "\n";
                }
                $eventBuffer .= $out;
                while (($pos = strpos($eventBuffer, "\n\n")) !== false) {
                    $event = substr($eventBuffer, 0, $pos);
                    $eventBuffer = substr($eventBuffer, $pos + 2);
                    if (str_starts_with($event, 'data: ')) {
                        $data = json_decode(substr($event, 6), true);
                        if (is_array($data)) {
                            if (isset($data['id']) && is_string($data['id'])) $streamId = $data['id'];
                            if (isset($data['model']) && is_string($data['model'])) $streamModel = $data['model'];
                            if (isset($data['usage']) && is_array($data['usage'])) {
                                $usage['prompt_tokens'] = isset($data['usage']['prompt_tokens']) ? (int)$data['usage']['prompt_tokens'] : null;
                                $usage['completion_tokens'] = isset($data['usage']['completion_tokens']) ? (int)$data['usage']['completion_tokens'] : null;
                            }
                            foreach ((array)($data['choices'] ?? []) as $choice) {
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
                                }
                            }
                        }
                    }
                }
                if (strlen($eventBuffer) > 65536) {
                    $eventBuffer = substr($eventBuffer, -4096);
                }
                // İçerik gelene kadar başlıkları/akışı geri tut: boş yanıt gelirse diğer rotaya geçebilelim.
                if ($streamHold) {
                    $streamBuffer .= $out;
                    if ($sawContent) {
                        $streamHold = false;
                        gateway_sse_headers($routeLabel);
                        $sseSent = true;
                        echo $streamBuffer;
                        $streamBuffer = '';
                        if (function_exists('flush')) {
                            @flush();
                        }
                    }
                    return strlen($chunk);
                }
                if ($out !== '') {
                    echo $out;
                    if (function_exists('flush')) {
                        @flush();
                    }
                }
                return strlen($chunk);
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
            || $upstreamStatus === 429
            || $upstreamStatus >= 500
            || (!$isStream && trim((string)$response) === '')
            || $bodyError
            || $emptyJson
            || $contentFilter
        );
        if ($emptyJson && !$bodyError) $errorDetail = 'boş yanıt veya içerik filtresi';
        if ($failed) {
            $cooldown = $retryAfter !== null ? $retryAfter : gateway_cooldown_seconds();
            gateway_set_cooldown($userId, (int)$provider['id'], (int)$route['key_id'], $cooldown, $routeLabel . ' HTTP ' . $upstreamStatus);
            $errorText = $curlError !== '' ? $curlError : ('HTTP ' . $upstreamStatus . ' ' . mb_substr($errorBuffer . $errorDetail, 0, 200));
            gateway_log($userId, (int)$provider['id'], (string)$modelRow['model_id'], $upstreamStatus, $isStream, null, null, $latency, $errorText);
            $errors[] = $routeLabel . ': ' . ($curlError !== '' ? $curlError : ('HTTP ' . $upstreamStatus . ($errorDetail !== '' ? ' ' . mb_substr($errorDetail, 0, 120) : '')));
            if ($sseSent) {
                echo "data: " . json_encode(['error' => ['message' => 'Upstream connection failed mid-stream.', 'type' => 'upstream_error']], JSON_UNESCAPED_UNICODE) . "\n\n";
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
            $cooldown = $retryAfter !== null ? $retryAfter : gateway_cooldown_seconds();
            gateway_set_cooldown($userId, (int)$provider['id'], (int)$route['key_id'], $cooldown, $routeLabel . ' boş SSE');
            gateway_log($userId, (int)$provider['id'], (string)$modelRow['model_id'], $upstreamStatus, true, null, null, $latency, 'boş SSE yanıtı');
            $errors[] = $routeLabel . ': boş SSE yanıtı';
            continue;
        }

        if ($isStream) {
            if (!$sseSent) {
                gateway_sse_headers($routeLabel);
                $sseSent = true;
            }
            // Bazı ücretsiz upstream'ler SSE'yi finish_reason olmadan kapatır; istemciler bunu hata sayar.
            if (!$sawFinishReason) {
                $finalChunk = [
                    'id' => $streamId !== '' ? $streamId : ('chatcmpl-sfapi-' . bin2hex(random_bytes(6))),
                    'object' => 'chat.completion.chunk',
                    'created' => time(),
                    'model' => 'superfreeapi',
                    'choices' => [['index' => 0, 'delta' => new stdClass(), 'finish_reason' => 'stop']],
                ];
                echo "data: " . json_encode($finalChunk, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n\n";
            }
            if ($pendingDone || !$sawFinishReason) {
                echo "data: [DONE]\n\n";
            }
            if (function_exists('flush')) {
                @flush();
            }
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
        if (!headers_sent()) {
            http_response_code($upstreamStatus >= 200 && $upstreamStatus < 600 ? $upstreamStatus : 502);
            header('Content-Type: application/json; charset=utf-8');
        }
        echo $outJson;
        exit;
    }

    json_out([
        'error' => [
            'message' => 'Ücretsiz rotalar şu anda yanıt veremiyor; lütfen biraz sonra tekrar deneyin.',
            'type' => 'upstream_unavailable',
            'model' => 'superfreeapi',
        ],
    ], 503);
}
