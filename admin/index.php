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

$error = ''; $message = '';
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
                $error = 'Alanları kontrol edin. Slug küçük harf, rakam ve tire içermeli.';
            } else {
                if ($id > 0) {
                    $st = $pdo->prepare('UPDATE pages SET app_name=?,slug=?,page_type=?,email=?,body=? WHERE id=?');
                    $st->execute([$name,$slug,$type,$email,$body,$id]);
                } else {
                    $st = $pdo->prepare('INSERT INTO pages (app_name,slug,page_type,email,body) VALUES (?,?,?,?,?)');
                    $st->execute([$name,$slug,$type,$email,$body]);
                }
                $message = 'Sayfa kaydedildi.';
            }
        } elseif (logged_in() && $action === 'delete') {
            $st = $pdo->prepare('DELETE FROM pages WHERE id=?');
            $st->execute([(int)($_POST['id'] ?? 0)]);
            $message = 'Sayfa silindi.';
        }
    }

    $edit = null;
    if (logged_in() && isset($_GET['edit'])) {
        $st = $pdo->prepare('SELECT * FROM pages WHERE id=?');
        $st->execute([(int)$_GET['edit']]); $edit = $st->fetch() ?: null;
    }
    $pages = logged_in() ? $pdo->query('SELECT * FROM pages ORDER BY updated_at DESC')->fetchAll() : [];
} catch (Throwable $e) {
    http_response_code(500);
    $fatal = 'Veritabanına bağlanılamadı. admin/database/config.php bilgilerini ve schema.sql kurulumunu kontrol edin.';
}
?><!doctype html>
<html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>MobilProf Yönetim</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#090d18;color:#edf2ff;font:15px/1.5 system-ui,Arial}.wrap{max-width:1050px;margin:auto;padding:24px 15px 60px}.panel{background:#111a2b;border:1px solid #293750;border-radius:15px;padding:22px;margin:16px 0}.top,.item,.actions{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}.brand{font-size:22px;font-weight:800}.brand span{color:#9b83ff}h1{font-size:26px;margin:0 0 8px}h2{font-size:18px}.muted{color:#9aa8bd}.field{display:flex;flex-direction:column;gap:6px;margin:12px 0}input,select,textarea{width:100%;padding:12px;border-radius:9px;border:1px solid #35445f;background:#0a1221;color:#fff;font:inherit}textarea{min-height:240px}.grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}.btn{display:inline-block;padding:10px 15px;border:0;border-radius:9px;background:#8068ee;color:#fff;text-decoration:none;font:inherit;cursor:pointer}.secondary{background:#293750}.danger{background:#8a3448}.notice{padding:12px;border-radius:9px;background:#16372d;color:#a8f0ce;margin:12px 0}.err{background:#40202a;color:#ffc0ca}.item{border-top:1px solid #293750;padding:15px 0}.url{color:#b8aaff;overflow-wrap:anywhere;font-size:12px}a{color:#c4b8ff}@media(max-width:650px){.grid{grid-template-columns:1fr}.panel{padding:16px}}
</style></head><body><div class="wrap"><header class="top"><div class="brand">Mobil<span>Prof</span> / Yönetim</div><?php if(logged_in()):?><a href="?logout=1">Çıkış</a><?php endif;?></header>
<?php if(isset($fatal)):?><div class="notice err"><?=h($fatal)?></div>
<?php elseif($error):?><div class="notice err"><?=h($error)?></div><?php elseif($message):?><div class="notice"><?=h($message)?></div><?php endif;?>
<?php if(!isset($fatal) && $adminCount===0):?><section class="panel" style="max-width:480px;margin:8vh auto"><h1>İlk yönetici hesabı</h1><p class="muted">İlk kurulum için kullanıcı adı ve en az 12 karakterli şifre oluşturun.</p><form method="post"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="setup"><div class="field"><label>Kullanıcı adı</label><input name="username" minlength="3" maxlength="80" required></div><div class="field"><label>Şifre</label><input type="password" name="password" minlength="12" autocomplete="new-password" required></div><button class="btn">Yönetici oluştur</button></form></section>
<?php elseif(!isset($fatal) && !logged_in()):?><section class="panel" style="max-width:440px;margin:8vh auto"><h1>Yönetici girişi</h1><form method="post"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="login"><div class="field"><label>Kullanıcı adı</label><input name="username" autocomplete="username" required></div><div class="field"><label>Şifre</label><input type="password" name="password" autocomplete="current-password" required></div><button class="btn">Giriş yap</button></form></section>
<?php elseif(!isset($fatal)):?>
<section class="panel"><h1>İçerik yönetimi</h1><p class="muted">Gizlilik politikası ve kullanım koşullarını SQL veritabanından yönetin.</p></section>
<section class="panel"><h2><?=$edit?'Sayfayı düzenle':'Yeni sayfa'?></h2><form method="post"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?=h((string)($edit['id']??''))?>"><div class="grid"><div class="field"><label>Uygulama adı</label><input name="name" required value="<?=h((string)($edit['app_name']??''))?>"></div><div class="field"><label>Tür</label><select name="type"><option value="privacy" <?=($edit['page_type']??'privacy')==='privacy'?'selected':''?>>Gizlilik Politikası</option><option value="terms" <?=($edit['page_type']??'')==='terms'?'selected':''?>>Kullanım Koşulları</option></select></div><div class="field"><label>URL kısa adı</label><input name="slug" pattern="[a-z0-9]+(-[a-z0-9]+)*" required value="<?=h((string)($edit['slug']??''))?>"></div><div class="field"><label>İletişim e-postası</label><input type="email" name="email" required value="<?=h((string)($edit['email']??'support@mobilprof.store'))?>"></div></div><div class="field"><label>Metin</label><textarea name="body" required><?=h((string)($edit['body']??''))?></textarea></div><div class="actions"><button class="btn">Kaydet</button><?php if($edit):?><a class="btn secondary" href="./">İptal</a><?php endif;?></div></form></section>
<section class="panel"><h2>Yayınlanan sayfalar</h2><?php if(!$pages):?><p class="muted">Henüz sayfa yok.</p><?php endif;foreach($pages as $p):$path=($p['page_type']==='terms'?'terms':'privacy').'/'.$p['slug'];?><div class="item"><div><strong><?=h($p['app_name'])?> — <?=h($p['page_type'])?></strong><br><a class="url" target="_blank" rel="noopener" href="/<?=h($path)?>">/<?=h($path)?></a></div><div class="actions"><a class="btn secondary" href="?edit=<?=(int)$p['id']?>">Düzenle</a><form method="post" onsubmit="return confirm('Sayfa silinsin mi?')"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=(int)$p['id']?>"><button class="btn danger">Sil</button></form></div></div><?php endforeach;?></section>
<?php endif;?></div></body></html>
