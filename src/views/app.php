<?php
defined('MOBILPROF_ROOT') || exit;

$app = $payload['app'];
$slug = (string)$app['slug'];
$base = MOBILPROF_BASE_URL;
$links = [
    'info' => $base . '/app/' . rawurlencode($slug),
    'json' => (string)($payload['url'] ?? ($base . '/app/' . rawurlencode($slug) . '.json')),
    'privacy' => (string)($app['documents']['privacy']['url'] ?? ($base . '/privacy/' . rawurlencode($slug))),
    'terms' => (string)($app['documents']['terms']['url'] ?? ($base . '/terms/' . rawurlencode($slug))),
];
$info = $app['info'];
$admob = array_filter($app['admob'], static fn($value) => $value !== null && $value !== '');
$hasIcon = !empty($app['icon_url']);
$appName = (string)$app['app_name'];
$packageName = (string)$app['package_name'];
$privacyPublished = !empty($app['documents']['privacy']['available']);
$termsPublished = !empty($app['documents']['terms']['available']);
$jsonPreview = json_encode(['success' => true, 'data' => $payload], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

$pageTitle = $appName . ' | MobilProf';
$pageDescription = $appName . ' uygulama bilgileri, sürümü, bağlantıları ve tek JSON linki.';
$pageCanonical = (string)$links['info'];
$activeNav = '';
require __DIR__ . '/layout/header.php';
?>
<main id="main">
  <section class="app-hero">
    <div class="app-hero-glow" aria-hidden="true"></div>
    <div class="container">
      <nav class="breadcrumbs" aria-label="Sayfa yolu">
        <a href="/">Ana sayfa</a><span aria-hidden="true">/</span>
        <a href="/docs#sayfalar">Bilgi sayfası</a><span aria-hidden="true">/</span>
        <span aria-current="page"><?= e($appName) ?></span>
      </nav>

      <div class="app-hero-card">
        <?php if ($hasIcon): ?>
          <img class="app-icon" src="<?= e((string)$app['icon_url']) ?>" alt="" width="96" height="96">
        <?php else: ?>
          <div class="app-icon app-icon-fallback" aria-hidden="true"><?= e(mobilprof_initial($appName)) ?></div>
        <?php endif; ?>
        <div class="app-hero-copy">
          <span class="badge"><span class="badge-dot" aria-hidden="true"></span>Uygulama / Oyun Bilgileri</span>
          <h1><?= e($appName) ?></h1>
          <div class="app-chips">
            <span class="chip"><span class="chip-label">Paket</span><code><?= e($packageName) ?></code></span>
            <span class="chip"><span class="chip-label">Sürüm</span><strong><?= e((string)$app['version_name']) ?> <small>(<?= (int)$app['version_code'] ?>)</small></strong></span>
          </div>
        </div>
        <div class="app-hero-actions">
          <a class="btn btn-primary" href="<?= e($links['json']) ?>">Tek linki aç <span class="btn-arrow" aria-hidden="true">↗</span></a>
          <?php if (!empty($app['play_store_url'])): ?>
            <a class="btn btn-ghost" href="<?= e((string)$app['play_store_url']) ?>" target="_blank" rel="noopener">Google Play <span aria-hidden="true">↗</span></a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </section>

  <div class="container app-layout">
    <div class="app-main">
      <section class="content-card" id="ozel-bilgiler">
        <div class="content-card-head">
          <div>
            <span class="panel-kicker">JSON · info</span>
            <h2>Özel bilgiler</h2>
          </div>
          <?php if ($info): ?><span class="count-pill"><?= count($info) ?> alan</span><?php endif; ?>
        </div>
        <?php if ($info): ?>
          <dl class="kv-grid">
            <?php foreach ($info as $key => $value): ?>
              <div class="kv-item">
                <dt><code><?= e((string)$key) ?></code></dt>
                <dd><?= nl2br(e((string)$value)) ?></dd>
              </div>
            <?php endforeach; ?>
          </dl>
        <?php else: ?>
          <div class="empty-state">
            <span class="empty-icon" aria-hidden="true">＋</span>
            <div><strong>Henüz özel bilgi eklenmedi</strong><p>Yönetim panelindeki <em>Uygulama / oyun bilgileri</em> bölümünden anahtar-değer ekleyebilirsiniz.</p></div>
          </div>
        <?php endif; ?>
      </section>

      <section class="content-card" id="uygulama-bilgileri">
        <div class="content-card-head">
          <div>
            <span class="panel-kicker">Kayıt</span>
            <h2>Uygulama bilgileri</h2>
          </div>
        </div>
        <dl class="meta-grid">
          <div><dt>Uygulama adı</dt><dd><?= e($appName) ?></dd></div>
          <div><dt>Slug</dt><dd><code><?= e((string)$app['slug']) ?></code></dd></div>
          <div><dt>Paket adı</dt><dd><code><?= e($packageName) ?></code></dd></div>
          <div><dt>Sürüm</dt><dd><?= e((string)$app['version_name']) ?> <span class="muted">(<?= (int)$app['version_code'] ?>)</span></dd></div>
          <div><dt>İletişim</dt><dd><a href="mailto:<?= e((string)$app['email']) ?>"><?= e((string)$app['email']) ?></a></dd></div>
          <div><dt>Son güncelleme</dt><dd><?= e((string)$app['updated_at']) ?></dd></div>
        </dl>
      </section>

      <section class="content-card" id="admob">
        <div class="content-card-head">
          <div>
            <span class="panel-kicker">Reklam</span>
            <h2>AdMob kimlikleri</h2>
          </div>
          <?php if ($admob): ?><span class="count-pill"><?= count($admob) ?> kimlik</span><?php endif; ?>
        </div>
        <?php if ($admob): ?>
          <div class="admob-list">
            <?php foreach ($admob as $key => $value): ?>
              <div class="admob-item">
                <span class="admob-label"><?= e((string)$key) ?></span>
                <code><?= e((string)$value) ?></code>
                <button class="copy-btn copy-btn-small" type="button" data-copy="<?= e((string)$value) ?>">Kopyala</button>
              </div>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="empty-state">
            <span class="empty-icon" aria-hidden="true">○</span>
            <div><strong>AdMob kimliği tanımlanmadı</strong><p>Bu uygulama için panelde henüz reklam birimi kimliği eklenmemiş.</p></div>
          </div>
        <?php endif; ?>
      </section>

      <section class="content-card" id="json-cikti">
        <div class="content-card-head">
          <div>
            <span class="panel-kicker">Çıktı</span>
            <h2>JSON çıktısı</h2>
          </div>
          <button class="copy-btn" type="button" data-copy="<?= e((string)$links['json']) ?>">Linki kopyala</button>
        </div>
        <p>Aşağıdaki adres doğrudan uygulamanızın okuyabileceği JSON cevabını döndürür. API anahtarı gerekmez.</p>
        <pre class="code-block" data-label="cURL">curl <?= e((string)$links['json']) ?></pre>
        <details class="json-details">
          <summary>JSON yanıtını görüntüle</summary>
          <pre class="code-block" data-label="JSON"><?= e((string)$jsonPreview) ?></pre>
        </details>
      </section>
    </div>

    <aside class="app-side" aria-label="Uygulama bağlantıları">
      <section class="side-panel">
        <span class="panel-kicker">Tek link</span>
        <h2>Tek dokunuşla kopyala</h2>
        <p class="side-panel-lead">Uygulamanın tüm bilgileri tek linkte; sayfa ve politika bağlantılarını da buradan kopyalayabilirsin.</p>
        <div class="link-list">
          <div class="link-item link-item-primary">
            <div class="link-info"><span>Tek link · JSON</span><code><?= e($links['json']) ?></code></div>
            <button class="copy-btn copy-btn-small" type="button" data-copy="<?= e($links['json']) ?>">Kopyala</button>
          </div>
          <div class="link-item">
            <div class="link-info"><span>Bilgi sayfası</span><code><?= e($links['info']) ?></code></div>
            <button class="copy-btn copy-btn-small" type="button" data-copy="<?= e($links['info']) ?>">Kopyala</button>
          </div>
          <div class="link-item">
            <div class="link-info"><span>Gizlilik politikası</span><code><?= e((string)$links['privacy']) ?></code></div>
            <?php if ($privacyPublished): ?>
              <div class="link-actions">
                <a class="icon-link" href="/privacy/<?= e(rawurlencode((string)$app['slug'])) ?>" aria-label="Gizlilik politikasını aç">↗</a>
                <button class="copy-btn copy-btn-small" type="button" data-copy="<?= e((string)$links['privacy']) ?>">Kopyala</button>
              </div>
            <?php else: ?>
              <span class="link-status">Yayınlanmadı</span>
            <?php endif; ?>
          </div>
          <div class="link-item">
            <div class="link-info"><span>Kullanım koşulları</span><code><?= e((string)$links['terms']) ?></code></div>
            <?php if ($termsPublished): ?>
              <div class="link-actions">
                <a class="icon-link" href="/terms/<?= e(rawurlencode((string)$app['slug'])) ?>" aria-label="Kullanım koşullarını aç">↗</a>
                <button class="copy-btn copy-btn-small" type="button" data-copy="<?= e((string)$links['terms']) ?>">Kopyala</button>
              </div>
            <?php else: ?>
              <span class="link-status">Yayınlanmadı</span>
            <?php endif; ?>
          </div>
        </div>
      </section>

      <section class="side-panel side-panel-note">
        <span class="note-icon" aria-hidden="true">i</span>
        <h2>Geliştirici notu</h2>
        <p>Bu sayfadaki bilgiler herkese açıktır. Parola, token veya gizli anahtar gibi hassas verileri özel bilgi alanlarına eklemeyin.</p>
        <a class="text-link" href="/docs#tek-link">Tek link rehberi <span aria-hidden="true">→</span></a>
      </section>
    </aside>
  </div>
</main>
<?php require __DIR__ . '/layout/footer.php'; ?>
