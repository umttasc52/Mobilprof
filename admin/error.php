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
<style>
.error-page{max-width:1180px;margin:0 auto}
.error-back{display:inline-flex;align-items:center;gap:8px;margin:0 0 18px;color:#aebbd0;font-size:12px;font-weight:700}.error-back:hover{color:#fff}
.error-heading{display:flex;align-items:flex-end;justify-content:space-between;gap:18px;margin:0 0 22px}
.error-heading h1{font-size:27px;letter-spacing:-.8px;margin:0 0 5px}.error-heading p{margin:0;color:var(--muted);font-size:12px;overflow-wrap:anywhere}
.error-actions{display:flex;gap:8px;flex-wrap:wrap}.error-actions form{margin:0}
.error-action{min-height:40px;padding:9px 13px;border:1px solid var(--line);border-radius:10px;background:var(--surface2);color:#dce5f6;font-size:11px;font-weight:750;cursor:pointer}
.error-action:hover{border-color:#59658a;background:#202c42}.error-action.danger{border-color:#713044;background:#39212d;color:#ffb5c3}.error-action.danger:hover{background:#512638}
.error-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:13px;margin-bottom:20px}
.error-stat{min-width:0;padding:17px 18px;border:1px solid var(--line);border-radius:15px;background:linear-gradient(145deg,#151f33,#111827)}
.error-stat-top{display:flex;align-items:center;justify-content:space-between;gap:8px;color:var(--muted);font-size:11px;font-weight:700}
.error-stat-icon{width:31px;height:31px;display:grid;place-items:center;border-radius:9px;background:#302a58;color:#c5baff;font-weight:900}
.error-stat strong{display:block;margin-top:9px;font-size:27px;line-height:1.15;letter-spacing:-.7px}
.error-stat.error .error-stat-icon{background:#482431;color:#ffb5c3}.error-stat.warning .error-stat-icon{background:#493820;color:#f5ce83}
.error-log-panel{overflow:hidden;border:1px solid var(--line);border-radius:var(--radius);background:var(--surface)}
.error-log-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:17px 19px;border-bottom:1px solid var(--line)}
.error-log-head h2{margin:0;font-size:14px}.error-log-head span{color:var(--muted);font-size:11px}
.error-list{display:grid;gap:0}
.error-item{min-width:0;padding:17px 19px;border-bottom:1px solid var(--line);border-left:3px solid transparent}
.error-item:last-child{border-bottom:0}.error-item.unread{border-left-color:var(--accent);background:linear-gradient(90deg,#8b78ff0b,transparent 38%)}
.error-item-top{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:10px}
.error-meta{display:flex;align-items:center;gap:7px;flex-wrap:wrap;min-width:0;color:var(--muted);font-size:10px}
.error-level{display:inline-flex;align-items:center;padding:4px 8px;border:1px solid #713044;border-radius:7px;background:#482431;color:#ffb5c3;font-size:9px;font-weight:850;letter-spacing:.45px;text-transform:uppercase}
.error-level.warning{border-color:#70552a;background:#493820;color:#f5ce83}.error-level.info{border-color:#31567a;background:#1b344c;color:#9bcaff}
.error-unread{color:#b9adff;font-size:10px;font-weight:750;white-space:nowrap}
.error-message{color:#eef2ff;font-size:13px;font-weight:650;line-height:1.6;white-space:pre-wrap;overflow-wrap:anywhere}
.error-device{display:flex;gap:7px;flex-wrap:wrap;margin-top:9px}.error-device span{max-width:100%;padding:4px 7px;border:1px solid #263650;border-radius:6px;background:#0c1423;color:#91a0b9;font-size:10px;overflow-wrap:anywhere}
.error-item details{margin-top:12px;border:1px solid #293750;border-radius:9px;background:#0c1423;overflow:hidden}
.error-item summary{padding:10px 12px;color:#b8c4d8;font-size:11px;font-weight:700;cursor:pointer}
.error-item pre{margin:0;padding:13px;border-top:1px solid #293750;color:#cbd7e9;font:11px/1.6 ui-monospace,SFMono-Regular,Consolas,monospace;white-space:pre-wrap;overflow-wrap:anywhere;max-height:320px;overflow:auto}
.error-empty{display:grid;justify-items:center;text-align:center;padding:48px 20px;color:var(--muted)}
.error-empty-mark{width:48px;height:48px;display:grid;place-items:center;margin-bottom:12px;border-radius:14px;background:#1b3b31;color:#8de3bc;font-size:22px}
.error-empty strong{color:#e4e9f5;font-size:13px}.error-empty p{margin:5px 0 0;font-size:11px}
@media(max-width:760px){.error-heading{align-items:stretch;flex-direction:column}.error-heading h1{font-size:24px}.error-actions{display:grid;grid-template-columns:1fr 1fr}.error-action{width:100%;padding:9px 7px}.error-stats{gap:8px}.error-stat{padding:13px}.error-stat strong{font-size:23px}.error-log-head,.error-item{padding:14px}.error-item-top{align-items:flex-start;flex-direction:column;gap:7px}}
@media(max-width:390px){.error-stats{grid-template-columns:1fr 1fr}.error-stat:last-child{grid-column:1/-1}.error-actions{grid-template-columns:1fr}.error-log-head{align-items:flex-start;flex-direction:column}}
</style></head>
<body><div class="layout"><?php require __DIR__.'/menu.php';?><main class="main">
<header class="topbar"><div style="display:flex;align-items:center;gap:12px"><button class="mobile-menu" id="menuToggle" aria-label="Menüyü aç"><svg viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button><div class="crumb">MobilProf <span style="color:#53617a">/</span> <strong>Hata kayıtları</strong></div></div></header>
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