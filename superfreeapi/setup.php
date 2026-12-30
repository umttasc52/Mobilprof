<?php
declare(strict_types=1);

// Tek seferlik ilk yönetici kurulum dosyası.
// Başarılı kurulumdan sonra kendisini (ve varsa setup görünümünü) siler.

$configFile = __DIR__ . '/config.php';
if (!is_file($configFile)) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => ['message' => 'config.php eksik. Önce yapılandırmayı tamamlayın.']], JSON_UNESCAPED_UNICODE);
    exit;
}
$config = require $configFile;

require_once __DIR__ . '/private/db.php';
require_once __DIR__ . '/private/http.php';
require_once __DIR__ . '/private/auth.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('superfreeapi_admin_session');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
        'path' => '/',
    ]);
    session_start();
}

try {
    $hasUsers = (int) db()->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'users'")->fetchColumn();
    if ($hasUsers === 0) {
        $schema = file_get_contents(__DIR__ . '/schema.sql');
        if ($schema !== false) {
            foreach (array_filter(array_map('trim', explode(';', $schema))) as $statement) {
                if ($statement !== '') db()->exec($statement);
            }
        }
    }
} catch (Throwable $e) {
    http_response_code(500);
    exit('Veritabanı kurulumu başarısız: ' . h($e->getMessage()));
}

function setup_self_destruct(): bool
{
    $removed = @unlink(__FILE__);
    @unlink(__DIR__ . '/views/setup.php');
    return $removed;
}

if (admin_count() > 0) {
    setup_self_destruct();
    http_response_code(404);
    exit('İlk yönetici kurulumu tamamlanmış.');
}

$error = '';
if (method() === 'POST') {
    try {
        check_csrf();
        $expected = (string)($config['setup_key'] ?? '');
        $given = (string)($_POST['setup_key'] ?? '');
        if ($expected !== '' && !hash_equals($expected, $given)) {
            throw new RuntimeException('Kurulum anahtarı hatalı.');
        }
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $admin = auth_setup_admin($username, $password);
        auth_issue_key((int)$admin['id']);
        $deleted = setup_self_destruct();
        $_SESSION['sf_flash'] = 'İlk yönetici oluşturuldu.'
            . ($deleted ? ' Kurulum dosyası otomatik olarak silindi.' : ' UYARI: setup.php silinemedi, lütfen FTP/cPanel ile manuel silin.');
        go('/admin/login');
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}
?><!doctype html>
<html lang="tr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="theme-color" content="#0b1f2a">
  <title>İlk Yönetici Kurulumu · SuperFreeAPI</title>
  <link rel="stylesheet" href="<?= h(base_path()) ?>/assets/site.css">
</head>
<body>
  <div class="grid-bg" aria-hidden="true"></div>
  <main class="container main">
    <section class="form-card card">
      <span class="eyebrow">Tek seferlik</span>
      <h1 style="font-size:32px">İlk yöneticiyi oluştur</h1>
      <p class="muted small">Bu sayfa yalnızca bir kez çalışır. Yönetici oluşturulduğunda kurulum dosyası otomatik olarak silinir; kullanıcı kaydı ayrı sayfadan yapılır.</p>
      <?php if ($error !== ''): ?><div class="notice" role="alert"><?= h($error) ?></div><?php endif; ?>
      <form method="post">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <label for="setup_key">Kurulum anahtarı (config.php içindeki setup_key)</label>
        <input id="setup_key" name="setup_key" type="password" required autocomplete="off">
        <label for="username">Yönetici kullanıcı adı</label>
        <input id="username" name="username" type="text" required minlength="3" maxlength="60" autocomplete="username">
        <label for="password">Yönetici parolası</label>
        <input id="password" name="password" type="password" required minlength="12" autocomplete="new-password" placeholder="En az 12 karakter">
        <div class="form-actions">
          <button type="submit" class="btn">Yöneticiyi oluştur</button>
        </div>
      </form>
    </section>
  </main>
</body>
</html>
