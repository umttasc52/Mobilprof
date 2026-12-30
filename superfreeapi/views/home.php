<?php
declare(strict_types=1);
$providers = catalog_providers(true);
$modelCount = 0;
foreach ($providers as $p) {
    $modelCount += count(catalog_models((int)$p['id'], true));
}
$host = $_SERVER['HTTP_HOST'] ?? 'sunucunuz';
$exampleBase = (($_SERVER['HTTPS'] ?? '') === 'on' ? 'https://' : 'http://') . $host . $base;
?>
<section class="hero">
  <span class="eyebrow">Tek API · Sonsuz Ücretsiz Rota</span>
  <h1>Ücretsiz modelleri <span>tek bir kapıdan</span> yönet.</h1>
  <p class="lead">Kendi ücretsiz sağlayıcı anahtarlarını ekle, <code>sfapi_…</code> tek anahtarıyla tüm modellere eriş. Bir sağlayıcı 429 veya 5xx dönerse SuperFreeAPI otomatik olarak sıradaki ücretsiz rotaya geçer.</p>
  <div class="hero-actions">
    <a class="btn btn-lime" href="<?= h($base) ?>/<?= $user ? 'dashboard' : 'register' ?>"><?= $user ? 'Panele git' : 'Ücretsiz başla' ?></a>
    <a class="btn btn-ghost" href="<?= h($base) ?>/models">Model kataloğunu gez</a>
    <a class="btn btn-ghost" href="<?= h($base) ?>/docs">API dokümanı</a>
  </div>
</section>

<div class="stats">
  <div class="stat"><strong><?= (int)count($providers) ?></strong><span>aktif sağlayıcı</span></div>
  <div class="stat"><strong><?= (int)$modelCount ?></strong><span>tanımlı model</span></div>
  <div class="stat"><strong>SSE</strong><span>canlı akış desteği</span></div>
  <div class="stat"><strong>AES-256</strong><span>şifreli anahtar kasası</span></div>
</div>

<section class="section">
  <div class="section-head"><h2>Nasıl çalışır?</h2><p>Üç adımda bütün ücretsiz kotan tek bir uçta birleşir.</p></div>
  <div class="grid-3">
    <div class="card"><span class="step-num">1</span><h3>Sağlayıcı ekle</h3><p>Yönetici panelinden OpenAI-uyumlu ücretsiz sağlayıcıları ve modelleri tanımla. Sınır yok, istediğin kadar ekle.</p></div>
    <div class="card"><span class="step-num">2</span><h3>Kendi anahtarını bağla</h3><p>Groq, OpenRouter, Google AI Studio veya başka bir ücretsiz anahtarını panele gir. Anahtarın AES-256-GCM ile şifrelenir.</p></div>
    <div class="card"><span class="step-num">3</span><h3>Tek API ile kullan</h3><p><code>model: "auto"</code> gönder; SuperFreeAPI sağlıklı rotayı seçer, hata olursa bekleme (cooldown) koyup diğerine geçer.</p></div>
  </div>
</section>

<section class="section">
  <div class="section-head"><h2>Öne çıkanlar</h2></div>
  <div class="grid-3">
    <div class="card"><h3>Otomatik geçiş</h3><p>429, 5xx veya bağlantı hatasında kalıcı cooldown ve Retry-After desteğiyle sıradaki sağlayıcıya geçer.</p></div>
    <div class="card"><h3>Streaming (SSE)</h3><p><code>stream: true</code> ile token token akış. İlk bayttan önce failover, yanıt başlığında gerçek rota bilgisi.</p></div>
    <div class="card"><h3>Tek anahtar</h3><p>Uygulamaların yalnızca <code>sfapi_…</code> anahtarını bilir; sağlayıcı anahtarların dışarı asla çıkmaz.</p></div>
  </div>
</section>

<section class="section">
  <div class="section-head"><h2>10 saniyede ilk istek</h2><p>Herhangi bir OpenAI SDK'sını <code>base_url</code> ile yönlendirmen yeterli.</p></div>
  <pre><code>curl <?= h($exampleBase) ?>/v1/chat/completions \
  -H "Authorization: Bearer sfapi_ANAHTARIN" \
  -H "Content-Type: application/json" \
  -d '{"model":"auto","messages":[{"role":"user","content":"Merhaba!"}]}'</code></pre>
</section>
