<?php
// Sessions, CSRF tokens and the logged-in member: the account helpers every page shares (CORE-10, CORE-11).
// require_login() and ownership checks join this file with Log in (CORE-09, CORE-10).

require_once __DIR__ . '/db.php';   // also loads helpers.php: config(), e()

/**
 * Start the session with safe cookie settings. Safe to call more than once.
 * Must run before any HTML is sent, because the session cookie travels in the response headers.
 */
function start_session(): void
{
    if (session_status() !== PHP_SESSION_NONE) {
        return;
    }

    // Refuse session ids the server never created, so an attacker cannot hand a victim a known id (session fixation).
    ini_set('session.use_strict_mode', '1');

    session_set_cookie_params([
        'lifetime' => 0,                            // a browser-session cookie; "Remember me" (CORE-09) adds its own
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']),    // HTTPS-only on a hosted copy; XAMPP runs on plain http
        'httponly' => true,                         // JavaScript cannot read it, so an XSS bug cannot steal the session
        'samesite' => 'Lax',                        // other sites' forms cannot send it along (a second CSRF defence)
    ]);
    session_start();
}

// ── CSRF tokens ──────────────────────────────────────────────────────────────
// A random secret kept in the session and copied into every POST form. Another website can make a visitor's browser
// send a form to PlantFolio, but it cannot read our pages, so it never knows the token, and check_csrf() refuses it.

/** This session's token, made on first use. */
function csrf_token(): string
{
    start_session();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));   // 64 hex characters from a secure random source
    }
    return $_SESSION['csrf_token'];
}

/** The hidden field to print inside every <form method="post">. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Stop the request unless the POSTed token matches the session's. Call it first thing when handling a POST. */
function check_csrf(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    // hash_equals() takes the same time however many characters match, so the token cannot be guessed bit by bit.
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(403);
        exit('This form has expired. Go back, refresh the page and try again.');
    }
}

// ── The logged-in member ─────────────────────────────────────────────────────

/**
 * The logged-in member's users row (with towns.name AS location, as the mock rows call it), or null for a visitor.
 * Read once per request. The password hash and lockout columns are never selected: pages don't need them.
 */
function current_user(): ?array
{
    static $user = false;   // false = not looked up yet; null = visitor

    if ($user === false) {
        start_session();
        $user = null;
        if (!empty($_SESSION['user_id'])) {
            $stmt = db()->prepare(
                'SELECT u.id, u.username, u.full_name, u.email, u.phone, u.bio, u.town_id, t.name AS location,
                        u.km_from_town, u.avatar, u.new_plants_public, u.dashboard_reminders, u.email_reminders, u.created_at
                 FROM users u LEFT JOIN towns t ON t.id = u.town_id
                 WHERE u.id = :id'
            );
            $stmt->execute(['id' => $_SESSION['user_id']]);
            $user = $stmt->fetch() ?: null;
            if ($user === null) {
                unset($_SESSION['user_id']);   // the account was deleted: treat the browser as a visitor
            }
        }
    }

    return $user;
}

/** Log a member in after their password (or a new registration) has been checked. */
function log_in(int $user_id): void
{
    start_session();
    // A new session id at the moment of login: an id someone saw before login is worthless afterwards.
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user_id;
    unset($_SESSION['csrf_token']);   // a fresh token for the logged-in session
}

/** Log out: empty the session, delete its cookie and destroy it on the server. */
function log_out(): void
{
    start_session();
    $_SESSION = [];
    $cookie = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires'  => time() - 3600,
        'path'     => $cookie['path'],
        'secure'   => $cookie['secure'],
        'httponly' => $cookie['httponly'],
        'samesite' => $cookie['samesite'],
    ]);
    session_destroy();
}
