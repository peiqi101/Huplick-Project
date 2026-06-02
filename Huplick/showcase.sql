-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3307
-- Generation Time: May 29, 2026 at 03:39 AM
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
-- Database: `huplick`
--

-- --------------------------------------------------------

--
-- Table structure for table `answer`
--

CREATE TABLE `answer` (
  `answer_id` int(11) NOT NULL,
  `question_id` int(11) NOT NULL,
  `correct_answer` varchar(255) DEFAULT NULL,
  `sample_answer` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `class`
--

CREATE TABLE `class` (
  `class_id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `class_name` varchar(50) NOT NULL,
  `standard` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `class`
--

INSERT INTO `class` (`class_id`, `school_id`, `class_name`, `standard`) VALUES
(1, 1, '4A', 'Standard 4');

-- --------------------------------------------------------

--
-- Table structure for table `exercise_set`
--

CREATE TABLE `exercise_set` (
  `exercise_set_id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `exercise_title` varchar(150) NOT NULL,
  `exercise_description` text DEFAULT NULL,
  `exercise_status` enum('active','inactive') DEFAULT 'active',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `exercise_set`
--

INSERT INTO `exercise_set` (`exercise_set_id`, `subject_id`, `exercise_title`, `exercise_description`, `exercise_status`, `created_at`) VALUES
(1, 1, '第一期', '完成第一期华文题库练习。', 'active', '2026-05-27 18:30:31'),
(2, 1, '第二期', '完成第二期华文题库练习。', 'active', '2026-05-27 18:30:31'),
(3, 1, '第三期', '完成第三期华文题库练习。', 'active', '2026-05-27 18:30:31'),
(4, 1, '第四期', '完成第四期华文题库练习。', 'active', '2026-05-27 18:30:31'),
(5, 1, '第五期', '完成第五期华文题库练习。', 'active', '2026-05-27 18:30:31'),
(6, 1, '第六期', '完成第六期华文题库练习。', 'active', '2026-05-27 18:30:31'),
(7, 1, '第七期', '完成第七期华文题库练习。', 'active', '2026-05-27 18:30:31'),
(8, 1, '第八期', '完成第八期华文题库练习。', 'active', '2026-05-27 18:30:31'),
(9, 1, '第九期', '完成第九期华文题库练习。', 'active', '2026-05-27 18:30:31'),
(10, 1, '第十期', '完成第十期华文题库练习。', 'active', '2026-05-27 18:30:31');

-- --------------------------------------------------------

--
-- Table structure for table `material`
--

CREATE TABLE `material` (
  `material_id` int(11) NOT NULL,
  `menu_id` int(11) NOT NULL,
  `subject_id` int(11) DEFAULT NULL,
  `material_name` varchar(255) NOT NULL,
  `material_type` enum('video','question') NOT NULL,
  `standard` varchar(50) DEFAULT NULL,
  `subject` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `access_type` enum('free','paid') DEFAULT 'paid',
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `material`
--

INSERT INTO `material` (`material_id`, `menu_id`, `subject_id`, `material_name`, `material_type`, `standard`, `subject`, `description`, `access_type`, `status`, `created_at`) VALUES
(1, 1, NULL, '四年级科学：植物的生长', 'video', 'Standard 4', 'Science', '学习植物如何生长。', 'paid', 'active', '2026-05-24 13:46:38'),
(2, 1, NULL, '四年级科学：植物练习题', 'question', 'Standard 4', 'Science', '完成植物主题练习。', 'paid', 'active', '2026-05-24 13:46:38');

-- --------------------------------------------------------

--
-- Table structure for table `menu`
--

CREATE TABLE `menu` (
  `menu_id` int(11) NOT NULL,
  `menu_name` varchar(100) NOT NULL,
  `menu_url` varchar(255) DEFAULT NULL,
  `menu_order` int(11) DEFAULT 0,
  `menu_status` enum('active','inactive') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `menu`
--

INSERT INTO `menu` (`menu_id`, `menu_name`, `menu_url`, `menu_order`, `menu_status`) VALUES
(1, '学习项目', 'materials.php', 1, 'active');

-- --------------------------------------------------------

--
-- Table structure for table `question`
--

CREATE TABLE `question` (
  `question_id` int(11) NOT NULL,
  `material_id` int(11) NOT NULL,
  `question` text NOT NULL,
  `question_type` enum('mcq','subjective') NOT NULL,
  `choice1` varchar(255) DEFAULT NULL,
  `choice2` varchar(255) DEFAULT NULL,
  `choice3` varchar(255) DEFAULT NULL,
  `choice4` varchar(255) DEFAULT NULL,
  `correct_answer` varchar(20) DEFAULT NULL,
  `suggested_answer` text DEFAULT NULL,
  `marks` int(11) DEFAULT 1,
  `sort_order` int(11) DEFAULT 1,
  `question_status` enum('active','inactive') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `question`
--

INSERT INTO `question` (`question_id`, `material_id`, `question`, `question_type`, `choice1`, `choice2`, `choice3`, `choice4`, `correct_answer`, `suggested_answer`, `marks`, `sort_order`, `question_status`) VALUES
(1, 1, '“美丽”的近义词是什么？', 'mcq', '开心', '漂亮', '快速', '安静', 'B', NULL, 2, 1, 'active'),
(2, 1, '下列哪一个是正确的量词？“一___苹果”', 'mcq', '只', '本', '粒', '个', 'D', NULL, 2, 2, 'active'),
(3, 1, '“他每天_____去学校。” 应填入什么？', 'mcq', '跑步', '高兴', '认真', '美丽', 'A', NULL, 2, 3, 'active'),
(4, 1, '请用“如果……就……”造句。', 'subjective', NULL, NULL, NULL, NULL, NULL, '如果今天下雨，我就带雨伞去学校。', 5, 4, 'active'),
(5, 1, '请写一段 30 字左右的短文，介绍你的朋友。', 'subjective', NULL, NULL, NULL, NULL, NULL, '我的朋友叫小明。他很友善，也很喜欢帮助别人。我们常常一起读书和玩耍。', 8, 5, 'active');

-- --------------------------------------------------------

--
-- Table structure for table `question_attempt`
--

CREATE TABLE `question_attempt` (
  `attempt_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `material_id` int(11) NOT NULL,
  `attempt_status` enum('in_progress','submitted','marked') DEFAULT 'in_progress',
  `score` int(11) DEFAULT 0,
  `total_marks` int(11) DEFAULT 0,
  `started_at` datetime DEFAULT current_timestamp(),
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `question_attempt`
--

INSERT INTO `question_attempt` (`attempt_id`, `user_id`, `material_id`, `attempt_status`, `score`, `total_marks`, `started_at`, `submitted_at`) VALUES
(1, 3, 1, 'submitted', 2, 19, '2026-05-27 19:36:16', '2026-05-27 11:36:22'),
(2, 3, 1, 'submitted', 2, 19, '2026-05-27 19:44:47', '2026-05-27 11:44:54'),
(3, 3, 1, 'submitted', 4, 19, '2026-05-27 21:59:46', '2026-05-27 14:00:06'),
(4, 3, 1, 'submitted', 11, 19, '2026-05-27 23:06:27', '2026-05-27 15:07:14'),
(5, 3, 1, 'submitted', 13, 19, '2026-05-27 23:11:53', '2026-05-28 11:18:56');

-- --------------------------------------------------------

--
-- Table structure for table `school`
--

CREATE TABLE `school` (
  `school_id` int(11) NOT NULL,
  `school_name` varchar(150) NOT NULL,
  `state` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `school`
--

INSERT INTO `school` (`school_id`, `school_name`, `state`, `address`) VALUES
(1, 'Huplick Demo Primary School', 'Selangor', 'Rawang');

-- --------------------------------------------------------

--
-- Table structure for table `subject`
--

CREATE TABLE `subject` (
  `subject_id` int(11) NOT NULL,
  `subject_name` varchar(100) NOT NULL,
  `subject_code` varchar(50) DEFAULT NULL,
  `subject_icon` varchar(20) DEFAULT '?',
  `subject_status` enum('active','inactive') DEFAULT 'active',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `subject`
--

INSERT INTO `subject` (`subject_id`, `subject_name`, `subject_code`, `subject_icon`, `subject_status`, `created_at`) VALUES
(1, '华文', 'chinese', '📘', 'active', '2026-05-27 17:11:25'),
(2, '国文', 'bm', '📘', 'active', '2026-05-27 17:11:25'),
(3, '英文', 'english', '📘', 'active', '2026-05-27 17:11:25'),
(4, '数学', 'math', '📘', 'active', '2026-05-27 17:11:25'),
(5, '科学', 'science', '📘', 'active', '2026-05-27 17:11:25'),
(6, '历史', 'history', '📘', 'active', '2026-05-27 17:11:25'),
(7, '道德教育', 'moral', '📘', 'active', '2026-05-27 17:39:21'),
(8, '设计与工艺', 'rbt', '📘', 'active', '2026-05-27 17:39:21'),
(9, '美术', 'art', '📘', 'active', '2026-05-27 17:39:21'),
(10, '音乐', 'music', '📘', 'active', '2026-05-27 17:39:21'),
(11, '体育与健康教育', 'pe_health', '📘', 'active', '2026-05-27 17:39:21');

-- --------------------------------------------------------

--
-- Table structure for table `subscription`
--

CREATE TABLE `subscription` (
  `subscription_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `subscription_status` enum('active','inactive','expired') DEFAULT 'inactive'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `subscription`
--

INSERT INTO `subscription` (`subscription_id`, `class_id`, `start_date`, `end_date`, `subscription_status`) VALUES
(1, 1, '2026-05-24', '2027-05-24', 'active');

-- --------------------------------------------------------

--
-- Table structure for table `teacher_class`
--

CREATE TABLE `teacher_class` (
  `teacher_class_id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `teacher_class`
--

INSERT INTO `teacher_class` (`teacher_class_id`, `teacher_id`, `class_id`) VALUES
(1, 4, 1);

-- --------------------------------------------------------

--
-- Table structure for table `user`
--

CREATE TABLE `user` (
  `user_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('student','teacher','admin') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `school_id` int(11) DEFAULT NULL,
  `class_id` int(11) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `profile_image` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user`
--

INSERT INTO `user` (`user_id`, `name`, `username`, `password`, `role`, `created_at`, `school_id`, `class_id`, `status`, `profile_image`) VALUES
(1, 'Company Admin', 'admin', '$2y$10$NUV2yDxeNjqSjagAZwXg1.hPVHKbCSzrQK9o8W.WJrYvsx2zL6XHG', 'admin', '2026-05-24 11:27:12', NULL, NULL, 'active', NULL),
(3, 'ZX Student', 'zx_student', '$2y$12$090IdjkpxgMdMvWOkMxcjeTXZaxlfw1Zp5RsQ5VtOdQy2g5v0IE7i', 'student', '2026-05-24 13:16:01', 1, 1, 'active', 'uploads/profile_images/user_3_1779723385.jpeg'),
(4, 'ZX Teacher', 'zx_teacher', '$2y$12$090IdjkpxgMdMvWOkMxcjeTXZaxlfw1Zp5RsQ5VtOdQy2g5v0IE7i', 'teacher', '2026-05-24 13:16:01', 1, 1, 'active', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `user_answer`
--

CREATE TABLE `user_answer` (
  `user_answer_id` int(11) NOT NULL,
  `attempt_id` int(11) NOT NULL,
  `question_id` int(11) NOT NULL,
  `selected_answer` varchar(255) DEFAULT NULL,
  `subjective_answer` text DEFAULT NULL,
  `is_correct` tinyint(1) DEFAULT 0,
  `marks_awarded` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_answer`
--

INSERT INTO `user_answer` (`user_answer_id`, `attempt_id`, `question_id`, `selected_answer`, `subjective_answer`, `is_correct`, `marks_awarded`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 'A', NULL, 0, 0, '2026-05-27 19:36:22', '2026-05-27 19:36:22'),
(2, 1, 2, 'A', NULL, 0, 0, '2026-05-27 19:36:22', '2026-05-27 19:36:22'),
(3, 1, 3, 'A', NULL, 1, 2, '2026-05-27 19:36:22', '2026-05-27 19:36:22'),
(4, 1, 4, NULL, '', NULL, NULL, '2026-05-27 19:36:22', '2026-05-27 19:36:22'),
(5, 1, 5, NULL, '', NULL, NULL, '2026-05-27 19:36:22', '2026-05-27 19:36:22'),
(6, 2, 1, 'A', NULL, 0, 0, '2026-05-27 19:44:54', '2026-05-27 19:44:54'),
(7, 2, 2, 'A', NULL, 0, 0, '2026-05-27 19:44:54', '2026-05-27 19:44:54'),
(8, 2, 3, 'A', NULL, 1, 2, '2026-05-27 19:44:54', '2026-05-27 19:44:54'),
(9, 2, 4, NULL, '', NULL, NULL, '2026-05-27 19:44:54', '2026-05-27 19:44:54'),
(10, 2, 5, NULL, '', NULL, NULL, '2026-05-27 19:44:54', '2026-05-27 19:44:54'),
(11, 3, 1, 'B', NULL, 1, 2, '2026-05-27 22:00:06', '2026-05-27 22:00:06'),
(12, 3, 2, 'C', NULL, 0, 0, '2026-05-27 22:00:06', '2026-05-27 22:00:06'),
(13, 3, 3, 'A', NULL, 1, 2, '2026-05-27 22:00:06', '2026-05-27 22:00:06'),
(14, 3, 4, NULL, '123', NULL, NULL, '2026-05-27 22:00:06', '2026-05-27 22:00:06'),
(15, 3, 5, NULL, '123', NULL, NULL, '2026-05-27 22:00:06', '2026-05-27 22:00:06'),
(16, 4, 1, 'A', NULL, 0, 0, '2026-05-27 23:07:14', '2026-05-27 23:07:14'),
(17, 4, 2, 'A', NULL, 0, 0, '2026-05-27 23:07:14', '2026-05-27 23:07:14'),
(18, 4, 3, 'A', NULL, 1, 2, '2026-05-27 23:07:14', '2026-05-27 23:07:14'),
(19, 4, 4, NULL, '123', NULL, 3, '2026-05-27 23:07:14', '2026-05-29 00:17:32'),
(20, 4, 5, NULL, '123', NULL, 6, '2026-05-27 23:07:14', '2026-05-29 00:17:32'),
(21, 5, 1, 'A', NULL, 0, 0, '2026-05-28 19:18:56', '2026-05-28 19:18:56'),
(22, 5, 2, 'A', NULL, 0, 0, '2026-05-28 19:18:56', '2026-05-28 19:18:56'),
(23, 5, 3, 'A', NULL, 1, 2, '2026-05-28 19:18:56', '2026-05-28 19:18:56'),
(24, 5, 4, NULL, '123', NULL, 4, '2026-05-28 19:18:56', '2026-05-29 00:14:27'),
(25, 5, 5, NULL, '123', NULL, 7, '2026-05-28 19:18:56', '2026-05-29 00:14:27');

-- --------------------------------------------------------

--
-- Table structure for table `video`
--

CREATE TABLE `video` (
  `video_id` int(11) NOT NULL,
  `material_id` int(11) NOT NULL,
  `video_name` varchar(255) NOT NULL,
  `video_file_path` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `answer`
--
ALTER TABLE `answer`
  ADD PRIMARY KEY (`answer_id`),
  ADD KEY `question_id` (`question_id`);

--
-- Indexes for table `class`
--
ALTER TABLE `class`
  ADD PRIMARY KEY (`class_id`),
  ADD KEY `school_id` (`school_id`);

--
-- Indexes for table `exercise_set`
--
ALTER TABLE `exercise_set`
  ADD PRIMARY KEY (`exercise_set_id`),
  ADD KEY `subject_id` (`subject_id`);

--
-- Indexes for table `material`
--
ALTER TABLE `material`
  ADD PRIMARY KEY (`material_id`),
  ADD KEY `menu_id` (`menu_id`),
  ADD KEY `fk_material_subject` (`subject_id`);

--
-- Indexes for table `menu`
--
ALTER TABLE `menu`
  ADD PRIMARY KEY (`menu_id`);

--
-- Indexes for table `question`
--
ALTER TABLE `question`
  ADD PRIMARY KEY (`question_id`),
  ADD KEY `material_id` (`material_id`);

--
-- Indexes for table `question_attempt`
--
ALTER TABLE `question_attempt`
  ADD PRIMARY KEY (`attempt_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `material_id` (`material_id`);

--
-- Indexes for table `school`
--
ALTER TABLE `school`
  ADD PRIMARY KEY (`school_id`);

--
-- Indexes for table `subject`
--
ALTER TABLE `subject`
  ADD PRIMARY KEY (`subject_id`),
  ADD UNIQUE KEY `subject_code` (`subject_code`);

--
-- Indexes for table `subscription`
--
ALTER TABLE `subscription`
  ADD PRIMARY KEY (`subscription_id`),
  ADD UNIQUE KEY `unique_subscription_class` (`class_id`);

--
-- Indexes for table `teacher_class`
--
ALTER TABLE `teacher_class`
  ADD PRIMARY KEY (`teacher_class_id`),
  ADD UNIQUE KEY `unique_teacher_class` (`teacher_id`,`class_id`),
  ADD KEY `class_id` (`class_id`);

--
-- Indexes for table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `school_id` (`school_id`),
  ADD KEY `class_id` (`class_id`);

--
-- Indexes for table `user_answer`
--
ALTER TABLE `user_answer`
  ADD PRIMARY KEY (`user_answer_id`),
  ADD KEY `attempt_id` (`attempt_id`),
  ADD KEY `question_id` (`question_id`);

--
-- Indexes for table `video`
--
ALTER TABLE `video`
  ADD PRIMARY KEY (`video_id`),
  ADD KEY `material_id` (`material_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `answer`
--
ALTER TABLE `answer`
  MODIFY `answer_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `class`
--
ALTER TABLE `class`
  MODIFY `class_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `exercise_set`
--
ALTER TABLE `exercise_set`
  MODIFY `exercise_set_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `material`
--
ALTER TABLE `material`
  MODIFY `material_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `menu`
--
ALTER TABLE `menu`
  MODIFY `menu_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `question`
--
ALTER TABLE `question`
  MODIFY `question_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `question_attempt`
--
ALTER TABLE `question_attempt`
  MODIFY `attempt_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `school`
--
ALTER TABLE `school`
  MODIFY `school_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `subject`
--
ALTER TABLE `subject`
  MODIFY `subject_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `subscription`
--
ALTER TABLE `subscription`
  MODIFY `subscription_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `teacher_class`
--
ALTER TABLE `teacher_class`
  MODIFY `teacher_class_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `user`
--
ALTER TABLE `user`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `user_answer`
--
ALTER TABLE `user_answer`
  MODIFY `user_answer_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `video`
--
ALTER TABLE `video`
  MODIFY `video_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `answer`
--
ALTER TABLE `answer`
  ADD CONSTRAINT `answer_ibfk_1` FOREIGN KEY (`question_id`) REFERENCES `question` (`question_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `class`
--
ALTER TABLE `class`
  ADD CONSTRAINT `class_ibfk_1` FOREIGN KEY (`school_id`) REFERENCES `school` (`school_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `exercise_set`
--
ALTER TABLE `exercise_set`
  ADD CONSTRAINT `exercise_set_ibfk_1` FOREIGN KEY (`subject_id`) REFERENCES `subject` (`subject_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `material`
--
ALTER TABLE `material`
  ADD CONSTRAINT `fk_material_subject` FOREIGN KEY (`subject_id`) REFERENCES `subject` (`subject_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `material_ibfk_1` FOREIGN KEY (`menu_id`) REFERENCES `menu` (`menu_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `question`
--
ALTER TABLE `question`
  ADD CONSTRAINT `question_ibfk_1` FOREIGN KEY (`material_id`) REFERENCES `material` (`material_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `question_attempt`
--
ALTER TABLE `question_attempt`
  ADD CONSTRAINT `question_attempt_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `question_attempt_ibfk_2` FOREIGN KEY (`material_id`) REFERENCES `material` (`material_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `subscription`
--
ALTER TABLE `subscription`
  ADD CONSTRAINT `subscription_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `class` (`class_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `teacher_class`
--
ALTER TABLE `teacher_class`
  ADD CONSTRAINT `teacher_class_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `user` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `teacher_class_ibfk_2` FOREIGN KEY (`class_id`) REFERENCES `class` (`class_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `user`
--
ALTER TABLE `user`
  ADD CONSTRAINT `user_ibfk_1` FOREIGN KEY (`school_id`) REFERENCES `school` (`school_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `user_ibfk_2` FOREIGN KEY (`class_id`) REFERENCES `class` (`class_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `user_answer`
--
ALTER TABLE `user_answer`
  ADD CONSTRAINT `user_answer_ibfk_1` FOREIGN KEY (`attempt_id`) REFERENCES `question_attempt` (`attempt_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `user_answer_ibfk_2` FOREIGN KEY (`question_id`) REFERENCES `question` (`question_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `video`
--
ALTER TABLE `video`
  ADD CONSTRAINT `video_ibfk_1` FOREIGN KEY (`material_id`) REFERENCES `material` (`material_id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
