<?php

// ==========================================================
// OLD MONEY COFFEE
// ADMIN AUTHENTICATION GUARD
// ==========================================================

// Gunakan session terpisah khusus admin
if (session_status() === PHP_SESSION_NONE) {
    session_name('SMARTCOFFEE_ADMIN');
    session_start();
}

// Cek apakah sudah login sebagai admin (hanya dari session admin)
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}
