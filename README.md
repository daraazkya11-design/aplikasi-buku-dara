# PinkBook Store - Sistem Penjualan Buku (PHP Native + MySQL)

**Tagline:** *"Temukan Buku Favoritmu di Sini"*

PinkBook Store adalah aplikasi web Sistem Penjualan Buku berbasis **PHP Native** dan **MySQL** dengan desain modern bertema pink & putih. Aplikasi ini dilengkapi fitur autentikasi multi-role (Admin & Kasir), manajemen katalog buku, kategori, pelanggan, transaksi kasir (POS) dengan pengurangan/pengembalian stok otomatis, dashboard grafik interaktif (Chart.js), laporan penjualan, Import/Export Excel (PhpSpreadsheet), dan Export PDF (Dompdf).

---

## 1. Cara Install XAMPP
1. Unduh XAMPP melalui situs resmi Apache Friends (`https://www.apachefriends.org/`).
2. Pilih versi XAMPP dengan **PHP 7.4 atau PHP 8.x**.
3. Jalankan installer dan install ke folder default (misalnya `C:\xampp`).
4. Pastikan komponen **Apache**, **MySQL**, dan **phpMyAdmin** dicentang saat instalasi.

## 2. Cara Menjalankan Apache
1. Buka **XAMPP Control Panel**.
2. Pada baris **Apache**, klik tombol **Start**.
3. Tunggu hingga indikator Apache berubah menjadi hijau (port default `80` / `443`).

## 3. Cara Menjalankan MySQL
1. Pada **XAMPP Control Panel**, klik tombol **Start** pada baris **MySQL**.
2. Tunggu hingga indikator MySQL berubah menjadi hijau (port default `3306`).

## 4. Cara Membuat Database
1. Buka browser dan kunjungi `http://localhost/phpmyadmin`.
2. Klik menu **New / Baru** di panel kiri.
3. Masukkan nama database: `db_pinkbook`, pilih collation `utf8mb4_unicode_ci`, lalu klik **Create / Buat**.
   *(Catatan: File `database.sql` juga sudah menyertakan `CREATE DATABASE IF NOT EXISTS db_pinkbook`, sehingga dapat langsung diimport dari tab SQL/Import).*

## 5. Cara Import `database.sql`
1. Di phpMyAdmin, pilih tab **Import** (atau pilih database `db_pinkbook` terlebih dahulu).
2. Klik **Choose File** dan pilih file `database.sql` dari folder project.
3. Gulir ke bawah dan klik **Import / Go**.
4. Database `db_pinkbook` beserta 6 tabel dan data awal (seeder) akan otomatis terbuat.

## 6. Cara Memasukkan Project ke Folder `htdocs`
1. Salin seluruh folder project ini ke dalam direktori `C:\xampp\htdocs\pinkbook` (atau folder tujuan Anda di `htdocs`).
2. Pastikan di dalam folder `pinkbook` terdapat file `index.php`, `database.sql`, `composer.json`, `config/`, `admin/`, `kasir/`, dan `vendor/`.

## 7. Cara Konfigurasi Database
Buka file `config/database.php` dan sesuaikan kredensial MySQL jika diperlukan (default XAMPP):
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'db_pinkbook');
define('DB_USER', 'root');
define('DB_PASS', '');
```

## 8. Cara Install Composer
1. Unduh installer Composer untuk Windows di `https://getcomposer.org/download/` (`Composer-Setup.exe`).
2. Jalankan installer dan arahkan ke executable PHP XAMPP (`C:\xampp\php\php.exe`).
3. Verifikasi instalasi melalui Terminal / CMD dengan perintah:
   ```bash
   composer --version
   ```

## 9. Cara Install PhpSpreadsheet
Masuk ke folder project (`cd C:\xampp\htdocs\pinkbook`) lalu jalankan:
```bash
composer require phpoffice/phpspreadsheet:^1.29
```
*(Atau jika sudah ada `composer.json`, cukup jalankan `composer install`)*.

## 10. Cara Install Dompdf
Masuk ke folder project lalu jalankan:
```bash
composer require dompdf/dompdf:^2.0
```
*(Kedua library sudah terdaftar di `composer.json` dan terpasang pada folder `vendor/`).*
Pastikan ekstensi PHP `gd`, `mbstring`, `zip`, `xml`, dan `fileinfo` aktif di `php.ini`.

## 11. Cara Menjalankan Website
1. Pastikan **Apache** dan **MySQL** aktif di XAMPP.
2. Buka browser dan akses:
   - `http://localhost/pinkbook/` (Halaman Utama / Landing Page)
   - `http://localhost/pinkbook/auth/login.php` (Halaman Login)

## 12. Username dan Password Demo
| Role | Email | Username | Password |
| :--- | :--- | :--- | :--- |
| **Admin** | `admin@pinkbook.com` | `admin` | `admin123` |
| **Kasir** | `kasir@pinkbook.com` | `kasir` | `kasir123` |

## 13. Cara Menggunakan Sistem
- **Admin:** Mengakses dashboard statistik & grafik penjualan, CRUD Data Buku (termasuk upload sampul), CRUD Kategori, CRUD Pelanggan, Transaksi Penjualan & pembatalan transaksi, Laporan Penjualan, Import/Export Excel & PDF, serta manajemen Pengguna & Reset Password.
- **Kasir:** Mengakses dashboard statistik & grafik, melihat katalog Buku & stok, melihat daftar Pelanggan, melakukan Transaksi Penjualan (POS) dengan hitung total & kembalian otomatis, mencetak struk, serta melihat Laporan Transaksi.

## 14. Cara Import Excel
1. Login sebagai **Admin**.
2. Buka menu **Import / Export** (`admin/import_export/index.php`).
3. Klik **Template Excel (.xlsx)** untuk mengunduh format kolom yang benar (`Kode Buku`, `Judul Buku`, `Penulis`, `Penerbit`, `Tahun Terbit`, `Kategori`, `Harga`, `Stok`).
4. Isi data buku pada template, pastikan nama kategori sesuai dengan kategori yang ada di database.
5. Pilih file `.xls` / `.xlsx` pada form Import dan klik **Import Data Buku Sekarang**. Jika ada kesalahan baris, sistem akan menampilkan detail kesalahannya.

## 15. Cara Export Excel
- **Data Buku:** Buka menu **Import / Export** -> klik **Download Excel Data Buku** (`admin/import_export/export_buku_excel.php`).
- **Laporan Penjualan:** Buka menu **Laporan** atau **Import / Export**, tentukan **Tanggal Awal** & **Tanggal Akhir**, lalu klik **Export Excel**.

## 16. Cara Export PDF
- Buka menu **Import / Export** untuk mengunduh **Data Buku PDF**, **Data Pelanggan PDF**, **Laporan Transaksi PDF**, atau **Laporan Penjualan PDF** (dengan filter tanggal).
- Pada halaman **Laporan Penjualan**, Anda juga dapat langsung memilih rentang tanggal lalu klik tombol **Export PDF**.

