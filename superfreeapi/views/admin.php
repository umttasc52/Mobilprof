<?php
declare(strict_types=1);
$providers = catalog_providers(false);
$providerMap = [];
foreach ($providers as $p) $providerMap[(int)$p['id']] = $p;
$allModels = db()->query('SELECT * FROM models ORDER BY provider_id, model_id')->fetchAll();
$users = db()->query('SELECT id, username, is_admin, created_at FROM users ORDER BY id')->fetchAll();
$editProviderId = (int)($_GET['edit_provider'] ?? 0);
$editProvider = null;
foreach ($providers as $p) if ((int)$p['id'] === $editProviderId) $editProvider = $p;
$editModel = null;
if ((int)($_GET['edit_model'] ?? 0) > 0) {
    $editModel = db()->prepare('SELECT * FROM models WHERE id = ? LIMIT 1')->execute([(int)$_GET['edit_model']])->fetch() ?: null;
}
?>
<div class="section-head">
  <span class="eyebrow">Yönetim</span>
  <h1>Katalog</h1>
  <p class="muted small">Hazır ücretsiz sağlayıcıları tek tıkla yükleyebilir veya kendi OpenAI-uyumlu uçlarını ekleyebilirsin.</p>
  <form method="post" action="<?= h($base) ?>/admin" class="form-actions">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="action" value="load_presets">
    <button type="submit" class="btn btn-primary btn-sm">Hazır sağlayıcıları yükle (15 sağlayıcı)</button>
  </form>
</div>

<section class="panel" id="providers">
  <div class="panel-head"><h2>Sağlayıcılar</h2><span class="badge"><?= count($providers) ?></span></div>
  <form method="post" action="<?= h($base) ?>/admin">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="action" value="save_provider">
    <input type="hidden" name="id" value="<?= $editProvider ? (int)$editProvider['id'] : 0 ?>">
    <input type="hidden" name="auth_header" value="<?= h((string)($editProvider['auth_header'] ?? 'Authorization')) ?>">
    <input type="hidden" name="auth_prefix" value="<?= h((string)($editProvider['auth_prefix'] ?? 'Bearer')) ?>">
    <div class="row">
      <div><label>Slug</label><input type="text" name="slug" required pattern="[a-z0-9-]+" placeholder="groq" value="<?= h((string)($editProvider['slug'] ?? '')) ?>"></div>
      <div><label>Ad</label><input type="text" name="name" required placeholder="Groq" value="<?= h((string)($editProvider['name'] ?? '')) ?>"></div>
    </div>
    <label>Base URL</label>
    <input type="url" name="base_url" required placeholder="https://api.groq.com/openai/v1" value="<?= h((string)($editProvider['base_url'] ?? '')) ?>">
    <div class="row">
      <div><label>Öncelik</label><input type="number" name="priority" value="<?= (int)($editProvider['priority'] ?? 100) ?>"></div>
      <div><label>Ek başlıklar (JSON)</label><input type="text" name="extra_headers" placeholder='{}' value="<?= h((string)($editProvider['extra_headers'] ?? '{}')) ?>"></div>
    </div>
    <div class="check-row">
      <label><input type="checkbox" name="enabled" value="1" <?= (!$editProvider || (int)$editProvider['enabled'] === 1) ? 'checked' : '' ?>> Aktif</label>
    </div>
    <div class="form-actions"><button type="submit" class="btn btn-sm"><?= $editProvider ? 'Güncelle' : 'Ekle' ?></button>
      <?php if ($editProvider): ?><a class="btn btn-sm" href="<?= h($base) ?>/admin#providers">İptal</a><?php endif; ?>
    </div>
  </form>
  <div class="table-wrap" style="margin-top:14px">
    <table><tbody>
    <?php foreach ($providers as $p): ?>
      <tr>
        <td><strong><?= h((string)$p['name']) ?></strong><br><code class="muted small"><?= h((string)$p['base_url']) ?></code></td>
        <td class="small"><?= (int)$p['enabled'] === 1 ? '<span class="badge badge-lime">Aktif</span>' : '<span class="badge badge-red">Kapalı</span>' ?></td>
        <td><div class="action-row">
          <a class="btn btn-sm" href="<?= h($base) ?>/admin?edit_provider=<?= (int)$p['id'] ?>#providers">Düzenle</a>
          <form method="post" action="<?= h($base) ?>/admin" data-confirm="Bu sağlayıcı ve modelleri silinsin mi?">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="delete_provider">
            <input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button type="submit" class="btn btn-sm btn-danger">Sil</button>
          </form>
        </div></td>
      </tr>
    <?php endforeach; ?>
    <?php if ($providers === []): ?><tr><td class="empty">Henüz sağlayıcı yok.</td></tr><?php endif; ?>
    </tbody></table>
  </div>
</section>

<section class="panel" id="models">
  <div class="panel-head"><h2>Modeller</h2><span class="badge"><?= count($allModels) ?></span></div>
  <form method="post" action="<?= h($base) ?>/admin">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="action" value="save_model">
    <input type="hidden" name="id" value="<?= $editModel ? (int)$editModel['id'] : 0 ?>">
    <div class="row">
      <div><label>Sağlayıcı</label><select name="provider_id" required>
        <option value="">Seçin…</option>
        <?php foreach ($providers as $p): ?>
          <option value="<?= (int)$p['id'] ?>" <?= ($editModel && (int)$editModel['provider_id'] === (int)$p['id']) ? 'selected' : '' ?>><?= h((string)$p['name']) ?></option>
        <?php endforeach; ?>
      </select></div>
      <div><label>Model ID</label><input type="text" name="model_id" required placeholder="llama-3.3-70b-versatile" value="<?= h((string)($editModel['model_id'] ?? '')) ?>"></div>
    </div>
    <div class="row">
      <div><label>Görünen ad</label><input type="text" name="display_name" value="<?= h((string)($editModel['display_name'] ?? '')) ?>"></div>
      <div><label>Bağlam</label><input type="number" name="context_window" value="<?= h((string)($editModel['context_window'] ?? '')) ?>"></div>
    </div>
    <div class="check-row">
      <label><input type="checkbox" name="supports_stream" value="1" <?= (!$editModel || (int)$editModel['supports_stream'] === 1) ? 'checked' : '' ?>> Streaming</label>
      <label><input type="checkbox" name="supports_tools" value="1" <?= ($editModel && (int)$editModel['supports_tools'] === 1) ? 'checked' : '' ?>> Tools</label>
      <label><input type="checkbox" name="supports_vision" value="1" <?= ($editModel && (int)$editModel['supports_vision'] === 1) ? 'checked' : '' ?>> Vision</label>
      <label><input type="checkbox" name="enabled" value="1" <?= (!$editModel || (int)$editModel['enabled'] === 1) ? 'checked' : '' ?>> Aktif</label>
    </div>
    <div class="form-actions"><button type="submit" class="btn btn-sm"><?= $editModel ? 'Güncelle' : 'Ekle' ?></button>
      <?php if ($editModel): ?><a class="btn btn-sm" href="<?= h($base) ?>/admin#models">İptal</a><?php endif; ?>
    </div>
  </form>
  <div class="toolbar" style="margin-top:14px"><input type="text" data-filter-target="#admin-model-list" placeholder="Model ara…"></div>
  <div class="table-wrap" id="admin-model-list">
    <table><tbody>
    <?php foreach ($allModels as $m): ?>
      <tr data-search="<?= h((string)$m['model_id'] . ' ' . (string)$m['display_name'] . ' ' . (string)($providerMap[(int)$m['provider_id']]['name'] ?? '')) ?>">
        <td><strong><?= h((string)$m['display_name']) ?></strong><br><code class="muted small"><?= h((string)$m['model_id']) ?></code></td>
        <td class="muted small"><?= h((string)($providerMap[(int)$m['provider_id']]['name'] ?? '—')) ?></td>
        <td><div class="action-row">
          <a class="btn btn-sm" href="<?= h($base) ?>/admin?edit_model=<?= (int)$m['id'] ?>#models">Düzenle</a>
          <form method="post" action="<?= h($base) ?>/admin" data-confirm="Bu model silinsin mi?">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="delete_model">
            <input type="hidden" name="id" value="<?= (int)$m['id'] ?>"><button type="submit" class="btn btn-sm btn-danger">Sil</button>
          </form>
        </div></td>
      </tr>
    <?php endforeach; ?>
    <?php if ($allModels === []): ?><tr><td class="empty">Henüz model yok.</td></tr><?php endif; ?>
    </tbody></table>
  </div>
</section>

<details class="panel">
  <summary>Kullanıcılar (<?= count($users) ?>)</summary>
  <div class="table-wrap"><table><tbody>
  <?php foreach ($users as $u): ?>
    <tr><td><?= h((string)$u['username']) ?></td><td class="small"><?= (int)$u['is_admin'] === 1 ? 'Yönetici' : 'Kullanıcı' ?></td><td class="muted small"><?= h((string)$u['created_at']) ?></td></tr>
  <?php endforeach; ?>
  </tbody></table></div>
</details>
