# Carevia Homecare

Aplikasi pemesanan layanan homecare berbasis PHP native 8.1+, PDO, MySQL, HTML, dan CSS. Pola tampilannya memakai komponen bergaya shadcn/ui dengan palet rose-pink Carevia dan wordmark tulisan sambung, dan dapat dijalankan memakai PHP Homebrew atau XAMPP.

Halaman Carevia kini memiliki slideshow foto, galeri ilustrasi perawat, dan foto pada kartu layanan. Gambar dimuat dari Lorem Picsum berdasarkan seed dan tag; koneksi internet diperlukan untuk menampilkannya. Foto perawat di galeri adalah ilustrasi placeholder, bukan foto tenaga kesehatan yang terdaftar.

## Menjalankan aplikasi dengan Homebrew

1. Pastikan PHP 8.1+ dan MySQL/MariaDB tersedia, lalu buka Terminal di folder proyek.
2. Mulai layanan database: `brew services start mysql` (atau `brew services start mariadb` jika memakai MariaDB).
3. Impor skema: `mysql -h 127.0.0.1 -u root -p < database/schema.sql`.
4. Isi kredensial MySQL di terminal yang sama, lalu siapkan akun awal:

   ```bash
   export DB_HOST=127.0.0.1
   export DB_NAME=db_homecare
   export DB_USER=root
   export DB_PASS='kata-sandi-MySQL-Anda'
   php database/seed.php
   ```

5. Jalankan server lokal: `php -S 127.0.0.1:8000`.
6. Buka `http://127.0.0.1:8000`.

Untuk XAMPP, impor `database/schema.sql` melalui phpMyAdmin, sesuaikan `config/database.php`, lalu jalankan seed melalui terminal.

Akun awal:

- Admin: `admin@homecare.test` / `admin123`
- Perawat: `perawat@homecare.test` / `perawat123`
- Pasien: daftar melalui halaman aplikasi.

## Alur utama

Pasien memilih satu dari lima layanan, melihat perhitungan biaya otomatis, membuat pesanan, mengirim pembayaran setelah kunjungan selesai, lalu memberi ulasan. Admin menugaskan perawat sesuai keahlian dan ketersediaan, mengelola tarif, serta memverifikasi transfer atau e-wallet. Perawat melihat tugas, memulai kunjungan, menulis catatan, menyelesaikan kunjungan, dan mengonfirmasi pembayaran tunai.

## Konsep OOP

`User` dan `Layanan` adalah abstract class. `Pasien`, `Perawat`, dan `Admin` mewarisi `User`; lima tipe layanan mewarisi `Layanan` dan menghitung biaya melalui method polymorphic `hitungBiaya()`. Pembayaran memakai interface `MetodePembayaran` dengan implementasi transfer, e-wallet, dan tunai. Akses kesehatan dibatasi lewat query dan pemeriksaan peran; query aplikasi memakai prepared statement PDO dan kata sandi disimpan dengan `password_hash()`.

> Untuk pemakaian sungguhan, ganti akun awal, batasi akses server, dan siapkan pengelolaan persetujuan serta keamanan data kesehatan sesuai kebutuhan organisasi.
