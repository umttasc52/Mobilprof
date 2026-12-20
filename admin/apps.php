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
// Database schema is provisioned by versioned SQL migrations, not by page requests.
$error=''; $message=''; $edit=null; $newlyUploadedIcon=null;
if ($_SERVER['REQUEST_METHOD']==='POST') {
 if (!hash_equals($_SESSION['csrf']??'',$_POST['csrf']??'')) { http_response_code(419); exit('Oturum doğrulaması başarısız.'); }
 if (($_POST['action']??'') === 'logout') { $_SESSION=[]; if (ini_get('session.use_cookies')) { $p=session_get_cookie_params(); setcookie(session_name(), '', time()-42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']); } session_destroy(); header('Location: ./'); exit; }
 try {
  $action=isset($_POST['save_section'])?'save_section':($_POST['action']??'');
  if($action==='save_section'){
   $id=(int)($_POST['id']??0);if($id<1)throw new RuntimeException('Önce temel bilgileri kaydedip uygulamayı oluşturun.');
   $st=$pdo->prepare('SELECT slug FROM apps WHERE id=?');$st->execute([$id]);$slug=(string)$st->fetchColumn();if($slug==='')throw new RuntimeException('Uygulama kaydı bulunamadı.');
   $section=(string)($_POST['save_section']??'');
   if($section==='basic'){
    $name=trim((string)($_POST['app_name']??''));$package=trim((string)($_POST['package_name']??''));$version=trim((string)($_POST['version_name']??''));$versionCode=(int)($_POST['version_code']??0);$email=trim((string)($_POST['email']??''));$play=trim((string)($_POST['play_store_url']??''));
    if($name===''||!preg_match('/^[A-Za-z][A-Za-z0-9_]*(\\.[A-Za-z][A-Za-z0-9_]*)+$/',$package)||$version===''||$versionCode<1||!filter_var($email,FILTER_VALIDATE_EMAIL))throw new RuntimeException('Temel bilgileri kontrol edin.');
    if($play!==''&&(!filter_var($play,FILTER_VALIDATE_URL)||strtolower((string)parse_url($play,PHP_URL_SCHEME))!=='https'||strtolower((string)parse_url($play,PHP_URL_HOST))!=='play.google.com'))throw new RuntimeException('Google Play bağlantısı geçersiz.');
    $st=$pdo->prepare('UPDATE apps SET app_name=?,package_name=?,version_name=?,version_code=?,email=?,play_store_url=? WHERE id=?');$st->execute([$name,$package,$version,$versionCode,$email,$play?:null,$id]);$st=$pdo->prepare('UPDATE pages SET app_name=?,email=? WHERE slug=?');$st->execute([$name,$email,$slug]);
    if(!empty($_FILES['icon']['name'])){
     if($_FILES['icon']['error']!==UPLOAD_ERR_OK||$_FILES['icon']['size']>3*1024*1024)throw new RuntimeException('İkon yüklenemedi. Maksimum boyut 3 MB.');
     $mime=(new finfo(FILEINFO_MIME_TYPE))->file($_FILES['icon']['tmp_name']);$ext=['image/png'=>'png','image/jpeg'=>'jpg','image/webp'=>'webp'];
     if(!isset($ext[$mime]))throw new RuntimeException('İkon PNG, JPG veya WebP olmalıdır.');
     $dir=dirname(__DIR__).'/applications/'.$slug;if(!is_dir($dir)&&!mkdir($dir,0755,true)&&!is_dir($dir))throw new RuntimeException('İkon klasörü oluşturulamadı.');
     $filename='icon-'.bin2hex(random_bytes(6)).'.'.$ext[$mime];
     if(!move_uploaded_file($_FILES['icon']['tmp_name'],$dir.'/'.$filename))throw new RuntimeException('İkon kaydedilemedi.');
     $st=$pdo->prepare('UPDATE apps SET icon_path=? WHERE id=?');$st->execute(['/applications/'.$slug.'/'.$filename,$id]);
    }
   }elseif($section==='admob'){
    $values=[];foreach(['admob_app_id','admob_banner_id','admob_interstitial_id','admob_rewarded_id','admob_native_id','admob_app_open_id'] as $key)$values[$key]=trim((string)($_POST[$key]??''));
    if($values['admob_app_id']!==''&&!preg_match('/^ca-app-pub-[0-9]{16}~[0-9]{10}$/',$values['admob_app_id']))throw new RuntimeException('AdMob uygulama kimliği biçimi geçersiz.');
    foreach(array_slice($values,1) as $value)if($value!==''&&!preg_match('/^ca-app-pub-[0-9]{16}\\/[0-9]{10}$/',$value))throw new RuntimeException('AdMob reklam birimi kimliği biçimi geçersiz.');
    $st=$pdo->prepare('UPDATE apps SET admob_app_id=?,admob_banner_id=?,admob_interstitial_id=?,admob_rewarded_id=?,admob_native_id=?,admob_app_open_id=? WHERE id=?');$st->execute([...array_values($values),$id]);
   }elseif($section==='policy'){
    $st=$pdo->prepare('SELECT app_name,email FROM apps WHERE id=?');$st->execute([$id]);$meta=$st->fetch(PDO::FETCH_ASSOC);$name=(string)$meta['app_name'];$email=(string)$meta['email'];
    foreach(['privacy'=>'privacy_body','terms'=>'terms_body'] as $type=>$field){$body=trim((string)($_POST[$field]??''));$st=$pdo->prepare('SELECT id FROM pages WHERE page_type=? AND slug=? LIMIT 1');$st->execute([$type,$slug]);$pageId=(int)($st->fetchColumn()?:0);if($body===''){if($pageId){$st=$pdo->prepare('DELETE FROM pages WHERE id=?');$st->execute([$pageId]);}}elseif($pageId){$st=$pdo->prepare('UPDATE pages SET app_name=?,email=?,body=? WHERE id=?');$st->execute([$name,$email,$body,$pageId]);}else{$st=$pdo->prepare('INSERT INTO pages(app_name,slug,page_type,email,body) VALUES(?,?,?,?,?)');$st->execute([$name,$slug,$type,$email,$body]);}}
   }else{throw new RuntimeException('Kaydedilecek bölüm geçersiz.');}
   header('Location: apps.php?edit='.$id.'&section_saved='.$section);exit;
  }
  if ($action==='save') {
   $id=(int)($_POST['id']??0); $name=trim((string)($_POST['app_name']??''));
   $package=trim((string)($_POST['package_name']??'')); $version=trim((string)($_POST['version_name']??'1.0.0'));
   $versionCode=(int)($_POST['version_code']??1); $email=trim((string)($_POST['email']??''));
   $playStoreUrl=trim((string)($_POST['play_store_url']??''));
   $billingProductId=trim((string)($_POST['billing_product_id']??''));
   $billingEnabled=isset($_POST['billing_enabled'])?1:0;
   $billingProductName=trim((string)($_POST['billing_product_name']??'Reklamsız Sürüm'));
   $billingPriceLabel=trim((string)($_POST['billing_price_label']??''));
   $billingOfflineEnabled=isset($_POST['billing_offline_enabled'])?1:0;
   if($billingEnabled&&$billingProductId==='')throw new RuntimeException('Satın alma sistemi aktifken Google Play ürün kimliği zorunludur.');
   if($billingProductId!==''&&!preg_match('/^[a-z][a-z0-9_]{0,99}$/',$billingProductId))throw new RuntimeException('Google Play ürün kimliği biçimi geçersiz.');
   if(mb_strlen($billingProductName)>120||mb_strlen($billingPriceLabel)>80)throw new RuntimeException('Satın alma adı veya fiyat notu çok uzun.');
   $admobAppId=trim((string)($_POST['admob_app_id']??''));
   $admobBannerId=trim((string)($_POST['admob_banner_id']??''));
   $admobInterstitialId=trim((string)($_POST['admob_interstitial_id']??''));
   $admobRewardedId=trim((string)($_POST['admob_rewarded_id']??''));
   $admobNativeId=trim((string)($_POST['admob_native_id']??''));
   $admobAppOpenId=trim((string)($_POST['admob_app_open_id']??''));
   $privacy=trim((string)($_POST['privacy_body']??'')); $terms=trim((string)($_POST['terms_body']??''));
   if($name==='') throw new RuntimeException('Uygulama adı zorunludur.');
   if(!preg_match('/^[A-Za-z][A-Za-z0-9_]*(\.[A-Za-z][A-Za-z0-9_]*)+$/',$package)) throw new RuntimeException('Geçerli bir Android paket adı girin.');
   if($version===''||$versionCode<1||!filter_var($email,FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Sürüm veya e-posta bilgilerini kontrol edin.');
   if($playStoreUrl!==''&&(!filter_var($playStoreUrl,FILTER_VALIDATE_URL)||strtolower((string)parse_url($playStoreUrl,PHP_URL_SCHEME))!=='https'||strtolower((string)parse_url($playStoreUrl,PHP_URL_HOST))!=='play.google.com')) throw new RuntimeException('Google Play bağlantısı https://play.google.com adresinden olmalıdır.');
   if($admobAppId!==''&&!preg_match('/^ca-app-pub-[0-9]{16}~[0-9]{10}$/',$admobAppId))throw new RuntimeException('AdMob uygulama kimliği biçimi geçersiz.');
   foreach([$admobBannerId,$admobInterstitialId,$admobRewardedId,$admobNativeId,$admobAppOpenId] as $admobValue){if($admobValue!==''&&!preg_match('/^ca-app-pub-[0-9]{16}\/[0-9]{10}$/',$admobValue))throw new RuntimeException('AdMob reklam birimi kimliği biçimi geçersiz.');}
   $oldSlug='';$oldIcon='';
   if($id>0){$st=$pdo->prepare('SELECT slug,icon_path,billing_product_id,billing_enabled,billing_product_name,billing_price_label,billing_offline_enabled FROM apps WHERE id=?');$st->execute([$id]);$oldRow=$st->fetch(PDO::FETCH_ASSOC);$oldSlug=(string)($oldRow['slug']??'');$oldIcon=(string)($oldRow['icon_path']??'');$billingProductId=(string)($oldRow['billing_product_id']??$billingProductId);$billingEnabled=(int)($oldRow['billing_enabled']??$billingEnabled);$billingProductName=(string)($oldRow['billing_product_name']??$billingProductName);$billingPriceLabel=(string)($oldRow['billing_price_label']??$billingPriceLabel);$billingOfflineEnabled=(int)($oldRow['billing_offline_enabled']??$billingOfflineEnabled);if($oldSlug==='')throw new RuntimeException('Uygulama kaydı bulunamadı.');}
   $baseSlug=make_slug($name);$slug=$oldSlug!==''?$oldSlug:$baseSlug;$n=2;
   // Slugs are permanent API identifiers. Renaming an app must not break installed clients.
   if($oldSlug===''){
    while(true){$st=$pdo->prepare('SELECT id FROM apps WHERE slug=? AND id<>? LIMIT 1');$st->execute([$slug,$id]);if(!$st->fetchColumn())break;$slug=$baseSlug.'-'.$n++;}
   }
   $iconPath=null;
   if(!empty($_FILES['icon']['name'])){
    if($_FILES['icon']['error']!==UPLOAD_ERR_OK||$_FILES['icon']['size']>3*1024*1024)throw new RuntimeException('İkon yüklenemedi. Maksimum boyut 3 MB.');
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($_FILES['icon']['tmp_name']);$ext=['image/png'=>'png','image/jpeg'=>'jpg','image/webp'=>'webp'];
    if(!isset($ext[$mime]))throw new RuntimeException('İkon PNG, JPG veya WebP olmalıdır.');
    $dir=dirname(__DIR__).'/applications/'.$slug;if(!is_dir($dir)&&!mkdir($dir,0755,true)&&!is_dir($dir))throw new RuntimeException('İkon klasörü oluşturulamadı.');
    $filename='icon-'.bin2hex(random_bytes(6)).'.'.$ext[$mime];
    if(!move_uploaded_file($_FILES['icon']['tmp_name'],$dir.'/'.$filename))throw new RuntimeException('İkon kaydedilemedi.');
    $iconPath='/applications/'.$slug.'/'.$filename;
    $newlyUploadedIcon=dirname(__DIR__).$iconPath;
   }
   $newDir=dirname(__DIR__).'/applications/'.$slug;if(!is_dir($newDir)&&!mkdir($newDir,0755,true)&&!is_dir($newDir))throw new RuntimeException('Uygulama klasörü oluşturulamadı.');
   if($iconPath===null&&$oldIcon!==''&&strpos($oldIcon,'/applications/')!==0){$oldFile=dirname(__DIR__).$oldIcon;$oldExt=strtolower(pathinfo($oldFile,PATHINFO_EXTENSION));if(is_file($oldFile)&&in_array($oldExt,['png','jpg','webp'],true)){if(!copy($oldFile,$newDir.'/icon.'.$oldExt))throw new RuntimeException('Mevcut ikon yeni klasöre kopyalanamadı.');$iconPath='/applications/'.$slug.'/icon.'.$oldExt;}}
   if($iconPath===null&&$oldIcon!==''&&strpos($oldIcon,'/applications/')===0&&$oldSlug!==$slug){$oldFile=dirname(__DIR__).$oldIcon;$oldExt=strtolower(pathinfo($oldFile,PATHINFO_EXTENSION));if(is_file($oldFile)&&in_array($oldExt,['png','jpg','webp'],true)){if(!copy($oldFile,$newDir.'/icon.'.$oldExt))throw new RuntimeException('Mevcut ikon yeni klasöre kopyalanamadı.');$iconPath='/applications/'.$slug.'/icon.'.$oldExt;}}
   $pdo->beginTransaction();
   if($id>0){
    if($oldSlug!==$slug){
     $st=$pdo->prepare('UPDATE pages SET slug=? WHERE slug=?');$st->execute([$slug,$oldSlug]);
     // Keep the app's monitoring history attached to its renamed slug.
     $st=$pdo->prepare('UPDATE app_errors SET app_slug=? WHERE app_slug=?');$st->execute([$slug,$oldSlug]);
     // Merge any legacy rate-limit rows without violating the composite primary key.
     $st=$pdo->prepare('INSERT INTO api_error_rate_limits(app_slug,ip_hash,window_started_at,request_count) SELECT ?,ip_hash,window_started_at,request_count FROM api_error_rate_limits WHERE app_slug=? ON DUPLICATE KEY UPDATE window_started_at=GREATEST(window_started_at,VALUES(window_started_at)),request_count=GREATEST(request_count,VALUES(request_count))');
     $st->execute([$slug,$oldSlug]);
     $st=$pdo->prepare('DELETE FROM api_error_rate_limits WHERE app_slug=?');$st->execute([$oldSlug]);
     $st=$pdo->prepare('UPDATE api_rate_limits SET app_slug=? WHERE app_slug=?');$st->execute([$slug,$oldSlug]);
     $st=$pdo->prepare('UPDATE app_purchases SET app_slug=? WHERE app_slug=?');$st->execute([$slug,$oldSlug]);
     $st=$pdo->prepare('UPDATE app_purchase_events SET app_slug=? WHERE app_slug=?');$st->execute([$slug,$oldSlug]);
     $st=$pdo->prepare('UPDATE app_billing_products SET app_slug=? WHERE app_slug=?');$st->execute([$slug,$oldSlug]);
    }
    $st=$pdo->prepare('UPDATE apps SET app_name=?,slug=?,package_name=?,version_name=?,version_code=?,email=?,play_store_url=?,admob_app_id=?,admob_banner_id=?,admob_interstitial_id=?,admob_rewarded_id=?,admob_native_id=?,admob_app_open_id=?,billing_product_id=?,billing_enabled=?,billing_product_name=?,billing_price_label=?,billing_offline_enabled=?'.($iconPath!==null?',icon_path=?':'').' WHERE id=?');
    $params=[$name,$slug,$package,$version,$versionCode,$email,$playStoreUrl?:null,$admobAppId?:null,$admobBannerId?:null,$admobInterstitialId?:null,$admobRewardedId?:null,$admobNativeId?:null,$admobAppOpenId?:null,$billingProductId?:null,$billingEnabled,$billingProductName?:null,$billingPriceLabel?:null,$billingOfflineEnabled];
    if($iconPath!==null)$params[]=$iconPath;
    $params[]=$id;$st->execute($params);
   }else{$st=$pdo->prepare('INSERT INTO apps(app_name,slug,package_name,version_name,version_code,email,icon_path,play_store_url,admob_app_id,admob_banner_id,admob_interstitial_id,admob_rewarded_id,admob_native_id,admob_app_open_id,billing_product_id,billing_enabled,billing_product_name,billing_price_label,billing_offline_enabled) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');$st->execute([$name,$slug,$package,$version,$versionCode,$email,$iconPath,$playStoreUrl?:null,$admobAppId?:null,$admobBannerId?:null,$admobInterstitialId?:null,$admobRewardedId?:null,$admobNativeId?:null,$admobAppOpenId?:null,$billingProductId?:null,$billingEnabled,$billingProductName?:null,$billingPriceLabel?:null,$billingOfflineEnabled]);$id=(int)$pdo->lastInsertId();}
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
   $st=$pdo->prepare('SELECT app_name,slug,package_name,version_name,version_code,email,icon_path,play_store_url,admob_app_id,admob_banner_id,admob_interstitial_id,admob_rewarded_id,admob_native_id,admob_app_open_id,billing_product_id,billing_enabled,billing_product_name,billing_price_label,billing_offline_enabled,created_at,updated_at FROM apps WHERE id=?');$st->execute([$id]);$appData=$st->fetch(PDO::FETCH_ASSOC);
   $dataDir=$newDir.'/data';if(!is_dir($dataDir)&&!mkdir($dataDir,0755,true)&&!is_dir($dataDir))throw new RuntimeException('Uygulama veri klasörü oluşturulamadı.');
   $json=json_encode(['app'=>$appData,'links'=>['api'=>'/api/v1/apps/'.$slug,'privacy'=>'/privacy/'.$slug,'terms'=>'/terms/'.$slug]],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
   if($json===false||file_put_contents($dataDir.'/app.json',$json,LOCK_EX)===false)throw new RuntimeException('Uygulama JSON dosyası yazılamadı.');
   foreach(['privacy'=>$privacy,'terms'=>$terms] as $type=>$body){$st=$pdo->prepare('SELECT body FROM pages WHERE page_type=? AND slug=? LIMIT 1');$st->execute([$type,$slug]);$stored=$st->fetchColumn();if($stored!==false)$body=(string)$stored;if($body!==''){if(file_put_contents($dataDir.'/'.$type.'.txt',$body,LOCK_EX)===false)throw new RuntimeException('Politika dosyası yazılamadı.');}else{@unlink($dataDir.'/'.$type.'.txt');}}
   $pdo->commit();
   if($oldIcon!==''&&$iconPath!==null&&$oldIcon!==$iconPath&&strpos($oldIcon,'/applications/')===0){$oldFile=dirname(__DIR__).$oldIcon;if(is_file($oldFile))@unlink($oldFile);}
   $newlyUploadedIcon=null;
   header('Location: apps.php?saved=1');exit;
  }elseif($action==='delete'){
   $id=(int)($_POST['id']??0);$st=$pdo->prepare('SELECT slug FROM apps WHERE id=?');$st->execute([$id]);$slug=(string)$st->fetchColumn();
   if($slug!==''){
    $pdo->beginTransaction();
    $st=$pdo->prepare('DELETE FROM pages WHERE slug=?');$st->execute([$slug]);
    $st=$pdo->prepare('DELETE FROM app_errors WHERE app_slug=?');$st->execute([$slug]);
    $st=$pdo->prepare('DELETE FROM api_error_rate_limits WHERE app_slug=?');$st->execute([$slug]);
    $st=$pdo->prepare('DELETE FROM api_rate_limits WHERE app_slug=?');$st->execute([$slug]);
    $st=$pdo->prepare('DELETE FROM app_purchase_events WHERE app_slug=?');$st->execute([$slug]);
    $st=$pdo->prepare('DELETE FROM app_billing_products WHERE app_slug=?');$st->execute([$slug]);
    $st=$pdo->prepare('DELETE FROM app_purchases WHERE app_slug=?');$st->execute([$slug]);
    $st=$pdo->prepare('DELETE FROM apps WHERE id=?');$st->execute([$id]);
    $pdo->commit();
    $folder=dirname(__DIR__).'/applications/'.$slug;
    if(is_dir($folder)){
     $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);
     foreach($it as $file){$file->isDir()?@rmdir($file->getPathname()):@unlink($file->getPathname());}
     @rmdir($folder);
    }
   }
   header('Location: apps.php?deleted=1');exit;
  }
 }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();if($newlyUploadedIcon!==null&&is_file($newlyUploadedIcon))@unlink($newlyUploadedIcon);$error=$e instanceof PDOException&&(string)$e->getCode()==='23000'?'Bu paket adı zaten kullanılıyor.':$e->getMessage();}
}
if(isset($_GET['edit'])){$st=$pdo->prepare('SELECT * FROM apps WHERE id=?');$st->execute([(int)$_GET['edit']]);$edit=$st->fetch()?:null;if($edit){foreach(['privacy','terms'] as $type){$st=$pdo->prepare('SELECT body FROM pages WHERE page_type=? AND slug=? LIMIT 1');$st->execute([$type,$edit['slug']]);$edit[$type.'_body']=(string)($st->fetchColumn()?:'');}}}
$apps=$pdo->query('SELECT * FROM apps ORDER BY updated_at DESC')->fetchAll();
if(isset($_GET['saved']))$message='Uygulama kaydedildi.';
if(isset($_GET['section_saved']))$message='Bölüm başarıyla kaydedildi: '.(string)$_GET['section_saved'];
if(isset($_GET['deleted']))$message='Uygulama ve ilişkili politika kayıtları silindi.';
$view=(string)($_GET['view']??($edit?'add':'list'));$showEditor=($view==='add'||$edit!==null);$base='https://mobilprof.store';
?><!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Uygulama Yönetimi | MobilProf</title>
<link rel="stylesheet" href="assets/admin.css?v=<?= (int)filemtime(__DIR__ . '/assets/admin.css') ?>"></head><body><div class="layout">
<?php require __DIR__ . '/menu.php'; ?><main class="main"><header class="topbar"><div class="topbar-leading"><button class="mobile-menu" id="menuToggle" aria-label="Menüyü aç" aria-expanded="false"><svg viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button><div class="crumb">MobilProf <span class="crumb-separator">/</span> <strong>Uygulamalar</strong></div></div><div class="top-actions">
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
<?php if(!$showEditor): ?>
<section class="apps-dashboard">
  <div class="apps-hero">
    <div><h1>Uygulamalar</h1></div>
    <a class="apps-add-btn" href="apps.php?view=add"><span>＋</span> Yeni uygulama ekle</a>
  </div>
  <div class="apps-summary">
    <div class="apps-summary-icon">▦</div>
    <div><strong><?=count($apps)?></strong><span>Kayıtlı uygulama</span></div>
    <div class="apps-summary-note">Yönetim paneli</div>
  </div>
  <?php if(!$apps):?>
    <div class="apps-empty"><div class="apps-empty-icon">＋</div><h2>Henüz uygulama eklenmedi</h2><a class="apps-add-btn" href="apps.php?view=add">İlk uygulamayı ekle</a></div>
  <?php else:?>
    <div class="apps-list-heading"><div><h2>Uygulama listen</h2><p><?=count($apps)?> uygulama kayıtlı</p></div></div>
    <div class="apps-card-list">
    <?php foreach($apps as $a):?>
      <article class="app-card">
        <div class="app-card-top">
          <?php if($a['icon_path']):?><img class="app-card-icon" src="<?=h($a['icon_path'])?>" alt=""><?php else:?><div class="app-card-icon app-card-fallback"><?=h(strtoupper(substr($a['app_name'],0,1)))?></div><?php endif;?>
          <div class="app-card-title"><h3><?=h($a['app_name'])?></h3><span><?=h($a['slug'])?></span></div>
          <div class="app-card-actions"><a class="app-error-btn" href="error.php?app=<?=rawurlencode((string)$a['slug'])?>">Hata kayıtları</a><a class="app-edit-btn" href="?edit=<?=(int)$a['id']?>"><span>✎</span> Düzenle</a></div>
        </div>
        <div class="app-card-meta">
          <div><span>Paket adı</span><strong><?=h($a['package_name'])?></strong></div>
        </div>
      </article>
    <?php endforeach;?>
    </div>
  <?php endif;?>
</section>
<?php endif;?>
<?php if($showEditor):?><section class="editor-page"><div class="editor-top"><a class="back-link" href="apps.php">← Uygulama listesine dön</a><div class="editor-heading"><div><h1><?=$edit?'Uygulamayı düzenle':'Yeni uygulama oluştur'?></h1></div><?php if($edit):?><div class="editor-app-chip"><?php if(!empty($edit['icon_path'])):?><img src="<?=h((string)$edit['icon_path'])?>" alt=""><?php else:?><span><?=h(strtoupper(substr((string)$edit['app_name'],0,1)))?></span><?php endif;?><strong><?=h((string)$edit['app_name'])?></strong></div><?php endif;?></div></div><div class="editor-layout"><div class="editor-form panel"><div class="body">
<form method="post" enctype="multipart/form-data" class="app-editor-form"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?=h((string)($edit['id']??''))?>">
<details class="editor-accordion editor-section app-section"><summary><span class="section-summary"><span class="section-number">01</span><span><strong>Temel bilgiler</strong><small>Uygulamanın adı, Android kimliği ve sürüm bilgileri.</small></span></span></summary><div class="editor-accordion-body">
<div class="grid"><div class="field"><label for="app_name">UYGULAMA ADI</label><input id="app_name" name="app_name" required maxlength="160" placeholder="Örnek Uygulama" value="<?=h((string)($edit['app_name']??''))?>"><small>Panelde ve uygulama bilgilerinde görünecek ad.</small></div><div class="field"><label>ANDROID PAKET ADI</label><input name="package_name" required placeholder="com.company.ornekuygulama" value="<?=h((string)($edit['package_name']??''))?>"><small>Android projesindeki applicationId ile aynı olmalı.</small></div><div class="field"><label>SÜRÜM ADI</label><input name="version_name" required placeholder="1.0.0" value="<?=h((string)($edit['version_name']??'1.0.0'))?>"></div><div class="field"><label>VERSION CODE</label><input type="number" min="1" name="version_code" required value="<?=h((string)($edit['version_code']??1))?>"><small>Her yeni sürümde artırılmalıdır.</small></div><div class="field"><label>İLETİŞİM E-POSTASI</label><input type="email" name="email" required value="<?=h((string)($edit['email']??'support@mobilprof.store'))?>"></div><div class="field"><label>GOOGLE PLAY STORE LİNKİ</label><input type="url" name="play_store_url" maxlength="500" placeholder="https://play.google.com/store/apps/details?id=com.company.app" value="<?=h((string)($edit['play_store_url']??''))?>"><small>Uygulama yayınlandığında ekleyebilirsin.</small></div></div>
<div class="field icon-upload-field"><label>UYGULAMA İKONU</label><input type="file" name="icon" accept="image/png,image/jpeg,image/webp"><small>İsteğe bağlı. PNG, JPG veya WebP; en fazla 3 MB.</small></div>
<div class="editor-section-actions"><button class="btn" type="submit" name="save_section" value="basic" <?=!$edit?'disabled':''?>>Temel bilgileri kaydet</button></div>
</div></details>
<details class="editor-accordion editor-section"><summary><span class="section-summary"><span class="section-number">02</span><span><strong>Satın alma sistemi</strong><small>Bu uygulamanın tek seferlik, abonelik ve tüketilebilir ürünlerini ayrı yönet.</small></span></span></summary><div class="editor-accordion-body"><p class="billing-note">Ürün kimlikleri, yetki anahtarları, çevrimdışı erişim ve servis etkinleştirme ayarları ayrı ekranda yönetilir. Önce uygulamayı kaydetmelisin.</p><div class="editor-section-actions"><a class="btn alt" href="billing.php?app_id=<?=(int)($edit['id']??0)?>" <?=!$edit?'aria-disabled="true"':''?>>Satın alma ürünlerini yönet</a></div></div></details>
<details class="editor-accordion editor-section"><summary><span class="section-summary"><span class="section-number">03</span><span><strong>Reklam ayarları · AdMob</strong><small>Uygulama ve reklam birimi kimliklerini yönet.</small></span></span></summary><div class="editor-accordion-body">
<div class="field"><label>ADMOB UYGULAMA KİMLİĞİ</label><input name="admob_app_id" maxlength="100" placeholder="ca-app-pub-...~..." value="<?=h((string)($edit['admob_app_id']??''))?>"><small>Android SDK kimliğidir. Manifest değişikliği ve yeni APK gerektirir.</small></div>
<div class="grid"><div class="field"><label>BANNER REKLAM BİRİMİ</label><input name="admob_banner_id" maxlength="150" placeholder="ca-app-pub-.../..." value="<?=h((string)($edit['admob_banner_id']??''))?>"></div><div class="field"><label>GEÇİŞ REKLAMI · INTERSTITIAL</label><input name="admob_interstitial_id" maxlength="150" placeholder="ca-app-pub-.../..." value="<?=h((string)($edit['admob_interstitial_id']??''))?>"></div><div class="field"><label>ÖDÜLLÜ REKLAM · REWARDED</label><input name="admob_rewarded_id" maxlength="150" placeholder="ca-app-pub-.../..." value="<?=h((string)($edit['admob_rewarded_id']??''))?>"></div><div class="field"><label>YEREL REKLAM · NATIVE</label><input name="admob_native_id" maxlength="150" placeholder="ca-app-pub-.../..." value="<?=h((string)($edit['admob_native_id']??''))?>"></div><div class="field"><label>UYGULAMA AÇILIŞ REKLAMI · APP OPEN</label><input name="admob_app_open_id" maxlength="150" placeholder="ca-app-pub-.../..." value="<?=h((string)($edit['admob_app_open_id']??''))?>"></div></div>
<div class="editor-section-actions"><button class="btn" type="submit" name="save_section" value="admob" <?=!$edit?'disabled':''?>>Reklam ayarlarını kaydet</button></div></div></details>
<details class="editor-accordion editor-section"><summary><span class="section-summary"><span class="section-number">04</span><span><strong>Gizlilik ve kullanım koşulları</strong><small>Privacy Policy ve Terms of Service metinleri.</small></span></span><div class="section-state">İsteğe bağlı</div></summary><div class="editor-accordion-body"><div class="field"><label>GİZLİLİK POLİTİKASI · PRIVACY POLICY</label><textarea name="privacy_body" placeholder="Gizlilik politikası metnini buraya yaz..."><?=h((string)($edit['privacy_body']??''))?></textarea></div><div class="field"><label>KULLANIM KOŞULLARI · TERMS OF SERVICE</label><textarea name="terms_body" placeholder="Kullanım koşulları metnini buraya yaz..."><?=h((string)($edit['terms_body']??''))?></textarea></div><div class="editor-section-actions"><button class="btn" type="submit" name="save_section" value="policy" <?=!$edit?'disabled':''?>>Politikaları kaydet</button></div></div></details>
<div class="editor-submit-bar"><div><strong><?= $edit?'Değişiklikleri kaydetmeye hazır':'Uygulamayı oluşturmaya hazır' ?></strong><small>Kaydettiğinde bilgiler API ve uygulama veri dosyalarına işlenir.</small></div><div><a class="btn alt" href="apps.php">Vazgeç</a><button class="btn" type="submit"><?=$edit?'Değişiklikleri kaydet':'Uygulamayı oluştur'?></button></div></div>
</form></div></div><?php if($edit):?><aside class="editor-side"><div class="side-card app-links-card"><span class="side-icon">↗</span><h3>Uygulama bağlantıları</h3><?php $appLinks=['API adresi'=>$base.'/api/v1/apps/'.$edit['slug'],'Privacy Policy'=>$base.'/privacy/'.$edit['slug'],'Terms of Service'=>$base.'/terms/'.$edit['slug']]; ?><div class="copy-link-list"><?php foreach($appLinks as $linkLabel=>$linkUrl):?><div class="copy-link-item"><div class="copy-link-info"><span><?=h($linkLabel)?></span><code><?=h($linkUrl)?></code></div><button class="copy-link-btn" type="button" data-copy="<?=h($linkUrl)?>" aria-label="<?=h($linkLabel)?> bağlantısını kopyala">Kopyala</button></div><?php endforeach;?></div></div><div class="side-card"><span class="side-icon">$</span><h3>Satın alma ürünleri</h3><p>Tek seferlik, abonelik ve tüketilebilir ürünleri bu uygulama için ayrı ayrı yönet.</p><a class="btn" href="billing.php?app_id=<?=(int)$edit['id']?>">Satın alma yönetimini aç</a></div><div class="side-card error-link-card"><span class="side-icon">!</span><h3>Hata kayıtları</h3><p>Bu uygulamadan gelen çökmeleri, hataları ve uyarıları görüntüle.</p><a class="btn" href="error.php?app=<?=rawurlencode((string)$edit['slug'])?>">Hata kayıtlarını aç</a></div><div class="side-card danger-zone"><span class="side-icon">!</span><h3>Tehlikeli bölge</h3><p>Uygulama ve ilişkili kayıtlar kalıcı olarak silinir.</p><form method="post" onsubmit="return confirm('Bu uygulama ve ilişkili tüm kayıtlar kalıcı olarak silinsin mi? Bu işlem geri alınamaz.')"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=(int)$edit['id']?>"><button class="delete-app-btn" type="submit">Uygulamayı sil</button></form></div></aside><?php endif;?></div></section><?php endif;?>
</div></main></div><script src="assets/admin.js" defer></script><script>document.addEventListener("DOMContentLoaded",()=>{const toggle=document.getElementById("billingEnabled"),product=document.getElementById("billingProductId");if(!toggle||!product)return;const sync=()=>{product.required=toggle.checked;};toggle.addEventListener("change",sync);sync();});</script></body></html>
