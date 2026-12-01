<?php

session_start();

require_once "../config/database.php";

$isLogin  = isset($_SESSION['user_id']);
$userName = $_SESSION['user_name'] ?? 'Customer';

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Barista | OldMoneyCoffee</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background: #f8f2e9;
            color: #3b2519;
            min-height: 100vh;
        }

        /* NAVBAR */
        .navbar {
            height: 74px;
            padding: 0 7%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #f8f2e9;
            border-bottom: 1px solid #eadccd;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .logo {
            color: #4b2e1f;
            text-decoration: none;
            font-size: 22px;
            font-weight: bold;
            font-family: Georgia, serif;
        }

        .nav-right {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .engine-badge {
            background: #23160e;
            color: #e9c9a7;
            font-size: 11.5px;
            font-weight: 600;
            padding: 6px 13px;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .engine-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #4caf50;
            display: inline-block;
            animation: pulse 1.8s infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.35; }
        }

        .back-button {
            text-decoration: none;
            color: #4b2e1f;
            font-size: 13.5px;
            font-weight: bold;
            padding: 8px 14px;
            border-radius: 20px;
            border: 1px solid #ddcdbd;
            background: #fffaf4;
            transition: 0.2s;
        }

        .back-button:hover {
            background: #eadccd;
        }

        /* CONTAINER */
        .container {
            width: 92%;
            max-width: 1020px;
            margin: 30px auto 50px;
        }

        /* HEADER */
        .title {
            text-align: center;
            margin-bottom: 24px;
        }

        .title h1 {
            font-family: Georgia, serif;
            font-size: 34px;
            color: #23160e;
            margin-bottom: 6px;
        }

        .title p {
            color: #7d6b5e;
            font-size: 13.5px;
        }

        /* FEATURE VECTOR PANEL (INTERACTIVE DATA SCIENCE INPUT) */
        .vector-panel {
            background: #fffaf4;
            border: 1px solid #eadccd;
            border-radius: 20px;
            padding: 20px 24px;
            margin-bottom: 20px;
            box-shadow: 0 8px 24px rgba(65, 38, 20, 0.05);
        }

        .vector-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 14px;
            flex-wrap: wrap;
            gap: 10px;
        }

        .vector-header h3 {
            font-size: 14.5px;
            color: #23160e;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .vector-sub {
            font-size: 12px;
            color: #806f63;
        }

        .vector-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            align-items: end;
        }

        .slider-box {
            background: #f8f2e9;
            padding: 12px 14px;
            border-radius: 14px;
            border: 1px solid #eadccd;
        }

        .slider-label {
            display: flex;
            justify-content: space-between;
            font-size: 12px;
            font-weight: 600;
            color: #4b2e1f;
            margin-bottom: 8px;
        }

        .slider-val {
            color: #a45d32;
            font-weight: bold;
        }

        .slider-box input[type="range"] {
            width: 100%;
            accent-color: #a45d32;
            cursor: pointer;
        }

        .slider-box select {
            width: 100%;
            padding: 7px 10px;
            border-radius: 8px;
            border: 1px solid #ddcdbd;
            background: white;
            color: #3b2519;
            font-size: 12.5px;
            outline: none;
        }

        .btn-vector {
            width: 100%;
            background: #4b2e1f;
            color: white;
            border: none;
            padding: 13px 18px;
            border-radius: 14px;
            font-size: 13px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .btn-vector:hover {
            background: #a45d32;
            transform: translateY(-1px);
        }

        /* CHAT BOX */
        .chat-box {
            background: #fffaf4;
            border: 1px solid #eadccd;
            border-radius: 22px;
            padding: 24px;
            min-height: 400px;
            max-height: 540px;
            overflow-y: auto;
            box-shadow: 0 15px 40px rgba(65, 38, 20, 0.07);
        }

        .message {
            display: flex;
            gap: 12px;
            margin-bottom: 20px;
            align-items: flex-start;
        }

        .avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #eadccd;
            flex-shrink: 0;
            font-size: 18px;
        }

        .message-body-wrap {
            max-width: 82%;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .message-content {
            background: #f1e6d9;
            padding: 13px 17px;
            border-radius: 16px;
            font-size: 13.8px;
            line-height: 1.65;
            color: #3b2519;
        }

        .user-message {
            justify-content: flex-end;
        }

        .user-message .message-content {
            background: #4b2e1f;
            color: white;
            max-width: 75%;
        }

        /* RECOMMENDATION CARDS INSIDE CHAT */
        .rec-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
            gap: 12px;
        }

        .rec-card {
            background: white;
            border: 1px solid #e6d5c3;
            border-radius: 15px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            box-shadow: 0 4px 12px rgba(59, 37, 25, 0.06);
            transition: transform 0.2s;
        }

        .rec-card:hover {
            transform: translateY(-2px);
        }

        .rec-card-top {
            display: flex;
            gap: 12px;
            padding: 12px;
            align-items: center;
        }

        .rec-img {
            width: 64px;
            height: 64px;
            border-radius: 11px;
            object-fit: cover;
            background: #f1e6d9;
            flex-shrink: 0;
        }

        .rec-info {
            flex: 1;
            min-width: 0;
        }

        .rec-match-badge {
            display: inline-block;
            background: #e8f5e9;
            color: #2e7d32;
            font-size: 10.5px;
            font-weight: bold;
            padding: 2px 8px;
            border-radius: 10px;
            margin-bottom: 4px;
        }

        .rec-title {
            font-size: 13.5px;
            font-weight: bold;
            color: #23160e;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .rec-price {
            font-size: 12.5px;
            color: #a45d32;
            font-weight: bold;
            margin-top: 2px;
        }

        .rec-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
            padding: 0 12px 10px;
        }

        .rec-tag {
            background: #f8f2e9;
            color: #6d5747;
            font-size: 10.5px;
            padding: 3px 8px;
            border-radius: 8px;
            border: 1px solid #eadccd;
        }

        .rec-actions {
            display: flex;
            border-top: 1px solid #f0e4d7;
            margin-top: auto;
        }

        .btn-rec-cart {
            flex: 1;
            border: none;
            background: #4b2e1f;
            color: white;
            padding: 9px;
            font-size: 11.5px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-rec-cart:hover {
            background: #a45d32;
        }

        .btn-rec-cart.added {
            background: #2e7d32;
        }

        /* NLP & DATA SCIENCE INSPECTOR */
        .ds-toggle-btn {
            align-self: flex-start;
            background: #23160e;
            color: #e9c9a7;
            border: none;
            padding: 6px 12px;
            border-radius: 10px;
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: 0.2s;
        }

        .ds-toggle-btn:hover {
            background: #4b2e1f;
        }

        .ds-inspector {
            display: none;
            background: #1c120c;
            color: #f5ede6;
            border-radius: 14px;
            padding: 15px 17px;
            font-size: 12px;
            border: 1px solid #3d2618;
        }

        .ds-inspector.open {
            display: block;
        }

        .ds-row {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
            padding-bottom: 8px;
            margin-bottom: 8px;
            border-bottom: 1px solid rgba(255,255,255,0.08);
        }

        .ds-label {
            color: #bda99a;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .ds-val {
            color: #e9c9a7;
            font-weight: 600;
        }

        .token-list {
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
            margin-top: 5px;
        }

        .token-chip {
            background: rgba(233, 201, 167, 0.14);
            color: #f0d7ba;
            padding: 2px 8px;
            border-radius: 6px;
            font-family: monospace;
            font-size: 11px;
        }

        .neg-chip {
            background: rgba(229, 115, 115, 0.2);
            color: #ffab91;
            padding: 2px 8px;
            border-radius: 6px;
            font-size: 11px;
        }

        .score-bar-wrap {
            margin-top: 8px;
        }

        .score-bar-item {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 5px;
            font-size: 11px;
        }

        .score-bar-name {
            width: 140px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            color: #e6d5c3;
        }

        .score-bar-track {
            flex: 1;
            height: 7px;
            background: rgba(255,255,255,0.1);
            border-radius: 4px;
            overflow: hidden;
        }

        .score-bar-fill {
            height: 100%;
            background: linear-gradient(90deg, #a45d32, #e9c9a7);
            border-radius: 4px;
        }

        .score-bar-num {
            width: 34px;
            text-align: right;
            color: #e9c9a7;
            font-weight: bold;
        }

        /* SUGGESTIONS & INPUT */
        .suggestions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-top: 14px;
            align-items: center;
        }

        .suggestion {
            border: 1px solid #ddcdbd;
            background: white;
            color: #5e493b;
            padding: 8px 13px;
            border-radius: 20px;
            cursor: pointer;
            font-size: 12px;
            transition: 0.2s;
        }

        .suggestion:hover {
            background: #eadccd;
        }

        .btn-reset {
            margin-left: auto;
            border: 1px solid #d7b89c;
            background: transparent;
            color: #806f63;
            padding: 7px 12px;
            border-radius: 18px;
            cursor: pointer;
            font-size: 11.5px;
        }

        .btn-reset:hover {
            background: #f1e6d9;
            color: #4b2e1f;
        }

        .input-area {
            display: flex;
            gap: 10px;
            margin-top: 14px;
        }

        .input-area input {
            flex: 1;
            padding: 15px 18px;
            border: 1px solid #ddcdbd;
            border-radius: 25px;
            outline: none;
            background: white;
            font-size: 14px;
        }

        .input-area input:focus {
            border-color: #a45d32;
        }

        .send-button {
            border: none;
            background: #4b2e1f;
            color: white;
            padding: 0 26px;
            border-radius: 25px;
            cursor: pointer;
            font-weight: bold;
            font-size: 13.5px;
            transition: 0.2s;
        }

        .send-button:hover {
            background: #7b4a2d;
        }

        @media (max-width: 820px) {
            .vector-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .engine-badge {
                display: none;
            }
        }

        @media (max-width: 560px) {
            .vector-grid {
                grid-template-columns: 1fr;
            }
            .message-body-wrap {
                max-width: 90%;
            }
            .input-area {
                flex-direction: column;
            }
            .send-button {
                height: 45px;
            }
        }
    </style>
</head>
<body>

<header class="navbar">
    <a href="../index.php" class="logo">☕ OldMoneyCoffee</a>
    <div class="nav-right">
        <span class="engine-badge">
            <span class="engine-dot"></span>
            NLP & Content-Based Filtering Active
        </span>
        <a href="menu.php" class="back-button">📖 Menu</a>
        <a href="../index.php" class="back-button">← Beranda</a>
    </div>
</header>

<div class="container">

    <div class="title">
        <h1>🤖 AI Barista Assistant</h1>
        <p>Sistem Rekomendasi Berbasis <strong>Natural Language Processing (NLP)</strong> & <strong>Content-Based Filtering</strong> Real-Time Database</p>
    </div>

    <!-- INTERACTIVE PREFERENCE VECTOR SLIDERS -->
    <div class="vector-panel">
        <div class="vector-header">
            <h3>🎛️ Preference Feature Vector (Input Parameter Data Science)</h3>
            <span class="vector-sub">Atur bobot preferensi atau langsung chat di bawah</span>
        </div>
        <div class="vector-grid">
            <div class="slider-box">
                <div class="slider-label">
                    <span>⚡ Intensitas Kopi</span>
                    <span class="slider-val" id="valStrong">Sedang (3)</span>
                </div>
                <input type="range" id="prefStrong" min="1" max="5" value="3" oninput="updateSliderLabels()">
            </div>

            <div class="slider-box">
                <div class="slider-label">
                    <span>🥛 Tekstur Creamy</span>
                    <span class="slider-val" id="valCreamy">Sedang (3)</span>
                </div>
                <input type="range" id="prefCreamy" min="1" max="5" value="3" oninput="updateSliderLabels()">
            </div>

            <div class="slider-box">
                <div class="slider-label">
                    <span>💰 Max Budget</span>
                    <span class="slider-val" id="valBudget">Semua</span>
                </div>
                <input type="range" id="prefBudget" min="15000" max="100000" step="5000" value="100000" oninput="updateSliderLabels()">
            </div>

            <div style="display:flex; flex-direction:column; gap:8px;">
                <select id="prefCategory" style="padding:8px 10px; border-radius:10px; border:1px solid #ddcdbd; background:white; font-size:12.5px;">
                    <option value="all">Semua Kategori</option>
                    <option value="coffee">Coffee Only</option>
                    <option value="non-coffee">Non-Coffee</option>
                    <option value="food">Food & Pastry</option>
                </select>
                <button class="btn-vector" onclick="runVectorRecommendation()">
                    ⚡ Hitung Rekomendasi
                </button>
            </div>
        </div>
    </div>

    <!-- CHAT BOX -->
    <div class="chat-box" id="chatBox">
        <div class="message">
            <div class="avatar">🤖</div>
            <div class="message-body-wrap">
                <div class="message-content">
                    Halo, <strong><?= htmlspecialchars($userName); ?></strong>! 👋<br><br>
                    Aku <strong>AI Barista OldMoneyCoffee</strong>. Aku menggunakan <em>NLP Tokenizer</em>, <em>Negation Parser</em>, dan <em>Weighted Feature Scoring</em> untuk mencocokkan seleramu dengan stok menu real-time di database.<br><br>
                    Kamu bisa langsung ketik keinginanmu, klik prompt cepat di bawah, atau geser <strong>Preference Feature Vector</strong> di atas!
                </div>
            </div>
        </div>
    </div>

    <!-- QUICK SUGGESTIONS -->
    <div class="suggestions">
        <button class="suggestion" onclick="setQuestion('Aku lagi ngantuk, butuh kopi strong buat fokus')">☕ Lagi ngantuk (Strong)</button>
        <button class="suggestion" onclick="setQuestion('Aku tidak suka kopi pahit, mau yang creamy dan manis')">🥛 Tidak pahit & Creamy</button>
        <button class="suggestion" onclick="setQuestion('Rekomendasikan menu paling murah dan hemat')">💰 Budget Hemat</button>
        <button class="suggestion" onclick="setQuestion('Ada minuman non-kopi yang segar?')">🍵 Non-Kopi</button>
        <button class="suggestion" onclick="setQuestion('Lihat daftar semua menu yang tersedia')">📋 Daftar Menu</button>
        <button class="btn-reset" onclick="resetChat()">🔄 Reset Chat</button>
    </div>

    <!-- INPUT AREA -->
    <div class="input-area">
        <input
            type="text"
            id="userInput"
            placeholder="Ketik selera kopimu... (misal: 'kopi dingin yang tidak terlalu pahit')"
            onkeydown="if(event.key === 'Enter') sendMessage();"
        >
        <button class="send-button" onclick="sendMessage()">Kirim 🚀</button>
    </div>

</div>

<script>
const isLoggedIn = <?= $isLogin ? 'true' : 'false'; ?>;
let msgCounter = 0;

function updateSliderLabels() {
    const s = parseInt(document.getElementById('prefStrong').value);
    const c = parseInt(document.getElementById('prefCreamy').value);
    const b = parseInt(document.getElementById('prefBudget').value);

    const strongLabels = {1: 'Mild (1)', 2: 'Ringan (2)', 3: 'Sedang (3)', 4: 'Kuat (4)', 5: 'Extra Strong (5)'};
    const creamyLabels = {1: 'Black (1)', 2: 'Tipis (2)', 3: 'Sedang (3)', 4: 'Creamy (4)', 5: 'Super Creamy (5)'};

    document.getElementById('valStrong').innerText = strongLabels[s];
    document.getElementById('valCreamy').innerText = creamyLabels[c];
    document.getElementById('valBudget').innerText = b >= 100000 ? 'Semua' : 'Rp ' + b.toLocaleString('id-ID');
}

function setQuestion(text) {
    document.getElementById("userInput").value = text;
    sendMessage();
}

function runVectorRecommendation() {
    const s = parseInt(document.getElementById('prefStrong').value);
    const c = parseInt(document.getElementById('prefCreamy').value);
    const b = parseInt(document.getElementById('prefBudget').value);
    const cat = document.getElementById('prefCategory').value;

    const descParts = [];
    if (s >= 4) descParts.push("kopi strong");
    else if (s <= 2) descParts.push("tidak pahit");
    if (c >= 4) descParts.push("creamy lembut");
    if (b < 100000) descParts.push("harga maksimal Rp" + b.toLocaleString('id-ID'));
    if (cat !== 'all') descParts.push("kategori " + cat);

    const syntheticMsg = descParts.length > 0
        ? "Carikan menu dengan preferensi: " + descParts.join(", ")
        : "Rekomendasikan menu terbaik sesuai preferensi seimbang";

    sendMessage(syntheticMsg, {
        strong: s,
        creamy: c,
        max_price: b >= 100000 ? null : b,
        category: cat
    });
}

function resetChat() {
    const chatBox = document.getElementById("chatBox");
    chatBox.innerHTML = `
        <div class="message">
            <div class="avatar">🤖</div>
            <div class="message-body-wrap">
                <div class="message-content">
                    Sesi chat di-reset! 🔄 Silakan ceritakan selera kopimu lagi atau gunakan Preference Vector di atas.
                </div>
            </div>
        </div>
    `;
}

async function sendMessage(overrideText = null, preferences = null) {
    const input   = document.getElementById("userInput");
    const chatBox = document.getElementById("chatBox");
    const message = overrideText !== null ? overrideText : input.value.trim();

    if (message === "") return;

    chatBox.innerHTML += `
        <div class="message user-message">
            <div class="message-content">${escapeHtml(message)}</div>
        </div>
    `;

    if (overrideText === null) input.value = "";

    const loadingId = "loading-" + Date.now();
    chatBox.innerHTML += `
        <div class="message" id="${loadingId}">
            <div class="avatar">🤖</div>
            <div class="message-body-wrap">
                <div class="message-content">⚙️ Menjalankan NLP Tokenizer & Content-Based Scoring...</div>
            </div>
        </div>
    `;
    chatBox.scrollTop = chatBox.scrollHeight;

    try {
        const payload = { message: message };
        if (preferences) payload.preferences = preferences;

        const response = await fetch("../config/ai.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify(payload)
        });

        const data = await response.json();
        const loadingEl = document.getElementById(loadingId);
        if (loadingEl) loadingEl.remove();

        msgCounter++;
        const inspectorId = "ds-inspector-" + msgCounter;

        let recHtml = "";
        if (data.recommendations && data.recommendations.length > 0) {
            recHtml = `<div class="rec-cards">` + data.recommendations.map(item => {
                const imgSrc = resolveImage(item.image);
                const tagsHtml = (item.matched_features || []).slice(0, 3)
                    .map(f => `<span class="rec-tag">${escapeHtml(f)}</span>`).join("");

                return `
                    <div class="rec-card">
                        <div class="rec-card-top">
                            <img src="${imgSrc}" alt="${escapeHtml(item.nama)}" class="rec-img" onerror="this.src='https://images.unsplash.com/photo-1509042239860-f550ce710b93?w=200'">
                            <div class="rec-info">
                                <span class="rec-match-badge">🎯 ${item.match_score}% Match</span>
                                <div class="rec-title" title="${escapeHtml(item.nama)}">${escapeHtml(item.nama)}</div>
                                <div class="rec-price">${escapeHtml(item.harga)} • ⭐ ${item.avg_rating}</div>
                            </div>
                        </div>
                        <div class="rec-tags">${tagsHtml}</div>
                        <div class="rec-actions">
                            <button class="btn-rec-cart" onclick="addToCart(${item.id}, this)">🛒 + Keranjang</button>
                        </div>
                    </div>
                `;
            }).join("") + `</div>`;
        }

        let dsHtml = "";
        if (data.nlp_analysis) {
            const nlp = data.nlp_analysis;
            const tokenChips = (nlp.tokens && nlp.tokens.length)
                ? nlp.tokens.map(t => `<span class="token-chip">${escapeHtml(t)}</span>`).join("")
                : `<span class="token-chip">(vector/default)</span>`;
            const negChips = (nlp.negations && nlp.negations.length)
                ? nlp.negations.map(n => `<span class="neg-chip">🚫 ${escapeHtml(n)}</span>`).join("")
                : `<span style="color:#8d7b6f;">Tidak ada negasi</span>`;
            const scoreBars = (nlp.top_scores || []).map(s => `
                <div class="score-bar-item">
                    <span class="score-bar-name">${escapeHtml(s.nama)}</span>
                    <div class="score-bar-track"><div class="score-bar-fill" style="width:${s.score}%"></div></div>
                    <span class="score-bar-num">${s.score}%</span>
                </div>
            `).join("");

            dsHtml = `
                <button class="ds-toggle-btn" onclick="toggleInspector('${inspectorId}')">
                    🔬 Lihat Proses AI & Data Science (${nlp.execution_time_ms} ms)
                </button>
                <div class="ds-inspector" id="${inspectorId}">
                    <div class="ds-row">
                        <div><span class="ds-label">Engine:</span> <span class="ds-val">${escapeHtml(nlp.engine)}</span></div>
                        <div><span class="ds-label">Kandidat Dievaluasi:</span> <span class="ds-val">${nlp.candidates_evaluated} produk</span></div>
                    </div>
                    <div class="ds-row">
                        <div><span class="ds-label">Detected Intent:</span> <span class="ds-val">${escapeHtml(nlp.detected_intent)}</span></div>
                        <div><span class="ds-label">Latency:</span> <span class="ds-val">${nlp.execution_time_ms} ms</span></div>
                    </div>
                    <div style="margin-bottom:8px;">
                        <div class="ds-label">Extracted NLP Tokens:</div>
                        <div class="token-list">${tokenChips}</div>
                    </div>
                    <div style="margin-bottom:8px;">
                        <div class="ds-label">Negation Handling:</div>
                        <div class="token-list">${negChips}</div>
                    </div>
                    ${scoreBars ? `
                    <div class="score-bar-wrap">
                        <div class="ds-label" style="margin-bottom:6px;">Content-Based Similarity Ranking (Top 5):</div>
                        ${scoreBars}
                    </div>` : ''}
                </div>
            `;
        }

        chatBox.innerHTML += `
            <div class="message">
                <div class="avatar">🤖</div>
                <div class="message-body-wrap">
                    <div class="message-content">${formatReply(data.reply)}</div>
                    ${recHtml}
                    ${dsHtml}
                </div>
            </div>
        `;
        chatBox.scrollTop = chatBox.scrollHeight;

    } catch (error) {
        const loadingEl = document.getElementById(loadingId);
        if (loadingEl) loadingEl.remove();

        chatBox.innerHTML += `
            <div class="message">
                <div class="avatar">🤖</div>
                <div class="message-body-wrap">
                    <div class="message-content">Maaf, terjadi gangguan saat memproses model AI. Coba lagi ya ☕</div>
                </div>
            </div>
        `;
        console.error(error);
    }
}

function toggleInspector(id) {
    const el = document.getElementById(id);
    if (el) el.classList.toggle('open');
}

async function addToCart(productId, btn) {
    if (!isLoggedIn) {
        if (confirm("Silakan login terlebih dahulu untuk menambahkan ke keranjang. Pergi ke halaman login?")) {
            window.location.href = "../login.php";
        }
        return;
    }

    const originalText = btn.innerHTML;
    btn.innerHTML = "⏳ Menambahkan...";
    btn.disabled = true;

    try {
        const res = await fetch(`keranjang.php?action=add&id=${productId}`);
        if (res.ok) {
            btn.innerHTML = "✓ Masuk Keranjang!";
            btn.classList.add("added");
            setTimeout(() => {
                btn.innerHTML = "🛒 + Tambah Lagi";
                btn.disabled = false;
            }, 1500);
        } else {
            btn.innerHTML = originalText;
            btn.disabled = false;
        }
    } catch (e) {
        btn.innerHTML = originalText;
        btn.disabled = false;
    }
}

function resolveImage(img) {
    if (!img) return "https://images.unsplash.com/photo-1509042239860-f550ce710b93?w=200";
    if (img.startsWith("http://") || img.startsWith("https://")) return img;
    return "../assets/images/" + img;
}

function escapeHtml(text) {
    const div = document.createElement("div");
    div.textContent = text ?? "";
    return div.innerHTML;
}

function formatReply(text) {
    let safe = escapeHtml(text);
    safe = safe.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');
    safe = safe.replace(/\n/g, '<br>');
    return safe;
}
</script>

</body>
</html>
