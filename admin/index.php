<?php
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';

$error = '';
$message = '';
$fatal = null;
$adminCount = 0;
$appCount = 0;
$errorCount = 0;
$apiKeyCount = 0;
$recentApps = [];

try {
    mobilprof_load_config();
    $pdo = db();
    $adminCount = (int)$pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn();

    if (is_logged_in()) {
        $appCount = (int)$pdo->query('SELECT COUNT(*) FROM apps')->fetchColumn();
        $errorCount = (int)$pdo->query("SELECT COUNT(*) FROM app_errors WHERE level IN ('error','fatal') AND is_read=0")->fetchColumn();
        $apiKeyCount = (int)$pdo->query('SELECT COUNT(DISTINCT app_slug) FROM app_api_credentials WHERE is_active=1 AND revoked_at IS NULL')->fetchColumn();
        $recentApps = $pdo->query('SELECT id,app_name,slug,package_name,version_name,icon_path,updated_at FROM apps ORDER BY updated_at DESC LIMIT 5')->fetchAll(PDO::FETCH_ASSOC);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        $action = $_POST['action'] ?? '';

        if ($action === 'logout' && is_logged_in()) {
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $p = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
            }
            session_destroy();
            header('Location: ./');
            exit;
        }

        if ($action === 'setup' && $adminCount === 0) {
            $username = trim((string)($_POST['username'] ?? ''));
            $password = (string)($_POST['password'] ?? '');
            if (!preg_match('/^[a-zA-Z0-9_.-]{3,80}$/', $username)) {
                $error = 'Kullanıcı adı 3-80 karakter olmalı.';
            } elseif (strlen($password) < 12) {
                $error = 'Şifre en az 12 karakter olmalı.';
            } else {
                $st = $pdo->prepare('INSERT INTO admin_users (username,password_hash) VALUES (?,?)');
                $st->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
                session_regenerate_id(true);
                $_SESSION['admin_id'] = (int)$pdo->lastInsertId();
                header('Location: ./');
                exit;
            }
        } elseif ($action === 'login' && $adminCount > 0) {
            $username = trim((string)($_POST['username'] ?? ''));
            $password = (string)($_POST['password'] ?? '');
            // Enforce a server-side limit so opening a new PHP session cannot reset it.
            $ipHash = hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
            $usernameHash = hash('sha256', strtolower($username));
            $pdo->beginTransaction();
            try {
                $rate = $pdo->prepare("INSERT INTO admin_login_attempts(ip_hash,username_hash,window_started_at,attempt_count)
                    VALUES(?,?,NOW(),0)
                    ON DUPLICATE KEY UPDATE attempt_count=IF(window_started_at<DATE_SUB(NOW(),INTERVAL 15 MINUTE),0,attempt_count),
                    window_started_at=IF(window_started_at<DATE_SUB(NOW(),INTERVAL 15 MINUTE),NOW(),window_started_at)");
                $rate->execute([$ipHash, $usernameHash]);
                $rateCheck = $pdo->prepare('SELECT attempt_count FROM admin_login_attempts WHERE ip_hash=? AND username_hash=? FOR UPDATE');
                $rateCheck->execute([$ipHash, $usernameHash]);
                $attemptCount = (int)$rateCheck->fetchColumn();
                if ($attemptCount < 5) {
                    $increment = $pdo->prepare('UPDATE admin_login_attempts SET attempt_count=attempt_count+1 WHERE ip_hash=? AND username_hash=?');
                    $increment->execute([$ipHash, $usernameHash]);
                }
                $pdo->commit();
            } catch (Throwable $rateError) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $rateError;
            }
            if ($attemptCount >= 5) {
                $error = 'Çok fazla başarısız giriş denemesi. 15 dakika sonra tekrar deneyin.';
            } else {
                $st = $pdo->prepare('SELECT id,password_hash FROM admin_users WHERE username=? LIMIT 1');
                $st->execute([$username]);
                $user = $st->fetch();
                if ($user && password_verify($password, $user['password_hash'])) {
                    $clear = $pdo->prepare('DELETE FROM admin_login_attempts WHERE ip_hash=? AND username_hash=?');
                    $clear->execute([$ipHash, $usernameHash]);
                    session_regenerate_id(true);
                    $_SESSION['admin_id'] = (int)$user['id'];
                    header('Location: ./');
                    exit;
                }
                $error = 'Kullanıcı adı veya şifre hatalı.';
            }
        }
    }
} catch (Throwable $e) {
    http_response_code(500);
    $fatal = 'Veritabanı bağlantısı kurulamadı. Sunucudaki config/database.php ve SQL tablolarını kontrol edin.';
}

$isAuthPage = $fatal !== null || $adminCount === 0 || !is_logged_in();
$isSetup = $fatal === null && $adminCount === 0;
?><!doctype html>
<html lang="tr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex,nofollow">
  <meta name="theme-color" content="#060913">
  <title><?= $isSetup ? 'Yönetici Kaydı' : ($isAuthPage ? 'Yönetici Girişi' : 'Genel Bakış') ?> | MobilProf</title>
  <link rel="stylesheet" href="<?= h(admin_asset('assets/admin.css')) ?>">
</head>
<body<?= $isAuthPage ? ' class="auth-mode"' : '' ?>>
<?php if ($isAuthPage): ?>
<div class="auth-page">
  <aside class="auth-visual">
    <div class="auth-visual-top">
      <a class="logo" href="../" aria-label="MobilProf ana sayfa">
        <span class="logo-mark" aria-hidden="true">M</span>
        <span class="logo-name">Mobil<span>Prof</span></span>
      </a>
      <span class="auth-mode-pill"><span class="status-dot" aria-hidden="true"></span>Yönetim paneli</span>
    </div>
    <div class="auth-visual-copy">
      <span class="auth-kicker">Geliştirici kontrol merkezi</span>
      <h1>Uygulamalarınızı tek panelden yönetin.</h1>
      <p>Bilgi sayfaları, JSON linkleri, AdMob ayarları ve hata kayıtları; hepsi aynı yerde ve tek bakışta.</p>
      <ul class="auth-points">
        <li><span aria-hidden="true">✓</span>Tek link ve JSON bilgi yayını</li>
        <li><span aria-hidden="true">✓</span>Uygulamaya özel API anahtarları</li>
        <li><span aria-hidden="true">✓</span>Hata ve olay kayıtları takibi</li>
        <li><span aria-hidden="true">✓</span>Gizlilik ve kullanım koşulu sayfaları</li>
      </ul>
    </div>
    <div class="auth-visual-foot">
      <span>© <?= date('Y') ?> MobilProf</span>
      <a href="/docs" target="_blank" rel="noopener">API dokümantasyonu <span aria-hidden="true">↗</span></a>
    </div>
  </aside>

  <main class="auth-panel">
    <section class="auth-card">
      <?php if ($fatal !== null): ?>
        <span class="auth-card-icon auth-card-icon-error" aria-hidden="true">!</span>
        <h1>Bağlantı kurulamadı</h1>
        <p>Yönetim paneli veritabanına erişemiyor.</p>
        <div class="notice err"><?= h($fatal) ?></div>
        <a class="btn btn-ghost auth-submit" href="./">Tekrar dene</a>
      <?php elseif ($isSetup): ?>
        <span class="auth-card-icon" aria-hidden="true">✦</span>
        <h1>Yönetici kaydı oluştur</h1>
        <p>MobilProf yönetim panelini kullanmak için ilk yönetici hesabını kaydet. Güvenlik için kayıt yalnızca sistemde henüz yönetici yokken açıktır.</p>
        <?php if ($error !== ''): ?><div class="notice err"><?= h($error) ?></div><?php endif; ?>
        <form method="post" class="auth-form">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="setup">
          <div class="field">
            <label for="setup-username">Kullanıcı adı</label>
            <input id="setup-username" name="username" minlength="3" maxlength="80" autocomplete="username" placeholder="ornek_yonetici" required>
          </div>
          <div class="field">
            <label for="setup-password">Şifre</label>
            <input id="setup-password" type="password" name="password" minlength="12" autocomplete="new-password" placeholder="En az 12 karakter" required>
            <span class="hint">En az 12 karakter kullan.</span>
          </div>
          <button class="btn btn-primary auth-submit" type="submit">Yönetici kaydını oluştur</button>
        </form>
      <?php else: ?>
        <span class="auth-card-icon" aria-hidden="true">→</span>
        <h1>Yönetici girişi</h1>
        <p>Devam etmek için yönetici hesabınla giriş yap.</p>
        <?php if ($error !== ''): ?><div class="notice err"><?= h($error) ?></div><?php endif; ?>
        <form method="post" class="auth-form">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="login">
          <div class="field">
            <label for="login-username">Kullanıcı adı</label>
            <input id="login-username" name="username" autocomplete="username" placeholder="Kullanıcı adın" required autofocus>
          </div>
          <div class="field">
            <label for="login-password">Şifre</label>
            <input id="login-password" type="password" name="password" autocomplete="current-password" placeholder="Şifren" required>
          </div>
          <button class="btn btn-primary auth-submit" type="submit">Giriş yap</button>
        </form>
      <?php endif; ?>
    </section>
    <p class="auth-help">Giriş bilgilerini yalnızca seninle paylaşılan güvenli kanaldan ilet. <a href="/docs" target="_blank" rel="noopener">API rehberi <span aria-hidden="true">↗</span></a></p>
  </main>
</div>
<?php else: ?>
<div class="layout">
  <?php require __DIR__ . '/partials/sidebar.php'; ?>
  <main class="main">
    <?php $topbarTitle = 'Genel Bakış'; require __DIR__ . '/partials/topbar.php'; ?>
    <div class="content" id="dashboard">
      <div class="page-heading">
        <div>
          <span class="page-eyebrow">Kontrol merkezi</span>
          <h1>Genel Bakış</h1>
          <p>MobilProf sistem özeti ve son hareketler.</p>
        </div>
        <a class="btn btn-primary" href="apps.php?view=add"><span aria-hidden="true">＋</span> Yeni uygulama</a>
      </div>

      <?php if ($error !== ''): ?><div class="notice err"><?= h($error) ?></div><?php elseif ($message !== ''): ?><div class="notice"><?= h($message) ?></div><?php endif; ?>

      <div class="stats">
        <a class="stat stat-violet" href="apps.php?view=list">
          <div class="stat-top"><span class="stat-icon" aria-hidden="true">▦</span><span>Kayıtlı uygulama</span></div>
          <div class="stat-value"><?= number_format($appCount) ?></div>
          <div class="stat-note">Uygulama yönetimi <span aria-hidden="true">→</span></div>
        </a>
        <a class="stat stat-rose" href="apps.php?view=list">
          <div class="stat-top"><span class="stat-icon" aria-hidden="true">!</span><span>Okunmamış hata</span></div>
          <div class="stat-value"><?= number_format($errorCount) ?></div>
          <div class="stat-note">Hata ve kritik kayıtlar <span aria-hidden="true">→</span></div>
        </a>
        <a class="stat stat-aqua" href="apps.php?view=list">
          <div class="stat-top"><span class="stat-icon" aria-hidden="true">⌘</span><span>Aktif API anahtarı</span></div>
          <div class="stat-value"><?= number_format($apiKeyCount) ?></div>
          <div class="stat-note">Anahtar tanımlı uygulama <span aria-hidden="true">→</span></div>
        </a>
      </div>

      <section class="panel">
        <div class="panel-head">
          <div>
            <h2>Son güncellenen uygulamalar</h2>
            <p>En son değiştirilen 5 uygulama</p>
          </div>
          <a class="btn btn-ghost btn-small" href="apps.php?view=list">Tümünü gör</a>
        </div>
        <?php if ($recentApps): ?>
          <div class="table-wrap">
            <table>
              <thead><tr><th>Uygulama</th><th>Paket adı</th><th>Sürüm</th><th>Güncelleme</th><th><span class="sr-only">İşlemler</span></th></tr></thead>
              <tbody>
                <?php foreach ($recentApps as $a): ?>
                  <tr>
                    <td>
                      <div class="table-app">
                        <?php if (!empty($a['icon_path'])): ?>
                          <img class="table-app-icon" src="<?= h((string)$a['icon_path']) ?>" alt="">
                        <?php else: ?>
                          <span class="table-app-icon table-app-fallback" aria-hidden="true"><?= h(admin_initial((string)$a['app_name'])) ?></span>
                        <?php endif; ?>
                        <span><strong><?= h((string)$a['app_name']) ?></strong><small><?= h((string)$a['slug']) ?></small></span>
                      </div>
                    </td>
                    <td><code><?= h((string)$a['package_name']) ?></code></td>
                    <td><?= h((string)$a['version_name']) ?></td>
                    <td class="cell-muted"><?= h((string)$a['updated_at']) ?></td>
                    <td class="table-actions">
                      <a href="apps.php?edit=<?= (int)$a['id'] ?>">Düzenle</a>
                      <a href="error.php?app=<?= rawurlencode((string)$a['slug']) ?>">Hatalar</a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <div class="empty-state">
            <span class="empty-mark" aria-hidden="true">＋</span>
            <strong>Henüz uygulama yok</strong>
            <p>İlk uygulamanızı ekleyerek bilgi sayfasını ve tek JSON linkini oluşturun.</p>
            <a class="btn btn-primary btn-small" href="apps.php?view=add">Uygulama ekle</a>
          </div>
        <?php endif; ?>
      </section>

      <footer class="footer">
        <span>© <?= date('Y') ?> MobilProf Yönetim Paneli</span>
        <span class="footer-links">
          <a href="/docs" target="_blank" rel="noopener">API Dokümantasyonu ↗</a>
          <a href="/" target="_blank" rel="noopener">Siteyi görüntüle ↗</a>
        </span>
      </footer>
    </div>
  </main>
</div>
<script src="<?= h(admin_asset('assets/admin.js')) ?>" defer></script>
<?php endif; ?>
</body>
</html>
