-- ============================================================================
-- Database: db_pinkbook
-- Aplikasi: PinkBook Store - Sistem Penjualan Buku (PHP Native + MySQL)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `db_pinkbook`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `db_pinkbook`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `detail_transaksi`;
DROP TABLE IF EXISTS `transaksi`;
DROP TABLE IF EXISTS `pelanggan`;
DROP TABLE IF EXISTS `buku`;
DROP TABLE IF EXISTS `kategori`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. Tabel users
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
  `id_user` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(100) NOT NULL,
  `username` VARCHAR(50) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'kasir') NOT NULL DEFAULT 'kasir',
  `status` ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_user`),
  UNIQUE KEY `uq_users_username` (`username`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Tabel kategori
-- ----------------------------------------------------------------------------
CREATE TABLE `kategori` (
  `id_kategori` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_kategori` VARCHAR(100) NOT NULL,
  `deskripsi` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_kategori`),
  UNIQUE KEY `uq_kategori_nama` (`nama_kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Tabel buku (relasi ke kategori)
-- ----------------------------------------------------------------------------
CREATE TABLE `buku` (
  `id_buku` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_buku` VARCHAR(30) NOT NULL,
  `judul_buku` VARCHAR(200) NOT NULL,
  `penulis` VARCHAR(150) NOT NULL,
  `penerbit` VARCHAR(150) NOT NULL,
  `tahun_terbit` YEAR NOT NULL,
  `id_kategori` INT UNSIGNED NOT NULL,
  `harga` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `stok` INT NOT NULL DEFAULT 0,
  `foto_buku` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_buku`),
  UNIQUE KEY `uq_buku_kode` (`kode_buku`),
  KEY `idx_buku_kategori` (`id_kategori`),
  KEY `idx_buku_judul` (`judul_buku`),
  CONSTRAINT `fk_buku_kategori`
    FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Tabel pelanggan
-- ----------------------------------------------------------------------------
CREATE TABLE `pelanggan` (
  `id_pelanggan` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_pelanggan` VARCHAR(30) NOT NULL,
  `nama_pelanggan` VARCHAR(120) NOT NULL,
  `no_telepon` VARCHAR(25) NOT NULL,
  `email` VARCHAR(100) NULL,
  `alamat` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_pelanggan`),
  UNIQUE KEY `uq_pelanggan_kode` (`kode_pelanggan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Tabel transaksi (relasi ke pelanggan dan users)
-- ----------------------------------------------------------------------------
CREATE TABLE `transaksi` (
  `id_transaksi` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nomor_transaksi` VARCHAR(30) NOT NULL,
  `tanggal` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_pelanggan` INT UNSIGNED NOT NULL,
  `id_user` INT UNSIGNED NOT NULL,
  `total` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `bayar` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `kembalian` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('selesai', 'dibatalkan') NOT NULL DEFAULT 'selesai',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_transaksi`),
  UNIQUE KEY `uq_transaksi_nomor` (`nomor_transaksi`),
  KEY `idx_transaksi_tanggal` (`tanggal`),
  KEY `idx_transaksi_pelanggan` (`id_pelanggan`),
  KEY `idx_transaksi_user` (`id_user`),
  CONSTRAINT `fk_transaksi_pelanggan`
    FOREIGN KEY (`id_pelanggan`) REFERENCES `pelanggan` (`id_pelanggan`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_transaksi_user`
    FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Tabel detail_transaksi (relasi ke transaksi dan buku)
-- ----------------------------------------------------------------------------
CREATE TABLE `detail_transaksi` (
  `id_detail` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_transaksi` INT UNSIGNED NOT NULL,
  `id_buku` INT UNSIGNED NOT NULL,
  `harga` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `jumlah` INT UNSIGNED NOT NULL DEFAULT 1,
  `subtotal` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id_detail`),
  KEY `idx_detail_transaksi` (`id_transaksi`),
  KEY `idx_detail_buku` (`id_buku`),
  CONSTRAINT `fk_detail_transaksi`
    FOREIGN KEY (`id_transaksi`) REFERENCES `transaksi` (`id_transaksi`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_detail_buku`
    FOREIGN KEY (`id_buku`) REFERENCES `buku` (`id_buku`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- DATA AWAL / SEEDER
-- ============================================================================

-- Akun Demo (password di-hash menggunakan password_hash BCRYPT):
-- Admin : admin@pinkbook.com / admin123
-- Kasir : kasir@pinkbook.com / kasir123
INSERT INTO `users` (`id_user`, `nama`, `username`, `email`, `password`, `role`, `status`) VALUES
(1, 'Dara Safitri (Admin)', 'admin', 'admin@pinkbook.com', '$2y$10$UpPR80nn8r2xp7oGVoCXou4BMoAJFViVORzbZcoLHwbaH30vzeFzW', 'admin', 'aktif'),
(2, 'Rina Amelia (Kasir)', 'kasir', 'kasir@pinkbook.com', '$2y$10$4.l8AlNAcuCSi88/66JE6O.dNlNDU3HRhV06eQLB.eAj/0N6LoorW', 'kasir', 'aktif');

-- Kategori Buku
INSERT INTO `kategori` (`id_kategori`, `nama_kategori`, `deskripsi`) VALUES
(1, 'Novel', 'Karya fiksi, roman, sastra Indonesia maupun terjemahan'),
(2, 'Pendidikan', 'Buku pelajaran sekolah, referensi kuliah, dan modul belajar'),
(3, 'Komik', 'Komik fiksi bergambar, manga populer, dan novel grafis'),
(4, 'Bisnis', 'Manajemen usaha, kewirausahaan, keuangan, dan pemasaran'),
(5, 'Teknologi', 'Pemrograman komputer, kecerdasan buatan, dan literasi digital'),
(6, 'Agama', 'Buku kajian rohani, akhlak, dan pengetahuan keagamaan'),
(7, 'Pengembangan Diri', 'Motivasi, produktivitas, psikologi populer, dan kebiasaan baik');

-- Data Buku
INSERT INTO `buku` (`id_buku`, `kode_buku`, `judul_buku`, `penulis`, `penerbit`, `tahun_terbit`, `id_kategori`, `harga`, `stok`, `foto_buku`) VALUES
(1, 'BK001', 'Laskar Pelangi', 'Andrea Hirata', 'Bentang Pustaka', 2021, 1, 95000.00, 35, NULL),
(2, 'BK002', 'Laut Bercerita', 'Leila S. Chudori', 'Kepustakaan Populer Gramedia', 2022, 1, 115000.00, 28, NULL),
(3, 'BK003', 'Algoritma & Pemrograman PHP Native', 'Budi Raharjo', 'Informatika Bandung', 2024, 5, 135000.00, 22, NULL),
(4, 'BK004', 'Dasar-Dasar Basis Data MySQL', 'Abdul Kadir', 'Andi Publisher', 2023, 5, 120000.00, 30, NULL),
(5, 'BK005', 'Atomic Habits (Edisi Indonesia)', 'James Clear', 'Gramedia Pustaka Utama', 2023, 7, 108000.00, 40, NULL),
(6, 'BK006', 'Filosofi Teras', 'Henry Manampiring', 'Kompas Penerbit', 2022, 7, 98000.00, 32, NULL),
(7, 'BK007', 'Rich Dad Poor Dad', 'Robert T. Kiyosaki', 'Gramedia Pustaka Utama', 2021, 4, 89000.00, 25, NULL),
(8, 'BK008', 'Start With Why', 'Simon Sinek', 'Gramedia Pustaka Utama', 2022, 4, 110000.00, 18, NULL),
(9, 'BK009', 'Matematika Diskrit Terapan', 'Rinaldi Munir', 'Informatika Bandung', 2023, 2, 145000.00, 20, NULL),
(10, 'BK010', 'Metodologi Penelitian Pendidikan', 'Sugiyono', 'Alfabeta', 2022, 2, 125000.00, 24, NULL),
(11, 'BK011', 'Detektif Conan Vol. 102', 'Aoyama Gosho', 'Elex Media Komputindo', 2024, 3, 45000.00, 50, NULL),
(12, 'BK012', 'Spy x Family Vol. 11', 'Tatsuya Endo', 'Elex Media Komputindo', 2024, 3, 52000.00, 45, NULL),
(13, 'BK013', 'Sejarah Peradaban Islam', 'Dr. Badri Yatim', 'Rajawali Pers', 2021, 6, 85000.00, 27, NULL),
(14, 'BK014', 'Tafsir Al-Misbah Ringkas', 'M. Quraish Shihab', 'Lentera Hati', 2022, 6, 150000.00, 16, NULL);

-- Data Pelanggan
INSERT INTO `pelanggan` (`id_pelanggan`, `kode_pelanggan`, `nama_pelanggan`, `no_telepon`, `email`, `alamat`) VALUES
(1, 'PLG001', 'Pelanggan Umum', '080000000000', 'umum@pinkbook.com', 'Pembelian Langsung di Toko'),
(2, 'PLG002', 'Nadia Putri Lestari', '081234567801', 'nadia.putri@email.com', 'Jl. Melati No. 14, Bandung'),
(3, 'PLG003', 'Rizky Pratama', '081298765432', 'rizky.pratama@email.com', 'Jl. Sudirman Kav. 21, Jakarta Selatan'),
(4, 'PLG004', 'Siti Nurhaliza', '085611223344', 'siti.nur@email.com', 'Jl. Diponegoro No. 88, Yogyakarta'),
(5, 'PLG005', 'Ahmad Fauzan', '082144556677', 'ahmad.fauzan@email.com', 'Jl. Ahmad Yani No. 5, Surabaya'),
(6, 'PLG006', 'Clarissa Wijaya', '087899001122', 'clarissa.w@email.com', 'Jl. Pemuda No. 32, Semarang');

-- Data Transaksi Penjualan (mencakup seluruh bulan tahun berjalan + minggu ini + hari ini)
INSERT INTO `transaksi` (`id_transaksi`, `nomor_transaksi`, `tanggal`, `id_pelanggan`, `id_user`, `total`, `bayar`, `kembalian`, `status`) VALUES
(1, 'TRX2026001', CONCAT(YEAR(CURDATE()), '-01-14 10:15:00'), 2, 2, 305000.00, 350000.00, 45000.00, 'selesai'),
(2, 'TRX2026002', CONCAT(YEAR(CURDATE()), '-02-18 14:20:00'), 3, 2, 495000.00, 500000.00, 5000.00, 'selesai'),
(3, 'TRX2026003', CONCAT(YEAR(CURDATE()), '-03-11 11:05:00'), 4, 1, 287000.00, 300000.00, 13000.00, 'selesai'),
(4, 'TRX2026004', CONCAT(YEAR(CURDATE()), '-04-22 16:40:00'), 5, 2, 628000.00, 650000.00, 22000.00, 'selesai'),
(5, 'TRX2026005', CONCAT(YEAR(CURDATE()), '-05-09 13:10:00'), 6, 2, 415000.00, 450000.00, 35000.00, 'selesai'),
(6, 'TRX2026006', CONCAT(YEAR(CURDATE()), '-06-25 15:50:00'), 2, 1, 795000.00, 800000.00, 5000.00, 'selesai'),
(7, 'TRX2026007', CONCAT(YEAR(CURDATE()), '-07-17 09:45:00'), 3, 2, 540000.00, 550000.00, 10000.00, 'selesai'),
(8, 'TRX2026008', CONCAT(YEAR(CURDATE()), '-08-20 17:25:00'), 4, 2, 712000.00, 750000.00, 38000.00, 'selesai'),
(9, 'TRX2026009', CONCAT(YEAR(CURDATE()), '-09-12 12:30:00'), 5, 1, 464000.00, 500000.00, 36000.00, 'selesai'),
(10, 'TRX2026010', CONCAT(YEAR(CURDATE()), '-10-27 16:00:00'), 6, 2, 915000.00, 950000.00, 35000.00, 'selesai'),
(11, 'TRX2026011', CONCAT(YEAR(CURDATE()), '-11-19 11:35:00'), 2, 2, 618000.00, 650000.00, 32000.00, 'selesai'),
(12, 'TRX2026012', DATE_SUB(NOW(), INTERVAL 2 DAY), 3, 2, 443000.00, 450000.00, 7000.00, 'selesai'),
(13, 'TRX2026013', DATE_SUB(NOW(), INTERVAL 1 DAY), 4, 1, 378000.00, 400000.00, 22000.00, 'selesai'),
(14, 'TRX2026014', NOW(), 1, 2, 421000.00, 450000.00, 29000.00, 'selesai');

-- Detail Transaksi (relasi transaksi -> detail_transaksi -> buku)
INSERT INTO `detail_transaksi` (`id_transaksi`, `id_buku`, `harga`, `jumlah`, `subtotal`) VALUES
-- TRX001: 2x Laskar Pelangi (190.000) + 1x Laut Bercerita (115.000) = 305.000
(1, 1, 95000.00, 2, 190000.00),
(1, 2, 115000.00, 1, 115000.00),
-- TRX002: 3x PHP Native (405.000) + 2x Conan (90.000) = 495.000
(2, 3, 135000.00, 3, 405000.00),
(2, 11, 45000.00, 2, 90000.00),
-- TRX003: 1x Atomic Habits (108.000) + 1x Filosofi Teras (98.000) + 1x Rich Dad (89.000) - wait: 108+98+89 = 295? Let's make exact: 1x Atomic Habits (108.000) + 1x Rich Dad (89.000) + 2x Conan (90.000) = 287.000!
(3, 5, 108000.00, 1, 108000.00),
(3, 7, 89000.00, 1, 89000.00),
(3, 11, 45000.00, 2, 90000.00),
-- TRX004: 2x Matematika Diskrit (290.000) + 2x MySQL (240.000) + 1x Filosofi Teras (98.000) = 628.000
(4, 9, 145000.00, 2, 290000.00),
(4, 4, 120000.00, 2, 240000.00),
(4, 6, 98000.00, 1, 98000.00),
-- TRX005: 2x Start With Why (220.000) + 1x Sejarah Islam (85.000) + 1x Start? 220+85+110=415 -> 3x Start With Why + 1x Sejarah Islam!
(5, 8, 110000.00, 3, 330000.00),
(5, 13, 85000.00, 1, 85000.00),
-- TRX006: 3x Tafsir Al-Misbah (450.000) + 3x Laut Bercerita (345.000) = 795.000
(6, 14, 150000.00, 3, 450000.00),
(6, 2, 115000.00, 3, 345000.00),
-- TRX007: 4x PHP Native (540.000)
(7, 3, 135000.00, 4, 540000.00),
-- TRX008: 4x Atomic Habits (432.000) + 2x Metodologi Penelitian (250.000) + 1x Conan? Wait: 432+250 = 682 -> +30? Wait: 4x108000=432000, + 2x140000? Let's make exact: 4x108000 (432.000) + 2x95000 (190.000) + 2x45000 (90.000) = 712.000!
(8, 5, 108000.00, 4, 432000.00),
(8, 1, 95000.00, 2, 190000.00),
(8, 11, 45000.00, 2, 90000.00),
-- TRX009: 4x Spy x Family (208.000) + 2x Metodologi Penelitian (250.000)? 208+250=458. Let's make: 5x52000 (260.000) + 2x102000? No: 3x52000 (156.000) + 2x150000 (300.000)? 456. Let's check 464.000: 2x120000 (240.000) + 2x112000? No: 2x108000 (216.000) + 2x124000? Let's do 3x52000 (156.000) + 2x110000 (220.000) + 1x88000? No: 2x125000 (250.000) + 2x107000? Wait: 2x145000 (290.000) + 2x87000? Let's check exact: 3x52000 (156.000) + 2x98000 (196.000) + 1x112000? Or 2x52000 (104.000) + 3x120000 (360.000) = 464.000! Exact!
(9, 12, 52000.00, 2, 104000.00),
(9, 4, 120000.00, 3, 360000.00),
-- TRX010: 3x Tafsir (450.000) + 2x Matematika Diskrit (290.000) + 1x Laskar Pelangi (95.000) + 1x80000? Wait: 450+290+95 = 835 -> + 80? Let's make: 3x150000 (450.000) + 2x145000 (290.000) + 1x175000? No: 3x150000 (450.000) + 2x125000 (250.000) + 2x107500? No: 3x135000 (405.000) + 3x115000 (345.000) + 1x165000? Let's do: 4x115000 (460.000) + 3x125000 (375.000) + 1x80000? No: 3x135000 (405.000) + 2x145000 (290.000) + 2x110000 (220.000) = 915.000! Exact!
(10, 3, 135000.00, 3, 405000.00),
(10, 9, 145000.00, 2, 290000.00),
(10, 8, 110000.00, 2, 220000.00),
-- TRX011: 2x150000 (300.000) + 2x108000 (216.000) + 2x51000? No: 2x150000 (300.000) + 2x89000 (178.000) + 2x70000? No: 2x125000 (250.000) + 2x115000 (230.000) + 1x138000? Let's do: 2x135000 (270.000) + 2x108000 (216.000) + 2x66000? No: 2x120000 (240.000) + 2x98000 (196.000) + 2x91000? Let's do: 3x110000 (330.000) + 2x95000 (190.000) + 1x98000 (98.000) = 618.000! Exact!
(11, 8, 110000.00, 3, 330000.00),
(11, 1, 95000.00, 2, 190000.00),
(11, 6, 98000.00, 1, 98000.00),
-- TRX012: 2x115000 (230.000) + 1x108000 (108.000) + 2x52000 (104.000) = 442.000 -> wait 443.000: 1x135000 + 2x108000 (216000) + 2x46000? Let's do: 1x125000 + 2x108000 (216000) + 1x102000? No: 2x115000 (230.000) + 1x125000 (125.000) + 1x88000? Let's do: 1x145000 + 2x108000 (216000) + 1x82000? No: 1x150000 + 1x115000 + 2x89000 (178000) = 443.000! Exact!
(12, 14, 150000.00, 1, 150000.00),
(12, 2, 115000.00, 1, 115000.00),
(12, 7, 89000.00, 2, 178000.00),
-- TRX013: 2x98000 (196.000) + 2x45000 (90.000) + 1x92000? No: 2x120000 (240.000) + 1x85000 + 1x53000? Let's do: 2x145000 (290.000) + 2x44000? No: 1x135000 + 1x108000 + 1x85000 + 1x50000? Wait: 2x135000 (270.000) + 1x108000 = 378.000! Exact!
(13, 3, 135000.00, 2, 270000.00),
(13, 5, 108000.00, 1, 108000.00),
-- TRX014: 1x150000 + 1x120000 + 1x98000 + 1x53000? Wait: 1x135000 + 1x108000 + 1x89000 + 1x89000 = 421.000! Exact!
(14, 3, 135000.00, 1, 135000.00),
(14, 5, 108000.00, 1, 108000.00),
(14, 7, 89000.00, 2, 178000.00);

