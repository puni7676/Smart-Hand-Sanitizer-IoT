# Template Hasil Pengujian

Isi kolom hasil dan bukti setelah pengujian benar-benar dilakukan. Jangan mengisi hasil berdasarkan perkiraan.

| No. | Skenario pengujian | Kondisi/hasil yang diharapkan | Hasil aktual | Bukti (foto/log) |
|---:|---|---|---|---|
| 1 | ESP32 dinyalakan | Sistem mulai dan relay berada pada kondisi aman/off | | |
| 2 | Tidak ada tangan di depan sensor IR | Sensor menunjukkan tidak ada tangan; pompa tidak aktif | | |
| 3 | Tangan didekatkan ke sensor IR | Sensor mendeteksi tangan dan ESP32 memproses satu pemicu | | |
| 4 | Pompa diaktifkan | Cairan keluar dan pompa berhenti sesuai durasi program | | |
| 5 | Tangan dijauhkan lalu didekatkan kembali | Sistem siap untuk siklus semprotan berikutnya setelah jeda | | |
| 6 | HC-SR04 membaca tangki | Jarak dan estimasi volume tampil dengan nilai yang masuk akal | | |
| 7 | LCD | Informasi status perangkat/cairan tampil sesuai program | | |
| 8 | Buzzer | Bunyi peringatan sesuai kondisi yang diprogram | | |
| 9 | ESP32 mengirim data ke PHP API | API memberi respons sukses dan data tersimpan | | |
| 10 | Dashboard dibuka | Status online, level cairan, dan riwayat tampil dari database | | |

## Dokumentasi

Tambahkan tautan atau nama file bukti:
- Foto rangkaian:
- Foto alat:
- Screenshot Serial Monitor:
- Screenshot dashboard:
- Video demonstrasi:
