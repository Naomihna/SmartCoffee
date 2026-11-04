<?php
// ==========================================================
// OLD MONEY COFFEE
// ADMIN - LOGOUT
// ==========================================================

if (session_status() === PHP_SESSION_NONE) {
    session_name('SMARTCOFFEE_ADMIN');
    session_start();
}

$_SESSION = [];
session_unset();

if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"] ?? '/',
        $params["domain"] ?? '',
        $params["secure"] ?? false,
        $params["httponly"] ?? false
    );
    setcookie(session_name(), '', time() - 42000, '/');
}

session_destroy();

// Redirect ke halaman login admin
header("Location: login.php?status=logout");
exit;
