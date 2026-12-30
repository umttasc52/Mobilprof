<?php
declare(strict_types=1);

$allowedPages = ['home', 'auth', 'dashboard', 'keys', 'providers', 'profile', 'admin', 'models', 'playground', 'docs'];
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
$assetVer = ctype_digit((string)($_COOKIE['sf_assets_v'] ?? '')) ? (string)$_COOKIE['sf_assets_v'] : '';
$assetQuery = $assetVer !== '' ? '?v=' . $assetVer : '';
$menu = $isAdminSide
    ? [['/admin', 'Katalog', '▤'], ['/', 'Kullanıcı tarafı', '↗']]
    : [['/dashboard', 'Home', '⌂'], ['/keys', 'Keys', '⚿'], ['/providers', 'Providers', '▤'], ['/playground', 'Test', '▶'], ['/docs', 'Döküman', '≡']];
?><!doctype html>
<html lang="tr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="theme-color" content="#0a141e">
  <title><?= h($title) ?> · <?= h($appName) ?></title>
  <link rel="stylesheet" href="<?= h($base) ?>/assets/site.css<?= h($assetQuery) ?>">
  <script defer src="<?= h($base) ?>/assets/site.js<?= h($assetQuery) ?>"></script>
</head>
<body>
  <div class="drawer-backdrop" data-drawer-backdrop hidden></div>

  <aside class="sidebar" id="site-menu" aria-label="Ana menü">
    <div class="sidebar-head">
      <a class="brand" href="<?= h($base . ($isAdminSide ? '/admin' : ($path === '/' ? '/' : '/dashboard'))) ?>">
        <span class="brand-mark" aria-hidden="true"></span><?= h($appName) ?><?= $isAdminSide ? ' <small>yönetim</small>' : '' ?>
      </a>
      <button type="button" class="icon-btn drawer-close" data-drawer-close aria-label="Menüyü kapat">✕</button>
    </div>
    <nav class="sidebar-nav">
      <span class="sidebar-label"><?= $isAdminSide ? 'Yönetim' : 'Menü' ?></span>
      <?php foreach ($menu as [$href, $label, $icon]): ?>
        <a href="<?= h($base . $href) ?>" class="nav-item<?= $path === $href ? ' active' : '' ?>">
          <span class="nav-icon" aria-hidden="true"><?= h($icon) ?></span><?= h($label) ?>
        </a>
      <?php endforeach; ?>
      <?php if ($isAdminSide): ?>
        <span class="sidebar-label">Araçlar</span>
        <button type="button" class="nav-item" data-refresh-assets><span class="nav-icon" aria-hidden="true">⟳</span>CSS yenile</button>
      <?php endif; ?>
    </nav>
    <div class="sidebar-foot">tek anahtar · tüm ücretsiz modeller</div>
  </aside>

  <div class="app-shell">
    <header class="topbar">
      <div class="container nav">
        <button type="button" class="icon-btn" data-drawer-open aria-label="Menüyü aç" aria-controls="site-menu">☰</button>
        <a class="brand" href="<?= h($base . ($isAdminSide ? '/admin' : ($path === '/' ? '/' : '/dashboard'))) ?>">
          <span class="brand-mark" aria-hidden="true"></span><?= h($appName) ?><?= $isAdminSide ? ' <small>yönetim</small>' : '' ?>
        </a>
        <?php if ($who !== null): ?>
          <div class="profile-wrap">
            <button type="button" class="profile-btn" data-profile-toggle aria-expanded="false" aria-haspopup="true">
              <span class="avatar"><?= h(strtoupper(mb_substr((string)$who['username'], 0, 1))) ?></span>
              <span class="who"><?= h((string)$who['username']) ?></span>
              <span class="chev" aria-hidden="true">▾</span>
            </button>
            <div class="dropdown" data-profile-menu hidden>
              <div class="dropdown-head">
                <strong><?= h((string)$who['username']) ?></strong>
                <span class="muted small"><?= $isAdminSide ? 'Yönetici' : 'Kullanıcı' ?></span>
              </div>
              <?php if ($isAdminSide): ?>
                <a class="dropdown-item" href="<?= h($base) ?>/">Kullanıcı tarafı</a>
                <button type="button" class="dropdown-item" data-refresh-assets>CSS yenile</button>
              <?php else: ?>
                <a class="dropdown-item" href="<?= h($base) ?>/profile">Profil</a>
                <a class="dropdown-item" href="<?= h($base) ?>/admin">Yönetim</a>
              <?php endif; ?>
              <form method="post" action="<?= h($base . ($isAdminSide ? '/admin/logout' : '/logout')) ?>">
                <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                <button type="submit" class="dropdown-item dropdown-danger">Çıkış</button>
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

    <footer class="footer container"><?= h($appName) ?> · tek anahtar, tüm ücretsiz modeller</footer>
  </div>
</body>
</html>
