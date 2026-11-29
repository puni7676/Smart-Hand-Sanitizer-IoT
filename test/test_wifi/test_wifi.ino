// TEST WIFI ESP32. SSID/password dimasukkan lewat Serial Monitor,
// tidak disimpan di source code.
#include <WiFi.h>
String readLine(const char* prompt) {
  Serial.println(prompt);
  while (!Serial.available()) delay(10);
  String s = Serial.readStringUntil('\n');
  s.trim();
  return s;
}
void setup() {
  Serial.begin(115200);
  Serial.setTimeout(30000);
  delay(500);
  Serial.println("\n=== TEST WIFI ESP32 ===");
  Serial.println("Serial Monitor: Line ending = Newline.");
  String ssid = readLine("Masukkan nama Wi-Fi (SSID), lalu Enter:");
  String password = readLine("Masukkan password Wi-Fi, lalu Enter:");
  WiFi.mode(WIFI_STA);
  WiFi.begin(ssid.c_str(), password.c_str());
  Serial.print("[WIFI TEST] Menghubungkan");
  unsigned long started = millis();
  while (WiFi.status() != WL_CONNECTED && millis() - started < 25000) {
    delay(500); Serial.print(".");
  }
  Serial.println();
  if (WiFi.status() == WL_CONNECTED) {
    Serial.println("[WIFI TEST] BERHASIL");
    Serial.print("[WIFI TEST] IP ESP32: "); Serial.println(WiFi.localIP());
    Serial.print("[WIFI TEST] Gateway: "); Serial.println(WiFi.gatewayIP());
    Serial.print("[WIFI TEST] Subnet: "); Serial.println(WiFi.subnetMask());
    Serial.print("[WIFI TEST] RSSI: "); Serial.println(WiFi.RSSI());
  } else {
    Serial.println("[WIFI TEST] GAGAL. Periksa SSID, password, dan jaringan 2.4 GHz.");
  }
  password = ""; ssid = "";
}
void loop() {
  if (WiFi.status() == WL_CONNECTED)
    Serial.printf("[WIFI TEST] Masih terhubung | IP=%s | RSSI=%d dBm\n",
      WiFi.localIP().toString().c_str(), WiFi.RSSI());
  else
    Serial.println("[WIFI TEST] Koneksi terputus.");
  delay(5000);
}
