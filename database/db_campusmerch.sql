-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 23, 2026 at 03:45 AM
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
  `kode_order` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` int NOT NULL,
  `metode_ambil` enum('ambil_kampus','kirim_kurir') COLLATE utf8mb4_unicode_ci NOT NULL,
  `metode_bayar` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'qris',
  `nomor_va` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `alamat_pengiriman` text COLLATE utf8mb4_unicode_ci,
  `total_harga` decimal(12,2) NOT NULL,
  `bukti_bayar` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status_bayar` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'BelumBayar',
  `status_pesanan` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'MenungguPembayaran',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `kode_order`, `user_id`, `metode_ambil`, `metode_bayar`, `nomor_va`, `alamat_pengiriman`, `total_harga`, `bukti_bayar`, `status_bayar`, `status_pesanan`, `created_at`) VALUES
(2, 'ORD-20261221-4564', 3, 'ambil_kampus', 'qris', NULL, 'Ambil di Sekretariat Kampus', '100000.00', 'PAY_ORD-20261221-4564_1fc4363e.png', 'Lunas', 'DiprosesProduksi', '2026-12-21 16:54:23');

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
(2, 2, 5, 1, '100000.00');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int NOT NULL,
  `nama_produk` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `deskripsi` text COLLATE utf8mb4_unicode_ci,
  `kategori` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tipe` enum('ready_stock','pre_order') COLLATE utf8mb4_unicode_ci NOT NULL,
  `harga` decimal(12,2) NOT NULL,
  `target_kuota_po` int DEFAULT '0',
  `tgl_tutup_po` date DEFAULT NULL,
  `foto` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `nama_produk`, `deskripsi`, `kategori`, `tipe`, `harga`, `target_kuota_po`, `tgl_tutup_po`, `foto`) VALUES
(1, 'PDH Angkatan FIK 2026', 'Bahan American Drill kuat, anti kusut, potongan rapih', 'Apparel', 'pre_order', '200000.00', 100, '2027-01-31', 'PROD_1797871500_edd4e540.jpg'),
(2, 'Lanyard & Card Holder Kampus', 'Bahan tisu lembut printing 2 sisi', 'Aksesoris', 'ready_stock', '25000.00', 0, NULL, 'PROD_1797871476_30858559.jpg'),
(3, 'Kaos Angkatan FIK 2026', 'Bahan Cotton Combed 30s lembut & adem', 'Pakaian', 'pre_order', '100000.00', 100, '2027-01-21', 'PROD_1797871440_9c92dc96.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `product_variants`
--

CREATE TABLE `product_variants` (
  `id` int NOT NULL,
  `product_id` int NOT NULL,
  `ukuran` varchar(15) COLLATE utf8mb4_unicode_ci NOT NULL,
  `stok` int DEFAULT '0',
  `kuota_terkumpul` int DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `product_variants`
--

INSERT INTO `product_variants` (`id`, `product_id`, `ukuran`, `stok`, `kuota_terkumpul`) VALUES
(1, 1, 'M', 10, 12),
(2, 1, 'L', 10, 15),
(3, 1, 'XL', 10, 2),
(4, 2, 'All Size', 50, 0),
(5, 3, 'M', 10, 1),
(6, 3, 'XXL', 10, 0),
(7, 3, 'L', 10, 0),
(8, 3, 'XL', 10, 0),
(9, 3, 'S', 10, 0),
(10, 1, 'XXL', 10, 0),
(11, 1, 'S', 10, 0);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `nama_lengkap` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nim` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `no_wa` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('mahasiswa','admin') COLLATE utf8mb4_unicode_ci DEFAULT 'mahasiswa',
  `foto` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `nama_lengkap`, `nim`, `email`, `no_wa`, `password`, `role`, `foto`) VALUES
(1, 'Admin BEM Merch', '00000000', 'admin@campus.ac.id', '081200000001', '$2y$10$8Xp6z90/5hCBZR2SXQOugONlyxp4uE0IufODykuW8h0xMDp5gK6nG', 'admin', NULL),
(2, 'Budi Santoso', '2201020304', 'budi@student.ac.id', '081200000002', '$2y$10$8Xp6z90/5hCBZR2SXQOugONlyxp4uE0IufODykuW8h0xMDp5gK6nG', 'mahasiswa', NULL),
(3, 'Afwan Alfarizi', '24416255301026', 'afwan@campus.ac.id', '085770244654', '$2y$10$WdTHQJj005z6HQQNWlM6B.edaQ63Wmyuwiz9DIBe37cwmCYD0Wl.G', 'mahasiswa', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode_order` (`kode_order`),
  ADD KEY `idx_status_bayar` (`status_bayar`),
  ADD KEY `idx_status_pesanan` (`status_pesanan`),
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
  ADD UNIQUE KEY `nim` (`nim`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `product_variants`
--
ALTER TABLE `product_variants`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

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
