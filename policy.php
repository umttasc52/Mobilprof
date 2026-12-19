<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/database.php';
function e(string $v): string { return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
$type = ($_GET['type'] ?? 'privacy') === 'terms' ? 'terms' : 'privacy';
$slug = (string)($_GET['slug'] ?? '');
try {
    $st = db()->prepare('SELECT app_name,slug,page_type,email,body,updated_at FROM pages WHERE page_type=? AND slug=? LIMIT 1');
    $st->execute([$type,$slug]); $page = $st->fetch();
} catch (Throwable $e) { http_response_code(503); exit('Sayfa şu anda kullanılamıyor.'); }
if (!$page) { http_response_code(404); $title='Sayfa bulunamadı'; $body='İstenen sayfa bulunamadı.'; $email='support@mobilprof.store'; }
else { $title=$page['app_name'].($type==='terms'?' Kullanım Koşulları':' Gizlilik Politikası'); $body=$page['body']; $email=$page['email']; }
?><!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="index,follow"><title><?=e($title)?></title><style>*{box-sizing:border-box}body{margin:0;padding:24px 14px;background:#f3f5f8;color:#202735;font:16px/1.75 Arial}main{max-width:850px;margin:auto;padding:34px;background:#fff;border-radius:14px}h1{margin-top:0;color:#172554}.content{white-space:pre-wrap;overflow-wrap:anywhere}a{color:#1d4ed8}@media(max-width:600px){main{padding:22px 17px}}</style></head><body><main><h1><?=e($title)?></h1><p>Son güncelleme: <?=e((string)($page['updated_at']??date('Y-m-d')))?></p><div class="content"><?php foreach(preg_split('/\R\s*\R/',trim($body)) as $para):?><p><?=nl2br(e(trim($para)))?></p><?php endforeach;?></div><p><strong>İletişim:</strong> <a href="mailto:<?=e($email)?>"><?=e($email)?></a></p></main></body></html>
