<?php
declare(strict_types=1);
if(session_status()!==PHP_SESSION_ACTIVE){ini_set('session.use_strict_mode','1');ini_set('session.use_only_cookies','1');session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off','httponly'=>true,'samesite'=>'Strict']);session_start();}
require_once dirname(__DIR__,2).'/config/database.php';
function eh(string $v):string{return htmlspecialchars($v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
if(!isset($_SESSION['admin_id'])){header('Location: ./');exit;}
if(empty($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(32));
$csrf=$_SESSION['csrf'];
$pdo=db();$slug=trim((string)($_GET['app']??''));
$st=$pdo->prepare('SELECT id,app_name,slug,package_name FROM apps WHERE slug=? LIMIT 1');$st->execute([$slug]);$app=$st->fetch(PDO::FETCH_ASSOC);
if(!$app){http_response_code(404);exit('Uygulama bulunamadı.');}
$pdo->exec("CREATE TABLE IF NOT EXISTS app_errors (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,app_slug VARCHAR(160) NOT NULL,level VARCHAR(12) NOT NULL DEFAULT 'error',message VARCHAR(4000) NOT NULL,stack TEXT NULL,source VARCHAR(100) NULL,app_version VARCHAR(50) NULL,device VARCHAR(180) NULL,is_read TINYINT(1) NOT NULL DEFAULT 0,created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(id),KEY idx_app_errors_slug_created(app_slug,created_at),KEY idx_app_errors_read(app_slug,is_read)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals($csrf,$_POST['csrf']??'')){http_response_code(419);exit('Oturum doğrulaması başarısız.');}
 if(($_POST['action']??'')==='logout'){
  $_SESSION=[];
  if(ini_get('session.use_cookies')){
   $p=session_get_cookie_params();
   setcookie(session_name(),'',time()-42000,$p['path'],$p['domain'],$p['secure'],$p['httponly']);
  }
  session_destroy();
  header('Location: ./');exit;
 }
 if(($_POST['action']??'')==='read'){$st=$pdo->prepare('UPDATE app_errors SET is_read=1 WHERE app_slug=?');$st->execute([$slug]);}
 if(($_POST['action']??'')==='clear'){$st=$pdo->prepare('DELETE FROM app_errors WHERE app_slug=?');$st->execute([$slug]);}
 header('Location: error.php?app='.rawurlencode($slug));exit;
}
$st=$pdo->prepare("SELECT * FROM app_errors WHERE app_slug=? ORDER BY created_at DESC,id DESC LIMIT 500");$st->execute([$slug]);$logs=$st->fetchAll(PDO::FETCH_ASSOC);
$unread=count(array_filter($logs,static fn($r)=>(int)$r['is_read']===0));
$errors=count(array_filter($logs,static fn($r)=>strtolower((string)$r['level'])==='error'));
$warnings=count(array_filter($logs,static fn($r)=>strtolower((string)$r['level'])==='warning'));
?><!doctype html>
<html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#0a0e19"><title><?=eh($app['app_name'])?> · Hata kayıtları | MobilProf</title><link rel="stylesheet" href="assets/admin.css?v=<?= (int)filemtime(__DIR__.'/assets/admin.css') ?>">
</head>
<body><div class="layout"><?php require __DIR__.'/menu.php';?><main class="main">
<header class="topbar"><div class="topbar-leading"><button class="mobile-menu" id="menuToggle" aria-label="Menüyü aç"><svg viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button><div class="crumb">MobilProf <span class="crumb-separator">/</span> <strong>Hata kayıtları</strong></div></div><div class="top-actions">
<div class="admin-menu-wrap">
<button class="profile profile-trigger" id="adminMenuToggle" type="button" aria-expanded="false" aria-controls="adminDropdown" aria-haspopup="true">
<span class="avatar">A</span><span class="profile-text"><strong>Yönetici</strong><small>Admin hesabı</small></span><svg class="profile-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
</button>
<div class="admin-dropdown" id="adminDropdown" hidden>
<button class="dropdown-action" type="button" id="clearCssCache"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 7v5h-5M4 17v-5h5"/><path d="M5.6 9A7 7 0 0 1 18 6l2 6M4 12l2 6a7 7 0 0 0 12.4-3"/></svg><span>CSS önbelleğini yenile</span></button>
<form class="top-logout" method="post"><input type="hidden" name="csrf" value="<?=eh($csrf)?>"><input type="hidden" name="action" value="logout"><button class="dropdown-action logout-action" type="submit"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3"/><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/></svg><span>Oturumu kapat</span></button></form>
</div></div>
</div></header>
<div class="content error-page">
<a class="error-back" href="apps.php?edit=<?=(int)$app['id']?>">← Uygulama düzenlemeye dön</a>
<div class="error-heading"><div><h1><?=eh($app['app_name'])?> hata kayıtları</h1><p><?=eh($app['package_name'])?> · En yeni 500 kayıt</p></div>
<div class="error-actions"><form method="post"><input type="hidden" name="csrf" value="<?=eh($csrf)?>"><input type="hidden" name="action" value="read"><button class="error-action" type="submit">Hepsini okundu işaretle</button></form><form method="post" onsubmit="return confirm('Bu uygulamanın tüm hata kayıtları silinsin mi?')"><input type="hidden" name="csrf" value="<?=eh($csrf)?>"><input type="hidden" name="action" value="clear"><button class="error-action danger" type="submit">Kayıtları temizle</button></form></div></div>
<section class="error-stats">
<div class="error-stat"><div class="error-stat-top"><span>Toplam kayıt</span><span class="error-stat-icon">≡</span></div><strong><?=count($logs)?></strong></div>
<div class="error-stat error"><div class="error-stat-top"><span>Hata</span><span class="error-stat-icon">!</span></div><strong><?=$errors?></strong></div>
<div class="error-stat warning"><div class="error-stat-top"><span>Uyarı</span><span class="error-stat-icon">△</span></div><strong><?=$warnings?></strong></div>
</section>
<section class="error-log-panel"><div class="error-log-head"><h2>Son hata ve olay kayıtları</h2><span><?=$unread?> okunmamış · <?=count($logs)?> kayıt gösteriliyor</span></div>
<div class="error-list"><?php if(!$logs):?><div class="error-empty"><div class="error-empty-mark">✓</div><strong>Henüz hata kaydı yok</strong><p>Bu uygulamadan gelen hata ve uyarılar burada görüntülenecek.</p></div><?php else:foreach($logs as $log):$level=strtolower((string)$log['level']);?><article class="error-item <?=!(int)$log['is_read']?'unread':''?>"><div class="error-item-top"><div class="error-meta"><span class="error-level <?=eh($level)?>"><?=eh($level)?></span><span><?=eh((string)$log['created_at'])?></span><?php if(!empty($log['source'])):?><span>· <?=eh((string)$log['source'])?></span><?php endif;?></div><?php if(!(int)$log['is_read']):?><span class="error-unread">● Okunmamış</span><?php endif;?></div>
<div class="error-message"><?=eh((string)$log['message'])?></div>
<div class="error-device"><?php if(!empty($log['app_version'])):?><span>Versiyon <?=eh((string)$log['app_version'])?></span><?php endif;?><?php if(!empty($log['device'])):?><span><?=eh((string)$log['device'])?></span><?php endif;?></div>
<?php if(!empty($log['stack'])):?><details><summary>Teknik detayları göster</summary><pre><?=eh((string)$log['stack'])?></pre></details><?php endif;?></article><?php endforeach;endif;?></div></section>
</div></main></div><script src="assets/admin.js" defer></script></body></html>