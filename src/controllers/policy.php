<?php
declare(strict_types=1);

defined('MOBILPROF_ROOT') || exit;

$type = ($_GET['type'] ?? 'privacy') === 'terms' ? 'terms' : 'privacy';
$slug = (string)($_GET['slug'] ?? '');

if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
    mobilprof_render_error(404, 'Sayfa bulunamadı', 'İstenen politika sayfası bulunamadı.');
    exit;
}

try {
    mobilprof_load_config();
    $st = db()->prepare('SELECT app_name,slug,page_type,email,body,updated_at FROM pages WHERE page_type=? AND slug=? LIMIT 1');
    $st->execute([$type, $slug]);
    $page = $st->fetch();
} catch (Throwable $error) {
    error_log('MobilProf policy page: ' . $error->getMessage());
    mobilprof_render_error(503, 'Sayfa şu anda kullanılamıyor', 'Politika sayfasına geçici olarak ulaşılamıyor. Lütfen biraz sonra tekrar deneyin.');
    exit;
}

if (!$page) {
    mobilprof_render_error(404, 'Sayfa bulunamadı', 'İstenen gizlilik politikası veya kullanım koşulu bulunamadı.');
    exit;
}

mobilprof_render('policy', [
    'page' => $page,
    'type' => $type,
    'slug' => $slug,
]);
