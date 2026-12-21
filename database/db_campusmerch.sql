-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 21, 2026 at 03:49 PM
-- Server version: 8.0.30
-- PHP Version: 8.3.26

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_campusmerch`
--

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int NOT NULL,
  `kode_order` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` int NOT NULL,
  `metode_ambil` enum('ambil_kampus','kirim_kurir') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `metode_bayar` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'qris',
  `nomor_va` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `alamat_pengiriman` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `total_harga` decimal(12,2) NOT NULL,
  `bukti_bayar` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status_bayar` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'BelumBayar',
  `status_pesanan` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'MenungguPembayaran',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `kode_order`, `user_id`, `metode_ambil`, `metode_bayar`, `nomor_va`, `alamat_pengiriman`, `total_harga`, `bukti_bayar`, `status_bayar`, `status_pesanan`, `created_at`) VALUES
(7, 'ORD-20261221-9180', 8, 'ambil_kampus', 'qris', NULL, 'Ambil di Sekretariat Kampus', '100000.00', 'PAY_ORD-20261221-9180_7beb47c1.png', 'Lunas', 'DiprosesProduksi', '2026-12-21 12:14:30'),
(8, 'ORD-20261221-6517', 9, 'ambil_kampus', 'qris', NULL, 'Ambil di Sekretariat Kampus', '25000.00', 'PAY_ORD-20261221-6517_d8b2dafa.png', 'Lunas', 'DiprosesProduksi', '2026-12-21 12:27:22');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int NOT NULL,
  `order_id` int NOT NULL,
  `variant_id` int NOT NULL,
  `qty` int NOT NULL,
  `subtotal` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `variant_id`, `qty`, `subtotal`) VALUES
(5, 7, 6, 1, '100000.00'),
(6, 8, 4, 1, '25000.00');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int NOT NULL,
  `nama_produk` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `deskripsi` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `kategori` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tipe` enum('ready_stock','pre_order') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `harga` decimal(12,2) NOT NULL,
  `target_kuota_po` int DEFAULT '0',
  `tgl_tutup_po` date DEFAULT NULL,
  `foto` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `nama_produk`, `deskripsi`, `kategori`, `tipe`, `harga`, `target_kuota_po`, `tgl_tutup_po`, `foto`) VALUES
(1, 'PDH Angkatan FIK 2026', 'Bahan American Drill kuat, anti kusut, potongan rapih', 'Apparel', 'pre_order', '200000.00', 100, '2027-01-31', 'PROD_1796821436_557.jpeg'),
(2, 'Lanyard & Card Holder Kampus', 'Bahan tisu lembut printing 2 sisi', 'Aksesoris', 'ready_stock', '25000.00', 0, NULL, 'PROD_1796821501_850.jpeg'),
(3, 'Kaos Angkatan FIK 2026', 'Bahan Cotton Combed 30s lembut & adem', 'Pakaian', 'pre_order', '100000.00', 50, '2027-01-10', 'PROD_1796820724_558.jpeg');

-- --------------------------------------------------------

--
-- Table structure for table `product_variants`
--

CREATE TABLE `product_variants` (
  `id` int NOT NULL,
  `product_id` int NOT NULL,
  `ukuran` varchar(15) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `stok` int DEFAULT '0',
  `kuota_terkumpul` int DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `product_variants`
--

INSERT INTO `product_variants` (`id`, `product_id`, `ukuran`, `stok`, `kuota_terkumpul`) VALUES
(1, 1, 'M', 0, 0),
(2, 1, 'L', 0, 0),
(3, 1, 'XL', 0, 0),
(4, 2, 'All Size', 48, 0),
(5, 3, 'M', 0, 0),
(6, 3, 'L', 0, 2),
(7, 3, 'XS', 0, 0),
(8, 3, 'S', 0, 0),
(9, 3, 'XL', 0, 0),
(10, 3, 'XLL', 0, 0),
(11, 1, 'S', 0, 0),
(12, 1, 'XS', 0, 0),
(13, 1, 'XXL', 0, 0);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `nama_lengkap` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nim` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `no_wa` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('mahasiswa','admin') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'mahasiswa',
  `foto` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `nama_lengkap`, `nim`, `email`, `no_wa`, `password`, `role`, `foto`) VALUES
(1, 'Admin BEM Merch', '00000000', 'admin@campus.ac.id', '081298870653', '$2y$10$cu9kg4wAOk.eZg3hmlarFeR5Pv0TDxBwUaHN3l7tsl90UMN4c7h46', 'admin', 'AVATAR_1_1797674335.jpg'),
(2, 'Budi Santoso', '2201020304', 'budi@student.ac.id', '081200000002', '$2y$10$cu9kg4wAOk.eZg3hmlarFeR5Pv0TDxBwUaHN3l7tsl90UMN4c7h46', 'mahasiswa', NULL),
(8, 'Afwan Algifari', '24616255204568', 'afwan@campus.ac.id', '085741456688', '$2y$10$Zit5V62NppLFGS6ksHb3Yea7qTjws7RCzbQhmSghLBWe5m.PBuLvG', 'mahasiswa', NULL),
(9, 'zahra tyas', '23416255206589', 'zahra@campus.ac.id', '081261253211', '$2y$10$N8DQ./t9OawxMfMAHzVq.OT.g/pjfB/VtgMoVFUpnwuhVdHlWIIva', 'mahasiswa', NULL),
(10, 'Rama Alfarizi', '24416255101010', 'rama@campus.ac.id', '085770281016', '$2y$10$DyN3f4oBVXaS.L0k18he4ekKnvZ2oALsQbQ9CxiwKokW2Ymvpyx56', 'mahasiswa', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode_order` (`kode_order`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `variant_id` (`variant_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `product_variants`
--
ALTER TABLE `product_variants`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `product_variants`
--
ALTER TABLE `product_variants`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`id`);

--
-- Constraints for table `product_variants`
--
ALTER TABLE `product_variants`
  ADD CONSTRAINT `product_variants_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
