<?php
// session start, "remember me" auto-login, auth + csrf helpers

function app_session_start($pdo)
{
    if (session_status() !== PHP_SESSION_NONE) {
        return;
    }
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    if (getenv('SESSION_DRIVER') === 'db') {
        require_once __DIR__ . '/session_handler.php';
        ini_set('session.gc_maxlifetime', '86400');
        session_set_save_handler(new DbSessionHandler($pdo, 86400), true);
    }
    session_start();

    if (!isset($_SESSION['user_id']) && !empty($_COOKIE['remember_token']) && is_string($_COOKIE['remember_token'])) {
        $hashed = hash('sha256', $_COOKIE['remember_token']);
        $stmt = $pdo->prepare("SELECT id, name, role FROM users WHERE remember_token = ? LIMIT 1");
        $stmt->execute([$hashed]);
        $u = $stmt->fetch();
        if ($u) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $u['id'];
            $_SESSION['name']    = $u['name'];
            $_SESSION['role']    = $u['role'];
        }
    }
}

// the remember-me cookie, with the same flags as the session cookie
function set_remember_cookie($value, $expires)
{
    setcookie('remember_token', $value, [
        'expires'  => $expires,
        'path'     => '/',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function is_logged_in()
{
    return isset($_SESSION['user_id']);
}

function is_admin()
{
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function is_member()
{
    return isset($_SESSION['role']) && $_SESSION['role'] === 'member';
}
function current_user_id()
{
    return $_SESSION['user_id'] ?? null;
}
function require_login()
{
    if (!is_logged_in())
        {
        $_SESSION['flash_error'] = 'Please log in first.';
        redirect('/login');
    }
}
function require_admin()
{
    require_login();
    if (!is_admin())
        {
        http_response_code(403);
        die('Access denied. Admins only.');
    }
}
function require_member()
{
    require_login();
    if (!is_member()) {
        http_response_code(403);
        die('Members only.');
    }
}
function csrf_token()
{
    if (empty($_SESSION['csrf_token']))
        {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
function csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}
function csrf_check()
{
    $sent = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($sent) || !hash_equals($_SESSION['csrf_token'] ?? '', $sent))
        {
        $is_api = strpos($_SERVER['REQUEST_URI'] ?? '', '/api/') !== false
               || strpos($_GET['route'] ?? '', 'api/') === 0;
        if ($is_api)
            {
            json_response(['ok' => false, 'error' => 'CSRF token mismatch.'], 403);
        }
        http_response_code(403);
        die('CSRF token mismatch. Please go back and try again.');
    }
}

// web requests get a session; command-line scripts and unit tests do not
if (PHP_SAPI !== 'cli' && isset($pdo)) {
    app_session_start($pdo);
}
