<?php
declare(strict_types=1);

$configFile = __DIR__ . '/config.php';
if (!is_file($configFile)) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => ['message' => 'config.php eksik. config.example.php dosyasını kopyalayıp veritabanı ve app_secret bilgilerini doldurun.']], JSON_UNESCAPED_UNICODE);
    exit;
}
$config = require $configFile;

require_once __DIR__ . '/private/db.php';
require_once __DIR__ . '/private/http.php';
require_once __DIR__ . '/private/auth.php';
require_once __DIR__ . '/private/catalog.php';
require_once __DIR__ . '/private/vault.php';
require_once __DIR__ . '/private/gateway.php';
require_once __DIR__ . '/private/migrate.php';
require_once __DIR__ . '/private/models_fetch.php';
require_once __DIR__ . '/private/quota.php';

header('Cache-Control: no-store, no-cache, must-revalidate');
$bootPath = route_path();
$isAdminSide = str_starts_with($bootPath, '/admin');
$isApiRequest = $bootPath === '/health' || $bootPath === '/v1' || str_starts_with($bootPath, '/v1/');
$GLOBALS['sf_is_admin_side'] = $isAdminSide;
// API istekleri oturum çerezine ihtiyaç duymaz; session_start dosya kilidi ve ek yük getirmesin.
if (!$isApiRequest && session_status() !== PHP_SESSION_ACTIVE) {
    session_name($isAdminSide ? 'superfreeapi_admin_session' : 'superfreeapi_user_session');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
        'path' => '/',
    ]);
    session_start();
}

// First boot: create tables automatically from schema.sql if users table is missing.
try {
    $schemaStamp = __DIR__ . '/private/.schema_v' . SFAPI_SCHEMA_VERSION;
    if (!is_file($schemaStamp)) {
        $hasUsers = (int) db()->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'users'")->fetchColumn();
        if ($hasUsers === 0) {
            $schema = file_get_contents(__DIR__ . '/schema.sql');
            if ($schema !== false) {
                foreach (array_filter(array_map('trim', explode(';', $schema))) as $statement) {
                    if ($statement !== '') db()->exec($statement);
                }
            }
        }
        sfapi_migrate();
        @touch($schemaStamp);
    }
} catch (Throwable $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => ['message' => 'Veritabanı kurulumu başarısız: ' . $e->getMessage()]], JSON_UNESCAPED_UNICODE);
    exit;
}

$base = base_path();
$path = route_path();
$method = method();

// Serve static assets when running behind a simple router (e.g. PHP built-in server).
if (str_starts_with($path, '/assets/')) {
    $asset = realpath(__DIR__ . $path);
    $root = realpath(__DIR__ . '/assets');
    if ($asset !== false && $root !== false && str_starts_with($asset, $root . DIRECTORY_SEPARATOR) && is_file($asset)) {
        $ext = strtolower(pathinfo($asset, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'css' => 'text/css; charset=utf-8',
            'js' => 'application/javascript; charset=utf-8',
            'svg' => 'image/svg+xml',
            'ico' => 'image/x-icon',
            default => 'application/octet-stream',
        };
        header('Content-Type: ' . $mime);
        readfile($asset);
        exit;
    }
}

if ($path === '/health' && $method === 'GET') {
    try {
        db()->query('SELECT 1');
        $database = 'connected';
    } catch (Throwable $e) {
        $database = 'error';
    }
    json_out(['status' => 'ok', 'service' => 'SuperFreeAPI', 'database' => $database]);
}

if (str_starts_with($path, '/v1/')) {
    $token = bearer_token();
    $apiUser = $token === '' ? null : auth_user_by_key($token);
    if ($apiUser === null) {
        $rawProbe = file_get_contents('php://input');
        $probeBody = is_string($rawProbe) ? json_decode($rawProbe, true) : null;
        gateway_error_out(
            ['error' => ['message' => 'Geçersiz veya eksik API anahtarı.', 'type' => 'authentication_error']],
            401,
            is_array($probeBody) && !empty($probeBody['stream'])
        );
    }
    gateway_handle($apiUser, $path, $method);
}

// Kalan kota özeti (kullanıcı: kendi bağlı sağlayıcıları; yönetim: tümü).
if ($path === '/providers/quota' && $method === 'GET') {
    $quotaUser = require_login();
    json_out(['providers' => sfapi_quota_overview((int)$quotaUser['id'], false, true)]);
}
if ($path === '/admin/quota' && $method === 'GET') {
    require_admin();
    json_out(['providers' => sfapi_quota_overview(0, true)]);
}

// Yönetim: son gateway hataları ve cooldown nedenleri (suçlu rotayı tespit için).
if ($path === '/admin/errors' && $method === 'GET') {
    require_admin();
    $rows = db()->query(
        'SELECT s.created_at, s.status, s.model_id, s.error, p.id AS provider_id, p.slug, p.name
         FROM usage_stats s LEFT JOIN providers p ON p.id = s.provider_id
         ORDER BY s.id DESC LIMIT 60'
    )->fetchAll();
    $cool = db()->query(
        'SELECT c.until, c.reason, p.id AS provider_id, p.slug, p.name
         FROM cooldowns c LEFT JOIN providers p ON p.id = c.provider_id
         ORDER BY c.until DESC LIMIT 30'
    )->fetchAll();
    json_out(['usage' => $rows, 'cooldowns' => $cool]);
}

// Tek seferlik ilk yönetici kurulumu (setup.php başarıyla kurulunca kendini siler).
if (in_array($path, ['/setup', '/admin/setup'], true)) {
    if (is_file(__DIR__ . '/setup.php')) {
        require __DIR__ . '/setup.php';
        exit;
    }
    go('/admin/login');
}

if ($path === '/providers/fetch-models' && $method === 'POST') {
    check_csrf();
    $apiUserForFetch = require_login();
    $apiKey = trim((string) ($_POST['api_key'] ?? ''));
    $authHeader = 'Authorization';
    $authPrefix = 'Bearer';
    $providerIdForFetch = (int) ($_POST['provider_id'] ?? 0);
    if ($apiKey === '' && $providerIdForFetch > 0) {
        $stored = db()->prepare('SELECT key_ciphertext, key_iv, key_tag FROM user_provider_keys WHERE user_id = ? AND provider_id = ? LIMIT 1')
            ->execute([(int)$apiUserForFetch['id'], $providerIdForFetch])->fetch();
        $prov = catalog_provider($providerIdForFetch, (int)$apiUserForFetch['id']);
        if ($stored && $prov) {
            $apiKey = vault_decrypt($stored);
            $authHeader = (string)$prov['auth_header'];
            $authPrefix = (string)$prov['auth_prefix'];
        }
    }
    $result = sfapi_fetch_provider_models((string) ($_POST['base_url'] ?? ''), $apiKey, $authHeader, $authPrefix);
    json_out($result, $result['ok'] ? 200 : 422);
}

if ($method === 'POST') {
    check_csrf();
    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($path === '/register') {
            $username = trim((string) ($_POST['username'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');
            $newUser = auth_register($username, $password);
            $_SESSION['new_api_key'] = auth_issue_key((int) $newUser['id']);
            session_regenerate_id(true);
            $_SESSION['sf_user_id'] = (int) $newUser['id'];
            flash('Hesabınız oluşturuldu. Birleşik API anahtarınız hazır.');
            go('/dashboard');
        }
        if ($path === '/login') {
            $logged = auth_login((string) ($_POST['username'] ?? ''), (string) ($_POST['password'] ?? ''), false);
            if ($logged === null) {
                flash('Kullanıcı adı veya parola hatalı.');
                go('/login');
            }
            go('/dashboard');
        }
        if ($path === '/admin/login') {
            $logged = auth_login((string) ($_POST['username'] ?? ''), (string) ($_POST['password'] ?? ''), true);
            if ($logged === null) {
                flash('Yönetici kullanıcı adı veya parola hatalı.');
                go('/admin/login');
            }
            go('/admin');
        }
        if ($path === '/logout') {
            auth_logout();
            go('/');
        }
        if ($path === '/admin/logout') {
            auth_logout();
            go('/admin/login');
        }
        if (in_array($path, ['/keys', '/providers'], true)) {
            $user = require_login();
            $uid = (int) $user['id'];
            if ($path === '/keys' && $action === 'rotate_key') {
                $_SESSION['new_api_key'] = auth_issue_key($uid);
                flash('Yeni birleşik API anahtarı oluşturuldu. Eski anahtar artık geçersiz.');
                go('/keys');
            }
            if ($path === '/providers') {
                if ($action === 'save_vault_key') {
                    $providerId = (int) ($_POST['provider_id'] ?? 0);
                    $apiKey = trim((string) ($_POST['api_key'] ?? ''));
                    $label = trim((string) ($_POST['label'] ?? ''));
                    if ($providerId <= 0 || $apiKey === '') {
                        flash('Sağlayıcı ve API anahtarı zorunludur.');
                        go('/providers');
                    }
                    if (catalog_provider($providerId, $uid) === null) {
                        flash('Sağlayıcı bulunamadı.');
                        go('/providers');
                    }
                    vault_save_key($uid, $providerId, $apiKey, $label);
                    flash('Sağlayıcı anahtarı şifreli olarak kaydedildi.');
                    go('/providers');
                }
                if ($action === 'save_catalog_models') {
                    $providerId = (int) ($_POST['provider_id'] ?? 0);
                    $apiKey = trim((string) ($_POST['api_key'] ?? ''));
                    $label = trim((string) ($_POST['label'] ?? ''));
                    $modelIds = catalog_custom_model_ids($_POST);
                    $provider = catalog_provider($providerId, $uid);
                    if (!$provider || (int) ($provider['owner_user_id'] ?? 0) !== 0) {
                        flash('Katalog sağlayıcısı bulunamadı.');
                        go('/providers');
                    }
                    if ($modelIds === []) {
                        flash('En az bir model seçin veya model ID girin.');
                        go('/providers');
                    }
                    $existingKey = db()->prepare('SELECT id FROM user_provider_keys WHERE user_id = ? AND provider_id = ? LIMIT 1')
                        ->execute([$uid, $providerId])->fetch();
                    if ($apiKey === '' && !$existingKey) {
                        flash('API anahtarı zorunludur.');
                        go('/providers');
                    }
                    if ($apiKey !== '') {
                        vault_save_key($uid, $providerId, $apiKey, $label);
                    } elseif ($label !== '') {
                        db()->prepare('UPDATE user_provider_keys SET label = ? WHERE user_id = ? AND provider_id = ?')
                            ->execute([$label === '' ? null : mb_substr($label, 0, 100), $uid, $providerId]);
                    }
                    $added = catalog_enable_models($providerId, $modelIds, (string) $provider['name'], 'Kullanıcı tarafından eklendi');
                    flash("Sağlayıcı bağlandı; {$added} yeni model eklendi.");
                    go('/providers');
                }
                if ($action === 'save_custom_provider') {
                    catalog_save_custom_provider($uid, $_POST);
                    flash('Custom sağlayıcı şifreli olarak eklendi.');
                    go('/providers');
                }
                if ($action === 'update_vault_key') {
                    $providerId = (int) ($_POST['provider_id'] ?? 0);
                    $apiKey = trim((string) ($_POST['api_key'] ?? ''));
                    $label = trim((string) ($_POST['label'] ?? ''));
                    $owned = catalog_provider($providerId, $uid);
                    if (!$owned) {
                        flash('Sağlayıcı bulunamadı.');
                        go('/providers');
                    }
                    $extraModels = 0;
                    if ((int)($owned['owner_user_id'] ?? 0) === $uid) {
                        catalog_update_custom_provider($uid, $providerId, $_POST);
                    } else {
                        $extraModels = catalog_enable_models(
                            $providerId,
                            catalog_custom_model_ids($_POST),
                            (string)$owned['name'],
                            'Kullanıcı tarafından eklendi'
                        );
                    }
                    if ($apiKey !== '') {
                        vault_save_key($uid, $providerId, $apiKey, $label);
                    } else {
                        db()->prepare('UPDATE user_provider_keys SET label = ? WHERE user_id = ? AND provider_id = ?')
                            ->execute([$label === '' ? null : mb_substr($label, 0, 100), $uid, $providerId]);
                    }
                    flash($extraModels > 0 ? "Sağlayıcı güncellendi; {$extraModels} yeni model eklendi." : 'Sağlayıcı güncellendi.');
                    go('/providers');
                }
                if ($action === 'delete_vault_key') {
                    $providerId = (int) ($_POST['provider_id'] ?? 0);
                    vault_delete_key($uid, $providerId);
                    $owned = catalog_provider($providerId, $uid);
                    if ($owned !== null && (int)($owned['owner_user_id'] ?? 0) === $uid) {
                        catalog_delete_custom_provider($uid, $providerId);
                    }
                    flash('Sağlayıcı kaldırıldı.');
                    go('/providers');
                }
                if ($action === 'test_vault_key') {
                    $providerId = (int) ($_POST['provider_id'] ?? 0);
                    $row = db()->prepare('SELECT key_ciphertext, key_iv, key_tag FROM user_provider_keys WHERE user_id=? AND provider_id=? LIMIT 1');
                    $row->execute([$uid, $providerId]);
                    $stored = $row->fetch();
                    $provider = catalog_provider($providerId, $uid);
                    if (!$stored || !$provider) {
                        flash('Test edilecek anahtar bulunamadı.');
                        go('/providers');
                    }
                    $result = vault_test_key($provider, vault_decrypt($stored));
                    $statusText = $result['ok'] ? 'Bağlantı başarılı' : 'Bağlantı başarısız';
                    db()->prepare('UPDATE user_provider_keys SET health_status=?, last_used_at=NOW() WHERE user_id=? AND provider_id=?')
                        ->execute([$result['ok'] ? 'ok' : 'error: ' . $result['status'], $uid, $providerId]);
                    flash($statusText . ' (HTTP ' . $result['status'] . '): ' . $result['message']);
                    go('/providers');
                }
                if ($action === 'revoke_key') {
                    db()->prepare('UPDATE cooldowns SET until=NOW(), reason=? WHERE user_id=? AND provider_id=?')
                        ->execute(['Kullanıcı tarafından geçici olarak durduruldu', $uid, (int) ($_POST['provider_id'] ?? 0)]);
                    flash('Sağlayıcı geçici olarak devre dışı bırakıldı.');
                    go('/providers');
                }
            }
        }
        if ($path === '/admin') {
            require_admin();
            if ($action === 'load_presets') {
                $presets = require __DIR__ . '/private/presets.php';
                $addedProviders = 0;
                $addedModels = 0;
                foreach ($presets as $preset) {
                    $existing = catalog_provider((string)$preset['slug']);
                    if ($existing === null) {
                        $providerId = catalog_save_provider([
                            'slug' => $preset['slug'],
                            'name' => $preset['name'],
                            'base_url' => $preset['base_url'],
                            'priority' => $preset['priority'] ?? 100,
                            'enabled' => 1,
                            'extra_headers' => $preset['extra_headers'] ?? '{}',
                        ]);
                        $addedProviders++;
                    } else {
                        $providerId = (int)$existing['id'];
                    }
                    $presetModelIds = [];
                    foreach ($preset['models'] as $m) {
                        [$modelId, $displayName, $context, $stream, $tools, $vision, $quota] = $m;
                        $presetModelIds[] = $modelId;
                        $found = db()->prepare('SELECT id FROM models WHERE provider_id = ? AND model_id = ? LIMIT 1')
                            ->execute([$providerId, $modelId])
                            ->fetch();
                        if ($found) {
                            db()->prepare('UPDATE models SET quota_hint = ? WHERE id = ?')->execute([$quota, (int)$found['id']]);
                            continue;
                        }
                        catalog_save_model([
                            'provider_id' => $providerId,
                            'model_id' => $modelId,
                            'display_name' => $displayName,
                            'context_window' => $context,
                            'supports_stream' => $stream,
                            'supports_tools' => $tools,
                            'supports_vision' => $vision,
                            'quota_hint' => $quota,
                            'enabled' => 1,
                        ]);
                        $addedModels++;
                    }
                    // Kaldırılmış/güncel olmayan hazır modelleri temizle (kullanım kaydı varsa devre dışı bırak).
                    foreach (catalog_models($providerId) as $oldModel) {
                        if (in_array((string)$oldModel['model_id'], $presetModelIds, true)) continue;
                        $mid = (int)$oldModel['id'];
                        $used = (int) db()->prepare('SELECT COUNT(*) FROM usage_stats WHERE model_id = ?')->execute([$oldModel['model_id']])->fetchColumn();
                        if ($used === 0) {
                            catalog_delete_model($mid);
                        } else {
                            db()->prepare('UPDATE models SET enabled = 0 WHERE id = ?')->execute([$mid]);
                        }
                    }
                }
                // Doğrulanmamış/kapanmış eski hazır sağlayıcıları temizle (kullanıcı anahtarı varsa yalnızca devre dışı bırak).
                $presetSlugs = array_column($presets, 'slug');
                $removedProviders = 0;
                foreach (db()->query('SELECT id, slug FROM providers WHERE owner_user_id IS NULL')->fetchAll() as $old) {
                    if (in_array((string)$old['slug'], $presetSlugs, true)) continue;
                    $used = (int) db()->prepare('SELECT COUNT(*) FROM user_provider_keys WHERE provider_id = ?')
                        ->execute([(int)$old['id']])->fetchColumn();
                    if ($used === 0) {
                        catalog_delete_provider((int)$old['id']);
                        $removedProviders++;
                    } else {
                        db()->prepare('UPDATE providers SET enabled = 0 WHERE id = ?')->execute([(int)$old['id']]);
                    }
                }
                flash("Doğrulanmış ücretsiz katalog yüklendi: {$addedProviders} sağlayıcı, {$addedModels} model eklendi; {$removedProviders} eski/kapanmış sağlayıcı temizlendi.");
                go('/admin');
            }
            if ($action === 'save_provider') {
                $id = (int) ($_POST['id'] ?? 0);
                $data = [
                    'slug' => trim((string) ($_POST['slug'] ?? '')),
                    'name' => trim((string) ($_POST['name'] ?? '')),
                    'base_url' => trim((string) ($_POST['base_url'] ?? '')),
                    'auth_header' => trim((string) ($_POST['auth_header'] ?? 'Authorization')),
                    'auth_prefix' => trim((string) ($_POST['auth_prefix'] ?? 'Bearer')),
                    'extra_headers' => trim((string) ($_POST['extra_headers'] ?? '')),
                    'priority' => (int) ($_POST['priority'] ?? 100),
                    'enabled' => isset($_POST['enabled']) ? 1 : 0,
                ];
                catalog_save_provider($data, $id > 0 ? $id : null);
                flash('Sağlayıcı kaydedildi.');
                go('/admin');
            }
            if ($action === 'delete_provider') {
                catalog_delete_provider((int) ($_POST['id'] ?? 0));
                flash('Sağlayıcı silindi.');
                go('/admin');
            }
            if ($action === 'save_model') {
                $id = (int) ($_POST['id'] ?? 0);
                $data = [
                    'provider_id' => (int) ($_POST['provider_id'] ?? 0),
                    'model_id' => trim((string) ($_POST['model_id'] ?? '')),
                    'display_name' => trim((string) ($_POST['display_name'] ?? '')),
                    'context_window' => trim((string) ($_POST['context_window'] ?? '')) === '' ? null : (int) $_POST['context_window'],
                    'supports_stream' => isset($_POST['supports_stream']) ? 1 : 0,
                    'supports_tools' => isset($_POST['supports_tools']) ? 1 : 0,
                    'supports_vision' => isset($_POST['supports_vision']) ? 1 : 0,
                    'quota_hint' => trim((string) ($_POST['quota_hint'] ?? '')),
                    'enabled' => isset($_POST['enabled']) ? 1 : 0,
                ];
                catalog_save_model($data, $id > 0 ? $id : null);
                flash('Model kaydedildi.');
                go('/admin');
            }
            if ($action === 'delete_model') {
                catalog_delete_model((int) ($_POST['id'] ?? 0));
                flash('Model silindi.');
                go('/admin');
            }
        }
        flash('İşlem bulunamadı.');
    } catch (Throwable $e) {
        flash($e->getMessage());
    }
    go($path === '/admin' ? '/admin' : ($path === '/dashboard' ? '/dashboard' : $path));
}

$user = auth_user();
$admin = admin_user();
$isAdminSide = str_starts_with($path, '/admin');
if ($path === '/docs') {
    go('/keys#api-doc');
}

$pages = [
    '/' => ['home', 'Tek API, Tüm Ücretsiz Modeller'],
    '/register' => ['auth', 'Kullanıcı Kaydı'],
    '/login' => ['auth', 'Kullanıcı Girişi'],
    '/admin/login' => ['auth', 'Yönetici Girişi'],
    '/dashboard' => ['dashboard', 'Kontrol Paneli'],
    '/keys' => ['keys', 'Anahtarlar'],
    '/providers' => ['providers', 'Sağlayıcılar'],
    '/profile' => ['profile', 'Profil'],
    '/admin' => ['admin', 'Katalog Yönetimi'],
];
if (!isset($pages[$path])) {
    http_response_code(404);
    $page = 'home';
    $title = 'Sayfa Bulunamadı';
    flash('Aradığınız sayfa bulunamadı.');
} else {
    [$page, $title] = $pages[$path];
    if (in_array($path, ['/register', '/login'], true) && $user !== null) go('/dashboard');
    if ($path === '/admin/login' && $admin !== null) go('/admin');
    if (in_array($path, ['/dashboard', '/keys', '/providers', '/profile'], true)) require_login();
    if ($path === '/admin') require_admin();
}

$errors = $_SESSION['form_errors'] ?? [];
unset($_SESSION['form_errors']);
$newApiKey = (string) ($_SESSION['new_api_key'] ?? '');
unset($_SESSION['new_api_key']);
$new_api_key = $newApiKey;

require __DIR__ . '/views/layout.php';
