<?php
declare(strict_types=1);
$providers = catalog_providers(true);
$rows = [];
foreach ($providers as $p) {
    foreach (catalog_models((int)$p['id'], true) as $m) {
        $rows[] = ['provider' => $p, 'model' => $m];
    }
}
?>
<div class="section-head">
  <span class="eyebrow">Katalog</span>
  <h1>Ücretsiz modeller</h1>
  <p class="muted small"><?= count($providers) ?> sağlayıcı · <?= count($rows) ?> model rotası</p>
</div>
<section class="panel">
  <div class="toolbar"><input type="text" data-filter-target="#catalog-list" placeholder="Model veya sağlayıcı ara…"></div>
  <div class="table-wrap" id="catalog-list">
    <table><tbody>
    <?php foreach ($rows as $r): $m = $r['model']; $p = $r['provider']; ?>
      <tr data-search="<?= h((string)$m['model_id'] . ' ' . (string)$m['display_name'] . ' ' . (string)$p['name']) ?>">
        <td><strong><?= h((string)$m['display_name']) ?></strong><br><code class="muted small"><?= h((string)$m['model_id']) ?></code></td>
        <td class="muted small"><?= h((string)$p['name']) ?></td>
        <td class="small"><?php if ((int)$m['supports_stream'] === 1): ?><span class="badge">SSE</span><?php endif; ?>
          <?php if ((int)$m['supports_tools'] === 1): ?><span class="badge badge-lime">Tool</span><?php endif; ?>
          <?php if ((int)$m['supports_vision'] === 1): ?><span class="badge badge-amber">Vision</span><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if ($rows === []): ?><tr><td class="empty">Katalog henüz boş.</td></tr><?php endif; ?>
    </tbody></table>
  </div>
</section>
