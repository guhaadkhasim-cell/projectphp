<?php
/**
 * Application settings that are not secret content.
 * Database credentials live in connection.php, the connection page.
 */

if (!defined('SESSION_TIMEOUT')) {
    // Idle limit required by the brief: the session ends after 5 minutes.
    define('SESSION_TIMEOUT', 300);
}

if (!defined('REMEMBER_DAYS')) {
    define('REMEMBER_DAYS', 30);
}

if (!defined('MAX_UPLOAD_BYTES')) {
    define('MAX_UPLOAD_BYTES', 2 * 1024 * 1024);
}

date_default_timezone_set('Africa/Mogadishu');

if (!function_exists('str_contains')) {
    function str_contains(string $haystack, string $needle): bool
    {
        return $needle === '' || strpos($haystack, $needle) !== false;
    }
}

if (!function_exists('str_starts_with')) {
    function str_starts_with(string $haystack, string $needle): bool
    {
        return $needle === '' || strncmp($haystack, $needle, strlen($needle)) === 0;
    }
}

function project_root(): string
{
    return dirname(__DIR__);
}

/**
 * Web path of this project, so links work at / or in a subfolder such as /php.
 */
function base_url(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }

    $root = str_replace('\\', '/', realpath(project_root()) ?: project_root());
    $documentRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    $documentRoot = $documentRoot ? str_replace('\\', '/', $documentRoot) : '';

    if ($documentRoot !== '' && strncasecmp($root, $documentRoot, strlen($documentRoot)) === 0) {
        $base = rtrim(substr($root, strlen($documentRoot)), '/');
        return $base;
    }

    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $dashboardPos = strpos($script, '/dashboard/');
    if ($dashboardPos !== false) {
        $base = rtrim(substr($script, 0, $dashboardPos), '/');
        return $base;
    }

    $dir = rtrim(str_replace('\\', '/', dirname($script)), '/');
    $base = ($dir === '' || $dir === '/' || $dir === '.') ? '' : $dir;
    return $base;
}

function url(string $path = ''): string
{
    $path = ltrim($path, '/');
    $base = base_url();
    if ($path === '') {
        return ($base === '' ? '' : $base) . '/';
    }
    return ($base === '' ? '' : $base) . '/' . $path;
}

function asset(string $path): string
{
    return url($path);
}
