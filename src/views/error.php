<?php
defined('MOBILPROF_ROOT') || exit;

$errorStatus = (int)($errorStatus ?? 404);
$errorTitle = (string)($errorTitle ?? 'Sayfa bulunamadı');
$errorMessage = (string)($errorMessage ?? 'Aradığınız sayfa bulunamadı.');

$pageTitle = $errorTitle . ' | MobilProf';
$pageDescription = $errorMessage;
$pageCanonical = MOBILPROF_BASE_URL . '/';
$pageRobots = 'noindex,follow';
$activeNav = '';
require __DIR__ . '/layout/header.php';
?>
<main class="container error-shell" id="main">
  <section class="error-card">
    <span class="error-code"><?= e((string)$errorStatus) ?></span>
    <h1><?= e($errorTitle) ?></h1>
    <p><?= e($errorMessage) ?></p>
    <div class="hero-actions">
      <a class="btn" href="/">Ana sayfaya dön</a>
      <a class="btn btn-ghost" href="/docs">Dokümantasyon</a>
    </div>
  </section>
</main>
<?php require __DIR__ . '/layout/footer.php'; ?>
