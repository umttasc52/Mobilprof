<?php
declare(strict_types=1);
$uid = (int)$user['id'];
$keys = vault_user_keys($uid);
$providers = catalog_providers(true, $uid);
?>
<div class="section-head">
  <span class="eyebrow">Anahtarlar</span>
  <h1>Keys</h1>
  <p class="muted small">Uygulamaların yalnızca birleşik anahtarı kullanır; sağlayıcı anahtarların şifreli saklanır.</p>
</div>

<section class="panel">
  <div class="panel-head"><h2>Birleşik API anahtarı</h2><span class="badge badge-lime"><?= h((string)($user['api_key_prefix'] ?? '—')) ?>…</span></div>
  <p class="muted small">İstemci ayarı: <code>model: "superfreeapi"</code>. Yeni anahtar üretmek eskisini geçersiz kılar.</p>
  <form method="post" action="<?= h($base) ?>/keys" data-confirm="Yeni anahtar üretmek mevcut anahtarı geçersiz kılacak. Devam?">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="rotate_key">
    <button type="submit" class="btn btn-xs">Yeni anahtar üret</button>
  </form>
</section>

<section class="panel">
  <div class="panel-head"><h2>Custom sağlayıcı ekle</h2><span class="badge">OpenAI uyumlu</span></div>
  <p class="muted small">Kendi OpenAI uyumlu ücretsiz ucunu ekle; <code>superfreeapi</code> rotalarına otomatik katılır.</p>
  <form method="post" action="<?= h($base) ?>/keys" class="site-form">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="save_custom_provider">
    <div class="row">
      <div><label>Ad</label><input type="text" name="name" required placeholder="Benim API'im"></div>
      <div><label>Model ID</label><input type="text" name="model_id" required placeholder="model-adı"></div>
    </div>
    <label>Base URL</label>
    <input type="url" name="base_url" required placeholder="https://api.example.com/v1">
    <label>API anahtarı</label>
    <input type="password" name="api_key" required autocomplete="off" placeholder="ücretsiz sağlayıcı anahtarı">
    <div class="form-actions"><button type="submit" class="btn btn-sm btn-primary">Custom ekle</button></div>
  </form>
</section>

<?php if ($providers !== []): ?>
<section class="panel">
  <div class="panel-head"><h2>Katalog sağlayıcı anahtarı</h2></div>
  <form method="post" action="<?= h($base) ?>/keys" class="site-form">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="save_vault_key">
    <label>Sağlayıcı seç</label>
    <div class="provider-picker" data-provider-picker>
      <?php foreach ($providers as $p): ?>
        <label class="provider-chip"><input type="radio" name="provider_id" value="<?= (int)$p['id'] ?>" required>
          <?= h((string)$p['name']) ?></label>
      <?php endforeach; ?>
    </div>
    <label>API anahtarı</label>
    <input type="password" name="api_key" required autocomplete="off" placeholder="ücretsiz sağlayıcı anahtarı">
    <div class="form-actions"><button type="submit" class="btn btn-sm btn-primary">Bağla</button></div>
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
          <form method="post" action="<?= h($base) ?>/keys">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="action" value="test_vault_key">
            <input type="hidden" name="provider_id" value="<?= (int)$k['provider_id'] ?>">
            <button type="submit" class="btn btn-xs">Test</button>
          </form>
          <form method="post" action="<?= h($base) ?>/keys" data-confirm="Bu sağlayıcı silinsin mi?">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="action" value="delete_vault_key">
            <input type="hidden" name="provider_id" value="<?= (int)$k['provider_id'] ?>">
            <button type="submit" class="btn btn-xs btn-danger">Sil</button>
          </form>
        </span>
      </div>
    <?php endforeach; ?>
    </div>
  <?php else: ?><p class="empty">Henüz eklenmiş sağlayıcı yok.</p><?php endif; ?>
</section>
