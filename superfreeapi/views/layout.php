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
  <meta name="theme-color" content="#0a141e">
  <title><?= h($title) ?> · <?= h($appName) ?></title>
  <link rel="stylesheet" href="<?= h($base) ?>/assets/site.css">
  <script defer src="<?= h($base) ?>/assets/site.js"></script>
</head>
<body>
  <header class="topbar">
    <div class="container nav">
      <a class="brand" href="<?= h($base . ($isAdminSide ? '/admin' : '/')) ?>">
        <span class="brand-mark" aria-hidden="true"></span><?= h($appName) ?><?= $isAdminSide ? ' <small>yönetim</small>' : '' ?>
      </a>
      <?php if ($isAdminSide): ?>
        <nav class="nav-links">
          <a href="<?= h($base) ?>/admin" <?= $path === '/admin' ? 'class="active"' : '' ?>>Katalog</a>
        </nav>
        <div class="nav-actions">
          <?php if ($admin !== null): ?>
            <span class="who small"><?= h((string)$admin['username']) ?></span>
            <form method="post" action="<?= h($base) ?>/admin/logout" class="inline-form">
              <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
              <button type="submit" class="btn btn-sm">Çıkış</button>
            </form>
          <?php else: ?>
            <a class="btn btn-sm" href="<?= h($base) ?>/admin/login">Giriş</a>
          <?php endif; ?>
        </div>
      <?php else: ?>
        <nav class="nav-links">
          <a href="<?= h($base) ?>/models" <?= $path === '/models' ? 'class="active"' : '' ?>>Modeller</a>
          <a href="<?= h($base) ?>/docs" <?= $path === '/docs' ? 'class="active"' : '' ?>>Doküman</a>
          <?php if ($user !== null): ?>
            <a href="<?= h($base) ?>/dashboard" <?= $path === '/dashboard' ? 'class="active"' : '' ?>>Panel</a>
            <a href="<?= h($base) ?>/playground" <?= $path === '/playground' ? 'class="active"' : '' ?>>Test</a>
          <?php endif; ?>
        </nav>
        <div class="nav-actions">
          <?php if ($user !== null): ?>
            <form method="post" action="<?= h($base) ?>/logout" class="inline-form">
              <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
              <button type="submit" class="btn btn-sm">Çıkış</button>
            </form>
          <?php else: ?>
            <a class="btn btn-sm" href="<?= h($base) ?>/login">Giriş</a>
            <a class="btn btn-sm btn-primary" href="<?= h($base) ?>/register">Başla</a>
          <?php endif; ?>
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
</body>
</html>
