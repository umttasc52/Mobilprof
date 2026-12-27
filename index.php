<?php
declare(strict_types=1);
$assetVersion = (int)@filemtime(__DIR__ . '/assets/site.css');
?><!doctype html>
<html lang="tr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#080c16">
  <meta name="description" content="MobilProf, uygulama ve oyun bilgilerini tek link ve JSON API ile sunan; hata raporlama, AdMob yönetimi ve politikaları tek panelde toplayan geliştirici platformudur.">
  <meta property="og:title" content="MobilProf — Uygulama ve Oyun Bilgileri İçin Tek Link ve API">
  <meta property="og:description" content="Uygulama veya oyun bilgilerini tek link ve JSON API ile alın; hata raporlayın, AdMob ve politikaları yönetin.">
  <meta property="og:type" content="website">
  <meta property="og:url" content="https://mobilprof.store/">
  <link rel="canonical" href="https://mobilprof.store/">
  <link rel="stylesheet" href="/assets/site.css?v=<?= $assetVersion ?>">
  <title>MobilProf — Uygulama ve Oyun Bilgileri İçin Tek Link ve API</title>
</head>
<body>
<header class="site-header">
  <div class="container header-inner">
    <a class="brand" href="/" aria-label="MobilProf ana sayfa">
      <span class="brand-mark" aria-hidden="true">M</span>
      <span style="color:var(--text)">Mobil<span>Prof</span></span>
    </a>
    <nav class="site-nav" aria-label="Ana menü">
      <a class="hide-sm" href="#features">Özellikler</a>
      <a class="hide-sm" href="#quickstart">Hızlı Başlangıç</a>
      <a href="/docs">Dokümantasyon</a>
      <a class="nav-cta" href="/admin/">Yönetim Paneli</a>
    </nav>
  </div>
</header>

<main>
  <section class="hero">
    <div class="container hero-grid">
      <div>
        <span class="badge"><span class="badge-dot" aria-hidden="true"></span>API v1 · Yayında</span>
        <h1>Uygulama ve oyun bilgileri <span>tek link ve API'de.</span></h1>
        <p class="hero-lead">Sürüm, AdMob kimlikleri, özel bilgiler, politika bağlantıları ve hata raporlama; hepsi tek panelden yönetilir, uygulamanız tek link veya JSON API ile doğrudan okur.</p>
        <div class="hero-actions">
          <a class="btn" href="/docs">Dokümantasyonu Aç</a>
          <a class="btn alt" href="/admin/">Yönetim Paneline Git</a>
        </div>
        <div class="hero-meta">
          <span>Tek linkle JSON bilgi</span>
          <span>Uygulamaya özel API anahtarları</span>
          <span>Hata ve istek sınırlama</span>
        </div>
      </div>
      <div class="hero-card" aria-label="API kullanım örneği">
        <div class="hero-card-head">
          <div class="hero-card-dots" aria-hidden="true"><i></i><i></i><i></i></div>
          <span>GET /app/{slug}.json</span>
        </div>
        <pre class="code-block"><span class="c"># Uygulama / oyun bilgilerini tek linkle getir</span>
curl https://mobilprof.store/app/ornek-uygulama.json

<span class="c"># Aynı bilgiler JSON API üzerinden</span>
curl https://mobilprof.store/api/v1/apps/ornek-uygulama

<span class="c"># Hata raporu gönder</span>
curl -X POST \
  -H <span class="g">"Content-Type: application/json"</span> \
  -H <span class="g">"X-MobilProf-Key: UYGULAMA_ANAHTARI"</span> \
  -d <span class="p">'{"package_name":"com.example.app","message":"..."}'</span> \
  https://mobilprof.store/api/v1/apps/ornek-uygulama/errors</pre>
      </div>
    </div>
  </section>

  <section class="section" id="features">
    <div class="container">
      <div class="section-head">
        <p class="eyebrow">Neler var?</p>
        <h2>Uygulamanız için ihtiyacınız olan temel parçalar</h2>
        <p>Sunucu kodu yazmadan uygulama ayarlarınızı yönetin, hataları izleyin ve mağaza politikalarınızı tek panelden güncelleyin.</p>
      </div>
      <div class="feature-grid">
        <article class="feature-card">
          <div class="feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="3"/><path d="M3 9h18M8 4v5"/></svg></div>
          <h3>Tek link ve JSON</h3>
          <p>Sürüm, iletişim, mağaza bağlantısı, AdMob kimlikleri ve kendi özel bilgilerinizi tek linkle veya API'den okuyun.</p>
        </article>
        <article class="feature-card">
          <div class="feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 3 4 7v6c0 4.4 3.4 7.5 8 8 4.6-.5 8-3.6 8-8V7z"/><path d="M12 8v5M12 16h.01"/></svg></div>
          <h3>Hata raporlama</h3>
          <p>Çökme, uyarı ve bilgi kayıtlarını yığın izleriyle birlikte uygulamaya özel API anahtarıyla güvenli biçimde toplayın.</p>
        </article>
        <article class="feature-card">
          <div class="feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 19V5M4 19h16"/><path d="m7 15 4-4 3 2 5-6"/></svg></div>
          <h3>AdMob yönetimi</h3>
          <p>Banner, geçiş, ödüllü, yerel ve uygulama açılışı reklam birimlerini panelden tanımlayın; uygulama API üzerinden okusun.</p>
        </article>
        <article class="feature-card">
          <div class="feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M7 3h8l4 4v14H7z"/><path d="M15 3v4h4M10 12h6M10 16h6"/></svg></div>
          <h3>Gizlilik ve koşullar</h3>
          <p>Her uygulama için gizlilik politikası ve kullanım koşullarını yazın; hem web sayfası hem JSON API olarak yayınlayın.</p>
        </article>
        <article class="feature-card">
          <div class="feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="8" cy="15" r="4"/><path d="m11 12 8-8M17 6l2 2M14 9l2 2"/></svg></div>
          <h3>Uygulamaya özel anahtarlar</h3>
          <p>Her uygulama için ayrı API anahtarı üretin, yenileyin veya iptal edin. Veritabanında yalnızca güvenli özeti saklanır.</p>
        </article>
        <article class="feature-card">
          <div class="feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 3 4 6v6c0 4.5 3.4 7.9 8 9 4.6-1.1 8-4.5 8-9V6z"/><path d="m9 12 2 2 4-4"/></svg></div>
          <h3>Sınırlama ve güvenlik</h3>
          <p>IP başına istek sınırlama, paket adı doğrulama, parametreli SQL sorguları ve yönetim panelinde CSRF koruması.</p>
        </article>
      </div>
    </div>
  </section>

  <section class="section" id="quickstart">
    <div class="container split">
      <div>
        <div class="section-head">
          <p class="eyebrow">3 adımda başlayın</p>
          <h2>Kurulum dakikalar sürer</h2>
        </div>
        <div class="steps">
          <div class="step"><span class="step-num">1</span><div><strong>Uygulamayı panelden ekleyin</strong><p>Paket adı, sürüm ve iletişim bilgilerini girin; slug değeri otomatik oluşur.</p></div></div>
          <div class="step"><span class="step-num">2</span><div><strong>Bilgileri doldurun</strong><p>AdMob kimliklerini, politika metinlerini ve uygulama/oyun bilgileri bölümündeki özel alanları ekleyin.</p></div></div>
          <div class="step"><span class="step-num">3</span><div><strong>Linki veya API'yi kullanın</strong><p><code>/app/{slug}.json</code> linkini uygulamanıza ekleyin; hata raporları için isterseniz API anahtarı oluşturun.</p></div></div>
        </div>
      </div>
      <div>
        <div class="section-head">
          <p class="eyebrow">Uç noktalar</p>
          <h2>API yüzeyi</h2>
        </div>
        <div class="endpoint-list">
          <div class="endpoint"><span class="method">GET</span><code>/app/{slug}.json</code><span>Doğrudan JSON linki</span></div>
          <div class="endpoint"><span class="method">GET</span><code>/app/{slug}</code><span>Bilgi sayfası</span></div>
          <div class="endpoint"><span class="method">GET</span><code>/api/v1/apps/{slug}</code><span>Uygulama bilgileri API</span></div>
          <div class="endpoint"><span class="method post">POST</span><code>/api/v1/apps/{slug}/errors</code><span>Hata raporlama</span></div>
          <div class="endpoint"><span class="method">GET</span><code>/api/v1/apps/{slug}/privacy</code><span>Gizlilik politikası</span></div>
          <div class="endpoint"><span class="method">GET</span><code>/api/v1/apps/{slug}/terms</code><span>Kullanım koşulları</span></div>
        </div>
        <div class="hero-actions" style="margin-top:20px;margin-bottom:0">
          <a class="btn alt" href="/docs">Detaylı API rehberi</a>
        </div>
      </div>
    </div>
  </section>
</main>

<footer class="site-footer">
  <div class="container footer-inner">
    <span>© <?= date('Y') ?> MobilProf</span>
    <div class="footer-links">
      <a href="/docs">Dokümantasyon</a>
      <a href="/admin/">Yönetim Paneli</a>
      <a href="/health">Servis Durumu</a>
      <a href="https://github.com/umttasc52/Mobilprof" target="_blank" rel="noopener">GitHub</a>
    </div>
  </div>
</footer>
</body>
</html>
