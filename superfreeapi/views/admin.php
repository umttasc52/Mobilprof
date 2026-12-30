<?php
declare(strict_types=1);
$providers = catalog_providers(false);
$providerMap = [];
foreach ($providers as $p) $providerMap[(int)$p['id']] = $p;

$editProviderId = (int)($_GET['edit_provider'] ?? 0);
$editModelId = (int)($_GET['edit_model'] ?? 0);
$editProvider = null;
foreach ($providers as $p) if ((int)$p['id'] === $editProviderId) $editProvider = $p;
$editModel = null;
if ($editModelId > 0) {
    $row = db()->prepare('SELECT * FROM models WHERE id = ? LIMIT 1')->execute([$editModelId])->fetch();
    if ($row) $editModel = $row;
}
$allModels = db()->query('SELECT * FROM models ORDER BY provider_id, model_id')->fetchAll();
$users = db()->query('SELECT id, username, api_key_prefix, is_admin, created_at FROM users ORDER BY id')->fetchAll();
?>
<div class="section-head">
  <span class="eyebrow">Yönetim</span>
  <h1>Katalog yönetimi</h1>
  <p>Sağlayıcı ve modelleri elle tanımla. OpenAI-uyumlu her <code>/v1</code> ucu eklenebilir; sınır yok.</p>
</div>

<div class="grid-2">
  <section class="panel" id="providers">
    <div class="panel-head"><h2>Sağlayıcılar</h2><span class="badge"><?= count($providers) ?></span></div>
    <form method="post" action="<?= h($base) ?>/admin">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
      <input type="hidden" name="action" value="save_provider">
      <input type="hidden" name="id" value="<?= $editProvider ? (int)$editProvider['id'] : 0 ?>">
      <div class="grid-2">
        <div><label>Slug (küçük harf, tire)</label><input type="text" name="slug" required pattern="[a-z0-9-]+" placeholder="groq" value="<?= h((string)($editProvider['slug'] ?? '')) ?>"></div>
        <div><label>Ad</label><input type="text" name="name" required placeholder="Groq" value="<?= h((string)($editProvider['name'] ?? '')) ?>"></div>
      </div>
      <label>Base URL (OpenAI uyumlu, /v1 ile biten)</label>
      <input type="url" name="base_url" required placeholder="https://api.groq.com/openai/v1" value="<?= h((string)($editProvider['base_url'] ?? '')) ?>">
      <div class="grid-2">
        <div><label>Auth başlığı</label><input type="text" name="auth_header" value="<?= h((string)($editProvider['auth_header'] ?? 'Authorization')) ?>"></div>
        <div><label>Auth öneki</label><input type="text" name="auth_prefix" value="<?= h((string)($editProvider['auth_prefix'] ?? 'Bearer')) ?>"></div>
      </div>
      <label>Ek başlıklar (JSON, opsiyonel)</label>
      <input type="text" name="extra_headers" placeholder='{"HTTP-Referer":"https://siteniz.com"}' value="<?= h((string)($editProvider['extra_headers'] ?? '{}')) ?>">
      <div class="grid-2">
        <div><label>Öncelik (küçük = önce)</label><input type="number" name="priority" value="<?= (int)($editProvider['priority'] ?? 100) ?>"></div>
        <div><label class="check-row" style="margin-top:28px"><input type="checkbox" name="enabled" value="1" <?= (!$editProvider || (int)$editProvider['enabled'] === 1) ? 'checked' : '' ?>> Aktif</label></div>
      </div>
      <div class="form-actions">
        <button type="submit" class="btn btn-sm"><?= $editProvider ? 'Güncelle' : 'Sağlayıcı ekle' ?></button>
        <?php if ($editProvider): ?><a class="btn btn-ghost btn-sm" href="<?= h($base) ?>/admin#providers">İptal</a><?php endif; ?>
      </div>
    </form>
    <div class="table-wrap" style="margin-top:20px">
      <table>
        <thead><tr><th>Sağlayıcı</th><th>Öncelik</th><th>Durum</th><th>İşlem</th></tr></thead>
        <tbody>
        <?php foreach ($providers as $p): ?>
          <tr>
            <td><strong><?= h((string)$p['name']) ?></strong><br><code class="muted small"><?= h((string)$p['base_url']) ?></code></td>
            <td><?= (int)$p['priority'] ?></td>
            <td><?= (int)$p['enabled'] === 1 ? '<span class="badge badge-lime">Aktif</span>' : '<span class="badge badge-red">Kapalı</span>' ?></td>
            <td><div class="action-row">
              <a class="btn btn-ghost btn-sm" href="<?= h($base) ?>/admin?edit_provider=<?= (int)$p['id'] ?>#providers">Düzenle</a>
              <form method="post" action="<?= h($base) ?>/admin" data-confirm="Bu sağlayıcı ve modelleri silinsin mi?">
                <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                <input type="hidden" name="action" value="delete_provider">
                <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                <button type="submit" class="btn btn-danger btn-sm">Sil</button>
              </form>
            </div></td>
          </tr>
        <?php endforeach; ?>
        <?php if ($providers === []): ?><tr><td colspan="4" class="muted">Henüz sağlayıcı yok.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>

  <section class="panel" id="models">
    <div class="panel-head"><h2>Modeller</h2><span class="badge"><?= count($allModels) ?></span></div>
    <form method="post" action="<?= h($base) ?>/admin">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
      <input type="hidden" name="action" value="save_model">
      <input type="hidden" name="id" value="<?= $editModel ? (int)$editModel['id'] : 0 ?>">
      <label>Sağlayıcı</label>
      <select name="provider_id" required>
        <option value="">Seçin…</option>
        <?php foreach ($providers as $p): ?>
          <option value="<?= (int)$p['id'] ?>" <?= ($editModel && (int)$editModel['provider_id'] === (int)$p['id']) ? 'selected' : '' ?>><?= h((string)$p['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <div class="grid-2">
        <div><label>Model ID (upstream)</label><input type="text" name="model_id" required placeholder="llama-3.3-70b-versatile" value="<?= h((string)($editModel['model_id'] ?? '')) ?>"></div>
        <div><label>Görünen ad</label><input type="text" name="display_name" placeholder="Llama 3.3 70B" value="<?= h((string)($editModel['display_name'] ?? '')) ?>"></div>
      </div>
      <div class="grid-2">
        <div><label>Bağlam penceresi</label><input type="number" name="context_window" placeholder="131072" value="<?= h((string)($editModel['context_window'] ?? '')) ?>"></div>
        <div><label>Kota notu</label><input type="text" name="quota_hint" placeholder="14.4K RPM" value="<?= h((string)($editModel['quota_hint'] ?? '')) ?>"></div>
      </div>
      <div class="check-row">
        <label><input type="checkbox" name="supports_stream" value="1" <?= (!$editModel || (int)$editModel['supports_stream'] === 1) ? 'checked' : '' ?>> Streaming</label>
        <label><input type="checkbox" name="supports_tools" value="1" <?= ($editModel && (int)$editModel['supports_tools'] === 1) ? 'checked' : '' ?>> Tools</label>
        <label><input type="checkbox" name="supports_vision" value="1" <?= ($editModel && (int)$editModel['supports_vision'] === 1) ? 'checked' : '' ?>> Vision</label>
        <label><input type="checkbox" name="enabled" value="1" <?= (!$editModel || (int)$editModel['enabled'] === 1) ? 'checked' : '' ?>> Aktif</label>
      </div>
      <div class="form-actions">
        <button type="submit" class="btn btn-sm"><?= $editModel ? 'Güncelle' : 'Model ekle' ?></button>
        <?php if ($editModel): ?><a class="btn btn-ghost btn-sm" href="<?= h($base) ?>/admin#models">İptal</a><?php endif; ?>
      </div>
    </form>
    <div class="table-wrap" style="margin-top:20px">
      <table>
        <thead><tr><th>Model</th><th>Sağlayıcı</th><th>Özellik</th><th>İşlem</th></tr></thead>
        <tbody>
        <?php foreach ($allModels as $m): ?>
          <tr>
            <td><strong><?= h((string)$m['display_name']) ?></strong><br><code class="muted small"><?= h((string)$m['model_id']) ?></code></td>
            <td><?= h((string)($providerMap[(int)$m['provider_id']]['name'] ?? '—')) ?></td>
            <td><?= (int)$m['enabled'] === 1 ? '<span class="badge badge-lime">Aktif</span>' : '<span class="badge badge-red">Kapalı</span>' ?></td>
            <td><div class="action-row">
              <a class="btn btn-ghost btn-sm" href="<?= h($base) ?>/admin?edit_model=<?= (int)$m['id'] ?>#models">Düzenle</a>
              <form method="post" action="<?= h($base) ?>/admin" data-confirm="Bu model silinsin mi?">
                <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                <input type="hidden" name="action" value="delete_model">
                <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                <button type="submit" class="btn btn-danger btn-sm">Sil</button>
              </form>
            </div></td>
          </tr>
        <?php endforeach; ?>
        <?php if ($allModels === []): ?><tr><td colspan="4" class="muted">Henüz model yok.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>

<section class="panel">
  <div class="panel-head"><h2>Kullanıcılar</h2><span class="badge"><?= count($users) ?></span></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>ID</th><th>Kullanıcı</th><th>Anahtar</th><th>Rol</th><th>Kayıt</th></tr></thead>
      <tbody>
      <?php foreach ($users as $u): ?>
        <tr>
          <td><?= (int)$u['id'] ?></td>
          <td><?= h((string)$u['username']) ?></td>
          <td><code><?= h((string)($u['api_key_prefix'] ?? '—')) ?>…</code></td>
          <td><?= (int)$u['is_admin'] === 1 ? '<span class="badge badge-lime">Yönetici</span>' : '<span class="badge">Kullanıcı</span>' ?></td>
          <td class="muted small"><?= h((string)$u['created_at']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
