<?php
declare(strict_types=1);

$configFile = __DIR__ . '/config.php';
if (!is_file($configFile)) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => ['message' => 'config.php is missing. Copy config.example.php to config.php and configure it.']]);
    exit;
}
$config = require $configFile;
header('Content-Type: application/json; charset=utf-8');

function respond(array $data, int $status = 200): never {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}
function bearerToken(): string {
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (!$header && function_exists('getallheaders')) {
        $headers = getallheaders();
        $header = $headers['Authorization'] ?? $headers['authorization'] ?? '';
    }
    return str_starts_with($header, 'Bearer ') ? trim(substr($header, 7)) : '';
}
function db(): PDO {
    global $config;
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $pdo = new PDO(
        'mysql:host=' . $config['db_host'] . ';dbname=' . $config['db_name'] . ';charset=utf8mb4',
        $config['db_user'],
        $config['db_password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
    return $pdo;
}
function providers(): array {
    global $config;
    return [
        ['id'=>'groq','name'=>'Groq','base_url'=>'https://api.groq.com/openai/v1','key'=>$config['providers']['groq'] ?? '', 'models'=>['llama-3.3-70b-versatile']],
        ['id'=>'cerebras','name'=>'Cerebras','base_url'=>'https://api.cerebras.ai/v1','key'=>$config['providers']['cerebras'] ?? '', 'models'=>['llama3.1-8b','llama-3.3-70b']],
        ['id'=>'openrouter','name'=>'OpenRouter','base_url'=>'https://openrouter.ai/api/v1','key'=>$config['providers']['openrouter'] ?? '', 'models'=>[]],
    ];
}
function authorizeClient(): void {
    $token = bearerToken();
    if ($token === '') respond(['error'=>['message'=>'Missing API key.','type'=>'authentication_error']],401);
    $q = db()->prepare('SELECT id FROM api_keys WHERE key_hash = ? AND revoked_at IS NULL LIMIT 1');
    $q->execute([hash('sha256',$token)]);
    $row = $q->fetch();
    if (!$row) respond(['error'=>['message'=>'Invalid API key.','type'=>'authentication_error']],401);
    db()->prepare('UPDATE api_keys SET last_used_at=NOW() WHERE id=?')->execute([$row['id']]);
}
function authorizeAdmin(): void {
    global $config;
    $expected = (string)($config['admin_key'] ?? '');
    $provided = bearerToken();
    if ($expected === '' || $provided === '' || !hash_equals($expected,$provided)) {
        respond(['error'=>['message'=>'Invalid admin credentials.','type'=>'authentication_error']],401);
    }
}
function jsonBody(): array {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ?: '{}',true);
    if (!is_array($data)) respond(['error'=>['message'=>'Request body must be valid JSON.','type'=>'invalid_request_error']],400);
    return $data;
}
function modelRoutes(string $model): array {
    $routes = [];
    foreach (providers() as $p) {
        if ($p['key'] === '') continue;
        if ($model === 'auto') {
            foreach ($p['models'] as $m) $routes[] = [$p,$m];
        } elseif (in_array($model,$p['models'],true)) {
            $routes[] = [$p,$model];
        } elseif ($p['id']==='openrouter' && str_contains($model,'/')) {
            $routes[] = [$p,$model];
        }
    }
    return $routes;
}

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
// Support installation in a subdirectory such as /superfreeapi/php.
$scriptDir = str_replace('\\\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
$scriptDir = rtrim($scriptDir, '/');
if ($scriptDir !== '' && $scriptDir !== '/' && str_starts_with($path, $scriptDir . '/')) {
    $path = substr($path, strlen($scriptDir));
}
$path = '/' . ltrim($path, '/');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Browser interface lives alongside the API; API routes remain unchanged.
if (in_array($path, ['/', '/login', '/register', '/logout', '/dashboard'], true)) {
    require __DIR__ . '/web.php';
    exit;
}

if ($path === '/health' && $method === 'GET') {
    try { db()->query('SELECT 1'); $database='connected'; } catch (Throwable $e) { $database='error'; }
    respond(['status'=>'ok','service'=>'SuperFreeAPI','database'=>$database]);
}

if (str_starts_with($path,'/admin/')) {
    authorizeAdmin();
    if ($path === '/admin/api-keys' && $method === 'POST') {
        $body=jsonBody(); $label=trim((string)($body['label'] ?? ''));
        if ($label==='' || mb_strlen($label)>100) respond(['error'=>['message'=>'label is required and must be at most 100 characters.']],400);
        $key='sfapi_' . rtrim(strtr(base64_encode(random_bytes(32)),'+/','-_'),'=');
        $q=db()->prepare('INSERT INTO api_keys (key_hash,label) VALUES (?,?)');
        $q->execute([hash('sha256',$key),$label]);
        respond(['id'=>(int)db()->lastInsertId(),'key'=>$key,'label'=>$label,'warning'=>'Store this key now. It will not be shown again.'],201);
    }
    if ($path === '/admin/api-keys' && $method === 'GET') {
        $rows=db()->query('SELECT id,label,created_at,last_used_at AS last_used_at FROM api_keys WHERE revoked_at IS NULL ORDER BY created_at DESC')->fetchAll();
        respond(['data'=>$rows]);
    }
    if (preg_match('#^/admin/api-keys/(\d+)$#',$path,$m) && $method === 'DELETE') {
        $q=db()->prepare('UPDATE api_keys SET revoked_at=NOW() WHERE id=? AND revoked_at IS NULL');
        $q->execute([(int)$m[1]]);
        if (!$q->rowCount()) respond(['error'=>['message'=>'API key not found or already revoked.']],404);
        respond(['id'=>(int)$m[1],'revoked'=>true]);
    }
    respond(['error'=>['message'=>'Not found.']],404);
}

authorizeClient();

if ($path === '/v1/models' && $method === 'GET') {
    $data=[['id'=>'auto','object'=>'model','owned_by'=>'superfreeapi']];
    foreach (providers() as $p) foreach ($p['models'] as $m) $data[]=['id'=>$m,'object'=>'model','owned_by'=>$p['id']];
    respond(['object'=>'list','data'=>$data]);
}
if ($path === '/v1/providers/status' && $method === 'GET') {
    $stats=db()->query('SELECT provider_id,requests,failures,last_status,cooldown_until FROM provider_stats')->fetchAll();
    $byId=[]; foreach($stats as $s) $byId[$s['provider_id']]=$s;
    $data=[];
    foreach(providers() as $p) {
        $s=$byId[$p['id']] ?? [];
        $data[]=['id'=>$p['id'],'name'=>$p['name'],'configured'=>$p['key']!=='','models'=>$p['models'],
          'requests'=>(int)($s['requests']??0),'failures'=>(int)($s['failures']??0),
          'last_status'=>isset($s['last_status'])?(int)$s['last_status']:null,'cooldown_until'=>$s['cooldown_until']??null];
    }
    respond(['data'=>$data]);
}
if ($path === '/v1/chat/completions' && $method === 'POST') {
    $body=jsonBody(); $model=(string)($body['model']??'');
    if ($model==='') respond(['error'=>['message'=>'The model field is required.','type'=>'invalid_request_error']],400);
    if (!empty($body['stream'])) respond(['error'=>['message'=>'Streaming is not supported yet.','type'=>'unsupported_feature']],400);
    $routes=modelRoutes($model);
    if (!$routes) respond(['error'=>['message'=>'Unknown model or no configured provider is available.','type'=>'model_not_found']],404);
    $errors=[];
    foreach($routes as [$p,$upstreamModel]) {
        $check=db()->prepare('SELECT cooldown_until FROM provider_stats WHERE provider_id=?');
        $check->execute([$p['id']]); $cooldown=$check->fetchColumn();
        if ($cooldown && strtotime((string)$cooldown)>time()) continue;
        $payload=$body; $payload['model']=$upstreamModel;
        $ch=curl_init($p['base_url'].'/chat/completions');
        curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_RETURNTRANSFER=>true,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$p['key'],'Content-Type: application/json'],CURLOPT_POSTFIELDS=>json_encode($payload),CURLOPT_TIMEOUT=>95]);
        $response=curl_exec($ch); $status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE); $curlError=curl_error($ch); curl_close($ch);
        $failed=($response===false || $status===429 || $status>=500);
        $cooldownUntil=$failed ? date('Y-m-d H:i:s',time()+30) : null;
        db()->prepare('INSERT INTO provider_stats (provider_id,requests,failures,last_status,cooldown_until) VALUES (?,1,?,?,?) ON DUPLICATE KEY UPDATE requests=requests+1,failures=failures+VALUES(failures),last_status=VALUES(last_status),cooldown_until=VALUES(cooldown_until)')
          ->execute([$p['id'],$failed?1:0,$status?:null,$cooldownUntil]);
        if ($failed) { $errors[]=$p['id'].': '.($status?'HTTP '.$status:$curlError); continue; }
        http_response_code($status ?: 502);
        header('X-SuperFreeAPI-Provider: '.$p['id']);
        echo $response;
        exit;
    }
    respond(['error'=>['message'=>'All available routes failed or are cooling down.','type'=>'upstream_unavailable','details'=>$errors]],503);
}
respond(['error'=>['message'=>'Not found.']],404);
