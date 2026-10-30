<?php

// ==========================================================
// OLD MONEY COFFEE — CHECKOUT / PESANAN
// ==========================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

if (empty($_SESSION['cart'])) {
    header("Location: keranjang.php");
    exit;
}

require_once "../config/database.php";

$userName = $_SESSION['user_name'] ?? '';
$userId   = $_SESSION['user_id'];

// Ambil data produk dari DB
$cartItems = [];
$total     = 0;
$ids          = array_keys($_SESSION['cart']);
$placeholders = implode(',', array_fill(0, count($ids), '?'));
$types        = str_repeat('i', count($ids));
$stmt = $conn->prepare("SELECT id, name, price, image FROM products WHERE id IN ($placeholders)");
$stmt->bind_param($types, ...$ids);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $qty      = $_SESSION['cart'][$row['id']] ?? 1;
    $subtotal = $row['price'] * $qty;
    $total   += $subtotal;
    $cartItems[] = ['id'=>$row['id'],'name'=>$row['name'],'price'=>$row['price'],'image'=>$row['image'],'qty'=>$qty,'subtotal'=>$subtotal];
}

$success = false;
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $catatan = trim($_POST['catatan'] ?? '');

    // Simpan transaksi utama ke tabel transaksi (sesuai sistem admin)
    $tStmt = $conn->prepare("INSERT INTO transaksi (customer_id, total, status) VALUES (?, ?, 'pending')");
    $tStmt->bind_param("id", $userId, $total);
    $tSuccess = $tStmt->execute();
    $transaksiId = $conn->insert_id;

    if ($tSuccess && $transaksiId) {
        // Simpan setiap item ke detail_transaksi & kurangi stok produk
        $dStmt = $conn->prepare("INSERT INTO detail_transaksi (transaksi_id, produk_id, jumlah, harga) VALUES (?, ?, ?, ?)");
        $sStmt = $conn->prepare("UPDATE products SET stock = GREATEST(0, stock - ?) WHERE id = ?");

        foreach ($cartItems as $item) {
            $dStmt->bind_param("iiid", $transaksiId, $item['id'], $item['qty'], $item['price']);
            $dStmt->execute();

            $sStmt->bind_param("ii", $item['qty'], $item['id']);
            $sStmt->execute();
        }

        // Simpan juga ke orders & order_items jika tabel ada (dengan try-catch agar tidak menyebabkan fatal error)
        try {
            $chkCol = $conn->query("SHOW COLUMNS FROM orders LIKE 'total_price'");
            $totalCol = ($chkCol && $chkCol->num_rows > 0) ? 'total_price' : 'total';
            $oStmt = $conn->prepare("INSERT INTO orders (user_id, $totalCol, status) VALUES (?, ?, 'pending')");
            if ($oStmt) {
                $oStmt->bind_param("id", $userId, $total);
                if ($oStmt->execute()) {
                    $orderId = $conn->insert_id;
                    $oiStmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
                    if ($oiStmt) {
                        foreach ($cartItems as $item) {
                            $oiStmt->bind_param("iiii", $orderId, $item['id'], $item['qty'], $item['price']);
                            $oiStmt->execute();
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            // Abaikan jika skema orders legacy berbeda, data utama transaksi & detail_transaksi sudah aman
        }

        $_SESSION['cart'] = [];
        $success = true;
    } else {
        $error = "Terjadi kesalahan saat memproses pesanan. Silakan coba lagi.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout | OldMoneyCoffee</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; background: #f8f2e9; color: #3b2519; }

        .navbar { height: 78px; display: flex; align-items: center; justify-content: space-between; padding: 0 7%; background: #f8f2e9; border-bottom: 1px solid #eadccd; position: sticky; top: 0; z-index: 100; }
        .logo { color: #4b2e1f; font-size: 22px; font-weight: bold; text-decoration: none; font-family: Georgia, serif; }
        .nav-back { color: #715b4b; text-decoration: none; font-size: 14px; }
        .nav-back:hover { color: #a45d32; }

        .container { width: 88%; max-width: 1000px; margin: 55px auto 90px; }
        .page-label { color: #a45d32; font-size: 11px; font-weight: bold; letter-spacing: 3px; margin-bottom: 8px; }
        .page-title { font-family: Georgia, serif; font-size: 42px; margin-bottom: 35px; }

        /* SUCCESS */
        .success-card { background: #fffaf4; border: 1px solid #eadccd; border-radius: 20px; padding: 60px 40px; text-align: center; }
        .success-icon { font-size: 70px; margin-bottom: 20px; }
        .success-card h2 { font-family: Georgia, serif; font-size: 30px; margin-bottom: 12px; }
        .success-card p { color: #806f63; font-size: 15px; margin-bottom: 30px; line-height: 1.7; }
        .btn-home { display: inline-block; background: #4b2e1f; color: white; padding: 14px 28px; border-radius: 25px; text-decoration: none; font-weight: bold; margin: 0 6px; transition: background 0.2s; }
        .btn-home:hover { background: #7b4a2d; }
        .btn-outline { display: inline-block; background: white; color: #4b2e1f; border: 1.5px solid #ddd0c5; padding: 13px 26px; border-radius: 25px; text-decoration: none; font-weight: bold; margin: 0 6px; transition: background 0.2s; }
        .btn-outline:hover { background: #f8f2e9; }

        /* LAYOUT */
        .checkout-layout { display: grid; grid-template-columns: 1fr 360px; gap: 30px; align-items: start; }

        /* ORDER CARD */
        .order-card { background: #fffaf4; border: 1px solid #eadccd; border-radius: 20px; overflow: hidden; }
        .card-header { padding: 18px 25px; border-bottom: 1px solid #eadccd; font-size: 12px; font-weight: bold; color: #806f63; text-transform: uppercase; letter-spacing: 1.5px; }
        .order-item { display: flex; align-items: center; gap: 16px; padding: 18px 25px; border-bottom: 1px solid #f2e8dc; }
        .order-item:last-child { border-bottom: none; }
        .order-item-img { width: 65px; height: 65px; object-fit: cover; border-radius: 12px; flex-shrink: 0; background: #eadccd; }
        .order-item-info { flex: 1; }
        .order-item-name { font-family: Georgia, serif; font-size: 17px; margin-bottom: 3px; }
        .order-item-qty { color: #806f63; font-size: 13px; }
        .order-item-price { font-weight: bold; color: #4b2e1f; font-size: 15px; }

        /* RIGHT COL */
        .right-col { display: flex; flex-direction: column; gap: 20px; }

        .form-card { background: #fffaf4; border: 1px solid #eadccd; border-radius: 20px; padding: 25px; }
        .form-card h3 { font-family: Georgia, serif; font-size: 18px; margin-bottom: 18px; }
        .form-group label { display: block; font-size: 12px; font-weight: bold; margin-bottom: 7px; }
        .form-group textarea { width: 100%; padding: 12px 14px; border: 1px solid #ddd0c5; border-radius: 12px; background: white; font-size: 13px; font-family: inherit; outline: none; resize: vertical; min-height: 80px; transition: border 0.2s; }
        .form-group textarea:focus { border-color: #a45d32; }

        .summary { background: #4b2e1f; color: white; border-radius: 20px; padding: 28px; }
        .summary h3 { font-family: Georgia, serif; font-size: 20px; margin-bottom: 22px; }
        .summary-row { display: flex; justify-content: space-between; margin-bottom: 12px; font-size: 14px; color: #e0cfc5; }
        .summary-divider { border: none; border-top: 1px solid rgba(255,255,255,0.15); margin: 15px 0; }
        .summary-total { display: flex; justify-content: space-between; font-size: 19px; font-weight: bold; }
        .btn-order { display: block; width: 100%; text-align: center; background: #e9c9a7; color: #4b2e1f; padding: 15px; border-radius: 25px; margin-top: 22px; border: none; font-weight: bold; font-size: 15px; cursor: pointer; transition: background 0.2s, transform 0.15s; }
        .btn-order:hover { background: #f0d9bb; transform: translateY(-2px); }

        .error-msg { background: #fde8e5; color: #8b3a2e; padding: 12px 16px; border-radius: 12px; font-size: 13px; margin-bottom: 18px; }

        @media (max-width: 860px) { .checkout-layout { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

<header class="navbar">
    <a href="../index.php" class="logo">☕ OldMoneyCoffee</a>
    <a href="keranjang.php" class="nav-back">← Kembali ke Keranjang</a>
</header>

<div class="container">

    <p class="page-label">KONFIRMASI</p>
    <h1 class="page-title">Checkout</h1>

    <?php if ($success): ?>

        <div class="success-card">
            <div class="success-icon">✅</div>
            <h2>Pesanan Berhasil!</h2>
            <p>
                Terima kasih, <strong><?= htmlspecialchars($userName) ?></strong>!<br>
                Pesananmu sedang diproses oleh tim kami.<br>
                Silakan tunggu sebentar ☕
            </p>
            <a href="../index.php" class="btn-home">🏠 Kembali ke Home</a>
            <a href="menu.php" class="btn-outline">Pesan lagi</a>
        </div>

    <?php else: ?>

        <?php if ($error): ?>
            <div class="error-msg">⚠️ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
        <div class="checkout-layout">

            <!-- REVIEW PESANAN -->
            <div class="order-card">
                <div class="card-header">Review Pesanan (<?= count($cartItems) ?> item)</div>

                <?php foreach ($cartItems as $item): ?>
                    <div class="order-item">
                        <img class="order-item-img"
                             src="<?= htmlspecialchars($item['image'] ?: 'https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?w=200') ?>"
                             alt="<?= htmlspecialchars($item['name']) ?>">
                        <div class="order-item-info">
                            <div class="order-item-name"><?= htmlspecialchars($item['name']) ?></div>
                            <div class="order-item-qty"><?= $item['qty'] ?>× · Rp<?= number_format($item['price'], 0, ',', '.') ?></div>
                        </div>
                        <div class="order-item-price">Rp<?= number_format($item['subtotal'], 0, ',', '.') ?></div>
                    </div>
                <?php endforeach; ?>
            </div>


            <!-- KANAN -->
            <div class="right-col">

                <div class="form-card">
                    <h3>📝 Catatan</h3>
                    <div class="form-group">
                        <label>Catatan untuk barista (opsional)</label>
                        <textarea name="catatan" placeholder="Contoh: gula sedikit, es banyak, tanpa susu..."></textarea>
                    </div>
                </div>

                <div class="summary">
                    <h3>Total Pembayaran</h3>

                    <?php foreach ($cartItems as $item): ?>
                    <div class="summary-row">
                        <span><?= htmlspecialchars($item['name']) ?> ×<?= $item['qty'] ?></span>
                        <span>Rp<?= number_format($item['subtotal'], 0, ',', '.') ?></span>
                    </div>
                    <?php endforeach; ?>

                    <div class="summary-row">
                        <span>Biaya layanan</span>
                        <span>Gratis</span>
                    </div>

                    <hr class="summary-divider">

                    <div class="summary-total">
                        <span>Total</span>
                        <span>Rp<?= number_format($total, 0, ',', '.') ?></span>
                    </div>

                    <button type="submit" class="btn-order">✅ Konfirmasi Pesanan</button>
                </div>

            </div>

        </div>
        </form>

    <?php endif; ?>

</div>

</body>
</html>

