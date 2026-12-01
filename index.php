<?php

// ==========================================================
// OLD MONEY COFFEE
// HALAMAN UTAMA CUSTOMER
// ==========================================================

// Memanggil koneksi database
require_once "config/database.php";

// Memulai session (hanya jika belum aktif)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Mengambil status login


// Mengecek apakah user sudah login
$isLogin = isset($_SESSION['user_id']);

// Mengambil nama user dari session
$userName = $_SESSION['user_name'] ?? '';

// Ambil 3 produk populer langsung dari database agar gambar & data selalu sinkron dengan halaman Menu
$queryPopular = mysqli_query($conn, "
    SELECT p.*, c.name AS category_name,
           COALESCE(
               (SELECT ROUND(AVG(rating), 1) FROM rating_produk WHERE produk_id = p.id),
               p.rating,
               5.0
           ) AS display_rating,
           (SELECT COUNT(*) FROM rating_produk WHERE produk_id = p.id) AS review_count
    FROM products p
    LEFT JOIN categories c ON c.id = p.category_id
    ORDER BY p.id ASC
    LIMIT 3
");

// Ambil ulasan & rating terbaru dari customer untuk ditampilkan di dashboard user
$queryReviews = mysqli_query($conn, "
    SELECT r.*, u.name AS user_name, p.name AS product_name, p.image AS product_image
    FROM rating_produk r
    LEFT JOIN users u ON u.id = r.customer_id
    LEFT JOIN products p ON p.id = r.produk_id
    ORDER BY r.id DESC
    LIMIT 6
");

$reviewStatsRow = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(ROUND(AVG(rating), 1), 5.0) AS avg_rating, COUNT(*) AS total_reviews FROM rating_produk"));
$avgAllRating = $reviewStatsRow['avg_rating'] ?? 5.0;
$totalAllReviews = (int) ($reviewStatsRow['total_reviews'] ?? 0);

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <!-- Pengaturan dasar halaman -->
    <meta charset="UTF-8">

    <!-- Membuat tampilan responsive di HP -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Judul website -->
    <title>OldMoneyCoffee | Smart Multimedia Coffee Shop</title>


    <!-- ==========================================
         CSS / STYLE WEBSITE
    =========================================== -->

    <style>
/* ==================================================
   PROFILE CUSTOMER
================================================== */

.profile-wrapper {

    position: relative;

}


/* Tombol profile */

.profile-button {

    display: flex;

    align-items: center;

    gap: 8px;

    border: none;

    background: #4b2e1f;

    color: white;

    padding: 10px 16px;

    border-radius: 25px;

    cursor: pointer;

    font-size: 13px;

    font-weight: bold;

}


/* Icon */

.profile-icon {

    width: 25px;

    height: 25px;

    display: flex;

    align-items: center;

    justify-content: center;

    background: #e9c9a7;

    color: #4b2e1f;

    border-radius: 50%;

}


/* Panah */

.profile-arrow {

    font-size: 12px;

}


/* ==================================================
   PROFILE DROPDOWN
================================================== */

.profile-dropdown {

    position: absolute;

    right: 0;

    top: 52px;

    width: 230px;

    background: #fffaf4;

    border: 1px solid #eadccd;

    border-radius: 16px;

    padding: 10px;

    box-shadow:
        0 15px 35px
        rgba(65, 38, 20, 0.15);

    display: none;

    z-index: 2000;

}


/* Dropdown aktif */

.profile-dropdown.show {

    display: block;

}


/* Header profile */

.profile-header {

    display: flex;

    align-items: center;

    gap: 12px;

    padding: 12px;

    border-bottom: 1px solid #eadccd;

    margin-bottom: 7px;

}


/* Avatar */

.profile-avatar {

    width: 40px;

    height: 40px;

    border-radius: 50%;

    background: #eadccd;

    display: flex;

    align-items: center;

    justify-content: center;

    font-size: 19px;

}


/* Nama */

.profile-header strong {

    display: block;

    font-size: 13px;

    color: #4b2e1f;

}


/* Role */

.profile-header small {

    display: block;

    margin-top: 3px;

    color: #8b796c;

    font-size: 10px;

}


/* Link dropdown */

.profile-dropdown a {

    display: block;

    padding: 11px 12px;

    border-radius: 9px;

    color: #5e493b;

    text-decoration: none;

    font-size: 12px;

}


/* Hover */

.profile-dropdown a:hover {

    background: #f1e6d9;

}


/* Logout */

.profile-dropdown .logout-link {

    color: #a04b3d;

    border-top: 1px solid #eadccd;

    margin-top: 5px;

}
        /* ==========================================
           RESET
        =========================================== */

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            background: #f8f2e9;
            color: #3b2519;
        }

        a {
            text-decoration: none;
        }


        /* ==========================================
           NAVBAR
        =========================================== */

        .navbar {
            width: 100%;
            height: 78px;

            display: flex;
            align-items: center;
            justify-content: space-between;

            padding: 0 7%;

            background: #f8f2e9;

            position: sticky;
            top: 0;
            z-index: 1000;

            border-bottom: 1px solid #eadccd;
        }

        /* Logo */
        .logo {
            font-size: 24px;
            font-weight: bold;
            color: #4b2e1f;
        }

        .logo span {
            font-size: 27px;
        }

        /* Menu navigasi */
        .nav-menu {
            display: flex;
            gap: 24px;
        }

        .nav-menu a {
            color: #715b4b;
            font-size: 14px;
            font-weight: 500;

            transition: 0.3s;
        }

        .nav-menu a:hover,
        .nav-menu a.active {
            color: #a45d32;
        }

        /* Tombol login */
        .login-button {
            background: #4b2e1f;
            color: white;

            padding: 12px 24px;

            border-radius: 25px;

            font-size: 14px;
            font-weight: bold;

            transition: 0.3s;
        }

        .login-button:hover {
            background: #7b4a2d;
            transform: translateY(-2px);
        }


        /* ==========================================
           HERO SECTION
        =========================================== */

        .hero {
            min-height: 650px;

            padding: 70px 7%;

            display: flex;
            align-items: center;
            justify-content: space-between;

            gap: 60px;
        }

        /* Bagian kiri hero */
        .hero-content {
            width: 50%;
        }

        .hero-label {
            color: #a45d32;

            font-size: 13px;
            font-weight: bold;

            letter-spacing: 3px;

            margin-bottom: 18px;
        }

        .hero h1 {
            font-family: Georgia, serif;

            font-size: 68px;
            line-height: 1.05;

            color: #3b2519;

            margin-bottom: 25px;
        }

        .hero h1 span {
            color: #a45d32;
        }

        .hero-description {
            color: #756256;

            max-width: 520px;

            line-height: 1.8;

            font-size: 16px;

            margin-bottom: 35px;
        }

        /* Tombol hero */
        .hero-buttons {
            display: flex;
            gap: 15px;
        }

        .btn-primary {
            display: inline-block;

            padding: 14px 27px;

            background: #4b2e1f;
            color: white;

            border-radius: 30px;

            font-size: 14px;
            font-weight: bold;

            transition: 0.3s;
        }

        .btn-primary:hover {
            background: #7b4a2d;
            transform: translateY(-2px);
        }

        .btn-secondary {
            display: inline-block;

            padding: 14px 27px;

            border: 1px solid #8e705d;

            color: #4b2e1f;

            border-radius: 30px;

            font-size: 14px;
            font-weight: bold;

            transition: 0.3s;
        }

        .btn-secondary:hover {
            background: #eadccd;
        }


        /* ==========================================
           HERO IMAGE
        =========================================== */

        .hero-image {
            width: 45%;

            display: flex;
            justify-content: center;

            position: relative;
        }

        .coffee-image {
            width: 450px;
            height: 450px;

            border-radius: 50%;

            object-fit: cover;

            border: 12px solid #eadccd;

            box-shadow: 0 25px 50px rgba(72, 42, 25, 0.18);
        }

        /* Kartu rating */
        .rating-card {
            position: absolute;

            bottom: 35px;
            left: 20px;

            background: white;

            padding: 15px 20px;

            border-radius: 15px;

            box-shadow: 0 10px 30px rgba(60, 35, 20, 0.15);

            display: flex;
            align-items: center;

            gap: 10px;
        }

        .rating-star {
            font-size: 25px;
        }

        .rating-card strong {
            display: block;
            font-size: 15px;
        }

        .rating-card small {
            color: #8b796c;
            font-size: 11px;
        }


        /* ==========================================
           FEATURE SECTION
        =========================================== */

        .features {
            padding: 35px 7%;

            display: grid;
            grid-template-columns: repeat(3, 1fr);

            gap: 20px;
        }

        .feature-card {
            background: #fffaf4;

            padding: 25px;

            border-radius: 18px;

            display: flex;
            align-items: center;

            gap: 18px;

            border: 1px solid #eadccd;

            transition: 0.3s;
        }

        .feature-card:hover {
            transform: translateY(-5px);

            box-shadow: 0 15px 30px rgba(65, 38, 20, 0.08);
        }

        .feature-icon {
            width: 55px;
            height: 55px;

            display: flex;
            align-items: center;
            justify-content: center;

            background: #eadccd;

            border-radius: 15px;

            font-size: 25px;

            flex-shrink: 0;
        }

        .feature-card h3 {
            font-size: 16px;

            margin-bottom: 7px;
        }

        .feature-card p {
            font-size: 12px;

            color: #806f63;

            line-height: 1.5;
        }


        /* ==========================================
           POPULAR MENU
        =========================================== */

        .popular {
            padding: 100px 7%;
        }

        .section-heading {
            display: flex;
            justify-content: space-between;
            align-items: end;

            margin-bottom: 40px;
        }

        .section-label {
            color: #a45d32;

            font-size: 12px;
            font-weight: bold;

            letter-spacing: 3px;

            margin-bottom: 10px;
        }

        .section-heading h2 {
            font-family: Georgia, serif;

            font-size: 42px;
        }

        .section-heading h2 span {
            color: #a45d32;
        }

        .see-menu {
            color: #a45d32;

            font-size: 14px;
            font-weight: bold;
        }


        /* ==========================================
           PRODUCT GRID
        =========================================== */

        .product-grid {
            display: grid;

            grid-template-columns: repeat(3, 1fr);

            gap: 25px;
        }

        .product-card {
            background: #fffaf4;

            border-radius: 20px;

            overflow: hidden;

            border: 1px solid #eadccd;

            transition: 0.3s;
        }

        .product-card:hover {
            transform: translateY(-7px);

            box-shadow: 0 20px 35px rgba(65, 38, 20, 0.12);
        }

        .product-image {
            height: 250px;

            overflow: hidden;
        }

        .product-image img {
            width: 100%;
            height: 100%;

            object-fit: cover;

            transition: 0.4s;
        }

        .product-card:hover .product-image img {
            transform: scale(1.06);
        }

        .product-info {
            padding: 23px;
        }

        .product-category {
            color: #a45d32;

            font-size: 10px;

            font-weight: bold;

            letter-spacing: 2px;

            margin-bottom: 8px;
        }

        .product-info h3 {
            font-family: Georgia, serif;

            font-size: 23px;

            margin-bottom: 8px;
        }

        .product-info p {
            color: #806f63;

            font-size: 13px;

            line-height: 1.6;

            margin-bottom: 20px;
        }

        .product-bottom {
            display: flex;

            justify-content: space-between;

            align-items: center;
        }

        .product-price {
            color: #4b2e1f;

            font-size: 17px;

            font-weight: bold;
        }

        .add-button {
            width: 35px;
            height: 35px;

            border: none;

            background: #4b2e1f;

            color: white;

            border-radius: 50%;

            font-size: 20px;

            cursor: pointer;
        }


        /* ==========================================
           AI RECOMMENDATION
        =========================================== */

        .ai-section {
            margin: 20px 7% 100px;

            padding: 60px;

            background: #4b2e1f;

            border-radius: 25px;

            color: white;

            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 40px;
        }

        .ai-content {
            max-width: 650px;
        }

        .ai-label {
            color: #e9c9a7;

            font-size: 12px;

            letter-spacing: 3px;

            font-weight: bold;

            margin-bottom: 15px;
        }

        .ai-section h2 {
            font-family: Georgia, serif;

            font-size: 42px;

            margin-bottom: 18px;
        }

        .ai-section h2 span {
            color: #e9c9a7;
        }

        .ai-section p {
            color: #dfd1c7;

            line-height: 1.8;

            font-size: 14px;

            margin-bottom: 25px;
        }

        .ai-button {
            display: inline-block;

            padding: 13px 25px;

            background: #e9c9a7;

            color: #4b2e1f;

            border-radius: 25px;

            font-weight: bold;

            font-size: 13px;
        }

        .ai-icon {
            width: 130px;
            height: 130px;

            border-radius: 50%;

            background: rgba(255,255,255,0.1);

            display: flex;

            align-items: center;
            justify-content: center;

            font-size: 60px;
        }


        /* ==========================================
           ABOUT SECTION
        =========================================== */

        .about {
            padding: 50px 7% 100px;

            display: grid;

            grid-template-columns: 1fr 1fr;

            gap: 70px;

            align-items: center;
        }

        .about-image img {
            width: 100%;

            height: 420px;

            object-fit: cover;

            border-radius: 25px;
        }

        .about-content h2 {
            font-family: Georgia, serif;

            font-size: 45px;

            line-height: 1.2;

            margin-bottom: 25px;
        }

        .about-content h2 span {
            color: #a45d32;
        }

        .about-content p:last-child {
            color: #756256;

            line-height: 1.9;

            font-size: 15px;
        }


        /* ==========================================
           FOOTER
        =========================================== */

        footer {
            background: #2d1c13;

            color: white;

            padding: 45px 7%;

            text-align: center;
        }

        .footer-logo {
            font-size: 23px;

            font-weight: bold;

            margin-bottom: 10px;
        }

        footer p {
            color: #c8b9ae;

            font-size: 13px;

            margin-bottom: 10px;
        }

        .copyright {
            margin-top: 20px;

            font-size: 11px;
        }


        /* ==========================================
           RESPONSIVE / MOBILE
        =========================================== */

        @media (max-width: 900px) {

            .nav-menu {
                display: none;
            }

            .hero {
                flex-direction: column;

                text-align: center;
            }

            .hero-content,
            .hero-image {
                width: 100%;
            }

            .hero h1 {
                font-size: 48px;
            }

            .hero-buttons {
                justify-content: center;
            }

            .coffee-image {
                width: 350px;
                height: 350px;
            }

            .features {
                grid-template-columns: 1fr;
            }

            .product-grid {
                grid-template-columns: 1fr;
            }

            .ai-section {
                flex-direction: column;

                text-align: center;

                padding: 40px 25px;
            }

            .about {
                grid-template-columns: 1fr;
            }

        }

        /* ==========================================
           TEAM SECTION (CLASSY & ANIMATED)
        =========================================== */
        .team-section {
            padding: 80px 7% 90px;
            background: linear-gradient(180deg, #f8f2e9 0%, #f2e6d8 100%);
            border-top: 1px solid #eadccd;
            scroll-margin-top: 85px;
        }
        .team-header {
            text-align: center;
            margin-bottom: 46px;
        }
        .team-eyebrow {
            color: #a45d32;
            font-size: 11.5px;
            font-weight: 700;
            letter-spacing: 2.5px;
            text-transform: uppercase;
            margin-bottom: 10px;
        }
        .team-title {
            font-family: Georgia, serif;
            font-size: 36px;
            color: #23160e;
            margin-bottom: 10px;
        }
        .team-title span {
            color: #a45d32;
            font-style: italic;
        }
        .team-subtitle {
            color: #7d6b5e;
            font-size: 13.5px;
            max-width: 540px;
            margin: 0 auto;
            line-height: 1.6;
        }
        .team-grid {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 24px;
            max-width: 1200px;
            margin: 0 auto;
        }
        @keyframes teamFadeUp {
            from {
                opacity: 0;
                transform: translateY(22px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .team-card {
            flex: 0 1 215px;
            background: #fffaf4;
            border: 1px solid #e6d6c4;
            border-radius: 22px;
            padding: 30px 20px 26px;
            text-align: center;
            box-shadow: 0 10px 28px rgba(65, 38, 20, 0.05);
            transition: transform 0.35s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.35s ease, border-color 0.35s ease;
            opacity: 0;
            animation: teamFadeUp 0.65s ease forwards;
            position: relative;
            overflow: hidden;
        }
        .team-card::before {
            content: "";
            position: absolute;
            top: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 0;
            height: 3px;
            background: linear-gradient(90deg, #a45d32, #d4a373);
            transition: width 0.35s ease;
            border-radius: 0 0 4px 4px;
        }
        .team-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 18px 38px rgba(65, 38, 20, 0.12);
            border-color: #c89b6e;
        }
        .team-card:hover::before {
            width: 65%;
        }
        .team-avatar-wrap {
            width: 104px;
            height: 104px;
            margin: 0 auto 18px;
            border-radius: 50%;
            padding: 4px;
            background: linear-gradient(135deg, #d4a373, #4b2e1f);
            transition: transform 0.35s ease;
        }
        .team-card:hover .team-avatar-wrap {
            transform: scale(1.06);
        }
        .team-avatar-wrap img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
            display: block;
            background: #f1e6d9;
            border: 2px solid #fffaf4;
        }
        .team-name {
            font-family: Georgia, serif;
            font-size: 16px;
            color: #23160e;
            margin-bottom: 10px;
            letter-spacing: 0.2px;
        }
        .team-divider {
            width: 32px;
            height: 2px;
            background: #d8c0a8;
            margin: 0 auto 10px;
            transition: width 0.3s ease, background 0.3s ease;
        }
        .team-card:hover .team-divider {
            width: 52px;
            background: #a45d32;
        }
        .team-role {
            font-size: 12px;
            color: #7a6658;
            line-height: 1.55;
            margin: 0;
        }

        /* ==========================================
           REVIEWS SECTION (CLASSY & INTERACTIVE)
        =========================================== */
        .reviews-section {
            padding: 80px 7% 85px;
            background: linear-gradient(180deg, #fffaf4 0%, #f8f2e9 100%);
            border-top: 1px solid #eadccd;
            border-bottom: 1px solid #eadccd;
            scroll-margin-top: 75px;
        }
        .review-summary-bar {
            display: inline-flex;
            align-items: center;
            gap: 14px;
            background: white;
            border: 1px solid #e6d5c3;
            padding: 10px 24px;
            border-radius: 40px;
            box-shadow: 0 6px 20px rgba(65,38,20,0.05);
            margin-bottom: 22px;
            flex-wrap: wrap;
            justify-content: center;
        }
        .review-filter-bar {
            display: flex;
            justify-content: center;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 36px;
        }
        .rev-filter-btn {
            background: white;
            border: 1px solid #ddcdbd;
            color: #5e493b;
            padding: 8px 18px;
            border-radius: 25px;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.25s ease;
        }
        .rev-filter-btn:hover, .rev-filter-btn.active {
            background: #4b2e1f;
            color: #fffaf4;
            border-color: #4b2e1f;
            transform: translateY(-2px);
            box-shadow: 0 6px 14px rgba(75,46,31,0.16);
        }
        .reviews-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(310px, 1fr));
            gap: 24px;
            max-width: 1180px;
            margin: 0 auto;
        }
        .review-card {
            background: white;
            border: 1px solid #eadccd;
            border-radius: 22px;
            padding: 26px;
            box-shadow: 0 8px 24px rgba(75, 46, 31, 0.04);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
            transition: transform 0.35s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.35s ease, border-color 0.35s ease;
        }
        .review-card::after {
            content: "”";
            position: absolute;
            top: 12px;
            right: 22px;
            font-family: Georgia, serif;
            font-size: 72px;
            line-height: 1;
            color: rgba(164, 93, 50, 0.08);
            pointer-events: none;
        }
        .review-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 16px 34px rgba(75, 46, 31, 0.1);
            border-color: #c89b6e;
        }
        .review-quote {
            color: #4b382a;
            font-size: 13.8px;
            line-height: 1.7;
            font-style: italic;
            margin-bottom: 20px;
            background: #fdf9f4;
            padding: 14px 16px;
            border-radius: 14px;
            border-left: 3px solid #d4a373;
            position: relative;
            z-index: 1;
        }

    </style>

</head>

<script>

// ==========================================================
// DROPDOWN PROFILE
// ==========================================================

function toggleProfile() {

    const dropdown =
        document.getElementById("profileDropdown");

    dropdown.classList.toggle("show");

}


// ==========================================================
// MENUTUP DROPDOWN JIKA KLIK DI LUAR
// ==========================================================

document.addEventListener("click", function(event) {

    const profile =
        document.querySelector(".profile-wrapper");

    const dropdown =
        document.getElementById("profileDropdown");

    if (
        profile &&
        dropdown &&
        !profile.contains(event.target)
    ) {

        dropdown.classList.remove("show");

    }

});


// ==========================================================
// TAMBAH PRODUK KE KERANJANG
// ==========================================================

function filterHomeReviews(star, btn) {
    document.querySelectorAll('.rev-filter-btn').forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');
    document.querySelectorAll('#homeReviewsGrid .review-card').forEach(card => {
        const r = parseInt(card.getAttribute('data-rating'));
        if (star === 'all') {
            card.style.display = 'flex';
        } else if (star === 3) {
            card.style.display = (r <= 3) ? 'flex' : 'none';
        } else {
            card.style.display = (r === star) ? 'flex' : 'none';
        }
    });
}

function addToCart(productId) {

    <?php if (!$isLogin): ?>

        alert("Silakan login terlebih dahulu.");

        window.location.href = "login.php";

        return;

    <?php endif; ?>

    window.location.href =
        "user/keranjang.php?action=add&id=" + productId;

}

</script>
<body>


    <!-- ==========================================
         NAVBAR
    =========================================== -->

    <header class="navbar">

        <!-- Logo -->
        <a href="index.php" class="logo">
            ☕ OldMoneyCoffee
        </a>

        <!-- Navigasi -->
        <nav class="nav-menu">

            <a href="index.php" class="active">
                Home
            </a>

            <a href="user/menu.php">
                Menu
            </a>

            <a href="user/keranjang.php">
                Keranjang
            </a>

            <a href="#rating">
                Rating ⭐
            </a>

            <a href="user/ai-barista.php">
                AI Barista ✨
            </a>

            <a href="#about">
                About
            </a>

            <a href="#contact">
                Contact
            </a>

        </nav>

    
        <!-- ==================================================
     LOGIN / PROFILE CUSTOMER
================================================== -->

<?php if ($isLogin): ?>

    <!-- Jika sudah login -->
    <div class="profile-wrapper">

        <button
            class="profile-button"
            onclick="toggleProfile()"
        >

            <!-- Icon user -->
            <span class="profile-icon">
                👤
            </span>

            <!-- Nama user -->
            <span>
                <?php
                echo htmlspecialchars($userName);
                ?>
            </span>

            <!-- Panah -->
            <span class="profile-arrow">
                ▾
            </span>

        </button>


        <!-- Dropdown profile -->

        <div
            class="profile-dropdown"
            id="profileDropdown"
        >

            <div class="profile-header">

                <div class="profile-avatar">
                    👤
                </div>

                <div>

                    <strong>
                        <?php
                        echo htmlspecialchars($userName);
                        ?>
                    </strong>

                    <small>
                        Customer
                    </small>

                </div>

            </div>


            <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
                <a href="admin/index.php" style="color: #a45d32; font-weight: bold;">
                    📊 Dashboard Admin
                </a>
            <?php endif; ?>

            <a href="user/profil.php">
                👤 Profil Saya
            </a>

            <a href="#rating">
                ⭐ Rating & Ulasan
            </a>


            <a href="user/pesanan.php">
                🛒 Pesanan Saya
            </a>


            <a
                href="logout.php"
                class="logout-link"
            >
                ↪ Logout
            </a>

        </div>

    </div>

<?php else: ?>

    <!-- Jika belum login -->

    <a
        href="login.php"
        class="login-button"
    >

        Login

    </a>

<?php endif; ?>

    </header>



    <!-- ==========================================
         HERO SECTION
    =========================================== -->

    <section class="hero">

        <!-- Teks hero -->
        <div class="hero-content">

            <p class="hero-label">
                WELCOME TO OLD MONEY COFFEE
            </p>

            <h1>
                Your Daily
                <span>Coffee Moment.</span>
            </h1>

            <p class="hero-description">

                Temukan berbagai pilihan kopi favoritmu
                dengan pengalaman coffee shop yang lebih
                modern, interaktif, dan personal.

            </p>


            <!-- Tombol -->
            <div class="hero-buttons">

                <a href="user/menu.php" class="btn-primary">
                    Jelajahi Menu
                </a>

                <a href="#about" class="btn-secondary">
                    Tentang Kami
                </a>

            </div>

        </div>


        <!-- Foto kopi -->
        <div class="hero-image">

            <img
                class="coffee-image"
                src="https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?auto=format&fit=crop&w=900&q=80"
                alt="Coffee SmartCoffee"
            >

            <!-- Rating -->
            <div class="rating-card">

                <span class="rating-star">
                    ⭐
                </span>

                <div>

                    <strong>
                        4.8 / 5
                    </strong>

                    <small>
                        Customer Rating
                    </small>

                </div>

            </div>

        </div>

    </section>



    <!-- ==========================================
         FITUR SMARTCOFFEE
    =========================================== -->

    <section class="features">


        <!-- Fitur 1 -->
        <div class="feature-card">

            <div class="feature-icon">
                ☕
            </div>

            <div>

                <h3>
                    Premium Coffee
                </h3>

                <p>
                    Pilihan kopi dengan kualitas
                    dan rasa terbaik.
                </p>

            </div>

        </div>


        <!-- Fitur 2 -->
        <div class="feature-card">

            <div class="feature-icon">
                ✨
            </div>

            <div>

                <h3>
                    Fresh Everyday
                </h3>

                <p>
                    Produk dibuat fresh untuk
                    menjaga kualitas rasa.
                </p>

            </div>

        </div>


        <!-- Fitur 3 -->
        <div class="feature-card">

            <div class="feature-icon">
                🤖
            </div>

            <div>

                <h3>
                    Smart Recommendation
                </h3>

                <p>
                    Sistem memberikan rekomendasi
                    berdasarkan aktivitas pengguna.
                </p>

            </div>

        </div>

    </section>



    <!-- ==========================================
         POPULAR MENU
    =========================================== -->

    <section class="popular">

        <!-- Judul -->
        <div class="section-heading">

            <div>

                <p class="section-label">
                    OUR MENU
                </p>

                <h2>
                    Popular
                    <span>Choices</span>
                </h2>

            </div>

            <a href="user/menu.php" class="see-menu">
                Lihat Semua →
            </a>

        </div>


        <!-- Produk Populer dari Database (Selalu Sinkron dengan Menu) -->
        <div class="product-grid">

            <?php if ($queryPopular && mysqli_num_rows($queryPopular) > 0): ?>
                <?php while ($prod = mysqli_fetch_assoc($queryPopular)): ?>
                    <div class="product-card">

                        <div class="product-image">
                            <img
                                src="<?= htmlspecialchars(!empty($prod['image']) ? $prod['image'] : 'https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?auto=format&fit=crop&w=700&q=80') ?>"
                                alt="<?= htmlspecialchars($prod['name']) ?>"
                            >
                        </div>

                        <div class="product-info">

                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                                <span class="product-category" style="margin-bottom: 0;">
                                    <?= htmlspecialchars($prod['category_name'] ?? 'COFFEE') ?>
                                </span>
                                <span style="display: inline-flex; align-items: center; gap: 4px; font-size: 12px; font-weight: bold; color: #b4691e; background: #fff4e6; border: 1px solid #fae1c5; padding: 2px 8px; border-radius: 12px;">
                                    ⭐ <?= number_format((float) ($prod['display_rating'] > 0 ? $prod['display_rating'] : 5.0), 1) ?>
                                    <?php if (!empty($prod['review_count']) && $prod['review_count'] > 0): ?>
                                        <span style="font-size: 10px; color: #8c6d53; font-weight: normal;">(<?= $prod['review_count'] ?>)</span>
                                    <?php endif; ?>
                                </span>
                            </div>

                            <h3>
                                <?= htmlspecialchars($prod['name']) ?>
                            </h3>

                            <p>
                                <?= htmlspecialchars($prod['description'] ?? 'Espresso dengan susu dan foam yang creamy.') ?>
                            </p>

                            <div class="product-bottom">
                                <span class="product-price">
                                    Rp<?= number_format($prod['price'], 0, ',', '.') ?>
                                </span>

                                <button
                                    type="button"
                                    class="add-button"
                                    onclick="addToCart(<?= (int) $prod['id'] ?>)"
                                >
                                    +
                                </button>
                            </div>

                        </div>

                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p style="grid-column: 1 / -1; text-align: center; color: #806f63;">Belum ada menu populer.</p>
            <?php endif; ?>

        </div>

    </section>

    <!-- ==========================================
         HASIL RATING & ULASAN PELANGGAN
    =========================================== -->
    <section class="reviews-section" id="rating">

        <div class="section-heading" style="text-align: center; margin-bottom: 22px;">
            <p class="section-label" style="color: #a45d32; font-size: 11px; font-weight: bold; letter-spacing: 3px; margin-bottom: 8px;">
                CUSTOMER EXPERIENCES
            </p>
            <h2 style="font-family: Georgia, serif; font-size: 38px; color: #3b2519; margin-bottom: 10px;">
                Hasil Rating & Ulasan <span>Pelanggan ⭐</span>
            </h2>
            <p style="color: #806f63; font-size: 14.5px; max-width: 580px; margin: 0 auto 20px; line-height: 1.6;">
                Cita rasa kopi terbaik dan pengalaman nyata yang dirasakan oleh pelanggan setia Old Money Coffee.
            </p>

            <div class="review-summary-bar">
                <span style="font-size: 17px; color: #e8a930; font-weight: bold;">⭐ <?= number_format((float)$avgAllRating, 1) ?> / 5.0</span>
                <span style="color: #806f63; font-size: 13px;">Dari <?= $totalAllReviews ?> Ulasan Terverifikasi</span>
                <a href="user/rating.php" style="color: #a45d32; font-size: 12.5px; font-weight: bold; text-decoration: none; padding-left: 12px; border-left: 1px solid #ebdcd0;">
                    Lihat Semua Ulasan →
                </a>
            </div>
        </div>

        <!-- Filter Bintang Interaktif -->
        <div class="review-filter-bar">
            <button type="button" class="rev-filter-btn active" onclick="filterHomeReviews('all', this)">Semua Ulasan</button>
            <button type="button" class="rev-filter-btn" onclick="filterHomeReviews(5, this)">★★★★★ (5)</button>
            <button type="button" class="rev-filter-btn" onclick="filterHomeReviews(4, this)">★★★★☆ (4)</button>
            <button type="button" class="rev-filter-btn" onclick="filterHomeReviews(3, this)">★★★☆☆ (≤3)</button>
        </div>

        <div class="reviews-grid" id="homeReviewsGrid">
            <?php if ($queryReviews && mysqli_num_rows($queryReviews) > 0): ?>
                <?php while ($rev = mysqli_fetch_assoc($queryReviews)):
                    $rScore = (int) $rev['rating'];
                ?>
                    <div class="review-card" data-rating="<?= $rScore ?>">
                        <div>
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 16px;">
                                <div style="display: flex; align-items: center; gap: 12px;">
                                    <div style="width: 46px; height: 46px; border-radius: 50%; background: linear-gradient(135deg, #4b2e1f, #a45d32); color: #fffaf4; display: flex; align-items: center; justify-content: center; font-family: Georgia, serif; font-weight: bold; font-size: 18px; flex-shrink: 0; box-shadow: 0 4px 10px rgba(75,46,31,0.2);">
                                        <?= strtoupper(substr($rev['user_name'] ?? 'P', 0, 1)) ?>
                                    </div>
                                    <div>
                                        <div style="font-weight: bold; font-size: 15px; color: #23160e;">
                                            <?= htmlspecialchars($rev['user_name'] ?? 'Customer') ?>
                                        </div>
                                        <div style="font-size: 11px; color: #2e7d32; font-weight: 600; margin-top: 2px;">
                                            ✓ Verified Buyer
                                        </div>
                                    </div>
                                </div>

                                <div style="background: #fff7e6; border: 1px solid #f5dfa6; padding: 4px 10px; border-radius: 14px; color: #d48806; font-size: 13.5px; font-weight: bold; letter-spacing: 1px;">
                                    <?= str_repeat('★', $rScore) . str_repeat('☆', 5 - $rScore) ?>
                                </div>
                            </div>

                            <p class="review-quote">
                                "<?= htmlspecialchars($rev['ulasan'] ?: 'Memberikan rating ' . $rev['rating'] . ' bintang untuk menu ini.') ?>"
                            </p>
                        </div>

                        <div style="padding-top: 14px; border-top: 1px solid #f2e8dc; display: flex; align-items: center; justify-content: space-between; font-size: 12px;">
                            <span style="font-weight: bold; color: #a45d32; display: inline-flex; align-items: center; gap: 8px;">
                                <?php if (!empty($rev['product_image'])): ?>
                                    <img src="<?= htmlspecialchars($rev['product_image']) ?>" alt="<?= htmlspecialchars($rev['product_name']) ?>" style="width: 28px; height: 28px; border-radius: 7px; object-fit: cover; border: 1px solid #eadccd;">
                                <?php endif; ?>
                                <span>☕ <?= htmlspecialchars($rev['product_name'] ?? 'Menu Kopi') ?></span>
                            </span>
                            <span style="color: #9b8a7d;">
                                <?= !empty($rev['created_at']) ? date('d M Y', strtotime($rev['created_at'])) : 'Baru saja' ?>
                            </span>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="grid-column: 1 / -1; text-align: center; padding: 40px; background: white; border: 1px dashed #dfd0c3; border-radius: 16px; color: #806f63;">
                    ☕ Belum ada ulasan yang masuk. Jadilah yang pertama memberikan rating setelah memesan!
                </div>
            <?php endif; ?>
        </div>

        <div style="text-align: center; margin-top: 40px;">
            <a href="user/rating.php" style="display: inline-block; background: #4b2e1f; color: white; padding: 13px 32px; border-radius: 25px; text-decoration: none; font-weight: bold; font-size: 13.5px; transition: 0.25s; box-shadow: 0 6px 18px rgba(75,46,31,0.2);"
               onmouseover="this.style.background='#a45d32'; this.style.transform='translateY(-2px)';"
               onmouseout="this.style.background='#4b2e1f'; this.style.transform='translateY(0)';">
                ⭐ Buka Halaman Rating & Ulasan Lengkap →
            </a>
        </div>

    </section>

    <!-- ==========================================
         AI RECOMMENDATION
    =========================================== -->

    <section class="ai-section">

        <div class="ai-content">

            <p class="ai-label">
                SMART FEATURE
            </p>

            <h2>
                Recommendation
                <span>For You 🤎</span>
            </h2>

            <p>

                SmartCoffee menggunakan data aktivitas
                pengguna seperti produk yang dilihat,
                produk favorit, rating, dan riwayat
                pembelian untuk memberikan rekomendasi
                menu yang sesuai dengan preferensi pengguna.

            </p>

           <a
    href="user/ai-barista.php"
    class="ai-button"
>
    Chat dengan AI Barista 🤖
</a>

        </div>


        <!-- Icon AI -->
        <div class="ai-icon">
            🤖
        </div>

    </section>



    <!-- ==========================================
         ABOUT
    =========================================== -->

    <section class="about" id="about">


        <!-- Foto coffee shop -->
        <div class="about-image">

            <img
                src="https://images.unsplash.com/photo-1445116572660-236099ec97a0?auto=format&fit=crop&w=1000&q=80"
                alt="SmartCoffee Shop"
            >

        </div>


        <!-- Deskripsi -->
        <div class="about-content">

            <p class="section-label">
                ABOUT SMARTCOFFEE
            </p>

            <h2>
                More Than Just
                <span>A Cup of Coffee.</span>
            </h2>

            <p>

                SmartCoffee merupakan aplikasi multimedia
                untuk UMKM coffee shop yang menggabungkan
                katalog produk, gambar, video, interaksi
                pengguna, serta sistem rekomendasi berbasis
                data.

            </p>

                    </div>

    </section>

    <!-- TIM PENGEMBANG -->
    <section class="team-section" id="team">
        <div class="team-header">
            <p class="team-eyebrow">MEET THE CREATORS</p>
            <h2 class="team-title">Tim <span>Pengembang</span></h2>
            <p class="team-subtitle">Kolaborasi di balik perancangan sistem, antarmuka, analitik data, dan kecerdasan buatan OldMoneyCoffee.</p>
        </div>
        <?php
        $teamMembers = [
            ['name' => 'Hana Joma Naomi', 'role' => 'Full-Stack & AI Integration', 'photo' => 'assets/images/team/hana.jpg'],
            ['name' => 'Pinkan Mahira', 'role' => 'UI/UX Designer & Frontend Developer', 'photo' => 'assets/images/team/pinkan.jpg'],
            ['name' => 'Siti Nur Salwa', 'role' => 'Data Science & Analytics', 'photo' => 'assets/images/team/salwa.jpg'],
            ['name' => 'Muhammad Hasbi', 'role' => 'Backend & Database Engineer', 'photo' => 'assets/images/team/hasbi.jpg'],
            ['name' => 'Fikih Hidayatullah', 'role' => 'Quality Assurance & Documentation', 'photo' => 'assets/images/team/fikih.jpg'],
        ];
        ?>
        <div class="team-grid">
            <?php foreach ($teamMembers as $idx => $tm): ?>
                <div class="team-card" style="animation-delay: <?= number_format($idx * 0.1, 1); ?>s;">
                    <div class="team-avatar-wrap">
                        <img src="<?= htmlspecialchars($tm['photo']); ?>" alt="<?= htmlspecialchars($tm['name']); ?>" onerror="this.onerror=null; this.src='https://ui-avatars.com/api/?name=' + encodeURIComponent('<?= $tm['name']; ?>') + '&background=4b2e1f&color=e9c9a7&size=200';">
                    </div>
                    <h3 class="team-name"><?= htmlspecialchars($tm['name']); ?></h3>
                    <div class="team-divider"></div>
                    <p class="team-role"><?= htmlspecialchars($tm['role']); ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- ==========================================
         FOOTER
    =========================================== -->

    <footer id="contact" style="background: #23160e; color: white; padding: 60px 7% 40px; text-align: center; border-top: 1px solid #3d2719; scroll-margin-top: 60px;">

        <div style="max-width: 850px; margin: 0 auto;">
            <!-- Brand -->
            <div class="footer-logo" style="font-family: Georgia, serif; font-size: 26px; font-weight: bold; margin-bottom: 8px; color: #fffaf4;">
                ☕ Old Money Coffee
            </div>
            <p style="color: #bfa99b; font-size: 14px; margin-bottom: 30px;">
                Smart Multimedia Coffee Shop — Premium Taste, Classy Atmosphere
            </p>

            <!-- Contact Cards -->
            <div style="display: flex; justify-content: center; align-items: center; gap: 18px; flex-wrap: wrap; margin-bottom: 35px;">
                
                <!-- Instagram -->
                <div style="display: inline-flex; align-items: center; gap: 10px; background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.12); padding: 12px 22px; border-radius: 30px; color: #fffaf4; font-size: 13.5px; cursor: default;">
                    <span style="font-size: 18px;">📸</span>
                    <div style="text-align: left;">
                        <span style="display: block; font-size: 10px; color: #a08c7e; text-transform: uppercase; letter-spacing: 1px;">Instagram</span>
                        <strong>@oldmoneycoffee</strong>
                    </div>
                </div>

                <!-- Telepon / WhatsApp -->
                <a href="tel:+6281234567890" 
                   style="display: inline-flex; align-items: center; gap: 10px; background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.12); padding: 12px 22px; border-radius: 30px; color: #fffaf4; text-decoration: none; font-size: 13.5px; transition: 0.3s;"
                   onmouseover="this.style.background='rgba(233,201,167,0.15)'; this.style.borderColor='#e9c9a7';"
                   onmouseout="this.style.background='rgba(255,255,255,0.06)'; this.style.borderColor='rgba(255,255,255,0.12)';">
                    <span style="font-size: 18px;">📞</span>
                    <div style="text-align: left;">
                        <span style="display: block; font-size: 10px; color: #a08c7e; text-transform: uppercase; letter-spacing: 1px;">Telepon / WA</span>
                        <strong>+62 812-3456-7890</strong>
                    </div>
                </a>

                <!-- Email Dummy -->
                <a href="mailto:contact@oldmoneycoffee.com" 
                   style="display: inline-flex; align-items: center; gap: 10px; background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.12); padding: 12px 22px; border-radius: 30px; color: #fffaf4; text-decoration: none; font-size: 13.5px; transition: 0.3s;"
                   onmouseover="this.style.background='rgba(233,201,167,0.15)'; this.style.borderColor='#e9c9a7';"
                   onmouseout="this.style.background='rgba(255,255,255,0.06)'; this.style.borderColor='rgba(255,255,255,0.12)';">
                    <span style="font-size: 18px;">✉️</span>
                    <div style="text-align: left;">
                        <span style="display: block; font-size: 10px; color: #a08c7e; text-transform: uppercase; letter-spacing: 1px;">Email Resmi</span>
                        <strong>contact@oldmoneycoffee.com</strong>
                    </div>
                </a>

            </div>

            <!-- Info Tambahan -->
            <div style="color: #9f8c7f; font-size: 12.5px; margin-bottom: 25px; line-height: 1.6;">
                📍 Jl. Old Money Heritage No. 10, Jakarta Selatan &nbsp;|&nbsp; ⏰ Buka Setiap Hari: 08.00 - 22.00 WIB
            </div>

            <div style="border-top: 1px solid rgba(255,255,255,0.08); padding-top: 20px;">
                <p class="copyright" style="color: #796659; font-size: 11.5px; margin: 0;">
                    © 2026 OldMoneyCoffee. All Rights Reserved.
                </p>
            </div>
        </div>

    </footer>

<script>

function filterHomeReviews(star, btn) {
    document.querySelectorAll('.rev-filter-btn').forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');
    document.querySelectorAll('#homeReviewsGrid .review-card').forEach(card => {
        const r = parseInt(card.getAttribute('data-rating'));
        if (star === 'all') {
            card.style.display = 'flex';
        } else if (star === 3) {
            card.style.display = (r <= 3) ? 'flex' : 'none';
        } else {
            card.style.display = (r === star) ? 'flex' : 'none';
        }
    });
}

function addToCart(productId) {

    window.location.href =
        "user/keranjang.php?action=add&id=" + productId;

}

</script>
</body>
</html>