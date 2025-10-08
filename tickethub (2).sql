-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 17, 2025 at 02:04 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+03:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `tickethub`
--

-- --------------------------------------------------------

--
-- Table structure for table `live_chats`
--

CREATE TABLE `live_chats` (
  `id` int(11) NOT NULL,
  `user_identifier` varchar(255) NOT NULL COMMENT 'User ID if registered, session_id if guest',
  `is_guest` tinyint(1) NOT NULL DEFAULT 1,
  `guest_name` varchar(100) DEFAULT NULL,
  `guest_email` varchar(100) DEFAULT NULL,
  `admin_id` int(11) DEFAULT NULL COMMENT 'ID of admin who picked up the chat',
  `status` enum('waiting','active','closed_by_user','closed_by_admin','closed_by_timeout') NOT NULL DEFAULT 'waiting',
  `first_message_preview` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_user_activity` timestamp NULL DEFAULT NULL,
  `last_admin_activity` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `live_chats`
--

INSERT INTO `live_chats` (`id`, `user_identifier`, `is_guest`, `guest_name`, `guest_email`, `admin_id`, `status`, `first_message_preview`, `created_at`, `last_user_activity`, `last_admin_activity`, `updated_at`) VALUES
(17, '5', 0, NULL, NULL, NULL, 'waiting', 'good morning', '2025-05-17 11:52:47', '2025-05-17 11:52:47', NULL, '2025-05-17 11:52:47');

-- --------------------------------------------------------

--
-- Table structure for table `live_chat_messages`
--

CREATE TABLE `live_chat_messages` (
  `id` int(11) NOT NULL,
  `chat_id` int(11) NOT NULL,
  `sender_id` varchar(255) NOT NULL COMMENT 'User identifier or Admin User ID',
  `sender_type` enum('user','admin') NOT NULL,
  `message_text` text NOT NULL,
  `timestamp` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `live_chat_messages`
--

INSERT INTO `live_chat_messages` (`id`, `chat_id`, `sender_id`, `sender_type`, `message_text`, `timestamp`) VALUES
(53, 17, '5', 'user', 'good morning', '2025-05-17 11:52:47');

-- --------------------------------------------------------

--
-- Table structure for table `purchased_tickets`
--

CREATE TABLE `purchased_tickets` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `ticket_level_id_ref` int(11) DEFAULT NULL,
  `ticket_level_id` varchar(50) NOT NULL,
  `ticket_level_name` varchar(100) NOT NULL,
  `purchase_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `amount_paid` decimal(10,2) NOT NULL,
  `daily_profit_percentage_at_purchase` decimal(5,4) DEFAULT 0.0200,
  `mpesa_transaction_code` varchar(25) DEFAULT NULL COMMENT 'M-Pesa transaction code submitted by user',
  `mpesa_phone_number` varchar(15) DEFAULT NULL,
  `mpesa_transaction_id` varchar(100) DEFAULT NULL,
  `status` enum('awaiting','active','expired','cancelled','used') DEFAULT 'awaiting' COMMENT 'Status of the purchased ticket',
  `is_active_for_coins` int(1) NOT NULL DEFAULT 0,
  `coin_reward_start_date` date DEFAULT NULL,
  `coin_reward_end_date` date DEFAULT NULL,
  `days_coins_claimed` int(11) NOT NULL DEFAULT 0,
  `total_coin_days` int(11) NOT NULL DEFAULT 20,
  `admin_notes` text DEFAULT NULL COMMENT 'Notes from admin during confirmation or rejection',
  `confirmed_by_admin_id` int(11) UNSIGNED DEFAULT NULL COMMENT 'ID of the admin who confirmed/rejected',
  `confirmed_at` datetime DEFAULT NULL COMMENT 'Timestamp when the deposit was confirmed/rejected',
  `last_claim_date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `purchased_tickets`
--

INSERT INTO `purchased_tickets` (`id`, `user_id`, `ticket_level_id_ref`, `ticket_level_id`, `ticket_level_name`, `purchase_date`, `amount_paid`, `daily_profit_percentage_at_purchase`, `mpesa_transaction_code`, `mpesa_phone_number`, `mpesa_transaction_id`, `status`, `is_active_for_coins`, `coin_reward_start_date`, `coin_reward_end_date`, `days_coins_claimed`, `total_coin_days`, `admin_notes`, `confirmed_by_admin_id`, `confirmed_at`, `last_claim_date`) VALUES
(27, 2, NULL, '12', 'Elite Miner IV', '2025-05-15 21:23:24', 100000.00, 0.1200, 'RG823ABC56', NULL, NULL, 'active', 1, NULL, '2025-06-05', 2, 20, 'Confirmed by Admin #2 on 2025-05-16 00:23:43. Ref: RG823ABC56. Admin provided notes: RG823ABC56', 2, '2025-05-16 01:23:43', '2025-05-17'),
(28, 3, NULL, '6', 'Silver Miner Pro', '2025-05-16 11:17:58', 3000.00, 0.0900, 'RG823ABCD7', NULL, NULL, 'active', 1, NULL, '2025-06-05', 1, 20, 'Confirmed by Admin #2 on 2025-05-16 14:18:21. Ref: RG823ABCD7. Admin provided notes: ', 2, '2025-05-16 15:18:21', '2025-05-16'),
(29, 1, NULL, '6', 'Silver Miner Pro', '2025-05-17 09:31:08', 3000.00, 0.0900, 'RG823ABCDE', NULL, NULL, 'active', 1, NULL, '2025-06-06', 0, 20, 'Confirmed by Admin #2 on 2025-05-17 13:46:02. Ref: RG823ABCDE. Admin provided notes: RG823ABCDE', 2, '2025-05-17 14:46:02', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `ticket_levels`
--

CREATE TABLE `ticket_levels` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `daily_profit_percentage` decimal(5,4) DEFAULT 0.0200,
  `description` text DEFAULT NULL,
  `icon_class` varchar(50) DEFAULT NULL,
  `category` varchar(50) DEFAULT 'Pro',
  `features_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`features_json`)),
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ticket_levels`
--

INSERT INTO `ticket_levels` (`id`, `name`, `price`, `daily_profit_percentage`, `description`, `icon_class`, `category`, `features_json`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Basic Miner Access', 300.00, 0.0700, 'Entry-level plan for new miners.', 'fa-plug', 'Starter', '[\"Low Hashrate\",\"Beginner Friendly\",\"20-Day Cycle\"]', 1, '2025-05-15 15:46:28', '2025-05-15 15:46:28'),
(2, 'Starter Miner Plus', 500.00, 0.0700, 'A step up for those starting out.', 'fa-bolt', 'Starter', '[\"Slightly Higher Hashrate\",\"Easy Setup\",\"20-Day Cycle\"]', 1, '2025-05-15 15:46:28', '2025-05-15 15:46:28'),
(3, 'Advanced Starter Rig', 700.00, 0.0700, 'Better returns for serious beginners.', 'fa-microchip', 'Starter', '[\"Moderate Hashrate\",\"Good Initial Returns\",\"20-Day Cycle\"]', 1, '2025-05-15 15:46:28', '2025-05-15 15:46:28'),
(4, 'Starter Pro Unit', 900.00, 0.0700, 'Top-tier starter plan with enhanced output.', 'fa-rocket', 'Starter', '[\"Enhanced Starter Hashrate\",\"Solid Performance\",\"20-Day Cycle\"]', 1, '2025-05-15 15:46:28', '2025-05-15 15:46:28'),
(5, 'Bronze Miner Access Pro', 1500.00, 0.0900, 'Reliable mining power for consistent returns.', 'fa-server', 'Pro', '[\"Standard Hashrate\",\"Proven Performer\",\"20-Day Cycle\",\"Community Access\"]', 1, '2025-05-15 15:46:28', '2025-05-15 15:46:28'),
(6, 'Silver Miner Pro', 3000.00, 0.0900, 'Increased hash power for better daily profits.', 'fa-cogs', 'Pro', '[\"Medium Hashrate\",\"Enhanced Output\",\"20-Day Cycle\",\"Priority Support\"]', 1, '2025-05-15 15:46:28', '2025-05-15 15:46:28'),
(7, 'Gold Miner Elite', 5000.00, 0.0900, 'High-performance mining for serious enthusiasts.', 'fa-star', 'Pro', '[\"High Hashrate\",\"Substantial Daily Profits\",\"20-Day Cycle\",\"Dedicated Support Channel\"]', 1, '2025-05-15 15:46:28', '2025-05-15 15:46:28'),
(8, 'Platinum Miner Max', 10000.00, 0.0900, 'Maximum hash power in the Pro category.', 'fa-gem', 'Pro', '[\"Very High Hashrate\",\"Top Pro Tier Profits\",\"20-Day Cycle\",\"Personal Account Advisor\"]', 1, '2025-05-15 15:46:28', '2025-05-15 15:46:28'),
(9, 'Elite Miner I', 25000.00, 0.1200, 'Elite mining power for significant returns.', 'fa-crown', 'Elite', '[\"Elite Hashrate Tier 1\",\"Premium Support\",\"20-Day Cycle\",\"Advanced Analytics\"]', 1, '2025-05-15 15:46:28', '2025-05-15 15:46:28'),
(10, 'Elite Miner II', 45000.00, 0.1200, 'Advanced elite plan with superior hash power.', 'fa-shield-alt', 'Elite', '[\"Elite Hashrate Tier 2\",\"VIP Support\",\"20-Day Cycle\",\"Customizable Reports\"]', 1, '2025-05-15 15:46:28', '2025-05-15 15:46:28'),
(11, 'Elite Miner III', 70000.00, 0.1200, 'Top-tier elite mining for maximum profitability.', 'fa-trophy', 'Elite', '[\"Elite Hashrate Tier 3\",\"Exclusive Access\",\"20-Day Cycle\",\"Personalized Strategy Calls\"]', 1, '2025-05-15 15:46:28', '2025-05-15 15:46:28'),
(12, 'Elite Miner IV', 100000.00, 0.1200, 'The ultimate elite mining experience.', 'fa-meteor', 'Elite', '[\"Peak Elite Hashrate\",\"Unparalleled Support\",\"20-Day Cycle\",\"Direct Line to Experts\"]', 1, '2025-05-15 15:46:28', '2025-05-15 15:46:28'),
(13, 'VIP Managed Mining Service', 250000.00, 0.1500, 'Fully managed high-yield mining service with dedicated admin oversight.', 'fa-user-tie', 'Managed', '[\"Custom High-End Hashrate\",\"Dedicated Admin Manager\",\"20-Day Cycle\",\"Full Service & Reporting\",\"One-on-One Guidance\"]', 1, '2025-05-15 15:46:28', '2025-05-15 15:46:28');

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `type` enum('purchase_request','purchase_wallet_request','commission_earned','commission_released','coin_reward_claimed','withdrawal_request','withdrawal_paid','admin_reward_claimed') DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `date` timestamp NOT NULL DEFAULT current_timestamp(),
  `description` varchar(255) DEFAULT NULL,
  `status` enum('awaiting','received','pending','approved','paid','rejected','completed','failed','cancelled') DEFAULT NULL,
  `related_id` int(11) DEFAULT NULL COMMENT 'ID of related record (e.g., purchased_ticket_id, withdrawal_request_id, user_reward_id)',
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `transactions`
--

INSERT INTO `transactions` (`id`, `user_id`, `type`, `amount`, `date`, `description`, `status`, `related_id`, `notes`) VALUES
(79, 1, 'admin_reward_claimed', 10.00, '2025-05-15 21:22:24', 'Claimed: Admin Bonus for all registered users (role: USER) (Reward ID: #10)', 'completed', 10, NULL),
(80, 2, 'purchase_request', 100000.00, '2025-05-15 21:23:24', 'Mining Plan Rental Request: Elite Miner IV (Ref: RG823ABC56)', '', 27, 'M-Pesa Code: RG823ABC56'),
(81, 1, 'commission_earned', 8000.00, '2025-05-15 22:23:43', 'Referral commission from user #2 rental (Plan: Elite Miner IV, Rental ID: #27, Ref: RG823ABC56) Credited to on-hold balance (referrer inactive/ineligible).', '', 27, 'Triggered by rental #27 activation. Referrer inactive/ineligible, commission held.'),
(82, 2, 'coin_reward_claimed', 12000.00, '2025-05-16 08:56:42', 'Daily mining profit claim for Elite Miner IV (Rental ID: #27)', 'completed', 27, NULL),
(83, 3, 'purchase_request', 3000.00, '2025-05-16 11:17:58', 'Mining Plan Rental Request: Silver Miner Pro (Ref: RG823ABCD7)', '', 28, 'M-Pesa Code: RG823ABCD7'),
(84, 1, 'commission_earned', 240.00, '2025-05-16 12:18:21', 'Referral commission from user #3 rental (Plan: Silver Miner Pro, Rental ID: #28, Ref: RG823ABCD7) Credited to on-hold balance (referrer inactive/ineligible).', '', 28, 'Triggered by rental #28 activation. Referrer inactive/ineligible, commission held.'),
(85, 3, 'coin_reward_claimed', 270.00, '2025-05-16 18:47:01', 'Daily mining profit claim for Silver Miner Pro (Rental ID: #28)', 'completed', 28, NULL),
(86, 2, 'coin_reward_claimed', 12000.00, '2025-05-17 06:26:11', 'Daily mining profit claim for Elite Miner IV (Rental ID: #27)', 'completed', 27, NULL),
(87, 3, 'admin_reward_claimed', 10.00, '2025-05-17 09:08:51', 'Claimed: Admin Bonus for all registered users (role: USER) (Reward ID: #11)', 'completed', 11, NULL),
(88, 1, 'purchase_request', 3000.00, '2025-05-17 09:31:08', 'Mining Plan Rental Request: Silver Miner Pro (Ref: RG823ABCDE)', '', 29, 'M-Pesa Code: RG823ABCDE'),
(89, 1, 'commission_released', 8240.00, '2025-05-17 11:46:02', 'Commission released from hold after plan activation (Rental ID: #29).', '', 29, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `full_name` varchar(255) DEFAULT NULL,
  `email` varchar(255) NOT NULL,
  `phone_number` varchar(20) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('USER','ADMIN') NOT NULL DEFAULT 'USER',
  `referral_code` varchar(50) DEFAULT NULL,
  `referred_by_user_id` int(11) DEFAULT NULL,
  `commission_balance` decimal(10,2) NOT NULL DEFAULT 0.00,
  `commission_on_hold` decimal(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Commissions earned but on hold until user becomes active',
  `coin_balance` decimal(10,0) NOT NULL DEFAULT 0,
  `total_spent` decimal(10,2) NOT NULL DEFAULT 0.00,
  `mpesa_phone_number` varchar(15) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `phone_number`, `password_hash`, `role`, `referral_code`, `referred_by_user_id`, `commission_balance`, `commission_on_hold`, `coin_balance`, `total_spent`, `mpesa_phone_number`, `created_at`, `updated_at`) VALUES
(1, 'JENIF', 'jenifermuhonja01@gmail.com', '0714278654', '$2y$10$PHGUYyb7VBtSfllWTlkixOnd68OHt2JS0JKtPUu7goXSK83GiMJTG', 'USER', '8BD8C722', NULL, 8240.00, 0.00, 10, 3000.00, NULL, '2025-05-07 12:55:33', '2025-05-17 11:46:02'),
(2, 'Sumo AI', 'admin@everfc.com', '0702353585', '$2y$10$BBiYF.L9SAJHyFB3jdrZfO/ZO4EyMtNd1iHFI/6MGxmE4wI4gLqsW', 'ADMIN', '8BD425C7', 1, 0.00, 0.00, 24000, 100000.00, NULL, '2025-05-07 13:18:41', '2025-05-17 10:19:10'),
(3, 'HAMISHESH', 'hamisi@gmail.com', '0723762786', '$2y$10$3IL7Zcshw2h2CXvS83LYa.n65qn40D5L.NQi8wABfEgXjmiHKyZ6O', 'USER', '337ABC94', 1, 0.00, 0.00, 280, 3000.00, NULL, '2025-05-07 15:02:34', '2025-05-17 10:08:51'),
(4, 'HESH', 'hesh@gmail.com', '0700227711', '$2y$10$76zgs4roaX7iPFeOfXqhO.DOCGulynYS5FLd9iwMSUpLYXH.LUtVy', 'USER', 'C5BEF060', 1, 0.00, 0.00, 0, 0.00, NULL, '2025-05-12 14:30:57', '2025-05-14 15:58:27'),
(5, 'hamisi', 'hamisiw@gmail.com', '0722227711', '$2y$10$3KFaCXBpRGpSb51GcQ8pfuH0LBkwRlnR4szy/6Y.FQ45E0eog7GOm', 'USER', 'DAF1FCAA', 3, 0.00, 0.00, 0, 0.00, NULL, '2025-05-13 10:51:01', '2025-05-15 16:57:33');

-- --------------------------------------------------------

--
-- Table structure for table `user_rewards`
--

CREATE TABLE `user_rewards` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `reward_type` varchar(50) NOT NULL DEFAULT 'admin_bonus' COMMENT 'Type of reward, e.g., admin_bonus, contest_prize',
  `amount` decimal(10,2) NOT NULL COMMENT 'The KSH amount of the reward',
  `description` text DEFAULT NULL COMMENT 'Description of the reward, provided by admin',
  `status` enum('unclaimed','claimed') NOT NULL DEFAULT 'unclaimed' COMMENT 'Status of the reward',
  `issued_by_admin_id` int(11) DEFAULT NULL COMMENT 'Admin user ID who issued the reward',
  `issued_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Timestamp when the reward was issued',
  `claimed_at` timestamp NULL DEFAULT NULL COMMENT 'Timestamp when the reward was claimed by the user'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Stores rewards issued by admins that users can claim';

--
-- Dumping data for table `user_rewards`
--

INSERT INTO `user_rewards` (`id`, `user_id`, `reward_type`, `amount`, `description`, `status`, `issued_by_admin_id`, `issued_at`, `claimed_at`) VALUES
(10, 1, 'admin_bonus', 10.00, 'Admin Bonus for all registered users (role: USER)', 'claimed', 2, '2025-05-15 22:21:47', '2025-05-15 22:22:24'),
(11, 3, 'admin_bonus', 10.00, 'Admin Bonus for all registered users (role: USER)', 'claimed', 2, '2025-05-15 22:21:47', '2025-05-17 10:08:51'),
(12, 4, 'admin_bonus', 10.00, 'Admin Bonus for all registered users (role: USER)', 'unclaimed', 2, '2025-05-15 22:21:47', NULL),
(13, 5, 'admin_bonus', 10.00, 'Admin Bonus for all registered users (role: USER)', 'unclaimed', 2, '2025-05-15 22:21:47', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `withdrawal_requests`
--

CREATE TABLE `withdrawal_requests` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `amount_from_commission_wallet` decimal(10,2) NOT NULL DEFAULT 0.00,
  `amount_from_coin_wallet` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(10,2) NOT NULL,
  `mpesa_phone_number` varchar(15) NOT NULL,
  `request_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('pending','approved','paid','rejected') NOT NULL DEFAULT 'pending',
  `processed_by_admin_id` int(11) DEFAULT NULL,
  `processed_at` timestamp NULL DEFAULT NULL,
  `admin_notes` text DEFAULT NULL,
  `mpesa_confirmation_code` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `live_chats`
--
ALTER TABLE `live_chats`
  ADD PRIMARY KEY (`id`),
  ADD KEY `admin_id` (`admin_id`),
  ADD KEY `idx_live_chats_status_created_at` (`status`,`created_at`);

--
-- Indexes for table `live_chat_messages`
--
ALTER TABLE `live_chat_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_live_chat_messages_chat_id_timestamp` (`chat_id`,`timestamp`);

--
-- Indexes for table `purchased_tickets`
--
ALTER TABLE `purchased_tickets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `mpesa_transaction_code` (`mpesa_transaction_code`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `ticket_level_id_ref` (`ticket_level_id_ref`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_user_status` (`user_id`,`status`),
  ADD KEY `idx_mpesa_code` (`mpesa_transaction_code`);

--
-- Indexes for table `ticket_levels`
--
ALTER TABLE `ticket_levels`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `type` (`type`),
  ADD KEY `idx_user_type` (`user_id`,`type`),
  ADD KEY `idx_type_status` (`type`,`status`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `referral_code` (`referral_code`),
  ADD UNIQUE KEY `idx_unique_phone_number` (`phone_number`),
  ADD KEY `referred_by_user_id` (`referred_by_user_id`),
  ADD KEY `idx_role` (`role`),
  ADD KEY `idx_referral_code` (`referral_code`),
  ADD KEY `idx_referred_by` (`referred_by_user_id`);

--
-- Indexes for table `user_rewards`
--
ALTER TABLE `user_rewards`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id_idx` (`user_id`),
  ADD KEY `status_idx` (`status`),
  ADD KEY `issued_by_admin_id_idx` (`issued_by_admin_id`);

--
-- Indexes for table `withdrawal_requests`
--
ALTER TABLE `withdrawal_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `status` (`status`),
  ADD KEY `processed_by_admin_id` (`processed_by_admin_id`),
  ADD KEY `idx_status_user` (`status`,`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `live_chats`
--
ALTER TABLE `live_chats`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `live_chat_messages`
--
ALTER TABLE `live_chat_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=54;

--
-- AUTO_INCREMENT for table `purchased_tickets`
--
ALTER TABLE `purchased_tickets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT for table `ticket_levels`
--
ALTER TABLE `ticket_levels`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=90;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `user_rewards`
--
ALTER TABLE `user_rewards`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `withdrawal_requests`
--
ALTER TABLE `withdrawal_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `live_chats`
--
ALTER TABLE `live_chats`
  ADD CONSTRAINT `live_chats_ibfk_1` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `live_chat_messages`
--
ALTER TABLE `live_chat_messages`
  ADD CONSTRAINT `live_chat_messages_ibfk_1` FOREIGN KEY (`chat_id`) REFERENCES `live_chats` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `purchased_tickets`
--
ALTER TABLE `purchased_tickets`
  ADD CONSTRAINT `purchased_tickets_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `purchased_tickets_ibfk_2` FOREIGN KEY (`ticket_level_id_ref`) REFERENCES `ticket_levels` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `transactions`
--
ALTER TABLE `transactions`
  ADD CONSTRAINT `transactions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`referred_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `user_rewards`
--
ALTER TABLE `user_rewards`
  ADD CONSTRAINT `fk_user_rewards_admin_id` FOREIGN KEY (`issued_by_admin_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_user_rewards_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `withdrawal_requests`
--
ALTER TABLE `withdrawal_requests`
  ADD CONSTRAINT `withdrawal_requests_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `withdrawal_requests_ibfk_2` FOREIGN KEY (`processed_by_admin_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
