<?php

// ==========================================================
// OLD MONEY COFFEE
// CUSTOMER - KERANJANG BELANJA
// ==========================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Guard: harus login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

require_once "../config/database.php";

$userName = $_SESSION['user_name'] ?? '';
$userId   = $_SESSION['user_id'];

// Inisialisasi keranjang
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// ----------------------------------------------------------
// TAMBAH PRODUK
// ----------------------------------------------------------
if (isset($_GET['action']) && $_GET['action'] === 'add') {
    $productId = (int) ($_GET['id'] ?? 0);

    $chk = $conn->prepare("SELECT id, stock FROM products WHERE id = ? AND stock > 0 LIMIT 1");
    $chk->bind_param("i", $productId);
    $chk->execute();
    $chkRes = $chk->get_result();

    if ($chkRes->num_rows === 1) {
        $chkRow   = $chkRes->fetch_assoc();
        $maxStock = (int) $chkRow['stock'];

        if (!isset($_SESSION['cart'][$productId])) {
            $_SESSION['cart'][$productId] = 1;
        } elseif ($_SESSION['cart'][$productId] < $maxStock) {
            $_SESSION['cart'][$productId]++;
        }
    }

    header("Location: keranjang.php");
    exit;
}

// ----------------------------------------------------------
// KURANGI QUANTITY
// ----------------------------------------------------------
if (isset($_GET['action']) && $_GET['action'] === 'minus') {
    $productId = (int) ($_GET['id'] ?? 0);

    if (isset($_SESSION['cart'][$productId])) {
        $_SESSION['cart'][$productId]--;
        if ($_SESSION['cart'][$productId] <= 0) {
            unset($_SESSION['cart'][$productId]);
        }
    }

    header("Location: keranjang.php");
    exit;
}

// ----------------------------------------------------------
// HAPUS PRODUK
// ----------------------------------------------------------
if (isset($_GET['action']) && $_GET['action'] === 'remove') {
    $productId = (int) ($_GET['id'] ?? 0);
    unset($_SESSION['cart'][$productId]);

    header("Location: keranjang.php");
    exit;
}

// ----------------------------------------------------------
// AMBIL DATA PRODUK DARI DATABASE
// ----------------------------------------------------------
$cartItems = [];
$total     = 0;

if (!empty($_SESSION['cart'])) {
    $ids          = array_keys($_SESSION['cart']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $types        = str_repeat('i', count($ids));

    $stmt = $conn->prepare(
        "SELECT id, name, price, image FROM products WHERE id IN ($placeholders)"
    );
    $stmt->bind_param($types, ...$ids);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $qty      = $_SESSION['cart'][$row['id']] ?? 1;
        $subtotal = $row['price'] * $qty;
        $total   += $subtotal;

        $cartItems[] = [
            'id'       => $row['id'],
            'name'     => $row['name'],
            'price'    => $row['price'],
            'image'    => $row['image'],
            'qty'      => $qty,
            'subtotal' => $subtotal,
        ];
    }
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang | OldMoneyCoffee</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: Arial, Helvetica, sans-serif;
            background: #f8f2e9;
            color: #3b2519;
        }

        /* NAVBAR */
        .navbar {
            height: 78px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 7%;
            background: #f8f2e9;
            border-bottom: 1px solid #eadccd;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .logo {
            color: #4b2e1f;
            font-size: 22px;
            font-weight: bold;
            text-decoration: none;
            font-family: Georgia, serif;
        }

        .nav-right {
            display: flex;
            align-items: center;
            gap: 22px;
            font-size: 14px;
        }

        .nav-right a {
            color: #715b4b;
            text-decoration: none;
            transition: color 0.2s;
        }

        .nav-right a:hover { color: #a45d32; }

        /* CONTAINER */
        .container {
            width: 88%;
            max-width: 1100px;
            margin: 55px auto 90px;
        }

        .page-label {
            color: #a45d32;
            font-size: 11px;
            font-weight: bold;
            letter-spacing: 3px;
            margin-bottom: 8px;
        }

        .page-title {
            font-family: Georgia, serif;
            font-size: 42px;
            margin-bottom: 35px;
        }

        /* LAYOUT */
        .cart-layout {
            display: grid;
            grid-template-columns: 1fr 340px;
            gap: 30px;
            align-items: start;
        }

        /* CART LIST */
        .cart-list {
            background: #fffaf4;
            border: 1px solid #eadccd;
            border-radius: 20px;
            overflow: hidden;
        }

        .cart-list-header {
            padding: 18px 25px;
            border-bottom: 1px solid #eadccd;
            font-size: 12px;
            font-weight: bold;
            color: #806f63;
            text-transform: uppercase;
            letter-spacing: 1.5px;
        }

        .cart-item {
            display: flex;
            align-items: center;
            gap: 18px;
            padding: 20px 25px;
            border-bottom: 1px solid #f2e8dc;
            transition: background 0.2s;
        }

        .cart-item:last-child { border-bottom: none; }
        .cart-item:hover { background: #fdf7f0; }

        .cart-item-img {
            width: 88px;
            height: 88px;
            object-fit: cover;
            border-radius: 14px;
            flex-shrink: 0;
            background: #eadccd;
        }

        .cart-item-info { flex: 1; }

        .cart-item-name {
            font-family: Georgia, serif;
            font-size: 19px;
            margin-bottom: 5px;
        }

        .cart-item-price {
            color: #806f63;
            font-size: 13px;
        }

        /* Quantity */
        .qty-controls {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .qty-btn {
            width: 32px;
            height: 32px;
            border: 1.5px solid #ddd0c5;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            color: #4b2e1f;
            font-size: 18px;
            font-weight: bold;
            transition: 0.2s;
        }

        .qty-btn:hover {
            background: #4b2e1f;
            border-color: #4b2e1f;
            color: white;
        }

        .qty-num {
            font-weight: bold;
            min-width: 22px;
            text-align: center;
            font-size: 15px;
        }

        .cart-item-subtotal {
            font-weight: bold;
            color: #4b2e1f;
            font-size: 15px;
            min-width: 110px;
            text-align: right;
        }

        .remove-btn {
            color: #b85c4a;
            text-decoration: none;
            font-size: 18px;
            padding: 5px 8px;
            border-radius: 8px;
            transition: background 0.2s;
        }

        .remove-btn:hover { background: #fde8e5; }

        /* EMPTY */
        .empty-state {
            text-align: center;
            padding: 70px 30px;
        }

        .empty-icon { font-size: 60px; margin-bottom: 20px; }

        .empty-state h2 {
            font-family: Georgia, serif;
            font-size: 26px;
            margin-bottom: 10px;
        }

        .empty-state p {
            color: #806f63;
            margin-bottom: 25px;
        }

        .btn-menu {
            display: inline-block;
            background: #4b2e1f;
            color: white;
            padding: 13px 28px;
            border-radius: 25px;
            text-decoration: none;
            font-weight: bold;
            font-size: 14px;
            transition: background 0.2s;
        }

        .btn-menu:hover { background: #7b4a2d; }

        /* SUMMARY */
        .summary {
            background: #4b2e1f;
            color: white;
            border-radius: 20px;
            padding: 30px;
            position: sticky;
            top: 100px;
        }

        .summary h2 {
            font-family: Georgia, serif;
            font-size: 22px;
            margin-bottom: 25px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 14px;
            font-size: 14px;
            color: #e0cfc5;
        }

        .summary-divider {
            border: none;
            border-top: 1px solid rgba(255,255,255,0.15);
            margin: 18px 0;
        }

        .summary-total {
            display: flex;
            justify-content: space-between;
            font-size: 20px;
            font-weight: bold;
        }

        .btn-checkout {
            display: block;
            text-align: center;
            background: #e9c9a7;
            color: #4b2e1f;
            padding: 15px;
            border-radius: 25px;
            margin-top: 25px;
            text-decoration: none;
            font-weight: bold;
            font-size: 15px;
            transition: background 0.2s, transform 0.15s;
        }

        .btn-checkout:hover {
            background: #f0d9bb;
            transform: translateY(-2px);
        }

        .btn-continue {
            display: block;
            text-align: center;
            color: #e0cfc5;
            font-size: 13px;
            margin-top: 14px;
            text-decoration: none;
        }

        .btn-continue:hover { color: white; }

        /* RESPONSIVE */
        @media (max-width: 860px) {
            .cart-layout { grid-template-columns: 1fr; }
            .summary { position: static; }
        }

        @media (max-width: 560px) {
            .cart-item { flex-wrap: wrap; }
            .cart-item-subtotal { text-align: left; }
        }
    </style>
</head>

<body>

    <!-- NAVBAR -->
    <header class="navbar">
        <a href="../index.php" class="logo">☕ OldMoneyCoffee</a>
        <div class="nav-right">
            <a href="menu.php">← Lanjut Belanja</a>
            <span style="color:#806f63;">|</span>
            <a href="../logout.php" style="color:#a45d32; font-weight:bold;">👤 <?= htmlspecialchars($userName) ?> (Keluar)</a>
        </div>
    </header>


    <div class="container">

        <p class="page-label">YOUR ORDER</p>
        <h1 class="page-title">Keranjang</h1>


        <?php if (empty($cartItems)): ?>

            <div class="cart-list">
                <div class="empty-state">
                    <div class="empty-icon">🛒</div>
                    <h2>Keranjang masih kosong</h2>
                    <p>Yuk pilih kopi favorit kamu dari menu kami.</p>
                    <a href="menu.php" class="btn-menu">Lihat Menu</a>
                </div>
            </div>

        <?php else: ?>

            <div class="cart-layout">

                <!-- DAFTAR ITEM -->
                <div class="cart-list">

                    <div class="cart-list-header">
                        Produk dalam keranjang (<?= count($cartItems) ?>)
                    </div>

                    <?php foreach ($cartItems as $item): ?>
                        <div class="cart-item">

                            <img
                                class="cart-item-img"
                                src="<?= htmlspecialchars($item['image'] ?: 'https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?w=300') ?>"
                                alt="<?= htmlspecialchars($item['name']) ?>"
                            >

                            <div class="cart-item-info">
                                <div class="cart-item-name"><?= htmlspecialchars($item['name']) ?></div>
                                <div class="cart-item-price">Rp<?= number_format($item['price'], 0, ',', '.') ?> / item</div>
                            </div>

                            <div class="qty-controls">
                                <a href="keranjang.php?action=minus&id=<?= $item['id'] ?>" class="qty-btn">−</a>
                                <span class="qty-num"><?= $item['qty'] ?></span>
                                <a href="keranjang.php?action=add&id=<?= $item['id'] ?>" class="qty-btn">+</a>
                            </div>

                            <div class="cart-item-subtotal">
                                Rp<?= number_format($item['subtotal'], 0, ',', '.') ?>
                            </div>

                            <a href="keranjang.php?action=remove&id=<?= $item['id'] ?>" class="remove-btn" title="Hapus">🗑</a>

                        </div>
                    <?php endforeach; ?>

                </div>


                <!-- RINGKASAN -->
                <div class="summary">

                    <h2>Ringkasan Pesanan</h2>

                    <div class="summary-row">
                        <span><?= count($cartItems) ?> item</span>
                        <span>Rp<?= number_format($total, 0, ',', '.') ?></span>
                    </div>

                    <div class="summary-row">
                        <span>Biaya layanan</span>
                        <span>Gratis</span>
                    </div>

                    <hr class="summary-divider">

                    <div class="summary-total">
                        <span>Total</span>
                        <span>Rp<?= number_format($total, 0, ',', '.') ?></span>
                    </div>

                    <a href="pesanan.php" class="btn-checkout">
                        🛍 Lanjut Checkout
                    </a>

                    <a href="menu.php" class="btn-continue">← Lanjut belanja</a>

                </div>

            </div>

        <?php endif; ?>

    </div>

</body>
</html>

