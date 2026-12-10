-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 08, 2026 at 10:29 PM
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
-- Database: `astoncv`
--

-- --------------------------------------------------------

--
-- Table structure for table `cvs`
--

CREATE TABLE `cvs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `education` text NOT NULL,
  `programming_language` varchar(100) NOT NULL,
  `profile` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `is_public` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cvs`
--

INSERT INTO `cvs` (`id`, `user_id`, `education`, `programming_language`, `profile`, `created_at`, `updated_at`, `is_public`) VALUES
(1, 1, 'BSc Cyber Security – Aston University', 'Python', 'An aspiring software developer with an interest in Python programming, database development and web technologies', '2026-12-07 22:45:54', '2026-12-07 22:51:58', 0),
(2, 3, 'BSc Computer Science – Aston University', 'php', 'I am a motivated and detail-oriented computing student with an interest in software development, web technologies and cybersecurity. I have developed practical knowledge of HTML, CSS, JavaScript, PHP and SQL through academic projects and independent learning.\r\n\r\nI enjoy designing and developing user-friendly websites, working with databases and solving technical problems. I have experience using programming concepts to create interactive web pages and database-driven applications, including user registration, login systems and CV management functionality.\r\n\r\nI am keen to continue developing my technical abilities, strengthen my problem-solving skills and gain practical experience in the technology industry. I value continuous learning, attention to detail and creating reliable, accessible and secure digital solutions.', '2026-12-07 23:50:00', '2026-12-08 00:00:48', 1);

-- --------------------------------------------------------

--
-- Table structure for table `cv_links`
--

CREATE TABLE `cv_links` (
  `id` int(11) NOT NULL,
  `cv_id` int(11) NOT NULL,
  `link_title` varchar(100) NOT NULL,
  `link_url` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `password`, `created_at`) VALUES
(1, 'Nabeel Munsif Dar', 'nabeelmunsif5292@gmail.com', '$2y$10$niuLUK7tof0JdGWL8IudEOUnH8/s.m05OuqfM.d.RzwIflnqESYWK', '2026-12-07 22:44:06'),
(2, 'alex smith', 'smithalex22@gmail.com', '$2y$10$lgfE8RxLuDUdDpLAZ0SbT.yZj.0//8OXQ4z9IzsTpOLon6DLHllXW', '2026-12-07 22:59:46'),
(3, 'Alex Smith', 'Alex2026@gmail.com', '$2y$10$CFzD.SPEYPBI1OX1OzAkt.3vuCXbtfMLwPsJO1JtiBs7hqCsUOf9e', '2026-12-07 23:00:48');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `cvs`
--
ALTER TABLE `cvs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `cv_links`
--
ALTER TABLE `cv_links`
  ADD PRIMARY KEY (`id`),
  ADD KEY `cv_id` (`cv_id`);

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
-- AUTO_INCREMENT for table `cvs`
--
ALTER TABLE `cvs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `cv_links`
--
ALTER TABLE `cv_links`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `cvs`
--
ALTER TABLE `cvs`
  ADD CONSTRAINT `cvs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `cv_links`
--
ALTER TABLE `cv_links`
  ADD CONSTRAINT `cv_links_ibfk_1` FOREIGN KEY (`cv_id`) REFERENCES `cvs` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
