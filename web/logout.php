<?php

// ========================================
// MEMUAT KONFIGURASI
// ========================================

require_once __DIR__ . '/config.php';

start_user_session();

header('Cache-Control: no-store');

// ========================================
// MENGHAPUS DATA SESSION
// ========================================

$_SESSION = [];

// ========================================
// MENGHAPUS COOKIE SESSION
// ========================================

if (ini_get('session.use_cookies')) {

    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax',
        ]
    );
}

// ========================================
// MENGAKHIRI SESSION LOGIN
// ========================================

session_destroy();

// ========================================
// KEMBALI KE HALAMAN LOGIN
// ========================================

header('Location: index.php');

exit;
