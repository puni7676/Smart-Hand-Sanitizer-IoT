// TEST BUZZER GPIO25. Asumsi buzzer aktif-HIGH.
constexpr int PIN_BUZZER = 25;
constexpr bool BUZZER_ACTIVE_HIGH = true;
void buzzerOn() { digitalWrite(PIN_BUZZER, BUZZER_ACTIVE_HIGH ? HIGH : LOW); }
void buzzerOff() { digitalWrite(PIN_BUZZER, BUZZER_ACTIVE_HIGH ? LOW : HIGH); }

void setup() {
  digitalWrite(PIN_BUZZER, BUZZER_ACTIVE_HIGH ? LOW : HIGH);
  pinMode(PIN_BUZZER, OUTPUT);
  buzzerOff();
  Serial.begin(115200);
  Serial.println("\n=== TEST BUZZER GPIO25 ===");
  for (int i = 1; i <= 3; i++) {
    Serial.printf("[BUZZER TEST] Bunyi ke-%d\n", i);
    buzzerOn(); delay(180); buzzerOff(); delay(250);
  }
  Serial.println("[BUZZER TEST] Selesai. Pastikan terdengar 3 bunyi pendek.");
}
void loop() { buzzerOff(); delay(1000); }
