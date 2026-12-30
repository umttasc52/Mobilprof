<?php
declare(strict_types=1);
$host = $_SERVER['HTTP_HOST'] ?? 'sunucunuz';
$exampleBase = (($_SERVER['HTTPS'] ?? '') === 'on' ? 'https://' : 'http://') . $host . $base;
?>
<section class="section">
  <span class="eyebrow">Tek API · Ücretsiz modeller</span>
  <h1>Ücretsiz modelleri <span style="color:var(--accent)">tek anahtardan</span> kullan.</h1>
  <p class="lead">Kendi ücretsiz sağlayıcı anahtarlarını ekle; biri kotayı doldurduğunda SuperFreeAPI otomatik olarak diğerine geçer.</p>
  <div class="form-actions">
    <a class="btn btn-primary" href="<?= h($base . ($user ? '/dashboard' : '/register')) ?>"><?= $user ? 'Panele git' : 'Ücretsiz başla' ?></a>
    <a class="btn" href="<?= h($base) ?>/models">Modeller</a>
  </div>
</section>

<div class="steps">
  <div class="step"><strong>1. Sağlayıcı ekle</strong><span>Providers sayfasından kendi ücretsiz anahtarını bağla.</span></div>
  <div class="step"><strong>2. Anahtarını bağla</strong><span>Kendi ücretsiz anahtarın şifreli saklanır.</span></div>
  <div class="step"><strong>3. Tek API ile kullan</strong><span><code>model: "superfreeapi"</code> otomatik geçiş yapar.</span></div>
</div>

<section class="panel">
  <h2>İlk istek</h2>
  <pre><code>curl <?= h($exampleBase) ?>/v1/chat/completions \
  -H "Authorization: Bearer sfapi_ANAHTARIN" \
  -H "Content-Type: application/json" \
  -d '{"model":"superfreeapi","messages":[{"role":"user","content":"Merhaba"}]}'</code></pre>
</section>
