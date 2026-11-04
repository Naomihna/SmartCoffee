<?php

// ==========================================================
// OLD MONEY COFFEE
// ADMIN - LOGIN
// ==========================================================

// Gunakan session terpisah khusus admin (tidak bentrok dengan session user)
session_name('SMARTCOFFEE_ADMIN');
session_start();

require_once "../config/database.php";


// ==========================================================
// CEK JIKA SUDAH LOGIN / BARU SAJA LOGOUT
// ==========================================================

$logoutMessage = "";

if (isset($_GET['status']) && $_GET['status'] === 'logout') {
    // Pastikan session bersih (dipanggil dari admin/logout.php yang sudah destroy,
    // tapi ini failsafe kalau ada kode lama yang redirect kemari tanpa destroy)
    if (session_status() !== PHP_SESSION_NONE) {
        $_SESSION = [];
        session_unset();
        session_destroy();
        // Mulai ulang session baru agar pesan logout bisa ditampilkan
        session_name('SMARTCOFFEE_ADMIN');
        session_start();
    }
    $logoutMessage = "Anda telah berhasil keluar dari panel admin.";
} elseif (isset($_SESSION['admin_id'])) {
    // Sudah login sebagai admin, langsung redirect
    header("Location: index.php");
    exit;
}


// ==========================================================
// PROSES LOGIN
// ==========================================================

$error = "";

if (isset($_POST['login'])) {

    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    // Cari user dengan role admin
    $stmt = $conn->prepare(
        "SELECT id, name, email, password
         FROM users
         WHERE email = ? AND role = 'admin'
         LIMIT 1"
    );

    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $admin  = $result->fetch_assoc();

    if ($admin && password_verify($password, $admin['password'])) {

        // Login berhasil — simpan HANYA data admin (tidak campur dengan session user)
        $_SESSION['admin_id']   = $admin['id'];
        $_SESSION['admin_name'] = $admin['name'];

        header("Location: index.php");
        exit;

    } else {

        $error = "Email atau password salah.";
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

    <title>Login Admin | Old Money Coffee</title>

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

            min-height: 100vh;

            display: flex;

            align-items: center;

            justify-content: center;
        }


        .login-box {

            background: #fffaf4;

            border: 1px solid #eadccd;

            border-radius: 24px;

            padding: 45px 40px;

            width: 100%;

            max-width: 420px;
        }


        .logo {

            font-family: Georgia, serif;

            font-size: 22px;

            font-weight: bold;

            text-align: center;

            color: #2d1c13;

            margin-bottom: 8px;
        }


        .subtitle {

            text-align: center;

            color: #806f63;

            font-size: 13px;

            margin-bottom: 35px;
        }


        .form-group {

            display: flex;

            flex-direction: column;

            gap: 7px;

            margin-bottom: 18px;
        }


        .form-group label {

            font-size: 12px;

            font-weight: bold;

            color: #4b2e1f;
        }


        .form-group input {

            padding: 13px 15px;

            border: 1px solid #dfd0c3;

            border-radius: 12px;

            background: white;

            outline: none;

            font-size: 14px;

            transition: border-color 0.2s;
        }


        .form-group input:focus {

            border-color: #a45d32;
        }


        .btn-login {

            width: 100%;

            background: #2d1c13;

            color: white;

            border: none;

            padding: 14px;

            border-radius: 25px;

            font-size: 14px;

            font-weight: bold;

            cursor: pointer;

            margin-top: 10px;

            transition: background 0.2s;
        }


        .btn-login:hover {

            background: #4b2e1f;
        }


        .error {

            background: #f8e8e5;

            color: #7b3025;

            padding: 12px 15px;

            border-radius: 10px;

            font-size: 13px;

            margin-bottom: 20px;

            text-align: center;
        }


        .back-link {

            display: block;

            text-align: center;

            margin-top: 20px;

            color: #806f63;

            font-size: 12px;

            text-decoration: none;
        }


        .back-link:hover {

            color: #4b2e1f;
        }

    </style>

</head>


<body>


    <div class="login-box">


        <!-- Logo -->
        <div class="logo">☕ Old Money Coffee</div>


        <p class="subtitle">Admin Dashboard</p>


        <!-- Error -->
        <?php if ($error): ?>

            <div class="error">
                <?php echo htmlspecialchars($error); ?>
            </div>

        <?php endif; ?>

        <?php if (!empty($logoutMessage)): ?>

            <div style="background: #e8f5e9; color: #2e7d32; padding: 12px 16px; border-radius: 10px; font-size: 13px; margin-bottom: 20px; text-align: center; border: 1px solid #c8e6c9;">
                ✅ <?php echo htmlspecialchars($logoutMessage); ?>
            </div>

        <?php endif; ?>

        <!-- Form Login -->
        <form method="POST">


            <div class="form-group">

                <label>Email</label>

                <input
                    type="email"
                    name="email"
                    id="adminEmail"
                    value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                    placeholder="admin@oldmoneycoffee.com"
                    required
                >

            </div>


            <div class="form-group">

                <label>Password</label>

                <input
                    type="password"
                    name="password"
                    id="adminPassword"
                    placeholder="Password"
                    required
                >

            </div>


            <button
                type="submit"
                name="login"
                class="btn-login"
            >
                Masuk ke Dashboard
            </button>

            <div onclick="autoFillAdmin()" style="margin-top: 18px; padding: 12px; background: #fff8f0; border: 1px dashed #d4bda8; border-radius: 8px; font-size: 12px; color: #6b4d38; text-align: center; cursor: pointer; transition: 0.2s;" title="Klik untuk isi otomatis">
                🔑 <strong>Default Admin Access (Klik untuk isi otomatis):</strong><br>
                Email: <code>admin@oldmoneycoffee.com</code><br>
                Password: <code>admin123</code>
            </div>

            <script>
                function autoFillAdmin() {
                    document.getElementById('adminEmail').value = 'admin@oldmoneycoffee.com';
                    document.getElementById('adminPassword').value = 'admin123';
                }
            </script>

        </form>

        <a href="../index.php" class="back-link">
            ← Kembali ke halaman utama
        </a>


    </div>


</body>

</html>
