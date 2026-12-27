<?php
defined('MOBILPROF_ROOT') || exit;

$pageTitle = 'Tek Link ve Hata Raporlama Dokümantasyonu | MobilProf';
$pageDescription = 'MobilProf tek link dokümantasyonu: uygulama ve oyun bilgileri, AdMob kimlikleri, politikalar ve hata raporlama.';
$pageCanonical = MOBILPROF_BASE_URL . '/docs';
$activeNav = 'docs';
require __DIR__ . '/layout/header.php';
?>
<main class="docs-page" id="main">
  <section class="docs-hero">
    <div class="docs-hero-glow" aria-hidden="true"></div>
    <div class="container">
      <span class="badge"><span class="badge-dot" aria-hidden="true"></span>Tek link<span class="badge-sep" aria-hidden="true"></span>Geliştirici rehberi</span>
      <h1>MobilProf <span class="gradient-text">tek link rehberi</span></h1>
      <p>Uygulama adı, paket adı, AdMob kimlikleri, özel bilgiler ve politika metinleri tek bir JSON linkinde. Hata raporları için ayrı POST uç noktası kullanılır.</p>
      <div class="docs-hero-meta">
        <div><span>Tek link</span><code>https://mobilprof.store/app/{slug}.json</code></div>
        <div><span>İçerik türü</span><code>application/json</code></div>
        <div><span>Hata raporlama</span><code>POST /api/v1/apps/{slug}/errors</code></div>
      </div>
    </div>
  </section>

  <div class="container docs-layout">
    <aside class="docs-nav" aria-label="Dokümantasyon bölümleri">
      <span class="docs-nav-title">Bu sayfada</span>
      <a href="#baslangic">Başlangıç</a>
      <a href="#tek-link">Tek link ve JSON</a>
      <a href="#yanit">Yanıt alanları</a>
      <a href="#hatalar">Hata raporlama</a>
      <a href="#anahtar">API anahtarı</a>
      <a href="#sayfalar">Web sayfaları</a>
      <a href="#kodlar">HTTP hata kodları</a>
      <a href="#saglik">Sağlık kontrolü</a>
    </aside>

    <div class="docs-content">
      <section class="doc-section" id="baslangic">
        <div class="doc-section-head">
          <span class="doc-number">01</span>
          <h2>Başlangıç</h2>
        </div>
        <p>Her uygulamanın kalıcı bir <code>slug</code> değeri vardır. Yönetim panelinde uygulamayı oluşturup Android projenizdeki <code>applicationId</code> ile aynı paket adını kaydedin. Uygulamanız verileri tek linkten okur:</p>
        <pre class="code-block" data-label="URL">https://mobilprof.store/app/{slug}.json</pre>
        <p>Bu adres API anahtarı istemez, herkese açıktır ve UTF-8 JSON döner. Bilgi için ayrı bir API adresi kullanmanıza gerek yoktur; API yüzeyi yalnızca hata raporlama için ayrılmıştır.</p>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Başlık</th><th>Değer</th></tr></thead>
            <tbody>
              <tr><td><code>Content-Type</code></td><td><code>application/json</code></td></tr>
              <tr><td><code>X-MobilProf-Key</code></td><td>Yalnızca hata raporlamada kullanılan uygulama API anahtarı</td></tr>
            </tbody>
          </table>
        </div>
        <div class="callout"><strong>İpucu:</strong> Uygulamanız açılışta tek linki çağırıp sürüm, AdMob kimlikleri, özel bilgiler ve politika metinlerini aynı cevaptan okuyabilir.</div>
      </section>

      <section class="doc-section" id="tek-link">
        <div class="doc-section-head">
          <span class="doc-number">02</span>
          <h2>Tek link ve JSON</h2>
        </div>
        <div class="endpoint"><span class="method">GET</span><code>/app/{slug}.json</code><span>Uygulamanın tüm bilgileri</span></div>
        <p>Örnek: <code>https://mobilprof.store/app/ornek-uygulama.json</code></p>
        <p>Tek istekte uygulama bilgileri, AdMob kimlikleri, panelden eklediğiniz özel anahtar-değer bilgileri ve <code>documents</code> altında gizlilik politikası ile kullanım koşullarının tam metni gelir.</p>
        <pre class="code-block" data-label="cURL">curl https://mobilprof.store/app/ornek-uygulama.json</pre>
        <h3>Özel bilgiler</h3>
        <p>Yönetim panelinde uygulamayı düzenleyip <strong>Uygulama / oyun bilgileri</strong> bölümünden anahtar-değer bilgileri ekleyin. Örnekler: <code>min_version</code>, <code>maintenance</code>, <code>discord_url</code>, <code>website</code>, <code>announcement</code>.</p>
        <div class="callout callout-warn">Özel bilgi değerleri metin olarak saklanır ve yayınlanır; parola, API anahtarı veya gizli bilgi eklemeyin.</div>
      </section>

      <section class="doc-section" id="yanit">
        <div class="doc-section-head">
          <span class="doc-number">03</span>
          <h2>Yanıt alanları</h2>
        </div>
        <p>Başarılı cevapta <code>success</code>, <code>data.url</code> ve <code>data.app</code> bulunur. <code>data.app</code> içindeki alanlar:</p>
        <ul class="doc-list">
          <li><code>app_name</code>, <code>slug</code>, <code>package_name</code>, <code>version_name</code>, <code>version_code</code></li>
          <li><code>email</code>, <code>icon_url</code>, <code>updated_at</code>, <code>play_store_url</code></li>
          <li><code>admob</code>: <code>app_id</code>, <code>banner_id</code>, <code>interstitial_id</code>, <code>rewarded_id</code>, <code>native_id</code>, <code>app_open_id</code></li>
          <li><code>info</code>: panelden eklenen özel anahtar-değer bilgileri</li>
          <li><code>documents.privacy</code> ve <code>documents.terms</code>: <code>available</code>, <code>body</code>, <code>email</code>, <code>updated_at</code>, <code>url</code></li>
        </ul>
        <pre class="code-block" data-label="JSON">{
  "success": true,
  "data": {
    "url": "https://mobilprof.store/app/ornek-uygulama.json",
    "app": {
      "app_name": "Örnek Uygulama",
      "slug": "ornek-uygulama",
      "package_name": "com.example.app",
      "version_name": "1.0.0",
      "version_code": 1,
      "email": "destek@example.com",
      "icon_url": null,
      "updated_at": "2026-12-27 10:00:00",
      "play_store_url": null,
      "admob": {
        "app_id": "ca-app-pub-...",
        "banner_id": "ca-app-pub-.../...",
        "interstitial_id": null,
        "rewarded_id": null,
        "native_id": null,
        "app_open_id": null
      },
      "info": {
        "discord_url": "https://discord.gg/example",
        "maintenance": "false",
        "min_version": "1.0.0"
      },
      "documents": {
        "privacy": {
          "available": true,
          "body": "Gizlilik politikası metninin tamamı...",
          "email": "destek@example.com",
          "updated_at": "2026-12-27 10:00:00",
          "url": "https://mobilprof.store/privacy/ornek-uygulama"
        },
        "terms": {
          "available": true,
          "body": "Kullanım koşulları metninin tamamı...",
          "email": "destek@example.com",
          "updated_at": "2026-12-27 10:00:00",
          "url": "https://mobilprof.store/terms/ornek-uygulama"
        }
      }
    }
  }
}</pre>
        <p>Politika yayınlanmadıysa ilgili belgede <code>available: false</code> ve <code>body: null</code> döner. Metinler panelden güncellendiğinde tek linkteki cevap da otomatik güncellenir.</p>
      </section>

      <section class="doc-section" id="hatalar">
        <div class="doc-section-head">
          <span class="doc-number">04</span>
          <h2>Hata raporlama</h2>
        </div>
        <div class="endpoint"><span class="method method-post">POST</span><code>/api/v1/apps/{slug}/errors</code><span>Hata kaydı oluştur</span></div>
        <p>İstek gövdesi JSON olmalıdır. Desteklenen seviyeler: <code>error</code>, <code>warning</code>, <code>fatal</code>, <code>info</code>. Hata raporlama tek linkten ayrı bir POST isteğidir; uygulama bilgilerini değiştirmez.</p>
        <pre class="code-block" data-label="cURL">curl -X POST https://mobilprof.store/api/v1/apps/ornek-uygulama/errors \
  -H "Content-Type: application/json" \
  -H "X-MobilProf-Key: UYGULAMA_API_ANAHTARI" \
  -d '{
    "package_name": "com.example.app",
    "level": "error",
    "message": "Örnek hata",
    "stack": "Stack trace",
    "source": "android",
    "version": "1.0.0",
    "device": "Android cihaz"
  }'</pre>
        <div class="callout callout-warn">Parola, erişim token'ı, kimlik numarası veya kişisel veri göndermeyin. Kayıtlar yönetim panelindeki hata kayıtları ekranında görüntülenir.</div>
      </section>

      <section class="doc-section" id="anahtar">
        <div class="doc-section-head">
          <span class="doc-number">05</span>
          <h2>API anahtarı</h2>
        </div>
        <p>Yönetim panelinde <strong>Uygulamalar → Düzenle → API anahtarı</strong> bölümünden anahtar oluşturun. Sistem 32 baytlık kriptografik rastgele anahtar üretir; ham anahtar yalnızca oluşturma/yenileme sonrasında bir kez gösterilir.</p>
        <ul class="doc-list">
          <li>Veritabanında yalnızca SHA-256 özeti ve ilk 12 karakterlik önek saklanır.</li>
          <li>Yenileme eski anahtarı iptal eder; iptal edilen anahtar tekrar kullanılamaz.</li>
          <li>Hata raporlama uç noktası, uygulama için anahtar oluşturulduysa anahtarı zorunlu tutar.</li>
          <li>Tek link <code>/app/{slug}.json</code> API anahtarı istemez.</li>
        </ul>
        <div class="callout">Anahtar Android istemcisine gömülürse çıkarılabilir. Bu anahtar uygulama düzeyinde erişim kontrolü sağlar; kullanıcı kimliğini kanıtlamaz.</div>
      </section>

      <section class="doc-section" id="sayfalar">
        <div class="doc-section-head">
          <span class="doc-number">06</span>
          <h2>Web sayfaları</h2>
        </div>
        <p>Tek link uygulamanız içindir. Mağaza kuralları ve insanlar için aynı verilerden üretilen web sayfaları da yayınlanır:</p>
        <div class="endpoint-list">
          <div class="endpoint"><span class="method">GET</span><code>/app/{slug}</code><span>İnsan okunur bilgi sayfası</span></div>
          <div class="endpoint"><span class="method">GET</span><code>/privacy/{slug}</code><span>Gizlilik politikası sayfası</span></div>
          <div class="endpoint"><span class="method">GET</span><code>/terms/{slug}</code><span>Kullanım koşulları sayfası</span></div>
        </div>
        <p>Gizlilik ve kullanım koşulu metinlerinin tamamı tek JSON linkindeki <code>data.app.documents</code> alanında da yer alır; ayrı bir politika API uç noktası yoktur.</p>
      </section>

      <section class="doc-section" id="kodlar">
        <div class="doc-section-head">
          <span class="doc-number">07</span>
          <h2>HTTP hata kodları</h2>
        </div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>HTTP</th><th>Anlamı</th></tr></thead>
            <tbody>
              <tr><td><span class="status-code">400</span></td><td>Geçersiz JSON veya eksik alan</td></tr>
              <tr><td><span class="status-code">401</span></td><td>API anahtarı eksik veya geçersiz</td></tr>
              <tr><td><span class="status-code">403</span></td><td>Paket adı uyuşmazlığı</td></tr>
              <tr><td><span class="status-code">404</span></td><td>Uygulama veya uç nokta bulunamadı</td></tr>
              <tr><td><span class="status-code">405</span></td><td>Yanlış HTTP metodu</td></tr>
              <tr><td><span class="status-code">413</span></td><td>İstek gövdesi fazla büyük</td></tr>
              <tr><td><span class="status-code">429</span></td><td>İstek sınırı aşıldı</td></tr>
              <tr><td><span class="status-code">503</span></td><td>Sunucu geçici olarak kullanılamıyor</td></tr>
            </tbody>
          </table>
        </div>
        <p>Hata raporlama için uygulama ve IP başına dakikada 60 istek sınırı vardır.</p>
      </section>

      <section class="doc-section" id="saglik">
        <div class="doc-section-head">
          <span class="doc-number">08</span>
          <h2>Sağlık kontrolü</h2>
        </div>
        <div class="endpoint"><span class="method">GET</span><code>/health</code><span>Servis durumu</span></div>
        <p>Servis ve veritabanı erişiminin durumunu JSON olarak döndürür. Uptime izleme servisleri için uygundur.</p>
        <pre class="code-block" data-label="cURL">curl https://mobilprof.store/health</pre>
      </section>

      <div class="docs-next">
        <div>
          <span class="panel-kicker">Hazır mısınız?</span>
          <h2>İlk uygulamanızı panele ekleyin.</h2>
        </div>
        <a class="btn btn-primary" href="/admin/">Yönetim paneline git <span class="btn-arrow" aria-hidden="true">→</span></a>
      </div>
    </div>
  </div>
</main>
<?php require __DIR__ . '/layout/footer.php'; ?>
