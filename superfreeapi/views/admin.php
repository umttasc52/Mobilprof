<?php
declare(strict_types=1);
$providers = catalog_providers(false);
$providerMap = [];
foreach ($providers as $p) $providerMap[(int)$p['id']] = $p;
$allModels = db()->query('SELECT m.* FROM models m INNER JOIN providers p ON p.id = m.provider_id WHERE p.owner_user_id IS NULL ORDER BY m.provider_id, m.model_id')->fetchAll();
$users = db()->query('SELECT id, username, is_admin, created_at FROM users ORDER BY id')->fetchAll();
$editProviderId = (int)($_GET['edit_provider'] ?? 0);
$editProvider = null;
foreach ($providers as $p) if ((int)$p['id'] === $editProviderId) $editProvider = $p;
$editModel = null;
if ((int)($_GET['edit_model'] ?? 0) > 0) {
    $editModel = db()->prepare('SELECT * FROM models WHERE id = ? LIMIT 1')->execute([(int)$_GET['edit_model']])->fetch() ?: null;
}
?>
<?php
$enabledProviders = 0;
foreach ($providers as $p) if ((int)$p['enabled'] === 1) $enabledProviders++;
$enabledModels = 0;
foreach ($allModels as $m) if ((int)$m['enabled'] === 1) $enabledModels++;
?>
<section class="admin-art">
  <span class="eyebrow"><svg class="icon icon-sm" aria-hidden="true"><use href="#i-shield"/></svg>Yönetim merkezi</span>
  <h1>Katalog <span style="color:var(--accent)">&amp; altyapı</span></h1>
  <p class="muted small">Doğrulanmış ücretsiz sağlayıcıları ve modelleri buradan yönetirsin. İstemciler yalnızca <code>superfreeapi</code> görür.</p>
</section>

<div class="kpi-grid">
  <div class="kpi"><strong><?= count($providers) ?></strong><span>Sağlayıcı (<?= (int)$enabledProviders ?> aktif)</span></div>
  <div class="kpi"><strong><?= count($allModels) ?></strong><span>Model (<?= (int)$enabledModels ?> aktif)</span></div>
  <div class="kpi"><strong><?= count($users) ?></strong><span>Kayıtlı kullanıcı</span></div>
</div>

<section class="panel">
  <div class="panel-head">
    <h2><svg class="icon icon-sm" style="vertical-align:-2px;color:var(--accent)" aria-hidden="true"><use href="#i-server"/></svg> Sağlayıcılar <span class="badge"><?= count($providers) ?></span></h2>
    <div class="action-row">
      <form method="post" action="<?= h($base) ?>/admin" class="inline-form">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="load_presets">
        <button type="submit" class="btn btn-xs <?= $providers === [] ? 'btn-primary' : '' ?>">
          <svg class="icon icon-sm" aria-hidden="true"><use href="#i-bolt"/></svg><?= $providers === [] ? 'Doğrulanmış paketi yükle' : 'Hazır paketi güncelle' ?>
        </button>
      </form>
      <button type="button" class="btn btn-xs" data-refresh-assets><svg class="icon icon-sm" aria-hidden="true"><use href="#i-refresh"/></svg>CSS yenile</button>
    </div>
  </div>

  <?php if ($providers !== []): ?>
    <div class="notice-list">
    <?php foreach ($providers as $p): ?>
      <div class="list-row">
        <div>
          <span class="title"><span class="dot<?= (int)$p['enabled'] === 1 ? '' : ' dot-off' ?>"></span><?= h((string)$p['name']) ?></span>
          <div class="sub"><?= h((string)$p['slug']) ?> · <?= h((string)$p['base_url']) ?></div>
        </div>
        <div class="row-menu">
          <button type="button" class="dots-btn" data-row-menu aria-expanded="false" aria-label="İşlemler"><svg class="icon" aria-hidden="true"><use href="#i-dots"/></svg></button>
          <div class="row-dropdown" data-row-dropdown hidden>
            <a class="btn btn-xs" href="<?= h($base) ?>/admin?edit_provider=<?= (int)$p['id'] ?>#provider-form">Düzenle</a>
            <form method="post" action="<?= h($base) ?>/admin" data-confirm="Bu sağlayıcı ve modelleri silinsin mi?">
              <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="delete_provider">
              <input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button type="submit" class="btn btn-xs btn-danger">Sil</button>
            </form>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
    </div>
  <?php else: ?><p class="empty">Henüz sağlayıcı yok. Hazır paketi yükleyebilir veya elle ekleyebilirsin.</p><?php endif; ?>

  <details id="provider-form" <?= ($editProvider || $providers === []) ? 'open' : '' ?>>
    <summary><?= $editProvider ? 'Sağlayıcıyı düzenle' : 'Yeni sağlayıcı ekle' ?></summary>
    <div class="details-body">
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
          <div><label>Ek başlıklar (JSON)</label><input type="text" name="extra_headers" placeholder="{}" value="<?= h((string)($editProvider['extra_headers'] ?? '{}')) ?>"></div>
        </div>
        <div class="check-row"><label><input type="checkbox" name="enabled" value="1" <?= (!$editProvider || (int)$editProvider['enabled'] === 1) ? 'checked' : '' ?>> Aktif</label></div>
        <div class="form-actions"><button type="submit" class="btn btn-primary btn-sm"><?= $editProvider ? 'Güncelle' : 'Ekle' ?></button>
          <?php if ($editProvider): ?><a class="btn btn-sm" href="<?= h($base) ?>/admin">İptal</a><?php endif; ?>
        </div>
      </form>
    </div>
  </details>
</section>

<?php
$modelsByProvider = [];
foreach ($allModels as $m) $modelsByProvider[(int)$m['provider_id']][] = $m;
?>
<section class="panel">
  <div class="panel-head"><h2><svg class="icon icon-sm" style="vertical-align:-2px;color:var(--violet)" aria-hidden="true"><use href="#i-server"/></svg> Modeller <span class="badge"><?= count($allModels) ?></span></h2></div>
  <?php if ($allModels !== []): ?>
    <div class="toolbar"><div class="search-wrap"><svg class="icon" aria-hidden="true"><use href="#i-search"/></svg><input type="text" data-filter-target="#admin-model-list" placeholder="Model ara…"></div></div>
    <div id="admin-model-list">
    <?php foreach ($providers as $p): ?>
      <?php $pm = $modelsByProvider[(int)$p['id']] ?? []; if ($pm === []) continue; ?>
      <details class="accordion provider-models" data-provider-accordion <?= ($editModel && (int)$editModel['provider_id'] === (int)$p['id']) ? 'open' : '' ?>>
        <summary>
          <span class="dot<?= (int)$p['enabled'] === 1 ? '' : ' dot-off' ?>"></span><?= h((string)$p['name']) ?>
          <span class="accordion-sub"><?= count($pm) ?> model</span>
        </summary>
        <div class="details-body">
          <div class="table-wrap"><table><tbody>
          <?php foreach ($pm as $m): ?>
            <tr data-search="<?= h((string)$m['model_id'] . ' ' . (string)$m['display_name'] . ' ' . (string)$p['name']) ?>">
              <td><strong><?= h((string)$m['display_name']) ?></strong><div class="sub muted"><?= h((string)$m['model_id']) ?></div></td>
              <td><div class="row-menu">
                <button type="button" class="dots-btn" data-row-menu aria-expanded="false" aria-label="İşlemler"><svg class="icon" aria-hidden="true"><use href="#i-dots"/></svg></button>
                <div class="row-dropdown" data-row-dropdown hidden>
                  <a class="btn btn-xs" href="<?= h($base) ?>/admin?edit_model=<?= (int)$m['id'] ?>#model-form">Düzenle</a>
                  <form method="post" action="<?= h($base) ?>/admin" data-confirm="Bu model silinsin mi?">
                    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="delete_model">
                    <input type="hidden" name="id" value="<?= (int)$m['id'] ?>"><button type="submit" class="btn btn-xs btn-danger">Sil</button>
                  </form>
                </div>
              </div></td>
            </tr>
          <?php endforeach; ?>
          </tbody></table></div>
        </div>
      </details>
    <?php endforeach; ?>
    </div>
  <?php else: ?><p class="empty">Henüz model yok.</p><?php endif; ?>

  <details id="model-form" <?= $editModel ? 'open' : '' ?>>
    <summary><?= $editModel ? 'Modeli düzenle' : 'Yeni model ekle' ?></summary>
    <div class="details-body">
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
        <div class="form-actions"><button type="submit" class="btn btn-primary btn-sm"><?= $editModel ? 'Güncelle' : 'Ekle' ?></button>
          <?php if ($editModel): ?><a class="btn btn-sm" href="<?= h($base) ?>/admin">İptal</a><?php endif; ?>
        </div>
      </form>
    </div>
  </details>
</section>

<details class="panel">
  <summary>Kullanıcılar (<?= count($users) ?>)</summary>
  <div class="details-body notice-list">
  <?php foreach ($users as $u): ?>
    <div class="list-row"><span class="title"><?= h((string)$u['username']) ?></span>
      <span class="small muted"><?= (int)$u['is_admin'] === 1 ? 'Yönetici' : 'Kullanıcı' ?> · <?= h((string)$u['created_at']) ?></span></div>
  <?php endforeach; ?>
  </div>
</details>
