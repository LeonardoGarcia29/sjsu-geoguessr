<?php
// Loaded at the top of every page and API endpoint.

// Both are git-ignored; never upload config.local.php to the server.
$configFile = is_file(__DIR__ . '/config.local.php') ? __DIR__ . '/config.local.php' : __DIR__ . '/config.php';
if (!is_file($configFile)) {
    http_response_code(500);
    exit('Missing src/config.php. Copy src/config.example.php to src/config.php and fill in your settings.');
}
$GLOBALS['APP_CONFIG'] = require $configFile;

require __DIR__ . '/helpers.php';
require __DIR__ . '/db.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/game.php';

date_default_timezone_set(config('timezone', 'America/Los_Angeles'));

if (config('debug')) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}

// Last-resort error handler: log the details, show the user a generic message.
set_exception_handler(function ($ex) {
    error_log((string) $ex);
    if (!headers_sent()) {
        http_response_code(500);
    }
    $detail = config('debug') ? ' (' . $ex->getMessage() . ')' : '';
    if (defined('IS_API')) {
        if (!headers_sent()) {
            header('Content-Type: application/json');
        }
        echo json_encode(['ok' => false, 'error' => 'An unexpected server error occurred.' . $detail]);
    } else {
        echo '<h1>Something went wrong</h1><p>Please go back and try again.' . e($detail) . '</p>';
    }
});

// Session hardening. A custom name and a cookie path limited to our app folder
// keep us separate from other teams' apps on the shared host.
$appPath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
$appPath = preg_replace('#/api$#', '', $appPath) . '/';
session_name('sjsu_geoguessr');
ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => $appPath,
    'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
// Sends only our origin to other sites; OpenStreetMap's tile policy requires a Referer.
header('Referrer-Policy: strict-origin-when-cross-origin');
