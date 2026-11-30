-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 29, 2026 at 01:25 PM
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
-- Database: `studyhub`
--

-- --------------------------------------------------------

--
-- Table structure for table `account_deactivations`
--

CREATE TABLE `account_deactivations` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `deactivated_by` int(10) UNSIGNED NOT NULL,
  `violation_category` varchar(60) NOT NULL,
  `reason` text NOT NULL,
  `warnings_in_month` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `severe_override` tinyint(1) NOT NULL DEFAULT 0,
  `deactivated_at` datetime NOT NULL DEFAULT current_timestamp(),
  `reactivated_at` datetime DEFAULT NULL,
  `reactivated_by` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `account_deactivations`
--

INSERT INTO `account_deactivations` (`id`, `user_id`, `deactivated_by`, `violation_category`, `reason`, `warnings_in_month`, `severe_override`, `deactivated_at`, `reactivated_at`, `reactivated_by`) VALUES
(1, 1, 4, 'Disrespectful or harassing behavior', 'ef3g4h4h4h4j5j5j5j5j5j5j5j5', 4, 0, '2026-11-27 15:24:57', '2026-11-27 15:26:15', 4);

-- --------------------------------------------------------

--
-- Table structure for table `appeals`
--

CREATE TABLE `appeals` (
  `id` int(10) UNSIGNED NOT NULL,
  `deactivation_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `reason` varchar(150) NOT NULL,
  `statement` text NOT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `decided_by` int(10) UNSIGNED DEFAULT NULL,
  `decision_note` text DEFAULT NULL,
  `submitted_at` datetime NOT NULL DEFAULT current_timestamp(),
  `decided_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `appeals`
--

INSERT INTO `appeals` (`id`, `deactivation_id`, `user_id`, `reason`, `statement`, `status`, `decided_by`, `decision_note`, `submitted_at`, `decided_at`) VALUES
(1, 1, 1, 'cwcihciwqhchqocqowuhcqqu', 'cwwchvqwhvlqclqbsljqsbvjlsqvbsjbvbsvjqbvsjlvbqjsvjvbqsv', 'approved', 4, 'dkvoiewhvowihviwhviowvwohviwoiwehvw', '2026-11-27 15:26:00', '2026-11-27 15:26:15');

-- --------------------------------------------------------

--
-- Table structure for table `comments`
--

CREATE TABLE `comments` (
  `id` int(10) UNSIGNED NOT NULL,
  `post_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `body` text NOT NULL,
  `status` enum('visible','hidden','deleted') NOT NULL DEFAULT 'visible',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `comments`
--

INSERT INTO `comments` (`id`, `post_id`, `user_id`, `body`, `status`, `created_at`, `updated_at`) VALUES
(1, 2, 1, 'Bayot kenchie', 'visible', '2026-11-26 15:46:41', NULL),
(2, 1, 1, 'baot kenchieeee', 'visible', '2026-11-26 15:47:02', NULL),
(3, 2, 2, 'amo na', 'visible', '2026-11-26 15:47:47', NULL),
(4, 3, 2, 'Information security', 'visible', '2026-11-27 13:51:48', NULL),
(5, 3, 3, 'white hat', 'visible', '2026-11-27 13:52:42', NULL),
(6, 5, 1, 'vvvh', 'visible', '2026-11-27 15:12:00', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `favorites`
--

CREATE TABLE `favorites` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `post_id` int(10) UNSIGNED NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `favorites`
--

INSERT INTO `favorites` (`id`, `user_id`, `post_id`, `created_at`) VALUES
(2, 3, 2, '2026-11-27 08:22:32'),
(4, 2, 2, '2026-11-27 13:28:55'),
(5, 2, 3, '2026-11-27 13:51:28');

-- --------------------------------------------------------

--
-- Table structure for table `follows`
--

CREATE TABLE `follows` (
  `id` int(10) UNSIGNED NOT NULL,
  `follower_id` int(10) UNSIGNED NOT NULL,
  `following_id` int(10) UNSIGNED NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `follows`
--

INSERT INTO `follows` (`id`, `follower_id`, `following_id`, `created_at`) VALUES
(1, 1, 3, '2026-11-28 19:42:04');

-- --------------------------------------------------------

--
-- Table structure for table `moderation_logs`
--

CREATE TABLE `moderation_logs` (
  `id` int(10) UNSIGNED NOT NULL,
  `admin_id` int(10) UNSIGNED NOT NULL,
  `action` varchar(50) NOT NULL,
  `target_user_id` int(10) UNSIGNED DEFAULT NULL,
  `target_type` varchar(20) DEFAULT NULL,
  `target_id` int(10) UNSIGNED DEFAULT NULL,
  `reason` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `moderation_logs`
--

INSERT INTO `moderation_logs` (`id`, `admin_id`, `action`, `target_user_id`, `target_type`, `target_id`, `reason`, `created_at`) VALUES
(1, 4, 'issue_warning', 1, 'user', 1, 'Disrespectful or harassing behavior: bayot kenchie post has violated', '2026-11-27 15:20:30'),
(2, 4, 'issue_warning', 1, 'user', 1, 'Disrespectful or harassing behavior: bayot kenchie', '2026-11-27 15:22:43'),
(3, 4, 'issue_warning', 1, 'user', 1, 'Disrespectful or harassing behavior: ceevb3n', '2026-11-27 15:23:04'),
(4, 4, 'issue_warning', 1, 'user', 1, 'Disrespectful or harassing behavior: q q fqf2g2g', '2026-11-27 15:23:26'),
(5, 4, 'deactivate', 1, 'user', 1, 'Disrespectful or harassing behavior: ef3g4h4h4h4j5j5j5j5j5j5j5j5', '2026-11-27 15:24:57'),
(6, 4, 'appeal_approved', 1, 'appeal', 1, 'dkvoiewhvowihviwhviowvwohviwoiwehvw', '2026-11-27 15:26:15');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `type` varchar(40) NOT NULL,
  `message` varchar(255) NOT NULL,
  `link` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `type`, `message`, `link`, `is_read`, `created_at`) VALUES
(1, 2, 'room_added', 'You were added to the room \"DCN\".', 'student/room.php?id=1', 1, '2026-11-26 15:45:50'),
(2, 3, 'room_added', 'You were added to the room \"IAS\".', 'student/room.php?id=2', 1, '2026-11-27 13:54:24'),
(3, 2, 'room_added', 'You were added to the room \"DCN\".', 'student/room.php?id=1', 0, '2026-11-27 15:14:00'),
(4, 3, 'room_added', 'You were added to the room \"DCN\".', 'student/room.php?id=1', 0, '2026-11-27 15:14:28'),
(5, 1, 'warning', 'Warning 1 of 3 this month: Disrespectful or harassing behavior. Please review the community guidelines. Reason: bayot kenchie post has violated', 'rules.php', 1, '2026-11-27 15:20:30'),
(6, 1, 'warning', 'Warning 2 of 3 this month: Disrespectful or harassing behavior. Please review the community guidelines. Reason: bayot kenchie', 'rules.php', 1, '2026-11-27 15:22:43'),
(7, 1, 'final_warning', 'FINAL warning (3 of 3 this month): Disrespectful or harassing behavior. Further violations may result in account deactivation. Reason: ceevb3n', 'rules.php', 1, '2026-11-27 15:23:04'),
(8, 1, 'warning', 'Warning #4 this month: Disrespectful or harassing behavior. Further violations may result in account deactivation. Reason: q q fqf2g2g', 'rules.php', 1, '2026-11-27 15:23:26'),
(9, 1, 'deactivated', 'Your account was deactivated: Disrespectful or harassing behavior. Log in to read the reason and submit an appeal.', NULL, 1, '2026-11-27 15:24:57'),
(10, 1, 'appeal_received', 'Your appeal was received and is waiting for review.', 'account-status.php', 1, '2026-11-27 15:26:00'),
(11, 1, 'appeal_approved', 'Your appeal was approved. dkvoiewhvowihviwhviowvwohviwoiwehvw', NULL, 1, '2026-11-27 15:26:15'),
(12, 1, 'reactivated', 'Your account was reactivated. Welcome back.', NULL, 1, '2026-11-27 15:26:15'),
(13, 3, 'follow', 'EREBUS started following you.', 'student/user.php?id=1', 0, '2026-11-28 19:42:04');

-- --------------------------------------------------------

--
-- Table structure for table `posts`
--

CREATE TABLE `posts` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `room_id` int(10) UNSIGNED DEFAULT NULL,
  `subject_id` int(10) UNSIGNED NOT NULL,
  `title` varchar(150) NOT NULL,
  `explanation` text NOT NULL,
  `questions` text NOT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `status` enum('published','hidden','deleted') NOT NULL DEFAULT 'published',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `posts`
--

INSERT INTO `posts` (`id`, `user_id`, `room_id`, `subject_id`, `title`, `explanation`, `questions`, `image_path`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, NULL, 3, 'Bayot kenchie', 'Paano ma factory reset hi kenchie', 'na bibinayot', NULL, 'deleted', '2026-11-26 14:27:20', '2026-11-28 14:27:48'),
(2, 1, 1, 3, 'cisco', 'bastaaaaaqwgqgwqgq', 'aaaaaaaaascsvqwgwqgqwgq', NULL, 'published', '2026-11-26 15:42:16', '2026-11-27 13:29:10'),
(3, 2, NULL, 3, 'IAS', '3 princples of IAS', 'qjkbqwbqwfwqfqw', 'uploads/private_posts/72eb16e15315f2152daa8e264290e9ea.jpg', 'published', '2026-11-27 13:50:57', NULL),
(4, 2, 2, 3, '3 PRINCIPLES OF IAS', 'CORE PRINCIPLES OF IAS', 'WHA ARE THE 3 CRE PRINCIPLES', NULL, 'published', '2026-11-27 13:55:29', NULL),
(5, 1, NULL, 3, 'DCN', 'san o dawla an seminar', 'online or physical', NULL, 'deleted', '2026-11-27 15:10:56', '2026-11-28 14:31:13'),
(6, 1, NULL, 3, 'Seminar', 'Security seminar', 'What day was it again? and where will it be?', NULL, 'published', '2026-11-28 14:28:36', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `problem_reports`
--

CREATE TABLE `problem_reports` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `category` varchar(60) NOT NULL,
  `subject` varchar(120) NOT NULL,
  `description` text NOT NULL,
  `page_url` varchar(255) DEFAULT NULL,
  `status` enum('open','in_progress','resolved') NOT NULL DEFAULT 'open',
  `admin_note` varchar(500) DEFAULT NULL,
  `handled_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `problem_reports`
--

INSERT INTO `problem_reports` (`id`, `user_id`, `category`, `subject`, `description`, `page_url`, `status`, `admin_note`, `handled_by`, `created_at`, `updated_at`) VALUES
(1, 1, 'Problem with a post, comment or user', 'fafafafasfawf', 'afsfasfasgweG WEgrwbwfbwQVWETRVWEBF', 'FAFASFASFWEFAEG', 'open', NULL, NULL, '2026-11-28 14:31:02', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `reading_history`
--

CREATE TABLE `reading_history` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `post_id` int(10) UNSIGNED NOT NULL,
  `last_viewed_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reading_history`
--

INSERT INTO `reading_history` (`id`, `user_id`, `post_id`, `last_viewed_at`) VALUES
(1, 1, 1, '2026-11-26 15:47:02'),
(5, 1, 2, '2026-11-28 14:31:16'),
(6, 2, 1, '2026-11-26 16:25:51'),
(13, 2, 2, '2026-11-27 13:28:53'),
(19, 3, 1, '2026-11-26 16:30:53'),
(21, 3, 2, '2026-11-27 08:22:31'),
(31, 2, 3, '2026-11-27 13:52:45'),
(35, 3, 3, '2026-11-27 13:52:42'),
(38, 2, 4, '2026-11-27 13:55:40'),
(40, 1, 3, '2026-11-28 08:47:58'),
(42, 1, 5, '2026-11-28 14:27:40'),
(49, 1, 6, '2026-11-28 14:28:36');

-- --------------------------------------------------------

--
-- Table structure for table `reports`
--

CREATE TABLE `reports` (
  `id` int(10) UNSIGNED NOT NULL,
  `reporter_id` int(10) UNSIGNED NOT NULL,
  `content_type` enum('post','comment') NOT NULL,
  `post_id` int(10) UNSIGNED DEFAULT NULL,
  `comment_id` int(10) UNSIGNED DEFAULT NULL,
  `reason` varchar(60) NOT NULL,
  `description` varchar(500) DEFAULT NULL,
  `status` enum('pending','resolved','dismissed') NOT NULL DEFAULT 'pending',
  `reviewed_by` int(10) UNSIGNED DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `admin_note` varchar(500) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `rooms`
--

CREATE TABLE `rooms` (
  `id` int(10) UNSIGNED NOT NULL,
  `owner_id` int(10) UNSIGNED NOT NULL,
  `name` varchar(80) NOT NULL,
  `description` varchar(300) DEFAULT NULL,
  `visibility` enum('public','private') NOT NULL DEFAULT 'public',
  `status` enum('active','hidden','deleted') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `rooms`
--

INSERT INTO `rooms` (`id`, `owner_id`, `name`, `description`, `visibility`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 'DCN', 'discussion', 'private', 'active', '2026-11-26 15:40:42', NULL),
(2, 2, 'IAS', 'Class discssion', 'private', 'active', '2026-11-27 13:53:59', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `room_members`
--

CREATE TABLE `room_members` (
  `id` int(10) UNSIGNED NOT NULL,
  `room_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `member_role` enum('owner','member') NOT NULL DEFAULT 'member',
  `added_by` int(10) UNSIGNED DEFAULT NULL,
  `joined_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `room_members`
--

INSERT INTO `room_members` (`id`, `room_id`, `user_id`, `member_role`, `added_by`, `joined_at`) VALUES
(1, 1, 1, 'owner', NULL, '2026-11-26 15:40:42'),
(3, 2, 2, 'owner', NULL, '2026-11-27 13:53:59'),
(4, 2, 3, 'member', 2, '2026-11-27 13:54:24'),
(5, 1, 2, 'member', 1, '2026-11-27 15:14:00'),
(6, 1, 3, 'member', 1, '2026-11-27 15:14:28');

-- --------------------------------------------------------

--
-- Table structure for table `study_sessions`
--

CREATE TABLE `study_sessions` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `subject` varchar(100) NOT NULL,
  `study_date` date NOT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `duration_seconds` int(10) UNSIGNED NOT NULL,
  `notes` varchar(500) DEFAULT NULL,
  `source` enum('timer','manual') NOT NULL DEFAULT 'timer',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `study_sessions`
--

INSERT INTO `study_sessions` (`id`, `user_id`, `subject`, `study_date`, `start_time`, `end_time`, `duration_seconds`, `notes`, `source`, `created_at`) VALUES
(1, 1, 'exams', '2026-11-27', '07:52:40', '08:48:18', 3338, 'dcn', 'timer', '2026-11-27 08:48:18');

-- --------------------------------------------------------

--
-- Table structure for table `subject_tags`
--

CREATE TABLE `subject_tags` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(60) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `subject_tags`
--

INSERT INTO `subject_tags` (`id`, `name`, `is_active`) VALUES
(1, 'Mathematics', 1),
(2, 'Science', 1),
(3, 'Programming / IT', 1),
(4, 'English', 1),
(5, 'Filipino', 1),
(6, 'Social Studies', 1),
(7, 'Engineering', 1),
(8, 'Architecture', 1),
(9, 'Health / Medical', 1),
(10, 'Business / Accounting', 1),
(11, 'Education', 1),
(12, 'Other', 1);

-- --------------------------------------------------------

--
-- Table structure for table `terms_acceptance`
--

CREATE TABLE `terms_acceptance` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `terms_version` varchar(10) NOT NULL,
  `accepted_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `terms_acceptance`
--

INSERT INTO `terms_acceptance` (`id`, `user_id`, `terms_version`, `accepted_at`) VALUES
(1, 1, '1.1', '2026-11-26 14:24:55'),
(2, 2, '1.1', '2026-11-26 15:44:12'),
(3, 3, '1.1', '2026-11-26 16:30:10');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `nickname` varchar(30) NOT NULL,
  `nickname_changed_at` datetime DEFAULT NULL,
  `real_name` varchar(100) NOT NULL,
  `real_name_visibility` enum('private','public') NOT NULL DEFAULT 'private',
  `age` tinyint(3) UNSIGNED DEFAULT NULL,
  `age_visibility` enum('private','public') NOT NULL DEFAULT 'private',
  `user_type` enum('student','teacher') DEFAULT NULL,
  `is_college` tinyint(1) NOT NULL DEFAULT 0,
  `course` varchar(100) DEFAULT NULL,
  `profile_picture` varchar(255) DEFAULT NULL,
  `bio` varchar(300) DEFAULT NULL,
  `theme_preference` enum('light','dark') NOT NULL DEFAULT 'light',
  `show_active_status` tinyint(1) NOT NULL DEFAULT 1,
  `followers_visibility` enum('public','private') NOT NULL DEFAULT 'public',
  `following_visibility` enum('public','private') NOT NULL DEFAULT 'public',
  `account_status` enum('active','deactivated') NOT NULL DEFAULT 'active',
  `role` enum('member','admin') NOT NULL DEFAULT 'member',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `last_login_at` datetime DEFAULT NULL,
  `last_active_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `email`, `password_hash`, `nickname`, `nickname_changed_at`, `real_name`, `real_name_visibility`, `age`, `age_visibility`, `user_type`, `is_college`, `course`, `profile_picture`, `bio`, `theme_preference`, `show_active_status`, `followers_visibility`, `following_visibility`, `account_status`, `role`, `created_at`, `last_login_at`, `last_active_at`) VALUES
(1, 'racer@gmail.com', '$2y$10$zDR/wWnp1n.B4C32CJ15EOsbEaLdX3izPAhUn8.2wFV/8IxTR2LYy', 'EREBUS', NULL, 'Xhandrel R. De Vera', 'private', 20, 'private', 'student', 1, 'BS Information Technology', 'uploads/avatars/d2fa9ac2a60400e5d5b6bb1fd54ec8e6.jpg', NULL, 'dark', 1, 'public', 'private', 'active', 'member', '2026-11-26 14:24:55', '2026-11-28 00:03:27', '2026-11-29 20:15:37'),
(2, 'gab@gmail.com', '$2y$10$2yI9sfWbGxCusH6wTi6BUOaoQ.wNy3C7S/mrWO68WMPh/9YpNnsVq', 'Gab', NULL, 'Gabriel Modesto', 'private', 25, 'private', 'student', 1, 'BS Information Technology', NULL, NULL, 'dark', 1, 'public', 'public', 'active', 'member', '2026-11-26 15:44:12', '2026-11-27 13:49:22', '2026-11-27 13:55:29'),
(3, 'carlos@gmail.com', '$2y$10$F41uGmc6QRWmCFd02o1OQud6cpN4lWqmsNrzvW8C2EBBMkX7c9Bxm', 'EPESON', NULL, 'CARLOS', 'private', 20, 'private', 'student', 1, 'BS Civil Engineering', NULL, NULL, 'dark', 1, 'public', 'public', 'active', 'member', '2026-11-26 16:30:10', '2026-11-27 13:52:07', '2026-11-27 14:05:55'),
(4, 'admin@gmail.com', '$2y$10$FKzyUgSoBVyy9Iy3S.G8leXGtpy7rol4vu4ViPMA/V7GOc8BVvfkC', 'Administrator', NULL, 'Administrator', 'private', NULL, 'private', NULL, 0, NULL, NULL, NULL, 'dark', 1, 'public', 'public', 'active', 'admin', '2026-11-27 14:39:07', '2026-11-28 00:02:56', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `warnings`
--

CREATE TABLE `warnings` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `issued_by` int(10) UNSIGNED NOT NULL,
  `violation_category` varchar(60) NOT NULL,
  `reason` text NOT NULL,
  `related_post_id` int(10) UNSIGNED DEFAULT NULL,
  `related_comment_id` int(10) UNSIGNED DEFAULT NULL,
  `related_report_id` int(10) UNSIGNED DEFAULT NULL,
  `is_final` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `warnings`
--

INSERT INTO `warnings` (`id`, `user_id`, `issued_by`, `violation_category`, `reason`, `related_post_id`, `related_comment_id`, `related_report_id`, `is_final`, `created_at`) VALUES
(1, 1, 4, 'Disrespectful or harassing behavior', 'bayot kenchie post has violated', 1, NULL, NULL, 0, '2026-11-27 15:20:30'),
(2, 1, 4, 'Disrespectful or harassing behavior', 'bayot kenchie', 2, NULL, NULL, 0, '2026-11-27 15:22:43'),
(3, 1, 4, 'Disrespectful or harassing behavior', 'ceevb3n', 1, NULL, NULL, 1, '2026-11-27 15:23:04'),
(4, 1, 4, 'Disrespectful or harassing behavior', 'q q fqf2g2g', 1, NULL, NULL, 0, '2026-11-27 15:23:26');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `account_deactivations`
--
ALTER TABLE `account_deactivations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_deact_user` (`user_id`),
  ADD KEY `fk_deact_admin` (`deactivated_by`),
  ADD KEY `fk_deact_react` (`reactivated_by`);

--
-- Indexes for table `appeals`
--
ALTER TABLE `appeals`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_appeal_per_case` (`deactivation_id`),
  ADD KEY `idx_appeals_status` (`status`,`submitted_at`),
  ADD KEY `fk_appeal_user` (`user_id`),
  ADD KEY `fk_appeal_admin` (`decided_by`);

--
-- Indexes for table `comments`
--
ALTER TABLE `comments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_comments_post` (`post_id`,`status`,`created_at`),
  ADD KEY `idx_comments_user` (`user_id`);

--
-- Indexes for table `favorites`
--
ALTER TABLE `favorites`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_favorite` (`user_id`,`post_id`),
  ADD KEY `fk_fav_post` (`post_id`);

--
-- Indexes for table `follows`
--
ALTER TABLE `follows`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_follow` (`follower_id`,`following_id`),
  ADD KEY `idx_follow_following` (`following_id`);

--
-- Indexes for table `moderation_logs`
--
ALTER TABLE `moderation_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_logs_date` (`created_at`),
  ADD KEY `idx_logs_target` (`target_user_id`),
  ADD KEY `fk_logs_admin` (`admin_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_notif_user` (`user_id`,`is_read`,`created_at`);

--
-- Indexes for table `posts`
--
ALTER TABLE `posts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_posts_feed` (`room_id`,`status`,`created_at`),
  ADD KEY `idx_posts_user` (`user_id`),
  ADD KEY `idx_posts_subject` (`subject_id`);

--
-- Indexes for table `problem_reports`
--
ALTER TABLE `problem_reports`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_problem_status` (`status`,`created_at`),
  ADD KEY `idx_problem_user` (`user_id`),
  ADD KEY `fk_problem_admin` (`handled_by`);

--
-- Indexes for table `reading_history`
--
ALTER TABLE `reading_history`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_history` (`user_id`,`post_id`),
  ADD KEY `idx_history_time` (`user_id`,`last_viewed_at`),
  ADD KEY `fk_hist_post` (`post_id`);

--
-- Indexes for table `reports`
--
ALTER TABLE `reports`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_reports_status` (`status`,`created_at`),
  ADD KEY `fk_reports_reporter` (`reporter_id`),
  ADD KEY `fk_reports_post` (`post_id`),
  ADD KEY `fk_reports_comment` (`comment_id`),
  ADD KEY `fk_reports_reviewer` (`reviewed_by`);

--
-- Indexes for table `rooms`
--
ALTER TABLE `rooms`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_rooms_owner` (`owner_id`),
  ADD KEY `idx_rooms_visibility` (`visibility`,`status`);

--
-- Indexes for table `room_members`
--
ALTER TABLE `room_members`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_room_user` (`room_id`,`user_id`),
  ADD KEY `idx_members_user` (`user_id`),
  ADD KEY `fk_members_added_by` (`added_by`);

--
-- Indexes for table `study_sessions`
--
ALTER TABLE `study_sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_study_user_date` (`user_id`,`study_date`);

--
-- Indexes for table `subject_tags`
--
ALTER TABLE `subject_tags`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_subject_name` (`name`);

--
-- Indexes for table `terms_acceptance`
--
ALTER TABLE `terms_acceptance`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_terms_user` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_users_email` (`email`),
  ADD UNIQUE KEY `uq_users_nickname` (`nickname`),
  ADD KEY `idx_users_status` (`account_status`),
  ADD KEY `idx_users_role` (`role`);

--
-- Indexes for table `warnings`
--
ALTER TABLE `warnings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_warnings_user_date` (`user_id`,`created_at`),
  ADD KEY `fk_warn_admin` (`issued_by`),
  ADD KEY `fk_warn_post` (`related_post_id`),
  ADD KEY `fk_warn_comment` (`related_comment_id`),
  ADD KEY `fk_warn_report` (`related_report_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `account_deactivations`
--
ALTER TABLE `account_deactivations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `appeals`
--
ALTER TABLE `appeals`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `comments`
--
ALTER TABLE `comments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `favorites`
--
ALTER TABLE `favorites`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `follows`
--
ALTER TABLE `follows`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `moderation_logs`
--
ALTER TABLE `moderation_logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `posts`
--
ALTER TABLE `posts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `problem_reports`
--
ALTER TABLE `problem_reports`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `reading_history`
--
ALTER TABLE `reading_history`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=51;

--
-- AUTO_INCREMENT for table `reports`
--
ALTER TABLE `reports`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `rooms`
--
ALTER TABLE `rooms`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `room_members`
--
ALTER TABLE `room_members`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `study_sessions`
--
ALTER TABLE `study_sessions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `subject_tags`
--
ALTER TABLE `subject_tags`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `terms_acceptance`
--
ALTER TABLE `terms_acceptance`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `warnings`
--
ALTER TABLE `warnings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `account_deactivations`
--
ALTER TABLE `account_deactivations`
  ADD CONSTRAINT `fk_deact_admin` FOREIGN KEY (`deactivated_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_deact_react` FOREIGN KEY (`reactivated_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_deact_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `appeals`
--
ALTER TABLE `appeals`
  ADD CONSTRAINT `fk_appeal_admin` FOREIGN KEY (`decided_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_appeal_deact` FOREIGN KEY (`deactivation_id`) REFERENCES `account_deactivations` (`id`),
  ADD CONSTRAINT `fk_appeal_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `comments`
--
ALTER TABLE `comments`
  ADD CONSTRAINT `fk_comments_post` FOREIGN KEY (`post_id`) REFERENCES `posts` (`id`),
  ADD CONSTRAINT `fk_comments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `favorites`
--
ALTER TABLE `favorites`
  ADD CONSTRAINT `fk_fav_post` FOREIGN KEY (`post_id`) REFERENCES `posts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_fav_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `follows`
--
ALTER TABLE `follows`
  ADD CONSTRAINT `fk_follow_follower` FOREIGN KEY (`follower_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_follow_following` FOREIGN KEY (`following_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `moderation_logs`
--
ALTER TABLE `moderation_logs`
  ADD CONSTRAINT `fk_logs_admin` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_logs_target` FOREIGN KEY (`target_user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `posts`
--
ALTER TABLE `posts`
  ADD CONSTRAINT `fk_posts_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`),
  ADD CONSTRAINT `fk_posts_subject` FOREIGN KEY (`subject_id`) REFERENCES `subject_tags` (`id`),
  ADD CONSTRAINT `fk_posts_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `problem_reports`
--
ALTER TABLE `problem_reports`
  ADD CONSTRAINT `fk_problem_admin` FOREIGN KEY (`handled_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_problem_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `reading_history`
--
ALTER TABLE `reading_history`
  ADD CONSTRAINT `fk_hist_post` FOREIGN KEY (`post_id`) REFERENCES `posts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_hist_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reports`
--
ALTER TABLE `reports`
  ADD CONSTRAINT `fk_reports_comment` FOREIGN KEY (`comment_id`) REFERENCES `comments` (`id`),
  ADD CONSTRAINT `fk_reports_post` FOREIGN KEY (`post_id`) REFERENCES `posts` (`id`),
  ADD CONSTRAINT `fk_reports_reporter` FOREIGN KEY (`reporter_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_reports_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `rooms`
--
ALTER TABLE `rooms`
  ADD CONSTRAINT `fk_rooms_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `room_members`
--
ALTER TABLE `room_members`
  ADD CONSTRAINT `fk_members_added_by` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_members_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_members_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `study_sessions`
--
ALTER TABLE `study_sessions`
  ADD CONSTRAINT `fk_study_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `terms_acceptance`
--
ALTER TABLE `terms_acceptance`
  ADD CONSTRAINT `fk_terms_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `warnings`
--
ALTER TABLE `warnings`
  ADD CONSTRAINT `fk_warn_admin` FOREIGN KEY (`issued_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_warn_comment` FOREIGN KEY (`related_comment_id`) REFERENCES `comments` (`id`),
  ADD CONSTRAINT `fk_warn_post` FOREIGN KEY (`related_post_id`) REFERENCES `posts` (`id`),
  ADD CONSTRAINT `fk_warn_report` FOREIGN KEY (`related_report_id`) REFERENCES `reports` (`id`),
  ADD CONSTRAINT `fk_warn_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
