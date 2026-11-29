// TEST POMPA DC melalui relay GPIO23 aktif-LOW.
// Ketik p untuk pulsa pompa 500 ms; x untuk stop.
// Gunakan catu daya pompa terpisah dan pastikan pompa terisi cairan.
constexpr int PIN_RELAY = 23;
constexpr bool RELAY_ACTIVE_LOW = true;
constexpr unsigned long PUMP_TEST_DURATION_MS = 500;
bool pumpRunning = false;
unsigned long pumpStartedAt = 0;

void pumpOff() {
  digitalWrite(PIN_RELAY, RELAY_ACTIVE_LOW ? HIGH : LOW);
  pumpRunning = false;
  Serial.println("[PUMP TEST] POMPA OFF");
}
void pumpOn() {
  if (pumpRunning) { Serial.println("[PUMP TEST] Pompa sedang berjalan."); return; }
  digitalWrite(PIN_RELAY, RELAY_ACTIVE_LOW ? LOW : HIGH);
  pumpRunning = true;
  pumpStartedAt = millis();
  Serial.println("[PUMP TEST] POMPA ON");
}
void setup() {
  digitalWrite(PIN_RELAY, RELAY_ACTIVE_LOW ? HIGH : LOW);
  pinMode(PIN_RELAY, OUTPUT);
  pumpOff();
  Serial.begin(115200);
  Serial.println("\n=== TEST POMPA DC ===");
  Serial.println("Jangan memberi daya pompa dari pin ESP32.");
  Serial.println("Pastikan pompa terisi cairan; jangan jalankan kering.");
  Serial.println("Ketik p + Enter = pulsa pompa 500 ms; x + Enter = STOP.");
}
void loop() {
  if (Serial.available()) {
    char c = Serial.read();
    if (c == 'p' || c == 'P') pumpOn();
    if (c == 'x' || c == 'X') pumpOff();
  }
  if (pumpRunning && millis() - pumpStartedAt >= PUMP_TEST_DURATION_MS) pumpOff();
}
