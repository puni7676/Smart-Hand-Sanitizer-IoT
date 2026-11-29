# Program Pengujian Komponen – Smart Hand Sanitizer

Folder ini berisi 8 sketch uji terpisah untuk ESP32.

## Pin yang digunakan
| Komponen | Pin ESP32 |
|---|---:|
| Sensor IR OUT | GPIO 19 |
| HC-SR04 TRIG | GPIO 26 |
| HC-SR04 ECHO | GPIO 18 |
| Relay IN | GPIO 23 |
| Buzzer (+) | GPIO 25 |
| LCD SDA | GPIO 21 |
| LCD SCL | GPIO 22 |

Asumsi berdasarkan log proyek:
- Sensor IR aktif-LOW: LOW = tangan terdeteksi.
- Relay aktif-LOW: GPIO23 LOW = relay ON; HIGH = relay OFF.
- Buzzer aktif-HIGH: GPIO25 HIGH = buzzer berbunyi.

Periksa perilaku modul fisik sebelum mengandalkan asumsi ini. Jika berbeda, sesuaikan konstanta pada sketch.

## Daftar sketch
1. `test_ir/test_ir.ino` – sensor inframerah.
2. `test_ultrasonic/test_ultrasonic.ino` – HC-SR04 dan estimasi level.
3. `test_relay/test_relay.ino` – ON/OFF relay manual.
4. `test_pump/test_pump.ino` – pompa melalui relay, pulsa 500 ms.
5. `test_lcd/test_lcd.ino` – LCD I2C 16x2.
6. `test_buzzer/test_buzzer.ino` – buzzer.
7. `test_wifi/test_wifi.ino` – koneksi Wi-Fi.
8. `test_api/test_api.ino` – POST ke PHP API XAMPP.

## Cara menjalankan
1. Buka satu folder tes, lalu buka file `.ino` yang namanya sama.
2. Pilih board **ESP32 Dev Module** dan port ESP32.
3. Upload sketch.
4. Buka Serial Monitor pada **115200 baud**.
5. Ikuti instruksi yang tampil. Jalankan satu sketch tes pada satu waktu.
6. Setelah selesai, upload kembali program utama.

## Peringatan keselamatan
- Lepaskan adaptor/daya pompa ketika menguji relay saja.
- Untuk tes pompa, gunakan catu daya pompa yang sesuai. Jangan mengambil daya pompa dari pin ESP32.
- Pastikan pompa terisi cairan/ter-priming. Jangan menjalankannya dalam keadaan kering.
- Pin ECHO HC-SR04 umumnya 5 V. Gunakan pembagi tegangan ke sekitar 3,3 V sebelum GPIO18.
- Jangan menyentuh kabel terbuka saat rangkaian mendapat daya.

## Kredensial
Sketch Wi-Fi dan API meminta SSID, password, URL API, dan API key melalui Serial Monitor. Jangan menuliskan password atau API key asli di source code, README, atau repositori publik.

URL API contoh untuk jaringan proyek: `http://10.163.52.1/Smart_Sanitizer_XAMPP/api/device.php`. Sesuaikan jika IP laptop atau nama folder XAMPP berubah.

## Hasil yang diharapkan
- IR: status berubah antara tangan terdeteksi dan tidak terdeteksi.
- Ultrasonik: jarak dan estimasi level tampil.
- Relay: ON/OFF mengikuti perintah serial.
- Pompa: menyala sekitar 500 ms saat perintah `p`.
- LCD: alamat I2C ditemukan dan teks tampil.
- Buzzer: tiga bunyi pendek.
- Wi-Fi: ESP32 memperoleh IP address.
- API: respons HTTP dan body server tampil di Serial Monitor.

Sketch ini untuk pengujian komponen secara terpisah, bukan pengganti pengujian sistem terintegrasi.
