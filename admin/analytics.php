<?php

// ==========================================================
// OLD MONEY COFFEE
// ADMIN - DATA ANALYTICS
// ==========================================================

require_once "../config/database.php";
require_once "auth_check.php";


// ==========================================================
// DATA PENJUALAN PER BULAN (12 BULAN TERAKHIR)
// ==========================================================

$queryBulanan = mysqli_query(
    $conn,
    "SELECT
        DATE_FORMAT(created_at, '%b %Y') AS bulan,
        DATE_FORMAT(created_at, '%Y-%m') AS bulan_sort,
        COUNT(*) AS jumlah_transaksi,
        COALESCE(SUM(total), 0) AS pendapatan
     FROM transaksi
     WHERE status = 'selesai'
     AND created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
     GROUP BY DATE_FORMAT(created_at, '%Y-%m'), DATE_FORMAT(created_at, '%b %Y')
     ORDER BY bulan_sort ASC"
);

$bulanLabel = [];
$bulanData  = [];
$bulanTrx   = [];

while ($row = mysqli_fetch_assoc($queryBulanan)) {
    $bulanLabel[] = $row['bulan'];
    $bulanData[]  = (int) $row['pendapatan'];
    $bulanTrx[]   = (int) $row['jumlah_transaksi'];
}


// ==========================================================
// PENJUALAN PER KATEGORI
// ==========================================================

$queryKategori = mysqli_query(
    $conn,
    "SELECT
        categories.name AS kategori,
        SUM(detail_transaksi.jumlah) AS total_terjual,
        SUM(detail_transaksi.jumlah * detail_transaksi.harga)
            AS revenue
     FROM detail_transaksi
     JOIN products ON products.id = detail_transaksi.produk_id
     JOIN categories ON categories.id = products.category_id
     JOIN transaksi ON transaksi.id = detail_transaksi.transaksi_id
     WHERE transaksi.status = 'selesai'
     GROUP BY categories.id, categories.name
     ORDER BY total_terjual DESC"
);

$kategoriLabel   = [];
$kategoriData    = [];
$kategoriRevenue = [];

while ($row = mysqli_fetch_assoc($queryKategori)) {
    $kategoriLabel[]   = $row['kategori'];
    $kategoriData[]    = (int) $row['total_terjual'];
    $kategoriRevenue[] = (int) $row['revenue'];
}


// ==========================================================
// DISTRIBUSI STATUS PESANAN
// ==========================================================

$queryStatus = mysqli_query(
    $conn,
    "SELECT status, COUNT(*) AS total
     FROM transaksi
     GROUP BY status"
);

$statusLabel = [];
$statusData  = [];

while ($row = mysqli_fetch_assoc($queryStatus)) {
    $statusLabel[] = ucfirst($row['status']);
    $statusData[]  = (int) $row['total'];
}


// ==========================================================
// STATISTIK KESELURUHAN
// ==========================================================

$totalRevenue = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COALESCE(SUM(total), 0) AS total
     FROM transaksi WHERE status = 'selesai'"
))['total'];

$totalTrx = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM transaksi"
))['total'];

$totalCustomer = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM users WHERE role = 'user'"
))['total'];

$totalProduk = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM products"
))['total'];


// ==========================================================
// JAM PALING RAMAI
// ==========================================================

$queryJam = mysqli_query(
    $conn,
    "SELECT
        HOUR(created_at) AS jam,
        COUNT(*) AS total
     FROM transaksi
     GROUP BY HOUR(created_at)
     ORDER BY jam ASC"
);

$jamLabel = [];
$jamData  = [];

while ($row = mysqli_fetch_assoc($queryJam)) {
    $jamLabel[] = $row['jam'] . ':00';
    $jamData[]  = (int) $row['total'];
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

    <title>Data Analytics | Old Money Coffee</title>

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


        .main {

            margin-left: 240px;
            padding: 35px 45px;
        }


        .header {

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


        /* Statistik */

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


        .stat-card .icon {

            font-size: 22px;
            margin-bottom: 8px;
        }


        .stat-card h3 {

            font-size: 11px;
            color: #806f63;
            font-weight: normal;
            margin-bottom: 5px;
        }


        .stat-card strong {

            font-size: 20px;
            color: #4b2e1f;
        }


        /* Grid grafik */

        .chart-grid {

            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }


        .chart-full {

            margin-bottom: 20px;
        }


        .panel {

            background: #fffaf4;
            border: 1px solid #eadccd;
            border-radius: 20px;
            padding: 25px;
        }


        .panel h2 {

            font-family: Georgia, serif;
            font-size: 18px;
            margin-bottom: 20px;
        }


        .chart-box {

            position: relative;
            height: 250px;
        }


        .chart-box-sm {

            position: relative;
            height: 200px;
        }


        @media (max-width: 1100px) {

            .stats { grid-template-columns: repeat(2, 1fr); }
            .chart-grid { grid-template-columns: 1fr; }
        }


        @media (max-width: 800px) {

            .sidebar { position: relative; width: 100%; height: auto; }
            .main { margin-left: 0; padding: 25px; }
        }

    </style>

</head>


<body>


    <aside class="sidebar">

        <div class="logo">☕ Old Money Coffee</div>

        <div class="menu-title">MAIN MENU</div>

        <a href="index.php">📊 Dashboard</a>
        <a href="produk.php">☕ Produk</a>
        <a href="pengguna.php">👥 Customer</a>
        <a href="pesanan.php">🛒 Pesanan</a>

        <div class="menu-title">ANALYTICS</div>

        <a href="analytics.php" class="active">📈 Data Analytics</a>
        <a href="ai_insight.php">🤖 AI Business Insight</a>

        <div class="menu-title">REPORT</div>

        <a href="laporan.php">📋 Laporan</a>

        <div class="menu-title">ACCOUNT</div>
        <a href="logout.php" style="color: #ff9d9d;">🚪 Keluar (Logout)</a>

    </aside>


    <main class="main">


        <div class="header">
            <h1>📈 Data Analytics</h1>
            <p>Visualisasi data bisnis Old Money Coffee secara menyeluruh.</p>
        </div>


        <!-- STATISTIK -->
        <section class="stats">

            <div class="stat-card">
                <div class="icon">💰</div>
                <h3>Total Pendapatan</h3>
                <strong>
                    Rp <?php
                    echo number_format($totalRevenue, 0, ',', '.');
                    ?>
                </strong>
            </div>

            <div class="stat-card">
                <div class="icon">🛒</div>
                <h3>Total Transaksi</h3>
                <strong><?php echo $totalTrx; ?></strong>
            </div>

            <div class="stat-card">
                <div class="icon">👥</div>
                <h3>Total Customer</h3>
                <strong><?php echo $totalCustomer; ?></strong>
            </div>

            <div class="stat-card">
                <div class="icon">☕</div>
                <h3>Total Produk</h3>
                <strong><?php echo $totalProduk; ?></strong>
            </div>

        </section>


        <!-- GRAFIK PENDAPATAN BULANAN -->
        <div class="chart-full">
            <div class="panel">
                <h2>💰 Pendapatan 12 Bulan Terakhir</h2>
                <div class="chart-box">
                    <canvas id="chartBulanan"></canvas>
                </div>
            </div>
        </div>


        <!-- GRID: KATEGORI + STATUS + JAM -->
        <div class="chart-grid">

            <div class="panel">
                <h2>📦 Penjualan per Kategori</h2>
                <div class="chart-box-sm">
                    <canvas id="chartKategori"></canvas>
                </div>
            </div>

            <div class="panel">
                <h2>📊 Distribusi Status Pesanan</h2>
                <div class="chart-box-sm">
                    <canvas id="chartStatus"></canvas>
                </div>
            </div>

            <div class="panel">
                <h2>⏰ Jam Paling Ramai</h2>
                <div class="chart-box-sm">
                    <canvas id="chartJam"></canvas>
                </div>
            </div>

            <div class="panel">
                <h2>📈 Jumlah Transaksi per Bulan</h2>
                <div class="chart-box-sm">
                    <canvas id="chartTrxBulanan"></canvas>
                </div>
            </div>

        </div>


    </main>


    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <script>

        // ================================================
        // DATA DARI PHP
        // ================================================

        const bulanLabel = <?php echo json_encode($bulanLabel); ?>;
        const bulanData  = <?php echo json_encode($bulanData); ?>;
        const bulanTrx   = <?php echo json_encode($bulanTrx); ?>;

        const kategoriLabel   = <?php echo json_encode($kategoriLabel); ?>;
        const kategoriData    = <?php echo json_encode($kategoriData); ?>;

        const statusLabel = <?php echo json_encode($statusLabel); ?>;
        const statusData  = <?php echo json_encode($statusData); ?>;

        const jamLabel = <?php echo json_encode($jamLabel); ?>;
        const jamData  = <?php echo json_encode($jamData); ?>;


        // ================================================
        // GRAFIK PENDAPATAN BULANAN
        // ================================================

        new Chart(
            document.getElementById('chartBulanan'),
            {
                type: 'bar',
                data: {
                    labels: bulanLabel,
                    datasets: [{
                        label: 'Pendapatan',
                        data: bulanData,
                        backgroundColor: 'rgba(75, 46, 31, 0.75)',
                        borderRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: ctx => 'Rp ' + ctx.parsed.y.toLocaleString('id-ID')
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: v => v >= 1000000
                                    ? 'Rp' + (v/1000000).toFixed(1) + 'jt'
                                    : 'Rp' + (v/1000).toFixed(0) + 'rb'
                            }
                        }
                    }
                }
            }
        );


        // ================================================
        // GRAFIK KATEGORI
        // ================================================

        new Chart(
            document.getElementById('chartKategori'),
            {
                type: 'doughnut',
                data: {
                    labels: kategoriLabel,
                    datasets: [{
                        data: kategoriData,
                        backgroundColor: [
                            '#4b2e1f', '#a45d32', '#e9c9a7',
                            '#d4956a', '#7b4a2d', '#c8956c'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'right' }
                    }
                }
            }
        );


        // ================================================
        // GRAFIK STATUS
        // ================================================

        const statusColors = {
            'Pending':    '#ffc107',
            'Diproses':   '#17a2b8',
            'Selesai':    '#28a745',
            'Dibatalkan': '#dc3545'
        };

        new Chart(
            document.getElementById('chartStatus'),
            {
                type: 'pie',
                data: {
                    labels: statusLabel,
                    datasets: [{
                        data: statusData,
                        backgroundColor: statusLabel.map(
                            s => statusColors[s] || '#aaa'
                        )
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'right' }
                    }
                }
            }
        );


        // ================================================
        // GRAFIK JAM RAMAI
        // ================================================

        new Chart(
            document.getElementById('chartJam'),
            {
                type: 'bar',
                data: {
                    labels: jamLabel,
                    datasets: [{
                        label: 'Jumlah Transaksi',
                        data: jamData,
                        backgroundColor: 'rgba(164, 93, 50, 0.7)',
                        borderRadius: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: { y: { beginAtZero: true } }
                }
            }
        );


        // ================================================
        // GRAFIK TRANSAKSI BULANAN
        // ================================================

        new Chart(
            document.getElementById('chartTrxBulanan'),
            {
                type: 'line',
                data: {
                    labels: bulanLabel,
                    datasets: [{
                        label: 'Transaksi',
                        data: bulanTrx,
                        borderColor: '#a45d32',
                        backgroundColor: 'rgba(164, 93, 50, 0.1)',
                        borderWidth: 2,
                        tension: 0.3,
                        fill: true,
                        pointBackgroundColor: '#a45d32',
                        pointRadius: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true } }
                }
            }
        );

    </script>


</body>

</html>
