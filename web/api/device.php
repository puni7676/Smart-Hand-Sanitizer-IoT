<?php

require_once dirname(__DIR__) . '/config.php';

// ========================================
// VALIDASI METODE HTTP
// ========================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    reply_json([
        'ok' => false,
        'error' => 'Hanya POST'
    ], 405);
}

// ========================================
// VALIDASI API KEY ESP32
// ========================================

$deviceKey = $_SERVER['HTTP_X_DEVICE_KEY'] ?? '';

if (!hash_equals(DEVICE_API_KEY, $deviceKey)) {

    reply_json([
        'ok' => false,
        'error' => 'API key tidak valid'
    ], 401);
}

// ========================================
// MENERIMA DATA JSON
// ========================================

$data = json_decode(
    file_get_contents('php://input'),
    true
);

if (!is_array($data)) {

    reply_json([
        'ok' => false,
        'error' => 'JSON tidak valid'
    ], 400);
}

// ========================================
// IDENTITAS ESP32
// ========================================

$deviceId = $data['device_id'] ?? '';
$bootId = $data['boot_id'] ?? '';

if (
    !is_string($deviceId) ||
    !is_string($bootId) ||
    trim($deviceId) === '' ||
    trim($bootId) === '' ||
    strlen($deviceId) > 80 ||
    strlen($bootId) > 80
) {

    reply_json([
        'ok' => false,
        'error' => 'device_id atau boot_id tidak valid'
    ], 422);
}

$deviceId = trim($deviceId);
$bootId = trim($bootId);

// ========================================
// FUNGSI VALIDASI ANGKA
// ========================================

function numberOrNull(
    $value,
    float $min,
    float $max
): ?float
{
    if (!is_numeric($value)) {
        return null;
    }

    $number = (float)$value;

    if (
        !is_finite($number) ||
        $number < $min ||
        $number > $max
    ) {
        return null;
    }

    return $number;
}

// ========================================
// DATA SENSOR ULTRASONIK
// ========================================

$emptyMl = numberOrNull(
    $data['empty_ml'] ?? null,
    0,
    500
);

$distanceCm = numberOrNull(
    $data['distance_cm'] ?? null,
    0,
    60
);

$remainingMl = numberOrNull(
    $data['remaining_ml'] ?? null,
    0,
    500
);

$levelPct = numberOrNull(
    $data['level_pct'] ?? null,
    0,
    100
);

if ($levelPct !== null) {
    $levelPct = (int)$levelPct;
}

// ========================================
// DATA SENSOR IR DAN POMPA
// ========================================

$handDetected = in_array(
    $data['hand_detected'] ?? 0,
    [1, '1', true],
    true
) ? 1 : 0;

$pumpOn = in_array(
    $data['pump_on'] ?? 0,
    [1, '1', true],
    true
) ? 1 : 0;

$usageCount = max(
    0,
    (int)($data['usage_count'] ?? 0)
);

// ========================================
// KEKUATAN SINYAL WIFI
// ========================================

$rssi = numberOrNull(
    $data['rssi'] ?? null,
    -127,
    0
);

if ($rssi !== null) {
    $rssi = (int)$rssi;
}

// ========================================
// STATUS CAIRAN
// ========================================

$allowedStatuses = [
    'NORMAL',
    'HAMPIR_PENUH',
    'HAMPIR_HABIS',
    'SENSOR_ERROR'
];

$levelStatus = $data['level_status'] ?? 'SENSOR_ERROR';

if (!in_array(
    $levelStatus,
    $allowedStatuses,
    true
)) {
    $levelStatus = 'SENSOR_ERROR';
}

// Jangan menampilkan volume palsu saat sensor error

if (
    $levelStatus === 'SENSOR_ERROR' ||
    $emptyMl === null ||
    $distanceCm === null ||
    $remainingMl === null ||
    $levelPct === null
) {

    $levelStatus = 'SENSOR_ERROR';

    $emptyMl = null;
    $distanceCm = null;
    $remainingMl = null;
    $levelPct = null;
}

// ========================================
// RIWAYAT PENGGUNAAN POMPA
// ========================================

$eventSeq = max(
    0,
    (int)($data['event_seq'] ?? 0)
);

// Pompa hanya dikendalikan sensor IR

$eventSource = 'IR';

// ========================================
// MENYIMPAN DATA KE DATABASE MYSQL
// ========================================

$pdo = null;

try {

    $pdo = db();

    $pdo->beginTransaction();

    // ====================================
    // UPDATE DATA TERAKHIR ESP32
    // ====================================

    $upsert = $pdo->prepare(
        'INSERT INTO sanitizer_devices (
            device_id,
            boot_id,
            last_seen,
            empty_ml,
            distance_cm,
            remaining_ml,
            level_pct,
            level_status,
            hand_detected,
            pump_on,
            usage_count,
            rssi
        )
        VALUES (
            :device_id,
            :boot_id,
            NOW(),
            :empty_ml,
            :distance_cm,
            :remaining_ml,
            :level_pct,
            :level_status,
            :hand_detected,
            :pump_on,
            :usage_count,
            :rssi
        )
        ON DUPLICATE KEY UPDATE
            boot_id = VALUES(boot_id),
            last_seen = NOW(),
            empty_ml = VALUES(empty_ml),
            distance_cm = VALUES(distance_cm),
            remaining_ml = VALUES(remaining_ml),
            level_pct = VALUES(level_pct),
            level_status = VALUES(level_status),
            hand_detected = VALUES(hand_detected),
            pump_on = VALUES(pump_on),
            usage_count = VALUES(usage_count),
            rssi = VALUES(rssi)'
    );

    // Parameter data ESP32

    $params = [

        ':device_id' => $deviceId,

        ':boot_id' => $bootId,

        ':empty_ml' => $emptyMl,

        ':distance_cm' => $distanceCm,

        ':remaining_ml' => $remainingMl,

        ':level_pct' => $levelPct,

        ':level_status' => $levelStatus,

        ':hand_detected' => $handDetected,

        ':pump_on' => $pumpOn,

        ':usage_count' => $usageCount,

        ':rssi' => $rssi

    ];

    $upsert->execute($params);

    // ====================================
    // SIMPAN RIWAYAT DATA SENSOR
    // ====================================

    $history = $pdo->prepare(
        'INSERT INTO sanitizer_telemetry (
            device_id,
            boot_id,
            empty_ml,
            distance_cm,
            remaining_ml,
            level_pct,
            level_status,
            hand_detected,
            pump_on,
            usage_count,
            rssi
        )
        VALUES (
            :device_id,
            :boot_id,
            :empty_ml,
            :distance_cm,
            :remaining_ml,
            :level_pct,
            :level_status,
            :hand_detected,
            :pump_on,
            :usage_count,
            :rssi
        )'
    );

    $history->execute($params);

    // ====================================
    // SIMPAN RIWAYAT PENGGUNAAN
    // ====================================

    if ($eventSeq > 0) {

        $event = $pdo->prepare(
            'INSERT INTO sanitizer_usage_events (
                device_id,
                boot_id,
                event_seq,
                source
            )
            VALUES (
                :device_id,
                :boot_id,
                :event_seq,
                :source
            )
            ON DUPLICATE KEY UPDATE
                event_seq = VALUES(event_seq)'
        );

        $event->execute([

            ':device_id' => $deviceId,

            ':boot_id' => $bootId,

            ':event_seq' => $eventSeq,

            ':source' => $eventSource

        ]);
    }

    // ====================================
    // KONFIRMASI PENYIMPANAN DATABASE
    // ====================================

    $pdo->commit();

    // Respons untuk Arduino ESP32

    reply_json([

        'ok' => true,

        'message' => 'Data berhasil disimpan',

        'device_id' => $deviceId,

        'acked_event_seq' => $eventSeq

    ], 200);

// ========================================
// PENANGANAN KESALAHAN
// ========================================

} catch (Throwable $e) {

    if ($pdo instanceof PDO && $pdo->inTransaction()) {

        $pdo->rollBack();
    }

    error_log(
        '[SMART SANITIZER API] ' .
        $e->getMessage()
    );

    reply_json([

        'ok' => false,

        'error' => 'Kesalahan server/database',

        'message' => 'Periksa konfigurasi MySQL dan Apache error.log'

    ], 500);
}
