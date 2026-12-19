<?php
declare(strict_types=1);

/*
 * Sunucuda bu dosyayı düzenleyin.
 * Gerçek veritabanı bilgilerini GitHub'a commit etmeyin.
 */
const DB_HOST = 'localhost';
const DB_NAME = 'BURAYA_VERITABANI_ADI';
const DB_USER = 'BURAYA_VERITABANI_KULLANICISI';
const DB_PASS = 'BURAYA_VERITABANI_SIFRESI';
const DB_CHARSET = 'utf8mb4';

function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $pdo;
}
