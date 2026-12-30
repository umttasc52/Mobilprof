<?php
declare(strict_types=1);

$allowedPages = ['home', 'auth', 'dashboard', 'admin', 'models', 'playground', 'docs'];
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
?><!doctype html>
<html lang="tr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="theme-color" content="#0b1f2a">
  <meta name="description" content="SuperFreeAPI: kendi ücretsiz sağlayıcı anahtarlarını tek API'de birleştir, otomatik geçiş ve SSE streaming ile tüm ücretsiz modelleri kullan.">
  <title><?= h($title) ?> · <?= h($appName) ?></title>
  <link rel="stylesheet" href="<?= h($base) ?>/assets/site.css">
  <script defer src="<?= h($base) ?>/assets/site.js"></script>
</head>
<body>
  <div class="grid-bg" aria-hidden="true"></div>
  <header class="topbar">
    <div class="container nav">
      <a class="brand" href="<?= h($base . ($isAdminSide ? '/admin' : '/')) ?>"><span class="brand-mark" aria-hidden="true"></span><span><?= h($appName) ?><?= $isAdminSide ? ' <small class="muted">Yönetim</small>' : '' ?></span></a>
      <?php if ($isAdminSide): ?>
        <nav class="nav-links" aria-label="Yönetim menüsü">
          <a href="<?= h($base) ?>/admin" <?= $path === '/admin' ? 'class="active"' : '' ?>>Katalog Yönetimi</a>
        </nav>
        <div class="nav-actions">
          <?php if ($admin !== null): ?>
            <span class="user-chip">@<?= h((string)$admin['username']) ?></span>
            <form method="post" action="<?= h($base) ?>/admin/logout" class="inline-form">
              <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
              <input type="hidden" name="action" value="logout">
              <button type="submit" class="btn btn-ghost btn-sm">Çıkış</button>
            </form>
          <?php else: ?>
            <a class="btn btn-ghost btn-sm" href="<?= h($base) ?>/admin/login">Yönetici Girişi</a>
          <?php endif; ?>
        </div>
      <?php else: ?>
        <nav class="nav-links" aria-label="Ana menü">
          <a href="<?= h($base) ?>/models" <?= $path === '/models' ? 'class="active"' : '' ?>>Modeller</a>
          <a href="<?= h($base) ?>/docs" <?= $path === '/docs' ? 'class="active"' : '' ?>>Doküman</a>
          <?php if ($user !== null): ?>
            <a href="<?= h($base) ?>/dashboard" <?= $path === '/dashboard' ? 'class="active"' : '' ?>>Panel</a>
            <a href="<?= h($base) ?>/playground" <?= $path === '/playground' ? 'class="active"' : '' ?>>Playground</a>
          <?php endif; ?>
        </nav>
        <div class="nav-actions">
          <?php if ($user !== null): ?>
            <span class="user-chip">@<?= h((string)$user['username']) ?></span>
            <form method="post" action="<?= h($base) ?>/logout" class="inline-form">
              <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
              <input type="hidden" name="action" value="logout">
              <button type="submit" class="btn btn-ghost btn-sm">Çıkış</button>
            </form>
          <?php else: ?>
            <a class="btn btn-ghost btn-sm" href="<?= h($base) ?>/login">Giriş</a>
            <a class="btn btn-sm" href="<?= h($base) ?>/register">Başla</a>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </div>
  </header>

  <main class="container main">
    <?php if ($flash !== ''): ?>
      <div class="notice" role="status"><?= h($flash) ?></div>
    <?php endif; ?>
    <?php if ($new_api_key !== ''): ?>
      <div class="notice notice-key">
        <strong>Birleşik API anahtarın (bir kez gösterilir):</strong>
        <div class="key-row">
          <code id="new-api-key"><?= h($new_api_key) ?></code>
          <button type="button" class="btn btn-sm btn-copy" data-copy="#new-api-key">Kopyala</button>
        </div>
      </div>
    <?php endif; ?>
    <?php require __DIR__ . '/' . $page . '.php'; ?>
  </main>

  <footer class="footer">
    <div class="container footer-inner">
      <span><?= h($appName) ?> · tek API, tüm ücretsiz modeller</span>
      <span>Sağlayıcı anahtarları cihazınızda şifreli tutulur · ücretsiz kotalar sağlayıcıya aittir</span>
    </div>
  </footer>
</body>
</html>
