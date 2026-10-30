<?php

// ==========================================================
// OLD MONEY COFFEE
// ADMIN - LAPORAN PENJUALAN
// ==========================================================

require_once "../config/database.php";
require_once "auth_check.php";


// ==========================================================
// FILTER PERIODE
// ==========================================================

$periode = isset($_GET['periode']) ? $_GET['periode'] : 'bulan';

// Tentukan rentang waktu berdasarkan filter
switch ($periode) {

    case 'hari':
        $whereDate = "AND DATE(transaksi.created_at) = CURDATE()";
        $labelPeriode = "Hari Ini";
        break;

    case 'minggu':
        $whereDate = "AND transaksi.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
        $labelPeriode = "7 Hari Terakhir";
        break;

    case 'tahun':
        $whereDate = "AND YEAR(transaksi.created_at) = YEAR(NOW())";
        $labelPeriode = "Tahun Ini";
        break;

    case 'bulan':
    default:
        $whereDate = "AND MONTH(transaksi.created_at) = MONTH(NOW())
                      AND YEAR(transaksi.created_at) = YEAR(NOW())";
        $labelPeriode = "Bulan Ini";
        $periode = 'bulan';
        break;
}


// ==========================================================
// RINGKASAN PENDAPATAN
// ==========================================================

$ringkasan = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT
        COUNT(*) AS total_transaksi,
        COALESCE(SUM(total), 0) AS total_pendapatan,
        COALESCE(AVG(total), 0) AS rata_rata
     FROM transaksi
     WHERE status = 'selesai'
     $whereDate"
));

$totalTransaksiPeriode = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total
     FROM transaksi
     WHERE 1=1 $whereDate"
))['total'];


// ==========================================================
// PRODUK TERLARIS PERIODE INI
// ==========================================================

$queryTerlaris = mysqli_query(
    $conn,
    "SELECT
        products.name,
        SUM(detail_transaksi.jumlah) AS total_terjual,
        SUM(detail_transaksi.jumlah * detail_transaksi.harga)
            AS total_revenue
     FROM detail_transaksi
     INNER JOIN products
     ON products.id = detail_transaksi.produk_id
     INNER JOIN transaksi
     ON transaksi.id = detail_transaksi.transaksi_id
     WHERE transaksi.status = 'selesai'
     $whereDate
     GROUP BY products.id, products.name
     ORDER BY total_terjual DESC
     LIMIT 10"
);


// ==========================================================
// TRANSAKSI PER HARI (GRAFIK)
// ==========================================================

$queryGrafik = mysqli_query(
    $conn,
    "SELECT
        DATE(created_at) AS tanggal,
        COUNT(*) AS jumlah_transaksi,
        COALESCE(SUM(total), 0) AS pendapatan
     FROM transaksi
     WHERE status = 'selesai'
     $whereDate
     GROUP BY DATE(created_at)
     ORDER BY tanggal ASC
     LIMIT 30"
);

$grafikData  = [];
$grafikLabel = [];

while ($row = mysqli_fetch_assoc($queryGrafik)) {

    $grafikLabel[] = date('d M', strtotime($row['tanggal']));

    $grafikData[] = (int) $row['pendapatan'];
}


// ==========================================================
// RIWAYAT TRANSAKSI
// ==========================================================

$queryRiwayat = mysqli_query(
    $conn,
    "SELECT
        transaksi.id,
        transaksi.total,
        transaksi.status,
        transaksi.created_at,
        users.name AS customer_name
     FROM transaksi
     LEFT JOIN users ON users.id = transaksi.customer_id
     WHERE 1=1 $whereDate
     ORDER BY transaksi.created_at DESC
     LIMIT 50"
);

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Laporan Penjualan | Old Money Coffee</title>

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

            flex-wrap: wrap;

            gap: 15px;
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
           FILTER PERIODE
        ================================================== */

        .periode-bar {

            display: flex;

            gap: 8px;

            margin-bottom: 25px;

            flex-wrap: wrap;
        }


        .periode-btn {

            padding: 8px 18px;

            border-radius: 20px;

            border: 1px solid #eadccd;

            background: white;

            color: #4b2e1f;

            text-decoration: none;

            font-size: 12px;

            transition: 0.2s;
        }


        .periode-btn:hover,
        .periode-btn.active {

            background: #4b2e1f;

            color: white;

            border-color: #4b2e1f;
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

            padding: 20px;
        }


        .stat-card h3 {

            font-size: 11px;

            color: #806f63;

            font-weight: normal;

            margin-bottom: 7px;
        }


        .stat-card strong {

            font-size: 20px;

            color: #4b2e1f;

            display: block;
        }


        /* ==================================================
           GRID KONTEN
        ================================================== */

        .content-grid {

            display: grid;

            grid-template-columns: 1.3fr 1fr;

            gap: 20px;

            margin-bottom: 25px;
        }


        /* ==================================================
           PANEL
        ================================================== */

        .panel {

            background: #fffaf4;

            border: 1px solid #eadccd;

            border-radius: 20px;

            padding: 25px;
        }


        .panel h2 {

            font-family: Georgia, serif;

            font-size: 20px;

            margin-bottom: 20px;
        }


        /* ==================================================
           CHART
        ================================================== */

        .chart-container {

            position: relative;

            height: 220px;
        }


        /* ==================================================
           TABEL PRODUK TERLARIS
        ================================================== */

        .rank-item {

            display: flex;

            align-items: center;

            gap: 12px;

            padding: 12px 0;

            border-bottom: 1px solid #eee3d8;
        }


        .rank-item:last-child {

            border-bottom: none;
        }


        .rank-num {

            width: 28px;

            height: 28px;

            border-radius: 50%;

            background: #4b2e1f;

            color: white;

            display: flex;

            align-items: center;

            justify-content: center;

            font-size: 12px;

            font-weight: bold;

            flex-shrink: 0;
        }


        .rank-name {

            flex: 1;

            font-size: 13px;

            font-weight: bold;
        }


        .rank-sold {

            font-size: 12px;

            color: #a45d32;

            font-weight: bold;
        }


        /* ==================================================
           TABEL RIWAYAT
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

            min-width: 600px;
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
        }


        /* ==================================================
           BADGE STATUS
        ================================================== */

        .badge {

            padding: 3px 10px;

            border-radius: 20px;

            font-size: 11px;

            font-weight: bold;
        }


        .badge-pending    { background: #fff3cd; color: #856404; }
        .badge-diproses   { background: #cce5ff; color: #004085; }
        .badge-selesai    { background: #d4edda; color: #155724; }
        .badge-dibatalkan { background: #f8d7da; color: #721c24; }


        /* ==================================================
           TOMBOL CETAK
        ================================================== */

        .btn-cetak {

            padding: 10px 22px;

            background: #4b2e1f;

            color: white;

            border: none;

            border-radius: 20px;

            cursor: pointer;

            font-size: 12px;

            font-weight: bold;
        }


        .btn-cetak:hover {

            background: #7b4a2d;
        }


        /* ==================================================
           RESPONSIVE
        ================================================== */

        @media (max-width: 1000px) {

            .stats {

                grid-template-columns: repeat(2, 1fr);
            }


            .content-grid {

                grid-template-columns: 1fr;
            }
        }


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
        }


        @media print {

            .sidebar,
            .periode-bar,
            .btn-cetak {
                display: none !important;
            }


            .main {
                margin-left: 0;
                padding: 20px;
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

        <a href="pesanan.php">🛒 Pesanan</a>


        <div class="menu-title">ANALYTICS</div>


        <a href="analytics.php">📈 Data Analytics</a>

        <a href="ai_insight.php">🤖 AI Business Insight</a>


        <div class="menu-title">REPORT</div>


        <a href="laporan.php" class="active">📋 Laporan</a>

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

                <h1>📋 Laporan Penjualan</h1>

                <p>
                    Data penjualan <?php echo $labelPeriode; ?> —
                    Old Money Coffee
                </p>

            </div>

            <button
                class="btn-cetak"
                onclick="window.print()"
            >
                🖨️ Cetak Laporan
            </button>

        </div>


        <!-- FILTER PERIODE -->
        <div class="periode-bar">

            <a
                href="laporan.php?periode=hari"
                class="periode-btn <?php
                    echo $periode === 'hari' ? 'active' : '';
                ?>"
            >
                Hari Ini
            </a>

            <a
                href="laporan.php?periode=minggu"
                class="periode-btn <?php
                    echo $periode === 'minggu' ? 'active' : '';
                ?>"
            >
                7 Hari Terakhir
            </a>

            <a
                href="laporan.php?periode=bulan"
                class="periode-btn <?php
                    echo $periode === 'bulan' ? 'active' : '';
                ?>"
            >
                Bulan Ini
            </a>

            <a
                href="laporan.php?periode=tahun"
                class="periode-btn <?php
                    echo $periode === 'tahun' ? 'active' : '';
                ?>"
            >
                Tahun Ini
            </a>

        </div>


        <!-- STATISTIK -->
        <section class="stats">

            <div class="stat-card">
                <h3>💰 Total Pendapatan</h3>
                <strong>
                    Rp <?php
                    echo number_format(
                        $ringkasan['total_pendapatan'],
                        0, ',', '.'
                    );
                    ?>
                </strong>
            </div>

            <div class="stat-card">
                <h3>✅ Transaksi Selesai</h3>
                <strong><?php echo $ringkasan['total_transaksi']; ?></strong>
            </div>

            <div class="stat-card">
                <h3>📦 Semua Transaksi</h3>
                <strong><?php echo $totalTransaksiPeriode; ?></strong>
            </div>

            <div class="stat-card">
                <h3>📊 Rata-rata/Transaksi</h3>
                <strong>
                    Rp <?php
                    echo number_format(
                        $ringkasan['rata_rata'],
                        0, ',', '.'
                    );
                    ?>
                </strong>
            </div>

        </section>


        <!-- GRAFIK + PRODUK TERLARIS -->
        <section class="content-grid">


            <!-- GRAFIK PENDAPATAN -->
            <div class="panel">

                <h2>📈 Grafik Pendapatan</h2>

                <?php if (!empty($grafikData)): ?>

                    <div class="chart-container">
                        <canvas id="chartPendapatan"></canvas>
                    </div>

                <?php else: ?>

                    <p style="color:#806f63; font-size:13px;">
                        Belum ada data pendapatan untuk periode ini.
                    </p>

                <?php endif; ?>

            </div>


            <!-- PRODUK TERLARIS -->
            <div class="panel">

                <h2>☕ Produk Terlaris</h2>

                <?php

                $no = 1;

                if (
                    $queryTerlaris &&
                    mysqli_num_rows($queryTerlaris) > 0
                ):

                    while ($item = mysqli_fetch_assoc($queryTerlaris)):

                ?>

                    <div class="rank-item">

                        <div class="rank-num">
                            <?php echo $no++; ?>
                        </div>

                        <div class="rank-name">
                            <?php
                            echo htmlspecialchars($item['name']);
                            ?>
                            <br>
                            <small style="color:#806f63; font-weight:normal;">
                                Revenue: Rp <?php
                                echo number_format(
                                    $item['total_revenue'],
                                    0, ',', '.'
                                );
                                ?>
                            </small>
                        </div>

                        <div class="rank-sold">
                            <?php echo $item['total_terjual']; ?> terjual
                        </div>

                    </div>

                <?php

                    endwhile;

                else:

                ?>

                    <p style="color:#806f63; font-size:13px;">
                        Belum ada data penjualan.
                    </p>

                <?php endif; ?>

            </div>


        </section>


        <!-- RIWAYAT TRANSAKSI -->
        <section class="table-box">

            <h2>🧾 Riwayat Transaksi — <?php echo $labelPeriode; ?></h2>

            <table>

                <thead>
                    <tr>
                        <th>#ID</th>
                        <th>Customer</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Tanggal</th>
                    </tr>
                </thead>

                <tbody>

                    <?php

                    if (
                        $queryRiwayat &&
                        mysqli_num_rows($queryRiwayat) > 0
                    ):

                        while (
                            $row =
                            mysqli_fetch_assoc($queryRiwayat)
                        ):

                    ?>

                        <tr>

                            <td>
                                <strong>#<?php echo $row['id']; ?></strong>
                            </td>

                            <td>
                                <?php
                                echo htmlspecialchars(
                                    $row['customer_name'] ?? 'Guest'
                                );
                                ?>
                            </td>

                            <td>
                                <strong>
                                    Rp <?php
                                    echo number_format(
                                        $row['total'],
                                        0, ',', '.'
                                    );
                                    ?>
                                </strong>
                            </td>

                            <td>
                                <span class="badge badge-<?php
                                    echo $row['status'];
                                ?>">
                                    <?php

                                    $label = [
                                        'pending'    => '⏳ Pending',
                                        'diproses'   => '🔄 Diproses',
                                        'selesai'    => '✅ Selesai',
                                        'dibatalkan' => '❌ Dibatalkan',
                                    ];

                                    echo $label[$row['status']]
                                        ?? ucfirst($row['status']);

                                    ?>
                                </span>
                            </td>

                            <td>
                                <?php
                                echo date(
                                    'd M Y H:i',
                                    strtotime($row['created_at'])
                                );
                                ?>
                            </td>

                        </tr>

                    <?php

                        endwhile;

                    else:

                    ?>

                        <tr>
                            <td
                                colspan="5"
                                style="text-align:center; color:#806f63;"
                            >
                                Belum ada transaksi pada periode ini.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </section>


    </main>


    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <script>

        // Data grafik dari PHP
        const labels = <?php
            echo json_encode($grafikLabel);
        ?>;

        const data = <?php
            echo json_encode($grafikData);
        ?>;


        // Buat grafik jika ada data
        if (labels.length > 0) {

            const ctx = document.getElementById(
                'chartPendapatan'
            ).getContext('2d');


            new Chart(ctx, {

                type: 'line',

                data: {

                    labels: labels,

                    datasets: [{

                        label: 'Pendapatan (Rp)',

                        data: data,

                        borderColor: '#a45d32',

                        backgroundColor: 'rgba(164, 93, 50, 0.1)',

                        borderWidth: 2,

                        pointBackgroundColor: '#a45d32',

                        pointRadius: 4,

                        tension: 0.3,

                        fill: true
                    }]
                },

                options: {

                    responsive: true,

                    maintainAspectRatio: false,

                    plugins: {

                        legend: {
                            display: false
                        },

                        tooltip: {

                            callbacks: {

                                label: function(context) {

                                    return 'Rp ' +
                                        context.parsed.y.toLocaleString('id-ID');
                                }
                            }
                        }
                    },

                    scales: {

                        y: {

                            beginAtZero: true,

                            ticks: {

                                callback: function(value) {

                                    if (value >= 1000000) {

                                        return 'Rp ' +
                                            (value / 1000000).toFixed(1) + 'jt';

                                    } else if (value >= 1000) {

                                        return 'Rp ' +
                                            (value / 1000).toFixed(0) + 'rb';

                                    }

                                    return 'Rp ' + value;
                                }
                            }
                        }
                    }
                }
            });
        }

    </script>


</body>

</html>
