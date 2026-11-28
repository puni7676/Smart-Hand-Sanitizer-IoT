<?php
require_once __DIR__ . '/config.php';
require_login();

header('Cache-Control: no-store');

// ========================================
// KONFIGURASI DASHBOARD
// ========================================

$deviceId = 'ESP32_SANITIZER_01';
$capacity = 500;

$device = null;
$events = [];
$history = [];
$totalUsage = 0;
$dbError = false;

// ========================================
// MENGAMBIL DATA DARI DATABASE MYSQL
// ========================================

try {
    $pdo = db();

    // Data terakhir perangkat
    $stmt = $pdo->prepare(
        'SELECT *,
         TIMESTAMPDIFF(SECOND, last_seen, NOW()) AS age_seconds
         FROM sanitizer_devices
         WHERE device_id = :id LIMIT 1'
    );

    $stmt->execute([':id' => $deviceId]);
    $device = $stmt->fetch();

    // Riwayat penggunaan pompa
    $eventsStmt = $pdo->prepare(
        'SELECT event_seq, source, created_at
         FROM sanitizer_usage_events
         WHERE device_id = :id
         ORDER BY id DESC LIMIT 12'
    );

    $eventsStmt->execute([':id' => $deviceId]);
    $events = $eventsStmt->fetchAll();

    // Riwayat data sensor
    $historyStmt = $pdo->prepare(
        'SELECT created_at, remaining_ml, level_pct,
                hand_detected, pump_on
         FROM sanitizer_telemetry
         WHERE device_id = :id
         ORDER BY id DESC LIMIT 10'
    );

    $historyStmt->execute([':id' => $deviceId]);
    $history = $historyStmt->fetchAll();

    // Total penggunaan tersimpan
    $countStmt = $pdo->prepare(
        'SELECT COUNT(*)
         FROM sanitizer_usage_events
         WHERE device_id = :id'
    );

    $countStmt->execute([':id' => $deviceId]);
    $totalUsage = (int)$countStmt->fetchColumn();

} catch (PDOException $e) {
    error_log('[Dashboard] ' . $e->getMessage());

    $dbError = true;
    $device = null;
    $events = [];
    $history = [];
}

// ========================================
// FUNGSI FORMAT DATA
// ========================================

function dashDate($value): string {
    if (empty($value)) {
        return '-';
    }

    $timestamp = strtotime($value);

    return $timestamp !== false
        ? date('d-m-Y H:i:s', $timestamp)
        : '-';
}

function dashNumber($value): string {
    return is_numeric($value)
        ? number_format((float)$value, 1, ',', '.')
        : '--';
}

// ========================================
// STATUS KONEKSI ESP32
// ========================================

$age = $device['age_seconds'] ?? null;

$online = !$dbError
    && $device
    && $age !== null
    && (int)$age >= 0
    && (int)$age <= 15;

$lastSeenText = dashDate(
    $device['last_seen'] ?? null
);

// ========================================
// DATA CAIRAN
// ========================================

$rawStatus = $device['level_status'] ?? 'BELUM_ADA_DATA';

$levelValid = $device
    && is_numeric($device['remaining_ml'] ?? null)
    && is_numeric($device['level_pct'] ?? null)
    && $rawStatus !== 'SENSOR_ERROR';

$remaining = $levelValid
    ? max(0, min($capacity, (float)$device['remaining_ml']))
    : null;

$emptyMl = $levelValid
    ? $capacity - $remaining
    : null;

$percentage = $levelValid
    ? max(0, min(100, (int)$device['level_pct']))
    : null;

$fillHeight = $percentage ?? 0;

// ========================================
// STATUS SENSOR DAN CAIRAN
// ========================================

$statusText = 'Belum ada data';
$statusClass = 'neutral';
$tankColor = '#b6c8c8';

if ($device && !$levelValid) {
    $statusText = 'Sensor error';
    $statusClass = 'danger';

} elseif ($levelValid) {

    if ($remaining <= 5) {
        $statusText = 'Cairan habis';
        $statusClass = 'danger';
        $tankColor = '#dc2626';

    } elseif ($remaining < 50) {
        $statusText = 'Hampir habis';
        $statusClass = 'warning';
        $tankColor = '#f59e0b';

    } elseif ($remaining >= 490) {
        $statusText = 'Hampir penuh';
        $statusClass = 'success';
        $tankColor = '#0d9488';

    } else {
        $statusText = 'Normal';
        $statusClass = 'success';
        $tankColor = '#14b8a6';
    }
}

// ========================================
// SENSOR IR DAN POMPA
// ========================================

$handDetected = $online
    && !empty($device['hand_detected']);

$pumpOn = $online
    && !empty($device['pump_on']);

$handText = !$online
    ? 'Tidak diketahui'
    : ($handDetected ? 'Tangan terdeteksi' : 'Tidak ada tangan');

$pumpText = !$online
    ? 'Tidak diketahui'
    : ($pumpOn ? 'MENYALA' : 'MATI');

$handClass = !$online
    ? 'neutral'
    : ($handDetected ? 'success' : 'neutral');

$pumpClass = !$online
    ? 'neutral'
    : ($pumpOn ? 'success' : 'neutral');

$rssi = $device['rssi'] ?? null;
$usageSinceBoot = $device['usage_count'] ?? null;

?>
<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <meta http-equiv="refresh" content="5">

    <title>Dashboard Smart Hand Sanitizer</title>

    <style>

        :root {
            --primary: #087f8c;
            --dark: #103c45;
            --text: #163b45;
            --muted: #718a91;
            --border: #dce9e8;
            --background: #eef5f4;
            --white: #ffffff;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: var(--background);
            color: var(--text);
            font-family: "Segoe UI", Arial, sans-serif;
            font-size: 14px;
        }

        .container {
            width: min(1200px, 94%);
            margin: auto;
        }

        /* ================= HEADER ================= */

        header {
            padding: 28px 0;
        }

        .navbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            flex-wrap: wrap;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .logo {
            width: 50px;
            height: 50px;
            border-radius: 15px;
            display: grid;
            place-items: center;
            background: #c5f3df;
            color: #087f70;
            font-size: 30px;
        }

        .brand h1 {
            margin: 4px 0 0;
            font-size: 22px;
        }

        .eyebrow {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: var(--primary);
        }

        .nav-right {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .device-id {
            padding: 10px 14px;
            background: white;
            border: 1px solid var(--border);
            border-radius: 30px;
            font-size: 12px;
            color: var(--muted);
        }

        .logout {
            padding: 10px 15px;
            border-radius: 9px;
            text-decoration: none;
            color: var(--dark);
            font-weight: 600;
        }

        .logout:hover {
            background: #dce9e8;
        }

        /* ================= HERO ================= */

        .hero {
            background: linear-gradient(
                115deg, #103c45, #176e69
            );
            border-radius: 24px;
            padding: 40px;
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 25px;
        }

        .hero .eyebrow {
            color: #9bcac8;
        }

        .hero h2 {
            font-size: 30px;
            line-height: 1.25;
            margin: 12px 0;
        }

        .hero p {
            color: #d0e7e5;
            line-height: 1.7;
            max-width: 670px;
            margin: 0;
        }

        .connection {
            padding: 14px 19px;
            border-radius: 30px;
            white-space: nowrap;
            font-size: 12px;
            font-weight: 700;
        }

        .connection.online {
            color: #b7ffca;
            background: #ffffff20;
            border: 1px solid #ffffff40;
        }

        .connection.offline {
            color: #fecaca;
            background: #dc262630;
            border: 1px solid #fecaca50;
        }

        /* ================= KARTU STATISTIK ================= */

        .stats {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 16px;
            margin-top: 24px;
        }

        .card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 18px;
            padding: 23px;
            box-shadow: 0 6px 22px #163b4507;
        }

        .stat-icon {
            display: grid;
            place-items: center;
            width: 36px;
            height: 36px;
            margin-bottom: 18px;
            border-radius: 10px;
            color: var(--primary);
            background: #e9f6f4;
            font-size: 20px;
        }

        .label {
            color: var(--muted);
            font-size: 13px;
            margin-bottom: 10px;
        }

        .value {
            font-size: 29px;
            font-weight: 700;
            color: var(--dark);
        }

        .unit {
            font-size: 18px;
        }

        .description {
            color: var(--muted);
            font-size: 12px;
            line-height: 1.6;
            margin-top: 9px;
        }

        /* ================= MONITORING ================= */

        .monitoring {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-top: 24px;
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 24px;
        }

        .card-header h2 {
            font-size: 21px;
            margin: 7px 0 0;
        }

        .pill {
            display: inline-block;
            border-radius: 30px;
            font-weight: 600;
            padding: 8px 12px;
            font-size: 12px;
        }

        .success {
            background: #dcfce7;
            color: #166534;
        }

        .warning {
            background: #fef3c7;
            color: #92400e;
        }

        .danger {
            background: #fee2e2;
            color: #b91c1c;
        }

        .neutral {
            background: #edf3f3;
            color: #607b80;
        }

        /* ================= VISUALISASI TANGKI ================= */

        .tank-content {
            display: flex;
            align-items: center;
            gap: 30px;
        }

        .tank {
            position: relative;
            height: 220px;
            width: 115px;
            flex-shrink: 0;
            border: 7px solid #b9d7d5;
            border-radius: 24px;
            background: #f4faf9;
            overflow: hidden;
        }

        .liquid {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: var(--fill);
            background: var(--liquid-color);
            border-top: 4px solid #ffffff55;
            transition: height 0.5s ease;
        }

        .tank-scale {
            position: absolute;
            inset: 0;
            padding: 10px 8px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            font-size: 10px;
            font-weight: 600;
            color: #214e55;
        }

        .tank-scale span {
            align-self: flex-end;
            background: #ffffffbb;
            padding: 2px 4px;
            border-radius: 4px;
        }

        .tank-info {
            flex: 1;
            min-width: 0;
        }

        .percentage {
            font-size: 42px;
            font-weight: 750;
            color: #087f78;
        }

        .progress {
            margin: 15px 0 22px;
            height: 9px;
            background: #e6efee;
            border-radius: 10px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: var(--liquid-color);
            width: var(--fill);
            border-radius: 10px;
        }

        .detail {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 14px 0;
            border-bottom: 1px solid #edf2f2;
        }

        .detail:last-child {
            border-bottom: none;
        }

        .detail span:first-child {
            color: var(--muted);
            font-size: 13px;
        }

        .detail strong {
            text-align: right;
            font-size: 13px;
        }

        /* ================= NOTIFIKASI ================= */

        .notice {
            padding: 17px 20px;
            background: #e0f1ef;
            border: 1px solid #cce5e2;
            border-radius: 14px;
            margin-top: 22px;
            font-size: 13px;
            line-height: 1.7;
        }

        .notice.warning-note {
            background: #fff7df;
            border-color: #f1d49a;
            color: #854d0e;
        }

        .notice.error-note {
            background: #fee2e2;
            border-color: #fecaca;
            color: #991b1b;
        }

        /* ================= RIWAYAT ================= */

        .section {
            margin-top: 24px;
        }

        .section h2 {
            font-size: 20px;
            margin: 0 0 5px;
        }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
            margin-top: 18px;
        }

        table {
            width: 100%;
            min-width: 480px;
            border-collapse: collapse;
            font-size: 13px;
        }

        th {
            text-align: left;
            background: #edf5f4;
            color: #4b777b;
            font-weight: 600;
            padding: 14px;
            white-space: nowrap;
        }

        td {
            padding: 14px;
            border-bottom: 1px solid #edf2f2;
            white-space: nowrap;
        }

        tbody tr:hover {
            background: #f7fbfa;
        }

        .empty-data {
            text-align: center;
            color: var(--muted);
            padding: 30px 15px;
        }

        .muted {
            color: var(--muted);
            font-size: 13px;
        }

        /* ================= FOOTER ================= */

        footer {
            text-align: center;
            padding: 30px 15px;
            margin-top: 15px;
            font-size: 12px;
            color: var(--muted);
            line-height: 1.8;
        }

        /* ================= RESPONSIVE ================= */

        @media (max-width: 900px) {

            .stats {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .monitoring {
                grid-template-columns: 1fr;
            }

            .hero {
                padding: 28px;
                align-items: flex-start;
                flex-direction: column;
            }

        }

        @media (max-width: 520px) {

            header {
                padding: 20px 0;
            }

            .brand h1 {
                font-size: 18px;
            }

            .hero {
                padding: 23px;
            }

            .hero h2 {
                font-size: 24px;
            }

            .card {
                padding: 17px;
            }

            .stats {
                gap: 10px;
            }

            .value {
                font-size: 23px;
            }

            .tank-content {
                gap: 15px;
            }

            .tank {
                width: 85px;
                height: 180px;
            }

            .percentage {
                font-size: 33px;
            }

            .detail {
                flex-wrap: wrap;
            }

            .nav-right {
                gap: 7px;
            }
        }

    </style>

</head>

<body>

<!-- ================= HEADER ================= -->

<header class="container">

    <div class="navbar">

        <div class="brand">

            <div class="logo" aria-hidden="true">✳</div>

            <div>

                <div class="eyebrow">
                    IoT Sanitizer Monitoring
                </div>

                <h1>Smart Hand Sanitizer</h1>

            </div>

        </div>

        <div class="nav-right">

            <div class="device-id">
                <?= h($deviceId) ?>
            </div>

            <a href="logout.php" class="logout">
                Keluar
            </a>

        </div>

    </div>

</header>

<main class="container">

    <!-- ================= HERO ================= -->

    <section class="hero">

        <div>

            <div class="eyebrow">
                Dashboard Monitoring
            </div>

            <h2>
                Pantau kondisi dispenser secara langsung.
            </h2>

            <p>
                ESP32 mengirim data sensor melalui WiFi
                langsung ke server XAMPP. Data disimpan
                dalam database MySQL dan ditampilkan
                melalui dashboard monitoring.
            </p>

        </div>

        <div class="connection <?= $online ? 'online' : 'offline' ?>">

            <?= $online
                ? '● ESP32 ONLINE'
                : '● ESP32 OFFLINE' ?>

        </div>

    </section>

    <!-- ================= NOTIFIKASI ================= -->

    <?php if ($dbError): ?>

        <div class="notice error-note">
            <strong>Koneksi database bermasalah.</strong>
            Periksa MySQL, konfigurasi database,
            dan log kesalahan Apache.
        </div>

    <?php elseif (!$online): ?>

        <div class="notice warning-note">

            <strong>ESP32 tidak terhubung.</strong>

            <?php if ($device): ?>
                Informasi cairan yang ditampilkan merupakan
                data terakhir yang tersimpan.
            <?php else: ?>
                Belum ada data yang diterima dari ESP32.
            <?php endif; ?>

        </div>

    <?php endif; ?>

    <!-- ================= STATISTIK ================= -->

    <section class="stats">

        <!-- Volume kosong -->

        <div class="card">

            <div class="stat-icon">◉</div>

            <div class="label">
                Volume kosong / terpakai
            </div>

            <div class="value">

                <?= h(dashNumber($emptyMl)) ?>

                <span class="unit">mL</span>

            </div>

            <div class="description">
                Acuan alarm: &gt; 450 mL
            </div>

        </div>

        <!-- Sisa cairan -->

        <div class="card">

            <div class="stat-icon">◔</div>

            <div class="label">
                Perkiraan cairan tersisa
            </div>

            <div class="value">

                <?= h(dashNumber($remaining)) ?>

                <span class="unit">mL</span>

            </div>

            <div class="description">
                Kapasitas tangki 500 mL
            </div>

        </div>

        <!-- Penggunaan -->

        <div class="card">

            <div class="stat-icon">◷</div>

            <div class="label">
                Jumlah penggunaan tersimpan
            </div>

            <div class="value">
                <?= $dbError ? '--' : h($totalUsage) ?>
            </div>

            <div class="description">
                Riwayat dari database MySQL
            </div>

        </div>

        <!-- Kondisi sensor -->

        <div class="card">

            <div class="stat-icon">⌁</div>

            <div class="label">
                Kondisi sensor
            </div>

            <div class="value" style="font-size:21px">

                <span class="pill <?= h($statusClass) ?>">
                    <?= h($statusText) ?>
                </span>

            </div>

            <div class="description">
                <?= $online
                    ? 'Data terbaru dari ESP32'
                    : 'Data belum tersedia atau tidak terbaru' ?>
            </div>

        </div>

    </section>

    <!-- ================= MONITORING ================= -->

    <section class="monitoring">

        <!-- Visualisasi tangki -->

        <div class="card">

            <div class="card-header">

                <div>

                    <div class="eyebrow">
                        Kondisi cairan
                    </div>

                    <h2>Tangki sanitizer</h2>

                </div>

                <span class="pill <?= h($statusClass) ?>">
                    <?= h($statusText) ?>
                </span>

            </div>

            <div class="tank-content"
                 style="--fill:<?= h($fillHeight) ?>%;
                        --liquid-color:<?= h($tankColor) ?>">

                <div class="tank">

                    <?php if ($levelValid): ?>

                        <div class="liquid"></div>

                    <?php endif; ?>

                    <div class="tank-scale">

                        <span>100%</span>
                        <span>75%</span>
                        <span>50%</span>
                        <span>25%</span>
                        <span>0%</span>

                    </div>

                </div>

                <div class="tank-info">

                    <div class="percentage">

                        <?= $levelValid
                            ? h($percentage) . '%'
                            : '--' ?>

                    </div>

                    <div class="muted">
                        Persentase isi
                    </div>

                    <div class="progress">

                        <div class="progress-fill"></div>

                    </div>

                    <div class="detail">

                        <span>Kapasitas</span>

                        <strong>500 mL</strong>

                    </div>

                    <div class="detail">

                        <span>Cairan tersisa</span>

                        <strong>
                            <?= h(dashNumber($remaining)) ?> mL
                        </strong>

                    </div>

                    <div class="detail">

                        <span>Volume kosong</span>

                        <strong>
                            <?= h(dashNumber($emptyMl)) ?> mL
                        </strong>

                    </div>

                </div>

            </div>

        </div>

        <!-- Monitoring perangkat -->

        <div class="card">

            <div class="card-header">

                <div>

                    <div class="eyebrow">
                        Monitoring perangkat
                    </div>

                    <h2>Sensor &amp; pompa</h2>

                </div>

                <span class="pill <?= h($pumpClass) ?>">

                    Pompa: <?= !$online
                        ? '--'
                        : ($pumpOn ? 'ON' : 'OFF') ?>

                </span>

            </div>

            <div class="detail">

                <span>Deteksi tangan</span>

                <strong class="pill <?= h($handClass) ?>">
                    <?= h($handText) ?>
                </strong>

            </div>

            <div class="detail">

                <span>Status perintah pompa</span>

                <strong class="pill <?= h($pumpClass) ?>">
                    <?= h($pumpText) ?>
                </strong>

            </div>

            <div class="detail">

                <span>Kekuatan sinyal WiFi</span>

                <strong>

                    <?= $online && $rssi !== null
                        ? h($rssi) . ' dBm'
                        : '--' ?>

                </strong>

            </div>

            <div class="detail">

                <span>Jarak ultrasonik</span>

                <strong>

                    <?= $levelValid
                        ? h(dashNumber($device['distance_cm'] ?? null)) . ' cm'
                        : '--' ?>

                </strong>

            </div>

            <div class="detail">

                <span>Penggunaan sejak boot</span>

                <strong>
                    <?= h($usageSinceBoot ?? '--') ?>
                </strong>

            </div>

            <div class="detail">

                <span>Terakhir menerima data</span>

                <strong>
                    <?= h($lastSeenText) ?>
                </strong>

            </div>

            <div class="detail">

                <span>Mode pengoperasian</span>

                <strong>Otomatis - Sensor IR</strong>

            </div>

        </div>

    </section>

    <!-- ================= INFORMASI SISTEM ================= -->

    <div class="notice">

        <strong>Informasi sistem:</strong>

        Pompa dikendalikan secara otomatis oleh sensor IR
        dan ESP32. Website hanya digunakan untuk monitoring.

        Status ONLINE ditampilkan apabila server menerima
        data dalam 15 detik terakhir.

        Dashboard diperbarui otomatis setiap 5 detik.

        Status pompa menunjukkan perintah dari ESP32,
        bukan hasil pengukuran fisik aliran cairan.

    </div>

    <!-- ================= RIWAYAT PENGGUNAAN ================= -->

    <section class="card section">

        <h2>Riwayat penggunaan pompa</h2>

        <div class="muted">
            12 aktivitas penggunaan terakhir
        </div>

        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>
                        <th>No.</th>
                        <th>Waktu penggunaan</th>
                        <th>Sumber</th>
                        <th>Nomor event</th>
                        <th>Aktivitas</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if (!$events): ?>

                        <tr>

                            <td colspan="5" class="empty-data">

                                <?= $dbError
                                    ? 'Data tidak dapat dimuat.'
                                    : 'Belum ada riwayat penggunaan.' ?>

                            </td>

                        </tr>

                    <?php else: ?>

                        <?php foreach ($events as $index => $event): ?>

                            <tr>

                                <td>
                                    <?= h($index + 1) ?>
                                </td>

                                <td>
                                    <?= h(dashDate($event['created_at'])) ?>
                                </td>

                                <td>
                                    <?= h($event['source']) ?>
                                </td>

                                <td>
                                    <?= h($event['event_seq']) ?>
                                </td>

                                <td>
                                    <span class="pill success">
                                        Tercatat
                                    </span>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

    <!-- ================= RIWAYAT SENSOR ================= -->

    <section class="card section">

        <h2>Data sensor terbaru</h2>

        <div class="muted">
            10 data terakhir yang diterima dari ESP32
        </div>

        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>
                        <th>Waktu</th>
                        <th>Sisa cairan</th>
                        <th>Level</th>
                        <th>Sensor IR</th>
                        <th>Status pompa</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if (!$history): ?>

                        <tr>

                            <td colspan="5" class="empty-data">

                                Belum ada data sensor.
                                Periksa koneksi ESP32 ke XAMPP.

                            </td>

                        </tr>

                    <?php else: ?>

                        <?php foreach ($history as $row): ?>

                            <tr>

                                <td>
                                    <?= h(dashDate($row['created_at'])) ?>
                                </td>

                                <td>

                                    <?= $row['remaining_ml'] !== null
                                        ? h(dashNumber($row['remaining_ml'])) . ' mL'
                                        : '--' ?>

                                </td>

                                <td>

                                    <?= $row['level_pct'] !== null
                                        ? h($row['level_pct']) . '%'
                                        : '--' ?>

                                </td>

                                <td>

                                    <span class="pill <?= !empty($row['hand_detected'])
                                        ? 'success'
                                        : 'neutral' ?>">

                                        <?= !empty($row['hand_detected'])
                                            ? 'Terdeteksi'
                                            : 'Tidak terdeteksi' ?>

                                    </span>

                                </td>

                                <td>

                                    <span class="pill <?= !empty($row['pump_on'])
                                        ? 'success'
                                        : 'neutral' ?>">

                                        <?= !empty($row['pump_on'])
                                            ? 'ON'
                                            : 'OFF' ?>

                                    </span>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

<!-- ================= FOOTER ================= -->

<footer>

    <strong>Smart Hand Sanitizer IoT</strong>

    <br>

    ESP32 | WiFi | PHP | MySQL | XAMPP

    <br>

    Universitas Pembangunan Nasional Veteran Yogyakarta

    <br>

    &copy; <?= date('Y') ?> Smart Hand Sanitizer

</footer>

</body>
</html>
