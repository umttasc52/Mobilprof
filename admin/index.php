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
try {
    $pdo = db();
    $adminCount = (int)$pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn();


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
            $attempts = $_SESSION['login_attempts'] ?? ['count'=>0, 'started'=>time()];
            if (time() - (int)$attempts['started'] >= 900) $attempts = ['count'=>0, 'started'=>time()];
            if ((int)$attempts['count'] >= 5) {
                $error = 'Çok fazla başarısız giriş denemesi. 15 dakika sonra tekrar deneyin.';
            } else {
                $username = trim((string)($_POST['username'] ?? ''));
                $password = (string)($_POST['password'] ?? '');
                $st = $pdo->prepare('SELECT id,password_hash FROM admin_users WHERE username=? LIMIT 1');
                $st->execute([$username]); $user = $st->fetch();
                if ($user && password_verify($password, $user['password_hash'])) {
                    unset($_SESSION['login_attempts']);
                    session_regenerate_id(true);
                    $_SESSION['admin_id'] = (int)$user['id'];
                    header('Location: ./'); exit;
                }
                $attempts['count'] = (int)$attempts['count'] + 1;
                $_SESSION['login_attempts'] = $attempts;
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
<link rel="stylesheet" href="assets/admin.css">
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
<aside class="sidebar" id="sidebar">
<a class="logo" href="./"><div class="logo-mark">M</div><div class="logo-name">Mobil<span>Prof</span></div></a>
<div class="nav-label">ÇALIŞMA ALANI</div>
<nav class="nav">
<a class="active" href="#dashboard" data-nav><svg viewBox="0 0 24 24"><rect x="3" y="3" width="8" height="8" rx="2"/><rect x="13" y="3" width="8" height="5" rx="2"/><rect x="13" y="10" width="8" height="11" rx="2"/><rect x="3" y="13" width="8" height="8" rx="2"/></svg>Genel Bakış</a>
<a href="apps.php?view=add#editor"><svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>Uygulama Ekle</a>
<a href="apps.php?view=list"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/></svg>Uygulamalar</a>
</nav>
<nav class="nav">

</nav>
<div class="sidebar-bottom"><div class="side-status"><div class="status-line"><span class="dot"></span> Sistem aktif</div><p>Veritabanı bağlantısı kuruldu.</p></div></div>
</aside>
<main class="main">
<header class="topbar"><div style="display:flex;align-items:center;gap:12px"><button class="mobile-menu" id="menuToggle" aria-label="Menüyü aç"><svg viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button><div class="crumb">MobilProf <span style="color:#53617a">/</span> <strong>Yönetim Paneli</strong></div></div><div class="top-actions">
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
<div class="page-heading"><div><div class="eyebrow">YÖNETİM MERKEZİ</div><h1>Genel Bakış</h1><p>MobilProf uygulama ve yayın yönetimi.</p></div></div>
<?php if ($error): ?><div class="notice err"><?=h($error)?></div><?php elseif ($message): ?><div class="notice"><?=h($message)?></div><?php endif; ?>
<section class="panel" id="system"><div class="panel-head"><div><h2>Sistem durumu</h2><p>Yönetim panelinin temel servisleri</p></div><span class="pill privacy">ÇALIŞIYOR</span></div><div class="panel-body" style="display:flex;gap:25px;flex-wrap:wrap"><div><div class="status-line"><span class="dot"></span> MySQL bağlantısı</div><div class="hint" style="margin:5px 0 0 15px">PDO üzerinden aktif</div></div><div><div class="status-line"><span class="dot"></span> Yönetici oturumu</div><div class="hint" style="margin:5px 0 0 15px">Oturum açık</div></div><div><div class="status-line"><span class="dot"></span> İçerik servisi</div><div class="hint" style="margin:5px 0 0 15px">SQL kayıtları erişilebilir</div></div></div></section>
<footer class="footer"><span>© <?=date('Y')?> MobilProf Yönetim Paneli</span><span>Güvenli içerik yönetimi</span></footer>
</div></main></div>
<script src="assets/admin.js" defer></script>
<?php endif; ?>
</body></html>
