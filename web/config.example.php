<?php
/**
 * Konfigurasi lokal Smart Hand Sanitizer.
 * Salin config.example.php menjadi config.php, lalu isi pengaturan sendiri.
 * Jangan unggah config.php ke GitHub.
 */
date_default_timezone_set('Asia/Jakarta');

const DB_HOST = 'localhost';
const DB_PORT = 3306; // Sesuaikan dengan port MySQL di XAMPP (mis. 3306 atau 3303).
const DB_NAME = 'smart_sanitizer_xampp';
const DB_USER = 'root';
const DB_PASS = ''; // Isi jika MySQL Anda memakai password.

const DEVICE_API_KEY = 'GANTI_DENGAN_API_KEY_RANDOM_YANG_SAMA';

// Buat hash password admin sendiri dengan perintah PHP pada README.md.
const ADMIN_PASSWORD_HASH = 'GANTI_DENGAN_HASH_PASSWORD_ADMIN';

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}

function start_user_session(): void {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_set_cookie_params([
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        ]);
        session_start();
    }
}

function csrf_token(): string {
    start_user_session();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf'];
}

function require_login(): void {
    start_user_session();
    if (empty($_SESSION['logged_in'])) {
        header('Location: index.php');
        exit;
    }
}

function h($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function reply_json(array $body, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
