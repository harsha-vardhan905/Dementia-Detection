-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jan 06, 2026 at 05:13 AM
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
-- Database: `dementia`
--

-- --------------------------------------------------------

--
-- Table structure for table `app_version`
--

CREATE TABLE `app_version` (
  `version_id` int(11) NOT NULL,
  `version_name` varchar(20) DEFAULT NULL,
  `release_date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `languages`
--

CREATE TABLE `languages` (
  `language_code` varchar(5) NOT NULL,
  `language_name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `languages`
--

INSERT INTO `languages` (`language_code`, `language_name`) VALUES
('en', 'English'),
('hi', 'Hindi'),
('kn', 'Kannada'),
('ml', 'Malayalam'),
('ta', 'Tamil'),
('te', 'Telugu');

-- --------------------------------------------------------

--
-- Table structure for table `nback_tasks`
--

CREATE TABLE `nback_tasks` (
  `nback_id` int(11) NOT NULL,
  `session_id` int(11) NOT NULL,
  `n_value` int(11) DEFAULT NULL,
  `stimuli_sequence` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`stimuli_sequence`)),
  `user_responses` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`user_responses`)),
  `accuracy_score` float DEFAULT NULL,
  `average_response_time` float DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `nback_tasks`
--

INSERT INTO `nback_tasks` (`nback_id`, `session_id`, `n_value`, `stimuli_sequence`, `user_responses`, `accuracy_score`, `average_response_time`, `created_at`) VALUES
(1, 12, 1, '[]', '[]', 60, 1.3617, '2025-12-24 04:25:01'),
(2, 15, 1, '[]', '[]', 50, 0.9078, '2025-12-24 04:31:10'),
(3, 17, 1, '[]', '[]', 100, 0.5425, '2025-12-24 05:04:27'),
(4, 21, 1, '[]', '[]', 90, 0.5037, '2025-12-24 07:31:29'),
(5, 25, 1, '[]', '[]', 60, 0.4885, '2025-12-24 08:20:54'),
(6, 30, 1, '[]', '[]', 50, 1.0718, '2025-12-26 03:03:40'),
(7, 33, 1, '[]', '[]', 60, 0.9654, '2025-12-26 03:17:47'),
(8, 36, 1, '[]', '[]', 40, 0.9388, '2025-12-26 03:55:26'),
(9, 39, 1, '[]', '[]', 40, 0.7473, '2025-12-26 04:07:53'),
(10, 42, 1, '[]', '[]', 40, 0.6524, '2025-12-26 04:15:51'),
(11, 43, 1, '[]', '[]', 60, 0.9075, '2025-12-26 04:18:46'),
(12, 44, 1, '[]', '[]', 50, 1.0315, '2025-12-26 04:24:53'),
(13, 46, 1, '[]', '[]', 70, 0.7062, '2025-12-26 04:33:56'),
(14, 55, 1, '[]', '[]', 70, 0.9235, '2025-12-27 05:02:44'),
(15, 58, 1, '[]', '[]', 50, 0.9989, '2025-12-27 05:11:05'),
(16, 67, 1, '[]', '[]', 70, 0.8817, '2025-12-27 07:07:31'),
(17, 70, 1, '\"[\\\"C\\\",\\\"E\\\",\\\"D\\\",\\\"D\\\",\\\"F\\\",\\\"E\\\",\\\"E\\\",\\\"D\\\",\\\"F\\\",\\\"B\\\"]\"', '\"[false,false,false,false,false,true,true,false,true,true]\"', 60, 0.7691, '2025-12-27 07:34:04'),
(18, 73, 1, '\"[\\\"A\\\",\\\"D\\\",\\\"E\\\",\\\"E\\\",\\\"E\\\",\\\"E\\\",\\\"A\\\",\\\"F\\\",\\\"E\\\",\\\"B\\\"]\"', '\"[false,false,false,false,false,false,true,false,true,false]\"', 50, 1.7493, '2025-12-27 08:03:15'),
(19, 76, 1, '\"[\\\"C\\\",\\\"A\\\",\\\"B\\\",\\\"C\\\",\\\"A\\\",\\\"F\\\",\\\"A\\\",\\\"B\\\",\\\"A\\\",\\\"F\\\"]\"', '\"[false,false,false,true,true,false,true,true,true,true]\"', 40, 1.0348, '2025-12-27 08:14:44'),
(20, 79, 1, '\"[\\\"F\\\",\\\"A\\\",\\\"D\\\",\\\"A\\\",\\\"C\\\",\\\"C\\\",\\\"F\\\",\\\"B\\\",\\\"B\\\",\\\"E\\\"]\"', '\"[false,false,false,true,true,true,true,true,true,true]\"', 50, 0.8586, '2025-12-27 08:59:05'),
(21, 82, 1, '\"[\\\"D\\\",\\\"B\\\",\\\"B\\\",\\\"C\\\",\\\"D\\\",\\\"D\\\",\\\"C\\\",\\\"C\\\",\\\"A\\\",\\\"B\\\"]\"', '\"[false,false,false,true,false,true,true,true,true,false]\"', 60, 0.6237, '2025-12-27 09:04:28'),
(22, 85, 1, '\"[\\\"E\\\",\\\"B\\\",\\\"E\\\",\\\"D\\\",\\\"E\\\",\\\"E\\\",\\\"F\\\",\\\"F\\\",\\\"D\\\",\\\"C\\\"]\"', '\"[false,false,true,false,true,true,false,false,true,false]\"', 60, 1.6319, '2026-01-02 08:02:03'),
(23, 88, 1, '\"[\\\"E\\\",\\\"F\\\",\\\"C\\\",\\\"E\\\",\\\"B\\\",\\\"E\\\",\\\"F\\\",\\\"B\\\",\\\"B\\\",\\\"D\\\"]\"', '\"[false,false,false,false,false,false,false,false,false,false]\"', 90, 0.1808, '2026-01-02 08:03:09'),
(24, 89, 1, '[]', '[]', 60, 0.264, '2026-01-04 11:22:18'),
(25, 93, 1, '[]', '[]', 90, 0.3543, '2026-01-05 04:44:43'),
(26, 94, 1, '[]', '[]', 100, 0.1439, '2026-01-05 07:11:00'),
(27, 95, 1, '[]', '[]', 60, 0.2283, '2026-01-05 07:11:11'),
(28, 96, 1, '[]', '[]', 10, 0.288, '2026-01-05 07:11:18'),
(29, 110, 1, '[]', '[]', 60, 0.7635, '2026-01-05 08:46:00');

-- --------------------------------------------------------

--
-- Table structure for table `number_recall_tests`
--

CREATE TABLE `number_recall_tests` (
  `recall_id` int(11) NOT NULL,
  `session_id` int(11) NOT NULL,
  `target_sequence` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`target_sequence`)),
  `user_sequence` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`user_sequence`)),
  `accuracy_score` float DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `number_recall_tests`
--

INSERT INTO `number_recall_tests` (`recall_id`, `session_id`, `target_sequence`, `user_sequence`, `accuracy_score`, `created_at`) VALUES
(1, 6, '\"5406\"', '\"540\"', 75, '2025-12-24 04:13:36'),
(2, 8, '\"9343\"', '\"934\"', 75, '2025-12-24 04:22:34'),
(3, 10, '\"1906\"', '\"190\"', 75, '2025-12-24 04:24:11'),
(4, 13, '\"5877\"', '\"5877\"', 100, '2025-12-24 04:30:11'),
(5, 16, '\"1444\"', '\"1444\"', 100, '2025-12-24 05:02:38'),
(6, 18, '\"8235\"', '\"8235\"', 100, '2025-12-24 05:16:39'),
(7, 19, '\"0667\"', '\"0667\"', 100, '2025-12-24 05:31:34'),
(8, 20, '\"3743\"', '\"3743\"', 100, '2025-12-24 07:05:47'),
(9, 22, '\"0528\"', '\"0528\"', 100, '2025-12-24 08:08:21'),
(10, 23, '\"7574\"', '\"7574\"', 100, '2025-12-24 08:14:09'),
(11, 24, '\"9093\"', '\"9093\"', 100, '2025-12-24 08:19:38'),
(12, 26, '\"2031\"', '\"2031\"', 100, '2025-12-24 09:01:23'),
(13, 27, '\"4885\"', '\"4855\"', 75, '2025-12-24 09:06:43'),
(14, 28, '\"3008\"', '\"3008\"', 100, '2025-12-26 03:02:25'),
(15, 31, '\"5344\"', '\"5344\"', 100, '2025-12-26 03:16:56'),
(16, 34, '\"3486\"', '\"3846\"', 50, '2025-12-26 03:54:31'),
(17, 37, '\"7632\"', '\"7632\"', 100, '2025-12-26 04:06:46'),
(18, 40, '\"8704\"', '\"8704\"', 100, '2025-12-26 04:14:41'),
(19, 45, '\"2417\"', '\"2417\"', 100, '2025-12-26 04:28:03'),
(20, 53, '\"0800\"', '\"0800\"', 100, '2025-12-27 05:01:29'),
(21, 56, '\"4216\"', '\"4216\"', 100, '2025-12-27 05:09:45'),
(22, 59, '\"0613\"', '\"0613\"', 100, '2025-12-27 05:18:22'),
(23, 65, '\"3951\"', '\"3951\"', 100, '2025-12-27 07:05:50'),
(24, 68, '\"9156\"', '\"4112\"', 25, '2025-12-27 07:33:18'),
(25, 71, '\"3193\"', '\"3194\"', 75, '2025-12-27 08:02:07'),
(26, 74, '\"6018\"', '\"6018\"', 100, '2025-12-27 08:13:00'),
(27, 77, '\"3178\"', '\"3178\"', 100, '2025-12-27 08:57:55'),
(28, 80, '\"0072\"', '\"0072\"', 100, '2025-12-27 09:03:54'),
(29, 83, '\"0824\"', '\"0824\"', 100, '2026-01-02 08:00:44'),
(30, 86, '\"8242\"', '\"0000\"', 0, '2026-01-02 08:02:50'),
(31, 90, '\"1549\"', '\"1549\"', 100, '2026-01-04 11:37:00'),
(32, 91, '\"4829\"', '\"4829\"', 100, '2026-01-05 04:12:08'),
(33, 92, '\"4183\"', '\"4111\"', 50, '2026-01-05 04:12:23'),
(34, 97, '\"2721\"', '\"272\"', 75, '2026-01-05 07:25:54'),
(35, 107, '\"7165\"', '\"7165\"', 100, '2026-01-05 08:42:22'),
(36, 108, '\"8288\"', '\"8266\"', 50, '2026-01-05 08:42:36'),
(37, 109, '\"8717\"', '\"8717\"', 100, '2026-01-05 08:43:30'),
(38, 114, '\"1156\"', '\"1153\"', 75, '2026-01-05 09:04:34'),
(39, 115, '\"6207\"', '\"6207\"', 100, '2026-01-05 09:12:23'),
(40, 116, '\"4792\"', '\"4793\"', 75, '2026-01-05 09:37:52');

-- --------------------------------------------------------

--
-- Table structure for table `otp_codes`
--

CREATE TABLE `otp_codes` (
  `otp_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `otp_code` varchar(6) NOT NULL,
  `purpose` enum('password_reset','email_verification') NOT NULL,
  `expires_at` datetime NOT NULL,
  `is_used` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `otp_codes`
--

INSERT INTO `otp_codes` (`otp_id`, `user_id`, `otp_code`, `purpose`, `expires_at`, `is_used`, `created_at`) VALUES
(1, 1, '817136', 'password_reset', '2025-12-23 05:15:12', 1, '2025-12-23 04:10:12'),
(2, 1, '543315', 'password_reset', '2025-12-23 05:15:22', 1, '2025-12-23 04:10:22');

-- --------------------------------------------------------

--
-- Table structure for table `pattern_match_tests`
--

CREATE TABLE `pattern_match_tests` (
  `pattern_id` int(11) NOT NULL,
  `session_id` int(11) NOT NULL,
  `target_pattern` text DEFAULT NULL,
  `user_pattern` text DEFAULT NULL,
  `accuracy_score` float DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `risk_assessments`
--

CREATE TABLE `risk_assessments` (
  `risk_id` int(11) NOT NULL,
  `session_id` int(11) NOT NULL,
  `risk_score` int(11) DEFAULT NULL,
  `risk_level` enum('Low','Medium','High') DEFAULT NULL,
  `explanation` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `risk_assessments`
--

INSERT INTO `risk_assessments` (`risk_id`, `session_id`, `risk_score`, `risk_level`, `explanation`, `created_at`) VALUES
(1, 7, 25, 'Medium', 'Some test scores are below average. Monitor your cognitive health regularly.', '2025-12-24 04:14:50');

-- --------------------------------------------------------

--
-- Table structure for table `session_history`
--

CREATE TABLE `session_history` (
  `history_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `session_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `speech_tests`
--

CREATE TABLE `speech_tests` (
  `speech_test_id` int(11) NOT NULL,
  `session_id` int(11) NOT NULL,
  `task_type` enum('picture_description','reading_passage') DEFAULT NULL,
  `audio_file_url` varchar(255) DEFAULT NULL,
  `transcript` text DEFAULT NULL,
  `fluency_score` float DEFAULT NULL,
  `lexical_score` float DEFAULT NULL,
  `pronunciation_score` float DEFAULT NULL,
  `ai_observations` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `speech_tests`
--

INSERT INTO `speech_tests` (`speech_test_id`, `session_id`, `task_type`, `audio_file_url`, `transcript`, `fluency_score`, `lexical_score`, `pronunciation_score`, `ai_observations`, `created_at`) VALUES
(1, 7, 'picture_description', NULL, NULL, 75, 75, 75, NULL, '2025-12-24 04:14:50'),
(2, 9, 'picture_description', NULL, NULL, 75, 75, 75, NULL, '2025-12-24 04:23:35'),
(3, 11, 'picture_description', NULL, NULL, 75, 75, 75, NULL, '2025-12-24 04:24:40'),
(4, 14, 'picture_description', NULL, NULL, 75, 75, 75, NULL, '2025-12-24 04:30:51'),
(5, 29, 'picture_description', NULL, NULL, 75, 75, 75, NULL, '2025-12-26 03:03:17'),
(6, 32, 'picture_description', NULL, NULL, 75, 75, 75, NULL, '2025-12-26 03:17:24'),
(7, 35, 'picture_description', NULL, NULL, 75, 75, 75, NULL, '2025-12-26 03:55:08'),
(8, 38, 'picture_description', NULL, NULL, 75, 75, 75, NULL, '2025-12-26 04:07:22'),
(9, 41, 'picture_description', NULL, NULL, 75, 75, 75, NULL, '2025-12-26 04:15:32'),
(10, 47, 'picture_description', NULL, NULL, 40, 50, 85, NULL, '2025-12-26 08:54:01'),
(11, 48, 'picture_description', NULL, NULL, 40, 50, 85, NULL, '2025-12-26 08:54:58'),
(12, 49, 'picture_description', NULL, NULL, 40, 50, 85, NULL, '2025-12-26 09:11:46'),
(13, 50, 'picture_description', NULL, NULL, 40, 50, 85, NULL, '2025-12-26 09:19:13'),
(14, 51, 'picture_description', NULL, NULL, 40, 50, 85, NULL, '2025-12-26 09:34:53'),
(15, 52, 'picture_description', NULL, NULL, 60, 50, 85, NULL, '2025-12-27 04:53:36'),
(16, 54, 'picture_description', NULL, NULL, 40, 50, 85, NULL, '2025-12-27 05:02:12'),
(17, 57, 'picture_description', NULL, NULL, 60, 50, 85, NULL, '2025-12-27 05:10:43'),
(18, 60, 'picture_description', NULL, NULL, 40, 50, 85, NULL, '2025-12-27 05:19:14'),
(19, 61, 'picture_description', NULL, NULL, 40, 50, 85, NULL, '2025-12-27 05:19:43'),
(20, 62, 'picture_description', NULL, NULL, 40, 50, 85, NULL, '2025-12-27 05:20:43'),
(21, 63, 'picture_description', NULL, NULL, 60, 50, 85, NULL, '2025-12-27 05:27:01'),
(22, 64, 'picture_description', NULL, NULL, 40, 50, 85, NULL, '2025-12-27 05:27:28'),
(23, 66, 'picture_description', NULL, NULL, 44.3873, 67.55, 60.7431, NULL, '2025-12-27 07:07:05'),
(24, 69, 'picture_description', NULL, NULL, 40, 50, 85, NULL, '2025-12-27 07:33:42'),
(25, 72, 'picture_description', NULL, NULL, 40, 50, 85, NULL, '2025-12-27 08:02:45'),
(26, 75, 'picture_description', NULL, NULL, 43.695, 67.55, 60.06, NULL, '2025-12-27 08:14:23'),
(27, 78, 'picture_description', NULL, NULL, 48.4823, 62.675, 62.5431, NULL, '2025-12-27 08:58:46'),
(28, 81, 'picture_description', NULL, NULL, 40, 50, 85, NULL, '2025-12-27 09:04:12'),
(29, 84, 'picture_description', NULL, NULL, 45.1015, 60.425, 60.7954, NULL, '2026-01-02 08:01:37'),
(30, 87, 'picture_description', NULL, NULL, 40, 50, 85, NULL, '2026-01-02 08:03:02'),
(31, 98, 'picture_description', NULL, NULL, 75, 75, 75, NULL, '2026-01-05 07:40:39'),
(32, 99, '', NULL, NULL, 50.9219, 50.9219, 50.9219, NULL, '2026-01-05 07:57:29'),
(33, 100, '', NULL, NULL, 25, 25, 25, NULL, '2026-01-05 08:00:41'),
(34, 101, '', NULL, NULL, 41.6667, 41.6667, 41.6667, NULL, '2026-01-05 08:18:09'),
(35, 102, '', NULL, NULL, 41.6667, 41.6667, 41.6667, NULL, '2026-01-05 08:21:08'),
(36, 103, '', NULL, NULL, 50, 0, 0, NULL, '2026-01-05 08:25:34'),
(37, 104, '', NULL, NULL, 41.6667, 41.6667, 41.6667, NULL, '2026-01-05 08:26:32'),
(38, 105, '', NULL, NULL, 0, 0, 0, NULL, '2026-01-05 08:36:13'),
(39, 106, '', NULL, NULL, 58.0357, 0, 0, NULL, '2026-01-05 08:37:03'),
(40, 111, '', NULL, NULL, 0, 0, 0, NULL, '2026-01-05 08:46:35'),
(41, 112, '', NULL, NULL, 0, 0, 0, NULL, '2026-01-05 08:46:55'),
(42, 113, '', NULL, NULL, 0, 0, 0, NULL, '2026-01-05 08:49:33');

-- --------------------------------------------------------

--
-- Table structure for table `static_content`
--

CREATE TABLE `static_content` (
  `content_id` int(11) NOT NULL,
  `content_key` enum('about','privacy','terms','help') NOT NULL,
  `language_code` varchar(5) DEFAULT NULL,
  `content` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `test_sessions`
--

CREATE TABLE `test_sessions` (
  `session_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `test_type` enum('speech','memory','cognitive') NOT NULL,
  `start_time` datetime DEFAULT NULL,
  `end_time` datetime DEFAULT NULL,
  `overall_status` enum('in_progress','completed','cancelled') DEFAULT NULL,
  `summary_observations` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `test_sessions`
--

INSERT INTO `test_sessions` (`session_id`, `user_id`, `test_type`, `start_time`, `end_time`, `overall_status`, `summary_observations`, `created_at`) VALUES
(1, 1, 'memory', '2025-12-24 09:19:42', '2025-12-24 09:19:42', 'completed', 'Test completed successfully', '2025-12-24 03:49:42'),
(2, 1, 'speech', '2025-12-24 09:19:42', '2025-12-24 09:19:42', 'completed', 'Speech test completed', '2025-12-24 03:49:42'),
(3, 1, 'cognitive', '2025-12-24 09:19:42', '2025-12-24 09:19:42', 'completed', 'Cognitive test completed', '2025-12-24 03:49:42'),
(4, 1, 'cognitive', '2025-12-24 09:24:31', '2025-12-24 09:24:31', 'completed', 'Attention test completed - Accuracy: 70%, Avg Response: 0.9688s', '2025-12-24 03:54:32'),
(5, 1, 'cognitive', '2025-12-24 09:30:42', '2025-12-24 09:30:42', 'completed', 'Attention test completed - Accuracy: 50%, Avg Response: 1.0882s', '2025-12-24 04:00:42'),
(6, 1, 'memory', '2025-12-24 09:43:36', '2025-12-24 09:43:36', 'completed', 'Memory test completed with score: 75%', '2025-12-24 04:13:36'),
(7, 1, 'speech', '2025-12-24 09:44:50', '2025-12-24 09:44:50', 'completed', 'Speech test completed successfully', '2025-12-24 04:14:50'),
(8, 1, 'memory', '2025-12-24 09:52:34', '2025-12-24 09:52:34', 'completed', 'Memory test completed with score: 75%', '2025-12-24 04:22:34'),
(9, 1, 'speech', '2025-12-24 09:53:35', '2025-12-24 09:53:35', 'completed', 'Speech test completed successfully', '2025-12-24 04:23:35'),
(10, 1, 'memory', '2025-12-24 09:54:11', '2025-12-24 09:54:11', 'completed', 'Memory test completed with score: 75%', '2025-12-24 04:24:11'),
(11, 1, 'speech', '2025-12-24 09:54:40', '2025-12-24 09:54:40', 'completed', 'Speech test completed successfully', '2025-12-24 04:24:40'),
(12, 1, 'cognitive', '2025-12-24 09:55:01', '2025-12-24 09:55:01', 'completed', 'Attention test completed - Accuracy: 60%, Avg Response: 1.3616999s', '2025-12-24 04:25:01'),
(13, 1, 'memory', '2025-12-24 10:00:11', '2025-12-24 10:00:11', 'completed', 'Memory test completed with score: 100%', '2025-12-24 04:30:11'),
(14, 1, 'speech', '2025-12-24 10:00:51', '2025-12-24 10:00:51', 'completed', 'Speech test completed successfully', '2025-12-24 04:30:51'),
(15, 1, 'cognitive', '2025-12-24 10:01:10', '2025-12-24 10:01:10', 'completed', 'Attention test completed - Accuracy: 50%, Avg Response: 0.90779996s', '2025-12-24 04:31:10'),
(16, 1, 'memory', '2025-12-24 10:32:38', '2025-12-24 10:32:38', 'completed', 'Memory test completed with score: 100%', '2025-12-24 05:02:38'),
(17, 1, 'cognitive', '2025-12-24 10:34:26', '2025-12-24 10:34:26', 'completed', 'Attention test completed - Accuracy: 100%, Avg Response: 0.5425s', '2025-12-24 05:04:26'),
(18, 1, 'memory', '2025-12-24 10:46:39', '2025-12-24 10:46:39', 'completed', 'Memory test completed with score: 100%', '2025-12-24 05:16:39'),
(19, 1, 'memory', '2025-12-24 11:01:33', '2025-12-24 11:01:33', 'completed', 'Memory test completed with score: 100%', '2025-12-24 05:31:34'),
(20, 1, 'memory', '2025-12-24 12:35:46', '2025-12-24 12:35:46', 'completed', 'Memory test completed with score: 100%', '2025-12-24 07:05:47'),
(21, 1, 'cognitive', '2025-12-24 13:01:28', '2025-12-24 13:01:28', 'completed', 'Attention test completed - Accuracy: 90%, Avg Response: 0.5037s', '2025-12-24 07:31:29'),
(22, 1, 'memory', '2025-12-24 13:38:20', '2025-12-24 13:38:20', 'completed', 'Memory test completed with score: 100%', '2025-12-24 08:08:21'),
(23, 1, 'memory', '2025-12-24 13:44:08', '2025-12-24 13:44:08', 'completed', 'Memory test completed with score: 100%', '2025-12-24 08:14:09'),
(24, 1, 'memory', '2025-12-24 13:49:38', '2025-12-24 13:49:38', 'completed', 'Memory test completed with score: 100%', '2025-12-24 08:19:38'),
(25, 1, 'cognitive', '2025-12-24 13:50:54', '2025-12-24 13:50:54', 'completed', 'Attention test completed - Accuracy: 60%, Avg Response: 0.4885s', '2025-12-24 08:20:54'),
(26, 1, 'memory', '2025-12-24 14:31:23', '2025-12-24 14:31:23', 'completed', 'Memory test completed with score: 100%', '2025-12-24 09:01:23'),
(27, 1, 'memory', '2025-12-24 14:36:41', '2025-12-24 14:36:41', 'completed', 'Memory test completed with score: 75%', '2025-12-24 09:06:42'),
(28, 1, 'memory', '2025-12-26 08:32:25', '2025-12-26 08:32:25', 'completed', 'Memory test completed with score: 100%', '2025-12-26 03:02:25'),
(29, 1, 'speech', '2025-12-26 08:33:17', '2025-12-26 08:33:17', 'completed', 'Speech test completed successfully', '2025-12-26 03:03:17'),
(30, 1, 'cognitive', '2025-12-26 08:33:39', '2025-12-26 08:33:39', 'completed', 'Attention test completed - Accuracy: 50%, Avg Response: 1.0718s', '2025-12-26 03:03:40'),
(31, 1, 'memory', '2025-12-26 08:46:55', '2025-12-26 08:46:55', 'completed', 'Memory test completed with score: 100%', '2025-12-26 03:16:56'),
(32, 1, 'speech', '2025-12-26 08:47:24', '2025-12-26 08:47:24', 'completed', 'Speech test completed successfully', '2025-12-26 03:17:24'),
(33, 1, 'cognitive', '2025-12-26 08:47:47', '2025-12-26 08:47:47', 'completed', 'Attention test completed - Accuracy: 60%, Avg Response: 0.96540004s', '2025-12-26 03:17:47'),
(34, 1, 'memory', '2025-12-26 09:24:31', '2025-12-26 09:24:31', 'completed', 'Memory test completed with score: 50%', '2025-12-26 03:54:31'),
(35, 1, 'speech', '2025-12-26 09:25:08', '2025-12-26 09:25:08', 'completed', 'Speech test completed successfully', '2025-12-26 03:55:08'),
(36, 1, 'cognitive', '2025-12-26 09:25:26', '2025-12-26 09:25:26', 'completed', 'Attention test completed - Accuracy: 40%, Avg Response: 0.9388s', '2025-12-26 03:55:26'),
(37, 1, 'memory', '2025-12-26 09:36:46', '2025-12-26 09:36:46', 'completed', 'Memory test completed with score: 100%', '2025-12-26 04:06:46'),
(38, 1, 'speech', '2025-12-26 09:37:22', '2025-12-26 09:37:22', 'completed', 'Speech test completed successfully', '2025-12-26 04:07:22'),
(39, 1, 'cognitive', '2025-12-26 09:37:53', '2025-12-26 09:37:53', 'completed', 'Attention test completed - Accuracy: 40%, Avg Response: 0.74729997s', '2025-12-26 04:07:53'),
(40, 1, 'memory', '2025-12-26 09:44:41', '2025-12-26 09:44:41', 'completed', 'Memory test completed with score: 100%', '2025-12-26 04:14:41'),
(41, 1, 'speech', '2025-12-26 09:45:31', '2025-12-26 09:45:31', 'completed', 'Speech test completed successfully', '2025-12-26 04:15:32'),
(42, 1, 'cognitive', '2025-12-26 09:45:51', '2025-12-26 09:45:51', 'completed', 'Attention test completed - Accuracy: 40%, Avg Response: 0.6524s', '2025-12-26 04:15:51'),
(43, 1, 'cognitive', '2025-12-26 09:48:46', '2025-12-26 09:48:46', 'completed', 'Attention test completed - Accuracy: 60%, Avg Response: 0.9075s', '2025-12-26 04:18:46'),
(44, 1, 'cognitive', '2025-12-26 09:54:52', '2025-12-26 09:54:52', 'completed', 'Attention test completed - Accuracy: 50%, Avg Response: 1.0315s', '2025-12-26 04:24:52'),
(45, 1, 'memory', '2025-12-26 09:58:03', '2025-12-26 09:58:03', 'completed', 'Memory test completed with score: 100%', '2025-12-26 04:28:03'),
(46, 1, 'cognitive', '2025-12-26 10:03:56', '2025-12-26 10:03:56', 'completed', 'Attention test completed - Accuracy: 70%, Avg Response: 0.7062s', '2025-12-26 04:33:56'),
(47, 1, 'speech', '2025-12-26 14:24:01', '2025-12-26 14:24:01', 'completed', 'Speech test completed - Fluency: 40%, Lexical: 50%, Pronunciation: 85%', '2025-12-26 08:54:01'),
(48, 1, 'speech', '2025-12-26 14:24:57', '2025-12-26 14:24:57', 'completed', 'Speech test completed - Fluency: 40%, Lexical: 50%, Pronunciation: 85%', '2025-12-26 08:54:57'),
(49, 1, 'speech', '2025-12-26 14:41:46', '2025-12-26 14:41:46', 'completed', 'Speech test completed - Fluency: 40%, Lexical: 50%, Pronunciation: 85%', '2025-12-26 09:11:46'),
(50, 1, 'speech', '2025-12-26 14:49:13', '2025-12-26 14:49:13', 'completed', 'Speech test completed - Fluency: 40%, Lexical: 50%, Pronunciation: 85%', '2025-12-26 09:19:13'),
(51, 1, 'speech', '2025-12-26 15:04:50', '2025-12-26 15:04:50', 'completed', 'Speech test completed - Fluency: 40%, Lexical: 50%, Pronunciation: 85%', '2025-12-26 09:34:51'),
(52, 1, 'speech', '2025-12-27 10:23:36', '2025-12-27 10:23:36', 'completed', 'Speech test completed - Fluency: 60%, Lexical: 50%, Pronunciation: 85%', '2025-12-27 04:53:36'),
(53, 1, 'memory', '2025-12-27 10:31:29', '2025-12-27 10:31:29', 'completed', 'Memory test completed with score: 100%', '2025-12-27 05:01:29'),
(54, 1, 'speech', '2025-12-27 10:32:12', '2025-12-27 10:32:12', 'completed', 'Speech test completed - Fluency: 40%, Lexical: 50%, Pronunciation: 85%', '2025-12-27 05:02:12'),
(55, 1, 'cognitive', '2025-12-27 10:32:44', '2025-12-27 10:32:44', 'completed', 'Attention test completed - Accuracy: 70%, Avg Response: 0.9235s', '2025-12-27 05:02:44'),
(56, 1, 'memory', '2025-12-27 10:39:45', '2025-12-27 10:39:45', 'completed', 'Memory test completed with score: 100%', '2025-12-27 05:09:45'),
(57, 1, 'speech', '2025-12-27 10:40:43', '2025-12-27 10:40:43', 'completed', 'Speech test completed - Fluency: 60%, Lexical: 50%, Pronunciation: 85%', '2025-12-27 05:10:43'),
(58, 1, 'cognitive', '2025-12-27 10:41:05', '2025-12-27 10:41:05', 'completed', 'Attention test completed - Accuracy: 50%, Avg Response: 0.9989s', '2025-12-27 05:11:05'),
(59, 1, 'memory', '2025-12-27 10:48:22', '2025-12-27 10:48:22', 'completed', 'Memory test completed with score: 100%', '2025-12-27 05:18:22'),
(60, 1, 'speech', '2025-12-27 10:49:14', '2025-12-27 10:49:14', 'completed', 'Speech test completed - Fluency: 40%, Lexical: 50%, Pronunciation: 85%', '2025-12-27 05:19:14'),
(61, 1, 'speech', '2025-12-27 10:49:43', '2025-12-27 10:49:43', 'completed', 'Speech test completed - Fluency: 40%, Lexical: 50%, Pronunciation: 85%', '2025-12-27 05:19:43'),
(62, 1, 'speech', '2025-12-27 10:50:33', '2025-12-27 10:50:33', 'completed', 'Speech test completed - Fluency: 40%, Lexical: 50%, Pronunciation: 85%', '2025-12-27 05:20:42'),
(63, 1, 'speech', '2025-12-27 10:57:00', '2025-12-27 10:57:00', 'completed', 'Speech test completed - Fluency: 60%, Lexical: 50%, Pronunciation: 85%', '2025-12-27 05:27:01'),
(64, 1, 'speech', '2025-12-27 10:57:28', '2025-12-27 10:57:28', 'completed', 'Speech test completed - Fluency: 40%, Lexical: 50%, Pronunciation: 85%', '2025-12-27 05:27:28'),
(65, 1, 'memory', '2025-12-27 12:35:50', '2025-12-27 12:35:50', 'completed', 'Memory test completed with score: 100%', '2025-12-27 07:05:50'),
(66, 1, 'speech', '2025-12-27 12:37:05', '2025-12-27 12:37:05', 'completed', 'Speech test completed - Fluency: 44%, Lexical: 67%, Pronunciation: 60%', '2025-12-27 07:07:05'),
(67, 1, 'cognitive', '2025-12-27 12:37:31', '2025-12-27 12:37:31', 'completed', 'Attention test completed - Accuracy: 70%, Avg Response: 0.88170004s', '2025-12-27 07:07:31'),
(68, 1, 'memory', '2025-12-27 13:03:18', '2025-12-27 13:03:18', 'completed', 'Memory test completed with score: 25%', '2025-12-27 07:33:18'),
(69, 1, 'speech', '2025-12-27 13:03:42', '2025-12-27 13:03:42', 'completed', 'Speech test completed - Fluency: 40%, Lexical: 50%, Pronunciation: 85%', '2025-12-27 07:33:42'),
(70, 1, 'cognitive', '2025-12-27 13:04:04', '2025-12-27 13:04:04', 'completed', 'Attention test completed - Accuracy: 60%, Avg Response: 0.76909995s', '2025-12-27 07:34:04'),
(71, 1, 'memory', '2025-12-27 13:32:07', '2025-12-27 13:32:07', 'completed', 'Memory test completed with score: 75%', '2025-12-27 08:02:07'),
(72, 1, 'speech', '2025-12-27 13:32:45', '2025-12-27 13:32:45', 'completed', 'Speech test completed - Fluency: 40%, Lexical: 50%, Pronunciation: 85%', '2025-12-27 08:02:45'),
(73, 1, 'cognitive', '2025-12-27 13:33:15', '2025-12-27 13:33:15', 'completed', 'Attention test completed - Accuracy: 50%, Avg Response: 1.7493s', '2025-12-27 08:03:15'),
(74, 1, 'memory', '2025-12-27 13:43:00', '2025-12-27 13:43:00', 'completed', 'Memory test completed with score: 100%', '2025-12-27 08:13:00'),
(75, 1, 'speech', '2025-12-27 13:44:22', '2025-12-27 13:44:22', 'completed', 'Speech test completed - Fluency: 43%, Lexical: 67%, Pronunciation: 60%', '2025-12-27 08:14:22'),
(76, 1, 'cognitive', '2025-12-27 13:44:43', '2025-12-27 13:44:43', 'completed', 'Attention test completed - Accuracy: 40%, Avg Response: 1.0348s', '2025-12-27 08:14:44'),
(77, 1, 'memory', '2025-12-27 14:27:55', '2025-12-27 14:27:55', 'completed', 'Memory test completed with score: 100%', '2025-12-27 08:57:55'),
(78, 1, 'speech', '2025-12-27 14:28:46', '2025-12-27 14:28:46', 'completed', 'Speech test completed - Fluency: 48%, Lexical: 62%, Pronunciation: 62%', '2025-12-27 08:58:46'),
(79, 1, 'cognitive', '2025-12-27 14:29:05', '2025-12-27 14:29:05', 'completed', 'Attention test completed - Accuracy: 50%, Avg Response: 0.85859996s', '2025-12-27 08:59:05'),
(80, 1, 'memory', '2025-12-27 14:33:53', '2025-12-27 14:33:53', 'completed', 'Memory test completed with score: 100%', '2025-12-27 09:03:54'),
(81, 1, 'speech', '2025-12-27 14:34:12', '2025-12-27 14:34:12', 'completed', 'Speech test completed - Fluency: 40%, Lexical: 50%, Pronunciation: 85%', '2025-12-27 09:04:12'),
(82, 1, 'cognitive', '2025-12-27 14:34:28', '2025-12-27 14:34:28', 'completed', 'Attention test completed - Accuracy: 60%, Avg Response: 0.6237s', '2025-12-27 09:04:28'),
(83, 1, 'memory', '2026-01-02 13:30:44', '2026-01-02 13:30:44', 'completed', 'Memory test completed with score: 100%', '2026-01-02 08:00:44'),
(84, 1, 'speech', '2026-01-02 13:31:37', '2026-01-02 13:31:37', 'completed', 'Speech test completed - Fluency: 45%, Lexical: 60%, Pronunciation: 60%', '2026-01-02 08:01:37'),
(85, 1, 'cognitive', '2026-01-02 13:32:03', '2026-01-02 13:32:03', 'completed', 'Attention test completed - Accuracy: 60%, Avg Response: 1.6319001s', '2026-01-02 08:02:03'),
(86, 1, 'memory', '2026-01-02 13:32:50', '2026-01-02 13:32:50', 'completed', 'Memory test completed with score: 0%', '2026-01-02 08:02:50'),
(87, 1, 'speech', '2026-01-02 13:33:02', '2026-01-02 13:33:02', 'completed', 'Speech test completed - Fluency: 40%, Lexical: 50%, Pronunciation: 85%', '2026-01-02 08:03:02'),
(88, 1, 'cognitive', '2026-01-02 13:33:09', '2026-01-02 13:33:09', 'completed', 'Attention test completed - Accuracy: 90%, Avg Response: 0.1808s', '2026-01-02 08:03:09'),
(89, 1, 'cognitive', '2026-01-04 16:52:15', '2026-01-04 16:52:15', 'completed', 'Attention test completed - Accuracy: 60%, Avg Response: 0.264s', '2026-01-04 11:22:17'),
(90, 1, 'memory', '2026-01-04 17:06:58', '2026-01-04 17:06:58', 'completed', 'Memory test completed with score: 100%', '2026-01-04 11:37:00'),
(91, 1, 'memory', '2026-01-05 09:42:07', '2026-01-05 09:42:07', 'completed', 'Memory test completed with score: 100%', '2026-01-05 04:12:07'),
(92, 1, 'memory', '2026-01-05 09:42:23', '2026-01-05 09:42:23', 'completed', 'Memory test completed with score: 50%', '2026-01-05 04:12:23'),
(93, 1, 'cognitive', '2026-01-05 10:14:41', '2026-01-05 10:14:41', 'completed', 'Attention test completed - Accuracy: 90%, Avg Response: 0.3543s', '2026-01-05 04:44:42'),
(94, 1, 'cognitive', '2026-01-05 12:40:58', '2026-01-05 12:40:58', 'completed', 'Attention test completed - Accuracy: 100%, Avg Response: 0.14389999s', '2026-01-05 07:11:00'),
(95, 1, 'cognitive', '2026-01-05 12:41:09', '2026-01-05 12:41:09', 'completed', 'Attention test completed - Accuracy: 60%, Avg Response: 0.2283s', '2026-01-05 07:11:11'),
(96, 1, 'cognitive', '2026-01-05 12:41:16', '2026-01-05 12:41:16', 'completed', 'Attention test completed - Accuracy: 10%, Avg Response: 0.288s', '2026-01-05 07:11:18'),
(97, 1, 'memory', '2026-01-05 12:55:52', '2026-01-05 12:55:52', 'completed', 'Memory test completed with score: 75%', '2026-01-05 07:25:54'),
(98, 1, 'speech', '2026-01-05 13:10:38', '2026-01-05 13:10:38', 'completed', 'Speech test completed successfully', '2026-01-05 07:40:39'),
(99, 1, 'speech', '2026-01-05 13:27:27', '2026-01-05 13:27:27', 'completed', 'Speech test completed. Score: 50.9%', '2026-01-05 07:57:29'),
(100, 1, 'speech', '2026-01-05 13:30:39', '2026-01-05 13:30:39', 'completed', 'Speech test completed. Score: 25.0%', '2026-01-05 08:00:41'),
(101, 1, 'speech', '2026-01-05 13:48:07', '2026-01-05 13:48:07', 'completed', 'Speech test completed. Score: 41.7%', '2026-01-05 08:18:08'),
(102, 1, 'speech', '2026-01-05 13:51:06', '2026-01-05 13:51:06', 'completed', 'Speech test completed. Score: 41.7%', '2026-01-05 08:21:08'),
(103, 1, 'speech', '2026-01-05 13:55:32', '2026-01-05 13:55:32', 'completed', 'Speech test completed. Score: 46.2%', '2026-01-05 08:25:34'),
(104, 1, 'speech', '2026-01-05 13:56:31', '2026-01-05 13:56:31', 'completed', 'Speech test completed. Score: 41.7%', '2026-01-05 08:26:32'),
(105, 1, 'speech', '2026-01-05 14:06:11', '2026-01-05 14:06:11', 'completed', 'Speech test completed. Score: 0.0%', '2026-01-05 08:36:13'),
(106, 1, 'speech', '2026-01-05 14:07:01', '2026-01-05 14:07:01', 'completed', 'Speech test completed. Score: 35.2%', '2026-01-05 08:37:03'),
(107, 1, 'memory', '2026-01-05 14:12:19', '2026-01-05 14:12:19', 'completed', 'Memory test completed with score: 100%', '2026-01-05 08:42:21'),
(108, 1, 'memory', '2026-01-05 14:12:34', '2026-01-05 14:12:34', 'completed', 'Memory test completed with score: 50%', '2026-01-05 08:42:36'),
(109, 1, 'memory', '2026-01-05 14:13:28', '2026-01-05 14:13:28', 'completed', 'Memory test completed with score: 100%', '2026-01-05 08:43:30'),
(110, 1, 'cognitive', '2026-01-05 14:15:59', '2026-01-05 14:15:59', 'completed', 'Attention test completed - Accuracy: 60%, Avg Response: 0.7635s', '2026-01-05 08:46:00'),
(111, 1, 'speech', '2026-01-05 14:16:33', '2026-01-05 14:16:33', 'completed', 'Speech test completed. Score: 0.0%', '2026-01-05 08:46:34'),
(112, 1, 'speech', '2026-01-05 14:16:53', '2026-01-05 14:16:53', 'completed', 'Speech test completed. Score: 0.0%', '2026-01-05 08:46:55'),
(113, 1, 'speech', '2026-01-05 14:19:31', '2026-01-05 14:19:31', 'completed', 'Speech test completed. Score: 0.0%', '2026-01-05 08:49:32'),
(114, 1, 'memory', '2026-01-05 14:34:33', '2026-01-05 14:34:33', 'completed', 'Memory test completed with score: 75%', '2026-01-05 09:04:34'),
(115, 1, 'memory', '2026-01-05 14:42:21', '2026-01-05 14:42:21', 'completed', 'Memory test completed with score: 100%', '2026-01-05 09:12:23'),
(116, 1, 'memory', '2026-01-05 15:07:49', '2026-01-05 15:07:49', 'completed', 'Memory test completed with score: 75%', '2026-01-05 09:37:50');

-- --------------------------------------------------------

--
-- Table structure for table `translations`
--

CREATE TABLE `translations` (
  `translation_id` int(11) NOT NULL,
  `translation_key` varchar(100) NOT NULL,
  `language_code` varchar(5) DEFAULT NULL,
  `translated_text` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `salt` varchar(100) DEFAULT NULL,
  `name` varchar(100) DEFAULT NULL,
  `age` int(11) DEFAULT NULL,
  `gender` enum('Male','Female','Other') DEFAULT NULL,
  `preferred_language` varchar(5) DEFAULT NULL,
  `profile_picture_url` varchar(255) DEFAULT NULL,
  `is_email_verified` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `email`, `password_hash`, `salt`, `name`, `age`, `gender`, `preferred_language`, `profile_picture_url`, `is_email_verified`, `created_at`, `updated_at`) VALUES
(1, 'bhvc905@gmail.com', '$2y$10$5dn6Ckpjc6Soj/VLZsjxbeTQuSaq/p7y3SU1jyGy2SoVJcsRXs46m', '90bace571753761eed40943f43733c0d', 'harsha', NULL, NULL, 'en', NULL, 1, '2025-12-23 03:47:29', '2025-12-23 04:10:51'),
(2, 'bhadradrisattireddys4240.sse@saveetha.com', '$2y$12$jHLOe275FUgAaBaBPzAl6.bgr/AfLRjx35yT3CmlsJn.JFQpkDs1C', '96a833a1e1889469653f4db73577e5b3', 'satti', NULL, NULL, 'en', NULL, 1, '2025-12-23 04:14:15', '2025-12-23 04:14:15'),
(3, 'bhadradrisattireddy@gmail.com', '$2y$12$KzKPFSgJQtQOc.WIosCudePg9ZR6.AoH7o/WQflK67JZDts55wD22', '39d6dfd40232af35e120964fda59e20c', 'satti', NULL, NULL, 'en', NULL, 1, '2025-12-23 04:17:28', '2025-12-23 04:17:28'),
(4, 'vardhan@gmail.com', '$2y$12$.b3QNM9yX7xOunn13lGCluEQTevp3MXMcx9SdHAdWoN9ARi02IXa2', '5fcb3a99eb5f116bead9de064ec2214f', 'satti', NULL, NULL, 'en', NULL, 1, '2025-12-23 04:21:45', '2025-12-23 04:21:45');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `app_version`
--
ALTER TABLE `app_version`
  ADD PRIMARY KEY (`version_id`);

--
-- Indexes for table `languages`
--
ALTER TABLE `languages`
  ADD PRIMARY KEY (`language_code`);

--
-- Indexes for table `nback_tasks`
--
ALTER TABLE `nback_tasks`
  ADD PRIMARY KEY (`nback_id`),
  ADD KEY `fk_nback_session` (`session_id`);

--
-- Indexes for table `number_recall_tests`
--
ALTER TABLE `number_recall_tests`
  ADD PRIMARY KEY (`recall_id`),
  ADD KEY `fk_recall_session` (`session_id`);

--
-- Indexes for table `otp_codes`
--
ALTER TABLE `otp_codes`
  ADD PRIMARY KEY (`otp_id`),
  ADD KEY `fk_otp_user` (`user_id`);

--
-- Indexes for table `pattern_match_tests`
--
ALTER TABLE `pattern_match_tests`
  ADD PRIMARY KEY (`pattern_id`),
  ADD KEY `fk_pattern_session` (`session_id`);

--
-- Indexes for table `risk_assessments`
--
ALTER TABLE `risk_assessments`
  ADD PRIMARY KEY (`risk_id`),
  ADD KEY `fk_risk_session` (`session_id`);

--
-- Indexes for table `session_history`
--
ALTER TABLE `session_history`
  ADD PRIMARY KEY (`history_id`),
  ADD KEY `fk_history_user` (`user_id`),
  ADD KEY `fk_history_session` (`session_id`);

--
-- Indexes for table `speech_tests`
--
ALTER TABLE `speech_tests`
  ADD PRIMARY KEY (`speech_test_id`),
  ADD KEY `fk_speech_session` (`session_id`);

--
-- Indexes for table `static_content`
--
ALTER TABLE `static_content`
  ADD PRIMARY KEY (`content_id`),
  ADD KEY `fk_static_language` (`language_code`);

--
-- Indexes for table `test_sessions`
--
ALTER TABLE `test_sessions`
  ADD PRIMARY KEY (`session_id`),
  ADD KEY `fk_session_user` (`user_id`);

--
-- Indexes for table `translations`
--
ALTER TABLE `translations`
  ADD PRIMARY KEY (`translation_id`),
  ADD KEY `fk_translation_language` (`language_code`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `fk_users_language` (`preferred_language`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `app_version`
--
ALTER TABLE `app_version`
  MODIFY `version_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `nback_tasks`
--
ALTER TABLE `nback_tasks`
  MODIFY `nback_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT for table `number_recall_tests`
--
ALTER TABLE `number_recall_tests`
  MODIFY `recall_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT for table `otp_codes`
--
ALTER TABLE `otp_codes`
  MODIFY `otp_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `pattern_match_tests`
--
ALTER TABLE `pattern_match_tests`
  MODIFY `pattern_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `risk_assessments`
--
ALTER TABLE `risk_assessments`
  MODIFY `risk_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `session_history`
--
ALTER TABLE `session_history`
  MODIFY `history_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `speech_tests`
--
ALTER TABLE `speech_tests`
  MODIFY `speech_test_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=43;

--
-- AUTO_INCREMENT for table `static_content`
--
ALTER TABLE `static_content`
  MODIFY `content_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `test_sessions`
--
ALTER TABLE `test_sessions`
  MODIFY `session_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=117;

--
-- AUTO_INCREMENT for table `translations`
--
ALTER TABLE `translations`
  MODIFY `translation_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `nback_tasks`
--
ALTER TABLE `nback_tasks`
  ADD CONSTRAINT `fk_nback_session` FOREIGN KEY (`session_id`) REFERENCES `test_sessions` (`session_id`) ON DELETE CASCADE;

--
-- Constraints for table `number_recall_tests`
--
ALTER TABLE `number_recall_tests`
  ADD CONSTRAINT `fk_recall_session` FOREIGN KEY (`session_id`) REFERENCES `test_sessions` (`session_id`) ON DELETE CASCADE;

--
-- Constraints for table `otp_codes`
--
ALTER TABLE `otp_codes`
  ADD CONSTRAINT `fk_otp_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `pattern_match_tests`
--
ALTER TABLE `pattern_match_tests`
  ADD CONSTRAINT `fk_pattern_session` FOREIGN KEY (`session_id`) REFERENCES `test_sessions` (`session_id`) ON DELETE CASCADE;

--
-- Constraints for table `risk_assessments`
--
ALTER TABLE `risk_assessments`
  ADD CONSTRAINT `fk_risk_session` FOREIGN KEY (`session_id`) REFERENCES `test_sessions` (`session_id`) ON DELETE CASCADE;

--
-- Constraints for table `session_history`
--
ALTER TABLE `session_history`
  ADD CONSTRAINT `fk_history_session` FOREIGN KEY (`session_id`) REFERENCES `test_sessions` (`session_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_history_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `speech_tests`
--
ALTER TABLE `speech_tests`
  ADD CONSTRAINT `fk_speech_session` FOREIGN KEY (`session_id`) REFERENCES `test_sessions` (`session_id`) ON DELETE CASCADE;

--
-- Constraints for table `static_content`
--
ALTER TABLE `static_content`
  ADD CONSTRAINT `fk_static_language` FOREIGN KEY (`language_code`) REFERENCES `languages` (`language_code`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `test_sessions`
--
ALTER TABLE `test_sessions`
  ADD CONSTRAINT `fk_session_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `translations`
--
ALTER TABLE `translations`
  ADD CONSTRAINT `fk_translation_language` FOREIGN KEY (`language_code`) REFERENCES `languages` (`language_code`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_language` FOREIGN KEY (`preferred_language`) REFERENCES `languages` (`language_code`) ON DELETE SET NULL ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
