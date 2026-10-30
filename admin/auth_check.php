<?php

// ==========================================================
// OLD MONEY COFFEE
// ADMIN AUTHENTICATION GUARD
// ==========================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$isAdmin = false;

if (isset($_SESSION['admin_id'])) {
    $isAdmin = true;
} elseif (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
    $_SESSION['admin_id']   = $_SESSION['user_id'] ?? 1;
    $_SESSION['admin_name'] = $_SESSION['user_name'] ?? 'Admin Old Money';
    $isAdmin = true;
}

if (!$isAdmin) {
    header("Location: login.php");
    exit;
}
