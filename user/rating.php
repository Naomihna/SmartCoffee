<?php

// ==========================================================
// OLD MONEY COFFEE
// CUSTOMER - HALAMAN RATING & ULASAN
// ==========================================================

session_start();

require_once "../config/database.php";

$isLogin  = isset($_SESSION['user_id']);
$userId   = $_SESSION['user_id'] ?? null;
$userName = $_SESSION['user_name'] ?? '';

// Filter Bintang
$filterStar = isset($_GET['star']) ? (int) $_GET['star'] : 0;
$whereStar  = '';
if ($filterStar >= 1 && $filterStar <= 5) {
    $whereStar = "WHERE r.rating = $filterStar";
}

// Ambil Statistik Rating
$statQuery = mysqli_query($conn, "
    SELECT 
        COUNT(*) as total_reviews,
        COALESCE(ROUND(AVG(rating), 1), 5.0) as avg_rating,
        SUM(CASE WHEN rating = 5 THEN 1 ELSE 0 END) as star5,
        SUM(CASE WHEN rating = 4 THEN 1 ELSE 0 END) as star4,
        SUM(CASE WHEN rating = 3 THEN 1 ELSE 0 END) as star3,
        SUM(CASE WHEN rating = 2 THEN 1 ELSE 0 END) as star2,
        SUM(CASE WHEN rating = 1 THEN 1 ELSE 0 END) as star1
    FROM rating_produk
");
$stats = mysqli_fetch_assoc($statQuery);
$totalReviews = (int) ($stats['total_reviews'] ?? 0);
$avgRating    = (float) ($stats['avg_rating'] ?? 5.0);

// Ambil Ulasan
$queryReviews = mysqli_query($conn, "
    SELECT r.*, u.name AS user_name, p.name AS product_name, p.image AS product_image, p.price AS product_price
    FROM rating_produk r
    LEFT JOIN users u ON u.id = r.customer_id
    LEFT JOIN products p ON p.id = r.produk_id
    $whereStar
    ORDER BY r.id DESC
");

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rating & Ulasan Pelanggan | Old Money Coffee</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; background: #f8f2e9; color: #3b2519; }

        /* NAVBAR */
        .navbar { height: 78px; padding: 0 7%; display: flex; align-items: center; justify-content: space-between; background: #f8f2e9; border-bottom: 1px solid #eadccd; position: sticky; top: 0; z-index: 1000; }
        .logo { font-family: Georgia, serif; font-size: 23px; font-weight: bold; color: #4b2e1f; text-decoration: none; }
        .nav-menu { display: flex; gap: 30px; align-items: center; }
        .nav-menu a { color: #715b4b; text-decoration: none; font-size: 14px; transition: 0.3s; }
        .nav-menu a:hover, .nav-menu a.active { color: #a45d32; font-weight: bold; }

        .btn-order-now { background: #4b2e1f; color: white; padding: 10px 22px; border-radius: 25px; text-decoration: none; font-size: 13px; font-weight: bold; transition: 0.2s; }
        .btn-order-now:hover { background: #7b4a2d; }

        /* HERO */
        .rating-hero { padding: 60px 7% 40px; text-align: center; }
        .hero-label { color: #a45d32; font-size: 11px; font-weight: bold; letter-spacing: 3px; margin-bottom: 10px; }
        .rating-hero h1 { font-family: Georgia, serif; font-size: 46px; margin-bottom: 14px; }
        .rating-hero h1 span { color: #a45d32; }
        .rating-hero p { max-width: 620px; margin: 0 auto; color: #7d6b5e; font-size: 15px; line-height: 1.6; }

        /* CONTAINER */
        .container { width: 88%; max-width: 1100px; margin: 0 auto 90px; }

        /* STATS OVERVIEW CARD */
        .stats-card { background: #fffaf4; border: 1px solid #eadccd; border-radius: 24px; padding: 35px 40px; margin-bottom: 35px; box-shadow: 0 10px 30px rgba(65, 38, 20, 0.05); display: grid; grid-template-columns: 280px 1fr; gap: 40px; align-items: center; }
        .score-box { text-align: center; border-right: 1px solid #eadccd; padding-right: 35px; }
        .score-num { font-family: Georgia, serif; font-size: 58px; font-weight: bold; color: #4b2e1f; line-height: 1; }
        .score-stars { color: #e8a930; font-size: 22px; letter-spacing: 2px; margin: 8px 0; }
        .score-sub { font-size: 13px; color: #806f63; }

        .breakdown-bars { display: flex; flex-direction: column; gap: 9px; }
        .bar-row { display: flex; align-items: center; gap: 12px; font-size: 13px; color: #604e42; }
        .bar-label { width: 70px; font-weight: 500; }
        .bar-bg { flex: 1; height: 10px; background: #eedfd2; border-radius: 10px; overflow: hidden; }
        .bar-fill { height: 100%; background: #e8a930; border-radius: 10px; }
        .bar-count { width: 45px; text-align: right; color: #806f63; font-size: 12px; }

        /* FILTER BUTTONS */
        .filter-bar { display: flex; gap: 10px; margin-bottom: 30px; flex-wrap: wrap; }
        .filter-btn { padding: 9px 20px; border-radius: 20px; border: 1px solid #eadccd; background: white; color: #4b2e1f; text-decoration: none; font-size: 13px; font-weight: 500; transition: 0.2s; }
        .filter-btn:hover, .filter-btn.active { background: #4b2e1f; color: white; border-color: #4b2e1f; }

        /* REVIEWS GRID */
        .reviews-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 24px; }
        .review-card { background: #fffaf4; border: 1px solid #eadccd; border-radius: 20px; padding: 26px; box-shadow: 0 8px 24px rgba(65, 38, 20, 0.04); display: flex; flex-direction: column; justify-content: space-between; transition: 0.3s; }
        .review-card:hover { transform: translateY(-4px); box-shadow: 0 16px 32px rgba(65, 38, 20, 0.08); border-color: #d8c2ad; }

        .card-top { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 16px; }
        .user-meta { display: flex; align-items: center; gap: 12px; }
        .user-avatar { width: 46px; height: 46px; border-radius: 50%; background: #4b2e1f; color: #fffaf4; display: flex; align-items: center; justify-content: center; font-family: Georgia, serif; font-size: 18px; font-weight: bold; flex-shrink: 0; }
        .user-name { font-weight: bold; font-size: 15px; color: #3b2519; }
        .verified-badge { font-size: 11px; color: #2e7d32; font-weight: 600; display: inline-flex; align-items: center; gap: 3px; }
        .stars-display { color: #e8a930; font-size: 16px; letter-spacing: 2px; }

        .review-text { font-size: 14px; line-height: 1.6; color: #4b382a; font-style: italic; margin-bottom: 20px; background: white; padding: 14px 16px; border-radius: 12px; border: 1px solid #f1e4d8; }

        .card-footer { display: flex; align-items: center; justify-content: space-between; padding-top: 14px; border-top: 1px solid #ebdcd0; font-size: 12px; }
        .product-tag { display: inline-flex; align-items: center; gap: 8px; color: #a45d32; font-weight: bold; }
        .product-tag img { width: 28px; height: 28px; border-radius: 6px; object-fit: cover; background: #eadccd; }
        .review-date { color: #9c8a7e; }

        .empty-state { grid-column: 1 / -1; text-align: center; padding: 60px 20px; background: white; border: 1px dashed #d8c2ad; border-radius: 20px; color: #806f63; }

        @media (max-width: 768px) {
            .stats-card { grid-template-columns: 1fr; gap: 25px; padding: 25px; }
            .score-box { border-right: none; border-bottom: 1px solid #eadccd; padding-right: 0; padding-bottom: 25px; }
            .rating-hero h1 { font-size: 34px; }
            .navbar { padding: 0 5%; }
            .nav-menu { gap: 15px; }
        }
    </style>
</head>
<body>

<header class="navbar">
    <a href="../index.php" class="logo">☕ OldMoneyCoffee</a>

    <nav class="nav-menu">
        <a href="../index.php">Home</a>
        <a href="menu.php">Menu</a>
        <a href="keranjang.php">Keranjang</a>
        <a href="rating.php" class="active">Rating ⭐</a>
        <a href="ai-barista.php">AI Barista ✨</a>
    </nav>

    <?php if ($isLogin): ?>
        <a href="menu.php" class="btn-order-now">Pesan Kopi</a>
    <?php else: ?>
        <a href="../login.php" class="btn-order-now">Login</a>
    <?php endif; ?>
</header>

<section class="rating-hero">
    <p class="hero-label">CUSTOMER EXPERIENCES</p>
    <h1>Rating & Ulasan <span>Pelanggan ⭐</span></h1>
    <p>Lihat ulasan langsung dari pelanggan setia Old Money Coffee tentang cita rasa kopi, makanan, dan kenyamanan suasana kami.</p>
</section>

<div class="container">

    <!-- OVERVIEW STATISTIK -->
    <div class="stats-card">
        <div class="score-box">
            <div class="score-num"><?= number_format($avgRating, 1) ?></div>
            <div class="score-stars">
                <?= str_repeat('★', (int) round($avgRating)) . str_repeat('☆', 5 - (int) round($avgRating)) ?>
            </div>
            <p class="score-sub">Berdasarkan <strong><?= $totalReviews ?></strong> ulasan pelanggan terverifikasi</p>
        </div>

        <div class="breakdown-bars">
            <?php for ($s = 5; $s >= 1; $s--): 
                $count = (int) ($stats["star$s"] ?? 0);
                $pct   = $totalReviews > 0 ? round(($count / $totalReviews) * 100) : 0;
            ?>
            <div class="bar-row">
                <span class="bar-label"><?= $s ?> Bintang</span>
                <div class="bar-bg">
                    <div class="bar-fill" style="width: <?= $pct ?>%;"></div>
                </div>
                <span class="bar-count"><?= $count ?></span>
            </div>
            <?php endfor; ?>
        </div>
    </div>

    <!-- FILTER BUTTONS -->
    <div class="filter-bar">
        <a href="rating.php" class="filter-btn <?= $filterStar === 0 ? 'active' : '' ?>">Semua Ulasan (<?= $totalReviews ?>)</a>
        <a href="rating.php?star=5" class="filter-btn <?= $filterStar === 5 ? 'active' : '' ?>">⭐⭐⭐⭐⭐ 5 Bintang (<?= (int)$stats['star5'] ?>)</a>
        <a href="rating.php?star=4" class="filter-btn <?= $filterStar === 4 ? 'active' : '' ?>">⭐⭐⭐⭐ 4 Bintang (<?= (int)$stats['star4'] ?>)</a>
        <a href="rating.php?star=3" class="filter-btn <?= $filterStar === 3 ? 'active' : '' ?>">⭐⭐⭐ 3 Bintang (<?= (int)$stats['star3'] ?>)</a>
    </div>

    <!-- DAFTAR ULASAN -->
    <div class="reviews-grid">
        <?php if ($queryReviews && mysqli_num_rows($queryReviews) > 0): ?>
            <?php while ($rev = mysqli_fetch_assoc($queryReviews)): ?>
                <div class="review-card">
                    <div>
                        <div class="card-top">
                            <div class="user-meta">
                                <div class="user-avatar">
                                    <?= strtoupper(substr($rev['user_name'] ?? 'P', 0, 1)) ?>
                                </div>
                                <div>
                                    <div class="user-name"><?= htmlspecialchars($rev['user_name'] ?? 'Pelanggan') ?></div>
                                    <div class="verified-badge">✓ Verified Buyer</div>
                                </div>
                            </div>
                            <div class="stars-display">
                                <?= str_repeat('★', (int) $rev['rating']) . str_repeat('☆', 5 - (int) $rev['rating']) ?>
                            </div>
                        </div>

                        <div class="review-text">
                            "<?= htmlspecialchars($rev['ulasan'] ?: 'Memberikan rating ' . $rev['rating'] . ' bintang untuk menu ini.') ?>"
                        </div>
                    </div>

                    <div class="card-footer">
                        <div class="product-tag">
                            <?php if (!empty($rev['product_image'])): ?>
                                <img src="<?= htmlspecialchars($rev['product_image']) ?>" alt="<?= htmlspecialchars($rev['product_name']) ?>">
                            <?php endif; ?>
                            <span>☕ <?= htmlspecialchars($rev['product_name'] ?? 'Menu Kopi') ?></span>
                        </div>
                        <span class="review-date">
                            <?= !empty($rev['created_at']) ? date('d M Y', strtotime($rev['created_at'])) : 'Baru saja' ?>
                        </span>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty-state">
                <div style="font-size: 40px; margin-bottom: 12px;">☕</div>
                <h3>Belum ada ulasan untuk filter ini</h3>
                <p style="margin-top: 6px;">Coba pilih filter bintang lain atau <a href="rating.php" style="color:#a45d32; font-weight:bold;">lihat semua ulasan</a>.</p>
            </div>
        <?php endif; ?>
    </div>

</div>

<footer id="contact" style="background: #23160e; color: white; padding: 55px 7% 35px; text-align: center; border-top: 1px solid #3d2719;">
    <div style="max-width: 850px; margin: 0 auto;">
        <div style="font-family: Georgia, serif; font-size: 24px; font-weight: bold; margin-bottom: 8px; color: #fffaf4;">
            ☕ Old Money Coffee
        </div>
        <p style="color: #bfa99b; font-size: 13.5px; margin-bottom: 25px;">
            Smart Multimedia Coffee Shop — Premium Taste, Classy Atmosphere
        </p>

        <div style="display: flex; justify-content: center; align-items: center; gap: 16px; flex-wrap: wrap; margin-bottom: 30px;">
            <a href="https://instagram.com/oldmoneycoffee" target="_blank" rel="noopener noreferrer" 
               style="display: inline-flex; align-items: center; gap: 8px; background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.12); padding: 10px 18px; border-radius: 25px; color: #fffaf4; text-decoration: none; font-size: 13px;">
                <span>📸</span> <strong>@oldmoneycoffee</strong>
            </a>
            <a href="tel:+6281234567890" 
               style="display: inline-flex; align-items: center; gap: 8px; background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.12); padding: 10px 18px; border-radius: 25px; color: #fffaf4; text-decoration: none; font-size: 13px;">
                <span>📞</span> <strong>+62 812-3456-7890</strong>
            </a>
            <a href="mailto:contact@oldmoneycoffee.com" 
               style="display: inline-flex; align-items: center; gap: 8px; background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.12); padding: 10px 18px; border-radius: 25px; color: #fffaf4; text-decoration: none; font-size: 13px;">
                <span>✉️</span> <strong>contact@oldmoneycoffee.com</strong>
            </a>
        </div>

        <p style="color: #796659; font-size: 11.5px; margin: 0; padding-top: 15px; border-top: 1px solid rgba(255,255,255,0.08);">
            © 2026 OldMoneyCoffee. All Rights Reserved.
        </p>
    </div>
</footer>
</body>
</html>

