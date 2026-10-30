<?php

header("Content-Type: application/json");

require_once "database.php";


// ======================================================
// 1. AMBIL PESAN CUSTOMER
// ======================================================

$data = json_decode(
    file_get_contents("php://input"),
    true
);

$message = trim($data['message'] ?? '');


if ($message === '') {

    echo json_encode([
        "reply" => "Coba ceritakan kopi yang kamu inginkan ☕"
    ]);

    exit;
}


// ======================================================
// 2. AMBIL MENU DARI DATABASE
// ======================================================

$query = mysqli_query(
    $conn,
    "SELECT
        products.id,
        products.name,
        products.price,
        products.description,
        products.flavor,
        products.stock,
        categories.name AS category_name
     FROM products
     LEFT JOIN categories
        ON categories.id = products.category_id
     WHERE products.stock > 0
     ORDER BY products.price ASC"
);


$menu = [];


while ($row = mysqli_fetch_assoc($query)) {

    $menu[] = [
        "id" =>
            (int) $row['id'],

        "nama" =>
            $row['name'],

        "harga_num" =>
            (float) $row['price'],

        "harga" =>
            "Rp" . number_format(
                $row['price'],
                0,
                ',',
                '.'
            ),

        "kategori" =>
            $row['category_name'] ?? 'Menu',

        "deskripsi" =>
            $row['description'] ?? '',

        "flavor" =>
            $row['flavor'] ?? ''
    ];
}


// ======================================================
// 3. CEK JIKA MENU KOSONG
// ======================================================

if (empty($menu)) {

    echo json_encode([
        "reply" =>
            "Maaf, saat ini belum ada menu yang tersedia ☕"
    ]);

    exit;
}


// ======================================================
// 4. UBAH DATA MENU MENJADI TEXT
// ======================================================

$menuText = "";

foreach ($menu as $item) {

    $menuText .=
        "- " .
        $item['nama'] .
        " | " .
        $item['harga'] .
        " | Kategori: " .
        $item['kategori'] .
        " | Flavor: " .
        $item['flavor'] .
        " | " .
        $item['deskripsi'] .
        "\n";
}


// ======================================================
// 5. API KEY
// ======================================================


$apiKey = getenv("OPENAI_API_KEY") ?: "";

if (empty($apiKey)) {
    $reply = resolveBaristaIntelligence($message, $menu);

    echo json_encode([
        "reply" => $reply
    ]);

    exit;
}


// ======================================================
// 6. PROMPT AI
// ======================================================

$systemPrompt = "

Kamu adalah AI Barista untuk OldMoneyCoffee.

Tugas kamu adalah membantu customer memilih menu
berdasarkan keinginan, selera, kondisi, atau preferensi
yang mereka ceritakan.

Gunakan HANYA menu yang tersedia di database.

Jangan membuat nama menu baru.

Jangan merekomendasikan menu yang tidak ada.

Analisis pesan customer terlebih dahulu.

Contoh:

Customer:
'Aku tidak terlalu suka kopi pahit.'

Kamu dapat mempertimbangkan menu dengan karakter
creamy atau sweet dan menghindari menu yang strong.

Customer:
'Aku lagi ngantuk.'

Kamu dapat mempertimbangkan kopi dengan karakter
yang lebih kuat.

Customer:
'Aku suka yang creamy.'

Prioritaskan menu yang memiliki karakter creamy.

Berikan alasan singkat mengapa menu tersebut cocok.

Jika ada beberapa pilihan, berikan maksimal 2 rekomendasi.

Jawaban harus menggunakan bahasa Indonesia
yang natural seperti barista.

Jangan mengatakan bahwa kamu membaca database.

Jangan menampilkan seluruh daftar menu.

Format jawaban:

☕ Rekomendasi untuk kamu:

**Nama Menu**
Harga

Alasan singkat.

Jika ada alternatif:

**Alternatif: Nama Menu**
Harga

Alasan singkat.

Menu yang tersedia:

$menuText

";


// ======================================================
// 7. REQUEST KE OPENAI
// ======================================================

$url = "https://api.openai.com/v1/chat/completions";


$requestData = [

    "model" => "gpt-4o-mini",

    "messages" => [

        [
            "role"    => "system",
            "content" => $systemPrompt
        ],

        [
            "role"    => "user",
            "content" => $message
        ]

    ],

    "max_tokens" => 500,

    "temperature" => 0.7

];


// ======================================================
// 8. CURL
// ======================================================

$ch = curl_init($url);


curl_setopt_array(
    $ch,
    [

        CURLOPT_RETURNTRANSFER => true,

        CURLOPT_POST => true,

        CURLOPT_HTTPHEADER => [

            "Content-Type: application/json",

            "Authorization: Bearer " . $apiKey

        ],

        CURLOPT_POSTFIELDS =>
            json_encode($requestData),

        CURLOPT_TIMEOUT => 60

    ]
);


$response = curl_exec($ch);


$httpCode =
    curl_getinfo(
        $ch,
        CURLINFO_HTTP_CODE
    );


$curlError =
    curl_error($ch);


curl_close($ch);


// ======================================================
// 9. CEK ERROR CURL
// ======================================================

if ($response === false) {

    echo json_encode([

        "reply" =>
            "AI Barista tidak dapat terhubung. Coba lagi ya ☕"

    ]);

    exit;
}


// ======================================================
// 10. CEK RESPONSE API
// ======================================================

$result =
    json_decode(
        $response,
        true
    );


$reply = "";

// Jika API OpenAI berhasil mengembalikan respons teks
if (
    isset($result['choices'][0]['message']['content']) &&
    trim($result['choices'][0]['message']['content']) !== ''
) {
    $reply = $result['choices'][0]['message']['content'];
} else {
    // ======================================================
    // 11. SMART AI BARISTA INTELLIGENCE ENGINE (FALLBACK)
    // ======================================================
    $reply = resolveBaristaIntelligence($message, $menu);
}

function resolveBaristaIntelligence($message, $menu) {
    $msg = strtolower(trim($message));

    // 1. Sapaan / Salam
    if (preg_match('/^(halo|hai|hi|hello|pagi|siang|sore|malam|assalamualaikum|tes|test|permisi)\b/i', $msg)) {
        return "Halo! Selamat datang di **Old Money Coffee** ☕🤎\n\n"
             . "Saya AI Barista pribadi kamu. Mau cari kopi yang **strong** biar fokus melek, kopi susu **creamy & manis**, minuman **non-kopi**, atau rekomendasi menu paling terjangkau?";
    }

    // 2. Pertanyaan Daftar / List Menu
    if (preg_match('/(menu apa aja|daftar menu|list menu|ada apa aja|semua menu|pilihan menu|lihat menu)/i', $msg)) {
        $out = "☕ **Menu Pilihan di Old Money Coffee:**\n\n";
        $grouped = [];
        foreach ($menu as $m) {
            $cat = $m['kategori'] ?: 'Lainnya';
            $grouped[$cat][] = "• **{$m['nama']}** ({$m['harga']}) — " . ($m['flavor'] ?: $m['deskripsi']);
        }
        foreach ($grouped as $cat => $items) {
            $out .= "**[ $cat ]**\n" . implode("\n", $items) . "\n\n";
        }
        $out .= "Mau coba yang mana hari ini? Ceritakan selera kamu, saya siap rekomendasikan!";
        return $out;
    }

    // 3. Deteksi Penolakan Rasa / Negasi (User TIDAK ingin rasa tertentu)
    $negWords = '(tidak|ngga|nggak|gak|ga|kurang|jangan|tanpa|bukan|anti|gamau|ga mau|ngga mau)';
    
    $notBitter = (bool) preg_match('/' . $negWords . '\s+.*?\b(pahit|strong|pekat|hitam)\b/i', $msg);
    $notSweet  = (bool) preg_match('/' . $negWords . '\s+.*?\b(manis|sweet|gula|caramel)\b/i', $msg);
    $notCreamy = (bool) preg_match('/' . $negWords . '\s+.*?\b(creamy|susu|milk)\b/i', $msg);
    $notCold   = (bool) preg_match('/' . $negWords . '\s+.*?\b(dingin|es|ice)\b/i', $msg);
    
    // notCoffee HANYA jika menolak kopi secara umum dan BUKAN menolak "kopi pahit" / "kopi manis"
    $notCoffee = !$notBitter && !$notSweet && (bool) preg_match('/' . $negWords . '\s+.*?\b(kopi|coffee|espresso|kafein)\b/i', $msg);

    // 4. Deteksi Niat Positif
    $isCheapest = (bool) preg_match('/\b(paling murah|termurah|murah|hemat|terjangkau|budget|kantong|irit|terhemat|merakyat)\b/i', $msg);
    $isExpensive = (bool) preg_match('/\b(paling mahal|termahal|mahal|premium|mewah|tertinggi|signature|eksklusif)\b/i', $msg);
    
    $isNonCoffee = $notCoffee || (bool) preg_match('/\b(bukan\s+(kopi|coffee)|non[ -]?(kopi|coffee)|selain\s+(kopi|coffee)|tanpa\s+(kopi|coffee)|gak\s+ada\s+(kopi|coffee)|ga\s+ada\s+(kopi|coffee)|matcha|tea|teh|cokelat|chocolate)\b/i', $msg);
    $isCoffee = !$isNonCoffee && (bool) preg_match('/\b(kopi|coffee|ngopi|cappuccino|latte|espresso|americano)\b/i', $msg);
    $isFood = (bool) preg_match('/\b(makan|makanan|snack|cemilan|pastry|roti|croissant|wings|ayam|laper|lapar|cake|kue|dessert)\b/i', $msg);

    // Filter kandidat produk berdasarkan kategori yang diminta
    $candidates = $menu;
    if ($isNonCoffee) {
        $filtered = array_filter($candidates, fn($item) => strtolower($item['kategori']) === 'non-coffee');
        if (!empty($filtered)) $candidates = array_values($filtered);
    } elseif ($isCoffee) {
        $filtered = array_filter($candidates, fn($item) => strtolower($item['kategori']) === 'coffee');
        if (!empty($filtered)) $candidates = array_values($filtered);
    } elseif ($isFood) {
        $filtered = array_filter($candidates, fn($item) => in_array(strtolower($item['kategori']), ['food', 'dessert']));
        if (!empty($filtered)) $candidates = array_values($filtered);
    }

    // 5. Cek apakah user menanyakan produk spesifik berdasarkan nama
    foreach ($menu as $item) {
        if (stripos($msg, strtolower($item['nama'])) !== false) {
            return "☕ **" . $item['nama'] . "**\n"
                 . $item['harga'] . " (" . $item['kategori'] . ")\n\n"
                 . ($item['deskripsi'] ? $item['deskripsi'] . " " : "")
                 . "Karakter rasa: " . ($item['flavor'] ?: 'Spesial') . ".\n\n"
                 . "Pilihan sempurna untuk dinikmati! Kamu bisa langsung memasukkannya ke keranjang 🤎";
        }
    }

    $icon = $isNonCoffee ? "🍵" : ($isFood ? "🥐" : "☕");

    // 6. Penanganan MENU TERMURAH / PALING HEMAT
    if ($isCheapest) {
        usort($candidates, fn($a, $b) => $a['harga_num'] <=> $b['harga_num']);
        $best = $candidates[0];
        $alt  = $candidates[1] ?? null;

        $targetText = $isCoffee ? "kopi" : ($isNonCoffee ? "minuman non-kopi" : ($isFood ? "camilan" : "menu"));
        $reply = "{$icon} Rekomendasi {$targetText} paling ramah kantong untuk kamu:\n\n"
               . "**" . $best['nama'] . "**\n"
               . $best['harga'] . "\n\n"
               . ($best['deskripsi'] ? $best['deskripsi'] . " " : "")
               . "Karakter rasa: " . ($best['flavor'] ?: $best['kategori']) . ". "
               . "Ini adalah pilihan {$targetText} paling hemat dan terjangkau di Old Money Coffee tanpa mengurangi cita rasa!";

        if ($alt && $alt['id'] !== $best['id']) {
            $reply .= "\n\n**Alternatif terjangkau lainnya:**\n"
                    . "**" . $alt['nama'] . "**\n"
                    . $alt['harga'] . "\n\n"
                    . ($alt['deskripsi'] ?: "Opsi favorit lain dengan harga bersahabat.");
        }
        return $reply;
    }

    // 7. Penanganan MENU PALING MAHAL / PREMIUM
    if ($isExpensive) {
        usort($candidates, fn($a, $b) => $b['harga_num'] <=> $a['harga_num']);
        $best = $candidates[0];
        $alt  = $candidates[1] ?? null;

        $targetText = $isCoffee ? "kopi" : ($isNonCoffee ? "minuman non-kopi" : ($isFood ? "menu makanan" : "menu"));
        $reply = "✨ Rekomendasi {$targetText} paling premium untuk kamu:\n\n"
               . "**" . $best['nama'] . "**\n"
               . $best['harga'] . "\n\n"
               . ($best['deskripsi'] ? $best['deskripsi'] . " " : "")
               . "Karakter rasa: " . ($best['flavor'] ?: $best['kategori']) . ". "
               . "Varian signature paling istimewa dengan bahan baku terbaik kami!";

        if ($alt && $alt['id'] !== $best['id']) {
            $reply .= "\n\n**Pilihan premium alternatif:**\n"
                    . "**" . $alt['nama'] . "**\n"
                    . $alt['harga'] . "\n\n"
                    . ($alt['deskripsi'] ?: "Varian favorit kelas premium lainnya.");
        }
        return $reply;
    }

    // 8. KASUS KHUSUS: USER TIDAK SUKA KOPI PAHIT
    if ($notBitter) {
        // Ambil kopi yang creamy atau sweet, buang yang strong / americano
        $mildOptions = array_values(array_filter($candidates, function($c) {
            $comb = strtolower($c['nama'] . ' ' . $c['flavor'] . ' ' . $c['deskripsi']);
            return strpos($comb, 'strong') === false && strpos($comb, 'americano') === false;
        }));

        usort($mildOptions, function($a, $b) {
            $aScore = (stripos($a['nama'], 'Latte') !== false) ? 2 : 1;
            $bScore = (stripos($b['nama'], 'Latte') !== false) ? 2 : 1;
            return $bScore - $aScore;
        });

        $best = $mildOptions[0] ?? $candidates[0];
        $alt  = $mildOptions[1] ?? ($mildOptions[2] ?? null);

        $reply = "☕ Rekomendasi kopi ramah di lidah (tidak pahit) untuk kamu:\n\n"
               . "**" . $best['nama'] . "**\n"
               . $best['harga'] . "\n\n"
               . ($best['deskripsi'] ? $best['deskripsi'] . " " : "")
               . "Karakter rasa: " . ($best['flavor'] ?: 'Creamy & Lembut') . ". "
               . "Karena kamu tidak terlalu suka kopi yang pahit, pilihan ini pas banget! Perpaduan espresso dengan susu segar membuat rasa kopinya halus, creamy, dan nikmat tanpa rasa pahit yang menusuk di tenggorokan 🤎";

        if ($alt && $alt['id'] !== $best['id']) {
            $reply .= "\n\n**Alternatif manis & creamy lainnya:**\n"
                    . "**" . $alt['nama'] . "**\n"
                    . $alt['harga'] . "\n\n"
                    . ($alt['deskripsi'] ?: "Pilihan kopi susu dengan rasa manis yang nyaman di lidah.");
        }
        return $reply;
    }

    // 9. Niat Rasa Lainnya
    $isStrong = !$notBitter && (bool) preg_match('/\b(ngantuk|kantuk|begadang|melek|lembur|kuat|strong|pahit|hitam|espresso|fokus|energi|kerja)\b/i', $msg);
    $isSweet = !$notSweet && (bool) preg_match('/\b(manis|sweet|gula|caramel|aren|syrup)\b/i', $msg);
    $isCreamy = !$notCreamy && (bool) preg_match('/\b(creamy|susu|milk|lembut|gurih|foam)\b/i', $msg);
    $isCold = !$notCold && (bool) preg_match('/\b(dingin|segar|es|ice|fresh|haus|panas-panas|sejuk)\b/i', $msg);

    // Scoring
    $scored = [];
    foreach ($candidates as $item) {
        $score = 1;
        $combined = strtolower($item['nama'] . ' ' . $item['deskripsi'] . ' ' . $item['flavor'] . ' ' . $item['kategori']);

        if ($isStrong && (strpos($combined, 'strong') !== false || strpos($combined, 'bold') !== false || strpos($combined, 'espresso') !== false || strpos($combined, 'americano') !== false)) {
            $score += 15;
        }
        if ($isSweet && (strpos($combined, 'sweet') !== false || strpos($combined, 'manis') !== false || strpos($combined, 'caramel') !== false || strpos($combined, 'aren') !== false)) {
            $score += 10;
        }
        if ($isCreamy && (strpos($combined, 'creamy') !== false || strpos($combined, 'latte') !== false || strpos($combined, 'cappuccino') !== false || strpos($combined, 'milk') !== false || strpos($combined, 'susu') !== false)) {
            $score += 8;
        }
        if ($isCold && (strpos($combined, 'ice') !== false || strpos($combined, 'cold') !== false || strpos($combined, 'fresh') !== false)) {
            $score += 5;
        }

        // Jika tidak ada preferensi spesifik kopi, prioritaskan Cappuccino atau Cafe Latte sebagai crowd favorite
        if ($isCoffee && !$isStrong && !$isSweet && !$isCreamy && !$isCold) {
            if (strpos($combined, 'cappuccino') !== false) $score += 6;
            if (strpos($combined, 'cafe latte') !== false) $score += 5;
        }

        $scored[] = ['item' => $item, 'score' => $score];
    }

    usort($scored, fn($a, $b) => $b['score'] <=> $a['score']);
    $best = $scored[0]['item'] ?? $candidates[0];
    $alt  = $scored[1]['item'] ?? null;

    $reason = "Sangat pas dengan selera yang kamu ceritakan!";
    if ($isStrong) {
        $reason = "Pilihan sempurna untuk mengusir kantuk dan meningkatkan fokus dengan rasa kopi yang mantap.";
    } elseif ($isSweet) {
        $reason = "Rasa manisnya yang pas memberikan sensasi nyaman dan mood booster seketika.";
    } elseif ($isCreamy) {
        $reason = "Perpaduan rasa creamy lembut yang memanjakan lidah di setiap tegukan.";
    } elseif ($isNonCoffee) {
        $reason = "Pilihan minuman non-kopi yang menyegarkan dengan paduan rasa lembut dan manis yang pas.";
    } elseif ($isFood) {
        $reason = "Camilan pendamping lezat yang sangat pas untuk melengkapi waktu santaimu.";
    } elseif ($isCoffee) {
        $reason = "Menu signature andalan kami dengan racikan rasa kopi dan susu yang paling seimbang dan digemari banyak pelanggan.";
    }

    $icon = $isNonCoffee ? "🍵" : ($isFood ? "🥐" : "☕");
    $reply = "{$icon} Rekomendasi untuk kamu:\n\n"
           . "**" . $best['nama'] . "**\n"
           . $best['harga'] . "\n\n"
           . ($best['deskripsi'] ? $best['deskripsi'] . " " : "")
           . "Karakter rasa: " . ($best['flavor'] ?: $best['kategori']) . ". " . $reason;

    if ($alt && $scored[1]['score'] > 1) {
        $reply .= "\n\n**Alternatif:**\n"
                . "**" . $alt['nama'] . "**\n"
                . $alt['harga'] . "\n\n"
                . ($alt['deskripsi'] ?: "Pilihan favorit lain yang juga patut kamu coba.");
    }

    return $reply;
}


// ======================================================
// 12. JIKA JAWABAN KOSONG
// ======================================================

if (
    trim($reply) === ''
) {

    $reply =
        "Maaf, AI Barista belum bisa memberikan rekomendasi. Coba jelaskan selera kopimu lagi ☕";

}


// ======================================================
// 13. KIRIM KE FRONTEND
// ======================================================

echo json_encode([

    "reply" => $reply

]);

?>