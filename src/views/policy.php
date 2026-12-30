<?php
defined('MOBILPROF_ROOT') || exit;
$appName = (string)$page['app_name'];
$pageType = (string)$page['page_type'];
$isTerms = $pageType === 'terms';
$typeLabel = $isTerms ? 'Kullanım Koşulları' : 'Gizlilik Politikası';
$policyTitle = $appName . ' ' . $typeLabel;
$policyBody = trim((string)$page['body']);
$paragraphs = preg_split('/\\R\\s*\\R/', $policyBody) ?: [];
$updatedAt = (string)($page['updated_at'] ?? date('Y-m-d'));
$email = (string)($page['email'] ?? '');
$pageSlug = (string)$page['slug'];
$pageTitle = $policyTitle . ' | MobilProf';
$pageDescription = $appName . ' ' . mb_strtolower($typeLabel, 'UTF-8') . ' sayfası.';
$pageCanonical = MOBILPROF_BASE_URL . '/' . $pageType . '/' . rawurlencode($pageSlug);
require __DIR__ . '/layout/header.php';
?>
<main class="policy-page" id="main"><div class="container policy-shell">
<article class="policy-card">
<header class="policy-head">
<span class="badge"><?= e($typeLabel) ?></span>
<h1><?= e($appName) ?> <span class="gradient-text"><?= e($typeLabel) ?></span></h1>
<div class="policy-meta"><span>Son güncelleme: <strong><?= e($updatedAt) ?></strong></span></div>
</header>
<div class="policy-body">
<?php foreach ($paragraphs as $paragraph): ?>
<?php if (trim($paragraph) === '') { continue; } ?>
<p><?= nl2br(e(trim($paragraph))) ?></p>
<?php endforeach; ?>
</div>
<?php if ($email !== ''): ?>
<footer class="policy-contact"><div><span class="panel-kicker">İletişim</span><h2>Sorularınız için bize ulaşın</h2></div><a class="btn btn-primary" href="mailto:<?= e($email) ?>"><?= e($email) ?></a></footer>
<?php endif; ?>
</article></div></main>
</body></html>
