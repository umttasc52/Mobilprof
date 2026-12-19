<?php
declare(strict_types=1);
session_start();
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

$error = ''; $message = ''; $fatal = null; $adminCount = 0; $pages = []; $edit = null;
try {
    $pdo = db();
    $adminCount = (int)$pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn();

    if (isset($_GET['logout'])) {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        header('Location: ./'); exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        $action = $_POST['action'] ?? '';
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
            $st = $pdo->prepare('SELECT id,password_hash FROM admin_users WHERE username=? LIMIT 1');
            $st->execute([$username]); $user = $st->fetch();
            if ($user && password_verify($password, $user['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['admin_id'] = (int)$user['id'];
                header('Location: ./'); exit;
            }
            $error = 'Kullanıcı adı veya şifre hatalı.';
        } elseif (logged_in() && $action === 'save') {
            $id = (int)($_POST['id'] ?? 0);
            $name = trim((string)($_POST['name'] ?? ''));
            $slug = strtolower(trim((string)($_POST['slug'] ?? '')));
            $type = (string)($_POST['type'] ?? 'privacy');
            $email = trim((string)($_POST['email'] ?? ''));
            $body = trim((string)($_POST['body'] ?? ''));
            if ($name === '' || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) ||
                !in_array($type, ['privacy','terms'], true) || !filter_var($email, FILTER_VALIDATE_EMAIL) || $body === '') {
                $error = 'Alanları kontrol edin. URL kısa adı küçük harf, rakam ve tire içermeli.';
            } else {
                if ($id > 0) {
                    $st = $pdo->prepare('UPDATE pages SET app_name=?,slug=?,page_type=?,email=?,body=? WHERE id=?');
                    $st->execute([$name,$slug,$type,$email,$body,$id]);
                } else {
                    $st = $pdo->prepare('INSERT INTO pages (app_name,slug,page_type,email,body) VALUES (?,?,?,?,?)');
                    $st->execute([$name,$slug,$type,$email,$body]);
                }
                $message = 'Sayfa başarıyla kaydedildi.';
            }
        } elseif (logged_in() && $action === 'delete') {
            $st = $pdo->prepare('DELETE FROM pages WHERE id=?');
            $st->execute([(int)($_POST['id'] ?? 0)]);
            $message = 'Sayfa silindi.';
        }
    }

    if (logged_in() && isset($_GET['edit'])) {
        $st = $pdo->prepare('SELECT * FROM pages WHERE id=?');
        $st->execute([(int)$_GET['edit']]); $edit = $st->fetch() ?: null;
    }
    $pages = logged_in() ? $pdo->query('SELECT * FROM pages ORDER BY updated_at DESC')->fetchAll() : [];
} catch (Throwable $e) {
    http_response_code(500);
    $fatal = 'Veritabanı bağlantısı kurulamadı. Sunucudaki config/database.php ve SQL tablolarını kontrol edin.';
}

$totalPages = count($pages);
$privacyCount = count(array_filter($pages, static fn($p) => ($p['page_type'] ?? '') === 'privacy'));
$termsCount = count(array_filter($pages, static fn($p) => ($p['page_type'] ?? '') === 'terms'));
$adminName = 'Yönetici';
?><!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#0b1020">
<title>MobilProf | Yönetim Paneli</title>
<style>
:root{color-scheme:dark;--bg:#0a0e19;--sidebar:#0e1423;--surface:#121a2b;--surface2:#172238;--line:#26334a;--text:#eef2ff;--muted:#8d9bb4;--accent:#8b78ff;--accent2:#6e5be8;--green:#45d6a0;--red:#ff7187;--radius:17px}
*{box-sizing:border-box}html{scroll-behavior:smooth}body{margin:0;background:var(--bg);color:var(--text);font:14px/1.55 Inter,ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif}a{color:inherit;text-decoration:none}button,input,select,textarea{font:inherit}
.layout{min-height:100vh}.sidebar{position:fixed;inset:0 auto 0 0;width:248px;padding:25px 16px;background:var(--sidebar);border-right:1px solid var(--line);display:flex;flex-direction:column;z-index:20}.logo{display:flex;align-items:center;gap:11px;padding:2px 10px 31px}.logo-mark{width:37px;height:37px;border-radius:12px;background:linear-gradient(135deg,#a18aff,#5e4bc8);display:grid;place-items:center;font-weight:900;font-size:19px;box-shadow:0 8px 24px #7965ef44}.logo-name{font-size:18px;font-weight:850;letter-spacing:-.6px}.logo-name span{color:#a99aff}.nav-label{padding:8px 12px 9px;color:#63718b;font-size:10px;font-weight:800;letter-spacing:1.5px;text-transform:uppercase}.nav{display:grid;gap:5px}.nav a{display:flex;align-items:center;gap:12px;padding:11px 12px;border-radius:11px;color:#98a6bd;font-weight:600;transition:.18s}.nav a:hover,.nav a.active{background:#242342;color:#fff}.nav a.active{box-shadow:inset 3px 0 var(--accent)}.nav svg{width:18px;height:18px;stroke:currentColor;fill:none;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}.sidebar-bottom{margin-top:auto}.side-status{padding:14px;border:1px solid var(--line);border-radius:13px;background:#111b2c}.status-line{display:flex;align-items:center;gap:8px;font-size:12px;font-weight:700}.dot{width:7px;height:7px;border-radius:50%;background:var(--green);box-shadow:0 0 10px #45d6a077}.side-status p{margin:6px 0 0;color:var(--muted);font-size:11px}.main{margin-left:248px;min-height:100vh}.topbar{height:76px;padding:0 36px;border-bottom:1px solid var(--line);display:flex;align-items:center;justify-content:space-between;background:#0a0e19eF;position:sticky;top:0;z-index:10;backdrop-filter:blur(14px)}.crumb{color:var(--muted);font-size:13px}.crumb strong{color:var(--text);font-weight:650}.top-actions{display:flex;align-items:center;gap:13px}.icon-btn,.mobile-menu{width:38px;height:38px;border:1px solid var(--line);background:var(--surface);color:#b9c4d8;border-radius:11px;display:grid;place-items:center;cursor:pointer}.icon-btn svg,.mobile-menu svg{width:17px;height:17px;stroke:currentColor;fill:none;stroke-width:1.8}.profile{display:flex;align-items:center;gap:10px;padding-left:14px;border-left:1px solid var(--line)}.avatar{width:35px;height:35px;border-radius:11px;background:#302a58;color:#c9c0ff;display:grid;place-items:center;font-weight:800}.profile strong{display:block;font-size:12px}.profile small{display:block;color:var(--muted);font-size:11px}.mobile-menu{display:none}.content{max-width:1420px;margin:auto;padding:34px 36px 60px}.page-heading{display:flex;justify-content:space-between;align-items:flex-end;gap:18px;margin-bottom:25px}.eyebrow{color:#a99aff;font-size:11px;font-weight:800;letter-spacing:1.5px;text-transform:uppercase}.page-heading h1{font-size:27px;letter-spacing:-.8px;margin:5px 0 4px}.page-heading p{margin:0;color:var(--muted)}.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:10px 15px;border:1px solid transparent;border-radius:10px;background:linear-gradient(135deg,var(--accent),var(--accent2));color:#fff;font-weight:700;cursor:pointer;transition:.18s}.btn:hover{filter:brightness(1.1);transform:translateY(-1px)}.btn svg{width:16px;height:16px;stroke:currentColor;fill:none;stroke-width:2}.btn.secondary{background:#202c42;border-color:#31415b;color:#dce5f6}.btn.danger{background:#492434;border-color:#713044;color:#ffb6c3}.stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;margin-bottom:20px}.stat{padding:19px 20px;border:1px solid var(--line);border-radius:var(--radius);background:linear-gradient(145deg,#151f33,#111827);position:relative;overflow:hidden}.stat:after{content:"";position:absolute;width:100px;height:100px;border-radius:50%;right:-35px;top:-40px;background:#8b78ff0d}.stat-top{display:flex;align-items:center;justify-content:space-between;color:var(--muted);font-size:12px;font-weight:650}.stat-icon{width:34px;height:34px;border-radius:10px;background:#302a58;color:#b9adff;display:grid;place-items:center}.stat-icon svg{width:17px;height:17px;stroke:currentColor;fill:none;stroke-width:1.8}.stat-value{font-size:29px;font-weight:800;letter-spacing:-1px;margin-top:12px}.stat-note{font-size:11px;color:var(--muted);margin-top:2px}.panel{border:1px solid var(--line);border-radius:var(--radius);background:var(--surface);overflow:hidden;margin-bottom:20px}.panel-head{padding:19px 21px;display:flex;justify-content:space-between;align-items:center;gap:12px;border-bottom:1px solid var(--line)}.panel-head h2{font-size:15px;margin:0;letter-spacing:-.2px}.panel-head p{font-size:11px;color:var(--muted);margin:3px 0 0}.panel-body{padding:21px}.table-wrap{overflow-x:auto}table{width:100%;border-collapse:collapse;min-width:620px}th{text-align:left;padding:11px 14px;color:#71809a;font-size:10px;text-transform:uppercase;letter-spacing:1px;font-weight:800;border-bottom:1px solid var(--line)}td{padding:15px 14px;border-bottom:1px solid #202b3e;color:#dce4f3;font-size:12px}tr:last-child td{border-bottom:0}.app-cell{display:flex;align-items:center;gap:11px}.app-icon{width:34px;height:34px;border-radius:10px;background:#272746;color:#b9adff;display:grid;place-items:center;font-weight:800}.app-cell strong{display:block;font-size:12px}.app-cell small{display:block;color:var(--muted);font-size:10px}.pill{display:inline-flex;align-items:center;padding:4px 9px;border-radius:30px;font-size:10px;font-weight:800}.pill.privacy{background:#1c3440;color:#7dd9e8}.pill.terms{background:#30294c;color:#c4b2ff}.row-actions{display:flex;gap:7px}.mini-btn{display:inline-flex;align-items:center;justify-content:center;padding:7px 10px;border-radius:8px;border:1px solid #34435c;background:#1b273a;color:#dce5f6;font-size:11px;font-weight:700}.mini-btn.delete{background:#39212d;border-color:#653044;color:#ffb5c3}.empty{text-align:center;padding:38px 15px;color:var(--muted)}.empty-mark{width:48px;height:48px;border-radius:15px;background:#242342;color:#b7aaff;display:grid;place-items:center;margin:0 auto 12px}.empty-mark svg{width:22px;height:22px;stroke:currentColor;fill:none;stroke-width:1.7}.empty strong{display:block;color:#e4e9f5;margin-bottom:4px}.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:15px}.field{display:flex;flex-direction:column;gap:7px;margin-bottom:15px}.field label{font-size:11px;color:#aebbd0;font-weight:750}.field input,.field select,.field textarea{width:100%;border:1px solid #33415a;border-radius:10px;background:#0c1423;color:#eef2ff;padding:12px 13px;outline:none;transition:.18s}.field input:focus,.field select:focus,.field textarea:focus{border-color:#8b78ff;box-shadow:0 0 0 3px #8b78ff1b}.field textarea{min-height:230px;resize:vertical;line-height:1.65}.hint{color:#71809a;font-size:10px}.form-footer{display:flex;align-items:center;gap:9px;flex-wrap:wrap;padding-top:5px}.notice{padding:13px 16px;border-radius:11px;margin:0 0 18px;border:1px solid #285b4b;background:#122d27;color:#a9f0d1}.notice.err{border-color:#713044;background:#351d29;color:#ffc0cc}.form-title{display:flex;align-items:center;gap:9px}.form-title .tag{font-size:10px;color:#a99aff;background:#2b2750;border-radius:7px;padding:4px 7px}.footer{padding:15px 2px;color:#5f6d84;font-size:10px;display:flex;justify-content:space-between;gap:10px}.auth-wrap{min-height:100vh;display:grid;place-items:center;padding:22px;background:radial-gradient(ellipse at 50% 20%,#29204d 0,transparent 48%),var(--bg)}.auth-card{width:min(100%,430px);padding:30px;border:1px solid var(--line);border-radius:20px;background:#121a2b;box-shadow:0 25px 80px #0005}.auth-card .logo{padding:0 0 25px}.auth-card h1{font-size:24px;margin:0 0 5px}.auth-card>p{color:var(--muted);font-size:12px;margin:0 0 22px}.auth-card .btn{width:100%;padding:12px}.fatal{max-width:700px;margin:60px auto;padding:22px}
@media(max-width:1050px){.content{padding:28px 22px}.topbar{padding:0 22px}.stats{gap:11px}.stat{padding:16px}}
@media(max-width:760px){.sidebar{transform:translateX(-100%);transition:transform .22s ease;box-shadow:20px 0 50px #0006}.sidebar.open{transform:translateX(0)}.main{margin-left:0}.mobile-menu{display:grid}.topbar{height:65px;padding:0 15px}.profile .profile-text{display:none}.content{padding:25px 14px 45px}.page-heading{align-items:flex-start;flex-direction:column}.page-heading h1{font-size:24px}.stats{grid-template-columns:1fr 1fr}.stat:last-child{grid-column:1/-1}.panel-head,.panel-body{padding:16px}.form-grid{grid-template-columns:1fr;gap:0}.footer{flex-direction:column}.top-actions{gap:8px}}
@media(max-width:390px){.stats{grid-template-columns:1fr}.stat:last-child{grid-column:auto}.content{padding-inline:11px}.page-heading .btn{width:100%}}
</style>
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
<a href="#pages" data-nav><svg viewBox="0 0 24 24"><path d="M7 3h7l5 5v13H7z"/><path d="M14 3v6h5M10 13h6M10 17h6"/></svg>Yayınlanan Sayfalar</a>
<a href="#editor" data-nav><svg viewBox="0 0 24 24"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4Z"/></svg>Yeni Sayfa Oluştur</a>
<a href="apps.php"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/></svg>Uygulama Yönetimi</a>
</nav>
<div class="nav-label" style="margin-top:25px">SİSTEM</div>
<nav class="nav">
<a href="#system" data-nav><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.6a8 8 0 0 1-1.7 1l-.3 1.8h-2.8l-.3-1.8a8 8 0 0 1-1.7-1l-1.7.6-1.4-2.4L5.1 15a8 8 0 0 1 0-2l-1.2-1.1 1.4-2.4 1.7.6a8 8 0 0 1 1.7-1L9 7.3h2.8l.3 1.8a8 8 0 0 1 1.7 1l1.7-.6 1.4 2.4-1.2 1.1a8 8 0 0 1 0 2Z"/></svg>Sistem Durumu</a>
<a href="?logout=1"><svg viewBox="0 0 24 24"><path d="M10 17l5-5-5-5M15 12H3"/><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/></svg>Oturumu Kapat</a>
</nav>
<div class="sidebar-bottom"><div class="side-status"><div class="status-line"><span class="dot"></span> Sistem aktif</div><p>Veritabanı bağlantısı kuruldu.</p></div></div>
</aside>
<main class="main">
<header class="topbar"><div style="display:flex;align-items:center;gap:12px"><button class="mobile-menu" id="menuToggle" aria-label="Menüyü aç"><svg viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button><div class="crumb">MobilProf <span style="color:#53617a">/</span> <strong>Yönetim Paneli</strong></div></div><div class="top-actions"><div class="profile"><div class="avatar">A</div><div class="profile-text"><strong>Yönetici</strong><small>Admin hesabı</small></div></div></div></header>
<div class="content" id="dashboard">
<div class="page-heading"><div><div class="eyebrow">YÖNETİM MERKEZİ</div><h1>Genel Bakış</h1><p>MobilProf içerik ve yayın yönetimi.</p></div><a class="btn" href="#editor"><svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>Yeni sayfa</a></div>
<?php if ($error): ?><div class="notice err"><?=h($error)?></div><?php elseif ($message): ?><div class="notice"><?=h($message)?></div><?php endif; ?>
<div class="stats">
<div class="stat"><div class="stat-top">Toplam yayın <span class="stat-icon"><svg viewBox="0 0 24 24"><path d="M7 3h7l5 5v13H7z"/><path d="M14 3v6h5M10 13h6M10 17h6"/></svg></span></div><div class="stat-value"><?=number_format($totalPages)?></div><div class="stat-note">Veritabanındaki içerik sayısı</div></div>
<div class="stat"><div class="stat-top">Gizlilik politikası <span class="stat-icon"><svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/><path d="m9 12 2 2 4-4"/></svg></span></div><div class="stat-value"><?=number_format($privacyCount)?></div><div class="stat-note">Privacy Policy sayfaları</div></div>
<div class="stat"><div class="stat-top">Kullanım koşulları <span class="stat-icon"><svg viewBox="0 0 24 24"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg></span></div><div class="stat-value"><?=number_format($termsCount)?></div><div class="stat-note">Terms of Use sayfaları</div></div>
</div>
<section class="panel" id="pages"><div class="panel-head"><div><h2>Yayınlanan içerikler</h2><p>Uygulama politikaları ve koşul sayfaları</p></div><a class="btn secondary" href="#editor">İçerik ekle</a></div>
<?php if (!$pages): ?><div class="empty"><div class="empty-mark"><svg viewBox="0 0 24 24"><path d="M7 3h7l5 5v13H7z"/><path d="M14 3v6h5"/></svg></div><strong>Henüz içerik eklenmemiş</strong>İlk sayfanı oluşturarak başlayabilirsin.</div>
<?php else: ?><div class="table-wrap"><table><thead><tr><th>UYGULAMA</th><th>TÜR</th><th>URL KISA ADI</th><th>SON GÜNCELLEME</th><th>İŞLEMLER</th></tr></thead><tbody>
<?php foreach ($pages as $p): $slugPath = ($p['page_type'] === 'terms' ? 'terms/' : 'privacy/') . $p['slug']; ?><tr><td><div class="app-cell"><div class="app-icon"><?=h(strtoupper(substr((string)$p['app_name'],0,1)))?></div><div><strong><?=h($p['app_name'])?></strong><small><?=h($p['email'])?></small></div></div></td><td><span class="pill <?=$p['page_type']==='terms'?'terms':'privacy'?>"><?=$p['page_type']==='terms'?'KULLANIM KOŞULLARI':'GİZLİLİK'?></span></td><td><a class="url" href="/<?=h($slugPath)?>" target="_blank" rel="noopener">/<?=h($slugPath)?></a></td><td><?=h(date('d.m.Y',strtotime((string)$p['updated_at'])))?></td><td><div class="row-actions"><a class="mini-btn" href="?edit=<?=(int)$p['id']?>#editor">Düzenle</a><form method="post" onsubmit="return confirm('Bu sayfa kalıcı olarak silinsin mi?')"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=(int)$p['id']?>"><button class="mini-btn delete" type="submit">Sil</button></form></div></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?></section>
<section class="panel" id="editor"><div class="panel-head"><div><div class="form-title"><h2><?=$edit?'İçeriği düzenle':'Yeni içerik oluştur'?></h2><?php if($edit):?><span class="tag">DÜZENLEME</span><?php endif;?></div><p>Politika bilgilerini ve yayın metnini tanımla.</p></div><?php if($edit):?><a class="btn secondary" href="./#editor">Yeni kayıt</a><?php endif;?></div><div class="panel-body">
<form method="post"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?=h((string)($edit['id']??''))?>">
<div class="form-grid"><div class="field"><label>UYGULAMA / ÜRÜN ADI</label><input name="name" required maxlength="160" placeholder="Örn. SkyStack" value="<?=h((string)($edit['app_name']??''))?>"></div><div class="field"><label>SAYFA TÜRÜ</label><select name="type"><option value="privacy" <?=($edit['page_type']??'privacy')==='privacy'?'selected':''?>>Gizlilik Politikası</option><option value="terms" <?=($edit['page_type']??'')==='terms'?'selected':''?>>Kullanım Koşulları</option></select></div><div class="field"><label>URL KISA ADI (SLUG)</label><input name="slug" required pattern="[a-z0-9]+(-[a-z0-9]+)*" placeholder="ornek-uygulama" value="<?=h((string)($edit['slug']??''))?>"><span class="hint">Örnek adres: /privacy/ornek-uygulama</span></div><div class="field"><label>İLETİŞİM E-POSTASI</label><input type="email" name="email" required value="<?=h((string)($edit['email']??'support@mobilprof.store'))?>"></div></div>
<div class="field"><label>POLİTİKA / KOŞULLAR METNİ</label><textarea name="body" required placeholder="Yayınlanacak metni buraya gir..."><?=h((string)($edit['body']??''))?></textarea><span class="hint">Düz metin gir. Boş satırlar yayın sayfasında yeni paragraf oluşturur.</span></div><div class="form-footer"><button class="btn" type="submit"><?=$edit?'Değişiklikleri kaydet':'Sayfayı yayınla'?></button><?php if($edit):?><a class="btn secondary" href="./#editor">Vazgeç</a><?php endif;?></div></form>
</div></section>
<section class="panel" id="system"><div class="panel-head"><div><h2>Sistem durumu</h2><p>Yönetim panelinin temel servisleri</p></div><span class="pill privacy">ÇALIŞIYOR</span></div><div class="panel-body" style="display:flex;gap:25px;flex-wrap:wrap"><div><div class="status-line"><span class="dot"></span> MySQL bağlantısı</div><div class="hint" style="margin:5px 0 0 15px">PDO üzerinden aktif</div></div><div><div class="status-line"><span class="dot"></span> Yönetici oturumu</div><div class="hint" style="margin:5px 0 0 15px">Oturum açık</div></div><div><div class="status-line"><span class="dot"></span> İçerik servisi</div><div class="hint" style="margin:5px 0 0 15px">SQL kayıtları erişilebilir</div></div></div></section>
<footer class="footer"><span>© <?=date('Y')?> MobilProf Yönetim Paneli</span><span>Güvenli içerik yönetimi</span></footer>
</div></main></div>
<script>
const sidebar=document.getElementById('sidebar');
const toggle=document.getElementById('menuToggle');
if(toggle){toggle.addEventListener('click',()=>sidebar.classList.toggle('open'));}
document.querySelectorAll('[data-nav]').forEach(link=>link.addEventListener('click',()=>{document.querySelectorAll('[data-nav]').forEach(a=>a.classList.remove('active'));link.classList.add('active');sidebar.classList.remove('open');}));
</script>
<?php endif; ?>
</body></html>
