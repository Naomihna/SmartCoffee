<?php

// ==========================================================
// OLD MONEY COFFEE
// LOGOUT CUSTOMER
// ==========================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Hapus semua data di session
$_SESSION = [];
session_unset();

// Hapus session cookie agar benar-benar bersih
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"]     ?? '/',
        $params["domain"]   ?? '',
        $params["secure"]   ?? false,
        $params["httponly"] ?? false
    );
}

session_destroy();

// Redirect ke halaman login (bukan index, karena sudah logout)
header("Location: login.php?status=logout");
exit;