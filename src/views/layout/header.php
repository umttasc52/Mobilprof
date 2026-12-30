<?php
defined('MOBILPROF_ROOT') || exit;
$pageTitle = $pageTitle ?? 'MobilProf';
$pageDescription = $pageDescription ?? 'MobilProf';
$pageCanonical = $pageCanonical ?? (MOBILPROF_BASE_URL . '/');
$pageRobots = $pageRobots ?? 'index,follow';
$pageOgType = $pageOgType ?? 'website';
$assetsCss = asset_url('assets/css/site.css');
$favicon = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='18' fill='%238c7bff'/%3E%3Cpath d='M18 45V19h8l6 11 6-11h8v26h-7V31l-7 12-7-12v14z' fill='white'/%3E%3C/svg%3E";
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
<link rel="canonical" href="<?= e($pageCanonical) ?>">
<link rel="icon" type="image/svg+xml" href="<?= $favicon ?>">
<link rel="stylesheet" href="<?= e($assetsCss) ?>">
<title><?= e($pageTitle) ?></title>
</head>
<body>
<header class="site-header"><div class="container header-inner">
<a class="brand" href="/" aria-label="MobilProf"><span class="brand-mark" aria-hidden="true">M</span><span class="brand-text">Mobil<span>Prof</span></span></a>
</div></header>
