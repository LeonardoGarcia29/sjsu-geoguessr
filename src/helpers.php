<?php

function config($key, $default = null)
{
    return array_key_exists($key, $GLOBALS['APP_CONFIG']) ? $GLOBALS['APP_CONFIG'][$key] : $default;
}

/** Escape a value for HTML output. */
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function is_post()
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

function json_response(array $data, $status = 200)
{
    http_response_code($status);
    header('Content-Type: application/json');
    header('Cache-Control: no-store');
    echo json_encode($data);
    exit;
}

/* ---------- Flash messages (shown once on the next page) ---------- */

function flash($type, $message)
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes()
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

/* ---------- CSRF protection ---------- */

function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid($token)
{
    return is_string($token) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

/** For JSON endpoints: token is sent in the X-CSRF-Token header. */
function require_api_csrf()
{
    if (!csrf_valid($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
        json_response(['ok' => false, 'error' => 'Your session expired. Reload the page and try again.'], 403);
    }
}

/* ---------- Google Maps ---------- */

/**
 * Script tags that load the Google Maps JavaScript API.
 * Page scripts wait on window.googleMapsReady before using google.maps.
 */
function google_maps_scripts()
{
    $html = '<script>window.googleMapsReady = new Promise(function (resolve) { window.onGoogleMapsLoaded = resolve; });</script>';
    $key = (string) config('google_maps_key', '');
    if ($key !== '') {
        $html .= '<script async src="https://maps.googleapis.com/maps/api/js?key=' . e(urlencode($key))
            . '&amp;callback=onGoogleMapsLoaded&amp;loading=async"></script>';
    }
    return $html;
}

/* ---------- Formatting ---------- */

function format_points($n)
{
    return number_format((int) $n);
}

function format_date($datetime)
{
    return $datetime ? date('M j, Y g:i A', strtotime($datetime)) : '';
}

function now_db()
{
    return date('Y-m-d H:i:s');
}
