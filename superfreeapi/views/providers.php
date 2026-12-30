<?php
declare(strict_types=1);
$uid = (int)$user['id'];
$keys = vault_user_keys($uid);
$addedIds = [];
foreach ($keys as $k) $addedIds[(int)$k['provider_id']] = true;
$available = [];
foreach (catalog_providers(true, $uid) as $p) {
    if (!isset($addedIds[(int)$p['id']])) $available[] = $p;
}
$editId = (int)($_GET['edit'] ?? 0);
$editRow = null;
foreach ($keys as $k) {
    if ((int)$k['provider_id'] === $editId) { $editRow = $k; break; }
}
$editModelId = '';
if ($editRow !== null && (int)($editRow['owner_user_id'] ?? 0) === $uid) {
    $m = db()->prepare('SELECT model_id FROM models WHERE provider_id = ? ORDER BY id ASC LIMIT 1')->execute([$editId])->fetch();
    $editModelId = (string)($m['model_id'] ?? '');
}
?>
<div class="section-head">
  <span class="eyebrow">Bağlantılar</span>
  <h1>Providers</h1>
  <p class="muted small">Eklediğin sağlayıcılar <code>superfreeapi</code> rotalarına otomatik katılır; anahtarlar şifreli saklanır.</p>
</div>

<?php if ($editRow !== null): ?>
<section class="panel" id="edit-provider">
  <div class="panel-head"><h2>Düzenle: <?= h((string)$editRow['name']) ?></h2>
    <a class="btn btn-xs" href="<?= h($base) ?>/providers">İptal</a></div>
  <form method="post" action="<?= h($base) ?>/providers" class="site-form">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="action" value="update_vault_key">
    <input type="hidden" name="provider_id" value="<?= (int)$editRow['provider_id'] ?>">
    <?php if ((int)($editRow['owner_user_id'] ?? 0) === $uid): ?>
      <div class="row">
        <div><label>Ad</label><input type="text" name="name" required value="<?= h((string)$editRow['name']) ?>"></div>
        <div><label>Model ID</label><input type="text" name="model_id" required value="<?= h($editModelId) ?>"></div>
      </div>
      <label>Base URL</label><input type="url" name="base_url" required value="<?= h((string)$editRow['base_url']) ?>">
    <?php endif; ?>
    <label>Etiket</label><input type="text" name="label" value="<?= h((string)($editRow['label'] ?? '')) ?>" placeholder="isteğe bağlı">
    <label>Yeni API anahtarı <span class="muted">(boş bırakırsan mevcut anahtar korunur)</span></label>
    <input type="password" name="api_key" autocomplete="off" placeholder="değiştirmek için yeni anahtar">
    <div class="form-actions"><button type="submit" class="btn btn-sm btn-primary">Güncelle</button></div>
  </form>
</section>
<?php endif; ?>

<section class="panel">
  <div class="panel-head"><h2>Eklenmiş sağlayıcılar</h2><span class="muted small"><?= count($keys) ?> bağlı</span></div>
  <?php if ($keys !== []): ?>
    <div class="notice-list">
    <?php foreach ($keys as $k): ?>
      <div class="list-row">
        <div>
          <span class="title"><?= h((string)$k['name']) ?>
            <?php if ((int)($k['owner_user_id'] ?? 0) === $uid): ?><span class="badge">Custom</span><?php endif; ?>
            <?php if ((string)($k['health_status'] ?? '') === 'ok'): ?><span class="badge badge-lime">OK</span><?php endif; ?>
          </span>
          <div class="sub"><?= h((string)$k['slug']) ?> · <?= h((string)$k['base_url']) ?></div>
        </div>
        <span class="action-row">
          <a class="btn btn-xs" href="<?= h($base) ?>/providers?edit=<?= (int)$k['provider_id'] ?>#edit-provider">Düzenle</a>
          <form method="post" action="<?= h($base) ?>/providers">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="action" value="test_vault_key">
            <input type="hidden" name="provider_id" value="<?= (int)$k['provider_id'] ?>">
            <button type="submit" class="btn btn-xs">Test</button>
          </form>
          <form method="post" action="<?= h($base) ?>/providers" data-confirm="Bu sağlayıcı silinsin mi?">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="action" value="delete_vault_key">
            <input type="hidden" name="provider_id" value="<?= (int)$k['provider_id'] ?>">
            <button type="submit" class="btn btn-xs btn-danger">Sil</button>
          </form>
        </span>
      </div>
    <?php endforeach; ?>
    </div>
  <?php else: ?><p class="empty">Henüz eklenmiş sağlayıcı yok. Aşağıdan ekleyebilirsin.</p><?php endif; ?>
</section>

<details class="accordion panel">
  <summary>Sağlayıcı ekle <span class="accordion-sub">Katalog</span></summary>
  <div class="details-body">
    <?php if ($available !== []): ?>
      <form method="post" action="<?= h($base) ?>/providers" class="site-form">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="save_vault_key">
        <label>Sağlayıcı seç</label>
        <div class="provider-picker" data-provider-picker>
          <?php foreach ($available as $p): ?>
            <label class="provider-chip"><input type="radio" name="provider_id" value="<?= (int)$p['id'] ?>" required>
              <?= h((string)$p['name']) ?></label>
          <?php endforeach; ?>
        </div>
        <label>Etiket <span class="muted">(isteğe bağlı)</span></label><input type="text" name="label" placeholder="ör. yedek anahtar">
        <label>API anahtarı</label><input type="password" name="api_key" required autocomplete="off" placeholder="ücretsiz sağlayıcı anahtarı">
        <div class="form-actions"><button type="submit" class="btn btn-sm btn-primary">Bağla</button></div>
      </form>
    <?php else: ?><p class="empty">Eklenebilecek katalog sağlayıcısı kalmadı. Custom sağlayıcı ekleyebilirsin.</p><?php endif; ?>
  </div>
</details>

<details class="accordion panel">
  <summary>Custom sağlayıcı ekle <span class="accordion-sub">OpenAI uyumlu</span></summary>
  <div class="details-body">
    <form method="post" action="<?= h($base) ?>/providers" class="site-form">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="save_custom_provider">
      <div class="row">
        <div><label>Ad</label><input type="text" name="name" required placeholder="Benim API'im"></div>
        <div><label>Model ID</label><input type="text" name="model_id" required placeholder="model-adı"></div>
      </div>
      <label>Base URL</label><input type="url" name="base_url" required placeholder="https://api.example.com/v1">
      <label>API anahtarı</label><input type="password" name="api_key" required autocomplete="off" placeholder="ücretsiz sağlayıcı anahtarı">
      <div class="form-actions"><button type="submit" class="btn btn-sm btn-primary">Custom ekle</button></div>
    </form>
  </div>
</details>
