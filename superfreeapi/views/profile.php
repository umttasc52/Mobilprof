<?php
declare(strict_types=1);
$uid = (int)$user['id'];
$keyCount = count(vault_user_keys($uid));
$activeRoutes = 0;
foreach (catalog_providers(true, $uid) as $p) {
    $activeRoutes += count(catalog_models((int)$p['id'], true));
}
?>
<div class="section-head">
  <span class="eyebrow">Hesap</span>
  <h1>Profil</h1>
</div>

<section class="panel">
  <div class="panel-head"><h2><?= h((string)$user['username']) ?></h2><span class="badge badge-lime">Kullanıcı</span></div>
  <div class="notice-list">
    <div class="list-row"><span class="title">Kayıt tarihi</span><span class="muted small"><?= h((string)$user['created_at']) ?></span></div>
    <div class="list-row"><span class="title">Birleşik anahtar</span><span class="muted small"><?= h((string)($user['api_key_prefix'] ?? '—')) ?>…</span></div>
    <div class="list-row"><span class="title">Bağlı sağlayıcı anahtarı</span><span class="muted small"><?= (int)$keyCount ?></span></div>
    <div class="list-row"><span class="title">Aktif ücretsiz rota</span><span class="muted small"><?= (int)$activeRoutes ?></span></div>
  </div>
  <div class="form-actions"><a class="btn btn-sm btn-primary" href="<?= h($base) ?>/keys">Anahtarları yönet</a></div>
</section>
