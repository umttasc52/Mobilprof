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
  <span class="eyebrow">API</span>
  <h1>Dokümantasyon</h1>
  <p class="muted">OpenAI-uyumlu tek uç nokta. İstemci yalnızca <code>superfreeapi</code> modelini görür; rotalar arka planda yönetilir.</p>
</div>

<section class="panel">
  <h2>Uç noktalar</h2>
  <div class="table-wrap"><table><tbody>
    <tr><td><span class="badge badge-lime">GET</span></td><td><code>/v1/models</code></td><td class="muted">Tek sanal model: <code>superfreeapi</code></td></tr>
    <tr><td><span class="badge badge-lime">GET</span></td><td><code>/v1/providers/status</code></td><td class="muted">Genel durum ve aktif rota sayısı</td></tr>
    <tr><td><span class="badge">POST</span></td><td><code>/v1/chat/completions</code></td><td class="muted">Sohbet (JSON veya SSE)</td></tr>
    <tr><td><span class="badge">GET</span></td><td><code>/health</code></td><td class="muted">Servis ve veritabanı durumu</td></tr>
  </tbody></table></div>
  <pre><code><?= h($pretty) ?></code></pre>
</section>

<section class="panel">
  <h2>İstek</h2>
  <p class="muted small"><code>model: "superfreeapi"</code> tüm aktif ücretsiz rotaları öncelik sırasıyla dener; 429/5xx/boş yanıt durumunda cooldown yazıp sıradaki rotaya geçer. Yanıttaki <code>model</code> alanı her zaman <code>superfreeapi</code> olarak döner; alt sağlayıcı adları istemciye açılmaz.</p>
  <pre><code>curl <?= h($exampleBase) ?>/v1/chat/completions \
  -H "Authorization: Bearer sfapi_ANAHTARIN" \
  -H "Content-Type: application/json" \
  -d '{"model":"superfreeapi","messages":[{"role":"user","content":"Merhaba"}]}'</code></pre>
  <pre><code>curl <?= h($exampleBase) ?>/v1/chat/completions \
  -H "Authorization: Bearer sfapi_ANAHTARIN" \
  -H "Content-Type: application/json" \
  -d '{"model":"superfreeapi","stream":true,"messages":[{"role":"user","content":"Merhaba"}]}'</code></pre>
</section>

<section class="panel">
  <h2>İstemci ayarı</h2>
  <p class="muted small">OpenAI-uyumlu provider olarak Base URL <code><?= h($exampleBase) ?>/v1</code>, API anahtar <code>sfapi_…</code>, model <code>superfreeapi</code>.</p>
  <pre><code>base_url = "<?= h($exampleBase) ?>/v1"
api_key  = "sfapi_ANAHTARIN"
model    = "superfreeapi"</code></pre>
</section>
