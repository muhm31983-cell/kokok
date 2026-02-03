<?php
/**
 * Logout Page - SIAKAD SMKN 1 LEMAHABANG
 * Destroys session and redirects to login
 * 
 * @version 2.0
 */

// Load configuration
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/functions.php';

// Destroy all session data
$_SESSION = [];

// Destroy session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy session
session_destroy();

// Start new session for flash message
session_start();
setFlashMessage('success', 'Anda telah berhasil logout.');

// Redirect to login page
redirect(base_url('pages/auth/login.php'));
