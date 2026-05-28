<?php
// ============================================================
// Love Sunday Registration System
// File: admin/logout.php
// Description: Logs the admin out by destroying the session.
//              Redirects to the login page after logout.
//
//              Accessed via the "Log Out" link in the navbar.
//              No HTML output — just session cleanup + redirect.
// ============================================================

// -- Start the session so we can access and destroy it --
session_start();

// -- Clear all session variables --
// This removes admin_id, admin_role, admin_full_name, etc.
$_SESSION = [];

// -- Destroy the session cookie --
// This removes the session ID from the browser.
// Without this, the session ID would linger in the browser
// even after the session data is destroyed server-side.
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),       // Cookie name (usually PHPSESSID)
        '',                   // Empty value
        time() - 42000,       // Expiry in the past (deletes the cookie)
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// -- Destroy the session on the server --
session_destroy();

// -- Redirect to the login page --
header('Location: login.php');
exit;
