-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 30, 2026 at 03:13 AM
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
-- Database: `calmcampus`
--

-- --------------------------------------------------------

--
-- Table structure for table `daily_journals`
--

CREATE TABLE `daily_journals` (
  `journal_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `entry_date` date NOT NULL,
  `mood` enum('Calm','Happy','Stressed','Anxious','Tired') NOT NULL,
  `energy_level` tinyint(4) NOT NULL CHECK (`energy_level` between 1 and 5),
  `content` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `daily_journals`
--

INSERT INTO `daily_journals` (`journal_id`, `user_id`, `title`, `entry_date`, `mood`, `energy_level`, `content`, `created_at`, `updated_at`) VALUES
(3, 1, 'Deadline Checklist & Rest', '2026-12-22', 'Stressed', 2, 'Wrote down a short task list so I could rest before midnight without overthinking.', '2026-12-26 10:09:47', '2026-12-26 10:09:47'),
(4, 1, 'penat', '2026-12-28', 'Stressed', 5, 'hahahahahaha', '2026-12-28 11:50:48', '2026-12-28 11:50:48'),
(5, 1, 'TAK PENAT', '2026-12-28', 'Calm', 5, 'DAH OKAY DAH', '2026-12-28 11:52:41', '2026-12-28 12:06:50'),
(8, 1, 'dah hantar proposal PSM1', '2026-12-30', 'Happy', 5, 'YEAYYY', '2026-12-30 01:21:14', '2026-12-30 01:21:14');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `matric_no` varchar(30) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('student','admin') DEFAULT 'student',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `full_name`, `matric_no`, `email`, `password_hash`, `role`, `created_at`) VALUES
(1, 'Aishah Nabilah', 'CA24039', 'aishahadnan2@gmail.com', 'abc123', 'student', '2026-12-26 10:09:46');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `daily_journals`
--
ALTER TABLE `daily_journals`
  ADD PRIMARY KEY (`journal_id`),
  ADD KEY `user_id` (`user_id`);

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
-- AUTO_INCREMENT for table `daily_journals`
--
ALTER TABLE `daily_journals`
  MODIFY `journal_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `daily_journals`
--
ALTER TABLE `daily_journals`
  ADD CONSTRAINT `daily_journals_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
