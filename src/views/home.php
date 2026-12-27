<?php
defined('MOBILPROF_ROOT') || exit;

$pageTitle = 'MobilProf — Uygulama ve Oyun Bilgileri İçin Tek Link';
$pageDescription = 'MobilProf, uygulama ve oyun bilgilerini tek JSON linkiyle sunan; hata raporlama, AdMob yönetimi ve politikaları tek panelde toplayan geliştirici platformudur.';
$pageCanonical = MOBILPROF_BASE_URL . '/';
$activeNav = 'home';
require __DIR__ . '/layout/header.php';
?>
<main id="main">
  <section class="hero">
    <div class="hero-backdrop" aria-hidden="true">
      <span class="orb orb-a"></span>
      <span class="orb orb-b"></span>
      <span class="grid-fade"></span>
    </div>
    <div class="container hero-grid">
      <div class="hero-copy">
        <span class="badge"><span class="badge-dot" aria-hidden="true"></span>Tek link yayında<span class="badge-sep" aria-hidden="true"></span>Tüm bilgiler tek JSON'da</span>
        <h1>Uygulama ve oyun bilgileri <span class="gradient-text">tek linkte.</span></h1>
        <p class="hero-lead">Sürüm, AdMob kimlikleri, özel bilgiler, politika metinleri ve hata raporlama; hepsi tek panelden yönetilir. Uygulamanız tüm bilgileri tek linkten doğrudan okur.</p>
        <div class="hero-actions">
          <a class="btn btn-primary btn-lg" href="/docs">Dokümantasyonu aç <span class="btn-arrow" aria-hidden="true">→</span></a>
          <a class="btn btn-ghost btn-lg" href="/admin/">Yönetim paneline git</a>
        </div>
        <ul class="hero-points">
          <li><span class="check" aria-hidden="true">✓</span>Tek link API anahtarı istemez</li>
          <li><span class="check" aria-hidden="true">✓</span>İnsan okunur sayfa + tek JSON linki</li>
          <li><span class="check" aria-hidden="true">✓</span>Uygulamaya özel hata raporlama</li>
        </ul>
      </div>

      <div class="hero-visual">
        <div class="console" data-tabs>
          <div class="console-bar">
            <div class="console-dots" aria-hidden="true"><i></i><i></i><i></i></div>
            <div class="console-tabs" role="tablist" aria-label="Kod örnekleri">
              <button class="console-tab is-active" id="tab-json" type="button" role="tab" aria-selected="true" aria-controls="panel-json">Tek link</button>
              <button class="console-tab" id="tab-error" type="button" role="tab" aria-selected="false" aria-controls="panel-error" tabindex="-1">Hata raporu</button>
            </div>
          </div>
          <div class="console-body">
            <div class="console-panel" id="panel-json" role="tabpanel" aria-labelledby="tab-json">
              <div class="console-request"><span class="method">GET</span><code>https://mobilprof.store/app/ornek-uygulama.json</code></div>
              <pre class="code-block"><span class="tok-punc">{</span>
  <span class="tok-key">"success"</span><span class="tok-punc">:</span> <span class="tok-bool">true</span><span class="tok-punc">,</span>
  <span class="tok-key">"data"</span><span class="tok-punc">: {</span>
    <span class="tok-key">"url"</span><span class="tok-punc">:</span> <span class="tok-str">"https://mobilprof.store/app/ornek-uygulama.json"</span><span class="tok-punc">,</span>
    <span class="tok-key">"app"</span><span class="tok-punc">: {</span>
      <span class="tok-key">"app_name"</span><span class="tok-punc">:</span> <span class="tok-str">"Örnek Uygulama"</span><span class="tok-punc">,</span>
      <span class="tok-key">"admob"</span><span class="tok-punc">: {</span> <span class="tok-key">"app_id"</span><span class="tok-punc">:</span> <span class="tok-str">"ca-app-pub-..."</span> <span class="tok-punc">},</span>
      <span class="tok-key">"info"</span><span class="tok-punc">: {</span> <span class="tok-key">"min_version"</span><span class="tok-punc">:</span> <span class="tok-str">"1.0.0"</span> <span class="tok-punc">},</span>
      <span class="tok-key">"documents"</span><span class="tok-punc">: {</span>
        <span class="tok-key">"privacy"</span><span class="tok-punc">: {</span> <span class="tok-key">"available"</span><span class="tok-punc">:</span> <span class="tok-bool">true</span><span class="tok-punc">,</span> <span class="tok-key">"body"</span><span class="tok-punc">:</span> <span class="tok-str">"..."</span> <span class="tok-punc">},</span>
        <span class="tok-key">"terms"</span><span class="tok-punc">: {</span> <span class="tok-key">"available"</span><span class="tok-punc">:</span> <span class="tok-bool">true</span><span class="tok-punc">,</span> <span class="tok-key">"body"</span><span class="tok-punc">:</span> <span class="tok-str">"..."</span> <span class="tok-punc">}</span>
      <span class="tok-punc">}</span>
    <span class="tok-punc">}</span>
  <span class="tok-punc">}</span>
<span class="tok-punc">}</span></pre>
            </div>
            <div class="console-panel" id="panel-error" role="tabpanel" aria-labelledby="tab-error" hidden>
              <div class="console-request"><span class="method method-post">POST</span><code>/api/v1/apps/{slug}/errors</code></div>
              <pre class="code-block"><span class="tok-cmd">curl</span> -X POST \
  -H <span class="tok-str">"Content-Type: application/json"</span> \
  -H <span class="tok-str">"X-MobilProf-Key: UYGULAMA_ANAHTARI"</span> \
  -d <span class="tok-str">'{"package_name":"com.example.app","level":"error","message":"..."}'</span> \
  https://mobilprof.store/api/v1/apps/ornek-uygulama/errors</pre>
            </div>
          </div>
          <div class="console-foot">
            <span class="live-dot" aria-hidden="true"></span>
            <span>Tek link, tüm uygulama bilgileri</span>
            <span class="console-foot-sep" aria-hidden="true">·</span>
            <a href="/docs#tek-link">Rehberi oku</a>
          </div>
        </div>
        <div class="float-card float-card-a" aria-hidden="true">
          <span class="float-icon">↗</span>
          <span><strong>60 sn önbellek</strong><small>Herkese açık JSON linki</small></span>
        </div>
        <div class="float-card float-card-b" aria-hidden="true">
          <span class="float-icon float-icon-aqua">✓</span>
          <span><strong>Anahtar gerekmez</strong><small>Tek link herkese açık</small></span>
        </div>
      </div>
    </div>
  </section>

  <section class="endpoint-strip" aria-label="Hazır uç noktalar">
    <div class="container strip-inner">
      <div class="strip-label"><span class="pulse-dot" aria-hidden="true"></span>Tek link, tüm bilgiler</div>
      <div class="strip-links">
        <a href="/docs#tek-link"><span class="method">GET</span><code>/app/{slug}.json</code><span>Tek link</span></a>
        <a href="/docs#sayfalar"><span class="method">GET</span><code>/app/{slug}</code><span>Bilgi sayfası</span></a>
        <a href="/docs#sayfalar"><span class="method">GET</span><code>/privacy/{slug}</code><span>Gizlilik</span></a>
        <a href="/docs#hatalar"><span class="method method-post">POST</span><code>/errors</code><span>Hata raporu</span></a>
      </div>
    </div>
  </section>

  <section class="section" id="features">
    <div class="container">
      <div class="section-head">
        <p class="eyebrow">Neler var?</p>
        <h2>Uygulamanız için ihtiyacınız olan <span class="gradient-text">temel parçalar</span></h2>
        <p>Sunucu kodu yazmadan uygulama ayarlarınızı yönetin, hataları izleyin ve mağaza politikalarınızı tek panelden güncelleyin.</p>
      </div>

      <div class="feature-grid">
        <article class="feature-card feature-wide">
          <div class="feature-copy">
            <div class="feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="3"/><path d="M3 9h18M8 4v5"/></svg></div>
            <h3>Tek link ve JSON</h3>
            <p>Sürüm, iletişim, mağaza bağlantısı, AdMob kimlikleri, politika metinleri ve kendi özel bilgilerinizi tek linkten okuyun.</p>
            <a class="text-link" href="/docs#tek-link">Tek linki keşfet <span aria-hidden="true">→</span></a>
          </div>
          <div class="mini-json" aria-hidden="true">
            <div class="mini-json-head"><span class="mini-dots"><i></i><i></i><i></i></span><span>app.json</span></div>
            <pre><span class="tok-punc">{</span>
  <span class="tok-key">"app_name"</span><span class="tok-punc">:</span> <span class="tok-str">"Örnek Oyun"</span><span class="tok-punc">,</span>
  <span class="tok-key">"package_name"</span><span class="tok-punc">:</span> <span class="tok-str">"com.example.oyun"</span><span class="tok-punc">,</span>
  <span class="tok-key">"admob"</span><span class="tok-punc">: {</span> <span class="tok-key">"app_id"</span><span class="tok-punc">:</span> <span class="tok-str">"ca-app-pub-..."</span> <span class="tok-punc">},</span>
  <span class="tok-key">"info"</span><span class="tok-punc">: {</span>
    <span class="tok-key">"maintenance"</span><span class="tok-punc">:</span> <span class="tok-str">"false"</span><span class="tok-punc">,</span>
    <span class="tok-key">"min_version"</span><span class="tok-punc">:</span> <span class="tok-str">"1.2.0"</span>
  <span class="tok-punc">},</span>
  <span class="tok-key">"documents"</span><span class="tok-punc">: {</span>
    <span class="tok-key">"privacy"</span><span class="tok-punc">:</span> <span class="tok-punc">{</span> <span class="tok-key">"available"</span><span class="tok-punc">:</span> <span class="tok-bool">true</span> <span class="tok-punc">},</span>
    <span class="tok-key">"terms"</span><span class="tok-punc">:</span> <span class="tok-punc">{</span> <span class="tok-key">"available"</span><span class="tok-punc">:</span> <span class="tok-bool">true</span> <span class="tok-punc">}</span>
  <span class="tok-punc">}</span>
<span class="tok-punc">}</span></pre>
          </div>
        </article>

        <article class="feature-card">
          <div class="feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 3 4 7v6c0 4.4 3.4 7.5 8 8 4.6-.5 8-3.6 8-8V7z"/><path d="M12 8v5M12 16h.01"/></svg></div>
          <h3>Hata raporlama</h3>
          <p>Çökme, uyarı ve bilgi kayıtlarını yığın izleriyle birlikte uygulamaya özel API anahtarıyla güvenli biçimde toplayın.</p>
        </article>

        <article class="feature-card">
          <div class="feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 19V5M4 19h16"/><path d="m7 15 4-4 3 2 5-6"/></svg></div>
          <h3>AdMob yönetimi</h3>
          <p>Banner, geçiş, ödüllü, yerel ve uygulama açılışı reklam birimlerini panelden tanımlayın; uygulama tek linkten okusun.</p>
        </article>

        <article class="feature-card">
          <div class="feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M7 3h8l4 4v14H7z"/><path d="M15 3v4h4M10 12h6M10 16h6"/></svg></div>
          <h3>Gizlilik ve koşullar</h3>
          <p>Her uygulama için gizlilik politikası ve kullanım koşullarını yazın; hem web sayfası hem tek JSON linkinde yayınlayın.</p>
        </article>

        <article class="feature-card">
          <div class="feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="8" cy="15" r="4"/><path d="m11 12 8-8M17 6l2 2M14 9l2 2"/></svg></div>
          <h3>Uygulamaya özel anahtarlar</h3>
          <p>Her uygulama için ayrı API anahtarı üretin, yenileyin veya iptal edin. Veritabanında yalnızca güvenli özeti saklanır.</p>
        </article>

        <article class="feature-card feature-wide">
          <div class="feature-copy">
            <div class="feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 3 4 6v6c0 4.5 3.4 7.9 8 9 4.6-1.1 8-4.5 8-9V6z"/><path d="m9 12 2 2 4-4"/></svg></div>
            <h3>Sınırlama ve güvenlik</h3>
            <p>İstek sınırları, paket adı doğrulama ve güvenli oturum yönetimi ilk günden hazır. Panel yalnızca yetkili yöneticiye açıktır.</p>
          </div>
          <ul class="check-grid" aria-label="Güvenlik özellikleri">
            <li><span aria-hidden="true">✓</span>IP başına istek sınırı</li>
            <li><span aria-hidden="true">✓</span>Paket adı doğrulama</li>
            <li><span aria-hidden="true">✓</span>Parametreli SQL sorguları</li>
            <li><span aria-hidden="true">✓</span>CSRF korumalı yönetim paneli</li>
          </ul>
        </article>

        <article class="feature-card">
          <div class="feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h10"/></svg></div>
          <h3>Tek panelden yönetim</h3>
          <p>Bilgileri düzenleyin, bağlantıları kopyalayın ve hata kayıtlarını izleyin. Değişiklikler bilgi sayfasına ve tek JSON linkine anında yansır.</p>
        </article>
      </div>
    </div>
  </section>

  <section class="section section-tinted" id="quickstart">
    <div class="container quickstart-grid">
      <div class="quickstart-copy">
        <p class="eyebrow">3 adımda başlayın</p>
        <h2>Kurulum dakikalar sürer.</h2>
        <p class="section-lead">Panele girin, uygulamanızı ekleyin ve bilgilerini doldurun. Gerisini tek link halleder.</p>
        <ol class="steps">
          <li class="step">
            <span class="step-num">1</span>
            <div><strong>Uygulamayı panelden ekleyin</strong><p>Paket adı, sürüm ve iletişim bilgilerini girin; kalıcı slug değeri otomatik oluşur.</p></div>
          </li>
          <li class="step">
            <span class="step-num">2</span>
            <div><strong>Bilgileri doldurun</strong><p>AdMob kimliklerini, politika metinlerini ve <em>Uygulama / oyun bilgileri</em> bölümündeki özel alanları ekleyin.</p></div>
          </li>
          <li class="step">
            <span class="step-num">3</span>
            <div><strong>Tek linki kullanın</strong><p><code>/app/{slug}.json</code> adresini uygulamanıza ekleyin; hata raporları için isterseniz API anahtarı oluşturun.</p></div>
          </li>
        </ol>
        <a class="text-link" href="/admin/">Yönetim paneline git <span aria-hidden="true">→</span></a>
      </div>

      <div class="endpoint-panel">
        <div class="endpoint-panel-head">
          <div>
            <span class="panel-kicker">Tek link</span>
            <h3>Tek link, eksiksiz bilgi</h3>
          </div>
          <span class="live-pill"><span class="live-dot" aria-hidden="true"></span>v1</span>
        </div>
        <div class="endpoint-list">
          <a class="endpoint" href="/docs#tek-link"><span class="method">GET</span><code>/app/{slug}.json</code><span>Tek link · tüm bilgiler</span></a>
          <a class="endpoint" href="/docs#sayfalar"><span class="method">GET</span><code>/app/{slug}</code><span>Bilgi sayfası</span></a>
          <a class="endpoint" href="/docs#sayfalar"><span class="method">GET</span><code>/privacy/{slug}</code><span>Gizlilik sayfası</span></a>
          <a class="endpoint" href="/docs#sayfalar"><span class="method">GET</span><code>/terms/{slug}</code><span>Kullanım koşulları</span></a>
          <a class="endpoint" href="/docs#hatalar"><span class="method method-post">POST</span><code>/api/v1/apps/{slug}/errors</code><span>Hata raporlama</span></a>
        </div>
        <div class="endpoint-panel-foot">
          <span><span class="check" aria-hidden="true">✓</span>Tek link anahtar istemez</span>
          <a href="/docs">Detaylı rehber <span aria-hidden="true">→</span></a>
        </div>
      </div>
    </div>
  </section>

  <section class="section cta-section">
    <div class="container">
      <div class="cta-card">
        <div class="cta-glow" aria-hidden="true"></div>
        <div class="cta-copy">
          <p class="eyebrow">Hazırsınız</p>
          <h2>Uygulamanızın bilgilerini tek linke taşıyın.</h2>
          <p>Ücretsiz panele girip ilk uygulamanızı oluşturun; bilgi sayfası ve tek JSON linki anında hazır.</p>
        </div>
        <div class="hero-actions">
          <a class="btn btn-primary btn-lg" href="/admin/">Panele gir <span class="btn-arrow" aria-hidden="true">→</span></a>
          <a class="btn btn-ghost btn-lg" href="/docs">Dokümantasyonu oku</a>
        </div>
      </div>
    </div>
  </section>
</main>
<?php require __DIR__ . '/layout/footer.php'; ?>
