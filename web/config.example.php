/**
 * Konfigurasi lokal Smart Hand Sanitizer.
 * Salin config.example.php menjadi config.php, lalu isi pengaturan sendiri.
 */

<?php

// ========================================
// ZONA WAKTU
// ========================================

date_default_timezone_set('Asia/Jakarta');

// ========================================
// KONFIGURASI DATABASE MYSQL
// ========================================

const DB_HOST = '127.0.0.1';
const DB_PORT = 3303;
const DB_NAME = 'smart_sanitizer_xampp';
const DB_USER = 'root';
const DB_PASS = '';

// ========================================
// KONFIGURASI API ESP32
// ========================================

// Harus sama dengan DEVICE_API_KEY di Arduino

const DEVICE_API_KEY = 'GANTI_DENGAN_API_KEY';

// ========================================
// KONFIGURASI LOGIN ADMIN
// ========================================

const ADMIN_PASSWORD_HASH = 'GANTI_DENGAN_HASH_PASSWORD_ADMIN';

// ========================================
// KONEKSI DATABASE
// ========================================

function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {

        $dsn = 'mysql:host=' . DB_HOST
             . ';port=' . DB_PORT
             . ';dbname=' . DB_NAME
             . ';charset=utf8mb4';

        $pdo = new PDO(
            $dsn,
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE =>
                    PDO::ERRMODE_EXCEPTION,

                PDO::ATTR_DEFAULT_FETCH_MODE =>
                    PDO::FETCH_ASSOC,

                PDO::ATTR_EMULATE_PREPARES =>
                    false,
            ]
        );
    }

    return $pdo;
}

// ========================================
// SESSION LOGIN
// ========================================

function start_user_session(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {

        session_set_cookie_params([
            'httponly' => true,

            'samesite' => 'Lax',

            'secure' =>
                !empty($_SERVER['HTTPS'])
                && $_SERVER['HTTPS'] !== 'off',
        ]);

        session_start();
    }
}

// ========================================
// KEAMANAN CSRF TOKEN
// ========================================

function csrf_token(): string
{
    start_user_session();

    if (empty($_SESSION['csrf'])) {

        $_SESSION['csrf'] =
            bin2hex(random_bytes(24));
    }

    return $_SESSION['csrf'];
}

// ========================================
// VALIDASI LOGIN
// ========================================

function require_login(): void
{
    start_user_session();

    if (empty($_SESSION['logged_in'])) {

        header('Location: index.php');

        exit;
    }
}

// ========================================
// KEAMANAN OUTPUT HTML
// ========================================

function h($value): string
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

// ========================================
// RESPONS JSON UNTUK ESP32
// ========================================

function reply_json(
    array $body,
    int $code = 200
): void
{
    http_response_code($code);

    header(
        'Content-Type: application/json; charset=utf-8'
    );

    header('Cache-Control: no-store');

    echo json_encode(
        $body,
        JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_SLASHES |
        JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}
