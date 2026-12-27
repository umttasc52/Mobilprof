<?php
defined('MOBILPROF_ROOT') || exit;

$pageTitle = $pageTitle ?? 'MobilProf — Uygulama ve Oyun Bilgileri İçin Tek Link ve API';
$pageDescription = $pageDescription ?? 'MobilProf, uygulama ve oyun bilgilerini tek link ve JSON API ile sunan; hata raporlama, AdMob yönetimi ve politikaları tek panelde toplayan geliştirici platformudur.';
$pageCanonical = $pageCanonical ?? (MOBILPROF_BASE_URL . '/');
$activeNav = $activeNav ?? '';
$pageRobots = $pageRobots ?? 'index,follow';
$pageOgType = $pageOgType ?? 'website';
$pageBodyClass = $pageBodyClass ?? '';
$assetsCss = asset_url('assets/css/site.css');
$favicon = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Cdefs%3E%3ClinearGradient id='g' x1='0' y1='0' x2='1' y2='1'%3E%3Cstop stop-color='%238c7bff'/%3E%3Cstop offset='1' stop-color='%234cc7e8'/%3E%3C/linearGradient%3E%3C/defs%3E%3Crect width='64' height='64' rx='18' fill='url(%23g)'/%3E%3Cpath d='M18 45V19h8l6 11 6-11h8v26h-7V31l-7 12-7-12v14z' fill='white'/%3E%3C/svg%3E";
?><!doctype html>
<html lang="tr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#060913">
  <meta name="description" content="<?= e($pageDescription) ?>">
  <meta name="robots" content="<?= e($pageRobots) ?>">
  <meta property="og:site_name" content="MobilProf">
  <meta property="og:locale" content="tr_TR">
  <meta property="og:title" content="<?= e($pageTitle) ?>">
  <meta property="og:description" content="<?= e($pageDescription) ?>">
  <meta property="og:type" content="<?= e($pageOgType) ?>">
  <meta property="og:url" content="<?= e($pageCanonical) ?>">
  <meta name="twitter:card" content="summary_large_image">
  <link rel="canonical" href="<?= e($pageCanonical) ?>">
  <link rel="icon" type="image/svg+xml" href="<?= $favicon ?>">
  <link rel="stylesheet" href="<?= e($assetsCss) ?>">
  <title><?= e($pageTitle) ?></title>
</head>
<body<?= $pageBodyClass !== '' ? ' class="' . e($pageBodyClass) . '"' : '' ?>>
<a class="skip-link" href="#main">İçeriğe geç</a>
<header class="site-header" data-site-header>
  <div class="container header-inner">
    <a class="brand" href="/" aria-label="MobilProf ana sayfa">
      <span class="brand-mark" aria-hidden="true">M</span>
      <span class="brand-text">Mobil<span>Prof</span></span>
    </a>
    <nav class="site-nav" id="siteNav" aria-label="Ana menü">
      <a href="/#features">Özellikler</a>
      <a href="/#quickstart">Hızlı başlangıç</a>
      <a href="/docs"<?= $activeNav === 'docs' ? ' aria-current="page"' : '' ?>>Dokümantasyon</a>
      <a class="nav-cta" href="/admin/">Panele gir <span aria-hidden="true">↗</span></a>
    </nav>
    <button class="nav-toggle" type="button" aria-label="Menüyü aç" aria-controls="siteNav" aria-expanded="false" data-nav-toggle>
      <span></span><span></span><span></span>
    </button>
  </div>
</header>
