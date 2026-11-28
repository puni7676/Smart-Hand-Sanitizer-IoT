<?php
require_once __DIR__ . '/config.php';
require_login();

$pdo = db();
$deviceId = 'ESP32_SANITIZER_01';
$stmt = $pdo->prepare('SELECT * FROM sanitizer_devices WHERE device_id = :id LIMIT 1');
$stmt->execute([':id' => $deviceId]);
$device = $stmt->fetch();

$eventsStmt = $pdo->prepare(
    'SELECT event_seq, source, created_at FROM sanitizer_usage_events
     WHERE device_id = :id ORDER BY id DESC LIMIT 12'
);
$eventsStmt->execute([':id' => $deviceId]);
$events = $eventsStmt->fetchAll();

$historyStmt = $pdo->prepare(
    'SELECT created_at, remaining_ml, level_pct, hand_detected, pump_on
     FROM sanitizer_telemetry WHERE device_id = :id
     ORDER BY id DESC LIMIT 10'
);
$historyStmt->execute([':id' => $deviceId]);
$history = $historyStmt->fetchAll();

$online = false;
if ($device && !empty($device['last_seen'])) {
    $online = (time() - strtotime($device['last_seen'])) <= 15;
}
$lastSeenText = $device ? date('d-m-Y H:i:s', strtotime($device['last_seen'])) : '-';
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta http-equiv="refresh" content="5">
<title>Dashboard Smart Sanitizer</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f2f6f8;color:#17212b;font-family:Arial,sans-serif}
header{background:#087f8c;color:#fff;padding:18px 4%;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}
header h1{font-size:21px;margin:0}header a{color:#fff;text-decoration:none;border:1px solid #ffffff88;padding:8px 12px;border-radius:8px}
main{width:min(1150px,94%);margin:24px auto}.top{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:18px}
.muted{color:#687985;font-size:13px}.pill{display:inline-block;padding:7px 12px;border-radius:30px;font-size:12px;font-weight:bold}
.online{background:#d9f6e7;color:#126a3c}.offline{background:#ffe3e1;color:#a12d25}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:14px}
.card{background:#fff;border:1px solid #e3eaee;border-radius:14px;padding:18px;box-shadow:0 4px 14px #1d3b5010}
.label{font-size:13px;color:#687985}.value{font-size:27px;font-weight:bold;margin:9px 0 4px}.unit{font-size:13px;color:#687985}
.section{margin-top:22px}.section h2{font-size:17px;margin:0 0 12px}
table{width:100%;border-collapse:collapse;background:white;border-radius:12px;overflow:hidden;font-size:13px}
th,td{text-align:left;padding:11px;border-bottom:1px solid #e8edf0}th{background:#edf3f5;color:#43535e}
.good{color:#16834c;font-weight:bold}.bad{color:#b33a32;font-weight:bold}
.note{background:#eaf5f8;border-radius:10px;padding:12px;color:#36535e;font-size:13px;margin-top:16px}
@media(max-width:560px){.value{font-size:23px}th,td{padding:8px;font-size:12px}}
</style>
</head>
<body>
<header><h1>Smart Hand Sanitizer</h1><a href="logout.php">Keluar</a></header>
<main>
  <div class="top">
    <div><strong>Monitoring perangkat</strong><div class="muted">Device: <?= h($deviceId) ?> · Refresh otomatis 5 detik</div></div>
    <?php if ($online): ?><span class="pill online">ESP32 ONLINE</span>
    <?php else: ?><span class="pill offline">ESP32 OFFLINE</span><?php endif; ?>
  </div>
  <div class="grid">
    <div class="card"><div class="label">Sisa cairan</div><div class="value"><?= $device && $device['remaining_ml'] !== null ? h(number_format((float)$device['remaining_ml'], 1, ',', '.')) : '--' ?></div><div class="unit">mL</div></div>
    <div class="card"><div class="label">Persentase tangki</div><div class="value"><?= $device && $device['level_pct'] !== null ? h($device['level_pct']) . '%' : '--' ?></div><div class="unit">Kapasitas 500 mL</div></div>
    <div class="card"><div class="label">Status cairan</div><div class="value" style="font-size:20px"><?= h($device['level_status'] ?? 'BELUM ADA DATA') ?></div><div class="unit">Sensor ultrasonik</div></div>
    <div class="card"><div class="label">Tangan terdeteksi</div><div class="value"><?= $device && !empty($device['hand_detected']) ? '<span class="good">YA</span>' : 'TIDAK' ?></div><div class="unit">Sensor IR</div></div>
    <div class="card"><div class="label">Status pompa</div><div class="value"><?= $device && !empty($device['pump_on']) ? '<span class="bad">MENYALA</span>' : '<span class="good">MATI</span>' ?></div><div class="unit">Status dari ESP32</div></div>
    <div class="card"><div class="label">Jumlah penggunaan</div><div class="value"><?= h($device['usage_count'] ?? 0) ?></div><div class="unit">Sejak ESP32 terakhir boot</div></div>
  </div>
  <div class="note">Terakhir menerima data: <strong><?= h($lastSeenText) ?></strong>. Status ONLINE jika data diterima dalam 15 detik terakhir. Website hanya memantau; pompa dikendalikan lokal oleh sensor IR dan ESP32.</div>
  <div class="section"><h2>Riwayat penggunaan pompa</h2>
    <table><thead><tr><th>Waktu</th><th>Sumber</th><th>Nomor event</th></tr></thead><tbody>
    <?php if (!$events): ?><tr><td colspan="3">Belum ada riwayat penggunaan.</td></tr>
    <?php else: foreach ($events as $event): ?><tr><td><?= h(date('d-m-Y H:i:s', strtotime($event['created_at']))) ?></td><td><?= h($event['source']) ?></td><td><?= h($event['event_seq']) ?></td></tr><?php endforeach; endif; ?>
    </tbody></table>
  </div>
  <div class="section"><h2>Data telemetri terbaru</h2>
    <table><thead><tr><th>Waktu</th><th>Sisa (mL)</th><th>Level</th><th>Tangan</th><th>Pompa</th></tr></thead><tbody>
    <?php if (!$history): ?><tr><td colspan="5">Belum ada data. Periksa koneksi ESP32 ke XAMPP.</td></tr>
    <?php else: foreach ($history as $row): ?><tr>
      <td><?= h(date('H:i:s d-m-Y', strtotime($row['created_at']))) ?></td>
      <td><?= $row['remaining_ml'] !== null ? h(number_format((float)$row['remaining_ml'], 1, ',', '.')) : '-' ?></td>
      <td><?= $row['level_pct'] !== null ? h($row['level_pct']) . '%' : '-' ?></td>
      <td><?= !empty($row['hand_detected']) ? 'YA' : 'TIDAK' ?></td>
      <td><?= !empty($row['pump_on']) ? 'ON' : 'OFF' ?></td>
    </tr><?php endforeach; endif; ?>
    </tbody></table>
  </div>
</main>
</body></html>
