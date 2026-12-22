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
<a class="<?=$currentPage === 'billing.php' ? 'active' : ''?>" href="billing.php"><svg viewBox="0 0 24 24"><path d="M3 7h18v13H3zM3 7l2-4h14l2 4M7 12h4"/></svg>Satın Alma Yönetimi</a>
<a class="<?=$currentPage === 'purchases.php' ? 'active' : ''?>" href="purchases.php"><svg viewBox="0 0 24 24"><path d="M5 4h14v17l-7-4-7 4zM8 8h8M8 11h8"/></svg>Satın Alma Geçmişi</a>
</nav>
</aside>
