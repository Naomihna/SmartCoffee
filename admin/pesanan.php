<?php

// ==========================================================
// OLD MONEY COFFEE
// ADMIN - KELOLA PESANAN / TRANSAKSI
// ==========================================================

require_once "../config/database.php";
require_once "auth_check.php";


// ==========================================================
// PROSES UPDATE STATUS PESANAN
// ==========================================================

if (isset($_POST['update_status'])) {

    $id     = (int) $_POST['id'];
    $status = $_POST['status'];

    // Validasi status yang diperbolehkan
    $allowedStatus = ['pending', 'diproses', 'selesai', 'dibatalkan'];

    if (in_array($status, $allowedStatus)) {

        mysqli_query(
            $conn,
            "UPDATE transaksi
             SET status = '$status'
             WHERE id = $id"
        );

        header("Location: pesanan.php?status=update");
        exit;
    }
}


// ==========================================================
// PROSES HAPUS PESANAN
// ==========================================================

if (isset($_GET['hapus'])) {

    $id = (int) $_GET['hapus'];

    // Hapus detail dulu, lalu transaksi utama
    mysqli_query(
        $conn,
        "DELETE FROM detail_transaksi
         WHERE transaksi_id = $id"
    );

    mysqli_query(
        $conn,
        "DELETE FROM transaksi
         WHERE id = $id"
    );

    header("Location: pesanan.php?status=hapus");
    exit;
}


// ==========================================================
// FILTER STATUS
// ==========================================================

$filterStatus = isset($_GET['filter']) ? $_GET['filter'] : '';

$whereClause = '';

if ($filterStatus !== '') {

    $filterStatus = mysqli_real_escape_string(
        $conn,
        $filterStatus
    );

    $whereClause = "WHERE transaksi.status = '$filterStatus'";
}


// ==========================================================
// MENGAMBIL DATA PESANAN
// ==========================================================

$queryPesanan = mysqli_query(
    $conn,
    "SELECT
        transaksi.id,
        transaksi.total,
        transaksi.status,
        transaksi.catatan,
        transaksi.created_at,
        users.name AS customer_name,
        users.email AS customer_email
     FROM transaksi

     LEFT JOIN users
     ON users.id = transaksi.customer_id

     $whereClause

     ORDER BY transaksi.id DESC"
);


// ==========================================================
// STATISTIK PESANAN
// ==========================================================

$statPending = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM transaksi WHERE status = 'pending'"
))['total'];

$statDiproses = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM transaksi WHERE status = 'diproses'"
))['total'];

$statSelesai = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM transaksi WHERE status = 'selesai'"
))['total'];

$statDibatalkan = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM transaksi WHERE status = 'dibatalkan'"
))['total'];


// ==========================================================
// DATA DETAIL PESANAN (untuk modal)
// ==========================================================

$detailData   = [];
$detailCatatan = '';
$ratingData   = [];

if (isset($_GET['detail'])) {

    $detailId = (int) $_GET['detail'];

    // Ambil item pesanan + rating dari customer
    $queryDetail = mysqli_query(
        $conn,
        "SELECT
            products.name AS product_name,
            products.id   AS product_id,
            products.image,
            detail_transaksi.jumlah,
            detail_transaksi.harga,
            (detail_transaksi.jumlah * detail_transaksi.harga) AS subtotal,
            rating_produk.rating,
            rating_produk.ulasan
         FROM detail_transaksi
         LEFT JOIN products
            ON products.id = detail_transaksi.produk_id
         LEFT JOIN transaksi
            ON transaksi.id = detail_transaksi.transaksi_id
         LEFT JOIN rating_produk
            ON rating_produk.produk_id = detail_transaksi.produk_id
            AND rating_produk.customer_id = transaksi.customer_id
         WHERE detail_transaksi.transaksi_id = $detailId"
    );

    while ($row = mysqli_fetch_assoc($queryDetail)) {
        $detailData[] = $row;
    }

    // Ambil catatan pesanan
    $qCatatan = mysqli_query($conn, "SELECT catatan FROM transaksi WHERE id = $detailId");
    if ($qCatatan && mysqli_num_rows($qCatatan) > 0) {
        $detailCatatan = mysqli_fetch_assoc($qCatatan)['catatan'] ?? '';
    }
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Kelola Pesanan | Old Money Coffee</title>

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }


        body {

            font-family: Arial, Helvetica, sans-serif;

            background: #f7f1e8;

            color: #3b2519;
        }


        /* ==================================================
           SIDEBAR
        ================================================== */

        .sidebar {

            position: fixed;

            left: 0;
            top: 0;

            width: 240px;
            height: 100vh;

            background: #2d1c13;

            padding: 30px 20px;

            color: white;
        }


        .logo {

            font-family: Georgia, serif;

            font-size: 21px;

            font-weight: bold;

            text-align: center;

            margin-bottom: 45px;
        }


        .menu-title {

            color: #bda99a;

            font-size: 10px;

            letter-spacing: 2px;

            margin: 25px 10px 12px;
        }


        .sidebar a {

            display: block;

            color: #d9c8ba;

            text-decoration: none;

            padding: 13px 15px;

            border-radius: 10px;

            font-size: 13px;

            margin-bottom: 5px;

            transition: 0.3s;
        }


        .sidebar a:hover,
        .sidebar a.active {

            background: #4b2e1f;

            color: white;
        }


        /* ==================================================
           MAIN
        ================================================== */

        .main {

            margin-left: 240px;

            padding: 35px 45px;
        }


        .header {

            display: flex;

            justify-content: space-between;

            align-items: center;

            margin-bottom: 30px;
        }


        .header h1 {

            font-family: Georgia, serif;

            font-size: 32px;
        }


        .header p {

            color: #806f63;

            font-size: 13px;

            margin-top: 7px;
        }


        /* ==================================================
           STATISTIK
        ================================================== */

        .stats {

            display: grid;

            grid-template-columns: repeat(4, 1fr);

            gap: 15px;

            margin-bottom: 25px;
        }


        .stat-card {

            background: #fffaf4;

            border: 1px solid #eadccd;

            border-radius: 15px;

            padding: 18px 20px;

            text-align: center;
        }


        .stat-card h3 {

            font-size: 11px;

            color: #806f63;

            font-weight: normal;

            margin-bottom: 7px;
        }


        .stat-card strong {

            font-size: 26px;

            color: #4b2e1f;
        }


        /* ==================================================
           FILTER
        ================================================== */

        .filter-bar {

            display: flex;

            gap: 10px;

            margin-bottom: 20px;

            flex-wrap: wrap;
        }


        .filter-btn {

            padding: 8px 18px;

            border-radius: 20px;

            border: 1px solid #eadccd;

            background: white;

            color: #4b2e1f;

            text-decoration: none;

            font-size: 12px;

            transition: 0.2s;
        }


        .filter-btn:hover,
        .filter-btn.active {

            background: #4b2e1f;

            color: white;

            border-color: #4b2e1f;
        }


        /* ==================================================
           NOTIFIKASI
        ================================================== */

        .success {

            background: #e3f0e2;

            color: #356238;

            padding: 12px 15px;

            border-radius: 10px;

            margin-bottom: 20px;

            font-size: 13px;
        }


        /* ==================================================
           TABEL
        ================================================== */

        .table-box {

            background: #fffaf4;

            border: 1px solid #eadccd;

            border-radius: 20px;

            padding: 25px;

            overflow-x: auto;
        }


        .table-box h2 {

            font-family: Georgia, serif;

            margin-bottom: 20px;
        }


        table {

            width: 100%;

            border-collapse: collapse;

            min-width: 800px;
        }


        th {

            text-align: left;

            padding: 12px 13px;

            background: #f1e6d9;

            font-size: 11px;
        }


        td {

            padding: 13px;

            border-bottom: 1px solid #eee3d8;

            font-size: 12px;

            vertical-align: middle;
        }


        /* ==================================================
           STATUS BADGE
        ================================================== */

        .badge {

            padding: 4px 10px;

            border-radius: 20px;

            font-size: 11px;

            font-weight: bold;
        }


        .badge-pending {

            background: #fff3cd;

            color: #856404;
        }


        .badge-diproses {

            background: #cce5ff;

            color: #004085;
        }


        .badge-selesai {

            background: #d4edda;

            color: #155724;
        }


        .badge-dibatalkan {

            background: #f8d7da;

            color: #721c24;
        }


        /* ==================================================
           TOMBOL AKSI
        ================================================== */

        .btn-detail {

            background: #e9c9a7;

            color: #4b2e1f;

            padding: 6px 11px;

            border-radius: 8px;

            text-decoration: none;

            font-size: 11px;

            margin-right: 4px;
        }


        .btn-hapus {

            background: #ead1cc;

            color: #7b3025;

            padding: 6px 11px;

            border-radius: 8px;

            text-decoration: none;

            font-size: 11px;
        }


        /* ==================================================
           FORM STATUS
        ================================================== */

        .status-form select {

            padding: 5px 8px;

            border: 1px solid #dfd0c3;

            border-radius: 8px;

            font-size: 11px;

            background: white;

            outline: none;
        }


        .status-form button {

            padding: 5px 10px;

            background: #4b2e1f;

            color: white;

            border: none;

            border-radius: 8px;

            font-size: 11px;

            cursor: pointer;

            margin-left: 4px;
        }


        /* ==================================================
           MODAL DETAIL
        ================================================== */

        .modal-overlay {

            position: fixed;

            inset: 0;

            background: rgba(0,0,0,0.4);

            display: flex;

            align-items: center;

            justify-content: center;

            z-index: 999;
        }


        .modal {

            background: #fffaf4;

            border-radius: 20px;

            padding: 30px;

            width: 90%;

            max-width: 540px;

            max-height: 80vh;

            overflow-y: auto;
        }


        .modal h2 {

            font-family: Georgia, serif;

            margin-bottom: 20px;
        }


        .modal table {

            min-width: auto;
        }


        .modal-close {

            display: inline-block;

            margin-top: 20px;

            padding: 10px 20px;

            background: #4b2e1f;

            color: white;

            border-radius: 20px;

            text-decoration: none;

            font-size: 12px;
        }


        /* ==================================================
           RESPONSIVE
        ================================================== */

        @media (max-width: 800px) {

            .sidebar {

                position: relative;

                width: 100%;

                height: auto;
            }


            .main {

                margin-left: 0;

                padding: 25px;
            }


            .stats {

                grid-template-columns: repeat(2, 1fr);
            }


            .header {

                flex-direction: column;

                align-items: flex-start;

                gap: 15px;
            }
        }

    </style>

</head>


<body>


    <!-- ==================================================
         SIDEBAR ADMIN
    ================================================== -->

    <aside class="sidebar">

        <div class="logo">
            ☕ Old Money Coffee
        </div>


        <div class="menu-title">MAIN MENU</div>


        <a href="index.php">📊 Dashboard</a>

        <a href="produk.php">☕ Produk</a>

        <a href="pengguna.php">👥 Customer</a>

        <a href="pesanan.php" class="active">🛒 Pesanan</a>


        <div class="menu-title">ANALYTICS</div>


        <a href="analytics.php">📈 Data Analytics</a>

        <a href="ai_insight.php">🤖 AI Business Insight</a>


        <div class="menu-title">REPORT</div>


        <a href="laporan.php">📋 Laporan</a>

        <div class="menu-title">ACCOUNT</div>
        <a href="logout.php" style="color: #ff9d9d;">🚪 Keluar (Logout)</a>

    </aside>



    <!-- ==================================================
         MAIN CONTENT
    ================================================== -->

    <main class="main">


        <!-- HEADER -->
        <div class="header">

            <div>

                <h1>Kelola Pesanan</h1>

                <p>Pantau dan kelola semua pesanan dari customer.</p>

            </div>

        </div>


        <!-- NOTIFIKASI -->
        <?php if (isset($_GET['status'])): ?>

            <div class="success">

                <?php

                if ($_GET['status'] == 'update') {

                    echo "Status pesanan berhasil diperbarui.";

                } elseif ($_GET['status'] == 'hapus') {

                    echo "Pesanan berhasil dihapus.";
                }

                ?>

            </div>

        <?php endif; ?>


        <!-- STATISTIK -->
        <section class="stats">

            <div class="stat-card">
                <h3>⏳ Pending</h3>
                <strong><?php echo $statPending; ?></strong>
            </div>

            <div class="stat-card">
                <h3>🔄 Diproses</h3>
                <strong><?php echo $statDiproses; ?></strong>
            </div>

            <div class="stat-card">
                <h3>✅ Selesai</h3>
                <strong><?php echo $statSelesai; ?></strong>
            </div>

            <div class="stat-card">
                <h3>❌ Dibatalkan</h3>
                <strong><?php echo $statDibatalkan; ?></strong>
            </div>

        </section>


        <!-- FILTER -->
        <div class="filter-bar">

            <a
                href="pesanan.php"
                class="filter-btn <?php echo $filterStatus === '' ? 'active' : ''; ?>"
            >
                Semua
            </a>

            <a
                href="pesanan.php?filter=pending"
                class="filter-btn <?php echo $filterStatus === 'pending' ? 'active' : ''; ?>"
            >
                Pending
            </a>

            <a
                href="pesanan.php?filter=diproses"
                class="filter-btn <?php echo $filterStatus === 'diproses' ? 'active' : ''; ?>"
            >
                Diproses
            </a>

            <a
                href="pesanan.php?filter=selesai"
                class="filter-btn <?php echo $filterStatus === 'selesai' ? 'active' : ''; ?>"
            >
                Selesai
            </a>

            <a
                href="pesanan.php?filter=dibatalkan"
                class="filter-btn <?php echo $filterStatus === 'dibatalkan' ? 'active' : ''; ?>"
            >
                Dibatalkan
            </a>

        </div>


        <!-- TABEL PESANAN -->
        <section class="table-box">

            <h2>Daftar Pesanan</h2>

            <table>

                <thead>
                    <tr>
                        <th>#ID</th>
                        <th>Customer</th>
                        <th>Total</th>
                        <th>Catatan</th>
                        <th>Status</th>
                        <th>Tanggal</th>
                        <th>Ubah Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    <?php

                    if (
                        $queryPesanan &&
                        mysqli_num_rows($queryPesanan) > 0
                    ):

                        while (
                            $pesanan =
                            mysqli_fetch_assoc($queryPesanan)
                        ):

                    ?>

                        <tr>

                            <!-- ID -->
                            <td>
                                <strong>#<?php echo $pesanan['id']; ?></strong>
                            </td>


                            <!-- Customer -->
                            <td>
                                <strong>
                                    <?php
                                    echo htmlspecialchars(
                                        $pesanan['customer_name'] ?? 'Guest'
                                    );
                                    ?>
                                </strong>
                                <br>
                                <small style="color:#806f63;">
                                    <?php
                                    echo htmlspecialchars(
                                        $pesanan['customer_email'] ?? ''
                                    );
                                    ?>
                                </small>
                            </td>


                            <!-- Total -->
                            <td>
                                <strong>
                                    Rp <?php
                                    echo number_format(
                                        $pesanan['total'],
                                        0,
                                        ',',
                                        '.'
                                    );
                                    ?>
                                </strong>
                            </td>


                            <!-- Catatan -->
                            <td>
                                <?php if (!empty($pesanan['catatan'])): ?>
                                    <span title="<?php echo htmlspecialchars($pesanan['catatan']); ?>"
                                          style="display:inline-block;max-width:120px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;cursor:help;color:#a45d32;font-size:12px;">
                                        📝 <?php echo htmlspecialchars($pesanan['catatan']); ?>
                                    </span>
                                <?php else: ?>
                                    <span style="color:#ccc;font-size:11px;">—</span>
                                <?php endif; ?>
                            </td>


                            <!-- Status Badge -->
                            <td>
                                <span class="badge badge-<?php
                                    echo $pesanan['status'];
                                ?>">
                                    <?php
                                    $labelStatus = [
                                        'pending'    => '⏳ Pending',
                                        'diproses'   => '🔄 Diproses',
                                        'selesai'    => '✅ Selesai',
                                        'dibatalkan' => '❌ Dibatalkan',
                                    ];
                                    echo $labelStatus[$pesanan['status']]
                                        ?? ucfirst($pesanan['status']);
                                    ?>
                                </span>
                            </td>


                            <!-- Tanggal -->
                            <td>
                                <?php
                                echo date(
                                    'd M Y H:i',
                                    strtotime($pesanan['created_at'])
                                );
                                ?>
                            </td>


                            <!-- Ubah Status -->
                            <td>
                                <form
                                    method="POST"
                                    class="status-form"
                                    style="display:flex;align-items:center;"
                                >
                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?php echo $pesanan['id']; ?>"
                                    >

                                    <select name="status">
                                        <option
                                            value="pending"
                                            <?php
                                            if ($pesanan['status'] == 'pending')
                                                echo 'selected';
                                            ?>
                                        >Pending</option>

                                        <option
                                            value="diproses"
                                            <?php
                                            if ($pesanan['status'] == 'diproses')
                                                echo 'selected';
                                            ?>
                                        >Diproses</option>

                                        <option
                                            value="selesai"
                                            <?php
                                            if ($pesanan['status'] == 'selesai')
                                                echo 'selected';
                                            ?>
                                        >Selesai</option>

                                        <option
                                            value="dibatalkan"
                                            <?php
                                            if ($pesanan['status'] == 'dibatalkan')
                                                echo 'selected';
                                            ?>
                                        >Dibatalkan</option>
                                    </select>

                                    <button
                                        type="submit"
                                        name="update_status"
                                    >
                                        ✓
                                    </button>
                                </form>
                            </td>


                            <!-- Aksi -->
                            <td>

                                <a
                                    href="pesanan.php?detail=<?php
                                        echo $pesanan['id'];
                                    ?>"
                                    class="btn-detail"
                                >
                                    Detail
                                </a>

                                <a
                                    href="pesanan.php?hapus=<?php
                                        echo $pesanan['id'];
                                    ?>"
                                    class="btn-hapus"
                                    onclick="
                                        return confirm(
                                            'Yakin ingin menghapus pesanan ini?'
                                        );
                                    "
                                >
                                    Hapus
                                </a>

                            </td>

                        </tr>

                    <?php

                        endwhile;

                    else:

                    ?>

                        <tr>
                            <td colspan="8" style="text-align:center; color:#806f63;">
                                Belum ada pesanan.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </section>


    </main>


    <!-- ==================================================
         MODAL DETAIL PESANAN
    ================================================== -->

    <?php if (isset($_GET['detail']) && !empty($detailData)): ?>

        <div class="modal-overlay">

            <div class="modal">

                <h2>Detail Pesanan #<?php echo (int) $_GET['detail']; ?></h2>

                <?php if (!empty($detailCatatan)): ?>
                <div style="background:#fff8f0;border:1px solid #e9c9a7;border-radius:12px;padding:12px 16px;margin-bottom:18px;font-size:13px;">
                    <strong style="color:#a45d32;">📝 Catatan dari customer:</strong><br>
                    <span style="color:#4b2e1f;"><?php echo htmlspecialchars($detailCatatan); ?></span>
                </div>
                <?php endif; ?>

                <table>

                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th>Jumlah</th>
                            <th>Harga Satuan</th>
                            <th>Subtotal</th>
                            <th>Rating</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($detailData as $item): ?>

                            <tr>
                                <td>
                                    <?php
                                    echo htmlspecialchars(
                                        $item['product_name'] ?? '-'
                                    );
                                    ?>
                                </td>
                                <td><?php echo $item['jumlah']; ?></td>
                                <td>
                                    Rp <?php
                                    echo number_format(
                                        $item['harga'],
                                        0,
                                        ',',
                                        '.'
                                    );
                                    ?>
                                </td>
                                <td>
                                    <strong>
                                        Rp <?php
                                        echo number_format(
                                            $item['subtotal'],
                                            0,
                                            ',',
                                            '.'
                                        );
                                        ?>
                                    </strong>
                                </td>
                                <td>
                                    <?php if (!empty($item['rating'])): ?>
                                        <span style="color:#e8a930;font-size:14px;">
                                            <?php echo str_repeat('★', (int)$item['rating']) . str_repeat('☆', 5 - (int)$item['rating']); ?>
                                        </span>
                                        <?php if (!empty($item['ulasan'])): ?>
                                        <br><small style="color:#806f63;">"<?php echo htmlspecialchars($item['ulasan']); ?>"</small>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span style="color:#ccc;font-size:12px;">Belum dirating</span>
                                    <?php endif; ?>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

                <a
                    href="pesanan.php<?php
                        echo $filterStatus ? '?filter=' . $filterStatus : '';
                    ?>"
                    class="modal-close"
                >
                    ← Tutup
                </a>

            </div>

        </div>

    <?php endif; ?>


</body>

</html>
