<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/http.php';

function auth_ensure_session(?bool $admin = null): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    if ($admin === null) {
        $admin = (bool)($GLOBALS['sf_is_admin_side'] ?? false);
    }
    session_name($admin ? 'superfreeapi_admin_session' : 'superfreeapi_user_session');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
        'path' => '/',
    ]);
    session_start();
}

function auth_user(): ?array
{
    auth_ensure_session();
    $id = $_SESSION['sf_user_id'] ?? null;
    if (!is_int($id) && !(is_string($id) && ctype_digit($id))) {
        return null;
    }
    $id = (int)$id;
    if ($id <= 0) {
        return null;
    }
    $row = db()->prepare('SELECT id, username, password_hash, api_key_hash, api_key_prefix, is_admin, created_at FROM users WHERE id = ? AND is_admin = 0 LIMIT 1')
        ->execute([$id])
        ->fetch();
    return $row ?: null;
}

function admin_user(): ?array
{
    auth_ensure_session();
    $id = $_SESSION['sf_admin_id'] ?? null;
    if (!is_int($id) && !(is_string($id) && ctype_digit($id))) {
        return null;
    }
    $id = (int)$id;
    if ($id <= 0) {
        return null;
    }
    $row = db()->prepare('SELECT id, username, password_hash, api_key_hash, api_key_prefix, is_admin, created_at FROM users WHERE id = ? AND is_admin = 1 LIMIT 1')
        ->execute([$id])
        ->fetch();
    return $row ?: null;
}

function admin_count(): int
{
    return (int)db()->query('SELECT COUNT(*) FROM users WHERE is_admin = 1')->fetchColumn();
}

function require_login(): array
{
    $user = auth_user();
    if ($user === null) {
        go('/login');
    }
    return $user;
}

function require_admin(): array
{
    $admin = admin_user();
    if ($admin === null) {
        go('/admin/login');
    }
    return $admin;
}

function auth_create_account(string $username, string $password, bool $isAdmin): array
{
    $username = trim($username);
    if (!preg_match('/^[a-zA-Z0-9_.-]{3,60}$/', $username)) {
        throw new RuntimeException('Kullanıcı adı 3-60 karakter olmalı; yalnızca harf, rakam, nokta, alt çizgi ve tire içerebilir.');
    }
    if (strlen($password) < 12) {
        throw new RuntimeException('Parola en az 12 karakter olmalıdır.');
    }

    $existing = db()->prepare('SELECT id FROM users WHERE username = ? LIMIT 1')
        ->execute([$username])
        ->fetch();
    if ($existing) {
        throw new RuntimeException('Bu kullanıcı adı zaten kullanılıyor.');
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    db()->prepare('INSERT INTO users (username, password_hash, is_admin, created_at) VALUES (?, ?, ?, NOW())')
        ->execute([$username, $passwordHash, $isAdmin ? 1 : 0]);

    $id = db()->lastInsertId();
    $user = db()->prepare('SELECT id, username, password_hash, api_key_hash, api_key_prefix, is_admin, created_at FROM users WHERE id = ? LIMIT 1')
        ->execute([$id])
        ->fetch();
    if (!$user) {
        throw new RuntimeException('Kayıt oluşturuldu ancak kullanıcı okunamadı.');
    }
    return $user;
}

function auth_register(string $username, string $password): array
{
    return auth_create_account($username, $password, false);
}

function auth_setup_admin(string $username, string $password): array
{
    if (admin_count() > 0) {
        throw new RuntimeException('İlk yönetici zaten oluşturulmuş.');
    }
    return auth_create_account($username, $password, true);
}

function auth_login(string $username, string $password, bool $admin = false): ?array
{
    auth_ensure_session($admin);
    // Basit kaba kuvvet (brute-force) yavaşlatması: 5 hatalı denemeden sonra giderek artan bekleme.
    $throttleKey = $admin ? 'sf_login_fail_admin' : 'sf_login_fail_user';
    $state = $_SESSION[$throttleKey] ?? ['count' => 0, 'until' => 0];
    $wait = (int)($state['until'] ?? 0) - time();
    if ($wait > 0) {
        throw new RuntimeException('Çok fazla hatalı deneme. Lütfen ' . $wait . ' saniye sonra tekrar deneyin.');
    }
    $username = trim($username);
    $role = $admin ? 1 : 0;
    $row = db()->prepare('SELECT id, username, password_hash, api_key_hash, api_key_prefix, is_admin, created_at FROM users WHERE username = ? AND is_admin = ? LIMIT 1')
        ->execute([$username, $role])
        ->fetch();
    if (!$row || !password_verify($password, (string)$row['password_hash'])) {
        $count = (int)($state['count'] ?? 0) + 1;
        $delay = $count >= 5 ? min(900, 30 * (2 ** min(5, $count - 5))) : 0;
        $_SESSION[$throttleKey] = ['count' => $count, 'until' => $delay > 0 ? time() + $delay : 0];
        return null;
    }
    session_regenerate_id(true);
    $_SESSION = [];
    $_SESSION[$admin ? 'sf_admin_id' : 'sf_user_id'] = (int)$row['id'];
    return $row;
}

function auth_logout(): void
{
    auth_ensure_session();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'] ?? '/', $params['domain'] ?? '', (bool)($params['secure'] ?? false), (bool)($params['httponly'] ?? true));
    }
    session_regenerate_id(true);
}

function auth_issue_key(int $userId): string
{
    $key = 'sfapi_' . rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    $hash = hash('sha256', $key);
    $prefix = substr($key, 0, 12);
    db()->prepare('UPDATE users SET api_key_hash = ?, api_key_prefix = ? WHERE id = ?')
        ->execute([$hash, $prefix, $userId]);
    return $key;
}

function auth_user_by_key(string $token): ?array
{
    $token = trim($token);
    if ($token === '') {
        return null;
    }
    $hash = hash('sha256', $token);
    $row = db()->prepare('SELECT id, username, password_hash, api_key_hash, api_key_prefix, is_admin, created_at FROM users WHERE api_key_hash = ? AND api_key_hash <> \'\' LIMIT 1')
        ->execute([$hash])
        ->fetch();
    return $row ?: null;
}

function csrf_token(): string
{
    auth_ensure_session();
    $token = $_SESSION['sf_csrf'] ?? '';
    if (!is_string($token) || $token === '') {
        $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $_SESSION['sf_csrf'] = $token;
    }
    return $token;
}

function check_csrf(): void
{
    auth_ensure_session();
    $sessionToken = $_SESSION['sf_csrf'] ?? '';
    $given = $_POST['csrf'] ?? ($_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    if (!is_string($sessionToken) || $sessionToken === '' || !is_string($given) || $given === '' || !hash_equals($sessionToken, $given)) {
        http_response_code(419);
        exit('Oturum doğrulaması başarısız.');
    }
}

function flash(string $message): void
{
    auth_ensure_session();
    $_SESSION['sf_flash'] = $message;
}

function flash_pop(): string
{
    auth_ensure_session();
    $msg = $_SESSION['sf_flash'] ?? '';
    unset($_SESSION['sf_flash']);
    return is_string($msg) ? $msg : '';
}
