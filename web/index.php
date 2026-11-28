<?php

require_once __DIR__ . '/config.php';

start_user_session();

header('Cache-Control: no-store');

// ========================================
// CEK SESSION LOGIN
// ========================================

if (!empty($_SESSION['logged_in'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

// ========================================
// PROSES LOGIN ADMINISTRATOR
// ========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf'] ?? '';
    $password = $_POST['password'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals(csrf_token(), $token)
    ) {

        $error = 'Sesi tidak valid. Silakan muat ulang halaman.';

    } elseif (
        is_string($password) &&
        password_verify($password, ADMIN_PASSWORD_HASH)
    ) {

        session_regenerate_id(true);

        $_SESSION['logged_in'] = true;

        unset($_SESSION['csrf']);

        header('Location: dashboard.php');

        exit;

    } else {

        $error = 'Password administrator tidak sesuai.';

    }
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Login | Smart Hand Sanitizer</title>

    <style>

        :root {
            --primary: #087f8c;
            --dark: #103c45;
            --muted: #718a91;
            --border: #dce9e8;
            --white: #ffffff;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            padding: 24px;

            display: flex;
            justify-content: center;
            align-items: center;

            background: linear-gradient(
                135deg,
                #e6f4ef,
                #eef5f4,
                #dcefeb
            );

            font-family: "Segoe UI", Arial, sans-serif;
            color: var(--dark);
        }

        /* ================= LOGIN CARD ================= */

        .login-container {
            width: 100%;
            max-width: 440px;
        }

        .card {
            padding: 38px;
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 25px;

            box-shadow: 0 20px 60px #103c4515;
        }

        /* ================= LOGO ================= */

        .logo {
            width: 75px;
            height: 75px;

            margin: 0 auto 20px;

            display: flex;
            justify-content: center;
            align-items: center;

            background: #c5f3df;
            color: #087f70;

            border-radius: 22px;
            font-size: 43px;
        }

        .brand {
            text-align: center;
        }

        .eyebrow {
            color: var(--primary);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        h1 {
            font-size: 27px;
            margin: 10px 0;
            line-height: 1.3;
        }

        .subtitle {
            font-size: 14px;
            color: var(--muted);
            line-height: 1.7;
            margin: 0 0 28px;
        }

        /* ================= FORM LOGIN ================= */

        .form-title {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 7px;
        }

        .form-description {
            color: var(--muted);
            font-size: 13px;
            line-height: 1.6;
            margin-bottom: 24px;
        }

        label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 9px;
        }

        .password-wrapper {
            position: relative;
        }

        input[type="password"],
        input[type="text"] {

            width: 100%;
            padding: 14px 84px 14px 14px;

            border: 1px solid #cddfdd;
            border-radius: 12px;

            font-family: inherit;
            font-size: 15px;
            color: var(--dark);

            outline: none;
            background: #f8fbfa;

            transition: 0.2s ease;
        }

        input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 4px #087f8c15;
        }

        input::placeholder {
            color: #91a4a7;
        }

        /* ================= SHOW PASSWORD ================= */

        .toggle-password {
            position: absolute;
            top: 50%;
            right: 12px;

            transform: translateY(-50%);

            background: transparent;
            border: none;

            color: var(--primary);
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }

        /* ================= TOMBOL LOGIN ================= */

        .login-button {

            width: 100%;
            margin-top: 22px;
            padding: 15px;

            border: none;
            border-radius: 12px;

            background: linear-gradient(
                110deg,
                #087f8c,
                #176e69
            );

            color: white;
            font-family: inherit;
            font-size: 15px;
            font-weight: 600;

            cursor: pointer;

            transition: 0.2s ease;
        }

        .login-button:hover {
            box-shadow: 0 6px 18px #087f8c35;
            transform: translateY(-1px);
        }

        .login-button:active {
            transform: translateY(0);
        }

        /* ================= PESAN ERROR ================= */

        .error {
            margin-bottom: 20px;
            padding: 13px;

            background: #fef2f2;
            color: #b91c1c;

            border: 1px solid #fecaca;
            border-radius: 10px;

            font-size: 13px;
            line-height: 1.6;
        }

        /* ================= INFORMASI SISTEM ================= */

        .system-info {

            margin-top: 25px;
            padding-top: 22px;

            border-top: 1px solid var(--border);

            text-align: center;
        }

        .system-title {
            color: var(--muted);
            font-size: 12px;
            margin-bottom: 12px;
        }

        .technology {

            display: flex;
            justify-content: center;
            flex-wrap: wrap;

            gap: 7px;
        }

        .technology span {

            padding: 6px 11px;

            background: #edf6f4;
            border: 1px solid #dce9e8;

            color: #317d79;

            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }

        /* ================= FOOTER ================= */

        footer {

            text-align: center;
            margin-top: 23px;

            color: var(--muted);
            font-size: 12px;
            line-height: 1.8;
        }

        footer strong {
            color: var(--dark);
            font-weight: 600;
        }

        /* ================= RESPONSIVE ================= */

        @media (max-width: 480px) {

            body {
                padding: 18px;
            }

            .card {
                padding: 26px;
            }

            h1 {
                font-size: 23px;
            }

            .logo {
                width: 65px;
                height: 65px;
                font-size: 36px;
            }
        }

    </style>

</head>

<body>

<div class="login-container">

    <main class="card">

        <!-- ================= IDENTITAS WEBSITE ================= -->

        <div class="brand">

            <div class="logo" aria-hidden="true">
                ✳
            </div>

            <div class="eyebrow">
                IoT Sanitizer Monitoring
            </div>

            <h1>
                Smart Hand Sanitizer
            </h1>

            <p class="subtitle">

                Sistem monitoring dispenser sanitizer
                otomatis berbasis ESP32 dan Internet of Things.

            </p>

        </div>

        <!-- ================= FORM LOGIN ================= -->

        <div class="form-title">
            Login Administrator
        </div>

        <div class="form-description">
            Masukkan password untuk mengakses dashboard monitoring.
        </div>

        <!-- ================= PESAN ERROR ================= -->

        <?php if ($error !== ''): ?>

            <div class="error" role="alert">

                <?= h($error) ?>

            </div>

        <?php endif; ?>

        <!-- ================= INPUT PASSWORD ================= -->

        <form method="post">

            <input
                type="hidden"
                name="csrf"
                value="<?= h(csrf_token()) ?>"
            >

            <label for="password">
                Password administrator
            </label>

            <div class="password-wrapper">

                <input
                    id="password"
                    name="password"
                    type="password"
                    placeholder="Masukkan password"
                    autocomplete="current-password"
                    required
                    autofocus
                >

                <button
                    type="button"
                    class="toggle-password"
                    id="togglePassword"
                    aria-controls="password"
                    aria-pressed="false"
                    onclick="togglePassword()"
                >
                    Lihat
                </button>

            </div>

            <button
                type="submit"
                class="login-button"
            >
                Masuk ke Dashboard
            </button>

        </form>

        <!-- ================= TEKNOLOGI ================= -->

        <div class="system-info">

            <div class="system-title">
                Teknologi yang digunakan
            </div>

            <div class="technology">

                <span>ESP32</span>
                <span>WiFi</span>
                <span>PHP</span>
                <span>MySQL</span>
                <span>XAMPP</span>

            </div>

        </div>

    </main>

    <!-- ================= FOOTER ================= -->

    <footer>

        <strong>
            Smart Hand Sanitizer IoT
        </strong>

        <br>

        Universitas Pembangunan Nasional
        Veteran Yogyakarta

        <br>

        &copy; <?= date('Y') ?> Smart Hand Sanitizer

    </footer>

</div>

<!-- ================= JAVASCRIPT ================= -->

<script>

    function togglePassword() {

        const password =
            document.getElementById('password');

        const button =
            document.getElementById('togglePassword');

        if (password.type === 'password') {

            password.type = 'text';

            button.textContent = 'Sembunyikan';

            button.setAttribute('aria-pressed', 'true');

        } else {

            password.type = 'password';

            button.textContent = 'Lihat';

            button.setAttribute('aria-pressed', 'false');
        }
    }

</script>

</body>
</html>
