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
function csrf(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
if (!isset($_SESSION['admin_id'])) { header('Location: ./'); exit; }
$pdo=db();
$apps=$pdo->query('SELECT slug,app_name,billing_product_id,billing_enabled,billing_product_name,billing_price_label FROM apps ORDER BY app_name')->fetchAll(PDO::FETCH_ASSOC);
$selected=trim((string)($_GET['app']??''));
$validSlugs=array_column($apps,'slug');
if($selected!==''&&!in_array($selected,$validSlugs,true))$selected='';
$where=$selected!==''?' WHERE app_slug=?':'';
$st=$pdo->prepare("SELECT COUNT(*) total, SUM(CASE WHEN purchase_state='PURCHASED' AND revoked_at IS NULL THEN 1 ELSE 0 END) active_count, SUM(CASE WHEN revoked_at IS NOT NULL OR purchase_state<>'PURCHASED' THEN 1 ELSE 0 END) revoked_count FROM app_purchases".$where);
$st->execute($selected!==''?[$selected]:[]);
$stats=$st->fetch(PDO::FETCH_ASSOC)?:[];
$sql='SELECT app_slug,package_name,product_id,order_id,purchase_time_ms,verified_at,purchase_state,acknowledgement_state,last_checked_at,revoked_at FROM app_purchases'.$where.' ORDER BY verified_at DESC LIMIT 200';
$st=$pdo->prepare($sql);$st->execute($selected!==''?[$selected]:[]);$rows=$st->fetchAll(PDO::FETCH_ASSOC);
$base='https://mobilprof.store';
?><!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Satın Alma Yönetimi | MobilProf</title><link rel="stylesheet" href="assets/admin.css?v=<?= (int)filemtime(__DIR__.'/assets/admin.css') ?>"></head><body><div class="layout"><?php require __DIR__.'/menu.php'; ?><main class="main"><header class="topbar"><div class="topbar-leading"><button class="mobile-menu" id="menuToggle" aria-label="Menüyü aç" aria-expanded="false"><svg viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button><div class="crumb">MobilProf <span class="crumb-separator">/</span> <strong>Satın Almalar</strong></div></div><div class="top-actions"><div class="admin-menu-wrap"><button class="profile profile-trigger" id="adminMenuToggle" type="button" aria-expanded="false" aria-controls="adminDropdown" aria-haspopup="true"><span class="avatar">A</span><span class="profile-text"><strong>Yönetici</strong><small>Admin hesabı</small></span><svg class="profile-chevron" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg></button><div class="admin-dropdown" id="adminDropdown" hidden><button class="dropdown-action" type="button" id="clearCssCache"><span>CSS önbelleğini yenile</span></button><form class="top-logout" method="post" action="index.php"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="action" value="logout"><button class="dropdown-action logout-action" type="submit">Oturumu kapat</button></form></div></div></div></header><div class="content">
<section class="billing-page"><div class="page-heading"><h1>Satın Alma Yönetimi</h1><p>Uygulama bazında doğrulanmış tek seferlik satın almalar.</p></div>
<form method="get" class="billing-filter"><label for="appFilter">UYGULAMA</label><select id="appFilter" name="app" onchange="this.form.submit()"><option value="">Tüm uygulamalar</option><?php foreach($apps as $app):?><option value="<?=h($app['slug'])?>" <?=$selected===$app['slug']?'selected':''?>><?=h($app['app_name'])?></option><?php endforeach;?></select></form>
<div class="billing-stats"><div class="stat"><strong><?= (int)($stats['total']??0) ?></strong><span>Toplam kayıt</span></div><div class="stat"><strong><?= (int)($stats['active_count']??0) ?></strong><span>Satın alınmış</span></div><div class="stat"><strong><?= (int)($stats['revoked_count']??0) ?></strong><span>İptal / iade işaretli</span></div></div>
<div class="panel billing-table-panel"><div class="head"><h2>İşlem geçmişi</h2><span><?=count($rows)?> kayıt gösteriliyor (en fazla 200)</span></div><div class="billing-table-wrap"><table class="billing-table"><thead><tr><th>Uygulama</th><th>Ürün</th><th>Sipariş</th><th>Durum</th><th>Doğrulama</th></tr></thead><tbody><?php foreach($rows as $row):?><tr><td><strong><?=h($row['app_slug'])?></strong><small><?=h($row['package_name'])?></small></td><td><?=h($row['product_id'])?></td><td><?=h($row['order_id']?:'—')?></td><td><span class="billing-status <?=($row['revoked_at']||$row['purchase_state']!=='PURCHASED')?'is-revoked':'is-active'?>"><?=h($row['revoked_at']?'İptal / iade':$row['purchase_state'])?></span></td><td><?=h((string)$row['verified_at'])?><small>Son kontrol: <?=h((string)($row['last_checked_at']?:'—'))?></small></td></tr><?php endforeach;?><?php if(!$rows):?><tr><td colspan="5" class="billing-empty">Henüz satın alma kaydı yok.</td></tr><?php endif;?></tbody></table></div></div>
<p class="billing-note">Güvenlik nedeniyle satın alma tokenleri gösterilmez. İptal durumu, satın alma geri yükleme/doğrulama sırasında Google Play’den tekrar kontrol edildiğinde güncellenir. RTDN etkinleştirilmedikçe anlık otomatik senkronizasyon garantisi yoktur.</p>
</section></div></main></div><script src="assets/admin.js" defer></script></body></html>
