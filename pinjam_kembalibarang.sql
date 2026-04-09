-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Apr 09, 2026 at 10:11 AM
-- Server version: 8.0.30
-- PHP Version: 8.1.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `pinjam_kembalibarang`
--

-- --------------------------------------------------------

--
-- Table structure for table `barang`
--

CREATE TABLE `barang` (
  `id_barang` int NOT NULL,
  `nama_barang` varchar(100) NOT NULL,
  `jenis_barang` varchar(100) DEFAULT NULL,
  `stok` int NOT NULL,
  `foto_barang` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `barang`
--

INSERT INTO `barang` (`id_barang`, `nama_barang`, `jenis_barang`, `stok`, `foto_barang`) VALUES
(25, 'LG gram 17Z90T', 'Laptop', 60, 'img_69d6f6d61dab90.19807566.jpg'),
(26, 'LG gram Pro 17Z90SP', 'Laptop', 22, 'img_69d6f6fc6de742.69752312.jpg'),
(27, 'LG gram Pro 16Z90TP', 'Laptop', 33, 'img_69d6f75287c884.75277293.jpg'),
(28, 'Charger USB C', 'Charger Laptop', 59, 'img_69d6fb3935fa91.76512950.jpg'),
(29, 'Charger Round Barrel', 'Charger Laptop', 60, 'img_69d6fb18445605.65063333.jpg'),
(30, 'Keyboard Logitech', 'Keyboard', 14, 'img_691b167cce3668.64666125.jpg'),
(32, 'Taffware', 'Barcode Scanner', 14, 'img_69d5b68f924135.55523017.jpg'),
(33, 'Solution', 'Barcode Scanner', 15, 'img_69d5b6a36a3505.83359824.jpg'),
(34, 'Logitech', 'Wireless Presenter', 4, 'img_69d5b71fe69075.63851752.jpg'),
(35, 'Flashdisk Sandisk', 'Flashdisk', 5, 'img_69d6fccbcb4bf4.26571436.jpg'),
(36, 'LG Gram', 'Wireless Mouse', 30, 'img_69d6fd045107e9.82896048.jpg'),
(37, 'HDD Toshiba Canvio', 'Harddisk Eksternal', 11, 'img_69d6fd3fc3bbf2.20449516.png'),
(38, 'HDD SATA', 'Harddisk Eksternal', 6, 'img_69d6fd5b9ebbd2.84046852.jpg'),
(39, 'VGA', 'Kabel', 10, 'img_69d6fd9cb9d2a7.24302603.jpg'),
(40, 'HDMI', 'Kabel', 20, 'img_69d6fdb64993e7.78656543.jpg'),
(41, 'Flashdisk ROBOT', 'Flashdisk', 10, 'img_69d778bef0a190.10848773.png');

-- --------------------------------------------------------

--
-- Table structure for table `chat`
--

CREATE TABLE `chat` (
  `chat_id` int NOT NULL,
  `sender_id` int NOT NULL,
  `receiver_id` int NOT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `is_read` tinyint(1) DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `chat`
--

INSERT INTO `chat` (`chat_id`, `sender_id`, `receiver_id`, `message`, `created_at`, `is_read`) VALUES
(1, 2, 1, 'halo admin', '2026-04-06 00:47:21', 1),
(2, 1, 2, 'iya ada apa', '2026-04-06 00:50:37', 1),
(3, 1, 2, '⏰ Pengingat Pengembalian:\nBarang yang Anda pinjam akan mencapai batas waktu pengembalian besok. Kami mohon kesediaan Anda untuk segera mengembalikannya.\n\n• LG gram 17Z90T (Kembali: 07/04/2026)\n', '2026-04-06 01:07:53', 1),
(4, 3, 1, 'Halo admin, saya ingin bertanya terkait peminjaman barang.', '2026-04-07 01:52:50', 1),
(5, 1, 3, 'Halo, silakan disampaikan pertanyaannya ya, kami siap membantu.', '2026-04-07 01:53:59', 0),
(6, 1, 2, 'halo', '2026-04-08 01:28:09', 0);

-- --------------------------------------------------------

--
-- Table structure for table `peminjaman`
--

CREATE TABLE `peminjaman` (
  `peminjaman_id` int NOT NULL,
  `user_id` int NOT NULL,
  `id_barang` int NOT NULL,
  `asset_no` varchar(50) DEFAULT NULL,
  `no_seri` varchar(100) DEFAULT NULL,
  `tanggal_pinjam` date NOT NULL,
  `tanggal_kembali` date DEFAULT NULL,
  `alasan_peminjaman` text,
  `alasan_penolakan` text,
  `status` enum('menunggu','disetujui','ditolak','dikembalikan') DEFAULT 'menunggu',
  `foto_peminjaman` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `peminjaman`
--

INSERT INTO `peminjaman` (`peminjaman_id`, `user_id`, `id_barang`, `asset_no`, `no_seri`, `tanggal_pinjam`, `tanggal_kembali`, `alasan_peminjaman`, `alasan_penolakan`, `status`, `foto_peminjaman`) VALUES
(10, 2, 25, 'LAP-004', 'LGG-2025A', '2025-10-26', '2025-10-27', NULL, NULL, 'dikembalikan', 'foto_peminjaman/pinjam_20251026_150915_2_10.jpg'),
(11, 7, 28, 'AST-ELC-2025-015', 'SN-TYPEC-2458796', '2025-10-28', '2025-10-28', NULL, NULL, 'dikembalikan', 'foto_peminjaman/pinjam_20251028_032559_7_11.jpg'),
(12, 3, 26, 'IT-2025-001', 'LG17Z90SP', '2025-10-28', '2025-10-28', 'Untuk pelatihan atau workshop internal', NULL, 'dikembalikan', 'foto_peminjaman/pinjam_20251028_144445_3_12.jpg'),
(13, 4, 27, 'IT-LAP-023', 'LGA16Z90TP-23045', '2025-10-29', '2025-10-31', 'Laptop pribadi sedang dalam perbaikan', NULL, 'dikembalikan', 'foto_peminjaman/pinjam_20251029_052633_4_13.jpg'),
(14, 2, 30, 'ITKBLOGI023', 'LGT-KB-7F23P9', '2025-11-14', '2025-11-14', 'sedang dibutuhkan sebagai pengganti sementara agar pekerjaan tetap berjalan lancar.', NULL, 'dikembalikan', 'foto_peminjaman/pinjam_20251114_131059_2_14.jpg'),
(16, 2, 27, 'LGEIN-LAPT-027-2025', 'LGLAP127', '2025-11-16', '2025-11-20', 'laptop saya sedang diganti keyboardnya', NULL, 'dikembalikan', 'foto_peminjaman/pinjam_20251117_012348_2_16.jpg'),
(17, 6, 28, 'LGEIN-CHA-0001', 'CHG-123', '2025-11-17', '2025-11-19', 'untuk rapat', NULL, 'disetujui', 'foto_peminjaman/pinjam_20251117_132009_6_17.jpg'),
(18, 2, 29, 'LGEIN-CHA-0002', 'CHG-125', '2025-11-18', '2025-11-18', 'untuk charger laptop', NULL, 'dikembalikan', 'foto_peminjaman/pinjam_20251120_142657_2_18.jpg'),
(19, 7, 29, 'LGEIN-CHA-0008', 'LGG-2025A', '2025-12-03', '2025-12-13', 'untuk charger laptop', NULL, 'dikembalikan', 'foto_peminjaman/pinjam_20260408_045050_7_19.jpg'),
(20, 2, 28, 'LGEIN-CHA-0004', 'CHG-123', '2026-02-05', '2026-02-07', 'untuk mengisi batrai laptop', NULL, 'dikembalikan', 'foto_peminjaman/pinjam_20260205_032151_2_20.jpg'),
(21, 2, 28, 'LGEIN-CHA-0005', 'CHG-123', '2026-03-30', '2026-03-31', 'untuk rapat', NULL, 'dikembalikan', 'foto_peminjaman/pinjam_20260330_045006_2_21.jpg'),
(22, 2, 25, NULL, NULL, '2026-04-06', '2026-04-07', 'Test untuk reminder system', NULL, 'dikembalikan', 'foto_peminjaman/pinjam_20260406_030926_2_22.jpg'),
(23, 2, 25, NULL, NULL, '2026-04-01', '2026-04-06', 'Test untuk hari H reminder system', NULL, 'dikembalikan', 'foto_peminjaman/pinjam_20260406_030948_2_23.jpg'),
(24, 2, 25, NULL, NULL, '2026-03-27', '2026-04-03', 'Test untuk overdue reminder system', NULL, 'dikembalikan', 'foto_peminjaman/pinjam_20260406_030958_2_24.jpg'),
(25, 2, 28, 'LGEIN-CHA-0007', 'CHG-123', '2026-04-07', '2026-04-07', '', NULL, 'dikembalikan', 'foto_peminjaman/pinjam_20260407_034927_2_25.jpg'),
(26, 2, 30, 'LGEIN-KEY-0001', 'KB-001', '2026-04-07', '2026-04-07', 'untuk pengganti keyboard rusak sementara', NULL, 'dikembalikan', 'foto_peminjaman/pinjam_20260408_145259_2_26.jpg'),
(27, 8, 32, 'LGEIN-BAR-0001', 'QR-80W', '2026-04-08', '2026-04-09', 'Untuk mempercepat dan mempermudah input data barang secara akurat.', NULL, 'disetujui', 'foto_peminjaman/pinjam_20260409_013739_8_27.jpg'),
(28, 7, 40, 'LGEIN-KAB-0001', 'HDMI-001', '2026-04-09', '2026-04-11', 'Untuk menghubungkan laptop ke monitor/proyektor saat presentasi', NULL, 'dikembalikan', 'foto_peminjaman/pinjam_20260409_013232_7_28.jpg'),
(29, 3, 30, 'LGEIN-KEY-0003', 'KYBL-34', '2026-04-09', '2026-04-11', 'Untuk menunjang pekerjaan karena keyboard pribadi tidak tersedia / bermasalah', NULL, 'disetujui', NULL),
(30, 2, 27, 'LGEIN-LAP-0005', 'LGG-2026A', '2026-04-09', '2026-04-11', 'untuk pengganti laptop yang sedang di update', NULL, 'dikembalikan', 'foto_peminjaman/pinjam_20260409_041309_2_30.jpg'),
(31, 9, 37, 'LGEIN-HAR-0001', 'HDT-231', '2026-04-09', '2026-04-14', 'Untuk memindahkan file berukuran besar antar perangkat', NULL, 'dikembalikan', 'foto_peminjaman/pinjam_20260409_035153_9_31.png'),
(32, 2, 38, 'LGEIN-HAR-0008', 'HAR-234', '2026-04-09', '2026-04-11', 'untuk memindahkan data', NULL, 'disetujui', NULL),
(33, 2, 38, 'LGEIN-HAR-0004', 'HAR-111', '2026-04-09', '2026-04-11', 'untuk memindahkan data', NULL, 'disetujui', NULL),
(34, 9, 28, 'LGEIN-CHA-0009', 'USB-111', '2026-04-09', '2026-04-11', 'untuk mengganti sementara charger yang rusak', NULL, 'dikembalikan', 'foto_peminjaman/pinjam_20260409_042156_9_34.jpg'),
(35, 9, 36, 'LGEIN-WIR-0002', 'LGG-233', '2026-04-09', '2026-04-09', '', NULL, 'dikembalikan', 'foto_peminjaman/pinjam_20260409_043333_9_35.jpg'),
(36, 9, 39, 'LGEIN-KAB-0002', 'VGA-11', '2026-04-09', '2026-04-11', 'untuk presentasi', NULL, 'dikembalikan', 'foto_peminjaman/pinjam_20260409_043947_9_36.jpg'),
(37, 9, 27, 'LGEIN-LAP-0007', 'LGG-205A', '2026-04-09', '2026-04-11', '', NULL, 'dikembalikan', 'foto_peminjaman/pinjam_20260409_044827_9_37.jpg'),
(38, 9, 37, 'LGEIN-HAR-0010', 'HAR-111', '2026-04-09', '2026-04-11', '', NULL, 'dikembalikan', 'foto_peminjaman/pinjam_20260409_045601_9_38.png'),
(39, 9, 32, 'LGEIN-BAR-0002', 'BR-222', '2026-04-09', '2026-04-17', 'untuk scan produk', NULL, 'dikembalikan', 'foto_peminjaman/pinjam_20260409_050056_9_39.jpg'),
(40, 9, 26, 'LGEIN-LAP-0009', 'LG-2045', '2026-04-09', '2026-04-11', '', NULL, 'dikembalikan', 'foto_peminjaman/pinjam_20260409_050759_9_40.jpg'),
(41, 9, 26, 'LGEIN-LAP-0011', 'LG-2047', '2026-04-09', '2026-04-10', 'untuk mengganti laptop yang sedang diupdate', NULL, 'dikembalikan', 'foto_peminjaman/pinjam_20260409_052225_9_41.jpg'),
(42, 9, 34, 'LGEIN-WIR-0005', 'LWR-22', '2026-04-09', '2026-04-11', 'untuk rapat', NULL, 'dikembalikan', 'foto_peminjaman/pinjam_20260409_052800_9_42.jpg'),
(43, 9, 26, 'LGEIN-LAP-0013', 'LGG-65', '2026-04-09', '2026-04-25', '', NULL, 'dikembalikan', 'foto_peminjaman/pinjam_20260409_053656_9_43.jpg'),
(44, 9, 27, 'LGEIN-LAP-0015', 'LGG-78', '2026-04-09', '2026-04-11', '', NULL, 'dikembalikan', 'foto_peminjaman/pinjam_20260409_054335_9_44.jpg'),
(45, 9, 34, 'LGEIN-WIR-0009', 'LGW-87', '2026-04-09', '2026-04-11', '', NULL, 'dikembalikan', 'foto_peminjaman/pinjam_20260409_054837_9_45.jpg'),
(46, 9, 37, 'LGEIN-HAR-0013', 'HDT-46', '2026-04-10', '2026-04-11', 'untuk memindahkan data', NULL, 'dikembalikan', 'foto_peminjaman/pinjam_20260409_060012_9_46.png'),
(47, 10, 39, 'LGEIN-KAB-0003', 'ITW-002', '2026-04-09', '2026-04-10', 'Kabel VGA di ruangan rusak', NULL, 'dikembalikan', 'foto_peminjaman/pinjam_20260409_061949_10_47.jpg'),
(48, 9, 35, 'LGEIN-FLA-0001', 'FLS-233', '2026-04-09', '2026-04-11', 'Untuk memindahkan data', NULL, 'dikembalikan', 'foto_peminjaman/pinjam_20260409_094300_9_48.jpg'),
(49, 9, 28, 'LGEIN-CHA-0010', 'CHG-837', '2026-04-09', '2026-04-10', 'Untuk charger laptop', NULL, 'dikembalikan', 'foto_peminjaman/pinjam_20260409_095208_9_49.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `pengembalian`
--

CREATE TABLE `pengembalian` (
  `pengembalian_id` int NOT NULL,
  `peminjaman_id` int NOT NULL,
  `tanggal_pengembalian` date NOT NULL,
  `status` enum('menunggu','diterima','ditolak') DEFAULT 'menunggu',
  `foto_pengembalian` varchar(500) DEFAULT NULL,
  `catatan_admin` text
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `pengembalian`
--

INSERT INTO `pengembalian` (`pengembalian_id`, `peminjaman_id`, `tanggal_pengembalian`, `status`, `foto_pengembalian`, `catatan_admin`) VALUES
(5, 10, '2025-10-27', 'diterima', 'foto_pengembalian/img_68ff1ae9cb2e15.08680318.jpg', 'oke'),
(6, 11, '2025-10-28', 'diterima', 'foto_pengembalian/img_690067343ee0a9.68842464.jpg', 'barang oke'),
(7, 12, '2025-10-29', 'diterima', 'foto_pengembalian/img_69019dfa4c6565.69313160.jpg', 'oke'),
(8, 13, '2025-10-29', 'diterima', 'foto_pengembalian/img_6901abb48c9394.56202943.jpg', 'oke'),
(9, 14, '2025-11-16', 'diterima', 'foto_pengembalian/img_6919ef8e35bc35.78575354.jpg', 'barang oke'),
(10, 16, '2025-11-17', 'diterima', 'foto_pengembalian/img_691ac49c74fc26.92754516.jpg', 'barang baik'),
(12, 18, '2025-11-20', 'diterima', 'foto_pengembalian/img_691f2540312736.57809989.jpg', ''),
(13, 20, '2026-02-05', 'diterima', 'foto_pengembalian/img_69840ce6c61357.37151038.jpg', 'Bagus'),
(14, 21, '2026-03-30', 'diterima', 'foto_pengembalian/img_69ca0114cd1996.83011814.jpg', ''),
(15, 24, '2026-04-06', 'diterima', 'foto_pengembalian/img_69d3241ed11ad2.34553940.jpg', ''),
(16, 23, '2026-04-06', 'diterima', 'foto_pengembalian/img_69d324289e9852.65290746.jpg', ''),
(17, 22, '2026-04-06', 'diterima', 'foto_pengembalian/img_69d32431dab707.05206600.jpg', ''),
(18, 25, '2026-04-07', 'diterima', 'foto_pengembalian/img_69d47f06659c53.03174961.jpg', ''),
(19, 19, '2026-04-08', 'diterima', 'foto_pengembalian/img_69d5deb299f841.10377662.jpg', ''),
(20, 26, '2026-04-08', 'diterima', 'foto_pengembalian/img_69d66bd4efd2b7.33644210.jpg', 'baik'),
(21, 28, '2026-04-09', 'diterima', 'foto_pengembalian/img_69d701c7b7b0e9.54192250.jpg', 'Tidak ada yang rusak'),
(22, 31, '2026-04-09', 'diterima', 'foto_pengembalian/img_69d7227a173056.95721945.png', 'baik'),
(23, 30, '2026-04-09', 'diterima', 'foto_pengembalian/img_69d7277403bbe3.24182843.jpg', 'barang baik'),
(24, 34, '2026-04-09', 'diterima', 'foto_pengembalian/img_69d729d1716463.82309421.jpg', ''),
(25, 35, '2026-04-09', 'diterima', 'foto_pengembalian/img_69d72c26ce14c6.17951423.jpg', 'baik'),
(26, 36, '2026-04-09', 'diterima', 'foto_pengembalian/img_69d72e7d30b3c2.72740448.jpg', ''),
(27, 37, '2026-04-09', 'diterima', 'foto_pengembalian/img_69d72fab080848.86133017.jpg', 'Baik'),
(28, 38, '2026-04-09', 'diterima', 'foto_pengembalian/img_69d73168650886.28484080.png', ''),
(29, 39, '2026-04-09', 'diterima', 'foto_pengembalian/img_69d73294a2b4e3.54916711.jpg', ''),
(30, 40, '2026-04-09', 'diterima', 'foto_pengembalian/img_69d7343aafca79.52076810.jpg', ''),
(31, 41, '2026-04-09', 'diterima', 'foto_pengembalian/img_69d737ac43d4d5.39697856.jpg', ''),
(32, 42, '2026-04-09', 'diterima', 'foto_pengembalian/img_69d739559ad874.31907596.jpg', ''),
(33, 43, '2026-04-09', 'diterima', 'foto_pengembalian/img_69d73b8987f4f1.99575358.jpg', ''),
(34, 44, '2026-04-09', 'diterima', 'foto_pengembalian/img_69d73c95249a17.04619628.jpg', ''),
(35, 45, '2026-04-09', 'diterima', 'foto_pengembalian/img_69d73dc4a22655.22601388.jpg', ''),
(36, 46, '2026-04-09', 'diterima', 'foto_pengembalian/img_69d74075449487.64219875.png', ''),
(37, 47, '2026-04-09', 'diterima', 'foto_pengembalian/img_69d745121a0284.25913391.jpg', 'Kondisi barang kembali dengan baik'),
(38, 48, '2026-04-09', 'diterima', 'foto_pengembalian/img_69d774f96950d1.42700613.jpg', 'baik'),
(39, 49, '2026-04-09', 'diterima', 'foto_pengembalian/img_69d776daae6ad6.80902311.jpg', 'barang baik');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int NOT NULL,
  `nama` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','user') DEFAULT 'user',
  `divisi` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `status` enum('aktif','nonaktif') DEFAULT 'aktif',
  `freeze_end` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `nama`, `email`, `password`, `role`, `divisi`, `status`, `freeze_end`) VALUES
(1, 'Budi Santoso', 'budi.santoso@company.com', 'admin01\r\n', 'admin', 'IT', 'aktif', NULL),
(2, 'Siti Aisyah', 'siti.aisyah@company.com', 'user123', 'user', 'HRD', 'aktif', NULL),
(3, 'Andi Pratama', 'andi.pratama@company.com', 'user123', 'user', 'Finance', 'aktif', NULL),
(4, 'Rina Marlina', 'rina.marlina@company.com', 'user123', 'user', 'Marketing', 'aktif', NULL),
(5, 'Dedi Saputra', 'dedi.saputra@company.com', 'user123', 'user', 'Production', 'aktif', NULL),
(6, 'Lina Kurniawati', 'lina.kurniawati@company.com', 'user123', 'user', 'Quality Control', 'nonaktif', '2026-04-23'),
(7, 'Raidan Maulana', 'raidan.maulana@company.com', 'user123', 'user', 'Quality Control', 'aktif', NULL),
(8, 'Enggal Pangestu', 'enggalpangestu@gmail.com', 'user123', 'user', 'R&D', 'nonaktif', '2026-04-23'),
(9, 'Rakha Fadillah', 'rakhafadillah@gmail.com', 'user123', 'user', 'R&D', 'aktif', NULL),
(10, 'Karina Putri', 'karinaputri@gmail.com', 'user123', 'user', 'HRD', 'aktif', NULL),
(11, 'Rachel', 'rachel@gmail.com', 'user123', 'user', 'HRD', 'aktif', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `barang`
--
ALTER TABLE `barang`
  ADD PRIMARY KEY (`id_barang`);

--
-- Indexes for table `chat`
--
ALTER TABLE `chat`
  ADD PRIMARY KEY (`chat_id`),
  ADD KEY `idx_receiver_created` (`receiver_id`,`created_at`),
  ADD KEY `idx_sender_created` (`sender_id`,`created_at`);

--
-- Indexes for table `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD PRIMARY KEY (`peminjaman_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `id_barang` (`id_barang`);

--
-- Indexes for table `pengembalian`
--
ALTER TABLE `pengembalian`
  ADD PRIMARY KEY (`pengembalian_id`),
  ADD KEY `peminjaman_id` (`peminjaman_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `barang`
--
ALTER TABLE `barang`
  MODIFY `id_barang` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=42;

--
-- AUTO_INCREMENT for table `chat`
--
ALTER TABLE `chat`
  MODIFY `chat_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `peminjaman`
--
ALTER TABLE `peminjaman`
  MODIFY `peminjaman_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=50;

--
-- AUTO_INCREMENT for table `pengembalian`
--
ALTER TABLE `pengembalian`
  MODIFY `pengembalian_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=40;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `chat`
--
ALTER TABLE `chat`
  ADD CONSTRAINT `chat_ibfk_1` FOREIGN KEY (`sender_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `chat_ibfk_2` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD CONSTRAINT `peminjaman_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `peminjaman_ibfk_2` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`) ON DELETE CASCADE;

--
-- Constraints for table `pengembalian`
--
ALTER TABLE `pengembalian`
  ADD CONSTRAINT `pengembalian_ibfk_1` FOREIGN KEY (`peminjaman_id`) REFERENCES `peminjaman` (`peminjaman_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
