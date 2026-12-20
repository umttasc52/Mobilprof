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
function csrf(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function make_slug(string $name): string {
 $s=mb_strtolower(trim($name),'UTF-8');
 $s=strtr($s,['ı'=>'i','ğ'=>'g','ü'=>'u','ş'=>'s','ö'=>'o','ç'=>'c']);
 $s=iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$s) ?: $s;
 $s=preg_replace('/[^a-z0-9]+/','-',strtolower($s));
 return trim($s,'-') ?: 'uygulama';
}
if (!isset($_SESSION['admin_id'])) { header('Location: ./'); exit; }
$pdo=db();
$pdo->exec("CREATE TABLE IF NOT EXISTS apps (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, app_name VARCHAR(160) NOT NULL,
 slug VARCHAR(160) NOT NULL, package_name VARCHAR(255) NOT NULL,
 version_name VARCHAR(50) NOT NULL DEFAULT '1.0.0', version_code BIGINT UNSIGNED NOT NULL DEFAULT 1,
 icon_path VARCHAR(500) NULL, email VARCHAR(254) NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY (id), UNIQUE KEY uq_apps_slug (slug), UNIQUE KEY uq_apps_package (package_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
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
$error=''; $message=''; $edit=null;
if ($_SERVER['REQUEST_METHOD']==='POST') {
 if (!hash_equals($_SESSION['csrf']??'',$_POST['csrf']??'')) { http_response_code(419); exit('Oturum doğrulaması başarısız.'); }
 if (($_POST['action']??'') === 'logout') { $_SESSION=[]; if (ini_get('session.use_cookies')) { $p=session_get_cookie_params(); setcookie(session_name(), '', time()-42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']); } session_destroy(); header('Location: ./'); exit; }
 try {
  $action=$_POST['action']??'';
  if ($action==='save') {
   $id=(int)($_POST['id']??0); $name=trim((string)($_POST['app_name']??''));
   $package=trim((string)($_POST['package_name']??'')); $version=trim((string)($_POST['version_name']??'1.0.0'));
   $versionCode=(int)($_POST['version_code']??1); $email=trim((string)($_POST['email']??''));
   $privacy=trim((string)($_POST['privacy_body']??'')); $terms=trim((string)($_POST['terms_body']??''));
   $latestVersion=$version;
   $latestCode=$versionCode;
   $minimumCode=max(1,(int)($_POST['minimum_version_code']??1));
   $updateUrl=trim((string)($_POST['update_url']??''));
   $supportEmail=trim((string)($_POST['support_email']??$email));
   $admobApp=trim((string)($_POST['admob_app_id']??''));$admobBanner=trim((string)($_POST['admob_banner_id']??''));
   $admobInterstitial=trim((string)($_POST['admob_interstitial_id']??''));$admobRewarded=trim((string)($_POST['admob_rewarded_id']??''));
   $fcmProject=trim((string)($_POST['fcm_project_id']??''));$fcmTopic=trim((string)($_POST['notification_topic']??''));
   if($latestVersion===''||$minimumCode>$latestCode)throw new RuntimeException('Sürüm bilgilerini kontrol edin. Minimum sürüm, güncel sürümden büyük olamaz.');
   if($updateUrl!==''&&!filter_var($updateUrl,FILTER_VALIDATE_URL))throw new RuntimeException('Güncelleme adresi geçerli bir URL olmalı.');
   if($supportEmail!==''&&!filter_var($supportEmail,FILTER_VALIDATE_EMAIL))throw new RuntimeException('Destek e-postası geçerli değil.');
   if($name==='') throw new RuntimeException('Uygulama adı zorunludur.');
   if(!preg_match('/^[A-Za-z][A-Za-z0-9_]*(\.[A-Za-z][A-Za-z0-9_]*)+$/',$package)) throw new RuntimeException('Geçerli bir Android paket adı girin.');
   if($version===''||$versionCode<1||!filter_var($email,FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Sürüm veya e-posta bilgilerini kontrol edin.');
   $oldSlug='';$oldIcon='';
   if($id>0){$st=$pdo->prepare('SELECT slug,icon_path FROM apps WHERE id=?');$st->execute([$id]);$oldRow=$st->fetch(PDO::FETCH_ASSOC);$oldSlug=(string)($oldRow['slug']??'');$oldIcon=(string)($oldRow['icon_path']??'');if($oldSlug==='')throw new RuntimeException('Uygulama kaydı bulunamadı.');}
   $baseSlug=make_slug($name);$slug=$baseSlug;$n=2;
   while(true){$st=$pdo->prepare('SELECT id FROM apps WHERE slug=? AND id<>? LIMIT 1');$st->execute([$slug,$id]);if(!$st->fetchColumn())break;$slug=$baseSlug.'-'.$n++;}
   $iconPath=null;
   if(!empty($_FILES['icon']['name'])){
    if($_FILES['icon']['error']!==UPLOAD_ERR_OK||$_FILES['icon']['size']>3*1024*1024)throw new RuntimeException('İkon yüklenemedi. Maksimum boyut 3 MB.');
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($_FILES['icon']['tmp_name']);$ext=['image/png'=>'png','image/jpeg'=>'jpg','image/webp'=>'webp'];
    if(!isset($ext[$mime]))throw new RuntimeException('İkon PNG, JPG veya WebP olmalıdır.');
    $dir=dirname(__DIR__).'/applications/'.$slug;if(!is_dir($dir)&&!mkdir($dir,0755,true)&&!is_dir($dir))throw new RuntimeException('İkon klasörü oluşturulamadı.');
    $filename='icon.'.$ext[$mime];
    if(!move_uploaded_file($_FILES['icon']['tmp_name'],$dir.'/'.$filename))throw new RuntimeException('İkon kaydedilemedi.');
    $iconPath='/applications/'.$slug.'/'.$filename;
   }
   $newDir=dirname(__DIR__).'/applications/'.$slug;if(!is_dir($newDir)&&!mkdir($newDir,0755,true)&&!is_dir($newDir))throw new RuntimeException('Uygulama klasörü oluşturulamadı.');
   if($iconPath===null&&$oldIcon!==''&&strpos($oldIcon,'/applications/')!==0){$oldFile=dirname(__DIR__).$oldIcon;$oldExt=strtolower(pathinfo($oldFile,PATHINFO_EXTENSION));if(is_file($oldFile)&&in_array($oldExt,['png','jpg','webp'],true)){if(!copy($oldFile,$newDir.'/icon.'.$oldExt))throw new RuntimeException('Mevcut ikon yeni klasöre kopyalanamadı.');$iconPath='/applications/'.$slug.'/icon.'.$oldExt;}}
   if($iconPath===null&&$oldIcon!==''&&strpos($oldIcon,'/applications/')===0&&$oldSlug!==$slug){$oldFile=dirname(__DIR__).$oldIcon;$oldExt=strtolower(pathinfo($oldFile,PATHINFO_EXTENSION));if(is_file($oldFile)&&in_array($oldExt,['png','jpg','webp'],true)){if(!copy($oldFile,$newDir.'/icon.'.$oldExt))throw new RuntimeException('Mevcut ikon yeni klasöre kopyalanamadı.');$iconPath='/applications/'.$slug.'/icon.'.$oldExt;}}
   $pdo->beginTransaction();
   if($id>0){
    if($oldSlug!==$slug){$st=$pdo->prepare('UPDATE pages SET slug=? WHERE slug=?');$st->execute([$slug,$oldSlug]);}
    if($iconPath!==null){$st=$pdo->prepare('UPDATE apps SET app_name=?,slug=?,package_name=?,version_name=?,version_code=?,email=?,icon_path=? WHERE id=?');$st->execute([$name,$slug,$package,$version,$versionCode,$email,$iconPath,$id]);}
    else{$st=$pdo->prepare('UPDATE apps SET app_name=?,slug=?,package_name=?,version_name=?,version_code=?,email=? WHERE id=?');$st->execute([$name,$slug,$package,$version,$versionCode,$email,$id]);}
   }else{$st=$pdo->prepare('INSERT INTO apps(app_name,slug,package_name,version_name,version_code,email,icon_path) VALUES(?,?,?,?,?,?,?)');$st->execute([$name,$slug,$package,$version,$versionCode,$email,$iconPath]);$id=(int)$pdo->lastInsertId();}
   foreach(['privacy'=>$privacy,'terms'=>$terms] as $type=>$body){
    $st=$pdo->prepare('SELECT id FROM pages WHERE page_type=? AND slug=? LIMIT 1');
    $st->execute([$type,$slug]);
    $pageId=(int)($st->fetchColumn()?:0);
    if($body===''){
     if($pageId){$st=$pdo->prepare('DELETE FROM pages WHERE id=?');$st->execute([$pageId]);}
     continue;
    }
    if($pageId){
     $st=$pdo->prepare('UPDATE pages SET app_name=?,email=?,body=? WHERE id=?');
     $st->execute([$name,$email,$body,$pageId]);
    }else{
     $st=$pdo->prepare('INSERT INTO pages(app_name,slug,page_type,email,body) VALUES(?,?,?,?,?)');
     $st->execute([$name,$slug,$type,$email,$body]);
    }
   }
   $st=$pdo->prepare("INSERT INTO app_settings(app_id,latest_version_name,latest_version_code,minimum_version_code,update_url,force_update,admob_app_id,admob_banner_id,admob_interstitial_id,admob_rewarded_id,support_email,fcm_project_id,notification_topic) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE latest_version_name=VALUES(latest_version_name),latest_version_code=VALUES(latest_version_code),minimum_version_code=VALUES(minimum_version_code),update_url=VALUES(update_url),force_update=VALUES(force_update),admob_app_id=VALUES(admob_app_id),admob_banner_id=VALUES(admob_banner_id),admob_interstitial_id=VALUES(admob_interstitial_id),admob_rewarded_id=VALUES(admob_rewarded_id),support_email=VALUES(support_email),fcm_project_id=VALUES(fcm_project_id),notification_topic=VALUES(notification_topic)");
   $st->execute([$id,$latestVersion,$latestCode,$minimumCode,$updateUrl,(int)isset($_POST['force_update']),$admobApp,$admobBanner,$admobInterstitial,$admobRewarded,$supportEmail,$fcmProject,$fcmTopic]);
   $st=$pdo->prepare('SELECT app_name,slug,package_name,version_name,version_code,email,icon_path,created_at,updated_at FROM apps WHERE id=?');$st->execute([$id]);$appData=$st->fetch(PDO::FETCH_ASSOC);
   $dataDir=$newDir.'/data';if(!is_dir($dataDir)&&!mkdir($dataDir,0755,true)&&!is_dir($dataDir))throw new RuntimeException('Uygulama veri klasörü oluşturulamadı.');
   $json=json_encode(['app'=>$appData,'links'=>['api'=>'/api/v1/apps/'.$slug,'privacy'=>'/privacy/'.$slug,'terms'=>'/terms/'.$slug]],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
   if($json===false||file_put_contents($dataDir.'/app.json',$json,LOCK_EX)===false)throw new RuntimeException('Uygulama JSON dosyası yazılamadı.');
   foreach(['privacy'=>$privacy,'terms'=>$terms] as $type=>$body){$st=$pdo->prepare('SELECT body FROM pages WHERE page_type=? AND slug=? LIMIT 1');$st->execute([$type,$slug]);$stored=$st->fetchColumn();if($stored!==false)$body=(string)$stored;if($body!==''){if(file_put_contents($dataDir.'/'.$type.'.txt',$body,LOCK_EX)===false)throw new RuntimeException('Politika dosyası yazılamadı.');}else{@unlink($dataDir.'/'.$type.'.txt');}}
   $pdo->commit();header('Location: apps.php?saved=1');exit;
  }elseif($action==='delete'){
   $id=(int)($_POST['id']??0);$st=$pdo->prepare('SELECT slug FROM apps WHERE id=?');$st->execute([$id]);$slug=(string)$st->fetchColumn();
   if($slug!==''){$pdo->beginTransaction();$st=$pdo->prepare('DELETE FROM pages WHERE slug=?');$st->execute([$slug]);$st=$pdo->prepare('DELETE FROM apps WHERE id=?');$st->execute([$id]);$pdo->commit();$folder=dirname(__DIR__).'/applications/'.$slug;if(is_dir($folder)){ $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);foreach($it as $file){$file->isDir()?@rmdir($file->getPathname()):@unlink($file->getPathname());}@rmdir($folder);}}
   header('Location: apps.php?deleted=1');exit;
  }
 }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$error=$e instanceof PDOException&&(string)$e->getCode()==='23000'?'Bu paket adı zaten kullanılıyor.':$e->getMessage();}
}
if(isset($_GET['edit'])){$st=$pdo->prepare('SELECT a.*,s.latest_version_name,s.latest_version_code AS configured_version_code,s.minimum_version_code,s.update_url,s.force_update,s.admob_app_id,s.admob_banner_id,s.admob_interstitial_id,s.admob_rewarded_id,s.support_email,s.fcm_project_id,s.notification_topic FROM apps a LEFT JOIN app_settings s ON s.app_id=a.id WHERE a.id=?');$st->execute([(int)$_GET['edit']]);$edit=$st->fetch()?:null;if($edit){foreach(['privacy','terms'] as $type){$st=$pdo->prepare('SELECT body FROM pages WHERE page_type=? AND slug=? LIMIT 1');$st->execute([$type,$edit['slug']]);$edit[$type.'_body']=(string)($st->fetchColumn()?:'');}}}
$apps=$pdo->query('SELECT * FROM apps ORDER BY updated_at DESC')->fetchAll();
if(isset($_GET['saved']))$message='Uygulama kaydedildi. API adresi oluşturuldu.';
if(isset($_GET['deleted']))$message='Uygulama ve ilişkili politika kayıtları silindi.';
$view=(string)($_GET['view']??($edit?'add':'list'));$showEditor=($view==='add'||$edit!==null);$base='https://mobilprof.store';
?><!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Uygulama Yönetimi | MobilProf</title>
<link rel="stylesheet" href="assets/admin.css"></head><body><div class="layout">
<aside class="sidebar" id="sidebar">
<a class="logo" href="./"><div class="logo-mark">M</div><div class="logo-name">Mobil<span>Prof</span></div></a>
<div class="nav-label">ÇALIŞMA ALANI</div>
<nav class="nav">
<a href="./"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="8" height="8" rx="2"/><rect x="13" y="3" width="8" height="5" rx="2"/><rect x="13" y="10" width="8" height="11" rx="2"/><rect x="3" y="13" width="8" height="8" rx="2"/></svg>Genel Bakış</a>
<a href="apps.php?view=add#editor"><svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>Uygulama Ekle</a>
<a class="active" href="apps.php?view=list"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/></svg>Uygulamalar</a>
</nav>
<div class="nav-label" style="margin-top:25px">SİSTEM</div>
<nav class="nav"><a href="./#system"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.6a8 8 0 0 1-1.7 1l-.3 1.8h-2.8l-.3-1.8a8 8 0 0 1-1.7-1l-1.7.6-1.4-2.4L5.1 15a8 8 0 0 1 0-2Z"/></svg>Sistem Durumu</a></nav>
<div class="sidebar-bottom"><div class="side-status"><div class="status-line"><span class="dot"></span> Sistem aktif</div><p>Veritabanı bağlantısı kuruldu.</p></div></div>
</aside><main class="main"><header class="topbar"><div style="display:flex;align-items:center;gap:12px"><button class="mobile-menu" id="menuToggle" aria-label="Menüyü aç" aria-expanded="false"><svg viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button><div class="crumb">MobilProf <span style="color:#53617a">/</span> <strong>Uygulamalar</strong></div></div><div class="top-actions">
<div class="admin-menu-wrap">
<button class="profile profile-trigger" id="adminMenuToggle" type="button" aria-expanded="false" aria-controls="adminDropdown" aria-haspopup="true">
<span class="avatar">A</span><span class="profile-text"><strong>Yönetici</strong><small>Admin hesabı</small></span><svg class="profile-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
</button>
<div class="admin-dropdown" id="adminDropdown" hidden>
<button class="dropdown-action" type="button" id="clearCssCache"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 7v5h-5M4 17v-5h5"/><path d="M5.6 9A7 7 0 0 1 18 6l2 6M4 12l2 6a7 7 0 0 0 12.4-3"/></svg><span>CSS önbelleğini yenile</span></button>
<form class="top-logout" method="post"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="action" value="logout"><button class="dropdown-action logout-action" type="submit"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3"/><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/></svg><span>Oturumu kapat</span></button></form>
</div></div>
</div></header><div class="content">
<?php if($error):?><div class="notice err"><?=h($error)?></div><?php elseif($message):?><div class="notice"><?=h($message)?></div><?php endif;?>
<section class="panel"><div class="head"><h1>Uygulamalar</h1><p>Uygulama ekle; kısa URL ve API adresi otomatik oluşturulsun.</p></div><div class="body">
<?php if(!$apps):?><p class="hint">Henüz uygulama eklenmedi.</p><?php endif;?>
<?php foreach($apps as $a):?><div class="app"><?php if($a['icon_path']):?><img class="ico" src="<?=h($a['icon_path'])?>" alt=""><?php else:?><div class="ico"><?=h(strtoupper(substr($a['app_name'],0,1)))?></div><?php endif;?><div class="meta"><strong><a href="?edit=<?=(int)$a['id']?>&view=add#editor"><?=h($a['app_name'])?></a></strong><small><?=h($a['package_name'])?> · v<?=h($a['version_name'])?> (<?=h((string)$a['version_code'])?>) · /<?=h($a['slug'])?></small><small><a href="<?=h($base.'/api/v1/apps/'.$a['slug'])?>" target="_blank">API: <?=h($base.'/api/v1/apps/'.$a['slug'])?></a></small><small><a href="<?=h($base.'/privacy/'.$a['slug'])?>" target="_blank">Privacy</a> · <a href="<?=h($base.'/terms/'.$a['slug'])?>" target="_blank">Terms</a></small></div><div class="actions"><a class="mini" href="?edit=<?=(int)$a['id']?>&view=add#editor">Bilgileri düzenle</a><form method="post" onsubmit="return confirm('Uygulama ve politika kayıtları silinsin mi?')"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=(int)$a['id']?>"><button class="mini del">Sil</button></form></div></div><?php endforeach;?>
</div></section>
<?php if($showEditor):?><section class="panel" id="editor"><div class="head"><h2><?=$edit?'Uygulamayı düzenle':'Yeni uygulama ekle'?></h2><p>İkon, Privacy Policy ve Terms alanları isteğe bağlıdır. Sonradan ekleyebilirsin.</p></div><div class="body">
<form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?=h((string)($edit['id']??''))?>">
<div class="grid"><div class="field"><label>UYGULAMA ADI</label><input id="app_name" name="app_name" required maxlength="160" placeholder="Örnek Uygulama" value="<?=h((string)($edit['app_name']??''))?>"><span class="hint">URL kısa adı uygulama adından otomatik oluşturulur.</span></div><div class="field"><label>ANDROID PAKET ADI</label><input name="package_name" required placeholder="com.company.ornekuygulama" value="<?=h((string)($edit['package_name']??''))?>"></div><div class="field"><label>SÜRÜM ADI</label><input name="version_name" required placeholder="1.0.0" value="<?=h((string)($edit['version_name']??'1.0.0'))?>"></div><div class="field"><label>VERSION CODE</label><input type="number" min="1" name="version_code" required value="<?=h((string)($edit['version_code']??1))?>"></div><div class="field"><label>İLETİŞİM E-POSTASI</label><input type="email" name="email" required value="<?=h((string)($edit['email']??'support@mobilprof.store'))?>"></div></div>
<div class="field"><label>UYGULAMA İKONU (İSTEĞE BAĞLI · PNG / JPG / WEBP · MAKS. 3 MB)</label><input type="file" name="icon" accept="image/png,image/jpeg,image/webp"></div>
<div class="field"><label>PRIVACY POLICY METNİ (İSTEĞE BAĞLI)</label><textarea name="privacy_body" placeholder="İstersen daha sonra ekleyebilirsin..."><?=h((string)($edit['privacy_body']??''))?></textarea></div>
<div class="field"><label>TERMS OF SERVICE METNİ (İSTEĞE BAĞLI)</label><textarea name="terms_body" placeholder="İstersen daha sonra ekleyebilirsin..."><?=h((string)($edit['terms_body']??''))?></textarea></div>
<h3 class="section-title">Sürüm yönetimi</h3><div class="grid">
<input type="hidden" name="minimum_version_code" value="<?=h((string)($edit['minimum_version_code']??1))?>">
<div class="field"><label>GÜNCELLEME / PLAY STORE URL'Sİ</label><input type="url" name="update_url" value="<?=h((string)($edit['update_url']??''))?>" placeholder="https://play.google.com/store/apps/details?id=..."></div></div>
<label class="check"><input type="checkbox" name="force_update" value="1" <?=!empty($edit['force_update'])?'checked':''?>> Minimum sürümün altındaki kullanıcılar için zorunlu güncelleme</label>
<h3 class="section-title">AdMob reklam kimlikleri</h3><div class="grid">
<div class="field"><label>ADMOB APP ID</label><input name="admob_app_id" value="<?=h((string)($edit['admob_app_id']??''))?>"></div>
<div class="field"><label>BANNER AD UNIT ID</label><input name="admob_banner_id" value="<?=h((string)($edit['admob_banner_id']??''))?>"></div>
<div class="field"><label>INTERSTITIAL AD UNIT ID</label><input name="admob_interstitial_id" value="<?=h((string)($edit['admob_interstitial_id']??''))?>"></div>
<div class="field"><label>REWARDED AD UNIT ID</label><input name="admob_rewarded_id" value="<?=h((string)($edit['admob_rewarded_id']??''))?>"></div></div>
<h3 class="section-title">Destek ve bildirim bağlantısı</h3><div class="grid">
<div class="field"><label>DESTEK E-POSTASI</label><input type="email" name="support_email" value="<?=h((string)($edit['support_email']??$edit['email']??''))?>"></div>
<div class="field"><label>FIREBASE PROJECT ID</label><input name="fcm_project_id" value="<?=h((string)($edit['fcm_project_id']??''))?>"></div>
<div class="field"><label>FCM TOPIC</label><input name="notification_topic" value="<?=h((string)($edit['notification_topic']??''))?>"></div></div>
<p class="hint">Push gönderimi ve uygulama içi güncelleme kontrolü için Android tarafında entegrasyon gerekir. Firebase servis hesabı özel anahtarı burada saklanmaz.</p>
<button class="btn" type="submit"><?=$edit?'Değişiklikleri kaydet':'Uygulamayı oluştur'?></button> <?php if($edit):?><a class="btn alt" href="apps.php#editor">Vazgeç</a><?php endif;?></form>
<?php if($edit):?><div class="links"><strong>Oluşturulan API adresi</strong><code><?=$base?>/api/v1/apps/<?=h($edit['slug'])?></code><strong>Privacy ve Terms adresleri (metin eklenince aktif olur)</strong><code><?=$base?>/privacy/<?=h($edit['slug'])?></code><code><?=$base?>/terms/<?=h($edit['slug'])?></code></div><?php endif;?>
</div></section><?php endif;?>
<footer class="hint">MobilProf App Management · Public read-only API · Admin-only app editing</footer></div></main></div><script src="assets/admin.js" defer></script></body></html>