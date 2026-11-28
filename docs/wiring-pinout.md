# Pemetaan Pin dan Catatan Wiring

## Pemetaan pin ESP32

| Komponen | Sambungan |
|---|---|
| Sensor IR VCC | 3V3 ESP32 |
| Sensor IR GND | GND ESP32 / jalur GND breadboard |
| Sensor IR OUT | GPIO 19 |
| HC-SR04 VCC | 5V/VIN sesuai modul |
| HC-SR04 GND | GND |
| HC-SR04 TRIG | GPIO 26 |
| HC-SR04 ECHO | GPIO 18 melalui pembagi tegangan |
| Relay IN | GPIO 23 |
| Relay GND | GND |
| Relay VCC | Catu sesuai spesifikasi modul relay |
| Buzzer (+) | GPIO 25 (pastikan tipe buzzer sesuai kemampuan GPIO; gunakan driver transistor bila diperlukan) |
| Buzzer (-) | GND |
| LCD SDA | GPIO 21 |
| LCD SCL | GPIO 22 |
| LCD GND | GND |
| LCD VCC | Catu sesuai modul LCD/backpack I2C |

## Catatan penting

1. Pin GPIO19 adalah sinyal OUT sensor IR, bukan GND.
2. Semua GND rangkaian logika harus memiliki referensi ground yang sama.
3. ECHO HC-SR04 umumnya menghasilkan sinyal 5 V. Turunkan menjadi maksimal 3,3 V sebelum GPIO18 dengan pembagi tegangan yang benar.
4. Pastikan tegangan pull-up SDA/SCL LCD tidak melebihi batas GPIO ESP32. Gunakan level shifter jika backpack I2C menarik jalur ke 5 V.
5. Untuk jalur daya pompa, gunakan sumber daya eksternal yang sesuai spesifikasi pompa dan terminal relay COM/NO. Jangan memasok pompa dari pin 3V3 ESP32.
6. Lepaskan adaptor pompa sebelum melakukan tes polaritas relay atau mengubah kabel.
7. Pastikan konfigurasi `RELAY_ACTIVE_LOW` pada sketch cocok dengan modul relay yang benar-benar digunakan.
