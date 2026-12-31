<?php
declare(strict_types=1);
$host = $_SERVER['HTTP_HOST'] ?? 'sunucunuz';
$exampleBase = (($_SERVER['HTTPS'] ?? '') === 'on' ? 'https://' : 'http://') . $host . $base;
?>
<section class="hero-art">
  <span class="eyebrow"><svg class="icon icon-sm" aria-hidden="true"><use href="#i-bolt"/></svg>Tek API · Ücretsiz modeller</span>
  <h1>Ücretsiz modelleri <span style="color:var(--accent)">tek anahtardan</span> kullan.</h1>
  <p class="lead">Kendi ücretsiz sağlayıcı anahtarlarını ekle; biri kotayı doldurduğunda SuperFreeAPI otomatik olarak diğerine geçer. Alt sağlayıcılar istemciye hiç açılmaz.</p>
  <div class="form-actions">
    <a class="btn btn-primary" href="<?= h($base . ($user ? '/dashboard' : '/register')) ?>">
      <svg class="icon icon-sm" aria-hidden="true"><use href="#i-bolt"/></svg><?= $user ? 'Panele git' : 'Ücretsiz başla' ?>
    </a>
    <a class="btn" href="<?= h($base) ?>/keys"><svg class="icon icon-sm" aria-hidden="true"><use href="#i-key"/></svg>API &amp; anahtarlar</a>
  </div>
  <div class="form-actions" style="margin-top:14px">
    <span class="badge badge-lime">BYOK · AES-256-GCM</span>
    <span class="badge">Otomatik failover</span>
    <span class="badge">OpenAI uyumlu</span>
  </div>
</section>

<div class="steps">
  <div class="step"><strong><svg class="icon icon-sm" style="vertical-align:-2px;color:var(--accent)" aria-hidden="true"><use href="#i-server"/></svg> 1. Sağlayıcı ekle</strong><span>Providers sayfasından kendi ücretsiz anahtarını bağla.</span></div>
  <div class="step"><strong><svg class="icon icon-sm" style="vertical-align:-2px;color:var(--lime)" aria-hidden="true"><use href="#i-lock"/></svg> 2. Şifreli sakla</strong><span>Anahtarın sunucuda AES-256-GCM ile korunur.</span></div>
  <div class="step"><strong><svg class="icon icon-sm" style="vertical-align:-2px;color:var(--accent-2)" aria-hidden="true"><use href="#i-bolt"/></svg> 3. Tek API ile kullan</strong><span><code>model: "superfreeapi"</code> otomatik geçiş yapar.</span></div>
</div>

<section class="panel">
  <div class="panel-head"><h2>İlk istek</h2><div class="action-row"><span class="badge">POST /v1/chat/completions</span><button type="button" class="btn btn-xs" data-copy="#home-curl">Kopyala</button></div></div>
  <pre id="home-curl"><code>curl <?= h($exampleBase) ?>/v1/chat/completions \
  -H "Authorization: Bearer sfapi_ANAHTARIN" \
  -H "Content-Type: application/json" \
  -d '{"model":"superfreeapi","messages":[{"role":"user","content":"Merhaba"}]}'</code></pre>
</section>
