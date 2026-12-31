<?php
declare(strict_types=1);
$uid = (int)$user['id'];
$keys = vault_user_keys($uid);
$activeRoutes = 0;
foreach ($keys as $k) {
    $activeRoutes += count(catalog_models((int)$k['provider_id'], true));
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
$totalReq = 0; $totalFail = 0; $lastStatus = '';
$perProvider = [];
foreach ($usage as $u) {
    $totalReq += (int)$u['requests'];
    $totalFail += (int)$u['failures'];
    if ($lastStatus === '' && $u['last_status'] !== null) $lastStatus = (string)$u['last_status'];
    $pname = (string)($u['provider_name'] ?? 'Diğer');
    if (!isset($perProvider[$pname])) $perProvider[$pname] = ['requests' => 0, 'failures' => 0];
    $perProvider[$pname]['requests'] += (int)$u['requests'];
    $perProvider[$pname]['failures'] += (int)$u['failures'];
}
$statusLabel = static function (string $s): string {
    if ($s === '') return '—';
    $n = (int)$s;
    return ($n >= 200 && $n < 300) ? 'Başarılı' : 'Hata (' . $s . ')';
};
$lastStatusText = $statusLabel($lastStatus);
?>
<div class="section-head">
  <span class="eyebrow"><svg class="icon icon-sm" aria-hidden="true"><use href="#i-bolt"/></svg>Panel</span>
  <h1>Merhaba, <?= h((string)$user['username']) ?></h1>
  <p class="muted small">Tek model <code>superfreeapi</code> · <?= (int)$activeRoutes ?> aktif rota arasında otomatik geçiş</p>
</div>

<div class="steps">
  <div class="step"><strong><svg class="icon icon-sm" style="vertical-align:-2px;color:var(--accent)" aria-hidden="true"><use href="#i-key"/></svg> Anahtar</strong><span><?= h((string)($user['api_key_prefix'] ?? '—')) ?>… · <?= count($keys) ?> sağlayıcı bağlı</span></div>
  <div class="step"><strong><svg class="icon icon-sm" style="vertical-align:-2px;color:var(--lime)" aria-hidden="true"><use href="#i-bolt"/></svg> İstek</strong><span><?= (int)$totalReq ?> toplam · <?= (int)$totalFail ?> hata</span></div>
  <div class="step"><strong><svg class="icon icon-sm" style="vertical-align:-2px;color:var(--accent-2)" aria-hidden="true"><use href="#i-shield"/></svg> Son durum</strong><span><?= h($lastStatusText) ?></span></div>
</div>

<section class="panel">
  <div class="panel-head"><h2>Hızlı erişim</h2><span class="badge badge-lime">Hazır</span></div>
  <div class="notice-list">
    <div class="list-row"><div><span class="title"><svg class="icon icon-sm" style="color:var(--accent)" aria-hidden="true"><use href="#i-key"/></svg> Keys</span><div class="sub">Birleşik API anahtarın ve doküman</div></div><a class="btn btn-xs btn-primary" href="<?= h($base) ?>/keys">Aç</a></div>
    <div class="list-row"><div><span class="title"><svg class="icon icon-sm" style="color:var(--lime)" aria-hidden="true"><use href="#i-server"/></svg> Providers</span><div class="sub">Sağlayıcı ekle ve düzenle</div></div><a class="btn btn-xs" href="<?= h($base) ?>/providers">Aç</a></div>
    <div class="list-row"><div><span class="title"><svg class="icon icon-sm" style="color:var(--accent-2)" aria-hidden="true"><use href="#i-bolt"/></svg> API dokümanı</span><div class="sub">Base URL ve istek örnekleri</div></div><a class="btn btn-xs" href="<?= h($base) ?>/keys#api-doc">Aç</a></div>
  </div>
</section>

<?php if ($usage !== []): ?>
<details class="panel">
  <summary>Kullanım özeti (<?= (int)$totalReq ?> istek)</summary>
  <div class="table-wrap">
    <table><thead><tr><th>Sağlayıcı</th><th>İstek</th><th>Hata</th></tr></thead><tbody>
      <?php foreach ($perProvider as $pname => $row): ?>
        <tr><td><?= h((string)$pname) ?></td><td><?= (int)$row['requests'] ?></td><td><?= (int)$row['failures'] ?></td></tr>
      <?php endforeach; ?>
      <tr><td><strong>Toplam</strong></td><td><strong><?= (int)$totalReq ?></strong></td><td><strong><?= (int)$totalFail ?></strong></td></tr>
    </tbody></table>
  </div>
</details>
<?php endif; ?>
