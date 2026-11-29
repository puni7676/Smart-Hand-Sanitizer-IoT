// TEST LCD I2C 16x2 menggunakan PCF8574 secara langsung.
// SDA GPIO21, SCL GPIO22. Mencoba alamat 0x27 dan 0x3F.
#include <Wire.h>
constexpr int PIN_SDA = 21;
constexpr int PIN_SCL = 22;
uint8_t lcdAddress = 0;
constexpr uint8_t LCD_RS = 1, LCD_EN = 4, LCD_LIGHT = 8;

void expander(uint8_t value) {
  if (!lcdAddress) return;
  Wire.beginTransmission(lcdAddress);
  Wire.write(value | LCD_LIGHT);
  Wire.endTransmission();
}
void pulseLCD(uint8_t value) {
  expander(value | LCD_EN); delayMicroseconds(2);
  expander(value & ~LCD_EN); delayMicroseconds(55);
}
void byteLCD(uint8_t value, bool rs) {
  uint8_t mode = rs ? LCD_RS : 0;
  pulseLCD((value & 0xF0) | mode);
  pulseLCD(((value << 4) & 0xF0) | mode);
}
void cmdLCD(uint8_t command) {
  byteLCD(command, false);
  if (command <= 2) delay(2);
}
void printLCD(uint8_t row, const char* text) {
  cmdLCD(row == 0 ? 0x80 : 0xC0);
  for (int i = 0; i < 16; i++) {
    char c = text[i];
    if (c == '\0') { for (; i < 16; i++) byteLCD(' ', true); break; }
    byteLCD((uint8_t)c, true);
  }
}
void setup() {
  Serial.begin(115200);
  Wire.begin(PIN_SDA, PIN_SCL);
  Serial.println("\n=== TEST LCD I2C 16x2 ===");
  const uint8_t addresses[] = {0x27, 0x3F};
  for (uint8_t a : addresses) {
    Wire.beginTransmission(a);
    if (Wire.endTransmission() == 0) { lcdAddress = a; break; }
  }
  if (!lcdAddress) {
    Serial.println("[LCD TEST] LCD tidak ditemukan pada 0x27 atau 0x3F.");
    Serial.println("Periksa VCC, GND, SDA GPIO21, SCL GPIO22.");
    return;
  }
  Serial.printf("[LCD TEST] LCD ditemukan pada alamat 0x%02X\n", lcdAddress);
  delay(50);
  pulseLCD(0x30); delay(5); pulseLCD(0x30); delayMicroseconds(200);
  pulseLCD(0x30); pulseLCD(0x20);
  cmdLCD(0x28); cmdLCD(0x08); cmdLCD(0x01); cmdLCD(0x06); cmdLCD(0x0C);
  printLCD(0, "SMART SANITIZER");
  printLCD(1, "LCD BERHASIL");
  Serial.println("[LCD TEST] Teks uji dikirim ke LCD.");
}
void loop() { if (!lcdAddress) delay(1000); }
