<?php

// ==========================================================
// OLD MONEY COFFEE
// CUSTOMER - PROFIL SAYA
// ==========================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

require_once "../config/database.php";

$userId = (int) $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT id, name, email, role, created_at FROM users WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    header("Location: ../logout.php");
    exit;
}

// Hitung total transaksi customer
$qTrx = $conn->prepare("SELECT COUNT(*) as total_trx, COALESCE(SUM(total), 0) as total_spent FROM transaksi WHERE customer_id = ?");
$qTrx->bind_param("i", $userId);
$qTrx->execute();
$trxStats = $qTrx->get_result()->fetch_assoc();

// Ambil riwayat rating customer ini
$qMyRatings = $conn->prepare("SELECT r.*, p.name AS product_name, p.image AS product_image FROM rating_produk r JOIN products p ON p.id = r.produk_id WHERE r.customer_id = ? ORDER BY r.id DESC");
$qMyRatings->bind_param("i", $userId);
$qMyRatings->execute();
$myRatings = $qMyRatings->get_result();

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya | Old Money Coffee</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; background: #f8f2e9; color: #3b2519; }

        .navbar { height: 78px; display: flex; align-items: center; justify-content: space-between; padding: 0 7%; background: #f8f2e9; border-bottom: 1px solid #eadccd; position: sticky; top: 0; z-index: 100; }
        .logo { color: #4b2e1f; font-size: 22px; font-weight: bold; text-decoration: none; font-family: Georgia, serif; }
        .nav-back { color: #715b4b; text-decoration: none; font-size: 14px; font-weight: bold; transition: 0.2s; }
        .nav-back:hover { color: #a45d32; }

        .container { width: 90%; max-width: 600px; margin: 50px auto 80px; }
        .page-label { color: #a45d32; font-size: 11px; font-weight: bold; letter-spacing: 3px; margin-bottom: 8px; text-transform: uppercase; }
        .page-title { font-family: Georgia, serif; font-size: 36px; margin-bottom: 30px; }

        .profile-card { background: #fffaf4; border: 1px solid #eadccd; border-radius: 20px; padding: 40px; box-shadow: 0 10px 30px rgba(75, 46, 31, 0.05); }
        .profile-header { display: flex; align-items: center; gap: 20px; margin-bottom: 30px; padding-bottom: 25px; border-bottom: 1px solid #eadccd; }
        .profile-avatar { width: 70px; height: 70px; border-radius: 50%; background: #4b2e1f; color: #fffaf4; display: flex; align-items: center; justify-content: center; font-size: 32px; font-family: Georgia, serif; }
        .profile-info h2 { font-family: Georgia, serif; font-size: 22px; margin-bottom: 4px; color: #4b2e1f; }
        .profile-badge { display: inline-block; background: #e9c9a7; color: #4b2e1f; font-size: 11px; font-weight: bold; padding: 3px 12px; border-radius: 12px; letter-spacing: 1px; }

        .stats-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 30px; }
        .stat-box { background: white; border: 1px solid #ebdcd0; border-radius: 14px; padding: 18px; text-align: center; }
        .stat-value { font-family: Georgia, serif; font-size: 22px; font-weight: bold; color: #4b2e1f; margin-bottom: 4px; }
        .stat-label { font-size: 12px; color: #8b796c; }

        .info-group { margin-bottom: 18px; }
        .info-label { font-size: 11px; color: #8b796c; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 4px; font-weight: bold; }
        .info-value { font-size: 15px; color: #3b2519; font-weight: 500; }

        .action-buttons { display: flex; gap: 12px; margin-top: 30px; }
        .btn-orders { flex: 1; text-align: center; background: #4b2e1f; color: white; padding: 13px; border-radius: 25px; text-decoration: none; font-weight: bold; font-size: 14px; transition: 0.2s; }
        .btn-orders:hover { background: #6b432d; }
        .btn-logout { flex: 1; text-align: center; background: white; color: #a45d32; border: 1.5px solid #e0c8b6; padding: 12px; border-radius: 25px; text-decoration: none; font-weight: bold; font-size: 14px; transition: 0.2s; }
        .btn-logout:hover { background: #fdf5ec; border-color: #a45d32; }
    </style>
</head>
<body>

<header class="navbar">
    <a href="../index.php" class="logo">☕ OldMoneyCoffee</a>
    <a href="../index.php" class="nav-back">← Kembali ke Beranda</a>
</header>

<div class="container">
    <p class="page-label">Akun Saya</p>
    <h1 class="page-title">Profil Pelanggan</h1>

    <div class="profile-card">
        <div class="profile-header">
            <div class="profile-avatar">
                <?= strtoupper(substr($user['name'], 0, 1)) ?>
            </div>
            <div class="profile-info">
                <h2><?= htmlspecialchars($user['name']) ?></h2>
                <span class="profile-badge">Customer Member</span>
            </div>
        </div>

        <div class="stats-grid" style="grid-template-columns: 1fr 1fr 1fr;">
            <div class="stat-box">
                <div class="stat-value"><?= (int) ($trxStats['total_trx'] ?? 0) ?></div>
                <div class="stat-label">Total Pesanan</div>
            </div>
            <div class="stat-box">
                <div class="stat-value">Rp<?= number_format($trxStats['total_spent'] ?? 0, 0, ',', '.') ?></div>
                <div class="stat-label">Total Belanja</div>
            </div>
            <div class="stat-box">
                <div class="stat-value"><?= $myRatings ? $myRatings->num_rows : 0 ?></div>
                <div class="stat-label">Rating Diberikan</div>
            </div>
        </div>

        <div class="info-group">
            <div class="info-label">Alamat Email</div>
            <div class="info-value"><?= htmlspecialchars($user['email']) ?></div>
        </div>

        <div class="info-group">
            <div class="info-label">Terdaftar Sejak</div>
            <div class="info-value"><?= date('d F Y', strtotime($user['created_at'])) ?></div>
        </div>

                <!-- Riwayat Rating Customer -->
        <div style="margin-top: 25px; padding-top: 25px; border-top: 1px solid #eadccd;">
            <div class="info-label" style="margin-bottom: 12px;">⭐ Ulasan & Rating Saya (<?= $myRatings ? $myRatings->num_rows : 0 ?>)</div>
            
            <?php if ($myRatings && $myRatings->num_rows > 0): ?>
                <div style="display: flex; flex-direction: column; gap: 10px;">
                    <?php while ($r = $myRatings->fetch_assoc()): ?>
                        <div style="background: white; border: 1px solid #ebdcd0; border-radius: 12px; padding: 12px 16px; display: flex; align-items: center; justify-content: space-between; gap: 12px;">
                            <div style="display: flex; align-items: center; gap: 12px;">
                                <img src="<?= htmlspecialchars($r['product_image'] ?: 'https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?auto=format&fit=crop&w=100') ?>" 
                                     alt="<?= htmlspecialchars($r['product_name']) ?>"
                                     style="width: 42px; height: 42px; object-fit: cover; border-radius: 8px; border: 1px solid #eadccd;">
                                <div>
                                    <div style="font-weight: bold; font-size: 14px; color: #3b2519;"><?= htmlspecialchars($r['product_name']) ?></div>
                                    <div style="font-size: 12px; color: #806f63; font-style: italic;">"<?= htmlspecialchars($r['ulasan'] ?: 'Tanpa ulasan tertulis') ?>"</div>
                                </div>
                            </div>
                            <div style="color: #e8a930; font-size: 14px; letter-spacing: 1px; white-space: nowrap;">
                                <?= str_repeat('★', (int)$r['rating']) . str_repeat('☆', 5 - (int)$r['rating']) ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div style="background: white; border: 1px dashed #dfd0c3; border-radius: 12px; padding: 16px; text-align: center; font-size: 12px; color: #806f63;">
                    Belum ada ulasan yang kamu berikan. Berikan rating setelah memesan kopi! ☕
                </div>
            <?php endif; ?>
        </div>

        <div class="action-buttons">
            <a href="keranjang.php" class="btn-orders">🛍 Keranjang Saya</a>
            <a href="../logout.php" class="btn-logout">↪ Logout Akun</a>
        </div>
    </div>
</div>

</body>
</html>
