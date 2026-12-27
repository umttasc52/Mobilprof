<?php
declare(strict_types=1);
$assetVersion = (int)@filemtime(__DIR__ . '/assets/site.css');
?><!doctype html>
<html lang="tr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#080c16">
  <meta name="description" content="MobilProf API dokümantasyonu: uygulama ve oyun bilgileri, JSON linki, hata raporlama, API anahtarları, politika sayfaları ve hata kodları.">
  <link rel="canonical" href="https://mobilprof.store/docs">
  <link rel="stylesheet" href="/assets/site.css?v=<?= $assetVersion ?>">
  <title>API Dokümantasyonu | MobilProf</title>
</head>
<body>
<header class="site-header">
  <div class="container header-inner">
    <a class="brand" href="/" aria-label="MobilProf ana sayfa">
      <span class="brand-mark" aria-hidden="true">M</span>
      <span style="color:var(--text)">Mobil<span>Prof</span></span>
    </a>
    <nav class="site-nav" aria-label="Ana menü">
      <a class="hide-sm" href="/">Ana Sayfa</a>
      <a href="/docs" aria-current="page">Dokümantasyon</a>
      <a class="nav-cta" href="/admin/">Yönetim Paneli</a>
    </nav>
  </div>
</header>

<main class="container">
  <section class="doc-hero">
    <span class="badge"><span class="badge-dot" aria-hidden="true"></span>API v1</span>
    <h1>MobilProf API Dokümantasyonu</h1>
    <p>Uygulama ve oyun bilgilerini tek link veya JSON API ile alın; özel bilgileri yönetin, hata raporu gönderin ve politikaları yayınlayın.</p>
  </section>

  <div class="doc-layout">
    <aside class="doc-side" aria-label="Dokümantasyon bölümleri">
      <strong>İçindekiler</strong>
      <a href="#baslangic">Başlangıç</a>
      <a href="#uygulama">Uygulama bilgileri</a>
      <a href="#bilgi-linki">Bilgi linki ve JSON</a>
      <a href="#hatalar">Hata raporlama</a>
      <a href="#anahtar">API anahtarı</a>
      <a href="#politika">Politikalar</a>
      <a href="#kodlar">HTTP hata kodları</a>
      <a href="#saglik">Sağlık kontrolü</a>
    </aside>

    <div class="doc-content">
      <section class="doc-card" id="baslangic">
        <h2>Başlangıç</h2>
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
      </section>

      <section class="doc-card" id="uygulama">
        <h2>Uygulama bilgileri</h2>
        <div class="endpoint"><span class="method">GET</span><code>/apps/{slug}</code></div>
        <p>Örnek: <code>https://mobilprof.store/api/v1/apps/ornek-uygulama</code></p>
        <p>Başarılı cevapta <code>data.app</code> ve <code>data.links</code> bulunur. Başlıca alanlar:</p>
        <ul>
          <li><code>app_name</code>, <code>slug</code>, <code>package_name</code>, <code>version_name</code>, <code>version_code</code></li>
          <li><code>email</code>, <code>icon_url</code>, <code>updated_at</code>, <code>play_store_url</code></li>
          <li><code>admob</code> içinde uygulama ve reklam birimi kimlikleri</li>
          <li><code>info</code> içinde panelden eklediğiniz özel anahtar-değer bilgileri</li>
          <li><code>policies</code> içinde hangi politika metinlerinin yayınlandığı bilgisi</li>
          <li><code>privacy_url</code>, <code>terms_url</code>, <code>info_url</code>, <code>json_url</code>, <code>api_url</code></li>
        </ul>
        <p>Bu uç nokta API anahtarı istemez. Uygulama veya oyununuzun açılışta okuyabileceği tüm bilgiler burada döner.</p>
        <pre class="code-block">curl https://mobilprof.store/api/v1/apps/ornek-uygulama</pre>
      </section>

      <section class="doc-card" id="bilgi-linki">
        <h2>Bilgi linki ve JSON</h2>
        <div class="endpoint-list">
          <div class="endpoint"><span class="method">GET</span><code>/app/{slug}</code><span>İnsan okunur bilgi sayfası</span></div>
          <div class="endpoint"><span class="method">GET</span><code>/app/{slug}.json</code><span>Doğrudan JSON linki</span></div>
          <div class="endpoint"><span class="method">GET</span><code>/api/v1/apps/{slug}</code><span>JSON API</span></div>
        </div>
        <p>Uygulama veya oyununuzun ihtiyaç duyduğu bilgileri tek bir linkle almak için <code>https://mobilprof.store/app/{slug}.json</code> adresini kullanabilirsiniz. Bu adres API ile aynı JSON yapısını döndürür ve API anahtarı gerektirmez.</p>
        <pre class="code-block">curl https://mobilprof.store/app/ornek-uygulama.json</pre>
        <h3>Özel bilgiler</h3>
        <p>Yönetim panelinde uygulamayı düzenleyip <strong>Uygulama / oyun bilgileri</strong> bölümünden anahtar-değer bilgileri ekleyin. Örnekler: <code>min_version</code>, <code>maintenance</code>, <code>discord_url</code>, <code>website</code>, <code>announcement</code>.</p>
        <pre class="code-block">{
  "success": true,
  "data": {
    "app": {
      "app_name": "Örnek Uygulama",
      "slug": "ornek-uygulama",
      "version_name": "1.0.0",
      "version_code": 1,
      "info": {
        "discord_url": "https://discord.gg/example",
        "maintenance": "false",
        "min_version": "1.0.0"
      },
      "policies": { "privacy": true, "terms": true },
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
        <div class="callout">Özel bilgi değerleri metin olarak saklanır ve yayınlanır; parola, API anahtarı veya gizli bilgi eklemeyin.</div>
      </section>

      <section class="doc-card" id="hatalar">
        <h2>Hata raporlama</h2>
        <div class="endpoint"><span class="method post">POST</span><code>/apps/{slug}/errors</code></div>
        <p>İstek gövdesi JSON olmalıdır. Desteklenen seviyeler: <code>error</code>, <code>warning</code>, <code>fatal</code>, <code>info</code>.</p>
        <pre class="code-block">curl -X POST https://mobilprof.store/api/v1/apps/ornek-uygulama/errors \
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
        <div class="callout">Parola, erişim token'ı, kimlik numarası veya kişisel veri göndermeyin. Kayıtlar yönetim panelindeki hata kayıtları ekranında görüntülenir.</div>
      </section>

      <section class="doc-card" id="anahtar">
        <h2>API anahtarı</h2>
        <p>Yönetim panelinde <strong>Uygulamalar → Düzenle → API anahtarı</strong> bölümünden anahtar oluşturun. Sistem 32 baytlık kriptografik rastgele anahtar üretir; ham anahtar yalnızca oluşturma/yenileme sonrasında bir kez gösterilir.</p>
        <ul>
          <li>Veritabanında yalnızca SHA-256 özeti ve ilk 12 karakterlik önek saklanır.</li>
          <li>Yenileme eski anahtarı iptal eder; iptal edilen anahtar tekrar kullanılamaz.</li>
          <li>Hata raporlama uç noktası, uygulama için anahtar oluşturulduysa anahtarı zorunlu tutar.</li>
          <li>Bilgi sayfası, JSON linki ve GET uç noktaları API anahtarı istemez.</li>
        </ul>
        <div class="callout">Anahtar Android istemcisine gömülürse çıkarılabilir. Bu anahtar uygulama düzeyinde erişim kontrolü sağlar; kullanıcı kimliğini kanıtlamaz.</div>
      </section>

      <section class="doc-card" id="politika">
        <h2>Gizlilik ve kullanım koşulları</h2>
        <div class="endpoint-list">
          <div class="endpoint"><span class="method">GET</span><code>/apps/{slug}/privacy</code><span>Gizlilik politikası</span></div>
          <div class="endpoint"><span class="method">GET</span><code>/apps/{slug}/terms</code><span>Kullanım koşulları</span></div>
        </div>
        <p>Web sayfaları: <code>/privacy/{slug}</code> ve <code>/terms/{slug}</code>. JSON cevabındaki <code>data.body</code> alanı sayfa içeriğidir.</p>
      </section>

      <section class="doc-card" id="kodlar">
        <h2>HTTP hata kodları</h2>
        <div class="table-wrap">
          <table>
            <thead><tr><th>HTTP</th><th>Anlamı</th></tr></thead>
            <tbody>
              <tr><td>400</td><td>Geçersiz JSON veya eksik alan</td></tr>
              <tr><td>401</td><td>API anahtarı eksik, geçersiz veya uygulama için henüz oluşturulmamış</td></tr>
              <tr><td>403</td><td>Paket adı uyuşmazlığı</td></tr>
              <tr><td>404</td><td>Uygulama veya politika bulunamadı</td></tr>
              <tr><td>405</td><td>Yanlış HTTP metodu</td></tr>
              <tr><td>413</td><td>İstek gövdesi fazla büyük</td></tr>
              <tr><td>429</td><td>İstek sınırı aşıldı</td></tr>
              <tr><td>503</td><td>Sunucu geçici olarak kullanılamıyor</td></tr>
            </tbody>
          </table>
        </div>
        <p>Hata raporlama için uygulama ve IP başına dakikada 60 istek sınırı vardır.</p>
      </section>

      <section class="doc-card" id="saglik">
        <h2>Sağlık kontrolü</h2>
        <div class="endpoint"><span class="method">GET</span><code>/health</code></div>
        <p>Servis ve veritabanı erişiminin durumunu JSON olarak döndürür. Uptime izleme servisleri için uygundur.</p>
        <pre class="code-block">curl https://mobilprof.store/health</pre>
      </section>
    </div>
  </div>
</main>

<footer class="site-footer">
  <div class="container footer-inner">
    <span>© <?= date('Y') ?> MobilProf</span>
    <div class="footer-links">
      <a href="/">Ana Sayfa</a>
      <a href="/admin/">Yönetim Paneli</a>
      <a href="https://github.com/umttasc52/Mobilprof" target="_blank" rel="noopener">GitHub</a>
    </div>
  </div>
</footer>
</body>
</html>
