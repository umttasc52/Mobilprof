<?php
declare(strict_types=1);

require_once __DIR__ . '/http.php';

function sfapi_fetch_allowed_host(string $host): bool
{
    global $config;
    if (!empty($config['allow_private_models_fetch'])) {
        return true;
    }
    $ip = gethostbyname($host);
    if ($ip === $host) {
        return false; // çözümlenemedi
    }
    return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
}

function sfapi_model_free_info(array $model): array
{
    $id = trim((string)($model['id'] ?? ''));
    if (isset($model['pricing']) && is_array($model['pricing'])) {
        $prompt = trim((string)($model['pricing']['prompt'] ?? ''));
        $completion = trim((string)($model['pricing']['completion'] ?? ''));
        if ($prompt !== '' && $completion !== '' && (float)$prompt === 0.0 && (float)$completion === 0.0) {
            return [true, 'fiyat 0'];
        }
    }
    if (isset($model['free']) && in_array($model['free'], [true, 1, '1', 'true'], true)) {
        return [true, 'free bayrağı'];
    }
    if (preg_match('/:free(?:$|:)/i', $id)) {
        return [true, ':free'];
    }
    if (preg_match('/(?:^|[\/\-_])free(?:$|[\/\-_])/i', $id)) {
        return [true, 'free model adı'];
    }
    return [false, 'ücret bilinmiyor'];
}

/**
 * @return array{ok:bool,status:int,models:array,free_count:int,error:string}
 */
function sfapi_fetch_provider_models(string $baseUrl, string $apiKey, string $authHeader = 'Authorization', string $authPrefix = 'Bearer'): array
{
    $baseUrl = rtrim(trim($baseUrl), '/');
    if (!preg_match('#^https?://#i', $baseUrl)) {
        return ['ok' => false, 'status' => 0, 'models' => [], 'free_count' => 0, 'error' => 'Base URL http:// veya https:// ile başlamalıdır.'];
    }
    $host = parse_url($baseUrl, PHP_URL_HOST);
    if (!is_string($host) || $host === '' || !sfapi_fetch_allowed_host($host)) {
        return ['ok' => false, 'status' => 0, 'models' => [], 'free_count' => 0, 'error' => 'Bu adres çekilemez (geçersiz veya yerel/ağ içi host).'];
    }
    $endpoint = $baseUrl . '/models';
    $headers = [
        (trim($authHeader) ?: 'Authorization') . ': ' . (trim($authPrefix) ?: 'Bearer') . ' ' . $apiKey,
        'Accept: application/json',
        'User-Agent: SuperFreeAPI/2.0',
    ];
    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 12,
        CURLOPT_CONNECTTIMEOUT => 6,
        CURLOPT_FOLLOWLOCATION => false,
    ]);
    $raw = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    if ($raw === false) {
        return ['ok' => false, 'status' => $status, 'models' => [], 'free_count' => 0,
            'error' => $err !== '' ? $err : 'Sağlayıcıya ulaşılamadı.'];
    }
    // Cloudflare Workers AI: OpenAI uçunda GET /models yok; resmi liste /ai/models adresinde.
    if (($status === 405 || $status === 404)
        && preg_match('#^(https?://[^/]+/client/v4/accounts/[^/]+)/ai/v1$#i', $baseUrl, $m)) {
        $alt = $m[1] . '/ai/models';
        $ch2 = curl_init($alt);
        curl_setopt_array($ch2, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_FOLLOWLOCATION => false,
        ]);
        $raw2 = curl_exec($ch2);
        $status2 = (int)curl_getinfo($ch2, CURLINFO_HTTP_CODE);
        if ($raw2 !== false && $status2 >= 200 && $status2 < 300) {
            $raw = $raw2;
            $status = $status2;
        }
    }
    if ($status < 200 || $status >= 300) {
        if ($status === 405 || $status === 404) {
            $msg = 'Bu sağlayıcı model listesini GET ile sunmuyor (HTTP ' . $status . '); Model ID\'yi elle girebilirsin.';
        } elseif ($status === 401 || $status === 403) {
            $msg = 'Yetkilendirme başarısız (HTTP ' . $status . '); API anahtarını kontrol et.';
        } else {
            $decoded = json_decode((string)$raw, true);
            $msg = is_array($decoded) && isset($decoded['error']['message'])
                ? (string)$decoded['error']['message']
                : mb_substr((string)$raw, 0, 180);
        }
        return ['ok' => false, 'status' => $status, 'models' => [], 'free_count' => 0, 'error' => $msg];
    }
    $decoded = json_decode((string)$raw, true);
    $list = null;
    if (is_array($decoded)) {
        if (isset($decoded['data']) && is_array($decoded['data'])) $list = $decoded['data'];
        elseif (isset($decoded['result']) && is_array($decoded['result'])) $list = $decoded['result'];
        elseif (isset($decoded['models']) && is_array($decoded['models'])) $list = $decoded['models'];
        elseif (array_is_list($decoded)) $list = $decoded;
    }
    if ($list === null) {
        return ['ok' => false, 'status' => $status, 'models' => [], 'free_count' => 0,
            'error' => 'Model listesi bulunamadı (OpenAI /v1/models biçimi bekleniyor).'];
    }
    $models = [];
    $seen = [];
    $freeCount = 0;
    foreach ($list as $item) {
        if (is_string($item)) $item = ['id' => $item];
        if (!is_array($item)) continue;
        $id = trim((string)($item['id'] ?? $item['name'] ?? $item['model'] ?? ''));
        if ($id === '' || isset($seen[$id])) continue;
        if (!preg_match('/^[A-Za-z0-9_.:@ \/-]{1,160}$/', $id)) continue;
        [$isFree, $reason] = sfapi_model_free_info($item);
        $seen[$id] = true;
        if ($isFree) $freeCount++;
        $models[] = [
            'id' => $id,
            'name' => trim((string)($item['display_name'] ?? $item['name'] ?? '')) ?: $id,
            'free' => $isFree,
            'reason' => $reason,
        ];
    }
    usort($models, static fn(array $a, array $b): int => ((int)$b['free'] <=> (int)$a['free']) ?: strcmp($a['id'], $b['id']));
    return ['ok' => true, 'status' => $status, 'models' => $models, 'free_count' => $freeCount, 'error' => ''];
}
