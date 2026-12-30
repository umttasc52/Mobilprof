<?php
declare(strict_types=1);
$uid = (int)$user['id'];
$keys = vault_user_keys($uid);
$providers = catalog_providers(true);
$models = catalog_user_models($uid);
$usage = [];
try {
    $usage = db()->prepare(
        'SELECT t.model_id, p.name AS provider_name, t.requests, t.failures, t.prompt_tokens, t.completion_tokens, t.last_status, t.last_used_at
         FROM usage_totals t LEFT JOIN providers p ON p.id = t.provider_id
         WHERE t.user_id = ? ORDER BY t.last_used_at DESC LIMIT 20'
    )->execute([$uid])->fetchAll();
} catch (Throwable $e) {
    $usage = [];
}
$host = $_SERVER['HTTP_HOST'] ?? 'sunucunuz';
$exampleBase = (($_SERVER['HTTPS'] ?? '') === 'on' ? 'https://' : 'http://') . $host . $base;
?>
<div class="section-head">
  <span class="eyebrow">Kontrol paneli</span>
  <h1>Merhaba, <?= h((string)$user['username']) ?></h1>
  <p>Tek birleşik anahtarınla tüm bağlı ücretsiz sağlayıcıları yönet.</p>
</div>

<div class="grid-2">
  <section class="panel">
    <div class="panel-head"><h2>Birleşik API anahtarı</h2><span class="badge badge-lime">SHA-256 hash</span></div>
    <p class="muted small">Sağlayıcı anahtarların burada şifreli durur; uygulamaların yalnızca aşağıdaki <code>sfapi_…</code> anahtarını kullanır. Anahtar yalnızca üretildiğinde bir kez gösterilir.</p>
    <div class="key-row"><code><?= h((string)($user['api_key_prefix'] ?? '—')) ?>…</code></div>
    <form method="post" action="<?= h($base) ?>/dashboard" class="form-actions" data-confirm="Yeni anahtar üretmek mevcut anahtarı geçersiz kılacak. Emin misiniz?">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
      <input type="hidden" name="action" value="rotate_key">
      <button type="submit" class="btn btn-ghost btn-sm">Yeni anahtar üret</button>
    </form>
    <pre><code>curl <?= h($exampleBase) ?>/v1/chat/completions \
  -H "Authorization: Bearer sfapi_ANAHTARIN" \
  -H "Content-Type: application/json" \
  -d '{"model":"auto","messages":[{"role":"user","content":"Merhaba"}]}'</code></pre>
  </section>

  <section class="panel">
    <div class="panel-head"><h2>Sağlayıcı anahtarlarım (BYOK)</h2><span class="badge">AES-256-GCM</span></div>
    <p class="muted small">Kendi ücretsiz sağlayıcı anahtarını ekle; kota senin hesabında kalır ve otomatik geçişe katılır.</p>
    <form method="post" action="<?= h($base) ?>/dashboard" class="form-inline" style="margin-top:14px">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
      <input type="hidden" name="action" value="save_vault_key">
      <label>Sağlayıcı
        <select name="provider_id" required>
          <option value="">Seçin…</option>
          <?php foreach ($providers as $p): ?>
            <option value="<?= (int)$p['id'] ?>"><?= h((string)$p['name']) ?> (<?= h((string)$p['slug']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Etiket (opsiyonel)<input type="text" name="label" maxlength="100" placeholder="ücretsiz-anahtarım"></label>
      <label>API anahtarı<input type="password" name="api_key" required autocomplete="off" placeholder="sağlayıcı anahtarı"></label>
      <button type="submit" class="btn btn-sm">Kaydet</button>
    </form>
    <?php if ($providers === []): ?>
      <p class="empty" style="margin-top:16px">Henüz tanımlı sağlayıcı yok. Yönetici panelinden sağlayıcı ekleyin.</p>
    <?php endif; ?>
    <div class="table-wrap" style="margin-top:16px">
      <table>
        <thead><tr><th>Sağlayıcı</th><th>Etiket</th><th>Durum</th><th>İşlem</th></tr></thead>
        <tbody>
        <?php foreach ($keys as $k): ?>
          <?php $hs = (string)($k['health_status'] ?? ''); ?>
          <tr>
            <td><strong><?= h((string)$k['name']) ?></strong><br><span class="muted small"><?= h((string)$k['slug']) ?></span></td>
            <td><?= h((string)($k['label'] ?? '—')) ?></td>
            <td><?php if ($hs === 'ok'): ?><span class="badge badge-lime">OK</span>
                <?php elseif ($hs !== ''): ?><span class="badge badge-red"><?= h($hs) ?></span>
                <?php else: ?><span class="badge">Test edilmedi</span><?php endif; ?></td>
            <td>
              <div class="action-row">
                <form method="post" action="<?= h($base) ?>/dashboard">
                  <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                  <input type="hidden" name="action" value="test_vault_key">
                  <input type="hidden" name="provider_id" value="<?= (int)$k['provider_id'] ?>">
                  <button type="submit" class="btn btn-ghost btn-sm">Test</button>
                </form>
                <form method="post" action="<?= h($base) ?>/dashboard" data-confirm="Bu sağlayıcı anahtarı silinsin mi?">
                  <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                  <input type="hidden" name="action" value="delete_vault_key">
                  <input type="hidden" name="provider_id" value="<?= (int)$k['provider_id'] ?>">
                  <button type="submit" class="btn btn-danger btn-sm">Sil</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if ($keys === []): ?><tr><td colspan="4" class="muted">Henüz sağlayıcı anahtarı eklemediniz.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>

<section class="panel">
  <div class="panel-head"><h2>Kullanılabilir modeller</h2><span class="badge"><?= count($models) ?> model</span></div>
  <div class="toolbar">
    <input type="text" data-filter-target="#model-list" placeholder="Model veya sağlayıcı ara…">
    <a class="btn btn-ghost btn-sm" href="<?= h($base) ?>/playground">Playground'da dene</a>
  </div>
  <div class="table-wrap" id="model-list">
    <table>
      <thead><tr><th>Model</th><th>Sağlayıcı</th><th>Bağlam</th><th>Özellikler</th></tr></thead>
      <tbody>
      <?php foreach ($models as $m): ?>
        <tr data-search="<?= h((string)$m['id'] . ' ' . (string)$m['display_name'] . ' ' . (string)$m['provider_name'] . ' ' . (string)$m['provider_slug']) ?>">
          <td><strong><?= h((string)$m['display_name']) ?></strong><br><code class="muted small"><?= h((string)$m['id']) ?></code></td>
          <td><?= h((string)$m['provider_name']) ?></td>
          <td><?= $m['context_window'] ? number_format((int)$m['context_window']) : '—' ?></td>
          <td>
            <?php if (!empty($m['supports_stream'])): ?><span class="badge">SSE</span><?php endif; ?>
            <?php if (!empty($m['supports_tools'])): ?><span class="badge badge-lime">Tool</span><?php endif; ?>
            <?php if (!empty($m['supports_vision'])): ?><span class="badge badge-amber">Vision</span><?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if ($models === []): ?><tr><td colspan="4" class="muted">Anahtar ekledikçe modeller burada görünür.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<section class="panel">
  <div class="panel-head"><h2>Kullanım özeti</h2><span class="muted small">son 20 rota</span></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Model</th><th>Sağlayıcı</th><th>İstek</th><th>Hata</th><th>Token</th><th>Son durum</th></tr></thead>
      <tbody>
      <?php foreach ($usage as $u): ?>
        <tr>
          <td><code><?= h((string)$u['model_id']) ?></code></td>
          <td><?= h((string)($u['provider_name'] ?? '—')) ?></td>
          <td><?= number_format((int)$u['requests']) ?></td>
          <td><?= number_format((int)$u['failures']) ?></td>
          <td><?= number_format((int)$u['prompt_tokens'] + (int)$u['completion_tokens']) ?></td>
          <td><?= h((string)($u['last_status'] ?? '—')) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if ($usage === []): ?><tr><td colspan="6" class="muted">Henüz istek kaydı yok.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
