<?php

// ==========================================================
// OLD MONEY COFFEE
// ADMIN - SMART AI BUSINESS INSIGHT & DATA SCIENCE CONSOLE
// ==========================================================

$etlStartTime = microtime(true);
require_once "../config/database.php";
require_once "auth_check.php";

// ==========================================================
// 1. PENGAMBILAN DATA REAL-TIME & ETL PIPELINE
// ==========================================================

$totalPendapatan = (float) (mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COALESCE(SUM(total), 0) AS total FROM transaksi WHERE status = 'selesai'"
))['total'] ?? 0);

$totalTransaksi = (int) (mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM transaksi"
))['total'] ?? 0);

$transaksiSelesai = (int) (mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM transaksi WHERE status = 'selesai'"
))['total'] ?? 0);

$transaksiPending = (int) (mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM transaksi WHERE status = 'pending'"
))['total'] ?? 0);

$transaksiBatal = (int) (mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM transaksi WHERE status = 'dibatalkan'"
))['total'] ?? 0);

$rataRataTransaksi = $transaksiSelesai > 0 ? round($totalPendapatan / $transaksiSelesai) : 0;
$conversionRate    = $totalTransaksi > 0 ? round(($transaksiSelesai / $totalTransaksi) * 100, 1) : 0;

$pendapatanBulanIni = (float) (mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COALESCE(SUM(total), 0) AS total
     FROM transaksi
     WHERE status = 'selesai'
     AND MONTH(created_at) = MONTH(NOW())
     AND YEAR(created_at) = YEAR(NOW())"
))['total'] ?? 0);

$pendapatanBulanLalu = (float) (mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COALESCE(SUM(total), 0) AS total
     FROM transaksi
     WHERE status = 'selesai'
     AND MONTH(created_at) = MONTH(DATE_SUB(NOW(), INTERVAL 1 MONTH))
     AND YEAR(created_at) = YEAR(DATE_SUB(NOW(), INTERVAL 1 MONTH))"
))['total'] ?? 0);

$pertumbuhanBulan = 0;
if ($pendapatanBulanLalu > 0) {
    $pertumbuhanBulan = round((($pendapatanBulanIni - $pendapatanBulanLalu) / $pendapatanBulanLalu) * 100, 1);
} elseif ($pendapatanBulanIni > 0) {
    $pertumbuhanBulan = 100;
}

// Customer & Repeat Buyer Metrics
$totalCustomer = (int) (mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM users WHERE role = 'user'"
))['total'] ?? 0);

$customerBaru = (int) (mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM users WHERE role = 'user' AND MONTH(created_at) = MONTH(NOW())"
))['total'] ?? 0);

$repeatCustomers = (int) (mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM (
        SELECT customer_id FROM transaksi WHERE status = 'selesai' GROUP BY customer_id HAVING COUNT(*) > 1
     ) AS t"
))['total'] ?? 0);

$activeBuyers = (int) (mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COUNT(DISTINCT customer_id) AS total FROM transaksi WHERE status = 'selesai'"
))['total'] ?? 0);

$repeatRate = $activeBuyers > 0 ? round(($repeatCustomers / $activeBuyers) * 100, 1) : 0;

// Average Customer Rating
$avgRatingRow = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COALESCE(ROUND(AVG(rating), 2), 0) AS avg_r, COUNT(*) AS total_r FROM rating_produk"
));
$avgStoreRating = (float) ($avgRatingRow['avg_r'] ?? 0);
$totalUlasan    = (int) ($avgRatingRow['total_r'] ?? 0);

// Top 5 Produk Terlaris + Rating
$queryTerlaris = mysqli_query(
    $conn,
    "SELECT
        p.id,
        p.name,
        p.price,
        SUM(dt.jumlah) AS total_terjual,
        SUM(dt.jumlah * dt.harga) AS revenue,
        COALESCE((SELECT ROUND(AVG(r.rating), 1) FROM rating_produk r WHERE r.produk_id = p.id), p.rating, 4.5) AS rating
     FROM detail_transaksi dt
     JOIN products p ON p.id = dt.produk_id
     JOIN transaksi t ON t.id = dt.transaksi_id
     WHERE t.status = 'selesai'
     GROUP BY p.id, p.name, p.price, p.rating
     ORDER BY total_terjual DESC
     LIMIT 6"
);
$produkTerlaris = [];
while ($row = mysqli_fetch_assoc($queryTerlaris)) {
    $produkTerlaris[] = $row;
}

// Stok Rendah
$queryStokRendah = mysqli_query(
    $conn,
    "SELECT name, stock, price FROM products WHERE stock < 10 ORDER BY stock ASC LIMIT 5"
);
$stokRendah = [];
while ($row = mysqli_fetch_assoc($queryStokRendah)) {
    $stokRendah[] = $row;
}

// Kategori Terpopuler
$queryKategori = mysqli_query(
    $conn,
    "SELECT c.name, SUM(dt.jumlah) as total
     FROM detail_transaksi dt
     JOIN products p ON p.id = dt.produk_id
     JOIN categories c ON c.id = p.category_id
     JOIN transaksi t ON t.id = dt.transaksi_id
     WHERE t.status = 'selesai'
     GROUP BY c.id, c.name
     ORDER BY total DESC
     LIMIT 3"
);
$kategoriPopuler = [];
while ($row = mysqli_fetch_assoc($queryKategori)) {
    $kategoriPopuler[] = $row;
}

// Distribusi Jam Sibuk (Time-of-day distribution)
$hourlyCounts = array_fill(0, 24, 0);
$queryHourly = mysqli_query(
    $conn,
    "SELECT HOUR(created_at) as jam, COUNT(*) as jml
     FROM transaksi
     WHERE status = 'selesai'
     GROUP BY HOUR(created_at)"
);
while ($row = mysqli_fetch_assoc($queryHourly)) {
    $hourlyCounts[(int) $row['jam']] = (int) $row['jml'];
}
$maxHourVal = max($hourlyCounts);
$peakHourIdx = $maxHourVal > 0 ? array_search($maxHourVal, $hourlyCounts) : null;
$peakHour = $peakHourIdx !== null ? sprintf("%02d:00", $peakHourIdx) : 'Belum ada data';

// ==========================================================
// 2. DATA SCIENCE ENGINE: TIME-SERIES LINEAR REGRESSION
// ==========================================================

$dailyQuery = mysqli_query(
    $conn,
    "SELECT DATE(created_at) AS tgl, COALESCE(SUM(total), 0) AS omset
     FROM transaksi
     WHERE status = 'selesai'
     GROUP BY DATE(created_at)
     ORDER BY tgl ASC
     LIMIT 14"
);
$tsLabels = [];
$tsValues = [];
while ($row = mysqli_fetch_assoc($dailyQuery)) {
    $tsLabels[] = date('d M', strtotime($row['tgl']));
    $tsValues[] = (float) $row['omset'];
}

// Hitung Simple Linear Regression: y = m*x + b
$n = count($tsValues);
$regSlope = 0;
$regIntercept = 0;
$rSquared = 0;
$tsTrendLine = [];
$nextForecast = 0;

if ($n >= 2) {
    $sumX = 0; $sumY = 0; $sumXY = 0; $sumX2 = 0;
    for ($i = 0; $i < $n; $i++) {
        $x = $i + 1;
        $y = $tsValues[$i];
        $sumX  += $x;
        $sumY  += $y;
        $sumXY += ($x * $y);
        $sumX2 += ($x * $x);
    }
    $denom = ($n * $sumX2) - ($sumX * $sumX);
    if ($denom != 0) {
        $regSlope     = (($n * $sumXY) - ($sumX * $sumY)) / $denom;
        $regIntercept = ($sumY - ($regSlope * $sumX)) / $n;
    }
    $meanY = $sumY / $n;
    $ssTot = 0; $ssRes = 0;
    for ($i = 0; $i < $n; $i++) {
        $x = $i + 1;
        $yPred = ($regSlope * $x) + $regIntercept;
        $tsTrendLine[] = max(0, round($yPred));
        $ssTot += pow($tsValues[$i] - $meanY, 2);
        $ssRes += pow($tsValues[$i] - $yPred, 2);
    }
    $rSquared = $ssTot > 0 ? round(max(0, 1 - ($ssRes / $ssTot)), 3) : 0;
    $nextForecast = max(0, round(($regSlope * ($n + 1)) + $regIntercept));
} elseif ($n === 1) {
    $tsTrendLine = [$tsValues[0]];
    $nextForecast = $tsValues[0];
}

// Hitung rata-rata terjual untuk Menu Engineering (BCG Matrix)
$avgSold = !empty($produkTerlaris)
    ? array_sum(array_column($produkTerlaris, 'total_terjual')) / count($produkTerlaris)
    : 0;

$etlLatencyMs = round((microtime(true) - $etlStartTime) * 1000, 2);
$totalRecordsProcessed = $totalTransaksi + $totalCustomer + count($produkTerlaris) + $totalUlasan;

// ==========================================================
// 3. SMART LOCAL AI & DATA SCIENCE INSIGHT ENGINE
// ==========================================================

function generateDataScienceInsight($topik, $customQuestion, $data) {
    $pendapatanFormatted = "Rp " . number_format($data['totalPendapatan'], 0, ',', '.');
    $bulanIniFormatted   = "Rp " . number_format($data['pendapatanBulanIni'], 0, ',', '.');
    $bulanLaluFormatted  = "Rp " . number_format($data['pendapatanBulanLalu'], 0, ',', '.');
    $aovFormatted        = "Rp " . number_format($data['rataRataTransaksi'], 0, ',', '.');
    $forecastFormatted   = "Rp " . number_format($data['nextForecast'], 0, ',', '.');
    $pertumbuhanSign     = $data['pertumbuhanBulan'] >= 0 ? "+" . $data['pertumbuhanBulan'] : $data['pertumbuhanBulan'];
    $slopeFormatted      = ($data['regSlope'] >= 0 ? "+" : "") . "Rp " . number_format($data['regSlope'], 0, ',', '.');

    $topProdukList = "";
    foreach ($data['produkTerlaris'] as $idx => $p) {
        $num = $idx + 1;
        $rev = "Rp " . number_format($p['revenue'], 0, ',', '.');
        $bcg = ($p['total_terjual'] >= $data['avgSold'] && $p['rating'] >= 4.5) ? "⭐ Star" : (($p['total_terjual'] >= $data['avgSold']) ? "🐄 Cash Cow" : "🔍 Potential");
        $topProdukList .= "   {$num}. **{$p['name']}** [{$bcg}] — {$p['total_terjual']} cup | Omset: {$rev} | Rating: {$p['rating']}★\n";
    }
    if (empty($topProdukList)) {
        $topProdukList = "   (Belum ada transaksi produk selesai)\n";
    }

    $stokAlert = "";
    if (!empty($data['stokRendah'])) {
        foreach ($data['stokRendah'] as $s) {
            $stokAlert .= "   ⚠️ **{$s['name']}**: Sisa **{$s['stock']} unit** (Risiko Stockout)\n";
        }
    } else {
        $stokAlert = "   ✅ Seluruh stok produk di atas threshold aman (≥ 10 unit).\n";
    }

    $katList = [];
    foreach ($data['kategoriPopuler'] as $k) {
        $katList[] = $k['name'] . " (" . $k['total'] . " cup)";
    }
    $katString = !empty($katList) ? implode(', ', $katList) : "Semua Kategori";

    switch ($topik) {
        case 'forecast':
            return "📉 **PREDICTIVE ANALYTICS & LINEAR REGRESSION FORECASTING**\n"
                 . "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n"
                 . "🧮 **1. Parameter Model Regresi Linier (y = mx + b):**\n"
                 . "• **Slope Tren Harian (m):** {$slopeFormatted} / hari aktif\n"
                 . "• **Koefisien Determinasi (R²):** {$data['rSquared']} (kekuatan kecocokan tren)\n"
                 . "• **Proyeksi Omset Periode Berikutnya:** **{$forecastFormatted}**\n"
                 . "• **Pertumbuhan Month-over-Month:** **{$pertumbuhanSign}%**\n\n"
                 . "💡 **2. Interpretasi Data Science:**\n"
                 . ($data['regSlope'] >= 0
                     ? "• Gradien regresi bernilai **positif**, mengindikasikan tren pertumbuhan pendapatan yang sehat.\n"
                     : "• Gradien regresi **negatif**, menandakan adanya penurunan rata-rata omset harian. Perlu intervensi promo.\n")
                 . "• Conversion rate transaksi saat ini berada di **{$data['conversionRate']}%** ({$data['transaksiSelesai']} selesai dari {$data['totalTransaksi']} order).\n\n"
                 . "🚀 **3. Rekomendasi Berbasis Model:**\n"
                 . "1. Konversi **{$data['transaksiPending']} pesanan pending** untuk langsung menaikkan realisasi omset tanpa biaya akuisisi baru.\n"
                 . "2. Gunakan simulator *What-If* di bawah untuk menghitung dampak kenaikan AOV terhadap omset bulanan.\n";

        case 'penjualan':
            return "📈 **ANALISIS PENJUALAN, AOV & DISTRIBUSI JAM SIBUK**\n"
                 . "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n"
                 . "🔍 **1. Metrik Finansial & Operasional:**\n"
                 . "• **Total Omset Selesai:** {$pendapatanFormatted} ({$data['transaksiSelesai']} transaksi)\n"
                 . "• **Bulan Ini vs Lalu:** {$bulanIniFormatted} vs {$bulanLaluFormatted} (**{$pertumbuhanSign}%**)\n"
                 . "• **Average Order Value (AOV):** {$aovFormatted} / transaksi\n"
                 . "• **Peak Hour (Modus Distribusi):** Pukul **{$data['peakHour']}**\n\n"
                 . "🚀 **2. Optimasi Berbasis Data:**\n"
                 . "1. **Off-Peak Happy Hour:** Terapkan promo bundling di luar pukul {$data['peakHour']} untuk meratakan beban bar & menaikkan utilisasi.\n"
                 . "2. **Basket Size Upselling:** Arahkan kasir/AI Barista menawarkan pastry saat nilai keranjang < {$aovFormatted}.\n";

        case 'produk':
            return "☕ **MENU ENGINEERING & BCG MATRIX CLASSIFICATION**\n"
                 . "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n"
                 . "🏆 **1. Klasifikasi Produk (Volume vs Customer Rating):**\n"
                 . "{$topProdukList}\n"
                 . "• **Kategori Dominan:** {$katString}\n"
                 . "• **Rata-rata Rating Toko:** {$data['avgStoreRating']}★ ({$data['totalUlasan']} ulasan)\n\n"
                 . "🚀 **2. Strategi Menu Engineering:**\n"
                 . "1. **Star Products:** Pertahankan kualitas & jadikan anchor dalam paket bundling.\n"
                 . "2. **Potential Items:** Tingkatkan visibilitas lewat bobot skor AI Barista atau promo *Add-On*.\n";

        case 'customer':
            return "👥 **CUSTOMER SEGMENTATION & RETENTION ANALYTICS**\n"
                 . "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n"
                 . "📊 **1. Metrik Basis Pelanggan:**\n"
                 . "• **Total Customer Terdaftar:** {$data['totalCustomer']} akun (+{$data['customerBaru']} bulan ini)\n"
                 . "• **Repeat Buyer Rate:** **{$data['repeatRate']}%** ({$data['repeatCustomers']} dari {$data['activeBuyers']} pembeli aktif melakukan >1 order)\n"
                 . "• **Conversion Rate:** {$data['conversionRate']}%\n\n"
                 . "🚀 **2. Strategi Menurunkan Churn Rate:**\n"
                 . "1. **Personalisasi AI Barista:** Arahkan user baru menggunakan Preference Vector di AI Barista untuk mempercepat *first-purchase satisfaction*.\n"
                 . "2. **Retargeting Segmen 1x Beli:** Berikan voucher repeat order untuk menaikkan Repeat Rate di atas 40%.\n";

        case 'stok':
            return "📦 **INVENTORY RISK & RE-ORDER POINT ANALYSIS**\n"
                 . "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n"
                 . "⚠️ **1. Deteksi Stok Kritis (Threshold < 10 Unit):**\n"
                 . "{$stokAlert}\n"
                 . "🚀 **2. Mitigasi Risiko Operasional:**\n"
                 . "1. Segera lakukan *restock* sebelum jam sibuk (**{$data['peakHour']}**) untuk mencegah *lost sales*.\n"
                 . "2. Terapkan **Safety Stock** minimal 15 unit untuk produk kategori *Star*.\n";

        case 'umum':
        default:
            $promptPart = !empty($customQuestion)
                ? "🎯 **Analisis Pertanyaan Spesifik:** *\"" . htmlspecialchars($customQuestion) . "\"*\n\n"
                : "";

            return "📊 **360° DATA SCIENCE & BUSINESS HEALTH DIAGNOSIS**\n"
                 . "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n"
                 . $promptPart
                 . "💰 **1. Ringkasan Eksekutif:**\n"
                 . "• **Total Omset:** {$pendapatanFormatted} | **Bulan Ini:** {$bulanIniFormatted} (**{$pertumbuhanSign}%**)\n"
                 . "• **AOV:** {$aovFormatted} | **Conversion Rate:** {$data['conversionRate']}% | **Repeat Rate:** {$data['repeatRate']}%\n"
                 . "• **Proyeksi Regresi Berikutnya:** {$forecastFormatted} (Slope: {$slopeFormatted}, R²: {$data['rSquared']})\n\n"
                 . "☕ **2. Menu Engineering (Top Sellers):**\n"
                 . "{$topProdukList}\n"
                 . "📦 **3. Status Inventori:**\n"
                 . "{$stokAlert}";
    }
}

function runHybridAI($topik, $customQuestion, $businessData) {
    $t0 = microtime(true);
    $aiResponse = '';
    $aiSource   = '';
    $apiKey     = getenv("OPENAI_API_KEY") ?: "";
    $openAiOk   = false;

    if (!empty($apiKey)) {
        $prompt = "Analisis data bisnis Old Money Coffee (RPL/Data Science):\n"
                . "Omset: Rp " . number_format($businessData['totalPendapatan'], 0, ',', '.') . "\n"
                . "AOV: Rp " . number_format($businessData['rataRataTransaksi'], 0, ',', '.') . "\n"
                . "Slope Regresi: " . $businessData['regSlope'] . ", R2: " . $businessData['rSquared'] . "\n"
                . "Top Produk: " . json_encode($businessData['produkTerlaris']) . "\n"
                . "Topik: $topik.\n"
                . (!empty($customQuestion) ? "Pertanyaan: $customQuestion\n" : "");

        $ch = curl_init("https://api.openai.com/v1/chat/completions");
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => [
                "Content-Type: application/json",
                "Authorization: Bearer " . $apiKey
            ],
            CURLOPT_POSTFIELDS => json_encode([
                "model" => "gpt-4o-mini",
                "messages" => [
                    ["role" => "system", "content" => "Kamu adalah Senior Data Scientist & F&B Business Consultant. Berikan analisis tajam berbasis metrik statistik dalam Bahasa Indonesia."],
                    ["role" => "user", "content" => $prompt]
                ],
                "temperature" => 0.7
            ]),
            CURLOPT_TIMEOUT => 10
        ]);
        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($res !== false && $code === 200) {
            $json = json_decode($res, true);
            if (!empty($json['choices'][0]['message']['content'])) {
                $aiResponse = $json['choices'][0]['message']['content'];
                $aiSource   = "OpenAI GPT-4o-mini (Cloud AI + DB Grounding)";
                $openAiOk   = true;
            }
        }
    }

    if (!$openAiOk) {
        $aiResponse = generateDataScienceInsight($topik, $customQuestion, $businessData);
        $aiSource   = "Local Data Science & Statistical Engine (PHP)";
    }

    return [
        "response" => $aiResponse,
        "source"   => $aiSource,
        "inference_ms" => round((microtime(true) - $t0) * 1000, 2)
    ];
}

$businessData = [
    'totalPendapatan'    => $totalPendapatan,
    'totalTransaksi'     => $totalTransaksi,
    'transaksiSelesai'   => $transaksiSelesai,
    'transaksiPending'   => $transaksiPending,
    'transaksiBatal'     => $transaksiBatal,
    'rataRataTransaksi'  => $rataRataTransaksi,
    'conversionRate'     => $conversionRate,
    'pendapatanBulanIni' => $pendapatanBulanIni,
    'pendapatanBulanLalu'=> $pendapatanBulanLalu,
    'pertumbuhanBulan'   => $pertumbuhanBulan,
    'totalCustomer'      => $totalCustomer,
    'customerBaru'       => $customerBaru,
    'repeatCustomers'    => $repeatCustomers,
    'activeBuyers'       => $activeBuyers,
    'repeatRate'         => $repeatRate,
    'avgStoreRating'     => $avgStoreRating,
    'totalUlasan'        => $totalUlasan,
    'produkTerlaris'     => $produkTerlaris,
    'avgSold'            => $avgSold,
    'stokRendah'         => $stokRendah,
    'kategoriPopuler'    => $kategoriPopuler,
    'peakHour'           => $peakHour,
    'regSlope'           => $regSlope,
    'rSquared'           => $rSquared,
    'nextForecast'       => $nextForecast
];

// ==========================================================
// 4. AJAX ENDPOINT (INTERAKTIF TANPA RELOAD)
// ==========================================================

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['ajax_ai'])) {
    header('Content-Type: application/json');
    $topik = $_POST['topik'] ?? 'umum';
    $q     = trim($_POST['custom_question'] ?? '');
    $out   = runHybridAI($topik, $q, $businessData);
    $out['etl_ms'] = $etlLatencyMs;
    $out['records'] = $totalRecordsProcessed;
    echo json_encode($out);
    exit;
}

// Default initial insight saat halaman pertama kali dibuka
$initialInsight = runHybridAI('umum', '', $businessData);

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart AI & Data Science Insight | Old Money Coffee</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background: #f7f1e8;
            color: #3b2519;
            min-height: 100vh;
        }

        /* SIDEBAR */
        .sidebar {
            position: fixed; left: 0; top: 0; width: 250px; height: 100vh;
            background: #23160e; padding: 30px 20px; color: white; overflow-y: auto; z-index: 100;
        }
        .logo {
            font-family: Georgia, serif; font-size: 21px; font-weight: bold; text-align: center;
            margin-bottom: 35px; color: #f7f1e8; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 20px;
        }
        .menu-title { color: #9d8575; font-size: 11px; letter-spacing: 1.5px; margin: 22px 10px 10px; font-weight: 600; }
        .sidebar a {
            display: flex; align-items: center; gap: 10px; color: #d9c8ba; text-decoration: none;
            padding: 12px 16px; border-radius: 10px; font-size: 13.5px; margin-bottom: 4px; transition: all 0.25s ease;
        }
        .sidebar a:hover, .sidebar a.active { background: #4b2e1f; color: #fff; transform: translateX(3px); }
        .sidebar .admin-profile {
            margin-top: 35px; padding: 15px; background: rgba(255,255,255,0.06);
            border-radius: 12px; font-size: 12px; color: #d9c8ba; text-align: center;
        }
        .sidebar .btn-logout {
            display: block; margin-top: 10px; padding: 8px 12px; background: #a45d32;
            color: white; text-decoration: none; border-radius: 6px; font-size: 12px; font-weight: bold;
        }

        /* MAIN */
        .main { margin-left: 250px; padding: 32px 42px; }
        .header {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 24px; flex-wrap: wrap; gap: 15px;
        }
        .header h1 { font-family: Georgia, serif; font-size: 28px; color: #23160e; }
        .header p { color: #806f63; font-size: 13.5px; margin-top: 5px; }
        .badge-ai {
            display: inline-flex; align-items: center; gap: 8px; padding: 8px 16px;
            background: #23160e; color: #e9c9a7; border-radius: 20px; font-size: 12px; font-weight: 600;
        }

        /* KPI STATS */
        .stats {
            display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 22px;
        }
        .stat-card {
            background: #fffaf4; border: 1px solid #eadccd; border-radius: 16px;
            padding: 18px; box-shadow: 0 4px 15px rgba(59,37,25,0.03);
        }
        .stat-card h3 {
            font-size: 11px; color: #806f63; font-weight: 600;
            text-transform: uppercase; letter-spacing: 0.7px; margin-bottom: 7px;
        }
        .stat-card strong { font-size: 20px; color: #23160e; display: block; }
        .stat-card .trend { font-size: 11.5px; margin-top: 5px; font-weight: 600; }
        .trend-up { color: #2e7d32; }
        .trend-down { color: #c62828; }

        /* AI CONSOLE */
        .ai-console {
            background: #23160e; color: white; border: 1px solid #3d2618;
            border-radius: 20px; padding: 26px 28px; margin-bottom: 24px;
            box-shadow: 0 10px 30px rgba(35,22,14,0.22);
        }
        .ai-console-top {
            display: flex; justify-content: space-between; align-items: flex-start;
            flex-wrap: wrap; gap: 12px; margin-bottom: 18px;
        }
        .ai-console h2 { font-family: Georgia, serif; font-size: 21px; color: #f7f1e8; }
        .ai-console p.sub { color: #bda99a; font-size: 13px; margin-top: 4px; }
        .etl-pill {
            background: rgba(233, 201, 167, 0.12); color: #e9c9a7;
            border: 1px solid rgba(233, 201, 167, 0.25);
            padding: 6px 12px; border-radius: 12px; font-size: 11.5px; font-family: monospace;
        }

        .topic-pills { display: flex; flex-wrap: wrap; gap: 9px; margin-bottom: 16px; }
        .pill-btn {
            background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.16);
            color: #f0e4d7; padding: 8px 16px; border-radius: 22px; font-size: 12.5px;
            cursor: pointer; transition: all 0.2s ease;
        }
        .pill-btn:hover, .pill-btn.active {
            background: #e9c9a7; color: #23160e; font-weight: 600; border-color: #e9c9a7;
        }

        .ai-input-row { display: flex; gap: 12px; align-items: stretch; }
        .ai-input {
            flex: 1; background: rgba(255,255,255,0.07); border: 1px solid rgba(255,255,255,0.2);
            border-radius: 12px; padding: 13px 16px; color: white; font-size: 13.5px; outline: none;
        }
        .ai-input:focus { border-color: #e9c9a7; }
        .ai-input::placeholder { color: rgba(255,255,255,0.45); }

        .btn-submit-ai {
            background: #e9c9a7; color: #23160e; border: none; border-radius: 12px;
            padding: 0 24px; font-size: 13.5px; font-weight: bold; cursor: pointer;
            display: inline-flex; align-items: center; gap: 8px; transition: 0.2s;
        }
        .btn-submit-ai:hover { background: #dfb68e; }

        .response-container {
            margin-top: 22px; background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.12); border-radius: 16px; padding: 22px;
        }
        .response-header {
            display: flex; justify-content: space-between; align-items: center;
            border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 12px; margin-bottom: 14px;
            flex-wrap: wrap; gap: 10px;
        }
        .response-source { font-size: 12px; color: #e9c9a7; font-weight: 600; }
        .response-buttons { display: flex; gap: 8px; flex-wrap: wrap; }
        .btn-small-ai {
            background: rgba(255,255,255,0.1); color: #f7f1e8; border: 1px solid rgba(255,255,255,0.2);
            padding: 6px 12px; border-radius: 8px; font-size: 11.5px; cursor: pointer;
        }
        .btn-small-ai:hover { background: rgba(255,255,255,0.2); }
        .response-body { font-size: 13.5px; line-height: 1.78; color: #f5ede6; white-space: pre-wrap; }

        /* DATA SCIENCE CHARTS & SIMULATOR */
        .content-grid {
            display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 22px;
        }
        .panel {
            background: #fffaf4; border: 1px solid #eadccd; border-radius: 18px;
            padding: 22px; box-shadow: 0 4px 15px rgba(59,37,25,0.03);
        }
        .panel h2 {
            font-family: Georgia, serif; font-size: 17px; margin-bottom: 14px; color: #23160e;
            display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;
        }
        .ds-badge {
            background: #f1e6d9; color: #6d4c36; font-size: 11px; font-family: monospace;
            padding: 4px 9px; border-radius: 8px; font-weight: 600;
        }
        .chart-wrap { position: relative; height: 240px; width: 100%; }

        /* SIMULATOR */
        .sim-panel {
            background: #fffaf4; border: 1px solid #eadccd; border-radius: 18px;
            padding: 24px; margin-bottom: 22px; box-shadow: 0 4px 15px rgba(59,37,25,0.03);
        }
        .sim-grid { display: grid; grid-template-columns: 1.3fr 1fr; gap: 24px; align-items: center; }
        .sim-control { margin-bottom: 14px; }
        .sim-control label {
            display: flex; justify-content: space-between; font-size: 13px;
            font-weight: 600; color: #4b2e1f; margin-bottom: 6px;
        }
        .sim-control input[type="range"] { width: 100%; accent-color: #a45d32; cursor: pointer; }
        .sim-result-box {
            background: #23160e; color: #f7f1e8; border-radius: 16px; padding: 20px;
        }
        .sim-result-box h4 { font-size: 12px; color: #bda99a; text-transform: uppercase; letter-spacing: 0.7px; }
        .sim-big-num { font-size: 26px; font-weight: bold; color: #e9c9a7; margin: 6px 0 12px; }
        .sim-sub-row {
            display: flex; justify-content: space-between; font-size: 12.5px;
            padding-top: 8px; border-top: 1px solid rgba(255,255,255,0.1); margin-top: 8px;
        }

        /* RANK & STOK */
        .rank-item, .stok-item {
            display: flex; align-items: center; justify-content: space-between; gap: 12px;
            padding: 11px 0; border-bottom: 1px solid #eee3d8; font-size: 13px;
        }
        .rank-item:last-child, .stok-item:last-child { border-bottom: none; }
        .rank-num {
            width: 26px; height: 26px; border-radius: 50%; background: #4b2e1f; color: white;
            display: flex; align-items: center; justify-content: center; font-size: 11px; font-weight: bold; flex-shrink: 0;
        }
        .bcg-tag {
            font-size: 10.5px; padding: 3px 8px; border-radius: 8px; font-weight: bold;
            background: #f1e6d9; color: #4b2e1f;
        }
        .stok-badge {
            background: #ffebee; color: #c62828; padding: 4px 10px;
            border-radius: 12px; font-size: 11px; font-weight: bold;
        }

        @media (max-width: 1024px) {
            .stats { grid-template-columns: repeat(2, 1fr); }
            .content-grid, .sim-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 768px) {
            .sidebar { position: relative; width: 100%; height: auto; }
            .main { margin-left: 0; padding: 20px; }
            .stats { grid-template-columns: 1fr; }
            .ai-input-row { flex-direction: column; }
            .btn-submit-ai { height: 44px; justify-content: center; }
        }
    </style>
</head>
<body>

<aside class="sidebar">
    <div class="logo">☕ Old Money Coffee</div>
    <div class="menu-title">MAIN MENU</div>
    <a href="index.php">📊 Dashboard</a>
    <a href="produk.php">☕ Kelola Produk</a>
    <a href="pengguna.php">👥 Data Customer</a>
    <a href="pesanan.php">🛒 Kelola Pesanan</a>

    <div class="menu-title">ANALYTICS & AI</div>
    <a href="analytics.php">📈 Data Analytics</a>
    <a href="ai_insight.php" class="active">🤖 AI Business Insight</a>

    <div class="menu-title">REPORT</div>
    <a href="laporan.php">📋 Laporan Penjualan</a>

    <div class="admin-profile">
        <div>👤 <strong><?= htmlspecialchars($_SESSION['admin_name'] ?? 'Admin Old Money'); ?></strong></div>
        <div style="color:#bda99a;margin-top:3px;">Owner / Administrator</div>
        <a href="logout.php" class="btn-logout">🚪 Keluar (Logout)</a>
    </div>
</aside>

<main class="main">

    <header class="header">
        <div>
            <h1>🤖 AI & Data Science Business Console</h1>
            <p>Analitik prediktif berbasis <strong>Linear Regression</strong>, <strong>Menu Engineering</strong>, dan <strong>Interactive What-If Simulation</strong>.</p>
        </div>
        <div>
            <span class="badge-ai">⚡ ETL: <?= $etlLatencyMs; ?> ms | <?= $totalRecordsProcessed; ?> Records</span>
        </div>
    </header>

    <!-- KPI STATS -->
    <section class="stats">
        <div class="stat-card">
            <h3>💰 Total Omset Selesai</h3>
            <strong>Rp <?= number_format($totalPendapatan, 0, ',', '.'); ?></strong>
            <div class="trend <?= $pertumbuhanBulan >= 0 ? 'trend-up' : 'trend-down'; ?>">
                <?= $pertumbuhanBulan >= 0 ? '▲' : '▼'; ?> <?= abs($pertumbuhanBulan); ?>% MoM Growth
            </div>
        </div>

        <div class="stat-card">
            <h3>📉 Proyeksi Regresi (Next)</h3>
            <strong>Rp <?= number_format($nextForecast, 0, ',', '.'); ?></strong>
            <div class="trend" style="color:#806f63;">
                Slope: <?= ($regSlope >= 0 ? '+' : '') . number_format($regSlope, 0, ',', '.'); ?> | R² = <?= $rSquared; ?>
            </div>
        </div>

        <div class="stat-card">
            <h3>🛒 Conversion & AOV</h3>
            <strong>Rp <?= number_format($rataRataTransaksi, 0, ',', '.'); ?></strong>
            <div class="trend trend-up">
                Conversion: <?= $conversionRate; ?>% (<?= $transaksiSelesai; ?>/<?= $totalTransaksi; ?>)
            </div>
        </div>

        <div class="stat-card">
            <h3>👥 Repeat Buyer & Rating</h3>
            <strong><?= $repeatRate; ?>% Repeat</strong>
            <div class="trend" style="color:#806f63;">
                Rating Toko: ⭐ <?= $avgStoreRating; ?> (<?= $totalUlasan; ?> ulasan)
            </div>
        </div>
    </section>

    <!-- INTERACTIVE AI CONSOLE (AJAX TANPA RELOAD) -->
    <section class="ai-console">
        <div class="ai-console-top">
            <div>
                <h2>✨ Interactive AI Data Scientist</h2>
                <p class="sub">Klik topik analisis atau ajukan pertanyaan strategis — diproses secara real-time via AJAX.</p>
            </div>
            <div class="etl-pill" id="aiLatencyPill">
                Inference: <?= $initialInsight['inference_ms']; ?> ms
            </div>
        </div>

        <div class="topic-pills">
            <button type="button" class="pill-btn active" onclick="selectAndRun('umum', this)">📊 Diagnosa 360°</button>
            <button type="button" class="pill-btn" onclick="selectAndRun('forecast', this)">📉 Linear Regression Forecast</button>
            <button type="button" class="pill-btn" onclick="selectAndRun('penjualan', this)">📈 Penjualan & Peak Hour</button>
            <button type="button" class="pill-btn" onclick="selectAndRun('produk', this)">☕ Menu Engineering (BCG)</button>
            <button type="button" class="pill-btn" onclick="selectAndRun('customer', this)">👥 Customer Retention</button>
            <button type="button" class="pill-btn" onclick="selectAndRun('stok', this)">📦 Inventory Risk</button>
        </div>

        <div class="ai-input-row">
            <input type="text" id="customQuestion" class="ai-input" placeholder="Tanyakan sesuatu ke AI Data Scientist... (misal: 'Bagaimana strategi menaikkan repeat order?')" onkeydown="if(event.key==='Enter') runAjaxAI();">
            <button type="button" class="btn-submit-ai" id="btnRunAI" onclick="runAjaxAI()">
                🚀 Analisis Sekarang
            </button>
        </div>

        <div class="response-container" id="reportArea">
            <div class="response-header">
                <div class="response-source" id="aiSourceLabel">🤖 <?= htmlspecialchars($initialInsight['source']); ?></div>
                <div class="response-buttons">
                    <button type="button" class="btn-small-ai" onclick="copyReport()">📋 Salin Teks</button>
                    <button type="button" class="btn-small-ai" onclick="exportDatasetJSON()">💾 Export JSON</button>
                    <button type="button" class="btn-small-ai" onclick="window.print()">🖨️ Cetak</button>
                </div>
            </div>
            <div class="response-body" id="reportBody"><?= formatInsightHtml($initialInsight['response']); ?></div>
        </div>
    </section>

    <!-- DATA SCIENCE CHARTS -->
    <div class="content-grid">
        <div class="panel">
            <h2>
                <span>📈 Time-Series & Linear Regression</span>
                <span class="ds-badge">y = <?= round($regSlope); ?>x + <?= round($regIntercept); ?> (R²=<?= $rSquared; ?>)</span>
            </h2>
            <div class="chart-wrap">
                <canvas id="regressionChart"></canvas>
            </div>
        </div>

        <div class="panel">
            <h2>
                <span>⏰ Distribusi Transaksi per Jam</span>
                <span class="ds-badge">Peak: <?= $peakHour; ?></span>
            </h2>
            <div class="chart-wrap">
                <canvas id="hourlyChart"></canvas>
            </div>
        </div>
    </div>

    <!-- INTERACTIVE WHAT-IF BUSINESS SIMULATOR -->
    <section class="sim-panel">
        <h2 style="font-family:Georgia,serif; font-size:18px; margin-bottom:6px;">🎛️ Interactive "What-If" Data Science Simulator</h2>
        <p style="font-size:12.5px; color:#806f63; margin-bottom:18px;">Simulasikan dampak strategi bisnis terhadap proyeksi omset bulanan berdasarkan data riil database saat ini.</p>

        <div class="sim-grid">
            <div>
                <div class="sim-control">
                    <label>
                        <span>1. Target Kenaikan AOV (Upselling Pastry/Add-on)</span>
                        <span id="lblSimAov" style="color:#a45d32;">+10%</span>
                    </label>
                    <input type="range" id="simAov" min="0" max="50" value="10" oninput="updateSimulation()">
                </div>

                <div class="sim-control">
                    <label>
                        <span>2. Konversi Pesanan Pending (<?= $transaksiPending; ?> order) ke Selesai</span>
                        <span id="lblSimPending" style="color:#a45d32;">50%</span>
                    </label>
                    <input type="range" id="simPending" min="0" max="100" value="50" oninput="updateSimulation()">
                </div>

                <div class="sim-control">
                    <label>
                        <span>3. Peningkatan Volume Order (Promo Off-Peak Hour)</span>
                        <span id="lblSimVol" style="color:#a45d32;">+15%</span>
                    </label>
                    <input type="range" id="simVol" min="0" max="60" value="15" oninput="updateSimulation()">
                </div>
            </div>

            <div class="sim-result-box">
                <h4>Proyeksi Omset Setelah Optimasi</h4>
                <div class="sim-big-num" id="simProjectedRev">Rp 0</div>
                <div class="sim-sub-row">
                    <span>Baseline Omset (Selesai):</span>
                    <strong>Rp <?= number_format($totalPendapatan, 0, ',', '.'); ?></strong>
                </div>
                <div class="sim-sub-row">
                    <span>Estimasi Kenaikan Bersih:</span>
                    <strong id="simDeltaRev" style="color:#81c784;">+Rp 0</strong>
                </div>
                <div class="sim-sub-row">
                    <span>Proyeksi AOV Baru:</span>
                    <strong id="simNewAov">Rp 0</strong>
                </div>
            </div>
        </div>
    </section>

    <!-- MENU ENGINEERING & STOK -->
    <div class="content-grid">
        <div class="panel">
            <h2>
                <span>☕ Menu Engineering (BCG Matrix)</span>
                <span class="ds-badge">Avg Sold: <?= round($avgSold, 1); ?> cup</span>
            </h2>
            <?php if (!empty($produkTerlaris)): ?>
                <?php foreach ($produkTerlaris as $i => $p):
                    $bcgLabel = ($p['total_terjual'] >= $avgSold && $p['rating'] >= 4.5)
                        ? "⭐ Star"
                        : (($p['total_terjual'] >= $avgSold) ? "🐄 Cash Cow" : "🔍 Potential");
                ?>
                    <div class="rank-item">
                        <div style="display:flex;align-items:center;gap:12px;">
                            <div class="rank-num"><?= $i + 1; ?></div>
                            <div>
                                <strong><?= htmlspecialchars($p['name']); ?></strong>
                                <div style="font-size:11.5px;color:#806f63;">
                                    <?= $p['total_terjual']; ?> cup • ⭐ <?= $p['rating']; ?> • Rp <?= number_format($p['revenue'], 0, ',', '.'); ?>
                                </div>
                            </div>
                        </div>
                        <span class="bcg-tag"><?= $bcgLabel; ?></span>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="color:#806f63;font-size:13px;">Belum ada pesanan selesai.</p>
            <?php endif; ?>
        </div>

        <div class="panel">
            <h2>
                <span>⚠️ Inventory Risk Monitor</span>
                <span class="ds-badge">Threshold &lt; 10</span>
            </h2>
            <?php if (!empty($stokRendah)): ?>
                <?php foreach ($stokRendah as $s): ?>
                    <div class="stok-item">
                        <div>
                            <strong><?= htmlspecialchars($s['name']); ?></strong>
                            <div style="font-size:11.5px;color:#806f63;">Rp <?= number_format($s['price'], 0, ',', '.'); ?></div>
                        </div>
                        <span class="stok-badge">Sisa <?= $s['stock']; ?> unit</span>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="color:#2e7d32;font-size:13px;font-weight:600;">✅ Seluruh inventori dalam level aman (≥ 10 unit).</p>
            <?php endif; ?>
        </div>
    </div>

</main>

<?php
function formatInsightHtml($text) {
    $safe = htmlspecialchars($text);
    $safe = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $safe);
    return $safe;
}
?>

<script>
let currentTopik = 'umum';
const businessSnapshot = <?= json_encode($businessData); ?>;

function selectAndRun(topik, btnEl) {
    currentTopik = topik;
    document.querySelectorAll('.pill-btn').forEach(b => b.classList.remove('active'));
    if (btnEl) btnEl.classList.add('active');
    runAjaxAI();
}

async function runAjaxAI() {
    const btn = document.getElementById('btnRunAI');
    const bodyEl = document.getElementById('reportBody');
    const srcEl = document.getElementById('aiSourceLabel');
    const latEl = document.getElementById('aiLatencyPill');
    const q = document.getElementById('customQuestion').value.trim();

    btn.disabled = true;
    btn.innerText = '⏳ Memproses...';
    bodyEl.style.opacity = '0.5';

    try {
        const formData = new FormData();
        formData.append('ajax_ai', '1');
        formData.append('topik', currentTopik);
        formData.append('custom_question', q);

        const res = await fetch('ai_insight.php', { method: 'POST', body: formData });
        const data = await res.json();

        srcEl.innerText = '🤖 ' + data.source;
        latEl.innerText = `Inference: ${data.inference_ms} ms | ETL: ${data.etl_ms} ms`;
        bodyEl.innerHTML = formatMarkdown(data.response);
    } catch (err) {
        alert('Gagal memuat insight AI: ' + err);
    } finally {
        bodyEl.style.opacity = '1';
        btn.disabled = false;
        btn.innerText = '🚀 Analisis Sekarang';
    }
}

function formatMarkdown(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');
}

function copyReport() {
    const text = document.getElementById('reportBody').innerText;
    navigator.clipboard.writeText(text).then(() => alert('Laporan AI disalin ke clipboard! 📋'));
}

function exportDatasetJSON() {
    const payload = {
        exported_at: new Date().toISOString(),
        metrics: businessSnapshot,
        latest_ai_insight: document.getElementById('reportBody').innerText
    };
    const blob = new Blob([JSON.stringify(payload, null, 2)], { type: 'application/json' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'oldmoneycoffee-datascience-report.json';
    a.click();
    URL.revokeObjectURL(url);
}

// WHAT-IF SIMULATOR
function updateSimulation() {
    const baseRev     = <?= $totalPendapatan; ?>;
    const baseAov     = <?= $rataRataTransaksi; ?>;
    const pendingCnt  = <?= $transaksiPending; ?>;

    const aovPct     = parseInt(document.getElementById('simAov').value);
    const pendingPct = parseInt(document.getElementById('simPending').value);
    const volPct     = parseInt(document.getElementById('simVol').value);

    document.getElementById('lblSimAov').innerText = '+' + aovPct + '%';
    document.getElementById('lblSimPending').innerText = pendingPct + '%';
    document.getElementById('lblSimVol').innerText = '+' + volPct + '%';

    const newAov = baseAov * (1 + aovPct / 100);
    const recoveredPendingRev = (pendingCnt * (pendingPct / 100)) * newAov;
    const projectedRev = Math.round((baseRev * (1 + aovPct / 100) * (1 + volPct / 100)) + recoveredPendingRev);
    const delta = projectedRev - baseRev;

    document.getElementById('simProjectedRev').innerText = 'Rp ' + projectedRev.toLocaleString('id-ID');
    document.getElementById('simDeltaRev').innerText = '+Rp ' + Math.max(0, delta).toLocaleString('id-ID');
    document.getElementById('simNewAov').innerText = 'Rp ' + Math.round(newAov).toLocaleString('id-ID');
}
updateSimulation();

// CHART 1: LINEAR REGRESSION
const tsLabels = <?= json_encode($tsLabels ?: ['Hari 1']); ?>;
const tsValues = <?= json_encode($tsValues ?: [0]); ?>;
const tsTrend  = <?= json_encode($tsTrendLine ?: [0]); ?>;

new Chart(document.getElementById('regressionChart'), {
    type: 'line',
    data: {
        labels: tsLabels,
        datasets: [
            {
                label: 'Omset Aktual (Rp)',
                data: tsValues,
                borderColor: '#4b2e1f',
                backgroundColor: 'rgba(75, 46, 31, 0.12)',
                fill: true,
                tension: 0.3
            },
            {
                label: 'Garis Regresi Linier (Prediksi)',
                data: tsTrend,
                borderColor: '#a45d32',
                borderDash: [6, 5],
                fill: false,
                tension: 0
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom' } }
    }
});

// CHART 2: HOURLY DISTRIBUTION
const hourlyLabels = Array.from({length: 24}, (_, i) => String(i).padStart(2, '0') + ':00');
const hourlyData   = <?= json_encode($hourlyCounts); ?>;

new Chart(document.getElementById('hourlyChart'), {
    type: 'bar',
    data: {
        labels: hourlyLabels,
        datasets: [{
            label: 'Jumlah Transaksi Selesai',
            data: hourlyData,
            backgroundColor: '#a45d32',
            borderRadius: 4
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
    }
});
</script>

</body>
</html>
