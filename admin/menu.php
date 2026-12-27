<?php
declare(strict_types=1);

$currentPage = basename($_SERVER['PHP_SELF'] ?? '');
$isAppsPage = $currentPage === 'apps.php' || $currentPage === 'error.php';
$appView = (string)($_GET['view'] ?? (isset($_GET['edit']) ? 'add' : 'list'));
$isAddView = $isAppsPage && ($appView === 'add' || isset($_GET['edit']));
?>
<aside class="sidebar" id="sidebar">
<a class="logo" href="./"><div class="logo-mark">M</div><div class="logo-name">Mobil<span>Prof</span></div></a>

<nav class="nav">
<a class="<?=$currentPage === 'index.php' ? 'active' : ''?>" href="./"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="8" height="8" rx="2"/><rect x="13" y="3" width="8" height="5" rx="2"/><rect x="13" y="10" width="8" height="11" rx="2"/><rect x="3" y="13" width="8" height="8" rx="2"/></svg>Genel Bakış</a>
<a class="<?=$isAppsPage && !$isAddView ? 'active' : ''?>" href="apps.php?view=list"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/></svg>Uygulamalar</a>
<a href="../docs.php" target="_blank" rel="noopener"><svg viewBox="0 0 24 24"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21.5z"/><path d="M8 7h8M8 11h8M8 15h5"/></svg>API Dokümantasyonu</a>
<a href="../" target="_blank" rel="noopener"><svg viewBox="0 0 24 24"><path d="M14 4h6v6M20 4l-9 9"/><path d="M18 13v5a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h5"/></svg>Siteyi görüntüle</a>
</nav>
</aside>
