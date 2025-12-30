-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Dec 29, 2025 at 02:45 PM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `STPV2(latest)`
--

-- --------------------------------------------------------

--
-- Table structure for table `projects`
--

CREATE TABLE `projects` (
  `id` int(11) NOT NULL,
  `client_name` varchar(255) NOT NULL,
  `project_name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `keywords` text DEFAULT NULL,
  `project_type` varchar(100) DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `project_link` varchar(500) DEFAULT NULL,
  `image_url` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `projects`
--

INSERT INTO `projects` (`id`, `client_name`, `project_name`, `description`, `keywords`, `project_type`, `location`, `project_link`, `image_url`, `created_at`, `updated_at`) VALUES
(1, 'Kalpataru', 'Kalpataru', 'Experience the future of luxury living with an immersive walk-through.', 'place', 'Location Advantage', 'kalyan', 'https://www.oberoirealty.com', '1.png', '2025-12-29 13:43:43', '2025-12-29 13:43:43'),
(2, 'Tata Housing', 'Tata MYST', 'Experience the future of luxury living with an immersive walk-through.', 'region', 'Area Wiki', 'Kasauli', 'https://www.tatahousing.com', '2.png', '2025-12-29 13:43:43', '2025-12-29 13:43:43'),
(3, 'RUNWAL', 'Live Iconic', 'Experience the future of luxury living with an immersive walk-through.', '2BHK', 'TouchRealty', 'Kandivali', 'https://runwalrealty.com/', '3.png', '2025-12-29 13:43:43', '2025-12-29 13:43:43'),
(4, 'Max Estates', 'Max Estates', 'Experience the future of luxury living with an immersive walk-through.', '1BHK tours', '3D Services', 'Thane', 'https://maxestates.in/', '4.png', '2025-12-29 13:43:43', '2025-12-29 13:43:43'),
(5, 'Piramal Reality', 'Piramal Reality', 'Experience the future of luxury living with an immersive walk-through.', '5BHK', 'HD Photoshoot', 'Navi Mumbai', 'https://www.piramalrealty.com/', '5.png', '2025-12-29 13:43:43', '2025-12-29 13:43:43'),
(6, 'Adani Reality', 'Adani Reality', 'Experience the future of luxury living with an immersive walk-through.', 'air shoot', 'Drone 360', 'Mumbai', 'https://www.adanirealty.com/', '6.png', '2025-12-29 13:43:43', '2025-12-29 13:43:43'),
(7, 'Godrej Properties', 'Godrej Properties', 'Rushikesh Experience the future of luxury living with an immersive walk-through. Experience the future of luxury living with an immersive walk-through.', 'drone', 'Drone Survey', 'Singhagad', 'https://www.godrejproperties.com/', '6.png', '2025-12-29 13:43:43', '2025-12-29 13:43:43'),
(8, 'Nexa', 'Nexa', 'Experience the future of luxury living with an immersive walk-through.', 'VIEW GOOGLE', 'Google Street View', 'Panvel', 'https://www.nexaexperience.com/', '6.png', '2025-12-29 13:43:43', '2025-12-29 13:43:43'),
(9, 'Jack & Jones', 'Jack & Jones', 'Experience the future of luxury living with an immersive walk-through.', '5BHK tour', 'Virtual Tour', 'Khargar', 'https://www.jackjones.in/', 'hweubvhwn', '2025-12-29 13:43:43', '2025-12-29 13:43:43');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `projects`
--
ALTER TABLE `projects`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_project` (`client_name`,`project_name`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `projects`
--
ALTER TABLE `projects`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
