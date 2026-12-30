<?php
declare(strict_types=1);

header_remove('Content-Type');
header('Content-Type: text/html; charset=utf-8');
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('superfreeapi_admin');
    session_set_cookie_params(['httponly'=>true,'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off','samesite'=>'Lax','path'=>'/']);
    session_start();
}

function h(string $v): string { return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function webBase(): string {
    $dir = str_replace('\\\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    return rtrim($dir, '/') === '' ? '' : rtrim($dir, '/');
}
function go(string $path): never { header('Location: '.webBase().$path); exit; }
function csrf(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function checkCsrf(): void {
    if (!hash_equals((string)($_SESSION['csrf'] ?? ''), (string)($_POST['csrf'] ?? ''))) {
        http_response_code(419); exit('Oturum doğrulaması başarısız. Sayfayı yenileyin.');
    }
}
function adminCount(): int { return (int)db()->query('SELECT COUNT(*) FROM sf_admin_users')->fetchColumn(); }
function loggedIn(): bool { return !empty($_SESSION['sf_admin_id']); }

try {
    db()->exec("CREATE TABLE IF NOT EXISTS sf_admin_users (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      username VARCHAR(60) NOT NULL UNIQUE,
      password_hash VARCHAR(255) NOT NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
} catch (Throwable $e) {
    http_response_code(500); exit('Veritabanı kurulumu tamamlanamadı. /health kontrol edin.');
}

$action = $_POST['action'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    if ($action === 'register') {
        if (adminCount() > 0) go('/login');
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $setupKey = (string)($_POST['setup_key'] ?? '');
        $expected = (string)($config['admin_key'] ?? '');
        if ($expected === '' || !hash_equals($expected, $setupKey)) {
            $_SESSION['flash'] = 'Kurulum anahtarı hatalı.'; go('/register');
        }
        if (!preg_match('/^[a-zA-Z0-9_.-]{3,60}$/', $username) || strlen($password) < 12) {
            $_SESSION['flash'] = 'Kullanıcı adı 3-60 karakter olmalı; parola en az 12 karakter olmalı.'; go('/register');
        }
        try {
            $q = db()->prepare('INSERT INTO sf_admin_users (username,password_hash) VALUES (?,?)');
            $q->execute([$username,password_hash($password,PASSWORD_DEFAULT)]);
            session_regenerate_id(true);
            $_SESSION['sf_admin_id']=(int)db()->lastInsertId();
            $_SESSION['sf_admin_username']=$username;
            go('/dashboard');
        } catch (Throwable $e) {
            $_SESSION['flash']='Kayıt oluşturulamadı. Kullanıcı adı kullanımda olabilir.'; go('/register');
        }
    }
    if ($action === 'login') {
        $q=db()->prepare('SELECT id,username,password_hash FROM sf_admin_users WHERE username=? LIMIT 1');
        $q->execute([trim((string)($_POST['username']??''))]); $user=$q->fetch();
        if (!$user || !password_verify((string)($_POST['password']??''),$user['password_hash'])) {
            $_SESSION['flash']='Kullanıcı adı veya parola hatalı.'; go('/login');
        }
        session_regenerate_id(true);
        $_SESSION['sf_admin_id']=(int)$user['id']; $_SESSION['sf_admin_username']=$user['username'];
        go('/dashboard');
    }
    if ($action === 'logout') { $_SESSION=[]; session_regenerate_id(true); go('/'); }
    if ($action === 'create_key' && loggedIn()) {
        $label=trim((string)($_POST['label']??''));
        if ($label==='' || strlen($label)>100) { $_SESSION['flash']='Anahtar etiketi 1-100 karakter olmalı.'; go('/dashboard'); }
        $key='sfapi_'.rtrim(strtr(base64_encode(random_bytes(32)),'+/','-_'),'=');
        $q=db()->prepare('INSERT INTO api_keys (key_hash,label) VALUES (?,?)');
        $q->execute([hash('sha256',$key),$label]);
        $_SESSION['new_api_key']=$key; go('/dashboard');
    }
    if ($action === 'revoke_key' && loggedIn()) {
        $id=(int)($_POST['id']??0);
        $q=db()->prepare('UPDATE api_keys SET revoked_at=NOW() WHERE id=? AND revoked_at IS NULL'); $q->execute([$id]);
        $_SESSION['flash']=$q->rowCount()?'API anahtarı iptal edildi.':'Anahtar bulunamadı.'; go('/dashboard');
    }
}

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$base=webBase();
if ($base!=='' && str_starts_with($path,$base)) $path=substr($path,strlen($base));
$path='/'.trim($path,'/');
if ($path==='/logout' && loggedIn()) { $_SESSION=[]; session_destroy(); go('/'); }
if (adminCount()===0 && $path!=='/register') go('/register');
if (adminCount()>0 && $path==='/register') go('/login');
if (in_array($path,['/login','/dashboard'],true) && !loggedIn()) go('/login');
if ($path==='/login' && loggedIn()) go('/dashboard');

$flash=(string)($_SESSION['flash']??''); unset($_SESSION['flash']);
$newKey=(string)($_SESSION['new_api_key']??''); unset($_SESSION['new_api_key']);
$keys=[]; $providersData=[]; $totalRequests=0;
if ($path==='/dashboard') {
    $keys=db()->query('SELECT id,label,created_at,last_used_at FROM api_keys WHERE revoked_at IS NULL ORDER BY created_at DESC')->fetchAll();
    $providersData=db()->query('SELECT provider_id,requests,failures,last_status,cooldown_until FROM provider_stats ORDER BY provider_id')->fetchAll();
    $totalRequests=(int)db()->query('SELECT COALESCE(SUM(requests),0) FROM provider_stats')->fetchColumn();
}
$title= $path==='/dashboard'?'Kontrol Paneli':($path==='/register'?'İlk Yönetici Kaydı':'Yönetici Girişi');
?><!doctype html>
<html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#090d17"><title><?=h($title)?> · SuperFreeAPI</title>
<style>
:root{color-scheme:dark;--bg:#090d17;--panel:#111a2a;--line:#27344a;--text:#f2f5fc;--muted:#9ba9bf;--violet:#9d8cff;--mint:#6be0c5}*{box-sizing:border-box}body{margin:0;background:radial-gradient(ellipse at 80% 0%,#7663d52b,transparent 38%),var(--bg);color:var(--text);font:15px/1.5 Inter,system-ui,sans-serif;min-height:100vh}a{color:inherit;text-decoration:none}.wrap{width:min(1080px,calc(100% - 32px));margin:auto}.top{border-bottom:1px solid var(--line);padding:18px 0}.nav{display:flex;align-items:center;justify-content:space-between}.brand{font-size:20px;font-weight:850;letter-spacing:-.7px}.brand b{color:var(--violet)}.muted{color:var(--muted)}.btn,button{border:0;border-radius:10px;padding:11px 16px;background:linear-gradient(120deg,#a18fff,#7562df);color:white;font-weight:750;cursor:pointer;display:inline-block}.ghost{background:#ffffff0a;border:1px solid var(--line)}main{padding:50px 0 75px}.hero{max-width:760px;margin:45px auto 65px;text-align:center}.tag{color:var(--mint);font-weight:800;font-size:12px;letter-spacing:2px}.hero h1{font-size:clamp(38px,7vw,66px);line-height:1.05;letter-spacing:-3px;margin:15px 0}.hero h1 span{color:var(--violet)}.hero p{font-size:17px;color:var(--muted);max-width:600px;margin:18px auto 25px}.cards{display:grid;grid-template-columns:repeat(3,1fr);gap:16px}.card,.panel{background:linear-gradient(145deg,#141e30,#0e1625);border:1px solid var(--line);border-radius:16px;padding:23px}.card h3{margin:10px 0 5px}.card p{color:var(--muted);margin:0}.formbox{width:min(440px,100%);margin:35px auto;background:var(--panel);border:1px solid var(--line);padding:28px;border-radius:18px;box-shadow:0 25px 80px #0005}.formbox h1{margin:0 0 5px;font-size:27px}.field{margin:17px 0}.field label{display:block;margin-bottom:7px;color:#cbd5e5;font-size:13px}.field input{width:100%;padding:13px;border:1px solid var(--line);border-radius:10px;background:#090f1b;color:white;outline:none}.field input:focus{border-color:var(--violet)}.formbox button{width:100%;margin-top:5px}.notice{padding:12px 14px;border:1px solid #e6b75a55;background:#e6b75a12;border-radius:10px;color:#f4d38e;margin:14px 0;overflow-wrap:anywhere}.success{border-color:#6be0c555;background:#6be0c510;color:#9aefd9}.dashhead{display:flex;justify-content:space-between;align-items:center;gap:20px;margin-bottom:25px}.stats{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:18px}.stat strong{display:block;font-size:28px}.stat span{color:var(--muted);font-size:13px}.layout{display:grid;grid-template-columns:1.2fr .8fr;gap:16px;margin-top:16px}.panel h2{font-size:18px;margin:0 0 17px}.row{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:13px 0;border-top:1px solid var(--line)}.row:first-of-type{border-top:0}.row small{display:block;color:var(--muted)}.inline{display:flex;gap:9px}.inline input{min-width:0;flex:1;padding:11px;border:1px solid var(--line);border-radius:9px;background:#090f1b;color:white}.danger{background:#9f4254;padding:7px 10px;font-size:12px}.key{font:12px ui-monospace,monospace;overflow-wrap:anywhere}.empty{color:var(--muted);padding:12px 0}@media(max-width:760px){.cards,.stats,.layout{grid-template-columns:1fr}.dashhead{align-items:flex-start;flex-direction:column}.hero{margin:20px auto 45px}.hero h1{letter-spacing:-2px}.panel{padding:18px}}
</style></head><body>
<header class="top"><div class="wrap nav"><a class="brand" href="<?=h($base)?>/">Super<b>Free</b>API</a><?php if(loggedIn()):?><form method="post"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="action" value="logout"><button class="ghost">Çıkış yap</button></form><?php else:?><span class="muted">OpenAI uyumlu API platformu</span><?php endif;?></div></header>
<main class="wrap">
<?php if($path==='/'):?>
<section class="hero"><div class="tag">TEK API · ÇOKLU SAĞLAYICI</div><h1>Yapay zekâya <span>tek noktadan</span> bağlan.</h1><p>SuperFreeAPI ile uygulamalarını farklı yapay zekâ sağlayıcılarına tek bir OpenAI uyumlu API üzerinden bağla. Anahtarlarını ve servis durumunu yönet.</p><a class="btn" href="<?=h($base)?>/login">Yönetim paneline giriş →</a></section>
<section class="cards"><article class="card"><div>⌘</div><h3>Tek API standardı</h3><p>OpenAI uyumlu sohbet tamamlama uç noktası.</p></article><article class="card"><div>⇄</div><h3>Akıllı yönlendirme</h3><p>Auto model seçimi ve sağlayıcılar arasında yedek geçiş.</p></article><article class="card"><div>◈</div><h3>Anahtar yönetimi</h3><p>API anahtarlarını oluştur, görüntüle ve iptal et.</p></article></section>
<?php elseif($path==='/register'):?>
<section class="formbox"><div class="tag">İLK KURULUM</div><h1>Yönetici hesabı oluştur</h1><p class="muted">Kayıt yalnızca ilk yönetici oluşturulurken açıktır. Kurulum anahtarı config.php içindeki admin_key değeridir.</p><?php if($flash):?><div class="notice"><?=h($flash)?></div><?php endif;?><form method="post"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="action" value="register"><div class="field"><label>Kullanıcı adı</label><input name="username" required minlength="3" maxlength="60" autocomplete="username"></div><div class="field"><label>Parola (en az 12 karakter)</label><input type="password" name="password" required minlength="12" autocomplete="new-password"></div><div class="field"><label>Kurulum anahtarı</label><input type="password" name="setup_key" required autocomplete="off"></div><button>Yönetici hesabını oluştur</button></form></section>
<?php elseif($path==='/login'):?>
<section class="formbox"><div class="tag">GÜVENLİ YÖNETİM</div><h1>Tekrar hoş geldin</h1><p class="muted">SuperFreeAPI yönetim paneline giriş yap.</p><?php if($flash):?><div class="notice"><?=h($flash)?></div><?php endif;?><form method="post"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="action" value="login"><div class="field"><label>Kullanıcı adı</label><input name="username" required autocomplete="username"></div><div class="field"><label>Parola</label><input type="password" name="password" required autocomplete="current-password"></div><button>Giriş yap</button></form></section>
<?php elseif($path==='/dashboard'):?>
<div class="dashhead"><div><div class="tag">SUPERFREEAPI YÖNETİMİ</div><h1 style="margin:5px 0">Kontrol paneli</h1><span class="muted">Hoş geldin, <?=h((string)$_SESSION['sf_admin_username'])?></span></div><a class="btn ghost" href="<?=h($base)?>/">Ana sayfayı gör</a></div>
<?php if($flash):?><div class="notice"><?=h($flash)?></div><?php endif;?><?php if($newKey):?><div class="notice success"><strong>Yeni API anahtarı — şimdi kopyala, tekrar gösterilmeyecek:</strong><div class="key"><?=h($newKey)?></div></div><?php endif;?>
<div class="stats"><div class="panel stat"><strong><?=count($keys)?></strong><span>Aktif API anahtarı</span></div><div class="panel stat"><strong><?=number_format($totalRequests)?></strong><span>Toplam sağlayıcı isteği</span></div><div class="panel stat"><strong><?=count($providersData)?></strong><span>İzlenen sağlayıcı</span></div></div>
<div class="layout"><section class="panel"><h2>API anahtarları</h2><form class="inline" method="post"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="action" value="create_key"><input name="label" placeholder="Örn. Android uygulamam" maxlength="100" required><button>Oluştur</button></form><?php if(!$keys):?><p class="empty">Henüz aktif API anahtarı yok.</p><?php endif;?><?php foreach($keys as $k):?><div class="row"><div><strong><?=h($k['label'])?></strong><small>#<?=h((string)$k['id'])?> · <?=h((string)$k['created_at'])?></small></div><form method="post" onsubmit="return confirm('Bu API anahtarı iptal edilsin mi?')"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="action" value="revoke_key"><input type="hidden" name="id" value="<?=h((string)$k['id'])?>"><button class="danger">İptal et</button></form></div><?php endforeach;?></section>
<section class="panel"><h2>Sağlayıcı durumu</h2><?php foreach($providersData as $p):?><div class="row"><div><strong><?=h($p['provider_id'])?></strong><small><?=number_format((int)$p['requests'])?> istek · <?=number_format((int)$p['failures'])?> hata</small></div><span class="muted"><?=h((string)($p['last_status']??'—'))?></span></div><?php endforeach;?><?php if(!$providersData):?><p class="empty">Henüz sağlayıcı isteği kaydı yok. Sağlayıcı API anahtarlarını config.php dosyasından tanımla.</p><?php endif;?></section></div>
<?php else:?><section class="formbox"><h1>Sayfa bulunamadı</h1><a class="btn" href="<?=h($base)?>/">Ana sayfaya dön</a></section><?php endif;?>
</main></body></html>
