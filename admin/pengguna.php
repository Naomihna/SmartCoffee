<?php

// ==========================================================
// OLD MONEY COFFEE
// ADMIN - KELOLA PENGGUNA / CUSTOMER
// ==========================================================

require_once "../config/database.php";
require_once "auth_check.php";


// ==========================================================
// PROSES HAPUS PENGGUNA
// ==========================================================

if (isset($_GET['hapus'])) {

    $id = (int) $_GET['hapus'];

    // Jangan hapus admin
    $cek = mysqli_fetch_assoc(mysqli_query(
        $conn,
        "SELECT role FROM users WHERE id = $id"
    ));

    if ($cek && $cek['role'] !== 'admin') {

        mysqli_query(
            $conn,
            "DELETE FROM users WHERE id = $id"
        );
    }

    header("Location: pengguna.php?status=hapus");
    exit;
}


// ==========================================================
// PROSES RESET PASSWORD
// ==========================================================

if (isset($_POST['reset_password'])) {

    $id          = (int) $_POST['id'];
    $newPassword = password_hash('password123', PASSWORD_DEFAULT);

    mysqli_query(
        $conn,
        "UPDATE users
         SET password = '$newPassword'
         WHERE id = $id AND role = 'user'"
    );

    header("Location: pengguna.php?status=reset");
    exit;
}


// ==========================================================
// PENCARIAN
// ==========================================================

$search = isset($_GET['cari']) ? trim($_GET['cari']) : '';

$whereClause = "WHERE role = 'user'";

if ($search !== '') {

    $searchSafe = mysqli_real_escape_string($conn, $search);

    $whereClause .=
        " AND (name LIKE '%$searchSafe%'
          OR email LIKE '%$searchSafe%')";
}


// ==========================================================
// MENGAMBIL DATA PENGGUNA
// ==========================================================

$queryPengguna = mysqli_query(
    $conn,
    "SELECT
        users.id,
        users.name,
        users.email,
        users.created_at,
        COUNT(transaksi.id) AS total_pesanan,
        COALESCE(SUM(
            CASE WHEN transaksi.status = 'selesai'
            THEN transaksi.total ELSE 0 END
        ), 0) AS total_belanja
     FROM users
     LEFT JOIN transaksi
     ON transaksi.customer_id = users.id
     $whereClause
     GROUP BY users.id
     ORDER BY users.created_at DESC"
);


// ==========================================================
// TOTAL CUSTOMER
// ==========================================================

$totalCustomer = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM users WHERE role = 'user'"
))['total'];

$customerBaru = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM users
     WHERE role = 'user'
     AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)"
))['total'];

$totalBelanja = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COALESCE(SUM(t.total), 0) AS total
     FROM transaksi t
     JOIN users u ON u.id = t.customer_id
     WHERE u.role = 'user' AND t.status = 'selesai'"
))['total'];

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Kelola Customer | Old Money Coffee</title>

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

            grid-template-columns: repeat(3, 1fr);

            gap: 15px;

            margin-bottom: 25px;
        }


        .stat-card {

            background: #fffaf4;

            border: 1px solid #eadccd;

            border-radius: 15px;

            padding: 20px;
        }


        .stat-card h3 {

            font-size: 11px;

            color: #806f63;

            font-weight: normal;

            margin-bottom: 7px;
        }


        .stat-card strong {

            font-size: 24px;

            color: #4b2e1f;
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
           PENCARIAN
        ================================================== */

        .search-bar {

            display: flex;

            gap: 10px;

            margin-bottom: 20px;
        }


        .search-bar input {

            flex: 1;

            padding: 11px 15px;

            border: 1px solid #dfd0c3;

            border-radius: 25px;

            background: white;

            outline: none;

            font-size: 13px;
        }


        .search-bar button {

            padding: 11px 22px;

            background: #4b2e1f;

            color: white;

            border: none;

            border-radius: 25px;

            cursor: pointer;

            font-size: 13px;
        }


        .search-bar a {

            padding: 11px 18px;

            background: #eadccd;

            color: #4b2e1f;

            border-radius: 25px;

            text-decoration: none;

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

            min-width: 750px;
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
           AVATAR
        ================================================== */

        .avatar {

            width: 36px;

            height: 36px;

            border-radius: 50%;

            background: #4b2e1f;

            color: white;

            display: flex;

            align-items: center;

            justify-content: center;

            font-size: 14px;

            font-weight: bold;
        }


        /* ==================================================
           TOMBOL
        ================================================== */

        .btn-reset {

            background: #e9c9a7;

            color: #4b2e1f;

            padding: 6px 11px;

            border: none;

            border-radius: 8px;

            font-size: 11px;

            cursor: pointer;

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

                grid-template-columns: 1fr;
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

        <a href="pengguna.php" class="active">👥 Customer</a>

        <a href="pesanan.php">🛒 Pesanan</a>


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

                <h1>Kelola Customer</h1>

                <p>Pantau data dan aktivitas customer Old Money Coffee.</p>

            </div>

        </div>


        <!-- NOTIFIKASI -->
        <?php if (isset($_GET['status'])): ?>

            <div class="success">

                <?php

                if ($_GET['status'] == 'hapus') {

                    echo "Customer berhasil dihapus.";

                } elseif ($_GET['status'] == 'reset') {

                    echo "Password customer berhasil direset ke: password123";
                }

                ?>

            </div>

        <?php endif; ?>


        <!-- STATISTIK -->
        <section class="stats">

            <div class="stat-card">
                <h3>👥 Total Customer</h3>
                <strong><?php echo $totalCustomer; ?></strong>
            </div>

            <div class="stat-card">
                <h3>🆕 Customer Baru (30 hari)</h3>
                <strong><?php echo $customerBaru; ?></strong>
            </div>

            <div class="stat-card">
                <h3>💰 Total Belanja Customer</h3>
                <strong>
                    Rp <?php
                    echo number_format(
                        $totalBelanja,
                        0,
                        ',',
                        '.'
                    );
                    ?>
                </strong>
            </div>

        </section>


        <!-- PENCARIAN -->
        <form method="GET" class="search-bar">

            <input
                type="text"
                name="cari"
                placeholder="Cari nama atau email customer..."
                value="<?php echo htmlspecialchars($search); ?>"
            >

            <button type="submit">🔍 Cari</button>

            <?php if ($search): ?>
                <a href="pengguna.php">✕ Reset</a>
            <?php endif; ?>

        </form>


        <!-- TABEL CUSTOMER -->
        <section class="table-box">

            <h2>Daftar Customer</h2>

            <table>

                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Email</th>
                        <th>Total Pesanan</th>
                        <th>Total Belanja</th>
                        <th>Bergabung</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    <?php

                    if (
                        $queryPengguna &&
                        mysqli_num_rows($queryPengguna) > 0
                    ):

                        while (
                            $user =
                            mysqli_fetch_assoc($queryPengguna)
                        ):

                    ?>

                        <tr>

                            <!-- Customer -->
                            <td>
                                <div style="display:flex; align-items:center; gap:10px;">
                                    <div class="avatar">
                                        <?php
                                        echo strtoupper(
                                            substr($user['name'], 0, 1)
                                        );
                                        ?>
                                    </div>
                                    <strong>
                                        <?php
                                        echo htmlspecialchars($user['name']);
                                        ?>
                                    </strong>
                                </div>
                            </td>


                            <!-- Email -->
                            <td style="color:#806f63;">
                                <?php
                                echo htmlspecialchars($user['email']);
                                ?>
                            </td>


                            <!-- Total Pesanan -->
                            <td>
                                <strong>
                                    <?php echo $user['total_pesanan']; ?>
                                </strong>
                                pesanan
                            </td>


                            <!-- Total Belanja -->
                            <td>
                                <strong style="color:#4b2e1f;">
                                    Rp <?php
                                    echo number_format(
                                        $user['total_belanja'],
                                        0,
                                        ',',
                                        '.'
                                    );
                                    ?>
                                </strong>
                            </td>


                            <!-- Tanggal Bergabung -->
                            <td>
                                <?php
                                echo date(
                                    'd M Y',
                                    strtotime($user['created_at'])
                                );
                                ?>
                            </td>


                            <!-- Aksi -->
                            <td>

                                <!-- Reset Password -->
                                <form
                                    method="POST"
                                    style="display:inline;"
                                    onsubmit="
                                        return confirm(
                                            'Reset password customer ini ke password123?'
                                        );
                                    "
                                >
                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?php echo $user['id']; ?>"
                                    >
                                    <button
                                        type="submit"
                                        name="reset_password"
                                        class="btn-reset"
                                    >
                                        Reset PW
                                    </button>
                                </form>


                                <!-- Hapus -->
                                <a
                                    href="pengguna.php?hapus=<?php
                                        echo $user['id'];
                                    ?>"
                                    class="btn-hapus"
                                    onclick="
                                        return confirm(
                                            'Yakin ingin menghapus customer ini?'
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
                            <td colspan="6" style="text-align:center; color:#806f63;">

                                <?php if ($search): ?>
                                    Tidak ditemukan customer dengan kata kunci
                                    "<?php echo htmlspecialchars($search); ?>".
                                <?php else: ?>
                                    Belum ada customer terdaftar.
                                <?php endif; ?>

                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </section>


    </main>


</body>

</html>
