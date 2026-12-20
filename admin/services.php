<?php
declare(strict_types=1);
session_start();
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
<style>
:root{color-scheme:dark;--bg:#0a0e19;--surface:#121a2b;--line:#26334a;--text:#eef2ff;--muted:#91a0b8;--accent:#8b78ff}*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--text);font:14px/1.55 system-ui,sans-serif}a{color:#b9adff;text-decoration:none}.wrap{max-width:1200px;margin:auto;padding:28px 20px 60px}.top{display:flex;justify-content:space-between;align-items:center;gap:15px;margin-bottom:24px}.brand{font-size:20px;font-weight:850}.brand span{color:#a99aff}.btn{display:inline-flex;align-items:center;justify-content:center;border:0;border-radius:10px;padding:10px 15px;background:linear-gradient(135deg,#9b88ff,#6652d9);color:white;font-weight:750;cursor:pointer}.btn.alt{background:#202c42;border:1px solid #34435c}.panel{background:var(--surface);border:1px solid var(--line);border-radius:16px;margin-bottom:18px;overflow:hidden}.head{padding:18px 20px;border-bottom:1px solid var(--line)}.head h1,.head h2{font-size:17px;margin:0}.head p{color:var(--muted);font-size:12px;margin:4px 0 0}.body{padding:20px}.stats{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:18px}.stat{padding:17px;border:1px solid var(--line);border-radius:13px;background:#121a2b}.stat small{color:var(--muted)}.stat strong{display:block;font-size:25px;margin-top:4px}.tabs{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:15px}.tabs a{padding:9px 12px;border:1px solid var(--line);border-radius:9px;background:#111827;color:#cbd5e8;font-size:12px}.tabs a.active{background:#302a58;border-color:#6658ad;color:#fff}.grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}.field{display:flex;flex-direction:column;gap:7px;margin-bottom:14px}.field label{font-size:11px;font-weight:800;color:#b9c4d8}.field input{width:100%;padding:11px 12px;border:1px solid #34435c;border-radius:9px;background:#0c1423;color:#eef2ff;font:inherit}.hint{font-size:11px;color:#8190a8}.section-title{font-size:13px;margin:22px 0 12px;color:#c7d1e4}.check{display:flex;gap:9px;align-items:center;margin:12px 0 18px;color:#d9e1f0;font-size:12px}.notice{padding:12px 14px;border-radius:10px;background:#123127;border:1px solid #285b4b;color:#a9f0d1;margin-bottom:16px}.notice.err{background:#351d29;border-color:#713044;color:#ffc0cc}table{width:100%;border-collapse:collapse;min-width:540px}th,td{text-align:left;padding:11px;border-bottom:1px solid var(--line);font-size:11px}th{color:var(--muted);font-size:10px}.table{overflow:auto}.badge{padding:3px 7px;border-radius:20px;background:#1b3b31;color:#8de3bc}.badge.err{background:#482431;color:#ffb5c3}.empty{color:var(--muted);padding:20px 0}@media(max-width:700px){.wrap{padding:18px 12px}.grid{grid-template-columns:1fr}.stats{grid-template-columns:1fr 1fr}.stat:last-child{grid-column:1/-1}}
.admin-sidebar{position:fixed;inset:0 auto 0 0;width:238px;padding:24px 15px;background:#0e1423;border-right:1px solid #26334a;display:flex;flex-direction:column;gap:8px;z-index:30;transition:transform .22s ease}.admin-sidebar .brand{display:block;padding:5px 10px 24px;color:#eef2ff;font-size:20px;font-weight:850}.admin-sidebar .brand span{color:#a99aff}.admin-sidebar .nav-label{padding:8px 11px;color:#71809a;font-size:10px;font-weight:800;letter-spacing:1.4px}.admin-sidebar a.nav-link{display:flex;align-items:center;padding:11px 12px;border-radius:10px;color:#aab6ca;font-weight:650;font-size:13px}.admin-sidebar a.nav-link:hover,.admin-sidebar a.nav-link.active{background:#242342;color:#fff}.admin-sidebar a.nav-link.active{box-shadow:inset 3px 0 #8b78ff}.admin-sidebar .logout{margin-top:auto}.wrap{margin-left:238px}.menu-toggle{display:none;border:1px solid #34435c;background:#202c42;color:#fff;border-radius:9px;padding:9px 12px;font:inherit;cursor:pointer}.sidebar-shade{display:none}@media(max-width:760px){.admin-sidebar{transform:translateX(-100%);box-shadow:20px 0 50px #0008}.admin-sidebar.open{transform:translateX(0)}.wrap{margin-left:0;padding-top:70px}.menu-toggle{display:inline-flex;position:fixed;top:13px;left:13px;z-index:40}.sidebar-shade.show{display:block;position:fixed;inset:0;background:#0008;z-index:25}}</style></head><body><aside class="admin-sidebar" id="adminSidebar"><a class="brand" href="./">Mobil<span>Prof</span></a><div class="nav-label">ÇALIŞMA ALANI</div><a class="nav-link" href="./">Genel Bakış</a><a class="nav-link" href="./#pages">Yayınlanan Sayfalar</a><a class="nav-link " href="apps.php?view=add#editor">Uygulama Ekle</a><a class="nav-link " href="apps.php?view=list">Uygulamalar</a><a class="nav-link active" href="services.php">Servis Ayarları</a><a class="nav-link logout" href="./?logout=1">Oturumu Kapat</a></aside><div class="sidebar-shade" id="sidebarShade"></div><button class="menu-toggle" id="adminMenuToggle" type="button" aria-label="Menüyü aç">☰ Menü</button><main class="wrap"><header class="top"><a class="brand" href="./">Mobil<span>Prof</span> / Servis Merkezi</a><a class="btn alt" href="apps.php">Uygulamalara dön</a></header>
<?php if($message):?><div class="notice"><?=h($message)?></div><?php endif;?><?php if($error):?><div class="notice err"><?=h($error)?></div><?php endif;?>
<div class="stats"><div class="stat"><small>Toplam API isteği</small><strong><?=number_format((int)$stats['total'])?></strong></div><div class="stat"><small>Son 24 saat</small><strong><?=number_format((int)$stats['day_count'])?></strong></div><div class="stat"><small>Hatalı yanıt</small><strong><?=number_format((int)$stats['errors'])?></strong></div></div>
<section class="panel"><div class="head"><h1>Uygulama servis ayarları</h1><p>Sürüm, reklam, destek ve Firebase bildirim bağlantı bilgileri.</p></div><div class="body">
<?php if(!$apps):?><div class="empty">Önce Uygulama Yönetimi bölümünden uygulama ekleyin.</div><?php else:?>
<nav class="tabs"><?php foreach($apps as $a):?><a class="<?=$item&&(int)$item['id']===(int)$a['id']?'active':''?>" href="?app=<?=(int)$a['id']?>"><?=h($a['app_name'])?></a><?php endforeach;?></nav>
<form method="post"><input type="hidden" name="app_id" value="<?=(int)$item['id']?>">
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
<p class="hint">MobilProf Servis Merkezi · Admin only</p></main><script>const adminSidebar=document.getElementById('adminSidebar'),adminShade=document.getElementById('sidebarShade');document.getElementById('adminMenuToggle').addEventListener('click',()=>{adminSidebar.classList.toggle('open');adminShade.classList.toggle('show')});adminShade.addEventListener('click',()=>{adminSidebar.classList.remove('open');adminShade.classList.remove('show')});</script></body></html>