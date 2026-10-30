<?php

session_start();

require_once "../config/database.php";

$isLogin = isset($_SESSION['user_id']);
$userName = $_SESSION['user_name'] ?? 'Customer';

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>AI Barista | OldMoneyCoffee</title>


    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }


        body {

            font-family:
                Arial,
                Helvetica,
                sans-serif;

            background: #f8f2e9;

            color: #3b2519;

        }


        /* ================================
           NAVBAR
        ================================= */

        .navbar {

            height: 75px;

            padding: 0 7%;

            display: flex;

            align-items: center;

            justify-content: space-between;

            background: #f8f2e9;

            border-bottom:
                1px solid #eadccd;

        }


        .logo {

            color: #4b2e1f;

            text-decoration: none;

            font-size: 23px;

            font-weight: bold;

        }


        .back-button {

            text-decoration: none;

            color: #4b2e1f;

            font-size: 14px;

            font-weight: bold;

        }


        /* ================================
           CONTAINER
        ================================= */

        .container {

            width: 90%;

            max-width: 900px;

            margin: 45px auto;

        }


        /* ================================
           TITLE
        ================================= */

        .title {

            text-align: center;

            margin-bottom: 30px;

        }


        .title .icon {

            font-size: 50px;

        }


        .title h1 {

            font-family: Georgia, serif;

            font-size: 38px;

            margin: 10px 0;

        }


        .title p {

            color: #806f63;

            font-size: 14px;

        }


        /* ================================
           CHAT BOX
        ================================= */

        .chat-box {

            background: #fffaf4;

            border:
                1px solid #eadccd;

            border-radius: 25px;

            padding: 25px;

            min-height: 450px;

            max-height: 600px;

            overflow-y: auto;

            box-shadow:
                0 15px 40px
                rgba(65, 38, 20, 0.08);

        }


        /* ================================
           MESSAGE
        ================================= */

        .message {

            display: flex;

            gap: 12px;

            margin-bottom: 20px;

        }


        .avatar {

            width: 40px;

            height: 40px;

            border-radius: 50%;

            display: flex;

            align-items: center;

            justify-content: center;

            background: #eadccd;

            flex-shrink: 0;

        }


        .message-content {

            background: #f1e6d9;

            padding: 13px 16px;

            border-radius: 15px;

            max-width: 75%;

            font-size: 14px;

            line-height: 1.6;

        }


        /* ================================
           USER MESSAGE
        ================================= */

        .user-message {

            justify-content: flex-end;

        }


        .user-message .message-content {

            background: #4b2e1f;

            color: white;

        }


        /* ================================
           INPUT
        ================================= */

        .input-area {

            display: flex;

            gap: 10px;

            margin-top: 20px;

        }


        .input-area input {

            flex: 1;

            padding: 15px 18px;

            border:
                1px solid #ddcdbd;

            border-radius: 25px;

            outline: none;

            background: white;

            font-size: 14px;

        }


        .input-area input:focus {

            border-color: #a45d32;

        }


        /* ================================
           SEND BUTTON
        ================================= */

        .send-button {

            border: none;

            background: #4b2e1f;

            color: white;

            padding: 0 25px;

            border-radius: 25px;

            cursor: pointer;

            font-weight: bold;

        }


        .send-button:hover {

            background: #7b4a2d;

        }


        /* ================================
           SUGGESTIONS
        ================================= */

        .suggestions {

            display: flex;

            gap: 10px;

            flex-wrap: wrap;

            margin-top: 15px;

        }


        .suggestion {

            border:
                1px solid #ddcdbd;

            background: white;

            color: #5e493b;

            padding: 9px 14px;

            border-radius: 20px;

            cursor: pointer;

            font-size: 12px;

        }


        .suggestion:hover {

            background: #eadccd;

        }


        /* ================================
           MOBILE
        ================================= */

        @media (max-width: 600px) {

            .title h1 {

                font-size: 32px;

            }


            .input-area {

                flex-direction: column;

            }


            .send-button {

                height: 45px;

            }


            .message-content {

                max-width: 85%;

            }

        }

    </style>

</head>


<body>


<!-- =====================================================
     NAVBAR
===================================================== -->

<header class="navbar">


    <a
        href="../index.php"
        class="logo"
    >

        ☕ OldMoneyCoffee

    </a>


    <a
        href="../index.php"
        class="back-button"
    >

        ← Kembali

    </a>


</header>



<!-- =====================================================
     MAIN CONTAINER
===================================================== -->

<div class="container">


    <!-- =================================================
         TITLE
    ================================================== -->

    <div class="title">


        <div class="icon">

            🤖

        </div>


        <h1>

            AI Barista

        </h1>


        <p>

            Ceritakan kopi yang sedang kamu inginkan,
            biar AI Barista membantu memilihkan.

        </p>


    </div>



    <!-- =================================================
         CHAT
    ================================================== -->

    <div
        class="chat-box"
        id="chatBox"
    >


        <!-- PESAN PERTAMA AI -->

        <div class="message">


            <div class="avatar">

                🤖

            </div>


            <div class="message-content">

                Halo,
                <?= htmlspecialchars($userName); ?>! 👋

                <br><br>

                Aku AI Barista
                OldMoneyCoffee.

                <br>

                Lagi pengen kopi seperti apa hari ini?

            </div>


        </div>


    </div>



    <!-- =================================================
         SUGGESTION
    ================================================== -->

    <div class="suggestions">


        <button
            class="suggestion"
            onclick="setQuestion(
                'Aku lagi ngantuk, rekomendasikan kopi dong'
            )"
        >

            ☕ Lagi ngantuk

        </button>


        <button
            class="suggestion"
            onclick="setQuestion(
                'Aku suka kopi yang creamy'
            )"
        >

            🥛 Suka creamy

        </button>


        <button
            class="suggestion"
            onclick="setQuestion(
                'Aku tidak terlalu suka kopi pahit'
            )"
        >

            🤎 Tidak terlalu pahit

        </button>


    </div>



    <!-- =================================================
         INPUT AREA
    ================================================== -->

    <div class="input-area">


        <input
            type="text"
            id="userInput"
            placeholder="Tulis keinginan kamu..."
            onkeydown="
                if(event.key === 'Enter') {
                    sendMessage();
                }
            "
        >


        <button
            class="send-button"
            onclick="sendMessage()"
        >

            Kirim

        </button>


    </div>


</div>



<!-- =====================================================
     JAVASCRIPT
===================================================== -->

<script>


/* ========================================================
   QUICK QUESTION
======================================================== */

function setQuestion(text) {

    const input =
        document.getElementById("userInput");


    input.value = text;


    sendMessage();

}



/* ========================================================
   SEND MESSAGE
======================================================== */

async function sendMessage() {


    const input =
        document.getElementById("userInput");


    const chatBox =
        document.getElementById("chatBox");


    const message =
        input.value.trim();


    /* Jangan kirim pesan kosong */

    if (message === "") {

        return;

    }



    /* ====================================================
       TAMPILKAN PESAN USER
    ==================================================== */

    chatBox.innerHTML += `

        <div class="message user-message">

            <div class="message-content">

                ${escapeHtml(message)}

            </div>

        </div>

    `;


    /* Kosongkan input */

    input.value = "";



    /* ====================================================
       LOADING
    ==================================================== */

    const loadingId =
        "loading-" + Date.now();


    chatBox.innerHTML += `

        <div
            class="message"
            id="${loadingId}"
        >

            <div class="avatar">

                🤖

            </div>


            <div class="message-content">

                Sedang berpikir... ☕

            </div>

        </div>

    `;


    chatBox.scrollTop =
        chatBox.scrollHeight;



    /* ====================================================
       KIRIM KE PHP AI
    ==================================================== */

    try {


        const response =
            await fetch(
                "../config/ai.php",
                {

                    method: "POST",

                    headers: {

                        "Content-Type":
                            "application/json"

                    },

                    body: JSON.stringify({

                        message: message

                    })

                }
            );



        /* =================================================
           CEK RESPONSE
        ================================================== */

        const data =
            await response.json();



        /* =================================================
           HAPUS LOADING
        ================================================== */

        const loading =
            document.getElementById(
                loadingId
            );


        if (loading) {

            loading.remove();

        }



        /* =================================================
           TAMPILKAN JAWABAN AI
        ================================================== */

        chatBox.innerHTML += `

            <div class="message">

                <div class="avatar">

                    🤖

                </div>


                <div class="message-content">

                    ${formatReply(data.reply)}

                </div>

            </div>

        `;



        /* Scroll ke bawah */

        chatBox.scrollTop =
            chatBox.scrollHeight;



    } catch (error) {


        /* =================================================
           HAPUS LOADING JIKA ERROR
        ================================================== */

        const loading =
            document.getElementById(
                loadingId
            );


        if (loading) {

            loading.remove();

        }



        /* =================================================
           PESAN ERROR
        ================================================== */

        chatBox.innerHTML += `

            <div class="message">

                <div class="avatar">

                    🤖

                </div>


                <div class="message-content">

                    Maaf, AI Barista sedang mengalami
                    gangguan.

                    <br>

                    Coba lagi ya ☕🤎

                </div>

            </div>

        `;


        console.error(error);

    }

}



/* ========================================================
   SECURITY
   Supaya input user tidak dianggap sebagai HTML
======================================================== */

function escapeHtml(text) {

    const div =
        document.createElement("div");


    div.textContent =
        text;


    return div.innerHTML;

}


/* ========================================================
   FORMAT MARKDOWN SEDERHANA
   Mengubah **bold**, newline menjadi HTML
======================================================== */

function formatReply(text) {

    // Escape HTML dulu
    let safe = escapeHtml(text);

    // **bold** → <strong>
    safe = safe.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');

    // Newline → <br>
    safe = safe.replace(/\n/g, '<br>');

    return safe;

}


</script>


</body>

</html>