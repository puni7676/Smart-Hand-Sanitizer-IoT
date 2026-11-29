# Template Hasil Pengujian

Isi kolom hasil dan bukti setelah pengujian benar-benar dilakukan. Jangan mengisi hasil berdasarkan perkiraan.

| No. | Skenario pengujian | Kondisi/hasil yang diharapkan | Hasil aktual | Bukti (foto/log) |
|---:|---|---|---|---|
| 1 | ESP32 dinyalakan | Sistem mulai dan relay berada pada kondisi aman/off | ESP32 berhasil menyala dan menjalankan inisialisasi sistem. Koneksi Wi-Fi berhasil dilakukan dan sistem kontrol lokal aktif | <img width="362" height="225" alt="image" src="https://github.com/user-attachments/assets/e3757312-c189-4506-879e-e37ee1895cf0" /> |
| 2 | Tidak ada tangan di depan sensor IR | Sensor menunjukkan tidak ada tangan; pompa tidak aktif |	Sensor IR menunjukkan kondisi Tangan=TIDAK, sistem dalam keadaan siap, dan pompa berada dalam kondisi OFF | <img width="728" height="50" alt="image" src="https://github.com/user-attachments/assets/d936b1f5-d642-486a-abc7-84a23cada8a0" /> |
| 3 | Tangan didekatkan ke sensor IR | Sensor mendeteksi tangan dan ESP32 memproses satu pemicu | Sensor IR berhasil mendeteksi tangan dan menampilkan pesan [IR] TANGAN TERDETEKSI pada Serial Monitor | <img width="719" height="67" alt="image" src="https://github.com/user-attachments/assets/7c72b9fe-dac7-45fc-8659-de803996b315" /> |
| 4 | Pompa diaktifkan | Cairan keluar dan pompa berhenti sesuai durasi program |	ESP32 mengaktifkan relay dan pompa DC. Serial Monitor menampilkan [POMPA] ON IR, kemudian pompa berhenti secara otomatis dengan total penggunaan bertambah | <img width="394" height="201" alt="image" src="https://github.com/user-attachments/assets/662be272-24f1-4266-a957-10a099e5706a" /> |
| 5 | Tangan dijauhkan lalu didekatkan kembali | Sistem siap untuk siklus semprotan berikutnya setelah jeda | Sistem berhasil mendeteksi tangan secara berulang setelah tangan dijauhkan. Pompa kembali aktif dan jumlah penggunaan meningkat dari 1 hingga 4 kali | <img width="404" height="184" alt="image" src="https://github.com/user-attachments/assets/e7418f24-6bd9-4150-b72b-084119e40f4b" /> |
| 6 | HC-SR04 membaca tangki | Jarak dan estimasi volume tampil dengan nilai yang masuk akal | Sensor HC-SR04 berhasil membaca jarak sekitar 5,81–6,96 cm dengan estimasi sisa cairan 309,12–353,31 mL dan level 62–71% | <img width="519" height="25" alt="image" src="https://github.com/user-attachments/assets/bf292aa1-c81d-4c90-881b-b9cfce0a695c" /> |
| 7 | LCD | Informasi status perangkat/cairan tampil sesuai program | Belum terdapat bukti log yang menunjukkan tampilan LCD secara langsung. Perlu verifikasi melalui pengamatan atau dokumentasi LCD | <img width="1280" height="720" alt="image" src="https://github.com/user-attachments/assets/dbd362da-fb58-451d-89c0-7362c4d6dd60" /> |
| 8 | Buzzer | Bunyi peringatan sesuai kondisi yang diprogram | Program pengujian buzzer GPIO25 berhasil dijalankan dan menampilkan pesan [TES] Buzzer selesai. Bunyi fisik perlu dipastikan melalui pengujian langsung | <img width="198" height="29" alt="image" src="https://github.com/user-attachments/assets/07d9d9ce-b8c1-492a-b12b-563f9ded3e48" /> |
| 9 | ESP32 mengirim data ke PHP API | API memberi respons sukses dan data tersimpan | ESP32 berhasil terhubung ke Wi-Fi dan server XAMPP. Pengiriman data mendapatkan respons berhasil, baik ketika pompa ON maupun OFF | <img width="382" height="208" alt="image" src="https://github.com/user-attachments/assets/262b1187-edc5-4c0a-a43b-31f83d9fcc38" /> |
| 10 | Dashboard dibuka | Status online, level cairan, dan riwayat tampil dari database | Log menunjukkan pengiriman data ke XAMPP berhasil. Tampilan data pada dashboard perlu dibuktikan menggunakan screenshot website | <img width="957" height="865" alt="image" src="https://github.com/user-attachments/assets/430f75b4-7b3b-44d4-98e9-b47de994b18f" /> |

## Dokumentasi

Tambahkan tautan atau nama file bukti:
- Foto rangkaian: <img width="741" height="480" alt="image" src="https://github.com/user-attachments/assets/852f8c38-8665-4b08-b3f5-591db96330cf" />
- Foto alat:
- Screenshot Serial Monitor:
- Screenshot dashboard:
- Video demonstrasi:
