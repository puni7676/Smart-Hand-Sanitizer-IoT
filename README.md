# Smart Hand Sanitizer Dispenser berbasis IoT

Proyek akhir Praktikum Internet of Things (IoT). Sistem dispenser hand sanitizer otomatis menggunakan ESP32 dan sensor IR. Pompa dikendalikan secara lokal oleh ESP32 melalui relay, sedangkan data kondisi perangkat dikirim melalui Wi-Fi ke PHP API pada XAMPP dan disimpan ke MySQL untuk ditampilkan pada dashboard web.

## Fitur

- Deteksi tangan menggunakan sensor inframerah (IR).
- Pengendalian pompa DC melalui modul relay.
- Pembatasan durasi pompa dan jeda antarsemprotan pada program ESP32.
- Pembacaan level cairan menggunakan sensor ultrasonik HC-SR04.
- Tampilan informasi melalui LCD I2C dan buzzer.
- Pengiriman telemetri melalui Wi-Fi ke PHP API.
- Penyimpanan status perangkat, telemetri, dan riwayat penggunaan ke MySQL.
- Dashboard web untuk memantau kondisi perangkat.

## Arsitektur sistem

```text
Sensor IR ─┐
HC-SR04 ───┤
LCD ───────┤
Buzzer ────┤── ESP32 ── Wi-Fi ── PHP API (XAMPP) ── MySQL
Relay ─────┘                                      │
   │                                              └── Dashboard Web
   └── Pompa DC
```

Pompa dikendalikan secara lokal oleh ESP32 berdasarkan pembacaan sensor IR. Dashboard digunakan untuk monitoring, bukan untuk mengaktifkan pompa dari jarak jauh.

## Struktur repositori

```text
Smart-Hand-Sanitizer-IoT/
├── arduino/
│   └── Smart_Sanitizer_XAMPP/
│       ├── Smart_Sanitizer_XAMPP.ino
│       └── secrets.example.h
├── database/
│   └── smart_sanitizer_xampp.sql
├── docs/
│   ├── wiring-pinout.md
│   └── hasil-pengujian-template.md
├── tests/
│   ├── test_ir/
│   │   └── test_ir.ino
│   ├── test_ultrasonic/
│   │   └── test_ultrasonic.ino
│   ├── test_relay/
│   │   └── test_relay.ino
│   ├── test_pump/
│   │   └── test_pump.ino
│   ├── test_lcd/
│   │   └── test_lcd.ino
│   ├── test_buzzer/
│   │   └── test_buzzer.ino
│   ├── test_wifi/
│   │   └── test_wifi.ino
│   ├── test_api/
│   │   └── test_api.ino
│   └── README.md
├── web/
│   ├── api/
│   │   └── device.php
│   ├── config.example.php
│   ├── dashboard.php
│   ├── index.php
│   └── logout.php
├── .gitignore
└── README.md
```

## Komponen perangkat keras

- ESP32 DevKit.
- Sensor inframerah (IR).
- Sensor ultrasonik HC-SR04.
- Modul relay.
- Pompa DC dan adaptor daya pompa.
- LCD I2C.
- Buzzer.
- Breadboard, kabel jumper, dan resistor pembagi tegangan ECHO.

## Pemetaan pin ESP32

| Komponen | Pin ESP32 |
|---|---:|
| IR OUT | GPIO 19 |
| HC-SR04 TRIG | GPIO 26 |
| HC-SR04 ECHO | GPIO 18 (melalui pembagi tegangan) |
| Relay IN | GPIO 23 |
| Buzzer (+) | GPIO 25 |
| LCD SDA | GPIO 21 |
| LCD SCL | GPIO 22 |
| IR VCC | 3V3 |
| GND seluruh rangkaian logika | GND |

Periksa kembali `docs/wiring-pinout.md` sebelum menyalakan perangkat.

## Persiapan software

- Arduino IDE dengan dukungan board ESP32.
- Library yang disertakan oleh ESP32 Arduino Core: `WiFi`, `WiFiClient`, `HTTPClient`, `Wire`, dan FreeRTOS.
- XAMPP (Apache dan MySQL/MariaDB).
- Browser web.
- Git dan akun GitHub untuk publikasi repositori.

## Instalasi website pada XAMPP

1. Jalankan Apache dan MySQL dari XAMPP Control Panel.
2. Buat folder `C:\xampp\htdocs\Smart_Sanitizer_XAMPP\`.
3. Salin seluruh isi folder `web/` ke folder tersebut. Pastikan `api/` berada langsung di dalam folder `Smart_Sanitizer_XAMPP`.
4. Buka `http://localhost/phpmyadmin/`.
5. Pilih menu **Import**, lalu impor file `database/smart_sanitizer_xampp.sql`.
6. Salin `web/config.example.php` menjadi `web/config.php`.
7. Edit `web/config.php`:
   - `DB_PORT`: samakan dengan port MySQL XAMPP.
   - `DB_NAME`: biarkan `smart_sanitizer_xampp`.
   - `DB_USER` dan `DB_PASS`: sesuaikan dengan MySQL lokal.
   - `DEVICE_API_KEY`: isi kunci acak yang akan disamakan dengan file `secrets.h`.
   - `ADMIN_PASSWORD_HASH`: isi hash password admin sendiri.
8. Buka `http://localhost/Smart_Sanitizer_XAMPP/`.

### Membuat API key dan password admin

Buat API key acak melalui PHP CLI:

```bash
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

Salin nilai yang dihasilkan ke `DEVICE_API_KEY` di `web/config.php` dan `arduino/Smart_Hand_Sanitizer/secrets.h`. Jangan masukkan API key ke README atau commit file konfigurasi lokal.

Buat hash password admin:

```bash
php -r "echo password_hash('GANTI_DENGAN_PASSWORD_BARU', PASSWORD_DEFAULT), PHP_EOL;"
```

Salin hasil hash ke `ADMIN_PASSWORD_HASH` di `web/config.php`. Jangan gunakan password contoh atau membagikan password admin.

## Instalasi program ESP32

1. Buka folder `arduino/Smart_Hand_Sanitizer/`.
2. Salin `secrets.example.h` menjadi `secrets.h`.
3. Isi `WIFI_SSID` dan `WIFI_PASSWORD` sesuai Wi-Fi yang digunakan ESP32.
4. Pastikan `XAMPP_URL` mengarah ke IP laptop yang menjalankan Apache. Alamat yang digunakan pada konfigurasi proyek saat ini adalah:

   `http://10.163.52.1/Smart_Sanitizer_XAMPP/api/device.php`

5. Pastikan `XAMPP_SERVER_IP` pada `secrets.h` sama dengan IPv4 laptop. Jika IP laptop berubah, ubah juga alamat pada `XAMPP_URL`.
6. Samakan `DEVICE_API_KEY` dengan yang ada di `web/config.php`.
7. Buka `Smart_Hand_Sanitizer.ino` di Arduino IDE.
8. Pilih board ESP32 Dev Module dan port COM yang sesuai.
9. Upload program.

ESP32 dan laptop harus terhubung ke jaringan Wi-Fi yang sama. Apache harus berjalan dan diizinkan menerima koneksi dari jaringan lokal melalui Windows Firewall.

## Pengujian

Lakukan pengujian bertahap dan isi tabel pada `docs/hasil-pengujian-template.md` berdasarkan hasil nyata:

1. Pastikan ESP32 menyala dan sensor IR membaca kondisi tanpa tangan.
2. Dekatkan tangan ke sensor IR dan amati respons relay serta pompa.
3. Pastikan pompa berhenti sesuai durasi yang diprogram.
4. Periksa pembacaan jarak dan estimasi cairan dari HC-SR04.
5. Periksa tampilan LCD dan respons buzzer.
6. Periksa Serial Monitor untuk status Wi-Fi dan respons HTTP.
7. Pastikan data perangkat masuk ke MySQL.
8. Pastikan dashboard menampilkan status perangkat dan data terbaru.

Jangan mengklaim hasil pengujian yang belum dilakukan. Simpan foto, tangkapan layar, dan video sebagai bukti pengujian.

## Keselamatan rangkaian

- Matikan daya sebelum mengubah sambungan kabel.
- Saat menguji polaritas relay, lepaskan adaptor pompa.
- Jalur pompa yang harus mati saat relay tidak aktif menggunakan terminal COM dan NO, bukan NC.
- Pastikan tegangan ECHO HC-SR04 diturunkan menjadi maksimal 3,3 V sebelum masuk ke GPIO ESP32.
- Pastikan GND sensor IR terhubung ke GND, dan OUT sensor IR ke GPIO 19.
- Gunakan catu daya pompa sesuai spesifikasi pompa; jangan mengambil daya pompa langsung dari pin 3V3 ESP32.

## Catatan konfigurasi

- Database yang digunakan: `smart_sanitizer_xampp`.
- Folder web lokal: `Smart_Sanitizer_XAMPP`.
- ID perangkat: `ESP32_SANITIZER_01`.
- Sistem menggunakan ESP32 → Wi-Fi → PHP API XAMPP → MySQL → dashboard web.
- Proyek ini tidak menggunakan ThingsBoard atau MQTT pada konfigurasi saat ini.

## Identitas proyek

- Nama proyek: Smart Hand Sanitizer Dispenser
- Tema: Internet of Things (IoT)
- Nama kelompok: Tegangan Batin
- Anggota:

Nama Anggota Kelompok
| No. | Nama Anggota | NIM |
|:---:|--------------|-----|
| 1 | Nurul Imaniah | 123240025 |
| 2 | Adelia Nurrahmawati | 123240048 |
| 3 | Sri Arwati | 123240255 |
| 4 | Puput Septiani | 123240263 |
