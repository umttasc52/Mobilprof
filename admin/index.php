<?php
declare(strict_types=1);
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off','httponly'=>true,'samesite'=>'Strict']);
    session_start();
}
require_once dirname(__DIR__, 2) . '/config/database.php';

function h(string $v): string { return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function verify_csrf(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419); exit('Oturum doğrulaması başarısız. Sayfayı yenileyin.');
    }
}
function logged_in(): bool { return isset($_SESSION['admin_id']); }

$error = ''; $message = ''; $fatal = null; $adminCount = 0;
$appCount = 0; $errorCount = 0; $apiKeyCount = 0; $recentApps = [];
try {
    $pdo = db();
    $adminCount = (int)$pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn();

    if (logged_in()) {
        $appCount = (int)$pdo->query('SELECT COUNT(*) FROM apps')->fetchColumn();
        $errorCount = (int)$pdo->query("SELECT COUNT(*) FROM app_errors WHERE level IN ('error','fatal') AND is_read=0")->fetchColumn();
        $apiKeyCount = (int)$pdo->query('SELECT COUNT(DISTINCT app_slug) FROM app_api_credentials WHERE is_active=1 AND revoked_at IS NULL')->fetchColumn();
        $recentApps = $pdo->query('SELECT id,app_name,slug,package_name,version_name,updated_at FROM apps ORDER BY updated_at DESC LIMIT 5')->fetchAll(PDO::FETCH_ASSOC);
    }


    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        $action = $_POST['action'] ?? '';
        if ($action === 'logout' && logged_in()) {
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $p = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
            }
            session_destroy();
            header('Location: ./'); exit;
        }
        if ($action === 'setup' && $adminCount === 0) {
            $username = trim((string)($_POST['username'] ?? ''));
            $password = (string)($_POST['password'] ?? '');
            if (!preg_match('/^[a-zA-Z0-9_.-]{3,80}$/', $username)) $error = 'Kullanıcı adı 3-80 karakter olmalı.';
            elseif (strlen($password) < 12) $error = 'Şifre en az 12 karakter olmalı.';
            else {
                $st = $pdo->prepare('INSERT INTO admin_users (username,password_hash) VALUES (?,?)');
                $st->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
                session_regenerate_id(true);
                $_SESSION['admin_id'] = (int)$pdo->lastInsertId();
                header('Location: ./'); exit;
            }
        } elseif ($action === 'login' && $adminCount > 0) {
            $username = trim((string)($_POST['username'] ?? ''));
            $password = (string)($_POST['password'] ?? '');
            // Enforce a server-side limit so opening a new PHP session cannot reset it.
            // Login throttling table is provisioned by the SQL schema/migration.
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
                if ($pdo->inTransaction()) $pdo->rollBack();
                throw $rateError;
            }
            if ($attemptCount >= 5) {
                $error = 'Çok fazla başarısız giriş denemesi. 15 dakika sonra tekrar deneyin.';
            } else {
                $st = $pdo->prepare('SELECT id,password_hash FROM admin_users WHERE username=? LIMIT 1');
                $st->execute([$username]); $user = $st->fetch();
                if ($user && password_verify($password, $user['password_hash'])) {
                    $clear = $pdo->prepare('DELETE FROM admin_login_attempts WHERE ip_hash=? AND username_hash=?');
                    $clear->execute([$ipHash, $usernameHash]);
                    session_regenerate_id(true);
                    $_SESSION['admin_id'] = (int)$user['id'];
                    header('Location: ./'); exit;
                }
                $error = 'Kullanıcı adı veya şifre hatalı.';
            }
        }
    }

} catch (Throwable $e) {
    http_response_code(500);
    $fatal = 'Veritabanı bağlantısı kurulamadı. Sunucudaki config/database.php ve SQL tablolarını kontrol edin.';
}

?><!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#0b1020">
<title>MobilProf | Yönetim Paneli</title>
<link rel="stylesheet" href="assets/admin.css?v=<?= (int)filemtime(__DIR__ . '/assets/admin.css') ?>">
</head>
<body>
<?php if (isset($fatal)): ?>
<div class="auth-wrap"><section class="auth-card"><div class="logo"><div class="logo-mark">M</div><div class="logo-name">Mobil<span>Prof</span></div></div><h1>Bağlantı kurulamadı</h1><p>Yönetim paneli veritabanına erişemiyor.</p><div class="notice err"><?=h($fatal)?></div></section></div>
<?php elseif ($adminCount === 0 || !logged_in()): ?>
<div class="auth-wrap"><section class="auth-card"><div class="logo"><div class="logo-mark">M</div><div class="logo-name">Mobil<span>Prof</span></div></div>
<?php if ($error): ?><div class="notice err"><?=h($error)?></div><?php endif; ?>
<?php if ($adminCount === 0): ?><h1>Yönetici hesabını oluştur</h1><p>MobilProf yönetim paneli için ilk hesabını tanımla.</p><form method="post"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="setup"><div class="field"><label>KULLANICI ADI</label><input name="username" minlength="3" maxlength="80" autocomplete="username" required></div><div class="field"><label>ŞİFRE</label><input type="password" name="password" minlength="12" autocomplete="new-password" required><span class="hint">En az 12 karakter kullan.</span></div><button class="btn">Yönetici hesabını oluştur</button></form>
<?php else: ?><h1>Tekrar hoş geldin</h1><p>Devam etmek için yönetici hesabınla giriş yap.</p><form method="post"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="login"><div class="field"><label>KULLANICI ADI</label><input name="username" autocomplete="username" required autofocus></div><div class="field"><label>ŞİFRE</label><input type="password" name="password" autocomplete="current-password" required></div><button class="btn">Giriş yap</button></form><?php endif; ?></section></div>
<?php else: ?>
<div class="layout">
<?php require __DIR__ . '/menu.php'; ?>
<main class="main">
<header class="topbar"><div class="topbar-leading"><button class="mobile-menu" id="menuToggle" aria-label="Menüyü aç"><svg viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button><div class="crumb">MobilProf <span class="crumb-separator">/</span> <strong>Yönetim Paneli</strong></div></div><div class="top-actions">
<div class="admin-menu-wrap">
<button class="profile profile-trigger" id="adminMenuToggle" type="button" aria-expanded="false" aria-controls="adminDropdown" aria-haspopup="true">
<span class="avatar">A</span><span class="profile-text"><strong>Yönetici</strong><small>Admin hesabı</small></span><svg class="profile-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
</button>
<div class="admin-dropdown" id="adminDropdown" hidden>
<button class="dropdown-action" type="button" id="clearCssCache"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 7v5h-5M4 17v-5h5"/><path d="M5.6 9A7 7 0 0 1 18 6l2 6M4 12l2 6a7 7 0 0 0 12.4-3"/></svg><span>CSS önbelleğini yenile</span></button>
<form class="top-logout" method="post"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="logout"><button class="dropdown-action logout-action" type="submit"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3"/><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/></svg><span>Oturumu kapat</span></button></form>
</div></div>
</div></header>
<div class="content" id="dashboard">
<div class="page-heading"><div><h1>Genel Bakış</h1><p>MobilProf sistem özeti</p></div></div>
<div class="stats">
  <a class="stat" href="apps.php?view=list"><div class="stat-top"><span>Kayıtlı uygulama</span></div><div class="stat-value"><?=number_format($appCount)?></div><div class="stat-note">Uygulama yönetimi</div></a>
  <a class="stat" href="apps.php?view=list"><div class="stat-top"><span>Okunmamış hata</span></div><div class="stat-value"><?=number_format($errorCount)?></div><div class="stat-note">Hata ve kritik kayıtlar</div></a>
  <a class="stat" href="apps.php?view=list"><div class="stat-top"><span>Aktif API anahtarı</span></div><div class="stat-value"><?=number_format($apiKeyCount)?></div><div class="stat-note">Anahtar tanımlı uygulama</div></a>
</div>
<?php if ($error): ?><div class="notice err"><?=h($error)?></div><?php elseif ($message): ?><div class="notice"><?=h($message)?></div><?php endif; ?>

<section class="panel">
  <div class="panel-head"><div><h2>Son güncellenen uygulamalar</h2><p>En son değiştirilen 5 uygulama</p></div><a class="btn alt" href="apps.php?view=list">Tümünü gör</a></div>
  <?php if ($recentApps): ?>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Uygulama</th><th>Paket adı</th><th>Sürüm</th><th>Güncelleme</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($recentApps as $a): ?>
        <tr>
          <td><strong><?=h((string)$a['app_name'])?></strong></td>
          <td><?=h((string)$a['package_name'])?></td>
          <td><?=h((string)$a['version_name'])?></td>
          <td><?=h((string)$a['updated_at'])?></td>
          <td class="table-actions"><a href="apps.php?edit=<?=(int)$a['id']?>">Düzenle</a><a href="error.php?app=<?=rawurlencode((string)$a['slug'])?>">Hatalar</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?>
  <div class="empty"><strong>Henüz uygulama yok</strong><div>Uygulama ekleyerek başlayın.</div></div>
  <?php endif; ?>
</section>
<footer class="footer"><span>© <?=date('Y')?> MobilProf Yönetim Paneli</span><a href="../docs.php" target="_blank" rel="noopener">API Dokümantasyonu ↗</a></footer>
</div></main></div>
<script src="assets/admin.js" defer></script>
<?php endif; ?>
</body></html>
