<?php
declare(strict_types=1);
session_start();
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
$error=''; $message=''; $edit=null;
if ($_SERVER['REQUEST_METHOD']==='POST') {
 if (!hash_equals($_SESSION['csrf']??'',$_POST['csrf']??'')) { http_response_code(419); exit('Oturum doğrulaması başarısız.'); }
 try {
  $action=$_POST['action']??'';
  if ($action==='save') {
   $id=(int)($_POST['id']??0); $name=trim((string)($_POST['app_name']??''));
   $package=trim((string)($_POST['package_name']??'')); $version=trim((string)($_POST['version_name']??'1.0.0'));
   $versionCode=(int)($_POST['version_code']??1); $email=trim((string)($_POST['email']??''));
   $privacy=trim((string)($_POST['privacy_body']??'')); $terms=trim((string)($_POST['terms_body']??''));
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
   $pdo->beginTransaction();
   if($id>0){
    if($oldSlug!==$slug){$st=$pdo->prepare('UPDATE pages SET slug=? WHERE slug=?');$st->execute([$slug,$oldSlug]);}
    if($iconPath!==null){$st=$pdo->prepare('UPDATE apps SET app_name=?,slug=?,package_name=?,version_name=?,version_code=?,email=?,icon_path=? WHERE id=?');$st->execute([$name,$slug,$package,$version,$versionCode,$email,$iconPath,$id]);}
    else{$st=$pdo->prepare('UPDATE apps SET app_name=?,slug=?,package_name=?,version_name=?,version_code=?,email=? WHERE id=?');$st->execute([$name,$slug,$package,$version,$versionCode,$email,$id]);}
   }else{$st=$pdo->prepare('INSERT INTO apps(app_name,slug,package_name,version_name,version_code,email,icon_path) VALUES(?,?,?,?,?,?,?)');$st->execute([$name,$slug,$package,$version,$versionCode,$email,$iconPath]);$id=(int)$pdo->lastInsertId();}
   foreach(['privacy'=>$privacy,'terms'=>$terms] as $type=>$body){
    if($body==='')continue;
    $st=$pdo->prepare('SELECT id FROM pages WHERE page_type=? AND slug=? LIMIT 1');$st->execute([$type,$slug]);$pageId=(int)($st->fetchColumn()?:0);
    if($pageId){$st=$pdo->prepare('UPDATE pages SET app_name=?,email=?,body=? WHERE id=?');$st->execute([$name,$email,$body,$pageId]);}
    else{$st=$pdo->prepare('INSERT INTO pages(app_name,slug,page_type,email,body) VALUES(?,?,?,?,?)');$st->execute([$name,$slug,$type,$email,$body]);}
   }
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
if(isset($_GET['edit'])){$st=$pdo->prepare('SELECT * FROM apps WHERE id=?');$st->execute([(int)$_GET['edit']]);$edit=$st->fetch()?:null;if($edit){foreach(['privacy','terms'] as $type){$st=$pdo->prepare('SELECT body FROM pages WHERE page_type=? AND slug=? LIMIT 1');$st->execute([$type,$edit['slug']]);$edit[$type.'_body']=(string)($st->fetchColumn()?:'');}}}
$apps=$pdo->query('SELECT * FROM apps ORDER BY updated_at DESC')->fetchAll();
if(isset($_GET['saved']))$message='Uygulama kaydedildi. API adresi oluşturuldu.';
if(isset($_GET['deleted']))$message='Uygulama ve ilişkili politika kayıtları silindi.';
$view=(string)($_GET['view']??($edit?'add':'list'));$showEditor=($view==='add'||$edit!==null);$base='https://mobilprof.store';
?><!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Uygulama Yönetimi | MobilProf</title>
<style>
:root{color-scheme:dark;--bg:#0a0e19;--surface:#121a2b;--line:#26334a;--text:#eef2ff;--muted:#91a0b8}*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--text);font:14px/1.55 system-ui,sans-serif}a{color:#b9adff;text-decoration:none}.wrap{max-width:1180px;margin:auto;padding:28px 20px 60px}.top{display:flex;justify-content:space-between;align-items:center;gap:15px;margin-bottom:24px}.brand{font-size:20px;font-weight:850}.brand span{color:#a99aff}.btn{display:inline-flex;align-items:center;justify-content:center;border:0;border-radius:10px;padding:10px 15px;background:linear-gradient(135deg,#9b88ff,#6652d9);color:white;font-weight:750;cursor:pointer}.btn.alt{background:#202c42;border:1px solid #34435c}.panel{background:var(--surface);border:1px solid var(--line);border-radius:16px;margin-bottom:20px;overflow:hidden}.head{padding:18px 20px;border-bottom:1px solid var(--line)}.head h1,.head h2{font-size:18px;margin:0}.head p{color:var(--muted);font-size:12px;margin:4px 0 0}.body{padding:20px}.grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}.field{display:flex;flex-direction:column;gap:7px;margin-bottom:14px}.field label{font-size:11px;font-weight:800;color:#b9c4d8}.field input,.field textarea{width:100%;padding:11px 12px;border:1px solid #34435c;border-radius:9px;background:#0c1423;color:#eef2ff;font:inherit}.field textarea{min-height:160px;resize:vertical;line-height:1.6}.hint{font-size:10px;color:#8190a8}.notice{padding:12px 14px;border-radius:10px;background:#123127;border:1px solid #285b4b;color:#a9f0d1;margin-bottom:16px}.notice.err{background:#351d29;border-color:#713044;color:#ffc0cc}.app{display:grid;grid-template-columns:48px minmax(0,1fr) auto;gap:13px;align-items:center;padding:14px 0;border-bottom:1px solid #26334a}.app:last-child{border:0}.ico{width:46px;height:46px;border-radius:12px;object-fit:cover;background:#292746;display:grid;place-items:center;font-weight:800}.meta strong{display:block}.meta small{color:var(--muted);font-size:11px;display:block;overflow-wrap:anywhere}.actions{display:flex;gap:7px;flex-wrap:wrap}.mini{padding:7px 10px;border:1px solid #34435c;border-radius:8px;background:#1b273a;color:#e8edfa;font-size:11px}.mini.del{background:#39212d;color:#ffb5c3;border-color:#653044}.links{display:grid;gap:8px;background:#0c1423;border:1px solid #26334a;border-radius:10px;padding:13px;margin:14px 0}.links code{font-size:11px;color:#aee8d0;overflow-wrap:anywhere}@media(max-width:700px){.wrap{padding:18px 12px 40px}.top{align-items:flex-start}.grid{grid-template-columns:1fr}.app{grid-template-columns:42px minmax(0,1fr)}.actions{grid-column:2}.ico{width:40px;height:40px}}
.admin-sidebar{position:fixed;inset:0 auto 0 0;width:238px;padding:24px 15px;background:#0e1423;border-right:1px solid #26334a;display:flex;flex-direction:column;gap:8px;z-index:30;transition:transform .22s ease}.admin-sidebar .brand{display:block;padding:5px 10px 24px;color:#eef2ff;font-size:20px;font-weight:850}.admin-sidebar .brand span{color:#a99aff}.admin-sidebar .nav-label{padding:8px 11px;color:#71809a;font-size:10px;font-weight:800;letter-spacing:1.4px}.admin-sidebar a.nav-link{display:flex;align-items:center;padding:11px 12px;border-radius:10px;color:#aab6ca;font-weight:650;font-size:13px}.admin-sidebar a.nav-link:hover,.admin-sidebar a.nav-link.active{background:#242342;color:#fff}.admin-sidebar a.nav-link.active{box-shadow:inset 3px 0 #8b78ff}.admin-sidebar .logout{margin-top:auto}.wrap{margin-left:238px}.menu-toggle{display:none;border:1px solid #34435c;background:#202c42;color:#fff;border-radius:9px;padding:9px 12px;font:inherit;cursor:pointer}.sidebar-shade{display:none}@media(max-width:760px){.admin-sidebar{transform:translateX(-100%);box-shadow:20px 0 50px #0008}.admin-sidebar.open{transform:translateX(0)}.wrap{margin-left:0;padding-top:70px}.menu-toggle{display:inline-flex;position:fixed;top:13px;left:13px;z-index:40}.sidebar-shade.show{display:block;position:fixed;inset:0;background:#0008;z-index:25}}</style></head><body><aside class="admin-sidebar" id="adminSidebar"><a class="brand" href="./">Mobil<span>Prof</span></a><div class="nav-label">ÇALIŞMA ALANI</div><a class="nav-link" href="./">Genel Bakış</a><a class="nav-link" href="./#pages">Yayınlanan Sayfalar</a><a class="nav-link " href="apps.php?view=add#editor">Uygulama Ekle</a><a class="nav-link active" href="apps.php?view=list">Uygulamalar</a><a class="nav-link " href="services.php">Servis Ayarları</a><a class="nav-link logout" href="./?logout=1">Oturumu Kapat</a></aside><div class="sidebar-shade" id="sidebarShade"></div><button class="menu-toggle" id="adminMenuToggle" type="button" aria-label="Menüyü aç">☰ Menü</button><main class="wrap"><header class="top"><a class="brand" href="./">Mobil<span>Prof</span> / Uygulamalar</a><div style="display:flex;gap:8px;flex-wrap:wrap"><a class="btn" href="apps.php?view=add#editor">+ Uygulama ekle</a><a class="btn alt" href="./">Ana panele dön</a></div></header>
<?php if($error):?><div class="notice err"><?=h($error)?></div><?php elseif($message):?><div class="notice"><?=h($message)?></div><?php endif;?>
<section class="panel"><div class="head"><h1>Uygulamalar</h1><p>Uygulama ekle; kısa URL ve API adresi otomatik oluşturulsun.</p></div><div class="body">
<?php if(!$apps):?><p class="hint">Henüz uygulama eklenmedi.</p><?php endif;?>
<?php foreach($apps as $a):?><div class="app"><?php if($a['icon_path']):?><img class="ico" src="<?=h($a['icon_path'])?>" alt=""><?php else:?><div class="ico"><?=h(strtoupper(substr($a['app_name'],0,1)))?></div><?php endif;?><div class="meta"><strong><a href="services.php?app=<?=(int)$a['id']?>"><?=h($a['app_name'])?> · Ayarlar</a></strong><small><?=h($a['package_name'])?> · v<?=h($a['version_name'])?> (<?=h((string)$a['version_code'])?>) · /<?=h($a['slug'])?></small><small><a href="<?=h($base.'/api/v1/apps/'.$a['slug'])?>" target="_blank">API: <?=h($base.'/api/v1/apps/'.$a['slug'])?></a></small><small><a href="<?=h($base.'/privacy/'.$a['slug'])?>" target="_blank">Privacy</a> · <a href="<?=h($base.'/terms/'.$a['slug'])?>" target="_blank">Terms</a></small></div><div class="actions"><a class="mini" href="?edit=<?=(int)$a['id']?>&view=add#editor">Bilgileri düzenle</a><form method="post" onsubmit="return confirm('Uygulama ve politika kayıtları silinsin mi?')"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=(int)$a['id']?>"><button class="mini del">Sil</button></form></div></div><?php endforeach;?>
</div></section>
<?php if($showEditor):?><section class="panel" id="editor"><div class="head"><h2><?=$edit?'Uygulamayı düzenle':'Yeni uygulama ekle'?></h2><p>İkon, Privacy Policy ve Terms alanları isteğe bağlıdır. Sonradan ekleyebilirsin.</p></div><div class="body">
<form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?=h((string)($edit['id']??''))?>">
<div class="grid"><div class="field"><label>UYGULAMA ADI</label><input id="app_name" name="app_name" required maxlength="160" placeholder="Örnek Uygulama" value="<?=h((string)($edit['app_name']??''))?>"><span class="hint">URL kısa adı uygulama adından otomatik oluşturulur.</span></div><div class="field"><label>ANDROID PAKET ADI</label><input name="package_name" required placeholder="com.company.ornekuygulama" value="<?=h((string)($edit['package_name']??''))?>"></div><div class="field"><label>SÜRÜM ADI</label><input name="version_name" required placeholder="1.0.0" value="<?=h((string)($edit['version_name']??'1.0.0'))?>"></div><div class="field"><label>VERSION CODE</label><input type="number" min="1" name="version_code" required value="<?=h((string)($edit['version_code']??1))?>"></div><div class="field"><label>İLETİŞİM E-POSTASI</label><input type="email" name="email" required value="<?=h((string)($edit['email']??'support@mobilprof.store'))?>"></div></div>
<div class="field"><label>UYGULAMA İKONU (İSTEĞE BAĞLI · PNG / JPG / WEBP · MAKS. 3 MB)</label><input type="file" name="icon" accept="image/png,image/jpeg,image/webp"></div>
<div class="field"><label>PRIVACY POLICY METNİ (İSTEĞE BAĞLI)</label><textarea name="privacy_body" placeholder="İstersen daha sonra ekleyebilirsin..."><?=h((string)($edit['privacy_body']??''))?></textarea></div>
<div class="field"><label>TERMS OF SERVICE METNİ (İSTEĞE BAĞLI)</label><textarea name="terms_body" placeholder="İstersen daha sonra ekleyebilirsin..."><?=h((string)($edit['terms_body']??''))?></textarea></div>
<button class="btn" type="submit"><?=$edit?'Değişiklikleri kaydet':'Uygulamayı oluştur'?></button> <?php if($edit):?><a class="btn alt" href="apps.php#editor">Vazgeç</a><?php endif;?></form>
<?php if($edit):?><div class="links"><strong>Oluşturulan API adresi</strong><code><?=$base?>/api/v1/apps/<?=h($edit['slug'])?></code><strong>Privacy ve Terms adresleri (metin eklenince aktif olur)</strong><code><?=$base?>/privacy/<?=h($edit['slug'])?></code><code><?=$base?>/terms/<?=h($edit['slug'])?></code></div><?php endif;?>
</div></section><?php endif;?>
<footer class="hint">MobilProf App Management · Public read-only API · Admin-only app editing</footer></main><script>const adminSidebar=document.getElementById('adminSidebar'),adminShade=document.getElementById('sidebarShade');document.getElementById('adminMenuToggle').addEventListener('click',()=>{adminSidebar.classList.toggle('open');adminShade.classList.toggle('show')});adminShade.addEventListener('click',()=>{adminSidebar.classList.remove('open');adminShade.classList.remove('show')});</script></body></html>