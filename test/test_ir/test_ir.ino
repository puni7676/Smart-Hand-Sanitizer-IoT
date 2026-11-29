// TEST SENSOR IR – GPIO19. Asumsi aktif-LOW berdasarkan log proyek.
constexpr int PIN_IR = 19;
constexpr bool IR_ACTIVE_LOW = true;
bool lastDetected = false;
unsigned long lastPrint = 0;

void setup() {
  Serial.begin(115200);
  pinMode(PIN_IR, INPUT_PULLUP);
  delay(300);
  int raw = digitalRead(PIN_IR);
  lastDetected = IR_ACTIVE_LOW ? (raw == LOW) : (raw == HIGH);
  Serial.println("\n=== TEST SENSOR IR ===");
  Serial.println("Dekatkan dan jauhkan tangan dari sensor.");
}

void loop() {
  int raw = digitalRead(PIN_IR);
  bool detected = IR_ACTIVE_LOW ? (raw == LOW) : (raw == HIGH);
  if (detected != lastDetected || millis() - lastPrint >= 500) {
    Serial.printf("[IR TEST] GPIO19=%s | %s\n",
      raw == HIGH ? "HIGH" : "LOW",
      detected ? "TANGAN TERDETEKSI" : "TIDAK TERDETEKSI");
    lastDetected = detected;
    lastPrint = millis();
  }
  delay(20);
}
