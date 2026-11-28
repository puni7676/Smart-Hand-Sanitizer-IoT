<?php
require_once __DIR__ . '/config.php';
start_user_session();
if (!empty($_SESSION['logged_in'])) {
    header('Location: dashboard.php');
    exit;
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals(csrf_token(), (string)($_POST['csrf'] ?? ''))) {
        $error = 'Sesi formulir tidak valid. Muat ulang halaman.';
    } elseif (password_verify((string)($_POST['password'] ?? ''), ADMIN_PASSWORD_HASH)) {
        session_regenerate_id(true);
        $_SESSION['logged_in'] = true;
        header('Location: dashboard.php');
        exit;
    } else {
        $error = 'Password tidak sesuai.';
    }
}
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Login Smart Sanitizer</title>
<style>*{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;background:#eef3f7;font-family:Arial,sans-serif;color:#17212b}.card{width:min(92vw,390px);background:#fff;padding:30px;border-radius:18px;box-shadow:0 12px 35px #18334a18}h1{font-size:24px;margin:0 0 8px}.muted{color:#667785;font-size:14px;margin-bottom:24px}label{display:block;font-size:14px;font-weight:bold;margin:14px 0 7px}input{width:100%;padding:13px;border:1px solid #ccd6df;border-radius:9px;font-size:16px}button{width:100%;margin-top:20px;padding:13px;border:0;border-radius:9px;background:#087f8c;color:white;font-weight:bold;font-size:16px;cursor:pointer}.error{background:#fff0ef;color:#a32b22;padding:11px;border-radius:8px;font-size:14px;margin:12px 0}.small{font-size:12px;color:#71808c;margin-top:18px}</style></head><body>
<div class="card"><h1>Smart Hand Sanitizer</h1><div class="muted">Login administrator</div>
<?php if ($error !== ''): ?><div class="error"><?= h($error) ?></div><?php endif; ?>
<form method="post"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><label for="password">Password admin</label><input id="password" name="password" type="password" required autofocus placeholder="Masukkan password"><button type="submit">Masuk</button></form>
<div class="small">Monitoring ESP32 melalui XAMPP dan MySQL.</div></div></body></html>
