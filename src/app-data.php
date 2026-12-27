<?php
declare(strict_types=1);

if (!defined('MOBILPROF_BASE_URL')) {
    define('MOBILPROF_BASE_URL', 'https://mobilprof.store');
}

function mobilprof_is_missing_table(Throwable $error): bool
{
    return $error instanceof PDOException && (string)$error->getCode() === '42S02';
}

function mobilprof_info(PDO $pdo, string $slug): array
{
    try {
        $st = $pdo->prepare('SELECT info_key, info_value FROM app_info WHERE app_slug=? ORDER BY info_key');
        $st->execute([$slug]);
        $info = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $item) {
            $info[(string)$item['info_key']] = (string)$item['info_value'];
        }
        return $info;
    } catch (PDOException $error) {
        if (mobilprof_is_missing_table($error)) {
            return [];
        }
        throw $error;
    }
}

function mobilprof_find_app(PDO $pdo, string $slug): ?array
{
    $st = $pdo->prepare('SELECT app_name,slug,package_name,version_name,version_code,email,icon_path,updated_at,play_store_url,admob_app_id,admob_banner_id,admob_interstitial_id,admob_rewarded_id,admob_native_id,admob_app_open_id FROM apps WHERE slug=? LIMIT 1');
    $st->execute([$slug]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function mobilprof_app_payload(PDO $pdo, array $row): array
{
    $slug = (string)$row['slug'];
    $base = MOBILPROF_BASE_URL;

    $iconPath = (string)($row['icon_path'] ?? '');
    $links = [
        'info' => $base . '/app/' . rawurlencode($slug),
        'json' => $base . '/app/' . rawurlencode($slug) . '.json',
        'api' => $base . '/api/v1/apps/' . rawurlencode($slug),
        'privacy' => $base . '/privacy/' . rawurlencode($slug),
        'terms' => $base . '/terms/' . rawurlencode($slug),
    ];

    $policies = ['privacy' => false, 'terms' => false];
    $documents = [];
    foreach (['privacy', 'terms'] as $type) {
        $documents[$type] = [
            'available' => false,
            'body' => null,
            'email' => null,
            'updated_at' => null,
            'url' => $links[$type],
        ];
    }

    $st = $pdo->prepare('SELECT page_type, body, email, updated_at FROM pages WHERE slug=?');
    $st->execute([$slug]);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $page) {
        $type = (string)$page['page_type'];
        if (!array_key_exists($type, $documents)) {
            continue;
        }
        $policies[$type] = true;
        $documents[$type] = [
            'available' => true,
            'body' => (string)$page['body'],
            'email' => (string)$page['email'],
            'updated_at' => $page['updated_at'],
            'url' => $links[$type],
        ];
    }

    $app = [
        'app_name' => $row['app_name'],
        'slug' => $slug,
        'package_name' => $row['package_name'],
        'version_name' => $row['version_name'],
        'version_code' => (int)$row['version_code'],
        'email' => $row['email'],
        'icon_url' => $iconPath !== '' ? $base . '/' . ltrim($iconPath, '/') : null,
        'updated_at' => $row['updated_at'],
        'play_store_url' => $row['play_store_url'],
        'admob' => [
            'app_id' => $row['admob_app_id'],
            'banner_id' => $row['admob_banner_id'],
            'interstitial_id' => $row['admob_interstitial_id'],
            'rewarded_id' => $row['admob_rewarded_id'],
            'native_id' => $row['admob_native_id'],
            'app_open_id' => $row['admob_app_open_id'],
        ],
        'info' => mobilprof_info($pdo, $slug),
        'policies' => $policies,
        'documents' => $documents,
        'privacy_url' => $links['privacy'],
        'terms_url' => $links['terms'],
        'info_url' => $links['info'],
        'json_url' => $links['json'],
        'api_url' => $links['api'],
    ];

    return ['app' => $app, 'links' => $links];
}
