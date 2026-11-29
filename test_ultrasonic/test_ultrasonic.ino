// TEST HC-SR04 – TRIG GPIO26, ECHO GPIO18.
// ECHO harus diturunkan dari 5 V ke sekitar 3.3 V dengan pembagi tegangan.
#include <math.h>
constexpr int PIN_TRIG = 26;
constexpr int PIN_ECHO = 18;
constexpr float TANK_CAPACITY_ML = 500.0f;
constexpr float DISTANCE_FULL_CM = 2.0f;
constexpr float DISTANCE_EMPTY_CM = 15.0f;
unsigned long lastRead = 0;

float readDistanceCm() {
  digitalWrite(PIN_TRIG, LOW); delayMicroseconds(2);
  digitalWrite(PIN_TRIG, HIGH); delayMicroseconds(10);
  digitalWrite(PIN_TRIG, LOW);
  unsigned long duration = pulseIn(PIN_ECHO, HIGH, 25000UL);
  if (!duration) return NAN;
  float cm = duration * 0.0343f / 2.0f;
  if (cm < 1.8f || cm > 60.0f) return NAN;
  return cm;
}

void setup() {
  Serial.begin(115200);
  pinMode(PIN_TRIG, OUTPUT);
  pinMode(PIN_ECHO, INPUT);
  digitalWrite(PIN_TRIG, LOW);
  Serial.println("\n=== TEST HC-SR04 ===");
  Serial.println("TRIG=GPIO26 | ECHO=GPIO18 | Pastikan ECHO 3.3V.");
}

void loop() {
  if (millis() - lastRead < 1000) return;
  lastRead = millis();
  float samples[3]; int count = 0;
  for (int i = 0; i < 3; i++) {
    float cm = readDistanceCm();
    if (isfinite(cm)) samples[count++] = cm;
    delay(70);
  }
  if (count < 2) {
    Serial.printf("[ULTRASONIC TEST] TIMEOUT / GAGAL | Sampel valid: %d/3\n", count);
    return;
  }
  for (int i = 0; i < count - 1; i++)
    for (int j = i + 1; j < count; j++)
      if (samples[j] < samples[i]) { float t=samples[i]; samples[i]=samples[j]; samples[j]=t; }

  float cm = samples[count / 2];
  float clipped = constrain(cm, DISTANCE_FULL_CM, DISTANCE_EMPTY_CM);
  float emptyMl = (clipped - DISTANCE_FULL_CM) /
                  (DISTANCE_EMPTY_CM - DISTANCE_FULL_CM) * TANK_CAPACITY_ML;
  emptyMl = constrain(emptyMl, 0.0f, TANK_CAPACITY_ML);
  float remainingMl = TANK_CAPACITY_ML - emptyMl;
  int levelPct = (int)roundf(remainingMl / TANK_CAPACITY_ML * 100.0f);
  Serial.printf("[ULTRASONIC TEST] Jarak: %.2f cm | Perkiraan sisa: %.2f mL | Level: %d%% | Sampel: %d/3\n",
                cm, remainingMl, levelPct, count);
}
