<?php
defined('MOBILPROF_ADMIN') || exit;

$topbarTitle = $topbarTitle ?? 'Yönetim Paneli';
?>
<header class="topbar">
  <div class="topbar-leading">
    <button class="mobile-menu" id="menuToggle" type="button" aria-label="Menüyü aç" aria-controls="sidebar" aria-expanded="false">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
    </button>
    <div class="crumb">MobilProf <span class="crumb-separator" aria-hidden="true">/</span> <strong><?= h($topbarTitle) ?></strong></div>
  </div>
  <div class="top-actions">
    <a class="topbar-site-link" href="/" target="_blank" rel="noopener">Siteyi görüntüle <span aria-hidden="true">↗</span></a>
    <div class="admin-menu-wrap">
      <button class="profile profile-trigger" id="adminMenuToggle" type="button" aria-expanded="false" aria-controls="adminDropdown" aria-haspopup="true">
        <span class="avatar" aria-hidden="true">A</span>
        <span class="profile-text"><strong>Yönetici</strong><small>Admin hesabı</small></span>
        <svg class="profile-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
      </button>
      <div class="admin-dropdown" id="adminDropdown" hidden>
        <button class="dropdown-action" type="button" id="clearCssCache">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 7v5h-5M4 17v-5h5"/><path d="M5.6 9A7 7 0 0 1 18 6l2 6M4 12l2 6a7 7 0 0 0 12.4-3"/></svg>
          <span>CSS önbelleğini yenile</span>
        </button>
        <form class="top-logout" method="post">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="logout">
          <button class="dropdown-action logout-action" type="submit">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3"/><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/></svg>
            <span>Oturumu kapat</span>
          </button>
        </form>
      </div>
    </div>
  </div>
</header>
