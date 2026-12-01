<?php

const USERNAME_PATTERN = '/^[A-Za-z0-9_]{3,20}$/';
const PASSWORD_MIN_LENGTH = 8;

/** The logged-in user row, or null. Cached for the request. */
function current_user()
{
    static $loaded = false;
    static $user = null;
    if (!$loaded) {
        $loaded = true;
        if (!empty($_SESSION['user_id'])) {
            $stmt = db()->prepare('SELECT id, username, email, created_at FROM users WHERE id = ?');
            $stmt->execute([(int) $_SESSION['user_id']]);
            $user = $stmt->fetch() ?: null;
            if (!$user) {
                unset($_SESSION['user_id']);
            }
        }
    }
    return $user;
}

function login_user(array $user)
{
    session_regenerate_id(true); // prevent session fixation
    $_SESSION['user_id'] = (int) $user['id'];
    unset($_SESSION['login_failures'], $_SESSION['login_locked_until']);
}

function logout_user()
{
    $_SESSION = [];
    session_regenerate_id(true);
}

/** Page guard: redirect to login if nobody is signed in. */
function require_login()
{
    $user = current_user();
    if (!$user) {
        flash('warning', 'Please log in to continue.');
        $next = basename($_SERVER['SCRIPT_NAME']);
        if (!empty($_SERVER['QUERY_STRING'])) {
            $next .= '?' . $_SERVER['QUERY_STRING'];
        }
        redirect('login.php?next=' . urlencode($next));
    }
    return $user;
}

/** API guard: JSON 401 if nobody is signed in. */
function require_login_api()
{
    $user = current_user();
    if (!$user) {
        json_response(['ok' => false, 'error' => 'You must be logged in to play.'], 401);
    }
    return $user;
}

/** Only allow redirects back to our own pages (prevents open redirects). */
function safe_next($next)
{
    if (is_string($next) && preg_match('/^[a-z_]+\.php(\?id=\d+)?$/', $next)) {
        return $next;
    }
    return 'index.php';
}

/**
 * Validate a new password. Returns a list of error messages (empty when valid).
 */
function validate_new_password($password, $confirm)
{
    $errors = [];
    if (strlen($password) < PASSWORD_MIN_LENGTH) {
        $errors[] = 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters.';
    } elseif (strlen($password) > 72) {
        $errors[] = 'Password must be 72 characters or fewer.';
    } elseif (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        $errors[] = 'Password must contain at least one letter and one number.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }
    return $errors;
}
