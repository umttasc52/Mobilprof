<?php
declare(strict_types=1);
$host = $_SERVER['HTTP_HOST'] ?? 'sunucunuz';
$exampleBase = (($_SERVER['HTTPS'] ?? '') === 'on' ? 'https://' : 'http://') . $host . $base;
$pretty = <<<'JSON'
{
  "object": "list",
  "data": [
    {
      "id": "superfreeapi",
      "object": "model",
      "owned_by": "superfreeapi"
    }
  ]
}
JSON;
?>
<div class="section-head">
  <span class="eyebrow"><svg class="icon icon-sm" aria-hidden="true"><use href="#i-key"/></svg>Anahtarlar</span>
  <h1>Keys</h1>
  <p class="muted small">Birleşik anahtarın ve OpenAI-uyumlu API kullanımı.</p>
</div>

<section class="panel">
  <div class="panel-head"><h2>Birleşik API anahtarı</h2><span class="badge badge-lime"><?= h((string)($user['api_key_prefix'] ?? '—')) ?>…</span></div>
  <p class="muted small">İstemci ayarı: Base URL <code><?= h($exampleBase) ?>/v1</code>, model <code>superfreeapi</code>. Yeni anahtar üretmek eskisini geçersiz kılar.</p>
  <div class="form-actions">
    <form method="post" action="<?= h($base) ?>/keys" data-confirm="Yeni anahtar üretmek mevcut anahtarı geçersiz kılacak. Devam?">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="rotate_key">
      <button type="submit" class="btn btn-xs">Yeni anahtar üret</button>
    </form>
    <a class="btn btn-xs btn-primary" href="<?= h($base) ?>/providers">Sağlayıcıları yönet</a>
  </div>
</section>

<section class="panel" id="api-doc">
  <div class="panel-head"><h2><svg class="icon icon-sm" style="vertical-align:-2px;color:var(--accent)" aria-hidden="true"><use href="#i-server"/></svg> Uç noktalar</h2><span class="badge badge-lime">OpenAI uyumlu</span></div>
  <p class="muted small">OpenAI-uyumlu tek uç nokta. İstemci yalnızca <code>superfreeapi</code> modelini görür; rotalar arka planda yönetilir.</p>
  <div class="table-wrap"><table><tbody>
    <tr><td><span class="badge badge-lime">GET</span></td><td><code>/v1/models</code></td><td class="muted">Tek sanal model: <code>superfreeapi</code></td></tr>
    <tr><td><span class="badge badge-lime">GET</span></td><td><code>/v1/providers/status</code></td><td class="muted">Genel durum ve aktif rota sayısı</td></tr>
    <tr><td><span class="badge">POST</span></td><td><code>/v1/chat/completions</code></td><td class="muted">Sohbet (JSON veya SSE)</td></tr>
    <tr><td><span class="badge">GET</span></td><td><code>/health</code></td><td class="muted">Servis ve veritabanı durumu</td></tr>
  </tbody></table></div>
  <pre><code><?= h($pretty) ?></code></pre>
</section>

<section class="panel">
  <div class="panel-head"><h2><svg class="icon icon-sm" style="vertical-align:-2px;color:var(--accent)" aria-hidden="true"><use href="#i-bolt"/></svg> İstek</h2><span class="badge">JSON / SSE</span></div>
  <p class="muted small"><code>model: "superfreeapi"</code> tüm aktif ücretsiz rotaları öncelik sırasıyla dener; 429/5xx/boş yanıt durumunda cooldown yazıp sıradaki rotaya geçer. Yanıttaki <code>model</code> alanı her zaman <code>superfreeapi</code> olarak döner; alt sağlayıcı adları istemciye açılmaz.</p>
  <div class="panel-head" style="margin:12px 0 0"><span class="muted small">JSON</span><button type="button" class="btn btn-xs" data-copy="#curl-json">Kopyala</button></div>
  <pre id="curl-json"><code>curl <?= h($exampleBase) ?>/v1/chat/completions \
  -H "Authorization: Bearer sfapi_ANAHTARIN" \
  -H "Content-Type: application/json" \
  -d '{"model":"superfreeapi","messages":[{"role":"user","content":"Merhaba"}]}'</code></pre>
  <div class="panel-head" style="margin:12px 0 0"><span class="muted small">Streaming (SSE)</span><button type="button" class="btn btn-xs" data-copy="#curl-sse">Kopyala</button></div>
  <pre id="curl-sse"><code>curl <?= h($exampleBase) ?>/v1/chat/completions \
  -H "Authorization: Bearer sfapi_ANAHTARIN" \
  -H "Content-Type: application/json" \
  -d '{"model":"superfreeapi","stream":true,"messages":[{"role":"user","content":"Merhaba"}]}'</code></pre>
</section>

<section class="panel">
  <div class="panel-head"><h2><svg class="icon icon-sm" style="vertical-align:-2px;color:var(--lime)" aria-hidden="true"><use href="#i-lock"/></svg> İstemci ayarı</h2><button type="button" class="btn btn-xs" data-copy="#client-cfg">Kopyala</button></div>
  <p class="muted small">OpenAI-uyumlu provider olarak Base URL <code><?= h($exampleBase) ?>/v1</code>, API anahtar <code>sfapi_…</code>, model <code>superfreeapi</code>.</p>
  <pre id="client-cfg"><code>base_url = "<?= h($exampleBase) ?>/v1"
api_key  = "sfapi_ANAHTARIN"
model    = "superfreeapi"</code></pre>
</section>
