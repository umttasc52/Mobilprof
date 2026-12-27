<?php
defined('MOBILPROF_ADMIN') || exit;

$currentPage = basename($_SERVER['PHP_SELF'] ?? '');
$isAppsPage = $currentPage === 'apps.php' || $currentPage === 'error.php';
$appView = (string)($_GET['view'] ?? (isset($_GET['edit']) ? 'add' : 'list'));
$isAddView = $isAppsPage && ($appView === 'add' || isset($_GET['edit']));
?>
<aside class="sidebar" id="sidebar" aria-label="Yönetim menüsü">
  <a class="logo" href="./" aria-label="MobilProf panel ana sayfa">
    <span class="logo-mark" aria-hidden="true">M</span>
    <span class="logo-name">Mobil<span>Prof</span></span>
  </a>

  <span class="nav-label">Çalışma alanı</span>
  <nav class="nav">
    <a class="<?= $currentPage === 'index.php' ? 'active' : '' ?>" href="./"<?= $currentPage === 'index.php' ? ' aria-current="page"' : '' ?>>
      <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="8" height="8" rx="2"/><rect x="13" y="3" width="8" height="5" rx="2"/><rect x="13" y="10" width="8" height="11" rx="2"/><rect x="3" y="13" width="8" height="8" rx="2"/></svg>
      <span>Genel Bakış</span>
    </a>
    <a class="<?= $isAppsPage && !$isAddView ? 'active' : '' ?>" href="apps.php?view=list"<?= $isAppsPage && !$isAddView ? ' aria-current="page"' : '' ?>>
      <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/></svg>
      <span>Uygulamalar</span>
    </a>
  </nav>

  <span class="nav-label">Bağlantılar</span>
  <nav class="nav nav-muted">
    <a href="/docs" target="_blank" rel="noopener">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21.5z"/><path d="M8 7h8M8 11h8M8 15h5"/></svg>
      <span>API Dokümantasyonu</span>
      <span class="nav-external" aria-hidden="true">↗</span>
    </a>
    <a href="/" target="_blank" rel="noopener">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 4h6v6M20 4l-9 9"/><path d="M18 13v5a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h5"/></svg>
      <span>Siteyi görüntüle</span>
      <span class="nav-external" aria-hidden="true">↗</span>
    </a>
  </nav>

  <div class="sidebar-card">
    <span class="sidebar-card-icon" aria-hidden="true">↗</span>
    <strong>API v1 yayında</strong>
    <p>Uygulama bilgileriniz tek link ve JSON API ile hazır.</p>
    <a href="/docs" target="_blank" rel="noopener">Dokümantasyonu aç <span aria-hidden="true">↗</span></a>
  </div>
</aside>
<div class="sidebar-backdrop" id="sidebarBackdrop" aria-hidden="true"></div>
