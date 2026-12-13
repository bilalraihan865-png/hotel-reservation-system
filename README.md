# Sistem Reservasi Hotel (PHP Native + MySQL)

Aplikasi web reservasi hotel: daftar kamar, pemesanan dengan pencegahan bentrok tanggal, dan pembatalan reservasi.
Teknologi: PHP Native (PDO), MySQL, HTML, CSS, JavaScript. Tanpa framework.

## Instalasi
1. Ekstrak `Hotel_Reservation_System.zip`.
2. Pindahkan folder `hotel-reservation` ke `C:\xampp\htdocs\`.
3. Jalankan **Apache** dan **MySQL** dari XAMPP Control Panel.
4. Buka `http://localhost/phpmyadmin`.
5. Tab **Import**, pilih `database/hotel_reservation.sql`, klik **Go** (database `hotel_reservation` dibuat otomatis).
6. Buka `config/database.php`; bila MySQL Anda bukan default XAMPP (root, tanpa password), ubah `DB_USER` dan `DB_PASS`.
7. Buka `http://localhost/hotel-reservation/`.

## Struktur
- `config/` koneksi database - `includes/` fungsi bersama dan layout - `modules/kamar`, `modules/reservasi` fitur
- `assets/` CSS, JS, gambar - `database/` skrip SQL

## Aturan logika
- Check-out harus setelah check-in; check-in tidak boleh di masa lalu (divalidasi di PHP).
- Bentrok jika `check_in_baru < check_out_lama` dan `check_out_baru > check_in_lama` pada reservasi **Aktif** kamar yang sama. Check-out dan check-in di hari yang sama tidak dianggap bentrok.
- Pemesanan memakai transaksi dan `SELECT ... FOR UPDATE` pada baris kamar agar tidak terjadi double booking.
- Pembatalan hanya mengubah status menjadi `Dibatalkan` (data tidak dihapus) dan hanya untuk reservasi `Aktif`.
- Status kamar dihitung langsung dari reservasi aktif yang mencakup hari ini, sehingga otomatis mengikuti pembatalan.

## Skenario uji manual
1. Buka **Daftar Kamar**: 10 kamar tampil dengan status.
2. **Pemesanan**: pesan kamar 102 untuk tanggal mendatang, harus berhasil dan ringkasan tampil.
3. Pesan kamar 102 lagi dengan tanggal yang beririsan: harus ditolak.
4. Pesan kamar 102 pada tanggal yang tidak beririsan: harus berhasil.
5. **Data Reservasi**: klik Batalkan, konfirmasi; status menjadi Dibatalkan.
6. Buka **Daftar Kamar** lagi: kamar 101 (reservasi demo yang berjalan hari ini) berubah menjadi Tersedia setelah dibatalkan.

Demonstrasi perubahan sementara untuk pengujian git revert.