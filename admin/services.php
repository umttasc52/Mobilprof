<?php
declare(strict_types=1);
if (session_status() !== PHP_SESSION_ACTIVE) {
 ini_set('session.use_strict_mode','1');
 ini_set('session.use_only_cookies','1');
 session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off','httponly'=>true,'samesite'=>'Strict']);
 session_start();
}
if (empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(32));
require_once dirname(__DIR__, 2) . '/config/database.php';
if (!isset($_SESSION['admin_id'])) { header('Location: ./'); exit; }
function h(string $v): string { return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
$pdo = db();
$pdo->exec("CREATE TABLE IF NOT EXISTS app_settings (
 app_id BIGINT UNSIGNED NOT NULL,
 latest_version_name VARCHAR(50) NOT NULL DEFAULT '',
 latest_version_code BIGINT UNSIGNED NOT NULL DEFAULT 1,
 minimum_version_code BIGINT UNSIGNED NOT NULL DEFAULT 1,
 update_url VARCHAR(1000) NULL,
 force_update TINYINT(1) NOT NULL DEFAULT 0,
 admob_app_id VARCHAR(120) NULL,
 admob_banner_id VARCHAR(160) NULL,
 admob_interstitial_id VARCHAR(160) NULL,
 admob_rewarded_id VARCHAR(160) NULL,
 support_email VARCHAR(254) NULL,
 fcm_project_id VARCHAR(180) NULL,
 notification_topic VARCHAR(180) NULL,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY (app_id),
 CONSTRAINT fk_app_settings_app FOREIGN KEY (app_id) REFERENCES apps(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
$pdo->exec("CREATE TABLE IF NOT EXISTS api_requests (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 app_slug VARCHAR(160) NOT NULL,
 endpoint VARCHAR(40) NOT NULL,
 http_status SMALLINT UNSIGNED NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(id), KEY idx_api_created(created_at), KEY idx_api_slug(app_slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
$error=''; $message='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
 if (!hash_equals($_SESSION['csrf']??'', $_POST['csrf']??'')) { http_response_code(419); exit('Oturum doğrulaması başarısız.'); }
 if (($_POST['action']??'') === 'logout') { $_SESSION=[]; if (ini_get('session.use_cookies')) { $p=session_get_cookie_params(); setcookie(session_name(), '', time()-42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']); } session_destroy(); header('Location: ./'); exit; }
 try {
  $id=(int)($_POST['app_id']??0);
  $st=$pdo->prepare('SELECT id FROM apps WHERE id=?'); $st->execute([$id]);
  if (!$st->fetchColumn()) throw new RuntimeException('Uygulama bulunamadı.');
  $v=trim((string)($_POST['latest_version_name']??'')); $vc=max(1,(int)($_POST['latest_version_code']??1));
  $min=max(1,(int)($_POST['minimum_version_code']??1)); $url=trim((string)($_POST['update_url']??''));
  $support=trim((string)($_POST['support_email']??'')); $project=trim((string)($_POST['fcm_project_id']??'')); $topic=trim((string)($_POST['notification_topic']??''));
  if ($v==='' || $min>$vc) throw new RuntimeException('Sürüm bilgilerini kontrol edin. Minimum sürüm, güncel sürümden büyük olamaz.');
  if ($url!=='' && !filter_var($url,FILTER_VALIDATE_URL)) throw new RuntimeException('Güncelleme adresi geçerli bir URL olmalı.');
  if ($support!=='' && !filter_var($support,FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Destek e-postası geçerli değil.');
  $sql="INSERT INTO app_settings(app_id,latest_version_name,latest_version_code,minimum_version_code,update_url,force_update,admob_app_id,admob_banner_id,admob_interstitial_id,admob_rewarded_id,support_email,fcm_project_id,notification_topic)
  VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE latest_version_name=VALUES(latest_version_name),latest_version_code=VALUES(latest_version_code),minimum_version_code=VALUES(minimum_version_code),update_url=VALUES(update_url),force_update=VALUES(force_update),admob_app_id=VALUES(admob_app_id),admob_banner_id=VALUES(admob_banner_id),admob_interstitial_id=VALUES(admob_interstitial_id),admob_rewarded_id=VALUES(admob_rewarded_id),support_email=VALUES(support_email),fcm_project_id=VALUES(fcm_project_id),notification_topic=VALUES(notification_topic)";
  $st=$pdo->prepare($sql); $st->execute([$id,$v,$vc,$min,$url,(int)isset($_POST['force_update']),trim((string)($_POST['admob_app_id']??'')),trim((string)($_POST['admob_banner_id']??'')),trim((string)($_POST['admob_interstitial_id']??'')),trim((string)($_POST['admob_rewarded_id']??'')),$support,$project,$topic]);
  header('Location: services.php?app='.$id.'&saved=1'); exit;
 } catch(Throwable $e) { $error=$e->getMessage(); }
}
$apps=$pdo->query('SELECT a.*,s.latest_version_name,s.latest_version_code AS configured_version_code,s.minimum_version_code,s.update_url,s.force_update,s.admob_app_id,s.admob_banner_id,s.admob_interstitial_id,s.admob_rewarded_id,s.support_email,s.fcm_project_id,s.notification_topic FROM apps a LEFT JOIN app_settings s ON s.app_id=a.id ORDER BY a.app_name')->fetchAll(PDO::FETCH_ASSOC);
$selected=(int)($_GET['app']??($apps[0]['id']??0)); $item=null;
foreach($apps as $a) if((int)$a['id']===$selected){$item=$a;break;}
$stats=$pdo->query("SELECT COUNT(*) total, SUM(created_at >= NOW() - INTERVAL 24 HOUR) day_count, SUM(http_status >= 400) errors FROM api_requests")->fetch(PDO::FETCH_ASSOC) ?: ['total'=>0,'day_count'=>0,'errors'=>0];
$recent=$pdo->query('SELECT app_slug,endpoint,http_status,created_at FROM api_requests ORDER BY id DESC LIMIT 30')->fetchAll(PDO::FETCH_ASSOC);
if(isset($_GET['saved']))$message='Uygulama servis ayarları kaydedildi.';
$base='https://mobilprof.store';
?><!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Servis Merkezi | MobilProf</title>
<link rel="stylesheet" href="assets/admin.css"></head><body><aside class="sidebar" id="sidebar">
<a class="logo" href="./"><div class="logo-mark">M</div><div class="logo-name">Mobil<span>Prof</span></div></a>
<div class="nav-label">ÇALIŞMA ALANI</div><nav class="nav">
<a href="./"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="8" height="8" rx="2"/><rect x="13" y="3" width="8" height="5" rx="2"/><rect x="13" y="10" width="8" height="11" rx="2"/><rect x="3" y="13" width="8" height="8" rx="2"/></svg>Genel Bakış</a>

<a class="" href="apps.php?view=add#editor"><svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>Uygulama Ekle</a>
<a class="" href="apps.php?view=list"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/></svg>Uygulamalar</a>
<a class="active" href="services.php"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="m19 15 2 1-2 3-2-1-2 1v2h-4v-2l-2-1-2 1-2-3 2-1v-2l-2-1 2-3 2 1 2-1V7h4v2l2 1 2-1 2 3-2 1z"/></svg>Servis Ayarları</a>
</nav><div class="nav-label" style="margin-top:25px">SİSTEM</div><nav class="nav">
<a href="./#system"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.6a8 8 0 0 1-1.7 1l-.3 1.8h-2.8l-.3-1.8a8 8 0 0 1-1.7-1l-1.7.6-1.4-2.4L5.1 15a8 8 0 0 1 0-2Z"/></svg>Sistem Durumu</a>

</nav><div class="sidebar-bottom"><div class="side-status"><div class="status-line"><span class="dot"></span> Sistem aktif</div><p>Veritabanı bağlantısı kuruldu.</p></div></div></aside><main class="main"><header class="topbar"><div style="display:flex;align-items:center;gap:12px"><button class="mobile-menu" id="menuToggle" aria-label="Menüyü aç"><svg viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button><div class="crumb">MobilProf <span style="color:#53617a">/</span> <strong>Servis Ayarları</strong></div></div><div class="top-actions">
<div class="admin-menu-wrap">
<button class="profile profile-trigger" id="adminMenuToggle" type="button" aria-expanded="false" aria-controls="adminDropdown" aria-haspopup="true">
<span class="avatar">A</span><span class="profile-text"><strong>Yönetici</strong><small>Admin hesabı</small></span><svg class="profile-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
</button>
<div class="admin-dropdown" id="adminDropdown" hidden>
<button class="dropdown-action" type="button" id="clearCssCache"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 7v5h-5M4 17v-5h5"/><path d="M5.6 9A7 7 0 0 1 18 6l2 6M4 12l2 6a7 7 0 0 0 12.4-3"/></svg><span>CSS önbelleğini yenile</span></button>
<form class="top-logout" method="post"><input type="hidden" name="csrf" value="<?=h((string)($_SESSION['csrf']??''))?>"><input type="hidden" name="action" value="logout"><button class="dropdown-action logout-action" type="submit"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3"/><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/></svg><span>Oturumu kapat</span></button></form>
</div></div>
</div></header><div class="content">
<?php if($message):?><div class="notice"><?=h($message)?></div><?php endif;?><?php if($error):?><div class="notice err"><?=h($error)?></div><?php endif;?>
<div class="stats"><div class="stat"><small>Toplam API isteği</small><strong><?=number_format((int)$stats['total'])?></strong></div><div class="stat"><small>Son 24 saat</small><strong><?=number_format((int)$stats['day_count'])?></strong></div><div class="stat"><small>Hatalı yanıt</small><strong><?=number_format((int)$stats['errors'])?></strong></div></div>
<section class="panel"><div class="head"><h1>Uygulama servis ayarları</h1><p>Sürüm, reklam, destek ve Firebase bildirim bağlantı bilgileri.</p></div><div class="body">
<?php if(!$apps):?><div class="empty">Önce Uygulama Yönetimi bölümünden uygulama ekleyin.</div><?php else:?>
<nav class="tabs"><?php foreach($apps as $a):?><a class="<?=$item&&(int)$item['id']===(int)$a['id']?'active':''?>" href="?app=<?=(int)$a['id']?>"><?=h($a['app_name'])?></a><?php endforeach;?></nav>
<form method="post"><input type="hidden" name="csrf" value="<?=h((string)($_SESSION['csrf']??''))?>"><input type="hidden" name="app_id" value="<?=(int)$item['id']?>">
<h3 class="section-title">Sürüm yönetimi</h3><div class="grid">
<div class="field"><label>GÜNCEL SÜRÜM ADI</label><input name="latest_version_name" required value="<?=h((string)($item['latest_version_name']??$item['version_name']))?>"></div>
<div class="field"><label>GÜNCEL VERSION CODE</label><input type="number" min="1" name="latest_version_code" required value="<?=h((string)($item['configured_version_code']??$item['version_code']))?>"></div>
<div class="field"><label>İZİN VERİLEN EN DÜŞÜK VERSION CODE</label><input type="number" min="1" name="minimum_version_code" required value="<?=h((string)($item['minimum_version_code']??1))?>"></div>
<div class="field"><label>GÜNCELLEME / PLAY STORE URL'Sİ</label><input type="url" name="update_url" value="<?=h((string)($item['update_url']??''))?>" placeholder="https://play.google.com/store/apps/details?id=..."></div></div>
<label class="check"><input type="checkbox" name="force_update" value="1" <?=!empty($item['force_update'])?'checked':''?>> Minimum sürümün altındaki kullanıcılar için zorunlu güncelleme</label>
<h3 class="section-title">AdMob reklam kimlikleri</h3><div class="grid">
<div class="field"><label>ADMOB APP ID</label><input name="admob_app_id" value="<?=h((string)($item['admob_app_id']??''))?>"></div>
<div class="field"><label>BANNER AD UNIT ID</label><input name="admob_banner_id" value="<?=h((string)($item['admob_banner_id']??''))?>"></div>
<div class="field"><label>INTERSTITIAL AD UNIT ID</label><input name="admob_interstitial_id" value="<?=h((string)($item['admob_interstitial_id']??''))?>"></div>
<div class="field"><label>REWARDED AD UNIT ID</label><input name="admob_rewarded_id" value="<?=h((string)($item['admob_rewarded_id']??''))?>"></div></div>
<h3 class="section-title">Destek ve bildirim bağlantısı</h3><div class="grid">
<div class="field"><label>DESTEK E-POSTASI</label><input type="email" name="support_email" value="<?=h((string)($item['support_email']??$item['email']))?>"></div>
<div class="field"><label>FIREBASE PROJECT ID</label><input name="fcm_project_id" value="<?=h((string)($item['fcm_project_id']??''))?>"></div>
<div class="field"><label>FCM TOPIC</label><input name="notification_topic" value="<?=h((string)($item['notification_topic']??''))?>"></div></div>
<p class="hint">Bu ekranda bağlantı ve reklam ayarları saklanır. Push gönderimi ve uygulama içi güncelleme kontrolü için Android tarafında entegrasyon gerekir. Firebase servis hesabı özel anahtarı burada saklanmaz.</p>
<button class="btn" type="submit">Ayarları kaydet</button></form>
<?php endif;?></div></section>
<section class="panel"><div class="head"><h2>Son API istekleri</h2><p>Son 30 kayıt · IP veya kişisel veri tutulmaz.</p></div><div class="body"><?php if(!$recent):?><div class="empty">Henüz API isteği kaydedilmedi. Kayıtlar API kullanıldıkça oluşur.</div><?php else:?><div class="table"><table><thead><tr><th>UYGULAMA</th><th>ENDPOINT</th><th>HTTP</th><th>TARİH</th></tr></thead><tbody><?php foreach($recent as $r):?><tr><td><?=h($r['app_slug'])?></td><td><?=h($r['endpoint'])?></td><td><span class="badge <?=$r['http_status']>=400?'err':''?>"><?= (int)$r['http_status']?></span></td><td><?=h(date('d.m.Y H:i',strtotime($r['created_at'])))?></td></tr><?php endforeach;?></tbody></table></div><?php endif;?></div></section>
<p class="hint">MobilProf Servis Merkezi · Admin only</p></div></main><script src="assets/admin.js" defer></script></body></html>