<?php
declare(strict_types=1);

$allowedPages = ['home', 'auth', 'dashboard', 'keys', 'providers', 'profile', 'admin'];
$page = isset($page) && in_array((string)$page, $allowedPages, true) ? (string)$page : 'home';
$title = isset($title) ? (string)$title : 'SuperFreeAPI';
$user = $user ?? null;
$admin = $admin ?? null;
$isAdminSide = $isAdminSide ?? false;
$base = $base ?? base_path();
$path = route_path();
$flash = flash_pop();
$new_api_key = $new_api_key ?? '';
$appName = (string)($config['app_name'] ?? 'SuperFreeAPI');
$who = $isAdminSide ? $admin : $user;
$assetMtime = 0;
foreach (['site.css', 'site.js', 'admin.css', 'admin.js'] as $assetFile) {
    $p = __DIR__ . '/../assets/' . $assetFile;
    if (is_file($p)) $assetMtime = max($assetMtime, (int)filemtime($p));
}
$cookieVer = ctype_digit((string)($_COOKIE['sf_assets_v'] ?? '')) ? (int)$_COOKIE['sf_assets_v'] : 0;
$assetVer = max($assetMtime * 1000, $cookieVer);
$assetQuery = $assetVer > 0 ? '?v=' . $assetVer : '';
$menu = $isAdminSide
    ? [['/admin', 'Katalog', 'i-shield']]
    : ($who === null
        ? [['/login', 'Giriş', 'i-user'], ['/register', 'Kayıt ol', 'i-bolt']]
        : [['/dashboard', 'Home', 'i-home'], ['/keys', 'Keys', 'i-key'], ['/providers', 'Providers', 'i-server']]);
$cssFile = $isAdminSide ? 'admin.css' : 'site.css';
$jsFile = $isAdminSide ? 'admin.js' : 'site.js';
$homeHref = $base . ($isAdminSide ? '/admin' : ($path === '/' ? '/' : '/dashboard'));
$brandMark = $isAdminSide
    ? '<defs><linearGradient id="sfLogo" x1="0" y1="0" x2="1" y2="1"><stop stop-color="#fbbf24"/><stop offset="1" stop-color="#a78bfa"/></linearGradient></defs>'
      . '<rect width="32" height="32" rx="9" fill="url(#sfLogo)"/><path d="M16 7l7 3v5c0 4-3 6.5-7 8-4-1.5-7-4-7-8v-5z" fill="none" stroke="#241604" stroke-width="2" stroke-linejoin="round"/>'
      . '<path d="m13 15 2 2 4-4" fill="none" stroke="#241604" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>'
    : '<defs><linearGradient id="sfLogo" x1="0" y1="0" x2="1" y2="1"><stop stop-color="#38bdf8"/><stop offset="1" stop-color="#a3e635"/></linearGradient></defs>'
      . '<rect width="32" height="32" rx="9" fill="url(#sfLogo)"/><path d="M9 22l7-14 7 14M12.5 17h7" fill="none" stroke="#04202d" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>';
?><!doctype html>
<html lang="tr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="theme-color" content="#060f18">
  <meta name="description" content="<?= h($appName) ?> — ücretsiz yapay zeka modellerini tek OpenAI uyumlu anahtar ve otomatik yedekleme ile kullan.">
  <title><?= h($title) ?> · <?= h($appName) ?></title>
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<?= rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32"><rect width="32" height="32" rx="9" fill="#38bdf8"/><path d="M9 22l7-14 7 14M12.5 17h7" fill="none" stroke="#04202d" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>') ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= h($base) ?>/assets/<?= h($cssFile) ?><?= h($assetQuery) ?>">
  <script defer src="<?= h($base) ?>/assets/<?= h($jsFile) ?><?= h($assetQuery) ?>"></script>
</head>
<body>
  <svg class="sprite" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
    <symbol id="i-home" viewBox="0 0 24 24"><path d="M3 10.5 12 3l9 7.5"/><path d="M5.5 9.5V20h13V9.5"/><path d="M9.5 20v-6h5v6"/></symbol>
    <symbol id="i-key" viewBox="0 0 24 24"><circle cx="8" cy="15" r="4"/><path d="m11 12 9-9 2 2-2 2 1.5 1.5-2 2-1.5-1.5-2 2"/></symbol>
    <symbol id="i-server" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="7" rx="2"/><rect x="3" y="13" width="18" height="7" rx="2"/><path d="M7 7.5h.01M7 16.5h.01"/></symbol>
    <symbol id="i-shield" viewBox="0 0 24 24"><path d="M12 3 20 6v5c0 5-3.5 8.5-8 10-4.5-1.5-8-5-8-10V6z"/><path d="m9 12 2 2 4-4"/></symbol>
    <symbol id="i-refresh" viewBox="0 0 24 24"><path d="M20 11a8 8 0 1 0-2.3 5.7"/><path d="M20 4v7h-7"/></symbol>
    <symbol id="i-logout" viewBox="0 0 24 24"><path d="M10 4H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h5"/><path d="M16 16l4-4-4-4"/><path d="M20 12H9"/></symbol>
    <symbol id="i-user" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 20c1.5-4 4.5-6 8-6s6.5 2 8 6"/></symbol>
    <symbol id="i-menu" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></symbol>
    <symbol id="i-close" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6 6 18"/></symbol>
    <symbol id="i-chevron" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></symbol>
    <symbol id="i-bolt" viewBox="0 0 24 24"><path d="M13 2 4 14h7l-1 8 10-12h-7z"/></symbol>
    <symbol id="i-search" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m16 16 4 4"/></symbol>
    <symbol id="i-spark" viewBox="0 0 24 24"><path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8z"/><path d="M19 16l.8 2.2L22 19l-2.2.8L19 22l-.8-2.2L16 19l2.2-.8z"/></symbol>
    <symbol id="i-lock" viewBox="0 0 24 24"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></symbol>
    <symbol id="i-dots" viewBox="0 0 24 24"><path d="M12 5h.01M12 12h.01M12 19h.01" stroke-width="3"/></symbol>
  </svg>

  <div class="drawer-backdrop" data-drawer-backdrop hidden></div>

  <aside class="sidebar" id="site-menu" aria-label="Ana menü">
    <div class="sidebar-head">
      <a class="brand" href="<?= h($homeHref) ?>">
        <svg class="brand-mark" viewBox="0 0 32 32" aria-hidden="true"><?= $brandMark ?></svg><?= h($appName) ?><?= $isAdminSide ? ' <small>yönetim</small>' : '' ?>
      </a>
      <button type="button" class="icon-btn drawer-close" data-drawer-close aria-label="Menüyü kapat"><svg class="icon"><use href="#i-close"/></svg></button>
    </div>
    <nav class="sidebar-nav">
      <span class="sidebar-label"><?= $isAdminSide ? 'Yönetim' : 'Menü' ?></span>
      <?php foreach ($menu as [$href, $label, $icon]): ?>
        <a href="<?= h($base . $href) ?>" class="nav-item<?= $path === $href ? ' active' : '' ?>">
          <svg class="icon" aria-hidden="true"><use href="#<?= h($icon) ?>"/></svg><?= h($label) ?>
        </a>
      <?php endforeach; ?>
      <?php if ($isAdminSide): ?>
        <span class="sidebar-label">Araçlar</span>
        <button type="button" class="nav-item" data-refresh-assets><svg class="icon" aria-hidden="true"><use href="#i-refresh"/></svg>CSS yenile</button>
        <form method="post" action="<?= h($base) ?>/admin" style="margin:0">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="load_presets">
          <button type="submit" class="nav-item"><svg class="icon" aria-hidden="true"><use href="#i-bolt"/></svg>Hazır paketi güncelle</button>
        </form>
      <?php endif; ?>
    </nav>
    <div class="sidebar-foot"><?= $isAdminSide ? 'yönetim · doğrulanmış ücretsiz katalog' : 'tek anahtar · tüm ücretsiz modeller' ?></div>
  </aside>

  <div class="app-shell">
    <header class="topbar">
      <div class="container nav">
        <button type="button" class="icon-btn" data-drawer-open aria-label="Menüyü aç" aria-controls="site-menu"><svg class="icon"><use href="#i-menu"/></svg></button>
        <a class="brand" href="<?= h($homeHref) ?>">
          <svg class="brand-mark" viewBox="0 0 32 32" aria-hidden="true"><?= $brandMark ?></svg><?= h($appName) ?><?= $isAdminSide ? ' <small>yönetim</small>' : '' ?>
        </a>
        <?php if ($who !== null): ?>
          <div class="profile-wrap">
            <button type="button" class="profile-btn" data-profile-toggle aria-expanded="false" aria-haspopup="true">
              <span class="avatar"><svg class="icon icon-sm" aria-hidden="true"><use href="#i-user"/></svg></span>
              <span class="who"><?= h((string)$who['username']) ?></span>
              <span class="chev"><svg class="icon icon-sm" aria-hidden="true"><use href="#i-chevron"/></svg></span>
            </button>
            <div class="dropdown" data-profile-menu hidden>
              <div class="dropdown-head">
                <strong><?= h((string)$who['username']) ?></strong>
                <span class="muted small"><?= $isAdminSide ? 'Yönetici' : 'Kullanıcı' ?></span>
              </div>
              <?php if ($isAdminSide): ?>
                <button type="button" class="dropdown-item" data-refresh-assets><svg class="icon icon-sm" aria-hidden="true"><use href="#i-refresh"/></svg>CSS yenile</button>
              <?php else: ?>
                <a class="dropdown-item" href="<?= h($base) ?>/profile"><svg class="icon icon-sm" aria-hidden="true"><use href="#i-user"/></svg>Profil</a>
              <?php endif; ?>
              <form method="post" action="<?= h($base . ($isAdminSide ? '/admin/logout' : '/logout')) ?>">
                <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                <button type="submit" class="dropdown-item dropdown-danger"><svg class="icon icon-sm" aria-hidden="true"><use href="#i-logout"/></svg>Çıkış</button>
              </form>
            </div>
          </div>
        <?php else: ?>
          <div class="nav-actions">
            <a class="btn btn-sm" href="<?= h($base . ($isAdminSide ? '/admin/login' : '/login')) ?>">Giriş</a>
            <?php if (!$isAdminSide): ?><a class="btn btn-sm btn-primary" href="<?= h($base) ?>/register">Başla</a><?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
    </header>

    <main class="container main">
      <?php if ($flash !== ''): ?><div class="notice" role="status"><?= h($flash) ?></div><?php endif; ?>
      <?php if ($new_api_key !== ''): ?>
        <div class="notice notice-key">
          <strong>Birleşik API anahtarın (bir kez gösterilir):</strong>
          <div class="key-row">
            <code id="new-api-key"><?= h($new_api_key) ?></code>
            <button type="button" class="btn btn-sm" data-copy="#new-api-key">Kopyala</button>
          </div>
        </div>
      <?php endif; ?>
      <?php require __DIR__ . '/' . $page . '.php'; ?>
    </main>

    <footer class="footer container"><?= h($appName) ?> · <?= $isAdminSide ? 'yönetim paneli' : 'tek anahtar, tüm ücretsiz modeller' ?></footer>
  </div>
</body>
</html>
