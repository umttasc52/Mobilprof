<?php
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';

function make_slug(string $name): string
{
    $s = mb_strtolower(trim($name), 'UTF-8');
    $s = strtr($s, ['ı' => 'i', 'ğ' => 'g', 'ü' => 'u', 'ş' => 's', 'ö' => 'o', 'ç' => 'c']);
    $s = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s) ?: $s;
    $s = preg_replace('/[^a-z0-9]+/', '-', strtolower($s));
    return trim((string)$s, '-') ?: 'uygulama';
}

if (!is_logged_in()) {
    header('Location: ./');
    exit;
}

mobilprof_load_config();
$pdo = db();

// Database schema is provisioned by versioned SQL migrations, not by page requests.
$error = '';
$message = '';
$edit = null;
$newlyUploadedIcon = null;
$sectionLabels = ['basic' => 'Temel bilgiler', 'admob' => 'Reklam ayarları', 'policy' => 'Politikalar', 'info' => 'Uygulama / oyun bilgileri'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if (($_POST['action'] ?? '') === 'logout') {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        header('Location: ./');
        exit;
    }

    try {
        $action = isset($_POST['save_section']) ? 'save_section' : ($_POST['action'] ?? '');

        if ($action === 'generate_api_key' || $action === 'revoke_api_key') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id < 1) {
                throw new RuntimeException('Uygulama kaydı bulunamadı.');
            }
            $st = $pdo->prepare('SELECT slug FROM apps WHERE id=?');
            $st->execute([$id]);
            $slug = (string)$st->fetchColumn();
            if ($slug === '') {
                throw new RuntimeException('Uygulama kaydı bulunamadı.');
            }

            $pdo->beginTransaction();
            $st = $pdo->prepare('UPDATE app_api_credentials SET is_active=0,revoked_at=NOW() WHERE app_slug=? AND is_active=1 AND revoked_at IS NULL');
            $st->execute([$slug]);
            if ($action === 'generate_api_key') {
                $rawKey = bin2hex(random_bytes(32));
                $keyHash = hash('sha256', $rawKey);
                $prefix = substr($rawKey, 0, 12);
                $st = $pdo->prepare('INSERT INTO app_api_credentials(app_slug,public_key,key_prefix,is_active,created_at,revoked_at) VALUES(?,?,?,1,NOW(),NULL)');
                $st->execute([$slug, $keyHash, $prefix]);
                $_SESSION['new_api_key'] = ['app_id' => $id, 'key' => $rawKey];
            } else {
                unset($_SESSION['new_api_key']);
            }
            $pdo->commit();
            header('Location: apps.php?edit=' . $id . '&api_key_action=' . $action);
            exit;
        }

        if ($action === 'save_section') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id < 1) {
                throw new RuntimeException('Önce temel bilgileri kaydedip uygulamayı oluşturun.');
            }
            $st = $pdo->prepare('SELECT slug FROM apps WHERE id=?');
            $st->execute([$id]);
            $slug = (string)$st->fetchColumn();
            if ($slug === '') {
                throw new RuntimeException('Uygulama kaydı bulunamadı.');
            }
            $section = (string)($_POST['save_section'] ?? '');

            if ($section === 'basic') {
                $name = trim((string)($_POST['app_name'] ?? ''));
                $package = trim((string)($_POST['package_name'] ?? ''));
                $version = trim((string)($_POST['version_name'] ?? ''));
                $versionCode = (int)($_POST['version_code'] ?? 0);
                $email = trim((string)($_POST['email'] ?? ''));
                $play = trim((string)($_POST['play_store_url'] ?? ''));
                if ($name === '' || !preg_match('/^[A-Za-z][A-Za-z0-9_]*(\.[A-Za-z][A-Za-z0-9_]*)+$/', $package) || $version === '' || $versionCode < 1 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    throw new RuntimeException('Temel bilgileri kontrol edin.');
                }
                if ($play !== '' && (!filter_var($play, FILTER_VALIDATE_URL) || strtolower((string)parse_url($play, PHP_URL_SCHEME)) !== 'https' || strtolower((string)parse_url($play, PHP_URL_HOST)) !== 'play.google.com')) {
                    throw new RuntimeException('Google Play bağlantısı geçersiz.');
                }
                $st = $pdo->prepare('UPDATE apps SET app_name=?,package_name=?,version_name=?,version_code=?,email=?,play_store_url=? WHERE id=?');
                $st->execute([$name, $package, $version, $versionCode, $email, $play ?: null, $id]);
                $st = $pdo->prepare('UPDATE pages SET app_name=?,email=? WHERE slug=?');
                $st->execute([$name, $email, $slug]);
                if (!empty($_FILES['icon']['name'])) {
                    if ($_FILES['icon']['error'] !== UPLOAD_ERR_OK || $_FILES['icon']['size'] > 3 * 1024 * 1024) {
                        throw new RuntimeException('İkon yüklenemedi. Maksimum boyut 3 MB.');
                    }
                    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES['icon']['tmp_name']);
                    $ext = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];
                    if (!isset($ext[$mime])) {
                        throw new RuntimeException('İkon PNG, JPG veya WebP olmalıdır.');
                    }
                    $dir = dirname(__DIR__) . '/applications/' . $slug;
                    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
                        throw new RuntimeException('İkon klasörü oluşturulamadı.');
                    }
                    $filename = 'icon-' . bin2hex(random_bytes(6)) . '.' . $ext[$mime];
                    if (!move_uploaded_file($_FILES['icon']['tmp_name'], $dir . '/' . $filename)) {
                        throw new RuntimeException('İkon kaydedilemedi.');
                    }
                    $st = $pdo->prepare('UPDATE apps SET icon_path=? WHERE id=?');
                    $st->execute(['/applications/' . $slug . '/' . $filename, $id]);
                }
            } elseif ($section === 'admob') {
                $values = [];
                foreach (['admob_app_id', 'admob_banner_id', 'admob_interstitial_id', 'admob_rewarded_id', 'admob_native_id', 'admob_app_open_id'] as $key) {
                    $values[$key] = trim((string)($_POST[$key] ?? ''));
                }
                if ($values['admob_app_id'] !== '' && !preg_match('/^ca-app-pub-[0-9]{16}~[0-9]{10}$/', $values['admob_app_id'])) {
                    throw new RuntimeException('AdMob uygulama kimliği biçimi geçersiz.');
                }
                foreach (array_slice($values, 1) as $value) {
                    if ($value !== '' && !preg_match('/^ca-app-pub-[0-9]{16}\/[0-9]{10}$/', $value)) {
                        throw new RuntimeException('AdMob reklam birimi kimliği biçimi geçersiz.');
                    }
                }
                $st = $pdo->prepare('UPDATE apps SET admob_app_id=?,admob_banner_id=?,admob_interstitial_id=?,admob_rewarded_id=?,admob_native_id=?,admob_app_open_id=? WHERE id=?');
                $st->execute([...array_values($values), $id]);
            } elseif ($section === 'policy') {
                $st = $pdo->prepare('SELECT app_name,email FROM apps WHERE id=?');
                $st->execute([$id]);
                $meta = $st->fetch(PDO::FETCH_ASSOC);
                $name = (string)$meta['app_name'];
                $email = (string)$meta['email'];
                foreach (['privacy' => 'privacy_body', 'terms' => 'terms_body'] as $type => $field) {
                    $body = trim((string)($_POST[$field] ?? ''));
                    $st = $pdo->prepare('SELECT id FROM pages WHERE page_type=? AND slug=? LIMIT 1');
                    $st->execute([$type, $slug]);
                    $pageId = (int)($st->fetchColumn() ?: 0);
                    if ($body === '') {
                        if ($pageId) {
                            $st = $pdo->prepare('DELETE FROM pages WHERE id=?');
                            $st->execute([$pageId]);
                        }
                    } elseif ($pageId) {
                        $st = $pdo->prepare('UPDATE pages SET app_name=?,email=?,body=? WHERE id=?');
                        $st->execute([$name, $email, $body, $pageId]);
                    } else {
                        $st = $pdo->prepare('INSERT INTO pages(app_name,slug,page_type,email,body) VALUES(?,?,?,?,?)');
                        $st->execute([$name, $slug, $type, $email, $body]);
                    }
                }
            } elseif ($section === 'info') {
                $keys = $_POST['info_key'] ?? [];
                $values = $_POST['info_value'] ?? [];
                if (!is_array($keys) || !is_array($values)) {
                    throw new RuntimeException('Bilgi alanları geçersiz.');
                }
                $pairCount = max(count($keys), count($values));
                if ($pairCount > 50) {
                    throw new RuntimeException('En fazla 50 özel bilgi alanı ekleyebilirsiniz.');
                }
                $pairs = [];
                for ($i = 0; $i < $pairCount; $i++) {
                    $key = trim((string)($keys[$i] ?? ''));
                    $value = trim((string)($values[$i] ?? ''));
                    if ($key === '' && $value === '') {
                        continue;
                    }
                    if ($key === '') {
                        throw new RuntimeException('Bilgi anahtarı boş olamaz.');
                    }
                    if (!preg_match('/^[A-Za-z][A-Za-z0-9_.-]{0,63}$/', $key)) {
                        throw new RuntimeException('Bilgi anahtarı harf ile başlamalı; harf, rakam, nokta, tire veya alt çizgi içermeli (en fazla 64 karakter).');
                    }
                    $key = strtolower($key);
                    if (isset($pairs[$key])) {
                        throw new RuntimeException('Aynı bilgi anahtarı birden fazla kez kullanılamaz: ' . $key);
                    }
                    if ((function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value)) > 2000) {
                        throw new RuntimeException('Bilgi değeri en fazla 2000 karakter olabilir: ' . $key);
                    }
                    $pairs[$key] = $value;
                }
                $pdo->beginTransaction();
                try {
                    $st = $pdo->prepare('DELETE FROM app_info WHERE app_slug=?');
                    $st->execute([$slug]);
                    if ($pairs) {
                        $st = $pdo->prepare('INSERT INTO app_info(app_slug,info_key,info_value) VALUES(?,?,?)');
                        foreach ($pairs as $key => $value) {
                            $st->execute([$slug, $key, $value]);
                        }
                    }
                    $pdo->commit();
                } catch (Throwable $infoError) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    if (mobilprof_is_missing_table($infoError)) {
                        throw new RuntimeException('Bilgi tablosu bulunamadı. Lütfen database/migrations/20261227_app_info.sql dosyasını uygulayın.');
                    }
                    throw $infoError;
                }
            } else {
                throw new RuntimeException('Kaydedilecek bölüm geçersiz.');
            }
            header('Location: apps.php?edit=' . $id . '&section_saved=' . $section);
            exit;
        }

        if ($action === 'save') {
            $id = (int)($_POST['id'] ?? 0);
            $name = trim((string)($_POST['app_name'] ?? ''));
            $package = trim((string)($_POST['package_name'] ?? ''));
            $version = trim((string)($_POST['version_name'] ?? '1.0.0'));
            $versionCode = (int)($_POST['version_code'] ?? 1);
            $email = trim((string)($_POST['email'] ?? ''));
            $playStoreUrl = trim((string)($_POST['play_store_url'] ?? ''));
            $admobAppId = trim((string)($_POST['admob_app_id'] ?? ''));
            $admobBannerId = trim((string)($_POST['admob_banner_id'] ?? ''));
            $admobInterstitialId = trim((string)($_POST['admob_interstitial_id'] ?? ''));
            $admobRewardedId = trim((string)($_POST['admob_rewarded_id'] ?? ''));
            $admobNativeId = trim((string)($_POST['admob_native_id'] ?? ''));
            $admobAppOpenId = trim((string)($_POST['admob_app_open_id'] ?? ''));
            $privacy = trim((string)($_POST['privacy_body'] ?? ''));
            $terms = trim((string)($_POST['terms_body'] ?? ''));

            if ($name === '') {
                throw new RuntimeException('Uygulama adı zorunludur.');
            }
            if (!preg_match('/^[A-Za-z][A-Za-z0-9_]*(\.[A-Za-z][A-Za-z0-9_]*)+$/', $package)) {
                throw new RuntimeException('Geçerli bir Android paket adı girin.');
            }
            if ($version === '' || $versionCode < 1 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Sürüm veya e-posta bilgilerini kontrol edin.');
            }
            if ($playStoreUrl !== '' && (!filter_var($playStoreUrl, FILTER_VALIDATE_URL) || strtolower((string)parse_url($playStoreUrl, PHP_URL_SCHEME)) !== 'https' || strtolower((string)parse_url($playStoreUrl, PHP_URL_HOST)) !== 'play.google.com')) {
                throw new RuntimeException('Google Play bağlantısı https://play.google.com adresinden olmalıdır.');
            }
            if ($admobAppId !== '' && !preg_match('/^ca-app-pub-[0-9]{16}~[0-9]{10}$/', $admobAppId)) {
                throw new RuntimeException('AdMob uygulama kimliği biçimi geçersiz.');
            }
            foreach ([$admobBannerId, $admobInterstitialId, $admobRewardedId, $admobNativeId, $admobAppOpenId] as $admobValue) {
                if ($admobValue !== '' && !preg_match('/^ca-app-pub-[0-9]{16}\/[0-9]{10}$/', $admobValue)) {
                    throw new RuntimeException('AdMob reklam birimi kimliği biçimi geçersiz.');
                }
            }

            $oldSlug = '';
            $oldIcon = '';
            if ($id > 0) {
                $st = $pdo->prepare('SELECT slug,icon_path FROM apps WHERE id=?');
                $st->execute([$id]);
                $oldRow = $st->fetch(PDO::FETCH_ASSOC);
                $oldSlug = (string)($oldRow['slug'] ?? '');
                $oldIcon = (string)($oldRow['icon_path'] ?? '');
                if ($oldSlug === '') {
                    throw new RuntimeException('Uygulama kaydı bulunamadı.');
                }
            }
            $baseSlug = make_slug($name);
            $slug = $oldSlug !== '' ? $oldSlug : $baseSlug;
            $n = 2;
            // Slugs are permanent API identifiers. Renaming an app must not break installed clients.
            if ($oldSlug === '') {
                while (true) {
                    $st = $pdo->prepare('SELECT id FROM apps WHERE slug=? AND id<>? LIMIT 1');
                    $st->execute([$slug, $id]);
                    if (!$st->fetchColumn()) {
                        break;
                    }
                    $slug = $baseSlug . '-' . $n++;
                }
            }

            $iconPath = null;
            if (!empty($_FILES['icon']['name'])) {
                if ($_FILES['icon']['error'] !== UPLOAD_ERR_OK || $_FILES['icon']['size'] > 3 * 1024 * 1024) {
                    throw new RuntimeException('İkon yüklenemedi. Maksimum boyut 3 MB.');
                }
                $mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES['icon']['tmp_name']);
                $ext = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];
                if (!isset($ext[$mime])) {
                    throw new RuntimeException('İkon PNG, JPG veya WebP olmalıdır.');
                }
                $dir = dirname(__DIR__) . '/applications/' . $slug;
                if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
                    throw new RuntimeException('İkon klasörü oluşturulamadı.');
                }
                $filename = 'icon-' . bin2hex(random_bytes(6)) . '.' . $ext[$mime];
                if (!move_uploaded_file($_FILES['icon']['tmp_name'], $dir . '/' . $filename)) {
                    throw new RuntimeException('İkon kaydedilemedi.');
                }
                $iconPath = '/applications/' . $slug . '/' . $filename;
                $newlyUploadedIcon = dirname(__DIR__) . $iconPath;
            }

            $newDir = dirname(__DIR__) . '/applications/' . $slug;
            if (!is_dir($newDir) && !mkdir($newDir, 0755, true) && !is_dir($newDir)) {
                throw new RuntimeException('Uygulama klasörü oluşturulamadı.');
            }
            if ($iconPath === null && $oldIcon !== '' && strpos($oldIcon, '/applications/') !== 0) {
                $oldFile = dirname(__DIR__) . $oldIcon;
                $oldExt = strtolower(pathinfo($oldFile, PATHINFO_EXTENSION));
                if (is_file($oldFile) && in_array($oldExt, ['png', 'jpg', 'webp'], true)) {
                    if (!copy($oldFile, $newDir . '/icon.' . $oldExt)) {
                        throw new RuntimeException('Mevcut ikon yeni klasöre kopyalanamadı.');
                    }
                    $iconPath = '/applications/' . $slug . '/icon.' . $oldExt;
                }
            }

            $pdo->beginTransaction();
            if ($id > 0) {
                $st = $pdo->prepare('UPDATE apps SET app_name=?,slug=?,package_name=?,version_name=?,version_code=?,email=?,play_store_url=?,admob_app_id=?,admob_banner_id=?,admob_interstitial_id=?,admob_rewarded_id=?,admob_native_id=?,admob_app_open_id=?' . ($iconPath !== null ? ',icon_path=?' : '') . ' WHERE id=?');
                $params = [$name, $slug, $package, $version, $versionCode, $email, $playStoreUrl ?: null, $admobAppId ?: null, $admobBannerId ?: null, $admobInterstitialId ?: null, $admobRewardedId ?: null, $admobNativeId ?: null, $admobAppOpenId ?: null];
                if ($iconPath !== null) {
                    $params[] = $iconPath;
                }
                $params[] = $id;
                $st->execute($params);
            } else {
                $st = $pdo->prepare('INSERT INTO apps(app_name,slug,package_name,version_name,version_code,email,icon_path,play_store_url,admob_app_id,admob_banner_id,admob_interstitial_id,admob_rewarded_id,admob_native_id,admob_app_open_id) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
                $st->execute([$name, $slug, $package, $version, $versionCode, $email, $iconPath, $playStoreUrl ?: null, $admobAppId ?: null, $admobBannerId ?: null, $admobInterstitialId ?: null, $admobRewardedId ?: null, $admobNativeId ?: null, $admobAppOpenId ?: null]);
                $id = (int)$pdo->lastInsertId();
            }

            foreach (['privacy' => $privacy, 'terms' => $terms] as $type => $body) {
                $st = $pdo->prepare('SELECT id FROM pages WHERE page_type=? AND slug=? LIMIT 1');
                $st->execute([$type, $slug]);
                $pageId = (int)($st->fetchColumn() ?: 0);
                if ($body === '') {
                    if ($pageId) {
                        $st = $pdo->prepare('DELETE FROM pages WHERE id=?');
                        $st->execute([$pageId]);
                    }
                    continue;
                }
                if ($pageId) {
                    $st = $pdo->prepare('UPDATE pages SET app_name=?,email=?,body=? WHERE id=?');
                    $st->execute([$name, $email, $body, $pageId]);
                } else {
                    $st = $pdo->prepare('INSERT INTO pages(app_name,slug,page_type,email,body) VALUES(?,?,?,?,?)');
                    $st->execute([$name, $slug, $type, $email, $body]);
                }
            }

            $st = $pdo->prepare('SELECT app_name,slug,package_name,version_name,version_code,email,icon_path,play_store_url,admob_app_id,admob_banner_id,admob_interstitial_id,admob_rewarded_id,admob_native_id,admob_app_open_id,created_at,updated_at FROM apps WHERE id=?');
            $st->execute([$id]);
            $appData = $st->fetch(PDO::FETCH_ASSOC);
            $appData['info'] = mobilprof_info($pdo, $slug);
            $dataDir = $newDir . '/data';
            if (!is_dir($dataDir) && !mkdir($dataDir, 0755, true) && !is_dir($dataDir)) {
                throw new RuntimeException('Uygulama veri klasörü oluşturulamadı.');
            }
            $json = json_encode(['app' => $appData, 'links' => ['info' => '/app/' . $slug, 'json' => '/app/' . $slug . '.json', 'api' => '/api/v1/apps/' . $slug, 'privacy' => '/privacy/' . $slug, 'terms' => '/terms/' . $slug]], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($json === false || file_put_contents($dataDir . '/app.json', $json, LOCK_EX) === false) {
                throw new RuntimeException('Uygulama JSON dosyası yazılamadı.');
            }
            foreach (['privacy' => $privacy, 'terms' => $terms] as $type => $body) {
                $st = $pdo->prepare('SELECT body FROM pages WHERE page_type=? AND slug=? LIMIT 1');
                $st->execute([$type, $slug]);
                $stored = $st->fetchColumn();
                if ($stored !== false) {
                    $body = (string)$stored;
                }
                if ($body !== '') {
                    if (file_put_contents($dataDir . '/' . $type . '.txt', $body, LOCK_EX) === false) {
                        throw new RuntimeException('Politika dosyası yazılamadı.');
                    }
                } else {
                    @unlink($dataDir . '/' . $type . '.txt');
                }
            }
            $pdo->commit();

            if ($oldIcon !== '' && $iconPath !== null && $oldIcon !== $iconPath && strpos($oldIcon, '/applications/') === 0) {
                $oldFile = dirname(__DIR__) . $oldIcon;
                if (is_file($oldFile)) {
                    @unlink($oldFile);
                }
            }
            $newlyUploadedIcon = null;
            header('Location: apps.php?saved=1');
            exit;
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $st = $pdo->prepare('SELECT slug FROM apps WHERE id=?');
            $st->execute([$id]);
            $slug = (string)$st->fetchColumn();
            if ($slug !== '') {
                $pdo->beginTransaction();
                $st = $pdo->prepare('DELETE FROM pages WHERE slug=?');
                $st->execute([$slug]);
                $st = $pdo->prepare('DELETE FROM app_errors WHERE app_slug=?');
                $st->execute([$slug]);
                $st = $pdo->prepare('DELETE FROM app_api_credentials WHERE app_slug=?');
                $st->execute([$slug]);
                try {
                    $st = $pdo->prepare('DELETE FROM app_info WHERE app_slug=?');
                    $st->execute([$slug]);
                } catch (Throwable $infoError) {
                    if (!mobilprof_is_missing_table($infoError)) {
                        throw $infoError;
                    }
                }
                $st = $pdo->prepare('DELETE FROM api_rate_limits WHERE app_slug=?');
                $st->execute([$slug]);
                $st = $pdo->prepare('DELETE FROM apps WHERE id=?');
                $st->execute([$id]);
                $pdo->commit();

                $folder = dirname(__DIR__) . '/applications/' . $slug;
                if (is_dir($folder)) {
                    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
                    foreach ($it as $file) {
                        $file->isDir() ? @rmdir($file->getPathname()) : @unlink($file->getPathname());
                    }
                    @rmdir($folder);
                }
            }
            header('Location: apps.php?deleted=1');
            exit;
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($newlyUploadedIcon !== null && is_file($newlyUploadedIcon)) {
            @unlink($newlyUploadedIcon);
        }
        $error = $e instanceof PDOException && (string)$e->getCode() === '23000'
            ? 'Bu paket adı zaten kullanılıyor.'
            : $e->getMessage();
    }
}

if (isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM apps WHERE id=?');
    $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch() ?: null;
    if ($edit) {
        foreach (['privacy', 'terms'] as $type) {
            $st = $pdo->prepare('SELECT body FROM pages WHERE page_type=? AND slug=? LIMIT 1');
            $st->execute([$type, $edit['slug']]);
            $edit[$type . '_body'] = (string)($st->fetchColumn() ?: '');
        }
        $edit['info'] = mobilprof_info($pdo, (string)$edit['slug']);
    }
}
$apps = $pdo->query('SELECT * FROM apps ORDER BY updated_at DESC')->fetchAll();

$shownApiKey = '';
if ($edit) {
    $st = $pdo->prepare('SELECT key_prefix,created_at FROM app_api_credentials WHERE app_slug=? AND is_active=1 AND revoked_at IS NULL ORDER BY id DESC LIMIT 1');
    $st->execute([(string)$edit['slug']]);
    $edit['api_key_status'] = $st->fetch(PDO::FETCH_ASSOC) ?: null;
    if (isset($_SESSION['new_api_key']) && (int)$_SESSION['new_api_key']['app_id'] === (int)$edit['id']) {
        $shownApiKey = (string)$_SESSION['new_api_key']['key'];
        unset($_SESSION['new_api_key']);
    }
}

if (isset($_GET['api_key_action'])) {
    $message = $_GET['api_key_action'] === 'generate_api_key'
        ? 'Yeni API anahtarı oluşturuldu. Anahtar yalnızca bu ekranda bir kez gösterilir.'
        : 'API anahtarı iptal edildi.';
}
if (isset($_GET['saved'])) {
    $message = 'Uygulama kaydedildi.';
}
if (isset($_GET['section_saved'])) {
    $savedSection = (string)$_GET['section_saved'];
    $message = 'Bölüm kaydedildi: ' . ($sectionLabels[$savedSection] ?? $savedSection);
}
if (isset($_GET['deleted'])) {
    $message = 'Uygulama ve ilişkili politika kayıtları silindi.';
}

$view = (string)($_GET['view'] ?? ($edit ? 'add' : 'list'));
$showEditor = $view === 'add' || $edit !== null;
$base = MOBILPROF_BASE_URL;
$infoRows = [];
foreach (($edit['info'] ?? []) as $infoKey => $infoValue) {
    $infoRows[] = [(string)$infoKey, (string)$infoValue];
}
if (!$infoRows) {
    $infoRows = [['', '']];
}
?><!doctype html>
<html lang="tr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex,nofollow">
  <meta name="theme-color" content="#060913">
  <title>Uygulama Yönetimi | MobilProf</title>
  <link rel="stylesheet" href="<?= h(admin_asset('assets/admin.css')) ?>">
</head>
<body>
<div class="layout">
  <?php require __DIR__ . '/partials/sidebar.php'; ?>
  <main class="main">
    <?php $topbarTitle = $showEditor ? ($edit ? 'Uygulamayı düzenle' : 'Yeni uygulama') : 'Uygulamalar'; require __DIR__ . '/partials/topbar.php'; ?>
    <div class="content">
      <?php if ($error !== ''): ?>
        <div class="notice err"><?= h($error) ?></div>
      <?php elseif ($message !== ''): ?>
        <div class="notice"><?= h($message) ?></div>
      <?php endif; ?>

      <?php if (!$showEditor): ?>
        <section class="apps-dashboard">
          <div class="page-heading">
            <div>
              <span class="page-eyebrow">Uygulama yönetimi</span>
              <h1>Uygulamalar</h1>
              <p>Kayıtlı uygulamalarınızı yönetin, bilgilerini düzenleyin ve hata kayıtlarını izleyin.</p>
            </div>
            <a class="btn btn-primary" href="apps.php?view=add"><span aria-hidden="true">＋</span> Yeni uygulama ekle</a>
          </div>

          <?php if (!$apps): ?>
            <div class="empty-state apps-empty">
              <span class="empty-mark" aria-hidden="true">＋</span>
              <h2>Henüz uygulama eklenmedi</h2>
              <p>İlk uygulamanızı ekleyin; bilgi sayfası, JSON linki ve API adresi otomatik olarak oluşsun.</p>
              <a class="btn btn-primary" href="apps.php?view=add">İlk uygulamayı ekle</a>
            </div>
          <?php else: ?>
            <div class="apps-toolbar">
              <div class="apps-toolbar-info"><span class="count-badge" id="appListCount"><?= count($apps) ?></span><span>uygulama listeleniyor</span></div>
              <label class="search-box">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input type="search" id="appSearch" class="apps-search" placeholder="Ad, paket veya slug ara..." aria-label="Uygulama ara" autocomplete="off">
              </label>
            </div>
            <div class="apps-card-list" id="appsCardList">
              <?php foreach ($apps as $a): ?>
                <article class="app-card" data-search="<?= h(mb_strtolower((string)$a['app_name'] . ' ' . (string)$a['package_name'] . ' ' . (string)$a['slug'], 'UTF-8')) ?>">
                  <div class="app-card-top">
                    <?php if (!empty($a['icon_path'])): ?>
                      <img class="app-card-icon" src="<?= h((string)$a['icon_path']) ?>" alt="">
                    <?php else: ?>
                      <span class="app-card-icon app-card-fallback" aria-hidden="true"><?= h(admin_initial((string)$a['app_name'])) ?></span>
                    <?php endif; ?>
                    <div class="app-card-title">
                      <h3><?= h((string)$a['app_name']) ?></h3>
                      <span class="app-card-slug"><?= h((string)$a['slug']) ?></span>
                    </div>
                    <span class="app-card-version">v<?= h((string)$a['version_name']) ?></span>
                  </div>
                  <div class="app-card-meta">
                    <div><span>Paket adı</span><code><?= h((string)$a['package_name']) ?></code></div>
                    <div><span>Güncelleme</span><strong><?= h((string)$a['updated_at']) ?></strong></div>
                  </div>
                  <div class="app-card-actions">
                    <a class="app-edit-btn" href="?edit=<?= (int)$a['id'] ?>"><span aria-hidden="true">✎</span> Düzenle</a>
                    <a class="app-error-btn" href="error.php?app=<?= rawurlencode((string)$a['slug']) ?>">Hata kayıtları</a>
                  </div>
                </article>
              <?php endforeach; ?>
            </div>
            <div class="empty-state apps-empty" id="appsNoResults" hidden>
              <span class="empty-mark" aria-hidden="true">?</span>
              <h2>Sonuç bulunamadı</h2>
              <p>Arama terimine uyan uygulama yok. Farklı bir ad, paket veya slug deneyin.</p>
            </div>
          <?php endif; ?>
        </section>
      <?php endif; ?>

      <?php if ($showEditor): ?>
        <section class="editor-page">
          <div class="editor-top">
            <a class="back-link" href="apps.php"><span aria-hidden="true">←</span> Uygulama listesine dön</a>
            <div class="editor-heading">
              <div>
                <span class="page-eyebrow"><?= $edit ? 'Uygulama düzenle' : 'Yeni kayıt' ?></span>
                <h1><?= $edit ? 'Uygulamayı düzenle' : 'Yeni uygulama oluştur' ?></h1>
                <p><?= $edit ? 'Bilgileri bölüm bölüm güncelleyin; değişiklikler yayına anında yansır.' : 'Temel bilgileri doldurup uygulamayı oluşturun; ardından diğer bölümleri düzenleyebilirsiniz.' ?></p>
              </div>
              <?php if ($edit): ?>
                <div class="editor-app-chip">
                  <?php if (!empty($edit['icon_path'])): ?>
                    <img src="<?= h((string)$edit['icon_path']) ?>" alt="">
                  <?php else: ?>
                    <span aria-hidden="true"><?= h(admin_initial((string)$edit['app_name'])) ?></span>
                  <?php endif; ?>
                  <span class="editor-app-chip-text"><strong><?= h((string)$edit['app_name']) ?></strong><small><?= h((string)$edit['slug']) ?></small></span>
                </div>
              <?php endif; ?>
            </div>
          </div>

          <div class="editor-layout">
            <div class="editor-form panel">
              <form method="post" enctype="multipart/form-data" class="app-editor-form">
                <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= h((string)($edit['id'] ?? '')) ?>">

                <details class="editor-section" open>
                  <summary>
                    <span class="section-summary"><span class="section-number">01</span><span><strong>Temel bilgiler</strong><small>Uygulamanın adı, Android kimliği ve sürüm bilgileri.</small></span></span>
                    <span class="section-state">Zorunlu</span>
                    <span class="summary-chevron" aria-hidden="true">+</span>
                  </summary>
                  <div class="editor-section-body">
                    <div class="grid">
                      <div class="field">
                        <label for="app_name">Uygulama adı</label>
                        <input id="app_name" name="app_name" required maxlength="160" placeholder="Örnek Uygulama" value="<?= h((string)($edit['app_name'] ?? '')) ?>">
                        <small>Panelde ve uygulama bilgilerinde görünecek ad.</small>
                      </div>
                      <div class="field">
                        <label for="package_name">Android paket adı</label>
                        <input id="package_name" name="package_name" required placeholder="com.company.ornekuygulama" value="<?= h((string)($edit['package_name'] ?? '')) ?>">
                        <small>Android projesindeki <code>applicationId</code> ile aynı olmalı.</small>
                      </div>
                      <div class="field">
                        <label for="version_name">Sürüm adı</label>
                        <input id="version_name" name="version_name" required placeholder="1.0.0" value="<?= h((string)($edit['version_name'] ?? '1.0.0')) ?>">
                      </div>
                      <div class="field">
                        <label for="version_code">Version code</label>
                        <input id="version_code" type="number" min="1" name="version_code" required value="<?= h((string)($edit['version_code'] ?? 1)) ?>">
                        <small>Her yeni sürümde artırılmalıdır.</small>
                      </div>
                      <div class="field">
                        <label for="email">İletişim e-postası</label>
                        <input id="email" type="email" name="email" required value="<?= h((string)($edit['email'] ?? 'support@mobilprof.store')) ?>">
                      </div>
                      <div class="field">
                        <label for="play_store_url">Google Play Store linki</label>
                        <input id="play_store_url" type="url" name="play_store_url" maxlength="500" placeholder="https://play.google.com/store/apps/details?id=com.company.app" value="<?= h((string)($edit['play_store_url'] ?? '')) ?>">
                        <small>Uygulama yayınlandığında ekleyebilirsin.</small>
                      </div>
                    </div>
                    <div class="field icon-upload-field">
                      <label for="icon">Uygulama ikonu</label>
                      <input id="icon" type="file" name="icon" accept="image/png,image/jpeg,image/webp">
                      <small>İsteğe bağlı. PNG, JPG veya WebP; en fazla 3 MB.</small>
                    </div>
                    <div class="editor-section-actions">
                      <button class="btn" type="submit" name="save_section" value="basic" <?= !$edit ? 'disabled' : '' ?>>Temel bilgileri kaydet</button>
                    </div>
                  </div>
                </details>

                <details class="editor-section">
                  <summary>
                    <span class="section-summary"><span class="section-number">02</span><span><strong>Reklam ayarları · AdMob</strong><small>Uygulama ve reklam birimi kimliklerini yönet.</small></span></span>
                    <span class="section-state">İsteğe bağlı</span>
                    <span class="summary-chevron" aria-hidden="true">+</span>
                  </summary>
                  <div class="editor-section-body">
                    <div class="field">
                      <label for="admob_app_id">AdMob uygulama kimliği</label>
                      <input id="admob_app_id" name="admob_app_id" maxlength="100" placeholder="ca-app-pub-...~..." value="<?= h((string)($edit['admob_app_id'] ?? '')) ?>">
                      <small>Android SDK kimliğidir. Manifest değişikliği ve yeni APK gerektirir.</small>
                    </div>
                    <div class="grid">
                      <div class="field">
                        <label for="admob_banner_id">Banner reklam birimi</label>
                        <input id="admob_banner_id" name="admob_banner_id" maxlength="150" placeholder="ca-app-pub-.../..." value="<?= h((string)($edit['admob_banner_id'] ?? '')) ?>">
                      </div>
                      <div class="field">
                        <label for="admob_interstitial_id">Geçiş reklamı · Interstitial</label>
                        <input id="admob_interstitial_id" name="admob_interstitial_id" maxlength="150" placeholder="ca-app-pub-.../..." value="<?= h((string)($edit['admob_interstitial_id'] ?? '')) ?>">
                      </div>
                      <div class="field">
                        <label for="admob_rewarded_id">Ödüllü reklam · Rewarded</label>
                        <input id="admob_rewarded_id" name="admob_rewarded_id" maxlength="150" placeholder="ca-app-pub-.../..." value="<?= h((string)($edit['admob_rewarded_id'] ?? '')) ?>">
                      </div>
                      <div class="field">
                        <label for="admob_native_id">Yerel reklam · Native</label>
                        <input id="admob_native_id" name="admob_native_id" maxlength="150" placeholder="ca-app-pub-.../..." value="<?= h((string)($edit['admob_native_id'] ?? '')) ?>">
                      </div>
                      <div class="field">
                        <label for="admob_app_open_id">Uygulama açılış reklamı · App Open</label>
                        <input id="admob_app_open_id" name="admob_app_open_id" maxlength="150" placeholder="ca-app-pub-.../..." value="<?= h((string)($edit['admob_app_open_id'] ?? '')) ?>">
                      </div>
                    </div>
                    <div class="editor-section-actions">
                      <button class="btn" type="submit" name="save_section" value="admob" <?= !$edit ? 'disabled' : '' ?>>Reklam ayarlarını kaydet</button>
                    </div>
                  </div>
                </details>

                <details class="editor-section">
                  <summary>
                    <span class="section-summary"><span class="section-number">03</span><span><strong>Gizlilik ve kullanım koşulları</strong><small>Privacy Policy ve Terms of Service metinleri.</small></span></span>
                    <span class="section-state">İsteğe bağlı</span>
                    <span class="summary-chevron" aria-hidden="true">+</span>
                  </summary>
                  <div class="editor-section-body">
                    <div class="field">
                      <label for="privacy_body">Gizlilik politikası · Privacy Policy</label>
                      <textarea id="privacy_body" name="privacy_body" placeholder="Gizlilik politikası metnini buraya yaz..."><?= h((string)($edit['privacy_body'] ?? '')) ?></textarea>
                    </div>
                    <div class="field">
                      <label for="terms_body">Kullanım koşulları · Terms of Service</label>
                      <textarea id="terms_body" name="terms_body" placeholder="Kullanım koşulları metnini buraya yaz..."><?= h((string)($edit['terms_body'] ?? '')) ?></textarea>
                    </div>
                    <div class="editor-section-actions">
                      <button class="btn" type="submit" name="save_section" value="policy" <?= !$edit ? 'disabled' : '' ?>>Politikaları kaydet</button>
                    </div>
                  </div>
                </details>

                <details class="editor-section">
                  <summary>
                    <span class="section-summary"><span class="section-number">04</span><span><strong>Uygulama / oyun bilgileri</strong><small>Uygulama veya oyununuzun okuyacağı özel anahtar-değer bilgileri.</small></span></span>
                    <span class="section-state">JSON + API</span>
                    <span class="summary-chevron" aria-hidden="true">+</span>
                  </summary>
                  <div class="editor-section-body">
                    <p class="info-section-note">Buraya eklediğin bilgiler <code>/app/<?= h((string)($edit['slug'] ?? 'slug')) ?></code> bilgi sayfasında, <code>/app/<?= h((string)($edit['slug'] ?? 'slug')) ?>.json</code> JSON linkinde ve <code>/api/v1/apps/<?= h((string)($edit['slug'] ?? 'slug')) ?></code> cevabındaki <code>info</code> alanında yayınlanır.</p>
                    <div class="app-info-rows" id="appInfoRows">
                      <?php foreach ($infoRows as $infoRow): ?>
                        <div class="app-info-row">
                          <input name="info_key[]" maxlength="64" placeholder="anahtar (örn: min_version)" value="<?= h($infoRow[0]) ?>" aria-label="Bilgi anahtarı">
                          <input name="info_value[]" maxlength="2000" placeholder="değer (örn: 1.2.0)" value="<?= h($infoRow[1]) ?>" aria-label="Bilgi değeri">
                          <button class="delete-app-btn app-info-remove" type="button" aria-label="Bilgi satırını kaldır">Kaldır</button>
                        </div>
                      <?php endforeach; ?>
                    </div>
                    <template id="appInfoRowTemplate">
                      <div class="app-info-row">
                        <input name="info_key[]" maxlength="64" placeholder="anahtar (örn: min_version)" aria-label="Bilgi anahtarı">
                        <input name="info_value[]" maxlength="2000" placeholder="değer (örn: 1.2.0)" aria-label="Bilgi değeri">
                        <button class="delete-app-btn app-info-remove" type="button" aria-label="Bilgi satırını kaldır">Kaldır</button>
                      </div>
                    </template>
                    <button class="btn btn-ghost add-info-btn" type="button" id="addAppInfoRow"><span aria-hidden="true">＋</span> Bilgi ekle</button>
                    <div class="editor-section-actions">
                      <button class="btn" type="submit" name="save_section" value="info" <?= !$edit ? 'disabled' : '' ?>>Bilgileri kaydet</button>
                    </div>
                  </div>
                </details>

                <div class="editor-submit-bar">
                  <div>
                    <strong><?= $edit ? 'Değişiklikleri kaydetmeye hazır' : 'Uygulamayı oluşturmaya hazır' ?></strong>
                    <small>Kaydettiğinde bilgiler bilgi sayfası, JSON linki ve API cevabına işlenir.</small>
                  </div>
                  <div>
                    <a class="btn btn-ghost" href="apps.php">Vazgeç</a>
                    <button class="btn btn-primary" type="submit"><?= $edit ? 'Değişiklikleri kaydet' : 'Uygulamayı oluştur' ?></button>
                  </div>
                </div>
              </form>
            </div>

            <?php if ($edit): ?>
              <aside class="editor-side">
                <section class="side-card app-links-card">
                  <span class="side-icon" aria-hidden="true">↗</span>
                  <h3>Uygulama bağlantıları</h3>
                  <p>Uygulama veya oyununuzda doğrudan kullanabileceğiniz hazır adresler.</p>
                  <?php
                  $appLinks = [
                      'Bilgi sayfası' => $base . '/app/' . $edit['slug'],
                      'JSON linki' => $base . '/app/' . $edit['slug'] . '.json',
                      'API adresi' => $base . '/api/v1/apps/' . $edit['slug'],
                      'Privacy Policy' => $base . '/privacy/' . $edit['slug'],
                      'Terms of Service' => $base . '/terms/' . $edit['slug'],
                  ];
                  ?>
                  <div class="copy-link-list">
                    <?php foreach ($appLinks as $linkLabel => $linkUrl): ?>
                      <div class="copy-link-item">
                        <div class="copy-link-info"><span><?= h($linkLabel) ?></span><code><?= h($linkUrl) ?></code></div>
                        <button class="copy-link-btn" type="button" data-copy="<?= h($linkUrl) ?>" aria-label="<?= h($linkLabel) ?> bağlantısını kopyala">Kopyala</button>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </section>

                <section class="side-card app-api-key-card">
                  <span class="side-icon" aria-hidden="true">⌘</span>
                  <h3>API anahtarı</h3>
                  <p>Hata raporlarını doğrulamak için uygulamaya özel anahtar kullanılır. Ham anahtar yalnızca oluşturulduğunda bir kez gösterilir.</p>
                  <?php if ($shownApiKey !== ''): ?>
                    <div class="new-key-box">
                      <label for="newApiKey">Yeni API anahtarı · şimdi kopyala</label>
                      <input type="text" readonly value="<?= h($shownApiKey) ?>" id="newApiKey">
                      <button class="btn btn-ghost btn-small" type="button" data-copy="<?= h($shownApiKey) ?>">Anahtarı kopyala</button>
                    </div>
                  <?php endif; ?>
                  <?php if (!empty($edit['api_key_status'])): ?>
                    <div class="key-status"><span class="status-dot" aria-hidden="true"></span><span><strong>Aktif:</strong> <code><?= h((string)$edit['api_key_status']['key_prefix']) ?>••••••••</code><small>Oluşturulma: <?= h((string)$edit['api_key_status']['created_at']) ?></small></span></div>
                  <?php else: ?>
                    <p class="key-empty">Henüz aktif API anahtarı yok.</p>
                  <?php endif; ?>
                  <form method="post" class="side-form" onsubmit="return confirm('Mevcut anahtar geçersiz olacak. Yeni anahtar oluşturulsun mu?')">
                    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                    <input type="hidden" name="action" value="generate_api_key">
                    <input type="hidden" name="id" value="<?= (int)$edit['id'] ?>">
                    <button class="btn" type="submit"><?= !empty($edit['api_key_status']) ? 'Anahtarı yenile' : 'API anahtarı oluştur' ?></button>
                  </form>
                  <?php if (!empty($edit['api_key_status'])): ?>
                    <form method="post" class="side-form" onsubmit="return confirm('API anahtarı iptal edilsin mi? Uygulamanın hata raporları anahtar yenilenene kadar reddedilir.')">
                      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                      <input type="hidden" name="action" value="revoke_api_key">
                      <input type="hidden" name="id" value="<?= (int)$edit['id'] ?>">
                      <button class="delete-app-btn delete-app-btn-ghost" type="submit">Anahtarı iptal et</button>
                    </form>
                  <?php endif; ?>
                </section>

                <section class="side-card error-link-card">
                  <span class="side-icon" aria-hidden="true">!</span>
                  <h3>Hata kayıtları</h3>
                  <p>Bu uygulamadan gelen çökmeleri, hataları ve uyarıları görüntüle.</p>
                  <a class="btn btn-ghost" href="error.php?app=<?= rawurlencode((string)$edit['slug']) ?>">Hata kayıtlarını aç</a>
                </section>

                <section class="side-card danger-zone">
                  <span class="side-icon" aria-hidden="true">!</span>
                  <h3>Tehlikeli bölge</h3>
                  <p>Uygulama ve ilişkili kayıtlar kalıcı olarak silinir.</p>
                  <form method="post" onsubmit="return confirm('Bu uygulama ve ilişkili tüm kayıtlar kalıcı olarak silinsin mi? Bu işlem geri alınamaz.')">
                    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$edit['id'] ?>">
                    <button class="delete-app-btn" type="submit">Uygulamayı sil</button>
                  </form>
                </section>
              </aside>
            <?php endif; ?>
          </div>
        </section>
      <?php endif; ?>
    </div>
  </main>
</div>
<script src="<?= h(admin_asset('assets/admin.js')) ?>" defer></script>
</body>
</html>
