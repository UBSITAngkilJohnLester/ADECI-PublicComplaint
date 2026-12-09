-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 09, 2026 at 03:46 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.1.25

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `service_monitoring`
--

-- --------------------------------------------------------

--
-- Table structure for table `accounts`
--

CREATE TABLE `accounts` (
  `ID` int(11) NOT NULL,
  `firstname` varchar(50) NOT NULL,
  `lastname` varchar(50) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `status` varchar(30) NOT NULL,
  `address` varchar(50) NOT NULL,
  `contact_number` varchar(11) NOT NULL,
  `must_change_password` tinyint(1) NOT NULL DEFAULT 0,
  `verification_status` varchar(10) NOT NULL DEFAULT 'approved',
  `reset_requested` datetime DEFAULT NULL,
  `failed_attempts` int(11) NOT NULL DEFAULT 0,
  `locked_until` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `accounts`
--

INSERT INTO `accounts` (`ID`, `firstname`, `lastname`, `username`, `password`, `status`, `address`, `contact_number`, `must_change_password`, `verification_status`, `reset_requested`, `failed_attempts`, `locked_until`) VALUES
(1, 'admin', 'admin', 'admin', '$2y$10$habbZJu9ClS6Yq29UyqxDuFdNs53KIFg7o0tVTVC6gVXKQbtjMdjy', 'admin', 'n/a', '977675843', 0, 'approved', NULL, 0, NULL),
(2, 'Jada', 'Isar', 'jada', '$2y$10$4iMvB5dJQmEgVvBYgPcWQudBXZuM0CykuphTiMPE6/pJWGOmhRDbq', 'user', 'n/a', '977675865', 0, 'approved', NULL, 0, NULL),
(3, 'Yumi', 'Jada', 'yumi', '$2y$10$jqhWnfE2mLfR3ge8uA9sZOin8w3RFvxsSCAZwcIHM82mSLbQGrAIO', 'user', 'n/a', '977675800', 0, 'approved', NULL, 0, NULL),
(8, 'Jada', 'Isar', 'mayumi', '$2y$10$7yWPE39xy83rBgOAUAmgK.V7ndkLIbqJS7mVH0BRc/H1GZCPqGWTW', 'user', 'n/a', '967675843', 0, 'approved', NULL, 0, NULL),
(9, 'Jada Mayumi M.', 'Isar', 'jade', '$2y$10$E4vmsBostsxYFH4cGIZHguGpbcIHGy6yo7JRbRFZ.cWJxHGfcFKLW', 'secretary', 'n/a', '977685800', 0, 'approved', NULL, 0, NULL),
(10, 'Lester', 'Angkil', 'les', '$2y$10$6AhzZ3bOLBKU1tLs2dovNunIkRFfMgOu8OruVJADZXxP5jACBe3GG', 'environment_officer', '123 st.', '09776888010', 0, 'approved', NULL, 0, NULL),
(11, 'Nash', 'Carlo', 'nash', '$2y$10$wQo7WRYN31zqpilpLz6Zluz2dtpNJw1dWHMpxOPiHWuJP.63YJGIi', 'barangay_captain', 'n/a', '09976675800', 0, 'approved', NULL, 0, NULL),
(12, 'Vin', 'Cabs', 'cabs', '$2y$10$qeoZgl/118bJ.wvFQ1aH1u8QS9P/1fH/Nk/6OiF/V7nIKHX7we2WO', 'health_officer', 'n/a', '976975800', 0, 'approved', NULL, 0, NULL),
(15, 'Jada', 'Isar', 'jadehisui_owo', '$2y$10$m7LR0yk/ViKfPjByquR6IOqxGWKEf8wxh7P/r8yuAsZHt4oFd5uoK', 'user', '121 trancoville', '2147483647', 0, 'approved', NULL, 0, NULL),
(17, 'Jada', 'Isar', 'yumi_health', '$2y$10$SqmFCMFmIeT3YRXBYy8RbeqEQZcx/uZdnYdQr8PNwgvKc829/IRH2', 'health_officer', '121 trancoville', '09665432211', 0, 'approved', NULL, 0, NULL),
(18, 'Jada', 'Mayumi', 'yumi_environment', '$2y$10$4YWtq.dfF8A7U/tWNuLUW.G1wtZxuqJwacXlFHNOkeq//6mX3Mzau', 'environment_officer', '121 Trancoville', '09884654433', 0, 'approved', NULL, 0, NULL),
(19, 'John Lester', 'Angkil', 'angkil', '$2y$10$IAdXvwxG34xoa1N9.K/QMu2bP4oWzr89Aj9ttoChaSD0W5Vu31Qay', 'user', 'N/A', '56789245143', 0, 'approved', NULL, 0, NULL),
(24, 'Jada', 'Isar', 'jada2', '$2y$10$tlVQ5FXxhhZPijYQZ1N.2.cv8aR/IxdvWxVOE0MHKKcj2SEJmI3Di', 'user', '123 st.', '09772401010', 0, 'approved', NULL, 0, NULL),
(28, 'Shawn', 'Escuadra', 's1', '$2y$10$AX2iE1wRh.Ha54n23dUa8ORRmosG6rb50iV.qbIKviBdsUhH.PBsS', 'user', 'Washingan, Kennon Rd.', '09123456789', 0, 'approved', NULL, 0, NULL),
(29, 'Shawn2', 'Escuadra', 's2', '$2y$10$1pdzpreZIWij4.ohjBpHI.DMBh7Rt/Ye6xTVYKpO7bUsAMvfR8lU6', 'user', 'Washingan, Kennon Rd.', '09213456789', 0, 'approved', NULL, 0, NULL),
(30, 'Shawn3', 'Escuadra', 's3', '$2y$10$7RhuLQGAVUVZCRc1kZQQN.qXqGfQcEjUQ1PGqg7LcRcWI.vwYrsX.', 'user', 'Washingan, Kennon Rd.', '09214356789', 0, 'approved', NULL, 0, NULL),
(31, 'Shawn4', 'Escuadra', 's4', '$2y$10$2eMhe7H8rMoXE6h0pkubzOxt/62pQIhyB0ormXuGb3FC5wF6e2EMq', 'user', 'Washingan, Kennon Rd.', '09123456798', 1, 'approved', NULL, 0, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `announcements`
--

CREATE TABLE `announcements` (
  `ID` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `type` varchar(50) NOT NULL DEFAULT 'Public Announcement',
  `message` text NOT NULL,
  `acc_id` int(11) NOT NULL,
  `date_posted` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `announcements`
--

INSERT INTO `announcements` (`ID`, `title`, `type`, `message`, `acc_id`, `date_posted`) VALUES
(1, 'aDASDASD', 'Service Advisory', 'asdasdasd', 11, '2026-12-09 13:05:53');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `ID` int(11) NOT NULL,
  `category` varchar(100) NOT NULL,
  `department` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`ID`, `category`, `department`) VALUES
(16, 'Neighbor Dispute', 'Katarungang Pambarangay'),
(17, 'Noise Complaint', 'Katarungang Pambarangay'),
(18, 'Boundary Dispute', 'Katarungang Pambarangay'),
(19, 'Verbal Threats or Harassment', 'Katarungang Pambarangay'),
(20, 'Minor Physical Altercation', 'Katarungang Pambarangay'),
(21, 'Unpaid Debt', 'Katarungang Pambarangay'),
(22, 'Damaged Property', 'Katarungang Pambarangay'),
(23, 'Other Concern', 'Katarungang Pambarangay'),
(24, 'Stagnant Water or Mosquito Breeding', 'Health and Sanitation'),
(25, 'Unsanitary Establishment', 'Health and Sanitation'),
(26, 'Unsafe Drinking Water', 'Health and Sanitation'),
(27, 'Stray or Sick Animals', 'Health and Sanitation'),
(28, 'Foul Odor or Sewage', 'Health and Sanitation'),
(29, 'Uncollected Garbage', 'Environment'),
(30, 'Illegal Dumping', 'Environment'),
(31, 'Burning of Waste', 'Environment'),
(32, 'Clogged Drainage or Canal', 'Environment'),
(33, 'Dangerous or Illegally Cut Trees', 'Environment');

-- --------------------------------------------------------

--
-- Table structure for table `complaints`
--

CREATE TABLE `complaints` (
  `ID` int(11) NOT NULL,
  `reference_no` varchar(30) NOT NULL,
  `department` varchar(100) NOT NULL,
  `category` varchar(50) NOT NULL,
  `description` text NOT NULL,
  `barangay` varchar(100) NOT NULL,
  `street` varchar(100) NOT NULL,
  `landmark` varchar(100) DEFAULT NULL,
  `photo_path` varchar(255) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'Pending',
  `priority` varchar(10) DEFAULT NULL,
  `deadline` date DEFAULT NULL,
  `acc_id` int(11) NOT NULL,
  `date_submitted` datetime NOT NULL DEFAULT current_timestamp(),
  `date_responded` datetime DEFAULT NULL,
  `date_resolved` datetime DEFAULT NULL,
  `assigned_to` int(11) DEFAULT NULL,
  `officer_remarks` text DEFAULT NULL,
  `last_update` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `complaints`
--

INSERT INTO `complaints` (`ID`, `reference_no`, `department`, `category`, `description`, `barangay`, `street`, `landmark`, `photo_path`, `status`, `priority`, `deadline`, `acc_id`, `date_submitted`, `date_responded`, `date_resolved`, `assigned_to`, `officer_remarks`, `last_update`) VALUES
(43, 'CMP-20261209-2230', 'Katarungang Pambarangay', 'Neighbor Dispute', 'asdasdasd', 'Camp 7', 'Washingan', 'Kennon Bridge 1', '', 'Action Taken', NULL, '2027-01-08', 24, '2026-12-09 05:28:32', '2026-12-09 05:28:55', NULL, 11, NULL, '2026-12-09 16:07:36'),
(45, 'CMP-20261209-7643', 'Katarungang Pambarangay', 'Boundary Dispute', 'asdasdasd', 'Camp 7', 'Washingan', 'Kennon Bridge 1', '', 'Action Taken', NULL, '2027-01-08', 24, '2026-12-09 12:33:07', '2026-12-09 12:33:29', NULL, 11, NULL, '2026-12-09 12:33:29'),
(46, 'CMP-20261209-9660', 'Katarungang Pambarangay', 'Neighbor Dispute', 'sdasdasd', 'Camp 7', 'Washingan', 'Near Kennon Bridge 1', '', 'Action Taken', NULL, '2027-01-08', 24, '2026-12-09 12:42:09', '2026-12-09 12:43:16', NULL, 11, NULL, '2026-12-09 12:43:16'),
(47, 'CMP-20261209-7177', 'Katarungang Pambarangay', 'Neighbor Dispute', 'asdasdasdasd', 'Camp 7', 'Washingan', 'Kennon Bridge 1', '', 'Action Taken', NULL, '2027-01-08', 30, '2026-12-09 15:49:34', '2026-12-09 16:04:57', NULL, 11, NULL, '2026-12-09 16:08:11'),
(48, 'CMP-20261209-6381', 'Katarungang Pambarangay', 'Noise Complaint', 'asdasdasd', 'Camp 7', 'Washingan', 'Kennon Bridge 1', '', 'Under Investigation', NULL, '2027-01-08', 24, '2026-12-09 21:44:45', '2026-12-09 21:49:41', NULL, 11, 'Under way', '2026-12-09 21:49:41'),
(49, 'CMP-20261209-8048', 'Katarungang Pambarangay', 'Noise Complaint', 'asdasdasd', 'Camp 7', 'Washingan', 'Kennon Bridge 1', '', 'Pending', NULL, '2027-01-08', 24, '2026-12-09 21:44:57', NULL, NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `complaint_activity_log`
--

CREATE TABLE `complaint_activity_log` (
  `ID` int(11) NOT NULL,
  `complaint_id` int(11) DEFAULT NULL,
  `reference_no` varchar(30) NOT NULL,
  `category` varchar(50) NOT NULL,
  `activity_type` enum('assignment','change','restoration') NOT NULL,
  `action` varchar(100) NOT NULL,
  `old_value` text DEFAULT NULL,
  `new_value` text DEFAULT NULL,
  `actor_name` varchar(120) NOT NULL,
  `actor_role` varchar(50) NOT NULL,
  `happened_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `complaint_activity_log`
--

INSERT INTO `complaint_activity_log` (`ID`, `complaint_id`, `reference_no`, `category`, `activity_type`, `action`, `old_value`, `new_value`, `actor_name`, `actor_role`, `happened_at`) VALUES
(47, 43, 'CMP-20261209-2230', 'Neighbor Dispute', 'change', 'Status changed', 'Pending', 'Action Taken', 'Nash Carlo', 'barangay_captain', '2026-12-09 05:28:55'),
(48, 43, 'CMP-20261209-2230', 'Neighbor Dispute', 'assignment', 'Officer assigned', NULL, 'Nash Carlo', 'Nash Carlo', 'barangay_captain', '2026-12-09 05:28:55'),
(49, 45, 'CMP-20261209-7643', 'Boundary Dispute', 'change', 'Status changed', 'Pending', 'Action Taken', 'Nash Carlo', 'barangay_captain', '2026-12-09 12:33:29'),
(50, 45, 'CMP-20261209-7643', 'Boundary Dispute', 'assignment', 'Officer assigned', NULL, 'Nash Carlo', 'Nash Carlo', 'barangay_captain', '2026-12-09 12:33:29'),
(51, 46, 'CMP-20261209-9660', 'Neighbor Dispute', 'change', 'Status changed', 'Pending', 'Action Taken', 'Nash Carlo', 'barangay_captain', '2026-12-09 12:43:16'),
(52, 46, 'CMP-20261209-9660', 'Neighbor Dispute', 'assignment', 'Officer assigned', NULL, 'Nash Carlo', 'Nash Carlo', 'barangay_captain', '2026-12-09 12:43:16'),
(53, 43, 'CMP-20261209-2230', 'Neighbor Dispute', 'change', 'Status changed', 'Action Taken', 'Under Investigation', 'Nash Carlo', 'barangay_captain', '2026-12-09 13:01:24'),
(54, 43, 'CMP-20261209-2230', 'Neighbor Dispute', 'change', 'Status changed', 'Under Investigation', 'Action Taken', 'Nash Carlo', 'barangay_captain', '2026-12-09 13:06:21'),
(55, 47, 'CMP-20261209-7177', 'Neighbor Dispute', 'change', 'Status changed', 'Pending', 'Action Taken', 'Nash Carlo', 'barangay_captain', '2026-12-09 16:04:57'),
(56, 47, 'CMP-20261209-7177', 'Neighbor Dispute', 'assignment', 'Officer assigned', NULL, 'Nash Carlo', 'Nash Carlo', 'barangay_captain', '2026-12-09 16:04:57'),
(57, 48, 'CMP-20261209-6381', 'Noise Complaint', 'change', 'Status changed', 'Pending', 'Under Investigation', 'Nash Carlo', 'barangay_captain', '2026-12-09 21:49:41'),
(58, 48, 'CMP-20261209-6381', 'Noise Complaint', 'assignment', 'Officer assigned', NULL, 'Nash Carlo', 'Nash Carlo', 'barangay_captain', '2026-12-09 21:49:41');

-- --------------------------------------------------------

--
-- Table structure for table `complaint_update_photos`
--

CREATE TABLE `complaint_update_photos` (
  `ID` int(11) NOT NULL,
  `complaint_id` int(11) NOT NULL,
  `acc_id` int(11) NOT NULL,
  `photo_path` varchar(255) NOT NULL,
  `date_added` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `complaint_update_photos`
--

INSERT INTO `complaint_update_photos` (`ID`, `complaint_id`, `acc_id`, `photo_path`, `date_added`) VALUES
(52, 46, 11, 'uploads/update_6b18dc64db997.jpg', '2026-12-09 12:43:16'),
(53, 43, 11, 'uploads/update_6b18e0b1724da.jpg', '2026-12-09 13:01:37'),
(54, 47, 11, 'uploads/update_6b190ba9a453a.jpg', '2026-12-09 16:04:57'),
(55, 43, 11, 'uploads/update_6b190c481d8df.mp4', '2026-12-09 16:07:36'),
(56, 47, 11, 'uploads/update_6b190c6b10b3e.mp4', '2026-12-09 16:08:11'),
(57, 48, 11, 'uploads/update_6b195c75191c2.mp4', '2026-12-09 21:49:41');

-- --------------------------------------------------------

--
-- Table structure for table `deletion_log`
--

CREATE TABLE `deletion_log` (
  `ID` int(11) NOT NULL,
  `reference_no` varchar(30) NOT NULL,
  `category` varchar(50) NOT NULL,
  `department` varchar(100) NOT NULL,
  `status` varchar(20) NOT NULL,
  `deleted_by` int(11) DEFAULT NULL,
  `reason` varchar(20) NOT NULL,
  `deleted_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `deletion_log`
--

INSERT INTO `deletion_log` (`ID`, `reference_no`, `category`, `department`, `status`, `deleted_by`, `reason`, `deleted_at`) VALUES
(12, 'CMP-20261208-3636', 'Dangerous or Illegally Cut Trees', 'Environment', 'Pending', 19, 'resident', '2026-12-08 19:55:58'),
(13, 'CMP-20261208-8123', 'Unsanitary Establishment', 'Health and Sanitation', 'Pending', 19, 'resident', '2026-12-08 19:56:02'),
(14, 'CMP-20261208-1229', 'Neighbor Dispute', 'Katarungang Pambarangay', 'Pending', 19, 'resident', '2026-12-08 19:56:04'),
(15, 'CMP-20261208-9616', 'Unsanitary Establishment', 'Health and Sanitation', 'Pending', 19, 'resident', '2026-12-08 21:44:28'),
(16, 'CMP-20261208-1254', 'Neighbor Dispute', 'Katarungang Pambarangay', 'Pending', 19, 'resident', '2026-12-08 21:44:30'),
(17, 'CMP-20261208-2752', 'Unsanitary Establishment', 'Health and Sanitation', 'Resolved', 1, 'admin', '2026-12-08 21:52:54'),
(18, 'CMP-20261208-9533', 'Uncollected Garbage', 'Environment', 'Resolved', 1, 'admin', '2026-12-08 21:52:55'),
(19, 'CMP-20261208-9041', 'Neighbor Dispute', 'Katarungang Pambarangay', 'Resolved', 1, 'admin', '2026-12-08 21:53:47'),
(20, 'CMP-20261208-9041', 'Neighbor Dispute', 'Katarungang Pambarangay', 'Resolved', 1, 'admin', '2026-12-08 21:56:33'),
(21, 'CMP-20261208-9041', 'Neighbor Dispute', 'Katarungang Pambarangay', 'Resolved', 1, 'admin', '2026-12-08 21:57:04'),
(22, 'CMP-20261208-9041', 'Neighbor Dispute', 'Katarungang Pambarangay', 'Resolved', 1, 'admin', '2026-12-08 22:06:28'),
(23, 'CMP-20261208-9041', 'Neighbor Dispute', 'Katarungang Pambarangay', 'Resolved', 1, 'admin', '2026-12-08 22:09:05'),
(24, 'CMP-20261208-9041', 'Neighbor Dispute', 'Katarungang Pambarangay', 'Resolved', 1, 'admin', '2026-12-08 22:11:11'),
(25, 'CMP-20261209-9629', 'Boundary Dispute', 'Katarungang Pambarangay', 'Pending', 24, 'resident', '2026-12-09 12:31:14');

-- --------------------------------------------------------

--
-- Table structure for table `feedback`
--

CREATE TABLE `feedback` (
  `ID` int(11) NOT NULL,
  `complaint_id` int(11) NOT NULL,
  `acc_id` int(11) NOT NULL,
  `satisfaction_rating` tinyint(4) NOT NULL,
  `comments` text DEFAULT NULL,
  `timeliness` tinyint(4) NOT NULL,
  `professionalism` tinyint(4) NOT NULL,
  `communication` tinyint(4) NOT NULL,
  `resolution_status` varchar(3) NOT NULL,
  `date_submitted` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `ID` int(11) NOT NULL,
  `acc_id` int(11) NOT NULL,
  `type` varchar(50) NOT NULL DEFAULT 'general',
  `title` varchar(150) NOT NULL,
  `message` varchar(500) NOT NULL,
  `link` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `read_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`ID`, `acc_id`, `type`, `title`, `message`, `link`, `is_read`, `created_at`, `read_at`) VALUES
(44, 11, 'complaint_new', 'New complaint CMP-20261209-2230', 'A resident filed a new Neighbor Dispute complaint for Katarungang Pambarangay.', 'head_officer/manage_complaints.php?department=Katarungang+Pambarangay', 1, '2026-12-09 05:28:33', '2026-12-09 05:28:38'),
(45, 9, 'complaint_new', 'New complaint CMP-20261209-2230', 'A resident filed a new Neighbor Dispute complaint for Katarungang Pambarangay.', 'secretary/manage_complaints.php?department=Katarungang+Pambarangay', 0, '2026-12-09 05:28:33', NULL),
(46, 24, 'complaint_update', 'Complaint CMP-20261209-2230: Action Taken', 'Status changed from Pending to Action Taken.', 'user/index.php', 1, '2026-12-09 05:28:55', '2026-12-09 12:43:47'),
(47, 11, 'complaint_assigned', 'Complaint CMP-20261209-2230 assigned to you', 'You were assigned a Neighbor Dispute complaint (Katarungang Pambarangay).', 'secretary/manage_complaints.php?department=Katarungang+Pambarangay', 1, '2026-12-09 05:28:55', '2026-12-09 05:31:06'),
(48, 11, 'complaint_new', 'New complaint CMP-20261209-9629', 'A resident filed a new Boundary Dispute complaint for Katarungang Pambarangay.', 'head_officer/manage_complaints.php?department=Katarungang+Pambarangay', 1, '2026-12-09 05:31:47', '2026-12-09 05:31:58'),
(49, 9, 'complaint_new', 'New complaint CMP-20261209-9629', 'A resident filed a new Boundary Dispute complaint for Katarungang Pambarangay.', 'secretary/manage_complaints.php?department=Katarungang+Pambarangay', 0, '2026-12-09 05:31:47', NULL),
(50, 11, 'complaint_new', 'New complaint CMP-20261209-7643', 'A resident filed a new Boundary Dispute complaint for Katarungang Pambarangay.', 'head_officer/manage_complaints.php?department=Katarungang+Pambarangay', 1, '2026-12-09 12:33:08', '2026-12-09 12:33:16'),
(51, 9, 'complaint_new', 'New complaint CMP-20261209-7643', 'A resident filed a new Boundary Dispute complaint for Katarungang Pambarangay.', 'secretary/manage_complaints.php?department=Katarungang+Pambarangay', 0, '2026-12-09 12:33:08', NULL),
(52, 24, 'complaint_update', 'Complaint CMP-20261209-7643: Action Taken', 'Status changed from Pending to Action Taken.', 'user/index.php', 1, '2026-12-09 12:33:29', '2026-12-09 12:33:45'),
(53, 1, 'account_pending', 'New registration: Shawn2 Escuadra', '@s2 registered and is waiting for approval.', 'admin/pending_accounts.php', 1, '2026-12-09 12:39:52', '2026-12-09 12:39:57'),
(54, 11, 'complaint_new', 'New complaint CMP-20261209-9660', 'A resident filed a new Neighbor Dispute complaint for Katarungang Pambarangay.', 'head_officer/manage_complaints.php?department=Katarungang+Pambarangay', 1, '2026-12-09 12:42:09', '2026-12-09 12:42:15'),
(55, 9, 'complaint_new', 'New complaint CMP-20261209-9660', 'A resident filed a new Neighbor Dispute complaint for Katarungang Pambarangay.', 'secretary/manage_complaints.php?department=Katarungang+Pambarangay', 0, '2026-12-09 12:42:09', NULL),
(56, 24, 'complaint_update', 'Complaint CMP-20261209-9660: Action Taken', 'Status changed from Pending to Action Taken.\n1 new photo was added showing progress.', 'user/index.php', 1, '2026-12-09 12:43:16', '2026-12-09 12:43:34'),
(57, 24, 'complaint_update', 'Complaint CMP-20261209-2230: Under Investigation', 'Status changed from Action Taken to Under Investigation.', 'user/index.php', 1, '2026-12-09 13:01:24', '2026-12-09 13:01:46'),
(58, 24, 'complaint_update', 'Update on complaint CMP-20261209-2230', '1 new photo was added showing progress.', 'user/index.php', 1, '2026-12-09 13:01:37', '2026-12-09 13:01:45'),
(59, 24, 'complaint_update', 'Complaint CMP-20261209-2230: Action Taken', 'Status changed from Under Investigation to Action Taken.', 'user/index.php', 1, '2026-12-09 13:06:21', '2026-12-09 13:06:28'),
(60, 1, 'account_pending', 'New registration: Shawn3 Escuadra', '@s3 registered and is waiting for approval.', 'admin/pending_accounts.php', 1, '2026-12-09 15:48:49', '2026-12-09 15:48:54'),
(61, 11, 'complaint_new', 'New complaint CMP-20261209-7177', 'A resident filed a new Neighbor Dispute complaint for Katarungang Pambarangay.', 'head_officer/manage_complaints.php?department=Katarungang+Pambarangay', 0, '2026-12-09 15:49:34', NULL),
(62, 9, 'complaint_new', 'New complaint CMP-20261209-7177', 'A resident filed a new Neighbor Dispute complaint for Katarungang Pambarangay.', 'secretary/manage_complaints.php?department=Katarungang+Pambarangay', 0, '2026-12-09 15:49:34', NULL),
(63, 30, 'complaint_update', 'Complaint CMP-20261209-7177: Action Taken', 'Status changed from Pending to Action Taken.\n1 new photo was added showing progress.', 'user/index.php', 0, '2026-12-09 16:04:57', NULL),
(64, 24, 'complaint_update', 'Update on complaint CMP-20261209-2230', '1 new photo was added showing progress.', 'user/index.php', 1, '2026-12-09 16:07:36', '2026-12-09 21:49:04'),
(65, 30, 'complaint_update', 'Update on complaint CMP-20261209-7177', '1 new photo was added showing progress.', 'user/index.php', 0, '2026-12-09 16:08:11', NULL),
(66, 11, 'complaint_new', 'New complaint CMP-20261209-6381', 'A resident filed a new Noise Complaint complaint for Katarungang Pambarangay.', 'head_officer/manage_complaints.php?department=Katarungang+Pambarangay', 0, '2026-12-09 21:44:45', NULL),
(67, 9, 'complaint_new', 'New complaint CMP-20261209-6381', 'A resident filed a new Noise Complaint complaint for Katarungang Pambarangay.', 'secretary/manage_complaints.php?department=Katarungang+Pambarangay', 0, '2026-12-09 21:44:45', NULL),
(68, 11, 'complaint_new', 'New complaint CMP-20261209-8048', 'A resident filed a new Noise Complaint complaint for Katarungang Pambarangay.', 'head_officer/manage_complaints.php?department=Katarungang+Pambarangay', 0, '2026-12-09 21:44:57', NULL),
(69, 9, 'complaint_new', 'New complaint CMP-20261209-8048', 'A resident filed a new Noise Complaint complaint for Katarungang Pambarangay.', 'secretary/manage_complaints.php?department=Katarungang+Pambarangay', 0, '2026-12-09 21:44:57', NULL),
(70, 1, 'account_pending', 'New registration: Shawn4 Escuadra', '@s4 registered and is waiting for approval.', 'admin/pending_accounts.php', 1, '2026-12-09 21:45:45', '2026-12-09 21:45:48'),
(71, 24, 'complaint_update', 'Complaint CMP-20261209-6381: Under Investigation', 'Status changed from Pending to Under Investigation.\nRemarks: Under way\n1 new photo was added showing progress.', 'user/index.php', 1, '2026-12-09 21:49:41', '2026-12-09 21:49:50'),
(72, 1, 'password_reset', 'Password reset request', '@s4 asked for a password reset.', 'admin/manage_accounts.php', 0, '2026-12-09 22:17:39', NULL),
(73, 1, 'password_reset', 'Password reset request', '@s4 asked for a password reset.', 'admin/manage_accounts.php', 0, '2026-12-09 22:20:45', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `notif_watch`
--

CREATE TABLE `notif_watch` (
  `complaint_id` int(11) NOT NULL,
  `status` varchar(30) DEFAULT NULL,
  `assigned_to` int(11) DEFAULT NULL,
  `remarks_hash` char(32) NOT NULL DEFAULT '',
  `photos` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notif_watch`
--

INSERT INTO `notif_watch` (`complaint_id`, `status`, `assigned_to`, `remarks_hash`, `photos`) VALUES
(43, 'Action Taken', 11, 'd41d8cd98f00b204e9800998ecf8427e', 2),
(45, 'Action Taken', 11, 'd41d8cd98f00b204e9800998ecf8427e', 0),
(46, 'Action Taken', 11, 'd41d8cd98f00b204e9800998ecf8427e', 1),
(47, 'Action Taken', 11, 'd41d8cd98f00b204e9800998ecf8427e', 2),
(48, 'Under Investigation', 11, '6c43a1160535016beb5275fffe82738d', 1),
(49, 'Pending', NULL, 'd41d8cd98f00b204e9800998ecf8427e', 0);

-- --------------------------------------------------------

--
-- Table structure for table `notif_watch_meta`
--

CREATE TABLE `notif_watch_meta` (
  `k` varchar(30) NOT NULL,
  `v` varchar(64) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notif_watch_meta`
--

INSERT INTO `notif_watch_meta` (`k`, `v`) VALUES
('account_id', '31'),
('feedback_id', '0'),
('reset_at', ''),
('seeded', '1'),
('version', '5e69a6b27789fbd307712c9c7c42a2a7');

-- --------------------------------------------------------

--
-- Table structure for table `permanent_deletion_log`
--

CREATE TABLE `permanent_deletion_log` (
  `ID` int(11) NOT NULL,
  `reference_no` varchar(30) NOT NULL,
  `category` varchar(50) NOT NULL,
  `department` varchar(100) NOT NULL,
  `status` varchar(20) NOT NULL,
  `deleted_by` int(11) DEFAULT NULL,
  `reason` varchar(20) NOT NULL,
  `deleted_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `recycle_bin`
--

CREATE TABLE `recycle_bin` (
  `ID` int(11) NOT NULL,
  `reference_no` varchar(30) NOT NULL,
  `category` varchar(50) NOT NULL,
  `department` varchar(100) NOT NULL,
  `status` varchar(20) NOT NULL,
  `reason` varchar(20) NOT NULL,
  `complaint_data` longtext NOT NULL,
  `feedback_data` longtext DEFAULT NULL,
  `photos_data` longtext DEFAULT NULL,
  `deleted_by` int(11) DEFAULT NULL,
  `deleted_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `rejected_registrations`
--

CREATE TABLE `rejected_registrations` (
  `contact_number` varchar(20) NOT NULL,
  `rejected_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `accounts`
--
ALTER TABLE `accounts`
  ADD PRIMARY KEY (`ID`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `contact_number` (`contact_number`);

--
-- Indexes for table `announcements`
--
ALTER TABLE `announcements`
  ADD PRIMARY KEY (`ID`),
  ADD KEY `idx_acc_id` (`acc_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`ID`),
  ADD UNIQUE KEY `category` (`category`);

--
-- Indexes for table `complaints`
--
ALTER TABLE `complaints`
  ADD PRIMARY KEY (`ID`),
  ADD UNIQUE KEY `reference_no` (`reference_no`),
  ADD KEY `complaints_ibfk_1` (`acc_id`),
  ADD KEY `complaints_ibfk_2` (`assigned_to`);

--
-- Indexes for table `complaint_activity_log`
--
ALTER TABLE `complaint_activity_log`
  ADD PRIMARY KEY (`ID`),
  ADD KEY `idx_activity_type` (`activity_type`),
  ADD KEY `idx_reference_no` (`reference_no`),
  ADD KEY `idx_happened_at` (`happened_at`);

--
-- Indexes for table `complaint_update_photos`
--
ALTER TABLE `complaint_update_photos`
  ADD PRIMARY KEY (`ID`),
  ADD KEY `complaint_id` (`complaint_id`);

--
-- Indexes for table `deletion_log`
--
ALTER TABLE `deletion_log`
  ADD PRIMARY KEY (`ID`),
  ADD KEY `deleted_by` (`deleted_by`);

--
-- Indexes for table `feedback`
--
ALTER TABLE `feedback`
  ADD PRIMARY KEY (`ID`),
  ADD UNIQUE KEY `complaint_id` (`complaint_id`,`acc_id`),
  ADD KEY `feedback_ibfk_2` (`acc_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`ID`),
  ADD KEY `idx_notif_user` (`acc_id`,`is_read`,`ID`);

--
-- Indexes for table `notif_watch`
--
ALTER TABLE `notif_watch`
  ADD PRIMARY KEY (`complaint_id`);

--
-- Indexes for table `notif_watch_meta`
--
ALTER TABLE `notif_watch_meta`
  ADD PRIMARY KEY (`k`);

--
-- Indexes for table `permanent_deletion_log`
--
ALTER TABLE `permanent_deletion_log`
  ADD PRIMARY KEY (`ID`),
  ADD KEY `deleted_by` (`deleted_by`);

--
-- Indexes for table `recycle_bin`
--
ALTER TABLE `recycle_bin`
  ADD PRIMARY KEY (`ID`),
  ADD UNIQUE KEY `reference_no` (`reference_no`),
  ADD KEY `deleted_by` (`deleted_by`);

--
-- Indexes for table `rejected_registrations`
--
ALTER TABLE `rejected_registrations`
  ADD PRIMARY KEY (`contact_number`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `accounts`
--
ALTER TABLE `accounts`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT for table `announcements`
--
ALTER TABLE `announcements`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `complaints`
--
ALTER TABLE `complaints`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=50;

--
-- AUTO_INCREMENT for table `complaint_activity_log`
--
ALTER TABLE `complaint_activity_log`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=59;

--
-- AUTO_INCREMENT for table `complaint_update_photos`
--
ALTER TABLE `complaint_update_photos`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=58;

--
-- AUTO_INCREMENT for table `deletion_log`
--
ALTER TABLE `deletion_log`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `feedback`
--
ALTER TABLE `feedback`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=74;

--
-- AUTO_INCREMENT for table `permanent_deletion_log`
--
ALTER TABLE `permanent_deletion_log`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `recycle_bin`
--
ALTER TABLE `recycle_bin`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `announcements`
--
ALTER TABLE `announcements`
  ADD CONSTRAINT `announcements_ibfk_1` FOREIGN KEY (`acc_id`) REFERENCES `accounts` (`ID`) ON UPDATE CASCADE;

--
-- Constraints for table `complaints`
--
ALTER TABLE `complaints`
  ADD CONSTRAINT `complaints_ibfk_1` FOREIGN KEY (`acc_id`) REFERENCES `accounts` (`ID`) ON UPDATE CASCADE,
  ADD CONSTRAINT `complaints_ibfk_2` FOREIGN KEY (`assigned_to`) REFERENCES `accounts` (`ID`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `deletion_log`
--
ALTER TABLE `deletion_log`
  ADD CONSTRAINT `deletion_log_ibfk_1` FOREIGN KEY (`deleted_by`) REFERENCES `accounts` (`ID`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `feedback`
--
ALTER TABLE `feedback`
  ADD CONSTRAINT `feedback_ibfk_1` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`ID`) ON UPDATE CASCADE,
  ADD CONSTRAINT `feedback_ibfk_2` FOREIGN KEY (`acc_id`) REFERENCES `accounts` (`ID`) ON UPDATE CASCADE;

--
-- Constraints for table `recycle_bin`
--
ALTER TABLE `recycle_bin`
  ADD CONSTRAINT `recycle_bin_ibfk_1` FOREIGN KEY (`deleted_by`) REFERENCES `accounts` (`ID`) ON DELETE SET NULL ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
