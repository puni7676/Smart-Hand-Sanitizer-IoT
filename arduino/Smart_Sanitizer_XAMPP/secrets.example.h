#pragma once
#include <stdint.h>

// Salin file ini menjadi secrets.h, lalu isi nilai sebenarnya.
// JANGAN unggah secrets.h ke GitHub.

const char* WIFI_SSID = "NAMA_WIFI";
const char* WIFI_PASSWORD = "PASSWORD_WIFI";

// Sesuaikan dengan IPv4 laptop yang menjalankan Apache/XAMPP.
// IP laptop yang pernah dipakai pada proyek ini: 10.163.52.1
constexpr uint8_t XAMPP_SERVER_IP[4] = {10, 163, 52, 1};

const char* XAMPP_URL =
  "http://10.163.52.1/Smart_Sanitizer_XAMPP/api/device.php";

// Samakan dengan DEVICE_API_KEY di web/config.php.
const char* DEVICE_API_KEY = "GANTI_DENGAN_API_KEY_RANDOM_YANG_SAMA";
const char* DEVICE_ID = "ESP32_SANITIZER_01";
