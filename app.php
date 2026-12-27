<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/database.php';
require_once __DIR__ . '/lib/app-data.php';

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$slug = (string)($_GET['slug'] ?? '');
$format = ($_GET['format'] ?? '') === 'json' ? 'json' : 'html';

if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
    http_response_code(404);
    if ($format === 'json') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'error' => 'app_not_found']);
    } else {
        exit('Uygulama bulunamadı.');
    }
    exit;
}

try {
    $pdo = db();
    $row = mobilprof_find_app($pdo, $slug);
    if (!$row) {
        http_response_code(404);
        if ($format === 'json') {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'error' => 'app_not_found']);
        } else {
            echo '<!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Uygulama bulunamadı | MobilProf</title><link rel="stylesheet" href="/assets/site.css"></head><body><main class="container" style="padding:60px 0"><div class="doc-card"><h2>Uygulama bulunamadı</h2><p>Bu adrese ait bir uygulama veya oyun kaydı yok.</p><a class="btn" href="/">Ana sayfaya dön</a></div></main></body></html>';
        }
        exit;
    }
    $payload = mobilprof_app_payload($pdo, $row);
} catch (Throwable $error) {
    error_log('MobilProf app page: ' . $error->getMessage());
    http_response_code(503);
    if ($format === 'json') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'error' => 'service_unavailable']);
    } else {
        exit('Bilgiler şu anda kullanılamıyor.');
    }
    exit;
}

if ($format === 'json') {
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');
    header('Cache-Control: public, max-age=60');
    echo json_encode(['success' => true, 'data' => $payload], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$app = $payload['app'];
$links = $payload['links'];
$info = $app['info'];
$admob = array_filter($app['admob'], static fn($value) => $value !== null && $value !== '');
$hasIcon = !empty($app['icon_url']);
$assetVersion = (int)@filemtime(__DIR__ . '/assets/site.css');
$title = $app['app_name'] . ' | MobilProf';
?><!doctype html>
<html lang="tr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#080c16">
  <meta name="description" content="<?= e($app['app_name']) ?> uygulama bilgileri, sürümü, bağlantıları ve API adresleri.">
  <link rel="canonical" href="<?= e($links['info']) ?>">
  <link rel="alternate" type="application/json" href="<?= e($links['json']) ?>">
  <link rel="stylesheet" href="/assets/site.css?v=<?= $assetVersion ?>">
  <title><?= e($title) ?></title>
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
      <a href="/docs">Dokümantasyon</a>
      <a class="nav-cta" href="/admin/">Yönetim Paneli</a>
    </nav>
  </div>
</header>

<main class="container">
  <section class="doc-hero app-hero">
    <div class="app-hero-head">
      <?php if ($hasIcon): ?>
        <img class="app-hero-icon" src="<?= e((string)$app['icon_url']) ?>" alt="">
      <?php else: ?>
        <div class="app-hero-icon app-hero-fallback" aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string)$app['app_name'], 0, 1, 'UTF-8'), 'UTF-8')) ?></div>
      <?php endif; ?>
      <div>
        <span class="badge"><span class="badge-dot" aria-hidden="true"></span>Uygulama / Oyun Bilgileri</span>
        <h1><?= e((string)$app['app_name']) ?></h1>
        <p><code><?= e((string)$app['package_name']) ?></code> · Sürüm <?= e((string)$app['version_name']) ?> (<?= (int)$app['version_code'] ?>)</p>
      </div>
    </div>
    <div class="hero-actions">
      <a class="btn" href="<?= e($links['json']) ?>">JSON linkini aç</a>
      <a class="btn alt" href="<?= e($links['api']) ?>">API adresi</a>
      <?php if (!empty($app['play_store_url'])): ?><a class="btn alt" href="<?= e((string)$app['play_store_url']) ?>" target="_blank" rel="noopener">Google Play</a><?php endif; ?>
    </div>
  </section>

  <div class="info-grid">
    <section class="doc-card">
      <h2>Hazır bağlantılar</h2>
      <p>Bu uygulamanın bilgilerine tek linkle veya API üzerinden erişin.</p>
      <div class="copy-row">
        <div class="copy-row-info"><span>JSON linki</span><code><?= e($links['json']) ?></code></div>
        <button class="copy-btn" type="button" data-copy="<?= e($links['json']) ?>">Kopyala</button>
      </div>
      <div class="copy-row">
        <div class="copy-row-info"><span>API adresi</span><code><?= e($links['api']) ?></code></div>
        <button class="copy-btn" type="button" data-copy="<?= e($links['api']) ?>">Kopyala</button>
      </div>
      <div class="copy-row">
        <div class="copy-row-info"><span>Bilgi sayfası</span><code><?= e($links['info']) ?></code></div>
        <button class="copy-btn" type="button" data-copy="<?= e($links['info']) ?>">Kopyala</button>
      </div>
      <div class="copy-row">
        <div class="copy-row-info"><span>Gizlilik politikası</span><code><?= e($links['privacy']) ?></code></div>
        <button class="copy-btn" type="button" data-copy="<?= e($links['privacy']) ?>">Kopyala</button>
      </div>
      <div class="copy-row">
        <div class="copy-row-info"><span>Kullanım koşulları</span><code><?= e($links['terms']) ?></code></div>
        <button class="copy-btn" type="button" data-copy="<?= e($links['terms']) ?>">Kopyala</button>
      </div>
    </section>

    <section class="doc-card">
      <h2>Özel bilgiler</h2>
      <?php if ($info): ?>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Anahtar</th><th>Değer</th></tr></thead>
            <tbody>
              <?php foreach ($info as $key => $value): ?>
                <tr><td><code><?= e((string)$key) ?></code></td><td><?= nl2br(e($value)) ?></td></tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <p>Bu uygulama için henüz özel bilgi eklenmedi. Yönetim panelindeki <strong>Uygulama / oyun bilgileri</strong> bölümünden anahtar-değer ekleyebilirsiniz.</p>
      <?php endif; ?>
    </section>
  </div>

  <div class="info-grid">
    <section class="doc-card">
      <h2>Uygulama bilgileri</h2>
      <div class="table-wrap">
        <table>
          <tbody>
            <tr><th>Uygulama adı</th><td><?= e((string)$app['app_name']) ?></td></tr>
            <tr><th>Slug</th><td><code><?= e((string)$app['slug']) ?></code></td></tr>
            <tr><th>Paket adı</th><td><code><?= e((string)$app['package_name']) ?></code></td></tr>
            <tr><th>Sürüm</th><td><?= e((string)$app['version_name']) ?> (<?= (int)$app['version_code'] ?>)</td></tr>
            <tr><th>İletişim</th><td><a href="mailto:<?= e((string)$app['email']) ?>"><?= e((string)$app['email']) ?></a></td></tr>
            <tr><th>Güncelleme</th><td><?= e((string)$app['updated_at']) ?></td></tr>
            <tr><th>Politikalar</th><td>Gizlilik: <?= $app['policies']['privacy'] ? 'var' : 'yok' ?> · Koşullar: <?= $app['policies']['terms'] ? 'var' : 'yok' ?></td></tr>
          </tbody>
        </table>
      </div>
    </section>

    <section class="doc-card">
      <h2>AdMob kimlikleri</h2>
      <?php if ($admob): ?>
        <div class="table-wrap">
          <table>
            <tbody>
              <?php foreach ($admob as $key => $value): ?>
                <tr><th><?= e((string)$key) ?></th><td><code><?= e((string)$value) ?></code></td></tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <p>AdMob kimliği tanımlanmadı.</p>
      <?php endif; ?>
    </section>
  </div>

  <section class="doc-card" style="margin-bottom:56px">
    <h2>JSON çıktısı</h2>
    <p>Aşağıdaki adres doğrudan uygulamanızın okuyabileceği JSON cevabını döndürür. API anahtarı gerekmez.</p>
    <pre class="code-block">curl <?= e($links['json']) ?></pre>
  </section>
</main>

<footer class="site-footer">
  <div class="container footer-inner">
    <span>© <?= date('Y') ?> MobilProf</span>
    <div class="footer-links">
      <a href="/">Ana Sayfa</a>
      <a href="/docs">Dokümantasyon</a>
      <a href="/admin/">Yönetim Paneli</a>
    </div>
  </div>
</footer>
<script>
document.querySelectorAll('[data-copy]').forEach(button => {
  button.addEventListener('click', async () => {
    const value = button.getAttribute('data-copy') || '';
    if (!value) return;
    const original = button.textContent;
    try {
      if (navigator.clipboard && window.isSecureContext) {
        await navigator.clipboard.writeText(value);
      } else {
        const field = document.createElement('textarea');
        field.value = value;
        field.setAttribute('readonly', '');
        field.style.position = 'fixed';
        field.style.opacity = '0';
        document.body.appendChild(field);
        field.select();
        const copied = document.execCommand('copy');
        field.remove();
        if (!copied) throw new Error('copy failed');
      }
      button.textContent = 'Kopyalandı';
      button.classList.add('is-copied');
    } catch (error) {
      button.textContent = 'Kopyalanamadı';
    }
    window.setTimeout(() => {
      button.textContent = original;
      button.classList.remove('is-copied');
    }, 1800);
  });
});
</script>
</body>
</html>
