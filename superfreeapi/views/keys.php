<?php
declare(strict_types=1);
?>
<div class="section-head">
  <span class="eyebrow">Anahtarlar</span>
  <h1>Keys</h1>
  <p class="muted small">Uygulamaların yalnızca bu birleşik anahtarı kullanır.</p>
</div>

<section class="panel">
  <div class="panel-head"><h2>Birleşik API anahtarı</h2><span class="badge badge-lime"><?= h((string)($user['api_key_prefix'] ?? '—')) ?>…</span></div>
  <p class="muted small">İstemci ayarı: Base URL <code><?= h($base) ?>/v1</code>, model <code>superfreeapi</code>. Yeni anahtar üretmek eskisini geçersiz kılar.</p>
  <div class="form-actions">
    <form method="post" action="<?= h($base) ?>/keys" data-confirm="Yeni anahtar üretmek mevcut anahtarı geçersiz kılacak. Devam?">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="rotate_key">
      <button type="submit" class="btn btn-xs">Yeni anahtar üret</button>
    </form>
    <a class="btn btn-xs btn-primary" href="<?= h($base) ?>/providers">Sağlayıcıları yönet</a>
  </div>
</section>
