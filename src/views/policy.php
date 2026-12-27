<?php
defined('MOBILPROF_ROOT') || exit;

$appName = (string)$page['app_name'];
$pageType = (string)$page['page_type'];
$isTerms = $pageType === 'terms';
$typeLabel = $isTerms ? 'Kullanım Koşulları' : 'Gizlilik Politikası';
$policyTitle = $appName . ' ' . $typeLabel;
$policyBody = trim((string)$page['body']);
$paragraphs = preg_split('/\R\s*\R/', $policyBody) ?: [];
$updatedAt = (string)($page['updated_at'] ?? date('Y-m-d'));
$email = (string)($page['email'] ?? '');
$pageSlug = (string)$page['slug'];

$pageTitle = $policyTitle . ' | MobilProf';
$pageDescription = $appName . ' ' . mb_strtolower($typeLabel, 'UTF-8') . ' sayfası.';
$pageCanonical = MOBILPROF_BASE_URL . '/' . $pageType . '/' . rawurlencode($pageSlug);
$activeNav = '';
require __DIR__ . '/layout/header.php';
?>
<main class="policy-page" id="main">
  <div class="container policy-shell">
    <nav class="breadcrumbs" aria-label="Sayfa yolu">
      <a href="/">Ana sayfa</a><span aria-hidden="true">/</span>
      <a href="/app/<?= e(rawurlencode($pageSlug)) ?>"><?= e($appName) ?></a><span aria-hidden="true">/</span>
      <span aria-current="page"><?= e($typeLabel) ?></span>
    </nav>

    <article class="policy-card">
      <header class="policy-head">
        <span class="badge"><span class="policy-badge-mark" aria-hidden="true"><?= $isTerms ? '§' : '◈' ?></span><?= e($typeLabel) ?></span>
        <h1><?= e($appName) ?> <span class="gradient-text"><?= e($typeLabel) ?></span></h1>
        <div class="policy-meta">
          <span>Son güncelleme: <strong><?= e($updatedAt) ?></strong></span>
          <span class="meta-sep" aria-hidden="true">•</span>
          <a href="/app/<?= e(rawurlencode($pageSlug)) ?>">Uygulama bilgilerine dön <span aria-hidden="true">→</span></a>
        </div>
      </header>

      <div class="policy-body">
        <?php foreach ($paragraphs as $paragraph): ?>
          <?php if (trim($paragraph) === '') { continue; } ?>
          <p><?= nl2br(e(trim($paragraph))) ?></p>
        <?php endforeach; ?>
      </div>

      <footer class="policy-contact">
        <div>
          <span class="panel-kicker">İletişim</span>
          <h2>Sorularınız için bize ulaşın</h2>
        </div>
        <?php if ($email !== ''): ?>
          <a class="btn btn-primary" href="mailto:<?= e($email) ?>"><?= e($email) ?></a>
        <?php endif; ?>
      </footer>
    </article>

    <div class="policy-foot-links">
      <a class="text-link" href="/app/<?= e(rawurlencode($pageSlug)) ?>"><span aria-hidden="true">←</span> <?= e($appName) ?> bilgi sayfası</a>
      <a class="text-link" href="/docs#sayfalar">Politika sayfaları <span aria-hidden="true">→</span></a>
    </div>
  </div>
</main>
<?php require __DIR__ . '/layout/footer.php'; ?>
