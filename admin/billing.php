<?php
declare(strict_types=1);
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode','1');
    ini_set('session.use_only_cookies','1');
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off','httponly'=>true,'samesite'=>'Strict']);
    session_start();
}
require_once dirname(__DIR__,2).'/config/database.php';
function bill_h(string $v): string { return htmlspecialchars($v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function bill_csrf(): string { if(empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
if(!isset($_SESSION['admin_id'])){header('Location: ./');exit;}
$pdo=db();$appId=(int)($_GET['app_id']??$_POST['app_id']??0);
$st=$pdo->prepare('SELECT id,app_name,slug,package_name,billing_enabled FROM apps WHERE id=?');$st->execute([$appId]);$app=$st->fetch(PDO::FETCH_ASSOC);
if(!$app){http_response_code(404);exit('Uygulama bulunamadı.');}
$error='';$message='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals($_SESSION['csrf']??'',(string)($_POST['csrf']??''))){http_response_code(419);exit('Oturum doğrulaması başarısız.');}
 try{
  $action=(string)($_POST['action']??'');
  if($action==='save_product'){
   $productId=trim((string)($_POST['product_id']??''));$name=trim((string)($_POST['product_name']??''));$type=(string)($_POST['product_type']??'inapp');$entitlement=trim((string)($_POST['entitlement_key']??''));$price=trim((string)($_POST['price_label']??''));
   if(!preg_match('/^[a-z][a-z0-9_.]{0,99}$/',$productId))throw new RuntimeException('Ürün kimliği küçük harfle başlamalı; harf, rakam, nokta ve alt çizgi içermelidir.');
   if($name===''||mb_strlen($name)>120)throw new RuntimeException('Ürün adı zorunludur ve 120 karakteri aşamaz.');
   if(!in_array($type,['inapp','subscription','consumable'],true))throw new RuntimeException('Ürün türü geçersiz.');
   if(!preg_match('/^[a-z][a-z0-9_.]{0,99}$/',$entitlement))throw new RuntimeException('Yetki anahtarı biçimi geçersiz.');
   if(mb_strlen($price)>80)throw new RuntimeException('Fiyat notu çok uzun.');
   $st=$pdo->prepare('INSERT INTO app_billing_products(app_slug,product_id,product_name,product_type,entitlement_key,price_label,is_active,offline_enabled) VALUES(?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE product_name=VALUES(product_name),product_type=VALUES(product_type),entitlement_key=VALUES(entitlement_key),price_label=VALUES(price_label),is_active=VALUES(is_active),offline_enabled=VALUES(offline_enabled)');
   $st->execute([$app['slug'],$productId,$name,$type,$entitlement,$price?:null,isset($_POST['is_active'])?1:0,isset($_POST['offline_enabled'])?1:0]);
   $message='Satın alma ürünü kaydedildi.';
  }elseif($action==='delete_product'){
   $productRowId=(int)($_POST['product_row_id']??0);
   $history=$pdo->prepare('SELECT COUNT(*) FROM app_purchases WHERE app_slug=? AND product_id=(SELECT product_id FROM app_billing_products WHERE id=? AND app_slug=? LIMIT 1)');
   $history->execute([$app['slug'],$productRowId,$app['slug']]);
   if((int)$history->fetchColumn()>0){$disable=$pdo->prepare('UPDATE app_billing_products SET is_active=0 WHERE id=? AND app_slug=?');$disable->execute([$productRowId,$app['slug']]);$message='Ürün geçmiş satın alma kayıtları bulunduğu için silinmedi; pasife alındı.';}
   else{$st=$pdo->prepare('DELETE FROM app_billing_products WHERE id=? AND app_slug=?');$st->execute([$productRowId,$app['slug']]);$message='Ürün silindi.';}
  }elseif($action==='toggle_billing'){
   $st=$pdo->prepare('UPDATE apps SET billing_enabled=? WHERE id=?');$st->execute([isset($_POST['billing_enabled'])?1:0,$appId]);$app['billing_enabled']=isset($_POST['billing_enabled'])?1:0;$message='Satın alma sistemi durumu güncellendi.';
  }
 }catch(Throwable $e){$error=$e instanceof PDOException&&(string)$e->getCode()==='23000'?'Bu ürün kimliği zaten kayıtlı.':$e->getMessage();}
}
$st=$pdo->prepare('SELECT * FROM app_billing_products WHERE app_slug=? ORDER BY created_at DESC');$st->execute([$app['slug']]);$products=$st->fetchAll(PDO::FETCH_ASSOC);
?><!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Satın Alma Ürünleri | MobilProf</title><link rel="stylesheet" href="assets/admin.css?v=<?= (int)filemtime(__DIR__.'/assets/admin.css') ?>"></head><body><div class="layout"><?php require __DIR__.'/menu.php';?><main class="main"><header class="topbar"><div class="crumb">MobilProf <span class="crumb-separator">/</span> <strong>Satın Alma Ürünleri</strong></div></header><div class="content"><section class="billing-page"><a class="back-link" href="apps.php?edit=<?=(int)$app['id']?>">← Uygulama düzenlemeye dön</a><div class="page-heading"><h1><?=bill_h((string)$app['app_name'])?> · Satın alma yönetimi</h1><p>Her uygulamanın ürünleri ayrı tutulur. Aynı MobilProf API altyapısını birden fazla uygulama kullanabilir.</p></div><?php if($error):?><div class="notice err"><?=bill_h($error)?></div><?php elseif($message):?><div class="notice"><?=bill_h($message)?></div><?php endif;?>
<div class="panel billing-section-panel"><div class="body"><h2>Satın alma servisi</h2><form method="post"><input type="hidden" name="csrf" value="<?=bill_h(bill_csrf())?>"><input type="hidden" name="app_id" value="<?=(int)$app['id']?>"><input type="hidden" name="action" value="toggle_billing"><label class="switch-label"><input type="checkbox" name="billing_enabled" value="1" <?=!empty($app['billing_enabled'])?'checked':''?>> Satın alma doğrulamasını etkinleştir</label><p class="billing-note">Ürünleri ve Google Play yapılandırmasını hazırladıktan sonra etkinleştir.</p><button class="btn" type="submit">Durumu kaydet</button></form></div></div>
<div class="panel billing-section-panel"><div class="head"><h2>Yeni ürün ekle / güncelle</h2></div><div class="body"><form method="post" class="form-grid"><input type="hidden" name="csrf" value="<?=bill_h(bill_csrf())?>"><input type="hidden" name="app_id" value="<?=(int)$app['id']?>"><input type="hidden" name="action" value="save_product"><div class="field"><label>GOOGLE PLAY ÜRÜN KİMLİĞİ</label><input name="product_id" required maxlength="100" placeholder="premium_monthly"></div><div class="field"><label>ÜRÜN ADI</label><input name="product_name" required maxlength="120" placeholder="Premium Aylık"></div><div class="field"><label>ÜRÜN TÜRÜ</label><select name="product_type"><option value="inapp">Tek seferlik · Kalıcı</option><option value="subscription">Abonelik</option><option value="consumable">Tüketilebilir</option></select></div><div class="field"><label>YETKİ ANAHTARI</label><input name="entitlement_key" required maxlength="100" placeholder="premium_access"><small>Android uygulamasının açacağı özellik anahtarı.</small></div><div class="field"><label>FİYAT NOTU (İSTEĞE BAĞLI)</label><input name="price_label" maxlength="80" placeholder="Aylık abonelik"></div><div class="field"><label><input type="checkbox" name="is_active" value="1" checked> Aktif ürün</label><label><input type="checkbox" name="offline_enabled" value="1"> Çevrimdışı kullanıma izin ver</label></div><div class="field"><button class="btn" type="submit">Ürünü kaydet</button></div></form></div></div>
<div class="panel billing-table-panel"><div class="head"><h2>Kayıtlı ürünler</h2><span><?=count($products)?> ürün</span></div><div class="billing-table-wrap"><table class="billing-table"><thead><tr><th>Ürün</th><th>Tür</th><th>Yetki</th><th>Durum</th><th>İşlem</th></tr></thead><tbody><?php if(!$products):?><tr><td colspan="5" class="billing-empty">Henüz ürün eklenmedi.</td></tr><?php else:foreach($products as $p):?><tr><td><strong><?=bill_h((string)$p['product_name'])?></strong><small><?=bill_h((string)$p['product_id'])?></small></td><td><?=['inapp'=>'Tek seferlik','subscription'=>'Abonelik','consumable'=>'Tüketilebilir'][$p['product_type']]??bill_h((string)$p['product_type'])?></td><td><?=bill_h((string)$p['entitlement_key'])?></td><td><span class="billing-status <?=$p['is_active']?'':'is-revoked'?>"><?=$p['is_active']?'Aktif':'Pasif'?></span></td><td><form method="post" onsubmit="return confirm('Bu ürünü silmek istiyor musun?')"><input type="hidden" name="csrf" value="<?=bill_h(bill_csrf())?>"><input type="hidden" name="app_id" value="<?=(int)$app['id']?>"><input type="hidden" name="action" value="delete_product"><input type="hidden" name="product_row_id" value="<?=(int)$p['id']?>"><button class="delete-app-btn" type="submit">Sil</button></form></td></tr><?php endforeach;endif;?></tbody></table></div></div>
<div class="billing-note">Not: Abonelik yenileme, iptal ve süre sonu bildirimleri Google Play RTDN üzerinden izlenir. Tüketilebilir ürünlerde doğrulama sonrası Google Play tüketim işlemi yapılır. Üretimde kullanmadan önce Google Play Console ürünlerini ve servis hesabı izinlerini yapılandırmalısın.</div>
</section></div></main></div><script src="assets/admin.js" defer></script></body></html>