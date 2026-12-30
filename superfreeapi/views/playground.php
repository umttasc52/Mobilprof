<?php
declare(strict_types=1);
$models = catalog_user_models((int)$user['id']);
$modelOptions = [['id' => 'auto', 'display_name' => 'auto (otomatik geçiş)']];
foreach ($models as $m) $modelOptions[] = $m;
?>
<div class="section-head">
  <span class="eyebrow">Test alanı</span>
  <h1>Playground</h1>
  <p>Tek anahtarınla rotaları dene; yanıt başlığında hangi sağlayıcının cevap verdiğini gör.</p>
</div>
<section class="panel">
  <form id="playground-form" data-base="<?= h($base) ?>">
    <label for="pg-key">Birleşik API anahtarın (<code>sfapi_…</code>)</label>
    <input id="pg-key" type="password" required autocomplete="off" placeholder="sfapi_...">
    <div class="grid-2">
      <div><label for="pg-model">Model</label>
        <select id="pg-model" name="model">
          <?php foreach ($modelOptions as $m): ?>
            <option value="<?= h((string)$m['id']) ?>"><?= h((string)$m['display_name']) ?> (<?= h((string)$m['id']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div><label class="check-row" style="margin-top:28px"><input id="pg-stream" type="checkbox" checked> Streaming (SSE)</label></div>
    </div>
    <label for="pg-message">Mesaj</label>
    <textarea id="pg-message" rows="4" required placeholder="Bir şey sor…">Merhaba! Hangi sağlayıcı üzerinden yanıt veriyorsun?</textarea>
    <div class="form-actions">
      <button id="playground-run" type="submit" class="btn">İsteği gönder</button>
      <a class="btn btn-ghost" href="<?= h($base) ?>/dashboard">Sağlayıcı anahtarı ekle</a>
    </div>
  </form>
  <div style="margin-top:20px">
    <strong id="playground-status" class="small muted">Hazır</strong>
    <pre id="playground-output"></pre>
  </div>
</section>
