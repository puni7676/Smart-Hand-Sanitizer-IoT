#include <WiFi.h>
#include <WiFiClient.h>
#include <HTTPClient.h>
#include <Wire.h>
#include <esp_system.h>
#include <driver/gpio.h>
#include <freertos/FreeRTOS.h>
#include <freertos/task.h>
#include <freertos/queue.h>
#include <math.h>
#include <stdlib.h>

// ========================================
// WIFI DAN XAMPP
// ========================================

const char* WIFI_SSID = "Xiaomi 17 Ultra";
const char* WIFI_PASSWORD = "september";

const char* XAMPP_URL =
  "http://10.163.52.1/Smart_Sanitizer_XAMPP/api/device.php";

const char* DEVICE_API_KEY =
  "SanitizerRahasia2026_KunciPerangkat01";

const char* DEVICE_ID = "ESP32_SANITIZER_01";

// ========================================
// PIN ESP32
// ========================================

constexpr int PIN_IR = 19;
constexpr int PIN_TRIG = 26;
constexpr int PIN_ECHO = 18;
constexpr int PIN_RELAY = 23;
constexpr int PIN_BUZZER = 25;
constexpr int PIN_SDA = 21;
constexpr int PIN_SCL = 22;

// ========================================
// PENGATURAN RELAY, IR DAN BUZZER
// ========================================

// true  = Active LOW
// false = Active HIGH

constexpr bool RELAY_ACTIVE_LOW = false;
constexpr bool IR_ACTIVE_LOW = true;
constexpr bool BUZZER_ACTIVE_LOW = false;

// Mode normal harus false.
// Adaptor pompa wajib dilepas jika true.

constexpr bool RELAY_TEST_MODE = false;

constexpr int RELAY_ACTIVE =
  RELAY_ACTIVE_LOW ? HIGH : LOW;

constexpr int RELAY_IDLE =
  RELAY_ACTIVE_LOW ? LOW : HIGH;

constexpr int IR_ACTIVE =
  IR_ACTIVE_LOW ? LOW : HIGH;

constexpr int BUZZER_ACTIVE =
  BUZZER_ACTIVE_LOW ? LOW : HIGH;

constexpr int BUZZER_IDLE =
  BUZZER_ACTIVE_LOW ? HIGH : LOW;

// ========================================
// KALIBRASI TANGKI
// ========================================

constexpr float TANK_CAPACITY_ML = 500.0f;

constexpr float DISTANCE_FULL_CM = 2.0f;
constexpr float DISTANCE_EMPTY_CM = 15.0f;

constexpr float NEAR_FULL_EMPTY_ML = 10.0f;
constexpr float NEAR_EMPTY_EMPTY_ML = 450.0f;
constexpr float PUMP_BLOCK_EMPTY_ML = 495.0f;

// Pengaman pompa saat ultrasonik error

constexpr bool BLOCK_PUMP_IF_SENSOR_ERROR = true;

// ========================================
// TIMER
// ========================================

constexpr unsigned long PUMP_DURATION_MS = 500;
constexpr unsigned long COOLDOWN_MS = 800;

constexpr unsigned long IR_DEBOUNCE_MS = 60;   
constexpr unsigned long IR_RELEASE_MS = 500;

constexpr unsigned long SENSOR_INTERVAL_MS = 2500;
constexpr unsigned long SAMPLE_INTERVAL_MS = 65;

constexpr unsigned long SEND_INTERVAL_MS = 3000;
constexpr unsigned long WIFI_RETRY_MS = 10000;

// ========================================
// STRUKTUR DATA
// ========================================

struct Telemetry {
  bool pumpOn;
  bool handPresent;
  bool levelValid;

  float distanceCm;
  float emptyMl;
  float remainingMl;

  int levelPct;

  const char* levelStatus;

  unsigned long usageCount;
  uint32_t pumpRevision;
};

struct UsageEvent {
  unsigned long seq;
  const char* source;
};

Telemetry snapshot();
bool syncXampp(const Telemetry& data);

Telemetry local = {
  false,
  false,
  false,
  0,
  0,
  0,
  0,
  "SENSOR_ERROR",
  0,
  0
};

Telemetry shared = local;

portMUX_TYPE stateMux =
  portMUX_INITIALIZER_UNLOCKED;

QueueHandle_t eventQueue = nullptr;

String bootId;

// ========================================
// VARIABEL SISTEM
// ========================================

unsigned long pumpStartAt = 0;
unsigned long pumpStopAt = 0;
unsigned long rawHandAt = 0;
unsigned long lastMeasureAt = 0;
unsigned long lastAlarmAt = 0;
unsigned long lastLcdAt = 0;
unsigned long lastDebugAt = 0;

bool lastRawHand = false;
bool handArmed = false;
bool everPumped = false;

// ========================================
// VARIABEL ULTRASONIK
// ========================================

float levelSamples[3];

uint8_t sampleAttempts = 0;
uint8_t sampleCount = 0;

bool measuring = false;

unsigned long lastSampleAt = 0;

// ========================================
// SHARED STATE UNTUK XAMPP
// ========================================

Telemetry snapshot() {

  portENTER_CRITICAL(&stateMux);

  Telemetry copy = shared;

  portEXIT_CRITICAL(&stateMux);

  return copy;
}

void shareState() {

  portENTER_CRITICAL(&stateMux);

  shared = local;

  portEXIT_CRITICAL(&stateMux);
}

// ========================================
// LCD I2C
// ========================================

uint8_t lcdAddress = 0;

constexpr uint8_t LCD_RS = 1;
constexpr uint8_t LCD_EN = 4;
constexpr uint8_t LCD_LIGHT = 8;

void expander(uint8_t value) {

  if (!lcdAddress) return;

  Wire.beginTransmission(lcdAddress);

  Wire.write(value | LCD_LIGHT);

  if (Wire.endTransmission() != 0) {
    lcdAddress = 0;
  }
}

void pulseLCD(uint8_t value) {

  expander(value | LCD_EN);
  delayMicroseconds(2);

  expander(value & ~LCD_EN);
  delayMicroseconds(55);
}

void byteLCD(uint8_t val, bool rs) {

  uint8_t mode = rs ? LCD_RS : 0;

  pulseLCD((val & 0xF0) | mode);

  pulseLCD(((val << 4) & 0xF0) | mode);
}

void cmdLCD(uint8_t cmd) {

  byteLCD(cmd, false);

  if (cmd <= 2) delay(2);
}

void textLCD(int row, String str) {

  if (!lcdAddress) return;

  cmdLCD(row == 0 ? 0x80 : 0xC0);

  while (str.length() < 16) {
    str += ' ';
  }

  for (int i = 0; i < 16; i++) {
    byteLCD((uint8_t)str[i], true);
  }
}

void initLCD() {

  Wire.begin(PIN_SDA, PIN_SCL);
  Wire.setTimeOut(20);

  const uint8_t addresses[] = {
    0x27,
    0x3F
  };

  for (uint8_t a : addresses) {

    Wire.beginTransmission(a);

    if (Wire.endTransmission() == 0) {

      lcdAddress = a;

      break;
    }
  }

  if (!lcdAddress) {

    Serial.println("[LCD] Tidak terdeteksi");

    return;
  }

  delay(50);

  pulseLCD(0x30);
  delay(5);

  pulseLCD(0x30);
  delayMicroseconds(200);

  pulseLCD(0x30);
  pulseLCD(0x20);

  cmdLCD(0x28);
  cmdLCD(0x08);
  cmdLCD(0x01);
  cmdLCD(0x06);
  cmdLCD(0x0C);

  textLCD(0, "SMART SANITIZER");
  textLCD(1, "Starting...");
}


void refreshLCD() {

  if (!lcdAddress || millis() - lastLcdAt < 250) {
    return;
  }

  lastLcdAt = millis();

  // PRIORITAS 1: TANGAN TERDETEKSI
  if (local.handPresent) {

    textLCD(0, "TANGAN TERDETEK");
    
    if (local.pumpOn) {
      textLCD(1, "POMPA MENYALA");
    } else {
      textLCD(1, "SENSOR IR AKTIF");
    }

    return;
  }

  // PRIORITAS 2: POMPA MENYALA
  if (local.pumpOn) {
    textLCD(0, "SMART SANITIZER");
    textLCD(1, "POMPA MENYALA");
    return;
  }

  // PRIORITAS 3: STATUS CAIRAN
  textLCD(0, "SMART SANITIZER");

  if (!local.levelValid) {
    textLCD(1, "SENSOR ERROR");
  }
  else if (local.emptyMl >= PUMP_BLOCK_EMPTY_ML) {
    textLCD(1, "CAIRAN HABIS!");
  }
  else if (local.emptyMl > NEAR_EMPTY_EMPTY_ML) {
    textLCD(1, "HAMPIR HABIS!");
  }
  else if (local.emptyMl <= NEAR_FULL_EMPTY_ML) {
    textLCD(1, "HAMPIR PENUH");
  }
  else {
    textLCD(1, String(local.remainingMl, 0) + " mL tersisa");
  }
}

// ========================================
// BUZZER NON-BLOCKING
// ========================================

uint8_t buzzerPhase = 0;
uint8_t pulsesLeft = 0;

unsigned long buzzerAt = 0;
unsigned long buzzerDuration = 0;

void beep(unsigned long ms, uint8_t pulses) {

  if (pulses == 0) return;

  pulsesLeft = pulses;

  buzzerDuration = ms;

  buzzerPhase = 1;

  buzzerAt = millis();

  digitalWrite(
    PIN_BUZZER,
    BUZZER_ACTIVE
  );
}

void updateBuzzer() {

  const unsigned long now = millis();

  if (
    buzzerPhase == 1 &&
    now - buzzerAt >= buzzerDuration
  ) {

    digitalWrite(
      PIN_BUZZER,
      BUZZER_IDLE
    );

    if (--pulsesLeft > 0) {

      buzzerPhase = 2;

      buzzerAt = now;

    } else {

      buzzerPhase = 0;
    }

  } else if (
    buzzerPhase == 2 &&
    now - buzzerAt >= 50
  ) {

    digitalWrite(
      PIN_BUZZER,
      BUZZER_ACTIVE
    );

    buzzerPhase = 1;

    buzzerAt = now;
  }
}

// ========================================
// ALARM CAIRAN
// ========================================

void lowLevelAlarm() {

  static int lastMode = -1;

  const unsigned long now = millis();

  int mode = 0;

  unsigned long interval = 2000;

  if (!local.levelValid) {

    mode = 3;
    interval = 10000;

  } else if (
    local.emptyMl >= PUMP_BLOCK_EMPTY_ML
  ) {

    mode = 2;
    interval = 1200;

  } else if (
    local.emptyMl > NEAR_EMPTY_EMPTY_ML
  ) {

    mode = 1;
    interval = 5000;
  }

  if (mode == 0) {

    lastMode = 0;

    return;
  }

  if (local.pumpOn || buzzerPhase != 0) return;

  if (
    mode != lastMode ||
    now - lastAlarmAt >= interval
  ) {

    lastMode = mode;

    lastAlarmAt = now;

    if (mode == 1) {

      beep(100, 5);

      Serial.println(
        "[ALARM] CAIRAN HAMPIR HABIS"
      );

    } else if (mode == 2) {

      beep(70, 10);

      Serial.println(
        "[ALARM] CAIRAN HABIS"
      );

    } else {

      beep(500, 1);

      Serial.println(
        "[ALARM] ULTRASONIK ERROR"
      );
    }
  }
}

// ========================================
// MEMERIKSA PENGAMAN POMPA
// ========================================

bool mayPump() {

  if (local.pumpOn) {

    Serial.println(
      "[STOP] Pompa masih aktif"
    );

    return false;
  }

  if (
    everPumped &&
    millis() - pumpStopAt < COOLDOWN_MS
  ) {

    Serial.println(
      "[STOP] Tunggu cooldown 1.5 detik"
    );

    return false;
  }

  if (
    BLOCK_PUMP_IF_SENSOR_ERROR &&
    !local.levelValid
  ) {

    Serial.println(
      "[STOP] Ultrasonik error"
    );

    return false;
  }

  if (
    local.levelValid &&
    local.emptyMl >= PUMP_BLOCK_EMPTY_ML
  ) {

    Serial.printf(
      "[STOP] Cairan dianggap habis | Jarak %.2f cm | Sisa %.2f mL\n",
      local.distanceCm,
      local.remainingMl
    );

    return false;
  }

  return true;
}

// ========================================
// MENYALAKAN POMPA
// ========================================

bool beginPump() {

  if (!local.handPresent) return false;

  if (digitalRead(PIN_IR) != IR_ACTIVE) {

    Serial.println(
      "[STOP] Tangan sudah dijauhkan"
    );

    return false;
  }

  if (!mayPump()) return false;

  // Batalkan pengukuran ultrasonik yang
  // belum selesai saat pompa mulai aktif.

  measuring = false;

  local.pumpOn = true;

  pumpStartAt = millis();

  digitalWrite(
    PIN_RELAY,
    RELAY_ACTIVE
  );

  // Bunyi satu kali jika pompa aktif

  beep(150, 1);

  ++local.pumpRevision;

  shareState();

  Serial.println(
    "[POMPA] ON IR"
  );

  Serial.printf(
    "[RELAY] GPIO23 = %s\n",
    RELAY_ACTIVE == HIGH ? "HIGH" : "LOW"
  );

  return true;
}

// ========================================
// MEMATIKAN POMPA OTOMATIS
// ========================================

void updatePump() {

  if (!local.pumpOn) {

    digitalWrite(
      PIN_RELAY,
      RELAY_IDLE
    );

    return;
  }

  if (
    millis() - pumpStartAt <
    PUMP_DURATION_MS
  ) {

    return;
  }

  // Matikan relay setelah 500 ms

  digitalWrite(
    PIN_RELAY,
    RELAY_IDLE
  );

  local.pumpOn = false;

  everPumped = true;

  pumpStopAt = millis();

  ++local.usageCount;

  ++local.pumpRevision;

  // Ukur kembali cairan setelah semprotan

  measuring = false;

  lastMeasureAt =
    millis() - SENSOR_INTERVAL_MS;

  UsageEvent event = {
    local.usageCount,
    "IR"
  };

  if (eventQueue) {

    if (
      xQueueSend(
        eventQueue,
        &event,
        0
      ) != pdTRUE
    ) {

      Serial.println(
        "[WARN] Antrean riwayat penuh"
      );
    }
  }

  shareState();

  Serial.printf(
    "[POMPA] OFF | Total: %lu\n",
    local.usageCount
  );

  Serial.printf(
    "[RELAY] GPIO23 = %s\n",
    RELAY_IDLE == HIGH ? "HIGH" : "LOW"
  );
}

// ========================================
// SENSOR IR OTOMATIS
// ========================================

void updateHand() {

  const bool raw =
    digitalRead(PIN_IR) == IR_ACTIVE;

  const unsigned long now = millis();

  // Mendeteksi perubahan sinyal IR

  if (raw != lastRawHand) {

    lastRawHand = raw;

    rawHandAt = now;
  }

  const unsigned long stableMs =
    now - rawHandAt;

  // ====================================
  // TIDAK ADA TANGAN
  // ====================================

  if (!raw) {

    if (
      stableMs >= IR_DEBOUNCE_MS &&
      local.handPresent
    ) {

      local.handPresent = false;

      shareState();

      Serial.println(
        "[IR] Tangan dijauhkan"
      );
    }

    if (
      stableMs >= IR_RELEASE_MS &&
      !local.pumpOn &&
      !handArmed
    ) {

      handArmed = true;

      Serial.println(
        "[IR] SIAP MENDETEKSI TANGAN"
      );
    }

    return;
  }

  // ====================================
  // TANGAN TERDETEKSI
  // ====================================

  if (stableMs < IR_DEBOUNCE_MS) return;

  // Satu tindakan setiap deteksi baru

  if (local.handPresent) return;

  local.handPresent = true;

  shareState();

  Serial.println(
    "[IR] TANGAN TERDETEKSI"
  );

  if (!handArmed) {

    beep(100, 2);

    Serial.println(
      "[STOP] Jauhkan tangan minimal 500 ms"
    );

    return;
  }

  handArmed = false;

  // Pompa hanya aktif jika pengaman aman

  if (beginPump()) {

    Serial.println(
      "[IR] SEMPROTAN AKTIF"
    );

  } else {

    // Tetap berbunyi meskipun pompa
    // diblokir oleh pengaman.

    beep(120, 2);

    Serial.println(
      "[IR] TERDETEKSI, TETAPI POMPA DIBLOKIR"
    );

    Serial.println(
      "[INFO] Periksa pesan STOP"
    );
  }
}

// ========================================
// MEMBACA ULTRASONIK
// ========================================

float readDistanceCm() {

  digitalWrite(PIN_TRIG, LOW);
  delayMicroseconds(2);

  digitalWrite(PIN_TRIG, HIGH);
  delayMicroseconds(10);

  digitalWrite(PIN_TRIG, LOW);

  const unsigned long duration =
    pulseIn(PIN_ECHO, HIGH, 25000UL);

  if (!duration) {

    Serial.println(
      "[LEVEL] ECHO TIMEOUT"
    );

    return NAN;
  }

  const float cm =
    duration * 0.0343f / 2.0f;

  if (cm < 1.8f || cm > 60.0f) {

    Serial.printf(
      "[LEVEL] Jarak tidak valid: %.2f cm\n",
      cm
    );

    return NAN;
  }

  return cm;
}

// ========================================
// MENGHITUNG LEVEL CAIRAN
// ========================================

void finishLevelMeasurement() {

  measuring = false;

  if (
    sampleCount < 2 ||
    DISTANCE_EMPTY_CM <= DISTANCE_FULL_CM
  ) {

    local.levelValid = false;

    local.levelStatus = "SENSOR_ERROR";

    Serial.printf(
      "[LEVEL] SENSOR ERROR | Valid %u/3\n",
      sampleCount
    );

    shareState();

    return;
  }

  // Urutkan sampel

  for (int i = 0; i < sampleCount - 1; i++) {

    for (int j = i + 1; j < sampleCount; j++) {

      if (levelSamples[j] < levelSamples[i]) {

        float temp = levelSamples[i];

        levelSamples[i] = levelSamples[j];

        levelSamples[j] = temp;
      }
    }
  }

  // Median jika 3 sampel valid.
  // Jarak terbesar jika 2 sampel valid.

  const float cm = levelSamples[1];

  local.distanceCm = cm;

  const float clipped = constrain(
    cm,
    DISTANCE_FULL_CM,
    DISTANCE_EMPTY_CM
  );

  local.emptyMl = constrain(

    (clipped - DISTANCE_FULL_CM) /
    (DISTANCE_EMPTY_CM - DISTANCE_FULL_CM) *
    TANK_CAPACITY_ML,

    0.0f,
    TANK_CAPACITY_ML
  );

  local.remainingMl =
    TANK_CAPACITY_ML - local.emptyMl;

  local.levelPct = (int)roundf(
    local.remainingMl /
    TANK_CAPACITY_ML * 100.0f
  );

  // Status sesuai API PHP

  if (
    local.emptyMl > NEAR_EMPTY_EMPTY_ML
  ) {

    local.levelStatus = "HAMPIR_HABIS";

  } else if (
    local.emptyMl <= NEAR_FULL_EMPTY_ML
  ) {

    local.levelStatus = "HAMPIR_PENUH";

  } else {

    local.levelStatus = "NORMAL";
  }

  local.levelValid = true;

  Serial.printf(
    "[LEVEL] Jarak: %.2f cm | Sisa: %.2f mL | Level: %d%%\n",
    local.distanceCm,
    local.remainingMl,
    local.levelPct
  );

  shareState();
}

// ========================================
// PENGUKURAN ULTRASONIK BERTAHAP
// ========================================

void updateLevel() {

  if (local.pumpOn) return;

  const unsigned long now = millis();

  if (!measuring) {

    if (
      now - lastMeasureAt <
      SENSOR_INTERVAL_MS
    ) return;

    lastMeasureAt = now;

    measuring = true;

    sampleAttempts = 0;

    sampleCount = 0;

    lastSampleAt =
      now - SAMPLE_INTERVAL_MS;
  }

  if (
    now - lastSampleAt <
    SAMPLE_INTERVAL_MS
  ) return;

  lastSampleAt = now;

  const float cm = readDistanceCm();

  if (isfinite(cm)) {

    levelSamples[sampleCount++] = cm;
  }

  sampleAttempts++;

  if (sampleAttempts >= 3) {

    finishLevelMeasurement();
  }
}

// ========================================
// DEBUG SENSOR IR DAN RELAY
// ========================================

void debugSensors() {

  if (local.pumpOn) return;

  if (millis() - lastDebugAt < 2000) return;

  lastDebugAt = millis();

  Serial.printf(

    "[DEBUG] IR=%s | Tangan=%s | Siap=%s | Relay GPIO23=%s | Level=%s\n",

    digitalRead(PIN_IR) == HIGH
      ? "HIGH" : "LOW",

    local.handPresent
      ? "YA" : "TIDAK",

    handArmed
      ? "YA" : "TIDAK",

    digitalRead(PIN_RELAY) == HIGH
      ? "HIGH" : "LOW",

    local.levelValid
      ? "VALID" : "ERROR"
  );
}

// ========================================
// HELPER JSON
// ========================================

String numberOrNull(float value, bool valid) {

  return valid
    ? String(value, 2)
    : "null";
}

unsigned long jsonUnsigned(
  const String& s,
  const char* key
) {

  const String pattern =
    String('"') + key + "\":";

  const int start =
    s.indexOf(pattern);

  if (start < 0) return 0;

  return strtoul(
    s.c_str() + start + pattern.length(),
    nullptr,
    10
  );
}

// ========================================
// MENGIRIM DATA KE XAMPP
// ========================================

bool syncXampp(const Telemetry& data) {

  if (WiFi.status() != WL_CONNECTED) {
    return false;
  }

  UsageEvent event = {
    0,
    "NONE"
  };

  const bool hasEvent =

    eventQueue &&
    xQueuePeek(
      eventQueue,
      &event,
      0
    ) == pdTRUE;

  WiFiClient client;

  HTTPClient http;

  http.setConnectTimeout(1500);

  http.setTimeout(5000);

  if (!http.begin(client, XAMPP_URL)) {

    Serial.println(
      "[XAMPP] URL tidak dapat dibuka"
    );

    return false;
  }

  http.addHeader(
    "Content-Type",
    "application/json"
  );

  http.addHeader(
    "X-Device-Key",
    DEVICE_API_KEY
  );

  String payload = "{";

  payload +=
    "\"device_id\":\"" +
    String(DEVICE_ID) + "\",";

  payload +=
    "\"boot_id\":\"" +
    bootId + "\",";

  payload +=
    "\"empty_ml\":" +
    numberOrNull(
      data.emptyMl,
      data.levelValid
    ) + ",";

  payload +=
    "\"distance_cm\":" +
    numberOrNull(
      data.distanceCm,
      data.levelValid
    ) + ",";

  payload +=
    "\"remaining_ml\":" +
    numberOrNull(
      data.remainingMl,
      data.levelValid
    ) + ",";

  payload +=
    "\"level_pct\":" +
    (
      data.levelValid
        ? String(data.levelPct)
        : "null"
    ) + ",";

  payload +=
    "\"level_status\":\"" +
    String(data.levelStatus) + "\",";

  payload +=
    "\"hand_detected\":" +
    String(data.handPresent ? 1 : 0) + ",";

  payload +=
    "\"pump_on\":" +
    String(data.pumpOn ? 1 : 0) + ",";

  payload +=
    "\"usage_count\":" +
    String(data.usageCount) + ",";

  payload +=
    "\"rssi\":" +
    String(WiFi.RSSI()) + ",";

  payload +=
    "\"event_seq\":" +
    String(hasEvent ? event.seq : 0) + ",";

  payload +=
    "\"event_source\":\"" +
    String(hasEvent ? event.source : "NONE") +
    "\"}";

  const int status =
    http.POST(payload);

  if (status != 200) {

    Serial.printf(
      "[XAMPP] HTTP gagal: %d\n",
      status
    );

    if (status > 0) {

      String body = http.getString();

      if (body.length() > 500) {

        body = body.substring(0, 500);
      }

      Serial.println(
        "[XAMPP] Respons: " + body
      );

    } else {

      Serial.println(
        HTTPClient::errorToString(status)
      );
    }

    http.end();

    return false;
  }

  const String response =
    http.getString();

  http.end();

  if (
    response.indexOf("\"ok\":true") < 0
  ) {

    Serial.println(
      "[XAMPP] API menolak: " + response
    );

    return false;
  }

  Serial.printf(

    "[XAMPP] Berhasil | Pompa: %s | Total: %lu\n",

    data.pumpOn ? "ON" : "OFF",

    data.usageCount
  );

  const unsigned long acked =
    jsonUnsigned(
      response,
      "acked_event_seq"
    );

  if (
    hasEvent &&
    acked == event.seq
  ) {

    UsageEvent removed;

    xQueueReceive(
      eventQueue,
      &removed,
      0
    );
  }

  return true;
}

// ========================================
// TASK WIFI DAN HTTP TERPISAH
// ========================================

void httpTask(void*) {

  WiFi.mode(WIFI_STA);
  WiFi.setSleep(false);

  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);

  unsigned long lastWifiTryAt = millis();
  unsigned long lastWifiLog = 0;
  unsigned long lastSend = 0;
  unsigned long lastAttempt = millis() - 3000UL;

  uint32_t sentRevision = 0;

  bool sentOnce = false;
  bool lastFailed = false;
  bool wasConnected = false;
  bool tcpChecked = false;

  while (true) {

    unsigned long now = millis();

    if (WiFi.status() == WL_CONNECTED) {

      if (!wasConnected) {

        wasConnected = true;
        tcpChecked = false;

        Serial.println();
        Serial.println("========== WIFI CONNECTED ==========");

        Serial.print("[WIFI] IP ESP32: ");
        Serial.println(WiFi.localIP());

        Serial.print("[WIFI] Gateway: ");
        Serial.println(WiFi.gatewayIP());

        Serial.print("[WIFI] Subnet: ");
        Serial.println(WiFi.subnetMask());

        Serial.print("[WIFI] RSSI: ");
        Serial.println(WiFi.RSSI());

        Serial.println("====================================");
      }

      // Tes koneksi langsung ke Apache laptop
      if (!tcpChecked) {

        WiFiClient probe;
        IPAddress serverIP(10, 163, 52, 1);

        Serial.println("[TCP] Menguji koneksi ke laptop...");

        if (probe.connect(serverIP, 80)) {

          Serial.println("[TCP] BERHASIL: Port 80 terbuka");

        } else {

          Serial.println("[TCP] GAGAL: Laptop tidak dapat dijangkau");
        }

        probe.stop();
        tcpChecked = true;
      }

      Telemetry data = snapshot();

      bool eventPending =
        eventQueue &&
        uxQueueMessagesWaiting(eventQueue) > 0;

      bool changed =
        data.pumpRevision != sentRevision;

      bool due =
        !sentOnce ||
        changed ||
        eventPending ||
        now - lastSend >= SEND_INTERVAL_MS;

      if (
        due &&
        now - lastAttempt >=
        (lastFailed ? 3000UL : 500UL)
      ) {

        Serial.println("[XAMPP] Mengirim data...");

        bool success = syncXampp(data);

        lastAttempt = millis();
        lastFailed = !success;

        if (success) {

          sentOnce = true;
          lastSend = lastAttempt;
          sentRevision = data.pumpRevision;
        }
      }

    } else {

      if (wasConnected) {
        Serial.println("[WIFI] Koneksi terputus!");
      }

      wasConnected = false;
      tcpChecked = false;

      if (now - lastWifiLog >= 3000) {

        lastWifiLog = now;

        Serial.printf(
          "[WIFI] Belum terhubung | Status: %d\n",
          WiFi.status()
        );
      }

      if (now - lastWifiTryAt >= WIFI_RETRY_MS) {

        lastWifiTryAt = now;

        Serial.println("[WIFI] Mencoba koneksi ulang...");

        WiFi.reconnect();
      }
    }

    vTaskDelay(pdMS_TO_TICKS(100));
  }
}

// ========================================
// TES POLARITAS RELAY
// ADAPTOR POMPA WAJIB DILEPAS
// ========================================

void relayTestLoop() {

  static unsigned long lastChange = 0;

  static bool outputHigh = false;

  static bool first = true;

  if (
    first ||
    millis() - lastChange >= 3000
  ) {

    first = false;

    lastChange = millis();

    outputHigh = !outputHigh;

    digitalWrite(
      PIN_RELAY,
      outputHigh ? HIGH : LOW
    );

    Serial.printf(
      "[TES RELAY] GPIO23 = %s\n",
      outputHigh ? "HIGH" : "LOW"
    );
  }
}

// ========================================
// SETUP
// ========================================

void setup() {

  // Siapkan level output relay sedini mungkin

  gpio_set_level(
    (gpio_num_t)PIN_RELAY,
    RELAY_IDLE
  );

  pinMode(PIN_RELAY, OUTPUT);

  digitalWrite(
    PIN_RELAY,
    RELAY_IDLE
  );

  // Pengaturan buzzer

  pinMode(PIN_BUZZER, OUTPUT);

  digitalWrite(
    PIN_BUZZER,
    BUZZER_IDLE
  );

  // Pengaturan sensor

  pinMode(PIN_IR, INPUT_PULLUP);

  pinMode(PIN_TRIG, OUTPUT);

  pinMode(PIN_ECHO, INPUT);

  digitalWrite(PIN_TRIG, LOW);

  Serial.begin(115200);

  delay(300);

  Serial.println();

  Serial.println(
    "===================================="
  );

  Serial.println(
    "SMART HAND SANITIZER ESP32"
  );

  Serial.println(
    "XAMPP + PHP + MYSQL"
  );

  Serial.println(
    "===================================="
  );

  // TES BUZZER SAAT STARTUP

  Serial.println(
    "[TES] Buzzer GPIO25"
  );

  digitalWrite(
    PIN_BUZZER,
    BUZZER_ACTIVE
  );

  delay(200);

  digitalWrite(
    PIN_BUZZER,
    BUZZER_IDLE
  );

  Serial.println(
    "[TES] Buzzer selesai"
  );

  Serial.printf(
    "[RELAY] Active=%s | Idle=%s\n",
    RELAY_ACTIVE_LOW ? "LOW" : "HIGH",
    RELAY_ACTIVE_LOW ? "HIGH" : "LOW"
  );

  if (RELAY_TEST_MODE) {

    Serial.println(
      "[TES RELAY] Adaptor pompa wajib dilepas"
    );

    return;
  }

  eventQueue = xQueueCreate(
    32,
    sizeof(UsageEvent)
  );

  if (!eventQueue) {

    Serial.println(
      "[WARN] Antrean riwayat gagal dibuat"
    );
  }

  bootId =

    String((uint32_t)esp_random(), HEX) +

    "_" +

    String((uint32_t)esp_random(), HEX);

  initLCD();

  // Pengaturan awal sensor IR

  lastRawHand =
    digitalRead(PIN_IR) == IR_ACTIVE;

  local.handPresent = lastRawHand;

  rawHandAt = millis();

  handArmed = false;

  Serial.printf(
    "[IR] Sinyal awal GPIO19 = %s\n",
    digitalRead(PIN_IR) == HIGH
      ? "HIGH" : "LOW"
  );

  Serial.println(
    "[IR] Jauhkan tangan agar sistem siap"
  );

  // Mulai pengukuran cairan

  lastMeasureAt =
    millis() - SENSOR_INTERVAL_MS;

  shareState();

  // WiFi dan HTTP berjalan terpisah

  if (

    xTaskCreate(
      httpTask,
      "xampp_http",
      8192,
      nullptr,
      1,
      nullptr
    ) != pdPASS

  ) {

    Serial.println(
      "[WARN] Task HTTP gagal dibuat"
    );
  }

  Serial.println(
    "[SYSTEM] Kontrol lokal aktif"
  );
}


// ========================================
// LOOP UTAMA
// ========================================

void loop() {

  if (RELAY_TEST_MODE) {
    relayTestLoop();
    delay(10);
    return;
  }

  // 1. Periksa timer pompa
  updatePump();

  // 2. Perbarui buzzer
  updateBuzzer();

  // 3. Prioritas membaca sensor IR
  updateHand();

  // 4. Periksa kembali timer pompa
  updatePump();

  // 5. Ultrasonik dan alarm hanya saat pompa mati
  if (!local.pumpOn) {
    updateLevel();
    lowLevelAlarm();
  }

  // 6. LCD selalu diperbarui
  refreshLCD();

  // 7. Debug sensor selalu berjalan
  debugSensors();

  delay(1);
}