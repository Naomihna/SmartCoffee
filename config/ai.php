<?php

header("Content-Type: application/json");

$startTime = microtime(true);
require_once "database.php";

// ======================================================
// 1. AMBIL PESAN & PREFERENSI CUSTOMER
// ======================================================

$data = json_decode(file_get_contents("php://input"), true);

$message = trim($data['message'] ?? '');
$prefs   = $data['preferences'] ?? []; // Opsional: filter interaktif dari slider/chips

if ($message === '' && empty($prefs)) {
    echo json_encode([
        "reply" => "Coba ceritakan kopi yang kamu inginkan atau atur slider preferensi di atas ☕",
        "recommendations" => [],
        "nlp_analysis" => null
    ]);
    exit;
}

// ======================================================
// 2. AMBIL MENU & RATING REAL-TIME DARI DATABASE
// ======================================================

$query = mysqli_query(
    $conn,
    "SELECT
        p.id,
        p.name,
        p.price,
        p.description,
        p.flavor,
        p.image,
        p.stock,
        c.name AS category_name,
        COALESCE(
            (SELECT ROUND(AVG(r.rating), 1) FROM rating_produk r WHERE r.produk_id = p.id),
            p.rating,
            4.5
        ) AS avg_rating,
        (SELECT COUNT(*) FROM rating_produk r WHERE r.produk_id = p.id) AS total_reviews
     FROM products p
     LEFT JOIN categories c ON c.id = p.category_id
     WHERE p.stock > 0
     ORDER BY p.price ASC"
);

$menu = [];
while ($row = mysqli_fetch_assoc($query)) {
    $menu[] = [
        "id"            => (int) $row['id'],
        "nama"          => $row['name'],
        "harga_num"     => (float) $row['price'],
        "harga"         => "Rp" . number_format($row['price'], 0, ',', '.'),
        "kategori"      => $row['category_name'] ?? 'Menu',
        "deskripsi"     => $row['description'] ?? '',
        "flavor"        => $row['flavor'] ?? '',
        "image"         => $row['image'] ?? '',
        "stock"         => (int) $row['stock'],
        "avg_rating"    => (float) $row['avg_rating'],
        "total_reviews" => (int) $row['total_reviews']
    ];
}

// ======================================================
// 3. CEK JIKA MENU KOSONG
// ======================================================

if (empty($menu)) {
    echo json_encode([
        "reply" => "Maaf, saat ini belum ada menu yang tersedia ☕",
        "recommendations" => [],
        "nlp_analysis" => null
    ]);
    exit;
}

// ======================================================
// 4. NLP TOKENIZER, INTENT & CONTENT-BASED SCORING ENGINE
// ======================================================

function analyzeAndRecommend($message, $menu, $prefs = []) {
    $rawMsg = trim($message);
    $msg    = strtolower($rawMsg);

    // A. Tokenisasi sederhana (hapus tanda baca, pecah kata, filter stopwords)
    $cleanText = preg_replace('/[^a-z0-9\s]/i', ' ', $msg);
    $rawTokens = array_values(array_filter(explode(' ', $cleanText), fn($t) => strlen($t) >= 2));
    $stopwords = ['yang', 'dan', 'atau', 'untuk', 'buat', 'aku', 'saya', 'gua', 'gue', 'kamu', 'mau', 'lagi', 'ini', 'itu', 'ada', 'dong', 'nih', 'deh', 'ya', 'tolong', 'rekomendasi', 'rekomendasikan', 'kopi', 'minuman'];
    $tokens = array_values(array_diff($rawTokens, $stopwords));
    if (empty($tokens)) {
        $tokens = array_slice($rawTokens, 0, 5);
    }

    // B. Deteksi Penolakan Rasa / Negation Handling
    $negWords = '(tidak|ngga|nggak|gak|ga|kurang|jangan|tanpa|bukan|anti|gamau|ga mau|ngga mau)';
    $notBitter = (bool) preg_match('/' . $negWords . '\s+.*?\b(pahit|strong|pekat|hitam)\b/i', $msg);
    $notSweet  = (bool) preg_match('/' . $negWords . '\s+.*?\b(manis|sweet|gula|caramel)\b/i', $msg);
    $notCreamy = (bool) preg_match('/' . $negWords . '\s+.*?\b(creamy|susu|milk)\b/i', $msg);
    $notCold   = (bool) preg_match('/' . $negWords . '\s+.*?\b(dingin|es|ice)\b/i', $msg);
    $notCoffee = !$notBitter && !$notSweet && (bool) preg_match('/' . $negWords . '\s+.*?\b(kopi|coffee|espresso|kafein)\b/i', $msg);

    $negations = [];
    if ($notBitter) $negations[] = "Anti-Pahit / Strong";
    if ($notSweet)  $negations[] = "Anti-Manis";
    if ($notCreamy) $negations[] = "Non-Creamy / Dairy";
    if ($notCold)   $negations[] = "Tidak Dingin";
    if ($notCoffee) $negations[] = "Tanpa Kafein / Non-Kopi";

    // C. Sapaan / Salam
    if (preg_match('/^(halo|hai|hi|hello|pagi|siang|sore|malam|assalamualaikum|tes|test|permisi)\b/i', $msg) && str_word_count($msg) <= 4) {
        return [
            "reply" => "Halo! Selamat datang di **Old Money Coffee** ☕🤎\n\nSaya AI Barista berbasis **NLP & Content-Based Filtering**. Ceritakan mood atau selera kamu, atau gunakan **Preference Vector Sliders** di atas untuk menghitung skor kecocokan menu secara real-time!",
            "recommendations" => [],
            "intent" => "Greeting / Conversation Start",
            "tokens" => $tokens,
            "negations" => $negations,
            "weights" => ["greeting" => 1.0],
            "top_scores" => []
        ];
    }

    // D. Pertanyaan Daftar / List Menu
    if (preg_match('/(menu apa aja|daftar menu|list menu|ada apa aja|semua menu|pilihan menu|lihat menu)/i', $msg)) {
        $out = "☕ **Katalog Menu Aktif di Database Old Money Coffee:**\n\n";
        $grouped = [];
        foreach ($menu as $m) {
            $cat = $m['kategori'] ?: 'Lainnya';
            $grouped[$cat][] = "• **{$m['nama']}** ({$m['harga']}) — ⭐ {$m['avg_rating']} | " . ($m['flavor'] ?: $m['deskripsi']);
        }
        foreach ($grouped as $cat => $items) {
            $out .= "**[ $cat ]**\n" . implode("\n", $items) . "\n\n";
        }
        $out .= "Mau saya hitung rekomendasi terbaik buat kamu? Coba sebutkan rasa favoritmu!";
        return [
            "reply" => $out,
            "recommendations" => array_slice(array_map(function($m) {
                $m['match_score'] = 90;
                $m['matched_features'] = [$m['kategori'], "Stok: {$m['stock']}"];
                return $m;
            }, $menu), 0, 3),
            "intent" => "Catalog Exploration",
            "tokens" => $tokens,
            "negations" => $negations,
            "weights" => ["catalog_lookup" => 1.0],
            "top_scores" => []
        ];
    }

    // E. Deteksi Niat & Feature Extraction (Gabungan Teks + Slider Preferences)
    $isCheapest  = (bool) preg_match('/\b(paling murah|termurah|murah|hemat|terjangkau|budget|kantong|irit|terhemat|merakyat)\b/i', $msg);
    $isExpensive = (bool) preg_match('/\b(paling mahal|termahal|mahal|premium|mewah|tertinggi|signature|eksklusif)\b/i', $msg);

    $isNonCoffee = $notCoffee || (bool) preg_match('/\b(bukan\s+(kopi|coffee)|non[ -]?(kopi|coffee)|selain\s+(kopi|coffee)|tanpa\s+(kopi|coffee)|matcha|tea|teh|cokelat|chocolate)\b/i', $msg);
    $isCoffee    = !$isNonCoffee && (bool) preg_match('/\b(kopi|coffee|ngopi|cappuccino|latte|espresso|americano)\b/i', $msg);
    $isFood      = (bool) preg_match('/\b(makan|makanan|snack|cemilan|pastry|roti|croissant|wings|ayam|laper|lapar|cake|kue|dessert)\b/i', $msg);

    $isStrong = !$notBitter && (bool) preg_match('/\b(ngantuk|kantuk|begadang|melek|lembur|kuat|strong|pahit|hitam|espresso|fokus|energi|kerja)\b/i', $msg);
    $isSweet  = !$notSweet && (bool) preg_match('/\b(manis|sweet|gula|caramel|aren|syrup)\b/i', $msg);
    $isCreamy = !$notCreamy && (bool) preg_match('/\b(creamy|susu|milk|lembut|gurih|foam|halus)\b/i', $msg);
    $isCold   = !$notCold && (bool) preg_match('/\b(dingin|segar|es|ice|fresh|haus|panas-panas|sejuk)\b/i', $msg);

    // Integrasi Slider Preferences jika dikirim dari UI
    $prefStrong   = isset($prefs['strong']) ? (int) $prefs['strong'] : null;     // 1-5
    $prefCreamy   = isset($prefs['creamy']) ? (int) $prefs['creamy'] : null;     // 1-5
    $prefMaxPrice = isset($prefs['max_price']) ? (int) $prefs['max_price'] : null;
    $prefCategory = strtolower(trim($prefs['category'] ?? 'all'));

    if ($prefCategory === 'non-coffee') { $isNonCoffee = true; $isCoffee = false; }
    elseif ($prefCategory === 'coffee') { $isCoffee = true; $isNonCoffee = false; }
    elseif ($prefCategory === 'food')   { $isFood = true; }

    if ($prefStrong !== null && $prefStrong >= 4) $isStrong = true;
    if ($prefStrong !== null && $prefStrong <= 2) $notBitter = true;
    if ($prefCreamy !== null && $prefCreamy >= 4) $isCreamy = true;

    // Tentukan label Intent utama
    $detectedIntent = "General Personalized Recommendation";
    if ($isCheapest)       $detectedIntent = "Budget Optimization (Min Price)";
    elseif ($isExpensive)  $detectedIntent = "Premium / Signature Selection";
    elseif ($notBitter)    $detectedIntent = "Anti-Bitter / Mild Coffee Filtering";
    elseif ($isStrong)     $detectedIntent = "Energy Boost / High Caffeine";
    elseif ($isSweet)      $detectedIntent = "Sweet & Comfort Profile";
    elseif ($isCreamy)     $detectedIntent = "Creamy & Smooth Texture";
    elseif ($isNonCoffee)  $detectedIntent = "Non-Coffee Beverage";
    elseif ($isFood)       $detectedIntent = "Food & Pastry Pairing";

    // Filter kandidat kategori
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

    if ($prefMaxPrice !== null && $prefMaxPrice > 0) {
        $budgetFiltered = array_filter($candidates, fn($item) => $item['harga_num'] <= $prefMaxPrice);
        if (!empty($budgetFiltered)) $candidates = array_values($budgetFiltered);
    }

    // F. Content-Based Weighted Scoring Algorithm
    $weightsApplied = [
        "base_rating_weight" => 4.0,
        "strong_match"       => $isStrong ? 25 : 0,
        "sweet_match"        => $isSweet ? 20 : 0,
        "creamy_match"       => $isCreamy ? 20 : 0,
        "cold_match"         => $isCold ? 15 : 0,
        "anti_bitter_penalty"=> $notBitter ? -30 : 0,
        "budget_factor"      => $isCheapest ? 30 : 0,
        "premium_factor"     => $isExpensive ? 30 : 0,
        "token_overlap"      => 12
    ];

    $maxPriceInSet = max(array_map(fn($c) => $c['harga_num'], $candidates)) ?: 1;
    $minPriceInSet = min(array_map(fn($c) => $c['harga_num'], $candidates)) ?: 1;

    $scored = [];
    foreach ($candidates as $item) {
        $rawScore = 20 + ($item['avg_rating'] * 4); // Base score + rating popularity (max ~40)
        $matchedFeatures = [];
        $combined = strtolower($item['nama'] . ' ' . $item['deskripsi'] . ' ' . $item['flavor'] . ' ' . $item['kategori']);

        // Exact name match boost
        if (!empty($msg) && stripos($msg, strtolower($item['nama'])) !== false) {
            $rawScore += 50;
            $matchedFeatures[] = "Exact Name Match";
        }

        // Token overlap (TF-like matching)
        $tokenHits = 0;
        foreach ($tokens as $tk) {
            if (strpos($combined, $tk) !== false) {
                $tokenHits++;
            }
        }
        if ($tokenHits > 0) {
            $rawScore += ($tokenHits * 12);
            $matchedFeatures[] = "Keyword Match ({$tokenHits})";
        }

        // Feature vector matching
        if ($isStrong) {
            if (preg_match('/(strong|bold|espresso|americano|black|pekat)/i', $combined)) {
                $rawScore += 25;
                $matchedFeatures[] = "Strong / High Caffeine";
            }
        }
        if ($notBitter) {
            if (preg_match('/(strong|americano|pahit|espresso only)/i', $combined)) {
                $rawScore -= 30;
            } else {
                $rawScore += 18;
                $matchedFeatures[] = "Mild & Smooth";
            }
        }
        if ($isSweet && preg_match('/(sweet|manis|caramel|aren|vanilla|sugar|cokelat|chocolate)/i', $combined)) {
            $rawScore += 20;
            $matchedFeatures[] = "Sweet Notes";
        }
        if ($isCreamy && preg_match('/(creamy|latte|cappuccino|milk|susu|lembut|foam)/i', $combined)) {
            $rawScore += 20;
            $matchedFeatures[] = "Creamy Texture";
        }
        if ($isCold && preg_match('/(ice|cold|es|fresh|dingin)/i', $combined)) {
            $rawScore += 15;
            $matchedFeatures[] = "Refreshing / Iced";
        }

        // Budget / Premium normalization
        if ($isCheapest && $maxPriceInSet > $minPriceInSet) {
            $norm = 1 - (($item['harga_num'] - $minPriceInSet) / ($maxPriceInSet - $minPriceInSet));
            $rawScore += round($norm * 30);
            if ($norm >= 0.6) $matchedFeatures[] = "Best Value";
        } elseif ($isExpensive && $maxPriceInSet > $minPriceInSet) {
            $norm = ($item['harga_num'] - $minPriceInSet) / ($maxPriceInSet - $minPriceInSet);
            $rawScore += round($norm * 30);
            if ($norm >= 0.6) $matchedFeatures[] = "Signature / Premium";
        }

        if ($item['avg_rating'] >= 4.5) {
            $matchedFeatures[] = "Top Rated ({$item['avg_rating']}★)";
        }
        if (empty($matchedFeatures)) {
            $matchedFeatures[] = $item['kategori'];
        }

        $scored[] = [
            'item'             => $item,
            'raw_score'        => $rawScore,
            'matched_features' => array_values(array_unique($matchedFeatures))
        ];
    }

    usort($scored, fn($a, $b) => $b['raw_score'] <=> $a['raw_score']);

    // Normalisasi ke persentase Match Score (65% - 99%)
    $topRaw = max(1, $scored[0]['raw_score']);
    $recommendations = [];
    $topScores = [];

    foreach (array_slice($scored, 0, 5) as $idx => $entry) {
        $ratio = $entry['raw_score'] / $topRaw;
        $matchPct = min(99, max(62, (int) round(65 + ($ratio * 32) - ($idx * 3))));
        $topScores[] = [
            "nama"  => $entry['item']['nama'],
            "score" => $matchPct
        ];
        if ($idx < 2) {
            $rec = $entry['item'];
            $rec['match_score'] = $matchPct;
            $rec['matched_features'] = $entry['matched_features'];
            $recommendations[] = $rec;
        }
    }

    $best = $recommendations[0];
    $alt  = $recommendations[1] ?? null;

    // Susun narasi natural barista
    $reason = "Memiliki skor kecocokan tertinggi (**{$best['match_score']}%**) berdasarkan profil rasa dan rating pelanggan.";
    if ($isCheapest) {
        $reason = "Opsi paling ramah kantong dengan rasio harga-kualitas terbaik (Match Score: **{$best['match_score']}%**).";
    } elseif ($isExpensive) {
        $reason = "Varian signature premium terbaik kami dengan skor relevansi **{$best['match_score']}%**.";
    } elseif ($notBitter) {
        $reason = "Racikan lembut tanpa rasa pahit berlebih — nyaman di lidah (Match Score: **{$best['match_score']}%**).";
    } elseif ($isStrong) {
        $reason = "Kadar kafein & karakter bold optimal untuk mengembalikan fokus dan energi (Match Score: **{$best['match_score']}%**).";
    } elseif ($isCreamy) {
        $reason = "Tekstur creamy dan keseimbangan susu-espresso yang memanjakan lidah (Match Score: **{$best['match_score']}%**).";
    } elseif ($isSweet) {
        $reason = "Sentuhan manis yang pas sebagai mood booster tanpa menutupi karakter kopinya (Match Score: **{$best['match_score']}%**).";
    }

    $icon = $isNonCoffee ? "🍵" : ($isFood ? "🥐" : "☕");
    $reply = "{$icon} Rekomendasi Utama untuk kamu:\n\n"
           . "**{$best['nama']}** ({$best['harga']})\n"
           . ($best['deskripsi'] ? $best['deskripsi'] . "\n" : "")
           . $reason;

    if ($alt) {
        $reply .= "\n\n**Alternatif ({$alt['match_score']}% Match):** {$alt['nama']} — {$alt['harga']}";
    }

    return [
        "reply"           => $reply,
        "recommendations" => $recommendations,
        "intent"          => $detectedIntent,
        "tokens"          => $tokens,
        "negations"       => $negations,
        "weights"         => $weightsApplied,
        "top_scores"      => $topScores
    ];
}

// ======================================================
// 5. EKSEKUSI HYBRID ENGINE (OPENAI OPTIONAL + LOCAL NLP)
// ======================================================

// Selalu jalankan Local NLP & Scoring Engine agar metadata Data Science & Card Produk selalu tersedia
$localResult = analyzeAndRecommend($message, $menu, $prefs);
$reply       = $localResult['reply'];
$engineName  = "Local NLP + Content-Based Filtering (PHP Engine)";

$apiKey = getenv("OPENAI_API_KEY") ?: "";
if (!empty($apiKey) && $message !== '') {
    $menuText = "";
    foreach ($menu as $item) {
        $menuText .= "- {$item['nama']} | {$item['harga']} | {$item['kategori']} | Flavor: {$item['flavor']} | Rating: {$item['avg_rating']}\n";
    }

    $systemPrompt = "Kamu adalah AI Barista untuk OldMoneyCoffee. Gunakan HANYA menu dari database berikut:\n$menuText\nBerikan jawaban singkat, natural dalam Bahasa Indonesia, maksimal 2 rekomendasi terbaik.";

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
                ["role" => "system", "content" => $systemPrompt],
                ["role" => "user", "content" => $message]
            ],
            "max_tokens"  => 400,
            "temperature" => 0.7
        ]),
        CURLOPT_TIMEOUT => 15
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($response !== false && $httpCode === 200) {
        $result = json_decode($response, true);
        if (!empty($result['choices'][0]['message']['content'])) {
            $reply      = $result['choices'][0]['message']['content'];
            $engineName = "Hybrid OpenAI GPT-4o-mini + DB Feature Ranker";
        }
    }
}

$execTimeMs = round((microtime(true) - $startTime) * 1000, 2);

echo json_encode([
    "reply"           => $reply,
    "recommendations" => $localResult['recommendations'],
    "nlp_analysis"    => [
        "engine"               => $engineName,
        "detected_intent"      => $localResult['intent'],
        "tokens"               => $localResult['tokens'],
        "negations"            => $localResult['negations'],
        "weights_applied"      => $localResult['weights'],
        "candidates_evaluated" => count($menu),
        "execution_time_ms"    => $execTimeMs,
        "top_scores"           => $localResult['top_scores']
    ]
]);
