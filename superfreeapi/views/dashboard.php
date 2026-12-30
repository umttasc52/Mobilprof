<?php
declare(strict_types=1);
$uid = (int)$user['id'];
$keys = vault_user_keys($uid);
$providers = catalog_providers(true);
$activeRoutes = 0;
foreach ($providers as $p) {
    $activeRoutes += count(catalog_models((int)$p['id'], true));
}
$usage = [];
try {
    $usage = db()->prepare(
        'SELECT t.model_id, p.name AS provider_name, t.requests, t.failures, t.last_status
         FROM usage_totals t LEFT JOIN providers p ON p.id = t.provider_id
         WHERE t.user_id = ? ORDER BY t.last_used_at DESC LIMIT 15'
    )->execute([$uid])->fetchAll();
} catch (Throwable $e) {
    $usage = [];
}
?>
<div class="section-head">
  <span class="eyebrow">Panel</span>
  <h1>Merhaba, <?= h((string)$user['username']) ?></h1>
</div>

<section class="panel">
  <div class="panel-head"><h2>Birleşik API anahtarı</h2><span class="badge badge-lime"><?= h((string)($user['api_key_prefix'] ?? '—')) ?>…</span></div>
  <p class="muted small">Uygulamaların yalnızca bu anahtarı kullanır. Yeni anahtar üretmek eskisini geçersiz kılar.</p>
  <form method="post" action="<?= h($base) ?>/dashboard" data-confirm="Yeni anahtar üretmek mevcut anahtarı geçersiz kılacak. Devam?">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="action" value="rotate_key">
    <button type="submit" class="btn btn-sm">Yeni anahtar üret</button>
  </form>
</section>

<section class="panel">
  <div class="panel-head"><h2>Sağlayıcı anahtarlarım</h2><span class="muted small"><?= count($keys) ?> bağlı</span></div>
  <?php foreach ($keys as $k): ?>
    <div class="key-row" style="justify-content:space-between">
      <span><strong><?= h((string)$k['name']) ?></strong>
        <?php if ((string)($k['health_status'] ?? '') === 'ok'): ?><span class="badge badge-lime">OK</span><?php endif; ?>
      </span>
      <span class="action-row">
        <form method="post" action="<?= h($base) ?>/dashboard">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="test_vault_key">
          <input type="hidden" name="provider_id" value="<?= (int)$k['provider_id'] ?>">
          <button type="submit" class="btn btn-sm">Test</button>
        </form>
        <form method="post" action="<?= h($base) ?>/dashboard" data-confirm="Bu anahtar silinsin mi?">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="delete_vault_key">
          <input type="hidden" name="provider_id" value="<?= (int)$k['provider_id'] ?>">
          <button type="submit" class="btn btn-sm btn-danger">Sil</button>
        </form>
      </span>
    </div>
  <?php endforeach; ?>
  <?php if ($keys === []): ?><p class="muted small">Henüz sağlayıcı anahtarı eklemediniz.</p><?php endif; ?>

  <?php if ($providers !== []): ?>
    <form method="post" action="<?= h($base) ?>/dashboard" class="form-inline" style="margin-top:14px">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
      <input type="hidden" name="action" value="save_vault_key">
      <label>Sağlayıcı<select name="provider_id" required>
        <option value="">Seçin…</option>
        <?php foreach ($providers as $p): ?>
          <option value="<?= (int)$p['id'] ?>"><?= h((string)$p['name']) ?></option>
        <?php endforeach; ?>
      </select></label>
      <label>API anahtarı<input type="password" name="api_key" required autocomplete="off" placeholder="ücretsiz sağlayıcı anahtarı"></label>
      <button type="submit" class="btn btn-sm btn-primary">Ekle</button>
    </form>
  <?php endif; ?>
</section>

<section class="panel">
  <div class="panel-head"><h2>API modeli</h2><span class="badge badge-lime">superfreeapi</span></div>
  <p class="muted small">Tek model adı <code>superfreeapi</code>'dır. Bağlı <strong><?= (int)$activeRoutes ?></strong> ücretsiz rota arasında otomatik geçiş yapılır; alt sağlayıcı ve model adları istemciye gösterilmez.</p>
  <a class="btn btn-sm" href="<?= h($base) ?>/playground">Test et</a>
</section>

<?php if ($usage !== []): ?>
<details class="panel">
  <summary>Kullanım özeti</summary>
  <div class="table-wrap">
    <table><thead><tr><th>İstek</th><th>Hata</th><th>Son durum</th></tr></thead><tbody>
    <?php
      $totalReq = 0; $totalFail = 0; $lastStatus = '—';
      foreach ($usage as $u) {
          $totalReq += (int)$u['requests'];
          $totalFail += (int)$u['failures'];
          $lastStatus = (string)($u['last_status'] ?? $lastStatus);
      }
    ?>
      <tr><td><?= $totalReq ?></td><td><?= $totalFail ?></td><td><?= h($lastStatus) ?></td></tr>
    </tbody></table>
  </div>
</details>
<?php endif; ?>
