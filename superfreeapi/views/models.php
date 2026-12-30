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
  <span class="eyebrow">Canlı katalog</span>
  <h1>Ücretsiz model kataloğu</h1>
  <p>Yönetici tarafından tanımlanan tüm OpenAI-uyumlu sağlayıcı ve modeller. Kullanmak için panele kendi ücretsiz anahtarını eklemen yeterli.</p>
</div>
<div class="stats">
  <div class="stat"><strong><?= count($providers) ?></strong><span>sağlayıcı</span></div>
  <div class="stat"><strong><?= count($rows) ?></strong><span>model rotası</span></div>
  <div class="stat"><strong>auto</strong><span>otomatik geçiş</span></div>
</div>
<section class="panel">
  <div class="toolbar">
    <input type="text" data-filter-target="#catalog-list" placeholder="Model, sağlayıcı veya model ID ara…">
  </div>
  <div class="table-wrap" id="catalog-list">
    <table>
      <thead><tr><th>Model</th><th>Sağlayıcı</th><th>Bağlam</th><th>Kota notu</th><th>Özellikler</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): $m = $r['model']; $p = $r['provider']; ?>
        <tr data-search="<?= h((string)$m['model_id'] . ' ' . (string)$m['display_name'] . ' ' . (string)$p['name'] . ' ' . (string)$p['slug']) ?>">
          <td><strong><?= h((string)$m['display_name']) ?></strong><br><code class="muted small"><?= h((string)$m['model_id']) ?></code></td>
          <td><?= h((string)$p['name']) ?></td>
          <td><?= $m['context_window'] ? number_format((int)$m['context_window']) : '—' ?></td>
          <td class="muted small"><?= h((string)($m['quota_hint'] ?? '—')) ?></td>
          <td>
            <?php if ((int)$m['supports_stream'] === 1): ?><span class="badge">SSE</span><?php endif; ?>
            <?php if ((int)$m['supports_tools'] === 1): ?><span class="badge badge-lime">Tool</span><?php endif; ?>
            <?php if ((int)$m['supports_vision'] === 1): ?><span class="badge badge-amber">Vision</span><?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if ($rows === []): ?><tr><td colspan="5" class="muted">Henüz katalog boş.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
