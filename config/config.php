<?php
/**
 * CalMate - Global configuration
 */

// ---- Base paths / URL ------------------------------------------------
define('APP_NAME', 'CalMate');
define('BASE_PATH', dirname(__DIR__));

// Resolve the app's base URL from the actual project folder beneath the
// document root so redirects keep working when CalMate is installed in a
// sub-folder such as /CalMate.
define('BASE_URL', (function (): string {
    $docRoot = str_replace('\\', '/', rtrim($_SERVER['DOCUMENT_ROOT'] ?? '', '/'));
    $basePath = str_replace('\\', '/', rtrim(BASE_PATH, '/'));

    if ($docRoot !== '' && strpos($basePath, $docRoot) === 0) {
        $relative = substr($basePath, strlen($docRoot));
        return rtrim(str_replace('\\', '/', $relative), '/');
    }

    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $base = rtrim(dirname($scriptName), '/');
    return ($base === '' || $base === '/') ? '' : $base;
})());

// ---- Environment -------------------------------------------------------
define('APP_DEBUG', true); // set to false in production

// ---- Session hardening --------------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_strict_mode', 1);
    // ini_set('session.cookie_secure', 1); // enable when running under HTTPS
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('calmate_session');
    session_start();
}

// ---- Session timeout (in seconds) - 30 minutes idle ---------------------
define('SESSION_TIMEOUT', 1800);

// ---- Error display --------------------------------------------------
if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

date_default_timezone_set('UTC');

// ---- Autoload models & helpers ------------------------------------------
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/helpers/functions.php';
