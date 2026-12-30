<?php
declare(strict_types=1);
$host = $_SERVER['HTTP_HOST'] ?? 'sunucunuz';
$exampleBase = (($_SERVER['HTTPS'] ?? '') === 'on' ? 'https://' : 'http://') . $host . $base;
?>
<div class="section-head">
  <span class="eyebrow">API referansı</span>
  <h1>Dokümantasyon</h1>
  <p>SuperFreeAPI, OpenAI-uyumlu tek bir uçtan tüm ücretsiz sağlayıcılarına yönlendirir.</p>
</div>

<section class="panel">
  <h2>Uç noktalar</h2>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Metot</th><th>Yol</th><th>Açıklama</th></tr></thead>
      <tbody>
        <tr><td><span class="badge badge-lime">GET</span></td><td><code>/health</code></td><td>Açık sağlık kontrolü ve veritabanı durumu</td></tr>
        <tr><td><span class="badge badge-lime">GET</span></td><td><code>/v1/models</code></td><td>Hesabında kullanılabilir modeller + <code>auto</code></td></tr>
        <tr><td><span class="badge badge-lime">GET</span></td><td><code>/v1/providers/status</code></td><td>Bağlı sağlayıcıların cooldown ve durum bilgisi</td></tr>
        <tr><td><span class="badge">POST</span></td><td><code>/v1/chat/completions</code></td><td>OpenAI-uyumlu sohbet (JSON veya <code>stream: true</code> SSE)</td></tr>
      </tbody>
    </table>
  </div>
  <p class="muted small">Tüm API isteklerinde <code>Authorization: Bearer sfapi_…</code> başlığı gerekir. Alt dizine kurulumda yolların önüne o dizin eklenir.</p>
</section>

<div class="grid-2">
  <section class="panel">
    <h2>Otomatik geçiş</h2>
    <p class="muted"><code>model: "auto"</code> ile tüm aktif sağlayıcı rotaları öncelik sırasıyla denenir. Bir rota 429, 5xx veya bağlantı hatası dönerse kalıcı cooldown yazılır ve sıradaki rotaya geçilir. <code>Retry-After</code> başlığı dikkate alınır. Başarılı yanıtta <code>X-SuperFreeAPI-Route</code> başlığı gerçek sağlayıcıyı gösterir.</p>
    <pre><code>curl <?= h($exampleBase) ?>/v1/chat/completions \
  -H "Authorization: Bearer sfapi_ANAHTARIN" \
  -H "Content-Type: application/json" \
  -d '{"model":"auto","messages":[{"role":"user","content":"Merhaba"}]}'</code></pre>
  </section>
  <section class="panel">
    <h2>Streaming (SSE)</h2>
    <p class="muted">İlk bayt gönderilmeden önce failover yapılır; akış başladıktan sonra yanıt kesilmeden tokenlar aktarılır.</p>
    <pre><code>curl -N <?= h($exampleBase) ?>/v1/chat/completions \
  -H "Authorization: Bearer sfapi_ANAHTARIN" \
  -H "Content-Type: application/json" \
  -d '{"model":"auto","stream":true,
       "messages":[{"role":"user","content":"Bir hikaye yaz"}]}'</code></pre>
  </section>
</div>

<section class="panel">
  <h2>Python / OpenAI SDK</h2>
  <pre><code>from openai import OpenAI

client = OpenAI(
    base_url="<?= h($exampleBase) ?>/v1",
    api_key="sfapi_ANAHTARIN",
)
r = client.chat.completions.create(
    model="auto",
    messages=[{"role": "user", "content": "Merhaba"}],
)
print(r.choices[0].message.content)</code></pre>
</section>
