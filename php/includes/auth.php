<?php
/**
 * Sessions and cookies.
 *
 * The session is the login itself. It expires after 5 idle minutes.
 * just_user and just_role are tracking cookies cleared on logout.
 * just_remember only stores the username for the "Remember me" checkbox.
 * It does not keep anyone signed in past the session limit.
 */

require_once __DIR__ . '/functions.php';

function boot_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_name('JUSTHUBSESSID');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    if (empty($_SESSION['user_id'])) {
        return;
    }

    $lastActivity = (int) ($_SESSION['last_activity'] ?? 0);
    if ($lastActivity > 0 && (time() - $lastActivity) >= SESSION_TIMEOUT) {
        expire_session();
        return;
    }

    $_SESSION['last_activity'] = time();
    set_tracking_cookies(
        (string) $_SESSION['username'],
        (string) $_SESSION['user_type']
    );
}

function set_tracking_cookies(string $username, string $role): void
{
    $options = [
        'expires' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ];
    setcookie('just_user', $username, $options);
    setcookie('just_role', $role, $options);
    $_COOKIE['just_user'] = $username;
    $_COOKIE['just_role'] = $role;
}

function clear_cookie(string $name): void
{
    setcookie($name, '', [
        'expires' => time() - 3600,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    unset($_COOKIE[$name]);
}

function destroy_session_cookie(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'] ?: '/',
            $params['domain'] ?? '',
            (bool) $params['secure'],
            (bool) $params['httponly']
        );
    }
    session_destroy();
}

function expire_session(): void
{
    destroy_session_cookie();
    clear_cookie('just_user');
    clear_cookie('just_role');

    session_start();
    flash('error', 'Your session expired after 5 minutes of inactivity. Please sign in again.');

    if (basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'login.php') {
        header('Location: ' . url('login.php?expired=1'));
        exit;
    }
}

function login_user(array $user, bool $remember): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['user_id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['full_name'] = $user['first_name'] . ' ' . $user['last_name'];
    $_SESSION['user_type'] = $user['user_type'];
    $_SESSION['profile_picture'] = $user['profile_picture'];
    $_SESSION['last_activity'] = time();
    $_SESSION['login_time'] = time();

    set_tracking_cookies($user['username'], $user['user_type']);

    if ($remember) {
        setcookie('just_remember', $user['username'], [
            'expires' => time() + (REMEMBER_DAYS * 86400),
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $_COOKIE['just_remember'] = $user['username'];
    } else {
        clear_cookie('just_remember');
    }
}

/**
 * Ends the login. Auth cookies and the session are destroyed.
 * The remember-me username cookie is kept so the login form can refill it.
 */
function logout_user(): void
{
    destroy_session_cookie();
    clear_cookie('just_user');
    clear_cookie('just_role');
    session_start();
    flash('success', 'You have logged out. The session and login cookies were cleared.');
}

function session_remaining(): int
{
    if (empty($_SESSION['user_id'])) {
        return 0;
    }
    $lastActivity = (int) ($_SESSION['last_activity'] ?? time());
    return max(0, SESSION_TIMEOUT - (time() - $lastActivity));
}

function require_login(): void
{
    static $confirmed = false;
    if ($confirmed) {
        return;
    }

    if (empty($_SESSION['user_id'])) {
        flash('error', 'Please sign in to open the dashboard.');
        redirect('login.php');
    }

    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');

    $user = find_user_by_id((int) $_SESSION['user_id']);
    if ($user === null || $user['user_status'] !== 'Active') {
        logout_user();
        flash('error', 'This account is not active. An administrator has to activate it before you can sign in.');
        redirect('login.php');
    }

    $_SESSION['username'] = $user['username'];
    $_SESSION['full_name'] = $user['first_name'] . ' ' . $user['last_name'];
    $_SESSION['user_type'] = $user['user_type'];
    $_SESSION['profile_picture'] = $user['profile_picture'];
    $confirmed = true;
}

function require_role(array $roles): void
{
    require_login();
    if (!in_array($_SESSION['user_type'] ?? '', $roles, true)) {
        flash('error', 'Your account cannot open that page.');
        redirect('dashboard/index.php');
    }
}
