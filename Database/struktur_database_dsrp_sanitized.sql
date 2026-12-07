-- =============================================================
-- STRUKTUR DATABASE CAPSTONE PROJECT
-- Aplikasi Relawan DSRP - WordPress Custom Tables
-- Mahasiswa: Septa Ryan Hidayat / NIM 20230200074
-- Catatan: file ini sudah disanitasi. Data donatur asli, nomor HP asli,
-- password user WordPress, dan bukti transfer asli tidak disertakan.
-- Prefix tabel mengikuti database live: wpao_
-- =============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+07:00";

-- --------------------------------------------------------
-- Tabel pendukung WordPress yang digunakan sebagai relasi konseptual.
-- Struktur lengkap wpao_users/wpao_usermeta tidak disertakan karena merupakan tabel default WordPress.
-- Relasi utama:
--   wpao_rekap_relawan.id_relawan -> wpao_users.ID
--   wpao_rekap_kelompok.pembina_id -> wpao_users.ID
--   wpao_rekap_logs.user_id -> wpao_users.ID
--   wpao_usermeta.meta_key = 'dsrp_group_id' untuk relasi anggota ke kelompok
-- --------------------------------------------------------

-- --------------------------------------------------------
-- Table structure for table `wpao_rekap_kelompok`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `wpao_rekap_kelompok`;
CREATE TABLE `wpao_rekap_kelompok` (
  `id` mediumint(9) NOT NULL AUTO_INCREMENT,
  `nama_kelompok` varchar(150) NOT NULL,
  `pembina_id` bigint(20) NOT NULL,
  `nama_pembina` varchar(150) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `pembina_id` (`pembina_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

INSERT INTO `wpao_rekap_kelompok` (`id`, `nama_kelompok`, `pembina_id`, `nama_pembina`, `created_at`) VALUES
(1, 'MUDA - IKHWAN 1', 23, 'Pembina Demo 1', '2026-02-04 07:44:24'),
(2, 'PRATAMA - AKHWAT 1', 40, 'Pembina Demo 2', '2026-02-04 07:46:10');

-- --------------------------------------------------------
-- Table structure for table `wpao_rekap_logs`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `wpao_rekap_logs`;
CREATE TABLE `wpao_rekap_logs` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) DEFAULT NULL,
  `username` varchar(100) DEFAULT NULL,
  `aktivitas` text DEFAULT NULL,
  `waktu` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

INSERT INTO `wpao_rekap_logs` (`id`, `user_id`, `username`, `aktivitas`, `waktu`) VALUES
(1, 23, 'Relawan Demo', 'Login: Masuk ke sistem', '2026-03-01 08:00:00'),
(2, 23, 'Relawan Demo', 'Input donasi baru: DSRP-260301-demo-1', '2026-03-01 08:15:00'),
(3, 1, 'Admin Demo', 'Admin export rekap laporan CSV', '2026-03-01 09:00:00');

-- --------------------------------------------------------
-- Table structure for table `wpao_rekap_relawan`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `wpao_rekap_relawan`;
CREATE TABLE `wpao_rekap_relawan` (
  `id` mediumint(9) NOT NULL AUTO_INCREMENT,
  `tanggal_donasi` date NOT NULL,
  `id_relawan` varchar(255) NOT NULL,
  `nama_relawan` varchar(255) NOT NULL,
  `jenis_donasi` text DEFAULT NULL,
  `jumlah_donasi` bigint(20) NOT NULL,
  `invoice` varchar(255) DEFAULT NULL,
  `nama_donatur` varchar(255) DEFAULT NULL,
  `nomor_hp` varchar(255) DEFAULT NULL,
  `keterangan` text DEFAULT NULL,
  `bukti_transfer` varchar(255) DEFAULT NULL,
  `sumber_donasi` varchar(50) DEFAULT NULL,
  `tanggal_input` datetime DEFAULT current_timestamp(),
  `tujuan_transfer` varchar(50) DEFAULT NULL,
  `detail_donasi` longtext DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_relawan` (`id_relawan`),
  KEY `tanggal_donasi` (`tanggal_donasi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

-- Contoh data dummy transaksi single item dan multi-item.
INSERT INTO `wpao_rekap_relawan` (`id`, `tanggal_donasi`, `id_relawan`, `nama_relawan`, `jenis_donasi`, `jumlah_donasi`, `invoice`, `nama_donatur`, `nomor_hp`, `keterangan`, `bukti_transfer`, `sumber_donasi`, `tanggal_input`, `tujuan_transfer`, `detail_donasi`) VALUES
(1, '2026-03-01', '23', 'Relawan Demo', 'Zakat Fitrah', 75000, 'DSRP-260301-demo-1', 'Donatur Demo A', '08xxxxxxxxxx', 'Data contoh untuk seminar', 'contoh-bukti-transfer.jpg', 'Eksternal', '2026-03-01 08:15:00', 'BSI', '[{"jenis":"Zakat Fitrah","harga_satuan":37500,"qty":2,"subtotal":75000}]'),
(2, '2026-03-02', '23', 'Relawan Demo', 'Fidyah, Infaq / Shodaqoh', 145000, 'DSRP-260302-demo-1', 'Donatur Demo B', '08xxxxxxxxxx', 'Contoh transaksi multi-item', 'contoh-bukti-transfer-2.jpg', 'Eksternal', '2026-03-02 09:20:00', 'DANA', '[{"jenis":"Fidyah","harga_satuan":45000,"qty":1,"subtotal":45000},{"jenis":"Infaq / Shodaqoh","harga_satuan":100000,"qty":1,"subtotal":100000}]');

-- --------------------------------------------------------
-- Contoh relasi anggota halaqah melalui WordPress usermeta
-- --------------------------------------------------------
-- INSERT INTO `wpao_usermeta` (`user_id`, `meta_key`, `meta_value`) VALUES
-- (23, 'dsrp_group_id', '1');

COMMIT;
