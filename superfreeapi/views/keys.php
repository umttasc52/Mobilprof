<?php
declare(strict_types=1);
$uid = (int)$user['id'];
$keys = vault_user_keys($uid);
$providers = catalog_providers(true);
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
  <div class="panel-head"><h2>Sağlayıcı anahtarlarım</h2><span class="muted small"><?= count($keys) ?> bağlı</span></div>
  <?php if ($keys !== []): ?>
    <div class="notice-list">
    <?php foreach ($keys as $k): ?>
      <div class="list-row">
        <span class="title"><?= h((string)$k['name']) ?>
          <?php if ((string)($k['health_status'] ?? '') === 'ok'): ?><span class="badge badge-lime">OK</span><?php endif; ?>
        </span>
        <span class="action-row">
          <form method="post" action="<?= h($base) ?>/keys">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="action" value="test_vault_key">
            <input type="hidden" name="provider_id" value="<?= (int)$k['provider_id'] ?>">
            <button type="submit" class="btn btn-xs">Test</button>
          </form>
          <form method="post" action="<?= h($base) ?>/keys" data-confirm="Bu anahtar silinsin mi?">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="action" value="delete_vault_key">
            <input type="hidden" name="provider_id" value="<?= (int)$k['provider_id'] ?>">
            <button type="submit" class="btn btn-xs btn-danger">Sil</button>
          </form>
        </span>
      </div>
    <?php endforeach; ?>
    </div>
  <?php else: ?><p class="empty">Henüz sağlayıcı anahtarı eklemediniz.</p><?php endif; ?>

  <?php if ($providers !== []): ?>
    <details <?= $keys === [] ? 'open' : '' ?>>
      <summary>Sağlayıcı anahtarı ekle</summary>
      <div class="details-body">
        <form method="post" action="<?= h($base) ?>/keys" class="form-inline">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="save_vault_key">
          <label>Sağlayıcı<select name="provider_id" required>
            <option value="">Seçin…</option>
            <?php foreach ($providers as $p): ?>
              <option value="<?= (int)$p['id'] ?>"><?= h((string)$p['name']) ?></option>
            <?php endforeach; ?>
          </select></label>
          <label>API anahtarı<input type="password" name="api_key" required autocomplete="off" placeholder="ücretsiz sağlayıcı anahtarı"></label>
          <button type="submit" class="btn btn-sm btn-primary">Ekle</button>
        </form>
      </div>
    </details>
  <?php endif; ?>
</section>
