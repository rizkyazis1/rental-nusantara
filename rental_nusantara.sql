-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 12, 2026 at 05:09 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `rental_nusantara`
--

-- --------------------------------------------------------

--
-- Table structure for table `cars`
--

CREATE TABLE `cars` (
  `id` varchar(15) NOT NULL,
  `nama_mobil` varchar(100) NOT NULL,
  `kategori` varchar(50) NOT NULL,
  `transmisi` varchar(30) NOT NULL,
  `kapasitas` varchar(20) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `harga_per_hari` int(11) NOT NULL,
  `status` enum('ready','rented') DEFAULT 'ready',
  `gambar_url` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cars`
--

INSERT INTO `cars` (`id`, `nama_mobil`, `kategori`, `transmisi`, `kapasitas`, `deskripsi`, `harga_per_hari`, `status`, `gambar_url`) VALUES
('CAR-01', 'Toyota Avanza', 'MPV Keluarga', 'Manual / AT', '7 Kursi', 'MPV keluarga irit BBM dengan kabin luas, AC double blower, cocok untuk perjalanan dalam dan luar kota.', 350000, 'ready', 'https://images.unsplash.com/photo-1549317661-bd32c8ce0db2?auto=format&fit=crop&w=600&q=80'),
('CAR-02', 'Honda Brio', 'City Car', 'Automatic', '5 Kursi', 'City car lincah dan hemat bahan bakar, sangat nyaman untuk mobilitas harian di perkotaan.', 300000, 'ready', 'https://images.unsplash.com/photo-1590362891991-f776e747a588?auto=format&fit=crop&w=600&q=80'),
('CAR-03', 'Toyota Fortuner', 'SUV Premium', 'Automatic', '7 Kursi', 'SUV tangguh berpenampilan gagah dengan interior mewah, ideal untuk perjalanan bisnis maupun medan menantang.', 950000, 'ready', 'https://images.unsplash.com/photo-1533473359331-0135ef1b58bf?auto=format&fit=crop&w=600&q=80'),
('CAR-04', 'Innova Reborn', 'MPV Executive', 'Automatic', '7 Kursi', 'MPV eksekutif dengan suspensi empuk, kabin senyap, dan ruang kaki lega untuk kenyamanan maksimal.', 650000, 'ready', 'https://images.unsplash.com/photo-1503376713356-ab23b568b546?auto=format&fit=crop&w=600&q=80'),
('CAR-05', 'Pajero Sport', 'SUV Sport', 'Automatic', '7 Kursi', 'SUV sporty bertenaga besar dengan fitur keselamatan lengkap, siap menemani perjalanan jarak jauh.', 950000, 'ready', 'https://images.unsplash.com/photo-1519641471654-76ce0107ad1b?auto=format&fit=crop&w=600&q=80'),
('CAR-06', 'Toyota Calya', 'LCGC MPV', 'Manual', '7 Kursi', 'Mobil keluarga ekonomis 7 penumpang dengan bagasi praktis dan konsumsi BBM super irit.', 275000, 'ready', 'https://images.unsplash.com/photo-1541899481282-d53bffe3c35d?auto=format&fit=crop&w=600&q=80'),
('CAR-07', 'Daihatsu Sigra', 'LCGC MPV', 'Manual', '7 Kursi', 'MPV terjangkau dengan kapasitas 7 kursi, nyaman untuk kebutuhan keluarga dan perjalanan harian.', 275000, 'ready', 'https://images.unsplash.com/photo-1552519507-da3b142c6e3d?auto=format&fit=crop&w=600&q=80');

-- --------------------------------------------------------

--
-- Table structure for table `rentals`
--

CREATE TABLE `rentals` (
  `id` varchar(20) NOT NULL,
  `user_id` int(11) NOT NULL,
  `car_id` varchar(15) NOT NULL,
  `durasi_hari` int(11) NOT NULL,
  `total_harga` int(11) NOT NULL,
  `metode_bayar` enum('Cash','QRIS','Transfer') NOT NULL,
  `promo_applied` tinyint(1) DEFAULT 0,
  `perjanjian_disetujui` tinyint(1) DEFAULT 0,
  `waktu_perjanjian` datetime DEFAULT NULL,
  `bukti_pembayaran` text DEFAULT NULL,
  `alasan_penolakan` text DEFAULT NULL,
  `waktu_persetujuan` datetime DEFAULT NULL,
  `waktu_keluar` datetime DEFAULT NULL,
  `batas_kembali` datetime DEFAULT NULL,
  `waktu_user_kembali` datetime DEFAULT NULL,
  `waktu_masuk` datetime DEFAULT NULL,
  `terlambat_hari` int(11) DEFAULT 0,
  `denda_persen` decimal(5,2) DEFAULT 0.00,
  `denda_nominal` int(11) DEFAULT 0,
  `status` enum('awaiting_payment','waiting_approval','rejected_payment','active','return_requested','completed','cancelled') DEFAULT 'waiting_approval'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `setting_key` varchar(50) NOT NULL,
  `setting_value` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('late_fee_percent', '10'),
('smtp_email', 'maulanasulthontijan@gmail.com'),
('smtp_from_name', 'Nusantara Drive');

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_otps`
--

CREATE TABLE `password_reset_otps` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `email` varchar(100) NOT NULL,
  `otp_hash` varchar(255) NOT NULL,
  `attempts` int(11) DEFAULT 0,
  `is_used` tinyint(1) DEFAULT 0,
  `expires_at` datetime NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_otp_email` (`email`,`is_used`),
  KEY `fk_password_reset_user` (`user_id`),
  CONSTRAINT `fk_password_reset_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `no_hp` varchar(20) NOT NULL,
  `no_ktp` varchar(30) DEFAULT NULL,
  `no_sim` varchar(30) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `foto_ktp` text DEFAULT NULL,
  `foto_sim` text DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('user','admin') DEFAULT 'user',
  `member_id` varchar(30) NOT NULL,
  `promo_claimed` tinyint(1) DEFAULT 0,
  `promo_used` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `nama`, `email`, `no_hp`, `password`, `role`, `member_id`, `promo_claimed`, `created_at`) VALUES
(1, 'Admin Armada', 'admin@rental.com', '081200000000', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'ADMIN-001', 0, '2026-11-12 16:09:01'),
(2, 'Kang Maul', 'maul@user.com', '081234567890', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', 'ND-2026-8801', 0, '2026-11-12 16:09:01');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `cars`
--
ALTER TABLE `cars`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `rentals`
--
ALTER TABLE `rentals`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `car_id` (`car_id`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `member_id` (`member_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `rentals`
--
ALTER TABLE `rentals`
  ADD CONSTRAINT `rentals_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `rentals_ibfk_2` FOREIGN KEY (`car_id`) REFERENCES `cars` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
