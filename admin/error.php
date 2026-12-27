<?php
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';

if (!is_logged_in()) {
    header('Location: ./');
    exit;
}

try {
    mobilprof_load_config();
    $pdo = db();
} catch (Throwable $error) {
    error_log('MobilProf admin errors: ' . $error->getMessage());
    http_response_code(500);
    exit('Veritabanı bağlantısı kurulamadı.');
}

$csrf = csrf_token();
$slug = trim((string)($_GET['app'] ?? ''));

$st = $pdo->prepare('SELECT id,app_name,slug,package_name FROM apps WHERE slug=? LIMIT 1');
$st->execute([$slug]);
$app = $st->fetch(PDO::FETCH_ASSOC);
if (!$app) {
    http_response_code(404);
    exit('Uygulama bulunamadı.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'logout') {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        header('Location: ./');
        exit;
    }
    if ($action === 'read') {
        $st = $pdo->prepare('UPDATE app_errors SET is_read=1 WHERE app_slug=?');
        $st->execute([$slug]);
    }
    if ($action === 'clear') {
        $st = $pdo->prepare('DELETE FROM app_errors WHERE app_slug=?');
        $st->execute([$slug]);
    }
    header('Location: error.php?app=' . rawurlencode($slug));
    exit;
}

$st = $pdo->prepare('SELECT * FROM app_errors WHERE app_slug=? ORDER BY created_at DESC,id DESC LIMIT 500');
$st->execute([$slug]);
$logs = $st->fetchAll(PDO::FETCH_ASSOC);
$unread = count(array_filter($logs, static fn($r) => (int)$r['is_read'] === 0));
$errors = count(array_filter($logs, static fn($r) => in_array(strtolower((string)$r['level']), ['error', 'fatal'], true)));
$warnings = count(array_filter($logs, static fn($r) => strtolower((string)$r['level']) === 'warning'));
?><!doctype html>
<html lang="tr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex,nofollow">
  <meta name="theme-color" content="#060913">
  <title><?= h((string)$app['app_name']) ?> · Hata kayıtları | MobilProf</title>
  <link rel="stylesheet" href="<?= h(admin_asset('assets/admin.css')) ?>">
</head>
<body>
<div class="layout">
  <?php require __DIR__ . '/partials/sidebar.php'; ?>
  <main class="main">
    <?php $topbarTitle = 'Hata kayıtları'; require __DIR__ . '/partials/topbar.php'; ?>
    <div class="content error-page">
      <a class="back-link" href="apps.php?edit=<?= (int)$app['id'] ?>"><span aria-hidden="true">←</span> Uygulama düzenlemeye dön</a>
      <div class="error-heading">
        <div>
          <span class="page-eyebrow">Hata izleme</span>
          <h1><?= h((string)$app['app_name']) ?> hata kayıtları</h1>
          <p><code><?= h((string)$app['package_name']) ?></code> · En yeni 500 kayıt</p>
        </div>
        <div class="error-actions">
          <form method="post">
            <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
            <input type="hidden" name="action" value="read">
            <button class="error-action" type="submit">Hepsini okundu işaretle</button>
          </form>
          <form method="post" onsubmit="return confirm('Bu uygulamanın tüm hata kayıtları silinsin mi?')">
            <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
            <input type="hidden" name="action" value="clear">
            <button class="error-action danger" type="submit">Kayıtları temizle</button>
          </form>
        </div>
      </div>

      <section class="error-stats">
        <div class="error-stat">
          <div class="error-stat-top"><span>Toplam kayıt</span><span class="error-stat-icon" aria-hidden="true">≡</span></div>
          <strong><?= count($logs) ?></strong>
        </div>
        <div class="error-stat error">
          <div class="error-stat-top"><span>Hata</span><span class="error-stat-icon" aria-hidden="true">!</span></div>
          <strong><?= $errors ?></strong>
        </div>
        <div class="error-stat warning">
          <div class="error-stat-top"><span>Uyarı</span><span class="error-stat-icon" aria-hidden="true">△</span></div>
          <strong><?= $warnings ?></strong>
        </div>
      </section>

      <section class="error-log-panel">
        <div class="error-log-head">
          <h2>Son hata ve olay kayıtları</h2>
          <span><strong><?= $unread ?></strong> okunmamış · <?= count($logs) ?> kayıt gösteriliyor</span>
        </div>
        <div class="error-list">
          <?php if (!$logs): ?>
            <div class="error-empty">
              <div class="error-empty-mark" aria-hidden="true">✓</div>
              <strong>Henüz hata kaydı yok</strong>
              <p>Bu uygulamadan gelen hata ve uyarılar burada görüntülenecek.</p>
            </div>
          <?php else: ?>
            <?php foreach ($logs as $log): $level = strtolower((string)$log['level']); ?>
              <article class="error-item <?= !(int)$log['is_read'] ? 'unread' : '' ?>">
                <div class="error-item-top">
                  <div class="error-meta">
                    <span class="error-level <?= h($level) ?>"><?= h($level) ?></span>
                    <span><?= h((string)$log['created_at']) ?></span>
                    <?php if (!empty($log['source'])): ?><span>· <?= h((string)$log['source']) ?></span><?php endif; ?>
                  </div>
                  <?php if (!(int)$log['is_read']): ?><span class="error-unread">● Okunmamış</span><?php endif; ?>
                </div>
                <div class="error-message"><?= h((string)$log['message']) ?></div>
                <div class="error-device">
                  <?php if (!empty($log['app_version'])): ?><span>Versiyon <?= h((string)$log['app_version']) ?></span><?php endif; ?>
                  <?php if (!empty($log['device'])): ?><span><?= h((string)$log['device']) ?></span><?php endif; ?>
                </div>
                <?php if (!empty($log['stack'])): ?>
                  <details>
                    <summary>Teknik detayları göster</summary>
                    <pre><?= h((string)$log['stack']) ?></pre>
                  </details>
                <?php endif; ?>
              </article>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </section>
    </div>
  </main>
</div>
<script src="<?= h(admin_asset('assets/admin.js')) ?>" defer></script>
</body>
</html>
