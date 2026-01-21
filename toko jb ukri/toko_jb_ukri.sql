-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jan 20, 2026 at 05:27 AM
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
-- Database: `toko_jb_ukri`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin_logs`
--

CREATE TABLE `admin_logs` (
  `id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `action` varchar(100) NOT NULL,
  `target_type` varchar(50) DEFAULT NULL,
  `target_id` int(11) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `admin_messages`
--

CREATE TABLE `admin_messages` (
  `id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `notification_id` int(11) DEFAULT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `product_id` int(11) DEFAULT NULL,
  `pesan` text DEFAULT NULL,
  `dibaca` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `product_id`, `pesan`, `dibaca`, `created_at`) VALUES
(1, 4, NULL, '✅ Produk Anda telah diapprove admin dan sudah muncul di marketplace!', 0, '2026-01-04 15:59:50'),
(2, 4, NULL, '🎉 PRODUK TERJUAL!\n\n📦 sepatu shanghai\n💰 Rp 2,000,000\n👤 Pembeli: Jack Nilcolson\n📋 Order ID: TRX-20260111155733-7010\n\n💬 Hubungi pembeli via WhatsApp untuk pengiriman!', 0, '2026-01-11 14:59:13'),
(3, 5, NULL, '✅ PEMBELIAN BERHASIL!\n\n📦 sepatu shanghai\n💰 Rp 2,000,000\n👤 Penjual: Michael Revenge\n📋 Order ID: TRX-20260111155733-7010\n\n💬 Hubungi penjual via WhatsApp untuk pengiriman!', 1, '2026-01-11 14:59:13'),
(4, 8, NULL, '✅ Produk Anda telah diapprove admin dan sudah muncul di marketplace!', 0, '2026-01-11 22:13:28'),
(5, 8, NULL, '🎉 PRODUK TERJUAL!\n\n📦 nike jordan\n💰 Rp 500,000\n👤 Pembeli: Jack Nilcolson\n📋 Order ID: TRX-20260111233500-4409\n\n💬 Hubungi pembeli via WhatsApp untuk pengiriman!', 0, '2026-01-11 22:35:12'),
(6, 5, NULL, '✅ PEMBELIAN BERHASIL!\n\n📦 nike jordan\n💰 Rp 500,000\n👤 Penjual: Reivano Virgie Marcelino\n📋 Order ID: TRX-20260111233500-4409\n\n💬 Hubungi penjual via WhatsApp untuk pengiriman!', 1, '2026-01-11 22:35:12'),
(7, 8, NULL, '✅ Produk Anda telah diapprove admin dan sudah muncul di marketplace!', 0, '2026-01-11 22:39:46'),
(8, 8, NULL, '🎉 PRODUK TERJUAL!\n\n📦 baju\n💰 Rp 500,000\n👤 Pembeli: Jack Nilcolson\n📋 Order ID: TRX-20260112010148-6110\n\n💬 Hubungi pembeli via WhatsApp untuk pengiriman!', 0, '2026-01-12 00:01:58'),
(9, 5, NULL, '✅ PEMBELIAN BERHASIL!\n\n📦 baju\n💰 Rp 500,000\n👤 Penjual: Reivano Virgie Marcelino\n📋 Order ID: TRX-20260112010148-6110\n\n💬 Hubungi penjual via WhatsApp untuk pengiriman!', 1, '2026-01-12 00:01:58'),
(10, 9, NULL, '✅ Produk Anda telah diapprove admin dan sudah muncul di marketplace!', 0, '2026-01-19 14:35:27'),
(11, 5, NULL, 'Pesan dari Michael Revenge: halo min saya mau nanya', 1, '2026-01-19 15:03:29'),
(12, 4, NULL, '📩 Balasan dari Admin Jack Nilcolson:\nnanya apa', 0, '2026-01-19 16:58:37'),
(13, 4, NULL, '📩 Balasan dari Admin Jack Nilcolson:\nnanya apa', 0, '2026-01-19 17:25:26'),
(14, 4, NULL, '📩 Balasan dari Admin Jack Nilcolson:\nnanya apa', 0, '2026-01-19 17:25:35'),
(15, 4, NULL, '📩 Balasan dari Admin Jack Nilcolson:\nnanya apa', 0, '2026-01-19 17:25:53'),
(16, 4, NULL, '📩 Balasan dari Admin Jack Nilcolson:\n\nAPA', 0, '2026-01-19 17:50:13'),
(17, 5, NULL, '📤 Anda membalas ke Michael Revenge:\n\nAPA', 1, '2026-01-19 17:50:13'),
(18, 5, NULL, 'Pesan dari Asep taq: min lagi apa', 1, '2026-01-20 01:21:02'),
(19, 10, NULL, '📩 Balasan dari Admin Jack Nilcolson:\n\nlagi jelasin fitur admin', 0, '2026-01-20 01:27:06'),
(20, 5, NULL, '📤 Anda membalas ke Asep taq:\n\nlagi jelasin fitur admin', 1, '2026-01-20 01:27:06'),
(21, 10, NULL, '✅ Produk Anda \'nike jordan\' telah diapprove admin dan sudah muncul di marketplace!', 0, '2026-01-20 03:18:31'),
(22, 5, NULL, '✅ Anda telah menyetujui produk \'nike jordan\'', 1, '2026-01-20 03:18:31'),
(23, 4, NULL, '❌ Produk Anda \'nike\' telah ditolak oleh admin.\n\nAlasan: p', 0, '2026-01-20 04:04:15'),
(24, 5, NULL, '❌ Anda telah menolak produk \'nike\'', 1, '2026-01-20 04:04:15'),
(25, 4, NULL, '❌ Produk Anda \'nike\' telah ditolak oleh admin.\n\nAlasan: p', 0, '2026-01-20 04:04:19'),
(26, 5, NULL, '❌ Anda telah menolak produk \'nike\'', 1, '2026-01-20 04:04:19'),
(27, 4, NULL, '❌ Produk Anda \'nike\' telah ditolak oleh admin.\n\nAlasan: p', 0, '2026-01-20 04:04:23'),
(28, 5, NULL, '❌ Anda telah menolak produk \'nike\'', 1, '2026-01-20 04:04:23'),
(29, 5, NULL, 'Pesan dari Taufiq Rahman: min saya mau nanya', 0, '2026-01-20 04:09:01'),
(30, 9, 4, '🎉 PRODUK TERJUAL!\n\n📦 Nike Jordan\n💰 Rp 600,000\n👤 Pembeli: Taufiq Rahman\n📋 Order ID: TRX-20260120051252-2766\n💳 Metode: VIRTUAL-ACCOUNT\n\n💬 Hubungi pembeli via WhatsApp untuk pengiriman!', 0, '2026-01-20 04:13:05'),
(31, 11, 4, '✅ PEMBELIAN BERHASIL!\n\n📦 Nike Jordan\n💰 Rp 600,000\n👤 Penjual: Alamnudin\n📱 WhatsApp: 628995667841\n📋 Order ID: TRX-20260120051252-2766\n💳 Metode: VIRTUAL-ACCOUNT\n\n💬 Hubungi penjual via WhatsApp untuk pengiriman!', 0, '2026-01-20 04:13:05');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `kategori_id` int(11) DEFAULT NULL,
  `judul` varchar(200) DEFAULT NULL,
  `deskripsi` text DEFAULT NULL,
  `harga_dp` decimal(10,2) DEFAULT NULL,
  `harga_total` decimal(10,2) DEFAULT NULL,
  `stok` int(11) DEFAULT 1,
  `kondisi` enum('baru','bekas') DEFAULT 'bekas',
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `alasan_reject` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `user_id`, `kategori_id`, `judul`, `deskripsi`, `harga_dp`, `harga_total`, `stok`, `kondisi`, `status`, `alasan_reject`, `created_at`, `deleted_at`) VALUES
(1, 4, NULL, 'sepatu shanghai', 'mulus no minus', 2000000.00, 4000000.00, 1, 'bekas', '', NULL, '2025-12-30 08:12:15', NULL),
(2, 8, NULL, 'nike jordan', '', 500000.00, 1000000.00, 1, 'bekas', 'approved', NULL, '2026-01-11 22:12:50', NULL),
(3, 8, NULL, 'baju', '', 500000.00, 800000.00, 1, 'bekas', 'approved', NULL, '2026-01-11 22:39:28', NULL),
(4, 9, NULL, 'Nike Jordan', 'jordan warna ( merah, hitam, putih ) \r\nukuran 42\r\nsecond like new', 600000.00, 1200000.00, 1, 'bekas', '', NULL, '2026-01-19 14:32:34', NULL),
(5, 10, NULL, 'nike jordan', 'ukuran 42 \r\nwarna merah\r\nsecond like new', 1000000.00, 2000000.00, 1, 'bekas', 'approved', NULL, '2026-01-20 01:24:21', NULL),
(9, 11, NULL, 'baju', 'kaos putih\r\nsecond like new', 250000.00, 500000.00, 1, 'bekas', 'pending', NULL, '2026-01-20 04:10:50', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `product_categories`
--

CREATE TABLE `product_categories` (
  `id` int(11) NOT NULL,
  `nama_kategori` varchar(100) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `product_images`
--

CREATE TABLE `product_images` (
  `id` int(11) NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `nama_file` varchar(500) DEFAULT NULL,
  `urutan` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product_images`
--

INSERT INTO `product_images` (`id`, `product_id`, `nama_file`, `urutan`) VALUES
(1, 1, '6953895fa0338.jpeg', 0),
(2, 2, 'img_69642063025298.23652363.jpg', 0),
(3, 3, 'img_696426a0c3f867.96563070.jpg', 0),
(4, 4, 'img_696e4082601009.60742814.jpg', 0),
(5, 5, 'img_696ed945c28036.55524119.jpg', 0),
(9, 9, 'img_696f004a44b911.65572968.jpg', 0);

-- --------------------------------------------------------

--
-- Table structure for table `product_reviews`
--

CREATE TABLE `product_reviews` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` tinyint(1) DEFAULT 5,
  `ulasan` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `purchases`
--

CREATE TABLE `purchases` (
  `id` int(11) NOT NULL,
  `order_id` varchar(100) NOT NULL,
  `product_id` int(11) NOT NULL,
  `seller_id` int(11) NOT NULL,
  `buyer_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `status` enum('pending','completed','cancelled') DEFAULT 'completed',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `payment_method` varchar(50) DEFAULT NULL,
  `bank_name` varchar(50) DEFAULT NULL,
  `midtrans_order_id` varchar(100) DEFAULT NULL,
  `payment_status` enum('pending','settlement','expire','cancel') DEFAULT 'pending',
  `transaction_time` timestamp NULL DEFAULT NULL,
  `settlement_time` timestamp NULL DEFAULT NULL,
  `proof_file` varchar(255) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `purchases`
--

INSERT INTO `purchases` (`id`, `order_id`, `product_id`, `seller_id`, `buyer_id`, `amount`, `status`, `created_at`, `payment_method`, `bank_name`, `midtrans_order_id`, `payment_status`, `transaction_time`, `settlement_time`, `proof_file`, `updated_at`) VALUES
(1, 'TRX-20260111155733-7010', 1, 4, 5, 2000000.00, 'completed', '2026-01-11 14:59:13', NULL, NULL, NULL, 'pending', NULL, NULL, NULL, '2026-01-12 04:00:33'),
(2, 'TRX-20260111233500-4409', 2, 8, 5, 500000.00, 'completed', '2026-01-11 22:35:12', NULL, NULL, NULL, 'pending', NULL, NULL, NULL, '2026-01-12 04:00:33'),
(3, 'TRX-20260112010148-6110', 3, 8, 5, 500000.00, 'completed', '2026-01-12 00:01:58', NULL, NULL, NULL, 'pending', NULL, NULL, NULL, '2026-01-12 04:00:33'),
(4, 'TRX-20260120051252-2766', 4, 9, 11, 600000.00, 'completed', '2026-01-20 04:13:05', 'virtual-account', 'bca', 'TRX-20260120051252-2766-MIDTRANS', 'settlement', '2026-01-20 04:13:05', NULL, NULL, '2026-01-20 04:13:05');

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `id` int(11) NOT NULL,
  `kode_transaksi` varchar(50) DEFAULT NULL,
  `product_id` int(11) DEFAULT NULL,
  `buyer_id` int(11) DEFAULT NULL,
  `seller_id` int(11) DEFAULT NULL,
  `payment_method` varchar(20) DEFAULT NULL,
  `status` enum('pending','paid','confirmed','cancelled') DEFAULT 'pending',
  `amount_dp` decimal(12,2) DEFAULT NULL,
  `amount_total` decimal(12,2) DEFAULT NULL,
  `admin_fee` decimal(10,2) DEFAULT 0.00,
  `bukti_file` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `expired_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `nama` varchar(100) DEFAULT NULL,
  `nomor_wa` varchar(20) DEFAULT NULL,
  `role` enum('mahasiswa','admin') DEFAULT 'mahasiswa',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL,
  `nomor_rekening` varchar(50) DEFAULT NULL,
  `nama_bank` varchar(50) DEFAULT NULL,
  `is_admin` tinyint(1) DEFAULT 0,
  `dana_number` varchar(20) DEFAULT NULL,
  `gopay_number` varchar(20) DEFAULT NULL,
  `ovo_number` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `nama`, `nomor_wa`, `role`, `created_at`, `deleted_at`, `nomor_rekening`, `nama_bank`, `is_admin`, `dana_number`, `gopay_number`, `ovo_number`) VALUES
(4, NULL, 'michael@jbukri.com', '$2y$10$EqXmwVhIycpNaW.48Xp27eb0/kXpt.XI1emNHMWUC17pHUe4vv0Se', 'Michael Revenge', '62882001455104', 'mahasiswa', '2025-12-30 08:10:13', NULL, '20241310025', 'BCA', 0, NULL, NULL, NULL),
(5, NULL, 'jack@jbukri.com', '$2y$10$kd3JTeKvxsoO42PfXCA41eGyXObrCxQlpkw0LGhEC05nWaCNJY3pG', 'Jack Nilcolson', '0895600304793', 'admin', '2025-12-30 08:17:00', NULL, NULL, NULL, 1, NULL, NULL, NULL),
(6, NULL, 'haris@jbukri.com', '$2y$10$wFnXM6lIF33J95zO1b5tdeX6iAoIRMejKEUOkOE3skQ4gUozsZE6C', 'haris', '089612745096', 'mahasiswa', '2026-01-04 16:02:38', NULL, NULL, NULL, 0, NULL, NULL, NULL),
(8, NULL, 'reivano@jbukri.com', '$2y$10$UZAPy9GXcXGV1ZrKZ99yDehDG.0UBySmtEqUe7ZczH6/RzZ98no66', 'Reivano Virgie Marcelino', '628995667841', 'mahasiswa', '2026-01-11 22:02:14', NULL, '4380403380', 'BCA', 0, '08995667841', '08995667841', '08995667841'),
(9, NULL, 'alamnudin@jbukri.com', '$2y$10$ni1oXtShFcCkdtuvPtGxCeA4WJ7nO3/7pyqlByBtff1XAlgxXjqrm', 'Alamnudin', '628995667841', 'mahasiswa', '2026-01-19 14:25:00', NULL, '4300403380', 'BCA', 0, '0899984120', '08939498913', '089821984941'),
(10, NULL, 'asep@jbukri.com', '$2y$10$nu/NyAa4HFWfTXKMibrobebMuHpyLJYVV5hmpilIjyvNmmQsuNsly', 'Asep taq', '6219384710983', 'mahasiswa', '2026-01-20 01:18:39', NULL, '4300403380', 'BCA', 0, '0899984120', '08939498913', '089821984941'),
(11, NULL, 'taufiq@jbukri.com', '$2y$10$QxuZWKnZFQkkgE5XR7fEQ.Q6faxzdFWxHK6vIypkJbXwufD.zFKBm', 'Taufiq Rahman', '6219384710983', 'mahasiswa', '2026-01-20 04:07:10', NULL, '4300403380', 'BCA', 0, '0899984120', '08939498913', '089821984941');

-- --------------------------------------------------------

--
-- Table structure for table `user_payment_methods`
--

CREATE TABLE `user_payment_methods` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `method_type` enum('bank','dana','gopay','ovo','linkaja','shopeepay') DEFAULT 'bank',
  `account_number` varchar(50) NOT NULL,
  `account_name` varchar(100) NOT NULL,
  `bank_name` varchar(50) DEFAULT NULL,
  `is_primary` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin_logs`
--
ALTER TABLE `admin_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `admin_id` (`admin_id`);

--
-- Indexes for table `admin_messages`
--
ALTER TABLE `admin_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `admin_id` (`admin_id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `notification_id` (`notification_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_notifications_product` (`product_id`),
  ADD KEY `idx_notifications_user_id` (`user_id`),
  ADD KEY `idx_notifications_dibaca` (`dibaca`),
  ADD KEY `idx_notifications_created_at` (`created_at`),
  ADD KEY `idx_notifications_user` (`user_id`),
  ADD KEY `idx_notifications_created` (`created_at`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_products_user_id` (`user_id`),
  ADD KEY `idx_products_status` (`status`),
  ADD KEY `idx_products_created_at` (`created_at`),
  ADD KEY `fk_products_kategori` (`kategori_id`),
  ADD KEY `idx_products_user_status` (`user_id`,`status`);

--
-- Indexes for table `product_categories`
--
ALTER TABLE `product_categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `product_images`
--
ALTER TABLE `product_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `product_reviews`
--
ALTER TABLE `product_reviews`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_review` (`product_id`,`user_id`),
  ADD KEY `idx_product_id` (`product_id`),
  ADD KEY `idx_user_id` (`user_id`);

--
-- Indexes for table `purchases`
--
ALTER TABLE `purchases`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_id` (`order_id`),
  ADD KEY `idx_purchases_buyer` (`buyer_id`),
  ADD KEY `idx_purchases_product` (`product_id`),
  ADD KEY `idx_purchases_seller` (`seller_id`),
  ADD KEY `idx_purchases_created` (`created_at`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode_transaksi` (`kode_transaksi`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `buyer_id` (`buyer_id`),
  ADD KEY `seller_id` (`seller_id`),
  ADD KEY `idx_transactions_buyer_id` (`buyer_id`),
  ADD KEY `idx_transactions_seller_id` (`seller_id`),
  ADD KEY `idx_transactions_product_id` (`product_id`),
  ADD KEY `idx_transactions_status` (`status`),
  ADD KEY `idx_transactions_created_at` (`created_at`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_users_email` (`email`),
  ADD KEY `idx_users_role` (`role`);

--
-- Indexes for table `user_payment_methods`
--
ALTER TABLE `user_payment_methods`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin_logs`
--
ALTER TABLE `admin_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `admin_messages`
--
ALTER TABLE `admin_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `product_categories`
--
ALTER TABLE `product_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `product_images`
--
ALTER TABLE `product_images`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `product_reviews`
--
ALTER TABLE `product_reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `purchases`
--
ALTER TABLE `purchases`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `user_payment_methods`
--
ALTER TABLE `user_payment_methods`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `admin_logs`
--
ALTER TABLE `admin_logs`
  ADD CONSTRAINT `admin_logs_ibfk_1` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `admin_messages`
--
ALTER TABLE `admin_messages`
  ADD CONSTRAINT `admin_messages_ibfk_1` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `admin_messages_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `admin_messages_ibfk_3` FOREIGN KEY (`notification_id`) REFERENCES `notifications` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notifications_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_products_kategori` FOREIGN KEY (`kategori_id`) REFERENCES `product_categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_products_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `product_images`
--
ALTER TABLE `product_images`
  ADD CONSTRAINT `fk_product_images_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `product_images_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Constraints for table `product_reviews`
--
ALTER TABLE `product_reviews`
  ADD CONSTRAINT `fk_reviews_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_reviews_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `purchases`
--
ALTER TABLE `purchases`
  ADD CONSTRAINT `purchases_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `purchases_ibfk_2` FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `purchases_ibfk_3` FOREIGN KEY (`buyer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `transactions`
--
ALTER TABLE `transactions`
  ADD CONSTRAINT `transactions_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `transactions_ibfk_2` FOREIGN KEY (`buyer_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `transactions_ibfk_3` FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `user_payment_methods`
--
ALTER TABLE `user_payment_methods`
  ADD CONSTRAINT `fk_user_payment_methods_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
