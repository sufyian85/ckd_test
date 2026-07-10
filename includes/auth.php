<?php
/** Session-based auth. Patients only — there is no clinician/doctor role. */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

function auth_start_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        $name = ckd_config()['app']['session_name'] ?? 'ckd_diary_session';
        session_name($name);
        session_start([
            'cookie_httponly' => true,
            'cookie_samesite' => 'Lax',
        ]);
    }
}

function current_user_id(): ?int
{
    return $_SESSION['user_id'] ?? null;
}

function is_logged_in(): bool
{
    return current_user_id() !== null;
}

function require_login(): void
{
    if (!is_logged_in()) {
        redirect(u('/login.php'));
    }
}

function current_user(): ?array
{
    $id = current_user_id();
    if ($id === null) {
        return null;
    }
    static $cache = null;
    if ($cache === null) {
        $stmt = ckd_db()->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $cache = $stmt->fetch() ?: null;
    }
    return $cache;
}

function attempt_login(string $email, string $password): bool
{
    $stmt = ckd_db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        return false;
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    return true;
}

function log_out(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}
