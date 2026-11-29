// TEST PHP API XAMPP. URL dan API key dimasukkan melalui Serial Monitor.
// Tidak menulis password Wi-Fi atau API key di source code.
#include <WiFi.h>
#include <HTTPClient.h>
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
  Serial.println("\n=== TEST PHP API XAMPP ===");
  Serial.println("Serial Monitor: Line ending = Newline.");
  String ssid = readLine("SSID Wi-Fi:");
  String password = readLine("Password Wi-Fi:");
  String apiUrl = readLine("URL lengkap PHP API:");
  String apiKey = readLine("Device API key:");

  WiFi.mode(WIFI_STA);
  WiFi.begin(ssid.c_str(), password.c_str());
  Serial.print("[WIFI TEST] Menghubungkan");
  unsigned long started = millis();
  while (WiFi.status() != WL_CONNECTED && millis() - started < 25000) {
    delay(500); Serial.print(".");
  }
  Serial.println();
  if (WiFi.status() != WL_CONNECTED) {
    Serial.println("[API TEST] GAGAL: Wi-Fi tidak terhubung.");
    password = ""; apiKey = ""; return;
  }
  Serial.print("[WIFI TEST] IP ESP32: "); Serial.println(WiFi.localIP());

  HTTPClient http;
  http.setConnectTimeout(5000);
  http.setTimeout(8000);
  if (!http.begin(apiUrl)) {
    Serial.println("[API TEST] GAGAL: URL tidak dapat dibuka.");
    password = ""; apiKey = ""; return;
  }
  http.addHeader("Content-Type", "application/json");
  http.addHeader("X-Device-Key", apiKey);

  String payload = "{";
  payload += "\"device_id\":\"ESP32_SANITIZER_01\",";
  payload += "\"boot_id\":\"TEST_API_ESP32\",";
  payload += "\"empty_ml\":150.00,";
  payload += "\"distance_cm\":5.90,";
  payload += "\"remaining_ml\":350.00,";
  payload += "\"level_pct\":70,";
  payload += "\"level_status\":\"NORMAL\",";
  payload += "\"hand_detected\":0,";
  payload += "\"pump_on\":0,";
  payload += "\"usage_count\":0,";
  payload += "\"rssi\":" + String(WiFi.RSSI()) + ",";
  payload += "\"event_seq\":0,";
  payload += "\"event_source\":\"TEST\"";
  payload += "}";

  Serial.println("[API TEST] Mengirim POST ke PHP API...");
  int status = http.POST(payload);
  Serial.printf("[API TEST] HTTP status: %d\n", status);
  if (status > 0) {
    String response = http.getString();
    Serial.println("[API TEST] Respons server:");
    Serial.println(response);
    if (status == 200 && response.indexOf("\"ok\":true") >= 0)
      Serial.println("[API TEST] BERHASIL: API mengonfirmasi data diterima.");
    else
      Serial.println("[API TEST] Server merespons, periksa respons/API key/payload.");
  } else {
    Serial.print("[API TEST] Koneksi gagal: ");
    Serial.println(HTTPClient::errorToString(status));
  }
  http.end();
  password = ""; apiKey = ""; ssid = "";
}
void loop() { delay(1000); }
