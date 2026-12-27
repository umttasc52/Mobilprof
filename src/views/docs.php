<?php
defined('MOBILPROF_ROOT') || exit;

$pageTitle = 'API Dokümantasyonu | MobilProf';
$pageDescription = 'MobilProf API dokümantasyonu: uygulama ve oyun bilgileri, JSON linki, hata raporlama, API anahtarları, politika sayfaları ve hata kodları.';
$pageCanonical = MOBILPROF_BASE_URL . '/docs';
$activeNav = 'docs';
require __DIR__ . '/layout/header.php';
?>
<main class="docs-page" id="main">
  <section class="docs-hero">
    <div class="docs-hero-glow" aria-hidden="true"></div>
    <div class="container">
      <span class="badge"><span class="badge-dot" aria-hidden="true"></span>API v1<span class="badge-sep" aria-hidden="true"></span>Geliştirici rehberi</span>
      <h1>MobilProf API <span class="gradient-text">dokümantasyonu</span></h1>
      <p>Uygulama ve oyun bilgilerini tek link veya JSON API ile alın; özel bilgileri yönetin, hata raporu gönderin ve politikaları yayınlayın.</p>
      <div class="docs-hero-meta">
        <div><span>Temel adres</span><code>https://mobilprof.store/api/v1</code></div>
        <div><span>İçerik türü</span><code>application/json</code></div>
        <div><span>Kimlik doğrulama</span><code>X-MobilProf-Key</code></div>
      </div>
    </div>
  </section>

  <div class="container docs-layout">
    <aside class="docs-nav" aria-label="Dokümantasyon bölümleri">
      <span class="docs-nav-title">Bu sayfada</span>
      <a href="#baslangic">Başlangıç</a>
      <a href="#uygulama">Uygulama bilgileri</a>
      <a href="#bilgi-linki">Bilgi linki ve JSON</a>
      <a href="#hatalar">Hata raporlama</a>
      <a href="#anahtar">API anahtarı</a>
      <a href="#politika">Politikalar</a>
      <a href="#kodlar">HTTP hata kodları</a>
      <a href="#saglik">Sağlık kontrolü</a>
    </aside>

    <div class="docs-content">
      <section class="doc-section" id="baslangic">
        <div class="doc-section-head">
          <span class="doc-number">01</span>
          <h2>Başlangıç</h2>
        </div>
        <p>API ana adresi: <code>https://mobilprof.store/api/v1</code></p>
        <p>Her uygulamanın kalıcı bir <code>slug</code> değeri ve Android paket adı vardır. Yönetim panelinde uygulamayı oluşturup Android projenizdeki <code>applicationId</code> ile aynı paket adını kaydedin. Tüm cevaplar UTF-8 JSON döner ve <code>success</code> alanı içerir.</p>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Başlık</th><th>Değer</th></tr></thead>
            <tbody>
              <tr><td><code>Content-Type</code></td><td><code>application/json</code></td></tr>
              <tr><td><code>X-MobilProf-Key</code></td><td>Panelden üretilen uygulama API anahtarı</td></tr>
            </tbody>
          </table>
        </div>
        <div class="callout"><strong>İpucu:</strong> Uygulama veya oyununuzun açılışta okuyacağı bilgiler için API anahtarı gerekmez. <code>/app/{slug}.json</code> adresi doğrudan kullanılabilir.</div>
      </section>

      <section class="doc-section" id="uygulama">
        <div class="doc-section-head">
          <span class="doc-number">02</span>
          <h2>Uygulama bilgileri</h2>
        </div>
        <div class="endpoint"><span class="method">GET</span><code>/apps/{slug}</code><span>Uygulama bilgileri</span></div>
        <p>Örnek: <code>https://mobilprof.store/api/v1/apps/ornek-uygulama</code></p>
        <p>Başarılı cevapta <code>data.app</code> ve <code>data.links</code> bulunur. Başlıca alanlar:</p>
        <ul class="doc-list">
          <li><code>app_name</code>, <code>slug</code>, <code>package_name</code>, <code>version_name</code>, <code>version_code</code></li>
          <li><code>email</code>, <code>icon_url</code>, <code>updated_at</code>, <code>play_store_url</code></li>
          <li><code>admob</code> içinde uygulama ve reklam birimi kimlikleri</li>
          <li><code>info</code> içinde panelden eklediğiniz özel anahtar-değer bilgileri</li>
          <li><code>policies</code> içinde hangi politika metinlerinin yayınlandığı bilgisi</li>
          <li><code>documents</code> içinde gizlilik politikası ve kullanım koşullarının tam metni, e-postası, güncelleme tarihi ve adresi</li>
          <li><code>privacy_url</code>, <code>terms_url</code>, <code>info_url</code>, <code>json_url</code>, <code>api_url</code></li>
        </ul>
        <p>Bu uç nokta API anahtarı istemez. Uygulama veya oyununuzun açılışta okuyabileceği tüm bilgiler burada döner.</p>
        <pre class="code-block" data-label="cURL">curl https://mobilprof.store/api/v1/apps/ornek-uygulama</pre>
      </section>

      <section class="doc-section" id="bilgi-linki">
        <div class="doc-section-head">
          <span class="doc-number">03</span>
          <h2>Bilgi linki ve JSON</h2>
        </div>
        <div class="endpoint-list">
          <div class="endpoint"><span class="method">GET</span><code>/app/{slug}</code><span>İnsan okunur bilgi sayfası</span></div>
          <div class="endpoint"><span class="method">GET</span><code>/app/{slug}.json</code><span>Doğrudan JSON linki</span></div>
          <div class="endpoint"><span class="method">GET</span><code>/api/v1/apps/{slug}</code><span>JSON API</span></div>
        </div>
        <p>Uygulamanızın ihtiyaç duyduğu her şeyi tek istekle almak için <code>https://mobilprof.store/app/{slug}.json</code> adresini kullanabilirsiniz. Bu adres <code>/api/v1/apps/{slug}</code> ile aynı JSON yapısını döndürür ve API anahtarı gerektirmez. Cevapta uygulama adı, paket adı, sürüm, AdMob kimlikleri, özel bilgiler ve politika metinleri birlikte gelir.</p>
        <pre class="code-block" data-label="cURL">curl https://mobilprof.store/app/ornek-uygulama.json</pre>
        <h3>Özel bilgiler</h3>
        <p>Yönetim panelinde uygulamayı düzenleyip <strong>Uygulama / oyun bilgileri</strong> bölümünden anahtar-değer bilgileri ekleyin. Örnekler: <code>min_version</code>, <code>maintenance</code>, <code>discord_url</code>, <code>website</code>, <code>announcement</code>.</p>
        <h3>Politikalar tek yanıtta</h3>
        <p><code>data.app.documents.privacy</code> ve <code>data.app.documents.terms</code> alanları ilgili metnin tamamını (<code>body</code>), iletişim e-postasını (<code>email</code>), son güncelleme tarihini (<code>updated_at</code>) ve web adresini (<code>url</code>) taşır. Politika yayınlanmadıysa <code>available: false</code> ve <code>body: null</code> döner. Yalnızca politika metnini almak isterseniz <code>/api/v1/apps/{slug}/privacy</code> ve <code>/terms</code> uçları da kullanılabilir.</p>
        <pre class="code-block" data-label="JSON">{
  "success": true,
  "data": {
    "app": {
      "app_name": "Örnek Uygulama",
      "slug": "ornek-uygulama",
      "version_name": "1.0.0",
      "version_code": 1,
      "admob": { "app_id": "ca-app-pub-...", "banner_id": "ca-app-pub-.../..." },
      "info": {
        "discord_url": "https://discord.gg/example",
        "maintenance": "false",
        "min_version": "1.0.0"
      },
      "policies": { "privacy": true, "terms": true },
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
      },
      "json_url": "https://mobilprof.store/app/ornek-uygulama.json",
      "api_url": "https://mobilprof.store/api/v1/apps/ornek-uygulama"
    },
    "links": {
      "info": "https://mobilprof.store/app/ornek-uygulama",
      "json": "https://mobilprof.store/app/ornek-uygulama.json",
      "api": "https://mobilprof.store/api/v1/apps/ornek-uygulama",
      "privacy": "https://mobilprof.store/privacy/ornek-uygulama",
      "terms": "https://mobilprof.store/terms/ornek-uygulama"
    }
  }
}</pre>
        <div class="callout callout-warn">Özel bilgi değerleri metin olarak saklanır ve yayınlanır; parola, API anahtarı veya gizli bilgi eklemeyin.</div>
      </section>

      <section class="doc-section" id="hatalar">
        <div class="doc-section-head">
          <span class="doc-number">04</span>
          <h2>Hata raporlama</h2>
        </div>
        <div class="endpoint"><span class="method method-post">POST</span><code>/apps/{slug}/errors</code><span>Hata kaydı oluştur</span></div>
        <p>İstek gövdesi JSON olmalıdır. Desteklenen seviyeler: <code>error</code>, <code>warning</code>, <code>fatal</code>, <code>info</code>.</p>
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
          <li>Bilgi sayfası, JSON linki ve GET uç noktaları API anahtarı istemez.</li>
        </ul>
        <div class="callout">Anahtar Android istemcisine gömülürse çıkarılabilir. Bu anahtar uygulama düzeyinde erişim kontrolü sağlar; kullanıcı kimliğini kanıtlamaz.</div>
      </section>

      <section class="doc-section" id="politika">
        <div class="doc-section-head">
          <span class="doc-number">06</span>
          <h2>Gizlilik ve kullanım koşulları</h2>
        </div>
        <div class="endpoint-list">
          <div class="endpoint"><span class="method">GET</span><code>/apps/{slug}/privacy</code><span>Gizlilik politikası</span></div>
          <div class="endpoint"><span class="method">GET</span><code>/apps/{slug}/terms</code><span>Kullanım koşulları</span></div>
        </div>
        <p>Web sayfaları: <code>/privacy/{slug}</code> ve <code>/terms/{slug}</code>. JSON cevabındaki <code>data.body</code> alanı sayfa içeriğidir.</p>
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
              <tr><td><span class="status-code">401</span></td><td>API anahtarı eksik, geçersiz veya uygulama için henüz oluşturulmamış</td></tr>
              <tr><td><span class="status-code">403</span></td><td>Paket adı uyuşmazlığı</td></tr>
              <tr><td><span class="status-code">404</span></td><td>Uygulama veya politika bulunamadı</td></tr>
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
