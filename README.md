# Aplikasi Perpustakaan Sekolah (PHP Native + MySQL)

Aplikasi Perpustakaan Sekolah berbasis PHP Native dan MySQL untuk SD, SMP, SMA, SMK, maupun madrasah. Petugas melayani peminjaman dan pengembalian cukup dengan memindai barcode kartu anggota dan barcode buku, denda keterlambatan dihitung otomatis, dan siswa bisa mencari buku sendiri lewat katalog online dari HP.

Tampilannya dibuat ramah pengguna supaya mudah dipakai petugas perpustakaan yang bukan orang IT: huruf Poppins dan Montserrat yang bersih, tombol besar, warna biru periwinkle dan kuning lemon yang ceria, serta sampul buku warna-warni yang dibuat otomatis. Barcode Code 39 untuk label buku dan kartu anggota dibuat langsung oleh PHP tanpa library tambahan, jadi bisa dicetak di printer biasa dan dipindai scanner barcode USB apa pun. Kodenya ditulis tanpa framework sehingga cocok untuk belajar, tugas kuliah, atau skripsi, dan cukup lengkap untuk dipakai sekolah sungguhan.

## Cara kerja

Setiap judul buku bisa punya banyak eksemplar, dan setiap eksemplar mendapat kode barcode unik (misalnya B0001-1, B0001-2) yang dicetak sebagai label. Anggota (siswa dan guru) mendapat nomor anggota otomatis dan kartu anggota ukuran ATM yang juga ber-barcode.

Di meja layanan, petugas memindai kartu anggota, lalu memindai buku yang dipinjam. Sistem langsung memeriksa aturan: batas jumlah buku (bawaan siswa 3 buku 7 hari, guru 5 buku 14 hari), anggota yang masih punya buku terlambat atau denda di atas batas tidak bisa meminjam, dan buku yang sedang dipinjam, rusak, atau hilang ditolak. Baris anggota dan eksemplar dikunci dengan SELECT ... FOR UPDATE di dalam transaksi, sehingga dua petugas yang memindai buku yang sama bersamaan tidak bisa meminjamkannya dua kali.

Saat buku dikembalikan, petugas cukup memindai barcode buku. Keterlambatan dan denda per hari dihitung otomatis, kondisi buku (baik, rusak, hilang) dicatat, dan denda bisa langsung dibayar. Peminjaman yang belum terlambat bisa diperpanjang, dan daftar keterlambatan dilengkapi tombol pengingat WhatsApp berisi pesan siap kirim.

Siswa dan guru bisa membuka katalog online untuk mencari buku berdasarkan judul, pengarang, penerbit, atau ISBN, melihat jumlah yang tersedia dan nomor raknya, serta mengecek pinjaman dan denda sendiri dengan nomor anggota dan tanggal lahir. Buku tamu mencatat kunjungan dengan memindai kartu anggota, dan laporan bulanan menampilkan buku terpopuler, pembaca teraktif, peminjaman per kelas dan kategori, serta ekspor CSV untuk inventaris.

## Fitur

- Katalog online (OPAC) untuk siswa & guru: cari judul, pengarang, penerbit, ISBN, filter kategori, lihat ketersediaan & nomor rak
- Cek pinjaman & denda mandiri dengan nomor anggota + tanggal lahir (siswa) atau nomor HP (guru)
- Peminjaman & pengembalian dengan memindai barcode (scanner USB atau ketik kode lalu Enter)
- Aturan pinjam berbeda untuk siswa dan guru (jumlah buku & lama pinjam bisa diatur)
- Tolak otomatis: batas jumlah tercapai, ada buku terlambat, denda di atas batas, buku rusak/hilang, anggota nonaktif
- Aman dari peminjaman ganda: transaksi database dengan penguncian baris (FOR UPDATE)
- Denda keterlambatan otomatis per hari, bayar langsung saat pengembalian, admin bisa membebaskan denda
- Perpanjangan peminjaman dengan batas jumlah perpanjangan
- Catat kondisi buku saat kembali: baik, rusak, atau hilang
- Daftar terlambat dengan tombol pengingat WhatsApp berisi pesan siap kirim
- Koleksi buku dengan banyak eksemplar, kode barcode otomatis, sumber (pembelian, BOS, hibah)
- Sampul buku warna-warni otomatis, atau unggah foto sampul (divalidasi sebagai gambar)
- Cetak label buku dengan barcode Code 39 & nomor panggil (DDC)
- Kartu anggota ukuran ATM ber-barcode, cetak per anggota atau satu kelas sekaligus
- Barcode Code 39 dibuat PHP tanpa library tambahan, kompatibel dengan scanner barcode biasa
- Impor buku (beserta jumlah eksemplar) dan anggota dari CSV/Excel
- Buku tamu kunjungan dengan pindai kartu, tamu non-anggota, grafik per jam
- Beranda: koleksi, sedang dipinjam, terlambat, pengunjung hari ini, grafik 14 hari, buku paling diminati
- Laporan bulanan: buku terpopuler, pembaca teraktif, per kelas, per kategori, denda diterima
- Ekspor CSV peminjaman, kunjungan, dan inventaris koleksi
- Pengaturan identitas perpustakaan, aturan pinjam, denda, kategori DDC, dan akun petugas
- 2 peran: Kepala Perpustakaan (admin) dan Petugas
- Keamanan: PDO prepared statement, password_hash, CSRF, batas percobaan login, folder unggahan tidak bisa menjalankan skrip
- Data contoh: 78 judul, 197 eksemplar, 136 anggota, 650+ peminjaman, 2.400+ kunjungan (tanggal menyesuaikan hari import)
- Tampilan ramah pengguna (Poppins + Montserrat), responsif di HP, ikon lokal (bisa offline)
- Tanpa framework dan tanpa Composer, cukup XAMPP

## Instalasi

**Kebutuhan:** PHP 8.0 atau lebih baru dan MySQL/MariaDB. Paling mudah pakai XAMPP atau Laragon.

1. Ekstrak file ZIP lalu pindahkan folder `perpus-php` ke folder web server:
   - XAMPP: `C:\xampp\htdocs\perpus-php`
   - Laragon: `C:\laragon\www\perpus-php`

2. Jalankan **Apache** dan **MySQL**.

3. Buka `http://localhost/phpmyadmin`, klik **Import**, pilih file `database/perpus_sekolah.sql`, lalu klik **Import**. Database `perpus_sekolah` beserta data contohnya akan dibuat otomatis.

   Atau lewat terminal:
   ```bash
   mysql -u root -p < database/perpus_sekolah.sql
   ```
   Tanggal data contoh menyesuaikan hari saat import, jadi pinjaman aktif dan keterlambatan selalu terlihat.

4. Jika user/password MySQL kamu bukan bawaan XAMPP, sesuaikan `config/database.php`:
   ```php
   return [
       'host'     => 'localhost',
       'port'     => 3306,
       'database' => 'perpus_sekolah',
       'username' => 'root',
       'password' => '',
   ];
   ```

5. Buka `http://localhost/perpus-php` untuk katalog online. Klik **Petugas** lalu masuk dengan akun demo:
   - Kepala perpustakaan: `admin` / `admin123`
   - Petugas: `petugas` / `petugas123`

6. Coba layanan: menu **Pinjam & kembali**, ketik nomor anggota (lihat menu Anggota) lalu Enter, kemudian ketik kode buku seperti `B0001-1` lalu Enter. Dengan scanner barcode USB, cukup pindai kartu dan label buku.

7. Atur nama perpustakaan, aturan pinjam, dan denda di menu **Pengaturan**, lalu ganti kata sandi akun demo. Cetak label buku (menu Buku) dan kartu anggota (menu Anggota) di kertas A4.

**Unggah sampul:** pastikan folder `uploads/sampul` bisa ditulis oleh web server.

**Tanpa XAMPP?** Dari dalam folder project jalankan `php -S localhost:8000` lalu buka `http://localhost:8000`.

## Struktur folder

```
perpus-php/
├── index.php               # router: index.php?page=...
├── config/database.php     # koneksi MySQL
├── database/perpus_sekolah.sql
├── includes/bootstrap.php  # helper, keamanan, aturan pinjam & denda, barcode Code 39, sampul otomatis
├── pages/katalog.php, detail.php, cek.php   # halaman publik (katalog online & cek pinjaman)
├── pages/sirkulasi/        # pinjam, kembali, perpanjang, denda
├── pages/buku/, anggota/   # koleksi, eksemplar, label, kartu anggota, impor CSV
├── uploads/sampul/         # foto sampul (skrip PHP diblokir lewat .htaccess)
└── assets/                 # CSS & JS
```
