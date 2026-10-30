<?php

// ==========================================================
// OLD MONEY COFFEE
// ADMIN - SMART AI BUSINESS INSIGHT
// ==========================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "../config/database.php";
require_once "auth_check.php";


// ==========================================================
// 1. PENGAMBILAN DATA REAL-TIME DARI DATABASE
// ==========================================================

// Statistik Transaksi & Pendapatan
$totalPendapatan = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COALESCE(SUM(total), 0) AS total
     FROM transaksi WHERE status = 'selesai'"
))['total'] ?? 0;

$totalTransaksi = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM transaksi"
))['total'] ?? 0;

$transaksiSelesai = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM transaksi WHERE status = 'selesai'"
))['total'] ?? 0;

$transaksiPending = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM transaksi WHERE status = 'pending'"
))['total'] ?? 0;

$transaksiBatal = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM transaksi WHERE status = 'dibatalkan'"
))['total'] ?? 0;

$rataRataTransaksi = $transaksiSelesai > 0
    ? round($totalPendapatan / $transaksiSelesai)
    : 0;

// Data Pendapatan Bulan Ini vs Bulan Lalu
$pendapatanBulanIni = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COALESCE(SUM(total), 0) AS total
     FROM transaksi
     WHERE status = 'selesai'
     AND MONTH(created_at) = MONTH(NOW())
     AND YEAR(created_at) = YEAR(NOW())"
))['total'] ?? 0;

$pendapatanBulanLalu = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COALESCE(SUM(total), 0) AS total
     FROM transaksi
     WHERE status = 'selesai'
     AND MONTH(created_at) = MONTH(DATE_SUB(NOW(), INTERVAL 1 MONTH))
     AND YEAR(created_at) = YEAR(DATE_SUB(NOW(), INTERVAL 1 MONTH))"
))['total'] ?? 0;

$pertumbuhanBulan = 0;
if ($pendapatanBulanLalu > 0) {
    $pertumbuhanBulan = round((($pendapatanBulanIni - $pendapatanBulanLalu) / $pendapatanBulanLalu) * 100, 1);
} elseif ($pendapatanBulanIni > 0) {
    $pertumbuhanBulan = 100;
}

// Data Customer
$totalCustomer = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM users WHERE role = 'user'"
))['total'] ?? 0;

$customerBaru = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM users
     WHERE role = 'user'
     AND MONTH(created_at) = MONTH(NOW())"
))['total'] ?? 0;

// Top 5 Produk Terlaris
$queryTerlaris = mysqli_query(
    $conn,
    "SELECT
        products.name,
        products.price,
        SUM(detail_transaksi.jumlah) AS total_terjual,
        SUM(detail_transaksi.jumlah * detail_transaksi.harga) AS revenue
     FROM detail_transaksi
     JOIN products ON products.id = detail_transaksi.produk_id
     JOIN transaksi ON transaksi.id = detail_transaksi.transaksi_id
     WHERE transaksi.status = 'selesai'
     GROUP BY products.id, products.name, products.price
     ORDER BY total_terjual DESC
     LIMIT 5"
);
$produkTerlaris = [];
while ($row = mysqli_fetch_assoc($queryTerlaris)) {
    $produkTerlaris[] = $row;
}

// Produk dengan Stok Menipis (< 10)
$queryStokRendah = mysqli_query(
    $conn,
    "SELECT name, stock, price FROM products
     WHERE stock < 10
     ORDER BY stock ASC
     LIMIT 5"
);
$stokRendah = [];
while ($row = mysqli_fetch_assoc($queryStokRendah)) {
    $stokRendah[] = $row;
}

// Kategori Terpopuler
$queryKategori = mysqli_query(
    $conn,
    "SELECT categories.name, SUM(detail_transaksi.jumlah) as total
     FROM detail_transaksi
     JOIN products ON products.id = detail_transaksi.produk_id
     JOIN categories ON categories.id = products.category_id
     JOIN transaksi ON transaksi.id = detail_transaksi.transaksi_id
     WHERE transaksi.status = 'selesai'
     GROUP BY categories.id, categories.name
     ORDER BY total DESC
     LIMIT 3"
);
$kategoriPopuler = [];
while ($row = mysqli_fetch_assoc($queryKategori)) {
    $kategoriPopuler[] = $row;
}

// Jam Paling Sibuk
$queryPeak = mysqli_query(
    $conn,
    "SELECT HOUR(created_at) as jam, COUNT(*) as jml
     FROM transaksi
     WHERE status = 'selesai'
     GROUP BY HOUR(created_at)
     ORDER BY jml DESC
     LIMIT 1"
);
$peakHourData = mysqli_fetch_assoc($queryPeak);
$peakHour = $peakHourData ? $peakHourData['jam'] . ':00' : 'Belum ada data';


// ==========================================================
// 2. SMART LOCAL AI INTELLIGENCE ENGINE (RULE & DATA BASED)
// ==========================================================
function generateLocalUMKMInsight($topik, $customQuestion, $data) {
    $pendapatanFormatted   = "Rp " . number_format($data['totalPendapatan'], 0, ',', '.');
    $bulanIniFormatted     = "Rp " . number_format($data['pendapatanBulanIni'], 0, ',', '.');
    $bulanLaluFormatted    = "Rp " . number_format($data['pendapatanBulanLalu'], 0, ',', '.');
    $aovFormatted          = "Rp " . number_format($data['rataRataTransaksi'], 0, ',', '.');
    $pertumbuhanSign       = $data['pertumbuhanBulan'] >= 0 ? "+" . $data['pertumbuhanBulan'] : $data['pertumbuhanBulan'];
    
    $topProdukList = "";
    foreach ($data['produkTerlaris'] as $idx => $p) {
        $num = $idx + 1;
        $rev = "Rp " . number_format($p['revenue'], 0, ',', '.');
        $topProdukList .= "   {$num}. **{$p['name']}** — Terjual: **{$p['total_terjual']} porsi** | Kontribusi Omset: **{$rev}**\n";
    }
    if (empty($topProdukList)) {
        $topProdukList = "   (Belum ada transaksi produk selesai)\n";
    }

    $stokAlert = "";
    if (!empty($data['stokRendah'])) {
        foreach ($data['stokRendah'] as $s) {
            $stokAlert .= "   ⚠️ **{$s['name']}**: Sisa hanya **{$s['stock']} unit**\n";
        }
    } else {
        $stokAlert = "   ✅ Seluruh stok produk di atas ambang batas aman (≥ 10 unit).\n";
    }

    $katList = [];
    foreach ($data['kategoriPopuler'] as $k) {
        $katList[] = $k['name'] . " (" . $k['total'] . " terjual)";
    }
    $katString = !empty($katList) ? implode(', ', $katList) : "Semua Kategori";

    $response = "";

    switch ($topik) {
        case 'penjualan':
            $response = "📈 **LAPORAN ANALISIS PENJUALAN & TREN REVENUE**\n"
                      . "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n"
                      . "🔍 **1. Evaluasi Kinerja Finansial:**\n"
                      . "• **Total Omset Terkumpul:** {$pendapatanFormatted} dari {$data['transaksiSelesai']} transaksi sukses.\n"
                      . "• **Bulan Ini:** {$bulanIniFormatted} vs **Bulan Lalu:** {$bulanLaluFormatted} (Pertumbuhan: **{$pertumbuhanSign}%**).\n"
                      . "• **Average Order Value (AOV):** {$aovFormatted} per transaksi pelanggan.\n"
                      . "• **Jam Sibuk Penjualan (Peak Hour):** Sekitar pukul **{$data['peakHour']}**.\n\n"
                      . "💡 **2. Temuan Kunci (Key Takeaways):**\n"
                      . ($data['pertumbuhanBulan'] >= 0
                          ? "• Tren omset menunjukkan stabilitas positif. Pelanggan secara konsisten melakukan pesanan kopi dan pendukungnya.\n"
                          : "• Terjadi perlambatan omset dibandingkan bulan lalu. Diperlukan strategi aktivasi ulang pelanggan dan menu bundling.\n")
                      . "• Nilai rata-rata keranjang ({$aovFormatted}) menunjukkan potensi *upselling* dengan menawarkan pastry atau add-on espresso/syrup ekstra.\n\n"
                      . "🚀 **3. Rekomendasi Aksi Cepat (Actionable Steps):**\n"
                      . "1. **Happy Hour Promo:** Buat potongan harga khusus atau bundling pada jam sepi (di luar jam {$data['peakHour']}) untuk meratakan arus kas harian.\n"
                      . "2. **Menu Upselling:** Latih barista/kasir untuk selalu menyarankan menu pelengkap saat transaksi bernilai di bawah {$aovFormatted}.\n"
                      . "3. **Follow-up Pesanan Pending:** Terdapat {$data['transaksiPending']} pesanan pending yang perlu segera dikonfirmasi agar tidak menjadi transaksi batal.\n";
            break;

        case 'produk':
            $topName = !empty($data['produkTerlaris'][0]['name']) ? $data['produkTerlaris'][0]['name'] : "Kopi Unggulan";
            $response = "☕ **ANALISIS MENU ENGINEERING & PERFORMA PRODUK**\n"
                      . "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n"
                      . "🏆 **1. Bintang Menu (Top Sellers & Revenue Drivers):**\n"
                      . "{$topProdukList}\n"
                      . "• **Kategori Paling Diminati:** {$katString}.\n\n"
                      . "📊 **2. Analisis Boston Matrix Menu:**\n"
                      . "• **Star Product (Bintang):** **{$topName}** adalah produk penarik traffic utama (*traffic driver*). Pertahankan konsistensi rasa dan ketersediaan bahan baku kopi ini.\n"
                      . "• **Cash Cows:** Produk dengan volume stabil. Pastikan margin keuntungan untuk produk ini minimal berada di 60-70%.\n"
                      . "• **Slow Movers:** Produk yang belum masuk top 5 perlu dipertimbangkan untuk digabungkan ke paket hemat (bundling combo).\n\n"
                      . "🚀 **3. Rekomendasi Optimasi Menu:**\n"
                      . "1. **Bundling Juara:** Gandengkan **{$topName}** dengan produk makanan ringan atau varian kopi baru dengan diskon paket 10%.\n"
                      . "2. **Featured Menu:** Jadikan menu terlaris sebagai display utama di halaman depan aplikasi pelanggan dan papan menu outlet.\n"
                      . "3. **Cek Kualitas Bahan Baku:** Karena menu terlaris dikonsumsi paling banyak, pastikan suplai biji kopi dan susu tidak mengalami perubahan grade rasa.\n";
            break;

        case 'customer':
            $response = "👥 **ANALISIS PERILAKU & RETENSI PELANGGAN**\n"
                      . "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n"
                      . "📊 **1. Profil Basis Pelanggan:**\n"
                      . "• **Total Pelanggan Terdaftar:** {$data['totalCustomer']} akun pengguna.\n"
                      . "• **Pelanggan Baru Bulan Ini:** {$data['customerBaru']} akun baru.\n"
                      . "• **Rasio Transaksi per Customer:** Rata-rata " . ($data['totalCustomer'] > 0 ? round($data['transaksiSelesai'] / $data['totalCustomer'], 1) : 0) . " pesanan per pelanggan terdaftar.\n\n"
                      . "💡 **2. Wawasan Perilaku Pelanggan:**\n"
                      . "• Pertumbuhan pelanggan baru ({$data['customerBaru']} bulan ini) membuktikan minat organik yang baik terhadap brand Old Money Coffee.\n"
                      . "• Tantangan utama coffee shop UMKM adalah *churn rate* (pelanggan hanya beli 1 kali lalu tidak kembali).\n\n"
                      . "🚀 **3. Strategi Retensi & Loyalitas:**\n"
                      . "1. **Digital Stamp / Loyalty Card:** Berikan reward gratis 1 cup kopi setelah pembelian ke-5 untuk mengunci repeat order.\n"
                      . "2. **WhatsApp / Email Greeting:** Hubungi pelanggan yang belum berbelanja dalam 14 hari terakhir dengan voucher diskon selamat datang kembali.\n"
                      . "3. **Personalisasi Rekomendasi:** Manfaatkan AI Barista di aplikasi customer agar pelanggan mendapatkan rekomendasi rasa kopi yang tepat.\n";
            break;

        case 'stok':
            $response = "📦 **ANALISIS & REKOMENDASI MANAJEMEN INVENTORI**\n"
                      . "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n"
                      . "⚠️ **1. Peringatan Stok Kritis (Under Stock Level):**\n"
                      . "{$stokAlert}\n"
                      . "💡 **2. Analisis Risiko Operasional:**\n"
                      . (!empty($data['stokRendah'])
                          ? "• Terdapat produk yang menipis di bawah 10 unit. Jika terjadi lonjakan pesanan saat peak hour ({$data['peakHour']}), risiko kehabisan stok (*stockout*) sangat tinggi, yang berpotensi menghilangkan omset harian.\n"
                          : "• Manajemen inventori saat ini terkontrol dengan baik. Belum ada produk yang mencapai level kritis.\n")
                      . "\n🚀 **3. Tindakan Pencegahan & Optimasi Stok:**\n"
                      . "1. **Segera Lakukan Re-order:** Kontak supplier hari ini untuk produk yang berada dalam daftar peringatan stok.\n"
                      . "2. **Terapkan Metode FIFO (First In First Out):** Pastikan stok biji kopi dan sirup yang datang lebih awal digunakan terlebih dahulu untuk menjaga kesegaran (*freshness*).\n"
                      . "3. **Tentukan Buffer Stock:** Tetapkan ambang batas minimal 15 unit untuk bahan baku menu terlaris.\n";
            break;

        case 'custom':
        case 'umum':
        default:
            $promptPart = "";
            if (!empty($customQuestion)) {
                $promptPart = "🎯 **Jawaban atas Pertanyaan Pemilik:** *\"" . htmlspecialchars($customQuestion) . "\"*\n\n"
                            . "Berdasarkan data keuangan dan operasional coffee shop Anda saat ini:\n\n";
            }

            $response = "📊 **DIAGNOSA KESEHATAN BISNIS MENYELURUH (360° UMKM INSIGHT)**\n"
                      . "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n"
                      . $promptPart
                      . "💰 **1. Ringkasan Eksekutif Bisnis:**\n"
                      . "• **Omset Keseluruhan:** {$pendapatanFormatted} | **Omset Bulan Ini:** {$bulanIniFormatted} (Tren: **{$pertumbuhanSign}%**)\n"
                      . "• **Total Transaksi:** {$data['totalTransaksi']} pesanan ({$data['transaksiSelesai']} selesai, {$data['transaksiPending']} pending, {$data['transaksiBatal']} batal)\n"
                      . "• **Basis Pelanggan:** {$data['totalCustomer']} customer terdaftar ({$data['customerBaru']} pendaftar baru bulan ini)\n"
                      . "• **Keranjang Rata-rata (AOV):** {$aovFormatted} per transaksi\n\n"
                      . "☕ **2. Performa Produk & Menu:**\n"
                      . "{$topProdukList}\n"
                      . "📦 **3. Status Inventori:**\n"
                      . "{$stokAlert}\n"
                      . "🎯 **4. 4 Pilar Strategi Pertumbuhan Old Money Coffee:**\n"
                      . "1. **Monetisasi Peak Hour:** Maksimalkan kecepatan pelayanan di kasir dan bar pada jam sibuk ({$data['peakHour']}) untuk meningkatkan *table turnover*.\n"
                      . "2. **Paket Menu Kombinasi:** Gabungkan produk terlaris dengan menu baru agar margin profit keseluruhan terdongkrak.\n"
                      . "3. **Aktivasi Pelanggan Tidak Aktif:** Kirimkan voucher diskon digital khusus untuk pelanggan yang sudah terdaftar namun belum melakukan transaksi bulan ini.\n"
                      . "4. **Pengamanan Bahan Baku:** Hindari *out-of-stock* pada menu kopi utama agar kepuasan pelanggan tetap terjaga.\n";
            break;
    }

    return $response;
}


// ==========================================================
// 3. PROSES REQUEST FORM INSIGHT
// ==========================================================

$aiResponse = '';
$aiError    = '';
$aiSource   = '';
$activeTopik = 'umum';
$customQuestion = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && (isset($_POST['minta_insight']) || isset($_POST['action_ai']))) {

    $activeTopik    = $_POST['topik'] ?? 'umum';
    $customQuestion = trim($_POST['custom_question'] ?? '');

    // Susun data array untuk engine
    $businessData = [
        'totalPendapatan'    => $totalPendapatan,
        'totalTransaksi'     => $totalTransaksi,
        'transaksiSelesai'   => $transaksiSelesai,
        'transaksiPending'   => $transaksiPending,
        'transaksiBatal'     => $transaksiBatal,
        'rataRataTransaksi'  => $rataRataTransaksi,
        'pendapatanBulanIni' => $pendapatanBulanIni,
        'pendapatanBulanLalu'=> $pendapatanBulanLalu,
        'pertumbuhanBulan'   => $pertumbuhanBulan,
        'totalCustomer'      => $totalCustomer,
        'customerBaru'       => $customerBaru,
        'produkTerlaris'     => $produkTerlaris,
        'stokRendah'         => $stokRendah,
        'kategoriPopuler'    => $kategoriPopuler,
        'peakHour'           => $peakHour
    ];

    // Coba OpenAI jika ada API key yang valid
    $apiKey = "";
    $openAiSuccess = false;

    // Prompt OpenAI
    $openAiPrompt = "Analisis data bisnis Old Money Coffee berikut:\n"
                  . "Total Omset: Rp " . number_format($totalPendapatan, 0, ',', '.') . "\n"
                  . "Transaksi Selesai: $transaksiSelesai, Pending: $transaksiPending\n"
                  . "Pendapatan Bulan Ini: Rp " . number_format($pendapatanBulanIni, 0, ',', '.') . "\n"
                  . "Top Produk: " . json_encode($produkTerlaris) . "\n"
                  . "Topik yang diminta: $activeTopik.\n";
    if (!empty($customQuestion)) {
        $openAiPrompt .= "Pertanyaan khusus dari Owner: $customQuestion\n";
    }

    $requestData = [
        "model" => "gpt-4o-mini",
        "messages" => [
            [
                "role" => "system",
                "content" => "Kamu adalah Konsultan Bisnis F&B & Coffee Shop senior. Berikan analisis tajam, metrik terperinci, dan saran taktis praktis dalam Bahasa Indonesia yang profesional."
            ],
            [
                "role" => "user",
                "content" => $openAiPrompt
            ]
        ],
        "temperature" => 0.7
    ];

    $ch = curl_init("https://api.openai.com/v1/chat/completions");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => [
            "Content-Type: application/json",
            "Authorization: Bearer " . $apiKey
        ],
        CURLOPT_POSTFIELDS     => json_encode($requestData),
        CURLOPT_TIMEOUT        => 8,
        CURLOPT_SSL_VERIFYPEER => false
    ]);

    $curlResponse = curl_exec($ch);
    $httpCode     = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($curlResponse !== false && $httpCode === 200) {
        $result = json_decode($curlResponse, true);
        if (isset($result['choices'][0]['message']['content'])) {
            $aiResponse    = $result['choices'][0]['message']['content'];
            $aiSource      = 'OpenAI GPT-4o-mini (Cloud AI)';
            $openAiSuccess = true;
        }
    }

    // Jika OpenAI offline / 429 quota exhausted / gagal, gunakan Smart UMKM Engine
    if (!$openAiSuccess) {
        $aiResponse = generateLocalUMKMInsight($activeTopik, $customQuestion, $businessData);
        $aiSource   = 'Smart UMKM Intelligence Engine (Local AI - Data Real-time Aktif)';
    }
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart AI Business Insight | Old Money Coffee</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background: #f7f1e8;
            color: #3b2519;
            min-height: 100vh;
        }

        /* SIDEBAR */
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: 250px;
            height: 100vh;
            background: #23160e;
            padding: 30px 20px;
            color: white;
            overflow-y: auto;
            z-index: 100;
        }

        .logo {
            font-family: Georgia, serif;
            font-size: 21px;
            font-weight: bold;
            text-align: center;
            margin-bottom: 35px;
            color: #f7f1e8;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            padding-bottom: 20px;
        }

        .menu-title {
            color: #9d8575;
            font-size: 11px;
            letter-spacing: 1.5px;
            margin: 22px 10px 10px;
            font-weight: 600;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #d9c8ba;
            text-decoration: none;
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 13.5px;
            margin-bottom: 4px;
            transition: all 0.25s ease;
        }

        .sidebar a:hover, .sidebar a.active {
            background: #4b2e1f;
            color: #fff;
            transform: translateX(3px);
        }

        .sidebar .admin-profile {
            margin-top: 35px;
            padding: 15px;
            background: rgba(255,255,255,0.06);
            border-radius: 12px;
            font-size: 12px;
            color: #d9c8ba;
            text-align: center;
        }

        .sidebar .btn-logout {
            display: block;
            margin-top: 10px;
            padding: 8px 12px;
            background: #a45d32;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-size: 12px;
            font-weight: bold;
            transition: 0.2s;
        }

        .sidebar .btn-logout:hover {
            background: #873e1c;
        }

        /* MAIN CONTENT */
        .main {
            margin-left: 250px;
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
            font-size: 30px;
            color: #23160e;
        }

        .header p {
            color: #806f63;
            font-size: 13.5px;
            margin-top: 6px;
        }

        .badge-ai {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            background: #23160e;
            color: #e9c9a7;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            border: 1px solid rgba(233, 201, 167, 0.3);
        }

        /* STATS GRID */
        .stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 18px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: #fffaf4;
            border: 1px solid #eadccd;
            border-radius: 16px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(59,37,25,0.03);
            transition: transform 0.2s;
        }

        .stat-card:hover {
            transform: translateY(-2px);
        }

        .stat-card h3 {
            font-size: 11.5px;
            color: #806f63;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            margin-bottom: 8px;
        }

        .stat-card strong {
            font-size: 21px;
            color: #23160e;
            display: block;
        }

        .stat-card .trend {
            font-size: 11.5px;
            margin-top: 6px;
            font-weight: bold;
        }

        .trend-up { color: #2e7d32; }
        .trend-down { color: #c62828; }

        /* GRID CONTENT */
        .content-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 22px;
            margin-bottom: 22px;
        }

        .panel {
            background: #fffaf4;
            border: 1px solid #eadccd;
            border-radius: 18px;
            padding: 26px;
            box-shadow: 0 4px 15px rgba(59,37,25,0.03);
        }

        .panel h2 {
            font-family: Georgia, serif;
            font-size: 18px;
            margin-bottom: 18px;
            color: #23160e;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        /* RANK ITEM */
        .rank-item {
            display: flex;
            align-items: center;
            gap: 14px;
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
            font-size: 11.5px;
            font-weight: bold;
            flex-shrink: 0;
        }

        .rank-name {
            flex: 1;
            font-size: 13px;
            font-weight: 600;
        }

        .rank-sold {
            font-size: 12px;
            color: #a45d32;
            font-weight: bold;
        }

        /* STOK ITEM */
        .stok-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid #eee3d8;
            font-size: 13px;
        }

        .stok-item:last-child {
            border-bottom: none;
        }

        .stok-badge {
            background: #ffebee;
            color: #c62828;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: bold;
        }

        /* AI CONSOLE PANEL */
        .ai-console {
            background: #23160e;
            color: white;
            border: 1px solid #3d2618;
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(35,22,14,0.25);
        }

        .ai-console h2 {
            font-family: Georgia, serif;
            font-size: 22px;
            color: #f7f1e8;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .ai-console p.sub {
            color: #bda99a;
            font-size: 13.5px;
            margin-bottom: 22px;
        }

        /* PILLS TOPIK */
        .topic-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 20px;
        }

        .pill-btn {
            background: rgba(255,255,255,0.08);
            border: 1px solid rgba(255,255,255,0.15);
            color: #f0e4d7;
            padding: 9px 18px;
            border-radius: 25px;
            font-size: 12.5px;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .pill-btn:hover, .pill-btn.active {
            background: #e9c9a7;
            color: #23160e;
            font-weight: 600;
            border-color: #e9c9a7;
        }

        /* FORM */
        .ai-form-group {
            margin-bottom: 18px;
        }

        .ai-input {
            width: 100%;
            background: rgba(255,255,255,0.06);
            border: 1px solid rgba(255,255,255,0.18);
            border-radius: 12px;
            padding: 14px 18px;
            color: white;
            font-size: 13.5px;
            outline: none;
            transition: border 0.2s;
            resize: vertical;
        }

        .ai-input:focus {
            border-color: #e9c9a7;
            background: rgba(255,255,255,0.1);
        }

        .ai-input::placeholder {
            color: rgba(255,255,255,0.4);
        }

        .ai-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .btn-submit-ai {
            background: #e9c9a7;
            color: #23160e;
            border: none;
            border-radius: 25px;
            padding: 13px 30px;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
        }

        .btn-submit-ai:hover {
            background: #dfb68e;
            transform: translateY(-1px);
        }

        /* RESPONSE BOX */
        .response-container {
            margin-top: 30px;
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.12);
            border-radius: 16px;
            padding: 25px;
        }

        .response-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            padding-bottom: 15px;
            margin-bottom: 18px;
            flex-wrap: wrap;
            gap: 10px;
        }

        .response-source {
            font-size: 12px;
            color: #e9c9a7;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .response-buttons {
            display: flex;
            gap: 8px;
        }

        .btn-small-ai {
            background: rgba(255,255,255,0.1);
            color: #f7f1e8;
            border: 1px solid rgba(255,255,255,0.2);
            padding: 6px 14px;
            border-radius: 8px;
            font-size: 11.5px;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-small-ai:hover {
            background: rgba(255,255,255,0.2);
        }

        .response-body {
            font-size: 13.5px;
            line-height: 1.85;
            color: #f5ede6;
            white-space: pre-wrap;
            font-family: inherit;
        }

        /* SPINNER */
        .spinner {
            display: none;
            width: 16px;
            height: 16px;
            border: 2px solid rgba(35,22,14,0.3);
            border-top-color: #23160e;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* RESPONSIVE */
        @media (max-width: 1024px) {
            .stats { grid-template-columns: repeat(2, 1fr); }
            .content-grid { grid-template-columns: 1fr; }
        }

        @media (max-width: 768px) {
            .sidebar { position: relative; width: 100%; height: auto; }
            .main { margin-left: 0; padding: 20px; }
            .stats { grid-template-columns: 1fr; }
        }
    </style>
</head>

<body>

    <!-- ==================== SIDEBAR ==================== -->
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
            <div>👤 <strong><?php echo htmlspecialchars($_SESSION['admin_name'] ?? 'Admin Old Money'); ?></strong></div>
            <div style="color:#bda99a;margin-top:3px;">Owner / Administrator</div>
            <a href="logout.php" class="btn-logout">🚪 Keluar (Logout)</a>
        </div>
    </aside>

    <!-- ==================== MAIN CONTENT ==================== -->
    <main class="main">

        <!-- HEADER -->
        <header class="header">
            <div>
                <h1>🤖 Smart AI Business Insight</h1>
                <p>Analisis kecerdasan buatan berbasis data riil penjualan, tren menu, dan pola pelanggan UMKM.</p>
            </div>
            <div>
                <span class="badge-ai">
                    ⚡ Smart Intelligence Engine Aktif
                </span>
            </div>
        </header>

        <!-- KPI STATS -->
        <section class="stats">
            <div class="stat-card">
                <h3>💰 Total Omset Selesai</h3>
                <strong>Rp <?php echo number_format($totalPendapatan, 0, ',', '.'); ?></strong>
                <div class="trend <?php echo $pertumbuhanBulan >= 0 ? 'trend-up' : 'trend-down'; ?>">
                    <?php echo $pertumbuhanBulan >= 0 ? '▲' : '▼'; ?> <?php echo abs($pertumbuhanBulan); ?>% vs bulan lalu
                </div>
            </div>

            <div class="stat-card">
                <h3>📅 Omset Bulan Ini</h3>
                <strong>Rp <?php echo number_format($pendapatanBulanIni, 0, ',', '.'); ?></strong>
                <div class="trend" style="color:#806f63;">
                    Bulan Lalu: Rp <?php echo number_format($pendapatanBulanLalu, 0, ',', '.'); ?>
                </div>
            </div>

            <div class="stat-card">
                <h3>🛒 Keranjang Rata-rata (AOV)</h3>
                <strong>Rp <?php echo number_format($rataRataTransaksi, 0, ',', '.'); ?></strong>
                <div class="trend" style="color:#806f63;">
                    Dari <?php echo $transaksiSelesai; ?> pesanan berhasil
                </div>
            </div>

            <div class="stat-card">
                <h3>👥 Pelanggan Terdaftar</h3>
                <strong><?php echo $totalCustomer; ?> User</strong>
                <div class="trend trend-up">
                    +<?php echo $customerBaru; ?> pendaftar baru bulan ini
                </div>
            </div>
        </section>

        <!-- AI CONSOLE PANEL -->
        <section class="ai-console">
            <h2>✨ Konsultasi AI Bisnis Kopi</h2>
            <p class="sub">Pilih topik analisa yang ingin dibedah atau ajukan pertanyaan spesifik tentang strategi kedai kopi Anda.</p>

            <form method="POST" id="formAI">
                <input type="hidden" name="action_ai" value="1">
                <input type="hidden" name="topik" id="inputTopik" value="<?php echo htmlspecialchars($activeTopik); ?>">

                <!-- PILIH TOPIK CEPAT -->
                <div class="topic-pills">
                    <button type="button" class="pill-btn <?php echo $activeTopik === 'umum' ? 'active' : ''; ?>" onclick="pilihTopik('umum')">
                        📊 Diagnosa Bisnis Menyeluruh
                    </button>
                    <button type="button" class="pill-btn <?php echo $activeTopik === 'penjualan' ? 'active' : ''; ?>" onclick="pilihTopik('penjualan')">
                        📈 Analisis Penjualan & Jam Sibuk
                    </button>
                    <button type="button" class="pill-btn <?php echo $activeTopik === 'produk' ? 'active' : ''; ?>" onclick="pilihTopik('produk')">
                        ☕ Evaluasi Menu & Produk Bintang
                    </button>
                    <button type="button" class="pill-btn <?php echo $activeTopik === 'customer' ? 'active' : ''; ?>" onclick="pilihTopik('customer')">
                        👥 Retensi & Loyalitas Pelanggan
                    </button>
                    <button type="button" class="pill-btn <?php echo $activeTopik === 'stok' ? 'active' : ''; ?>" onclick="pilihTopik('stok')">
                        📦 Peringatan & Manajemen Stok
                    </button>
                </div>

                <!-- PERTANYAAN KHUSUS (OPSIONAL) -->
                <div class="ai-form-group">
                    <textarea 
                        name="custom_question" 
                        id="customQuestion" 
                        class="ai-input" 
                        rows="2" 
                        placeholder="Ada pertanyaan spesifik? Contoh: 'Bagaimana cara menaikkan penjualan di hari kerja?' atau 'Menu apa yang cocok dibundling dengan kopi susu?'"
                    ><?php echo htmlspecialchars($customQuestion); ?></textarea>
                </div>

                <!-- SUBMIT -->
                <div class="ai-actions">
                    <button type="submit" name="minta_insight" class="btn-submit-ai" id="btnSubmitAI">
                        <span class="spinner" id="btnSpinner"></span>
                        <span id="btnLabel">🚀 Hasilkan Insight AI</span>
                    </button>

                    <div style="font-size:12px;color:#bda99a;">
                        💡 <em>Didukung Hybrid AI: Cloud OpenAI & Built-in Smart UMKM Intelligence</em>
                    </div>
                </div>
            </form>

            <!-- TAMPILAN RESPON AI -->
            <?php if (!empty($aiResponse)): ?>
                <div class="response-container" id="reportArea">
                    <div class="response-header">
                        <div class="response-source">
                            <span>🤖</span>
                            <strong><?php echo htmlspecialchars($aiSource); ?></strong>
                        </div>
                        <div class="response-buttons">
                            <button type="button" class="btn-small-ai" onclick="copyReport()">📋 Salin Teks</button>
                            <button type="button" class="btn-small-ai" onclick="window.print()">🖨️ Cetak</button>
                        </div>
                    </div>
                    <div class="response-body" id="reportBody"><?php echo htmlspecialchars($aiResponse); ?></div>
                </div>
            <?php endif; ?>
        </section>

        <!-- GRID DETAIL DATA -->
        <div class="content-grid">
            <!-- TOP 5 PRODUK -->
            <div class="panel">
                <h2>
                    <span>☕ 5 Produk Terlaris</span>
                    <span style="font-size:12px;color:#806f63;font-weight:normal;">Data Riil</span>
                </h2>

                <?php if (!empty($produkTerlaris)): ?>
                    <?php foreach ($produkTerlaris as $i => $p): ?>
                        <div class="rank-item">
                            <div class="rank-num"><?php echo $i + 1; ?></div>
                            <div class="rank-name">
                                <?php echo htmlspecialchars($p['name']); ?>
                                <br>
                                <small style="color:#806f63;font-weight:normal;">
                                    Rp <?php echo number_format($p['price'], 0, ',', '.'); ?> / cup • Total Omset: Rp <?php echo number_format($p['revenue'], 0, ',', '.'); ?>
                                </small>
                            </div>
                            <div class="rank-sold">
                                <?php echo $p['total_terjual']; ?> terjual
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="color:#806f63;font-size:13px;">Belum ada pesanan selesai yang tercatat.</p>
                <?php endif; ?>
            </div>

            <!-- PERINGATAN STOK -->
            <div class="panel">
                <h2>
                    <span>⚠️ Stok Perlu Perhatian</span>
                    <span style="font-size:12px;color:#806f63;font-weight:normal;">Ambang < 10 Unit</span>
                </h2>

                <?php if (!empty($stokRendah)): ?>
                    <?php foreach ($stokRendah as $s): ?>
                        <div class="stok-item">
                            <div>
                                <strong><?php echo htmlspecialchars($s['name']); ?></strong>
                                <div style="font-size:11px;color:#806f63;">Rp <?php echo number_format($s['price'], 0, ',', '.'); ?></div>
                            </div>
                            <span class="stok-badge">
                                Sisa <?php echo $s['stock']; ?> cup
                            </span>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="color:#2e7d32;font-size:13px;font-weight:600;">
                        ✅ Seluruh inventori dalam level aman (≥ 10 unit).
                    </p>
                <?php endif; ?>
            </div>
        </div>

    </main>

    <script>
        function pilihTopik(topik) {
            document.getElementById('inputTopik').value = topik;
            document.querySelectorAll('.pill-btn').forEach(btn => btn.classList.remove('active'));
            event.target.classList.add('active');
        }

        document.getElementById('formAI').addEventListener('submit', function() {
            document.getElementById('btnSpinner').style.display = 'inline-block';
            document.getElementById('btnLabel').innerText = 'Sedang Menganalisis Data...';
        });

        function copyReport() {
            const text = document.getElementById('reportBody').innerText;
            navigator.clipboard.writeText(text).then(() => {
                alert('Laporan AI berhasil disalin ke clipboard! 📋');
            }).catch(err => {
                alert('Gagal menyalin: ' + err);
            });
        }
    </script>

</body>
</html>
