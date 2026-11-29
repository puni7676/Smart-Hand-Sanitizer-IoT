// TEST RELAY GPIO23. Asumsi aktif-LOW berdasarkan log proyek.
// Lepaskan adaptor/daya pompa saat pengujian relay ini.
constexpr int PIN_RELAY = 23;
constexpr bool RELAY_ACTIVE_LOW = true;

void relayOff() {
  digitalWrite(PIN_RELAY, RELAY_ACTIVE_LOW ? HIGH : LOW);
  Serial.println("[RELAY TEST] OFF");
}
void relayOn() {
  digitalWrite(PIN_RELAY, RELAY_ACTIVE_LOW ? LOW : HIGH);
  Serial.println("[RELAY TEST] ON");
}
void setup() {
  digitalWrite(PIN_RELAY, RELAY_ACTIVE_LOW ? HIGH : LOW);
  pinMode(PIN_RELAY, OUTPUT);
  relayOff();
  Serial.begin(115200);
  Serial.println("\n=== TEST RELAY GPIO23 ===");
  Serial.println("Adaptor pompa HARUS dilepas.");
  Serial.println("Ketik 1 + Enter = relay ON; 0 + Enter = relay OFF.");
}
void loop() {
  if (!Serial.available()) return;
  char c = Serial.read();
  if (c == '1') relayOn();
  if (c == '0') relayOff();
}
