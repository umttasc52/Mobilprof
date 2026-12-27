<?php
declare(strict_types=1);

/**
 * MobilProf veritabanı bağlantısı örneği.
 *
 * Bu dosyayı sunucuda public_html'in BİR ÜST dizinindeki config/database.php
 * dosyasına kopyalayın ve gerçek bilgilerinizi girin. Bu örnek dosya
 * dağıtıma dahil edilmez; gerçek şifreleri asla depoya eklemeyin.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = getenv('MOBILPROF_DB_HOST') ?: 'localhost';
    $port = getenv('MOBILPROF_DB_PORT') ?: '3306';
    $name = getenv('MOBILPROF_DB_NAME') ?: 'mobilprof';
    $user = getenv('MOBILPROF_DB_USER') ?: 'db_user';
    $pass = getenv('MOBILPROF_DB_PASS') ?: 'db_password';

    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $name),
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    return $pdo;
}
