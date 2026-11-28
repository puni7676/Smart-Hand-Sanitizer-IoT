<?php
require_once dirname(__DIR__) . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    reply_json(['ok' => false, 'error' => 'Hanya POST'], 405);
}
$deviceKey = $_SERVER['HTTP_X_DEVICE_KEY'] ?? '';
if (!hash_equals(DEVICE_API_KEY, $deviceKey)) {
    reply_json(['ok' => false, 'error' => 'API key tidak valid'], 401);
}
$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) {
    reply_json(['ok' => false, 'error' => 'JSON tidak valid'], 400);
}
$deviceId = trim((string)($data['device_id'] ?? ''));
$bootId = trim((string)($data['boot_id'] ?? ''));
if ($deviceId === '' || $bootId === '') {
    reply_json(['ok' => false, 'error' => 'device_id dan boot_id wajib diisi'], 422);
}
$numberOrNull = static function ($value): ?float {
    return is_numeric($value) ? (float)$value : null;
};
$emptyMl = $numberOrNull($data['empty_ml'] ?? null);
$distanceCm = $numberOrNull($data['distance_cm'] ?? null);
$remainingMl = $numberOrNull($data['remaining_ml'] ?? null);
$levelPct = isset($data['level_pct']) && is_numeric($data['level_pct']) ? max(0, min(100, (int)$data['level_pct'])) : null;
$handDetected = !empty($data['hand_detected']) ? 1 : 0;
$pumpOn = !empty($data['pump_on']) ? 1 : 0;
$usageCount = max(0, (int)($data['usage_count'] ?? 0));
$rssi = isset($data['rssi']) ? (int)$data['rssi'] : null;
$allowedStatuses = ['NORMAL', 'HAMPIR_PENUH', 'HAMPIR_HABIS', 'SENSOR_ERROR'];
$levelStatus = (string)($data['level_status'] ?? 'SENSOR_ERROR');
if (!in_array($levelStatus, $allowedStatuses, true)) $levelStatus = 'SENSOR_ERROR';
$eventSeq = max(0, (int)($data['event_seq'] ?? 0));
$eventSource = (string)($data['event_source'] ?? 'IR');
if ($eventSource !== 'IR') $eventSource = 'IR';

try {
    $pdo = db();
    $pdo->beginTransaction();

    $upsert = $pdo->prepare(
        'INSERT INTO sanitizer_devices
        (device_id, boot_id, last_seen, empty_ml, distance_cm, remaining_ml, level_pct, level_status, hand_detected, pump_on, usage_count, rssi)
        VALUES
        (:device_id, :boot_id, NOW(), :empty_ml, :distance_cm, :remaining_ml, :level_pct, :level_status, :hand_detected, :pump_on, :usage_count, :rssi)
        ON DUPLICATE KEY UPDATE boot_id=VALUES(boot_id), last_seen=NOW(), empty_ml=VALUES(empty_ml),
        distance_cm=VALUES(distance_cm), remaining_ml=VALUES(remaining_ml), level_pct=VALUES(level_pct),
        level_status=VALUES(level_status), hand_detected=VALUES(hand_detected), pump_on=VALUES(pump_on),
        usage_count=VALUES(usage_count), rssi=VALUES(rssi)'
    );
    $params = [
        ':device_id' => $deviceId, ':boot_id' => $bootId,
        ':empty_ml' => $emptyMl, ':distance_cm' => $distanceCm,
        ':remaining_ml' => $remainingMl, ':level_pct' => $levelPct,
        ':level_status' => $levelStatus, ':hand_detected' => $handDetected,
        ':pump_on' => $pumpOn, ':usage_count' => $usageCount, ':rssi' => $rssi,
    ];
    $upsert->execute($params);

    $history = $pdo->prepare(
        'INSERT INTO sanitizer_telemetry
        (device_id, boot_id, empty_ml, distance_cm, remaining_ml, level_pct, level_status, hand_detected, pump_on, usage_count, rssi)
        VALUES
        (:device_id, :boot_id, :empty_ml, :distance_cm, :remaining_ml, :level_pct, :level_status, :hand_detected, :pump_on, :usage_count, :rssi)'
    );
    $history->execute($params);

    if ($eventSeq > 0) {
        $event = $pdo->prepare(
            'INSERT IGNORE INTO sanitizer_usage_events (device_id, boot_id, event_seq, source)
             VALUES (:device_id, :boot_id, :event_seq, :source)'
        );
        $event->execute([
            ':device_id' => $deviceId, ':boot_id' => $bootId,
            ':event_seq' => $eventSeq, ':source' => $eventSource,
        ]);
    }

    $pdo->commit();
    reply_json(['ok' => true, 'acked_event_seq' => $eventSeq]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log('Smart Sanitizer API: ' . $e->getMessage());
    reply_json(['ok' => false, 'error' => 'Kesalahan server/database'], 500);
}
