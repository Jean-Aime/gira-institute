-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 08, 2025 at 10:00 AM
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
-- Database: `gira_elearning`
--

-- --------------------------------------------------------

--
-- Table structure for table `advertisement_banners`
--

CREATE TABLE `advertisement_banners` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `subtitle` varchar(500) DEFAULT NULL,
  `image_path` varchar(500) DEFAULT NULL,
  `link_url` varchar(500) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `display_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `advertisement_banners`
--

INSERT INTO `advertisement_banners` (`id`, `title`, `subtitle`, `image_path`, `link_url`, `is_active`, `display_order`, `created_at`, `updated_at`) VALUES
(1, 'SPECIAL OFFER', 'LIMITED OFFER', 'uploads/banners/banner_1761995070_6905e93ec1ce8.gif', '', 1, 0, '2025-11-01 11:04:30', '2025-11-01 11:04:30'),
(2, '50%', 'Unlimted', 'uploads/banners/banner_1762005337_69061159ccc58.jpg', '', 1, 0, '2025-11-01 13:55:37', '2025-11-01 13:55:37');

-- --------------------------------------------------------

--
-- Table structure for table `aws_processing_log`
--

CREATE TABLE `aws_processing_log` (
  `id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `s3_key` varchar(500) NOT NULL,
  `textract_job_id` varchar(255) DEFAULT NULL,
  `status` enum('uploading','processing','completed','failed') DEFAULT 'uploading',
  `chapters_extracted` int(11) DEFAULT 0,
  `headers_extracted` int(11) DEFAULT 0,
  `processing_time` int(11) DEFAULT NULL,
  `error_message` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `certificates`
--

CREATE TABLE `certificates` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `certificate_number` varchar(100) NOT NULL,
  `issue_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `completion_date` timestamp NULL DEFAULT NULL,
  `certificate_url` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `chapters`
--

CREATE TABLE `chapters` (
  `id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `display_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `chat_conversations`
--

CREATE TABLE `chat_conversations` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `last_message_id` int(11) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `chat_conversations`
--

INSERT INTO `chat_conversations` (`id`, `student_id`, `admin_id`, `last_message_id`, `updated_at`, `created_at`) VALUES
(1, 19, 1, 3, '2025-10-28 22:23:55', '2025-10-28 22:23:41');

-- --------------------------------------------------------

--
-- Table structure for table `chat_messages`
--

CREATE TABLE `chat_messages` (
  `id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `attachment_path` varchar(500) DEFAULT NULL,
  `attachment_name` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `chat_messages`
--

INSERT INTO `chat_messages` (`id`, `sender_id`, `receiver_id`, `message`, `attachment_path`, `attachment_name`, `is_read`, `created_at`) VALUES
(2, 19, 1, 'hello', NULL, NULL, 1, '2025-10-28 22:23:41'),
(3, 1, 19, 'how are you', NULL, NULL, 1, '2025-10-28 22:23:55');

-- --------------------------------------------------------

--
-- Table structure for table `courses`
--

CREATE TABLE `courses` (
  `id` int(11) NOT NULL,
  `service_id` int(11) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `category` varchar(255) DEFAULT NULL,
  `detailed_description` longtext DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `price` decimal(10,2) DEFAULT 0.00,
  `duration` varchar(100) DEFAULT NULL,
  `image_url` varchar(500) DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `file_content` longtext DEFAULT NULL,
  `learning_objectives` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`learning_objectives`)),
  `prerequisites` text DEFAULT NULL,
  `target_audience` varchar(255) DEFAULT NULL,
  `delivery_mode` enum('online','in-person','hybrid') DEFAULT 'online',
  `course_level` enum('beginner','intermediate','advanced') DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `max_students` int(11) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `courses`
--

INSERT INTO `courses` (`id`, `service_id`, `title`, `description`, `category`, `detailed_description`, `category_id`, `price`, `duration`, `image_url`, `file_path`, `file_content`, `learning_objectives`, `prerequisites`, `target_audience`, `delivery_mode`, `course_level`, `is_active`, `max_students`, `created_by`, `created_at`, `updated_at`) VALUES
(2, NULL, 'Professional Monitoring &Evaluation (MEAL) Fundamentals', 'Master essential MEAL concepts and tools to effectively track project performance, measure impact, and enhance organizational learning for development projects.', NULL, 'This comprehensive 4-week online course provides professionals with practical skills in designing and implementing robust Monitoring, Evaluation, Accountability, and Learning (MEAL) systems. Participants will learn to develop Theory of Change frameworks, create SMART indicators, design data collection tools, and utilize results for evidence-based decision-making. The course combines theoretical foundations with hands-on exercises using real-world case studies from Rwanda and East African contexts. Graduates will be equipped to lead MEAL processes in NGOs, government agencies, and international organizations, ensuring projects deliver measurable impact and maintain stakeholder accountability.', 5, 280000.00, '4 weeks 30 Hours', 'uploads/courses/course_1760272280_68eb9f98a607e.png', '../uploads/courses/course_2_1760139282.pdf', NULL, '[\"Design comprehensive MEAL frameworks aligned with project goals\"]', 'Basic understanding of project management concepts\r\n\r\nFamiliarity with Microsoft Office (especially Excel)\r\n\r\nAt least 1 year of professional experience in development sector preferred\r\n\r\nEnglish proficiency for course materials and discussions', 'NGO and development project staff  Government program managers  Monitoring &amp;amp;amp;amp; Evaluation officers  Project coordinators and managers  Researchers and consultants  Recent graduates seeking MEAL careers', 'online', 'intermediate', 1, 25, 1, '2025-10-03 18:23:31', '2025-10-12 12:31:20'),
(3, NULL, 'Professional Development Courses', '4-week online modules covering leadership, project management, MEAL techniques, and compliance fundamentals with professional certification', NULL, 'Comprehensive professional development program designed to enhance essential workplace skills. Participants will master leadership principles, effective project management methodologies, monitoring and evaluation techniques, and regulatory compliance basics. Course includes practical assignments, case studies, and final certification exam.', 7, 285000.00, '4 weeks', 'uploads/courses/course_1760272201_68eb9f4966fd2.jpg', NULL, NULL, '[\"Develop effective leadership and team management skills\",\"Master project planning and execution methodologies\",\"Learn monitoring, evaluation, accountability and learning frameworks\",\"Understand regulatory compliance requirements\",\"Apply skills through real-world case studies\"]', 'Basic computer skills, 2+ years work experience', 'Working professionals, managers, team leaders', 'online', 'intermediate', 1, 30, 1, '2025-10-07 18:55:06', '2025-10-12 12:30:01'),
(4, NULL, 'University Entry Preparation Course', '6-week intensive program preparing secondary students for university entry with focus on Math, English, and Science fundamentals', NULL, 'Specialized preparation course designed to bridge the gap between secondary school and university education. Comprehensive coverage of core subjects with emphasis on critical thinking, problem-solving, and academic writing skills needed for higher education success.', 7, 185000.00, '6 weeks', 'uploads/courses/course_1760272053_68eb9eb50b07f.jpg', 'uploads/courses/course_4_1760274520.pdf', NULL, '[\"Strengthen mathematical reasoning and problem-solving\",\"Improve English language and academic writing skills\",\"Master core scientific concepts and methodologies\",\"Develop university-level study habits\",\"Prepare for university entrance examinations\"]', 'Completion of secondary education', 'Secondary school students, recent graduates', 'online', 'beginner', 1, 25, 1, '2025-10-07 19:02:21', '2025-10-12 13:08:40'),
(5, NULL, 'Advanced Academic Writing & Research Methodology', 'Comprehensive training in academic writing, research design, and data analysis for students and researchers', NULL, 'This course provides thorough training in academic writing standards, research methodology design, and data analysis techniques. Participants learn to structure research papers, apply proper citation styles, design robust research methodologies, and analyze both quantitative and qualitative data.', 7, 230000.00, '5 weeks', 'uploads/courses/course_1760262746_68eb7a5a5d526.PNG', 'uploads/courses/course_5_1760278131.pdf', NULL, '[\"Master academic writing structure and style\",\"Develop data analysis and interpretation skills\",\"Learn research proposal development\",\"Understand quantitative and qualitative research methods\",\"Apply proper citation and referencing techniques\"]', 'Basic writing skills, familiarity with academic concepts', 'University students, researchers, academics', 'hybrid', 'intermediate', 1, 20, 1, '2025-10-07 19:10:02', '2025-10-18 08:49:45');

-- --------------------------------------------------------

--
-- Table structure for table `course_chapters`
--

CREATE TABLE `course_chapters` (
  `id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `chapter_number` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `content` text DEFAULT NULL,
  `lesson_count` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `display_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `page_start` int(11) DEFAULT NULL,
  `page_end` int(11) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `course_chapters`
--

INSERT INTO `course_chapters` (`id`, `course_id`, `chapter_number`, `title`, `description`, `content`, `lesson_count`, `is_active`, `display_order`, `created_at`, `page_start`, `page_end`, `updated_at`) VALUES
(8, 4, 1, 'Chapter 1: Introduction', NULL, 'This chapter introduces the fundamental concepts and provides an overview of the subject matter.', 0, 1, 0, '2025-10-12 16:12:21', 1, NULL, '2025-10-12 16:50:54'),
(9, 4, 2, 'Chapter 2: Main Content', NULL, 'This chapter covers the main content and core concepts of the course.', 0, 1, 0, '2025-10-12 16:12:21', 3, NULL, '2025-10-12 16:50:54'),
(13, 5, 1, 'Advanced Academic Writing & Research Methodology', 'CONTENTS PAGE\nModule 1 …………………………………………………… 1\nUnit 1: Conceptual Frame Work of Research 1\nUnit 2.0: Skills of Scientific Investigation 14\nUnit 3.0 Methods of Data Collection in Research – 1 24\nUnit 4.0 Interviews and Observations 35\nUnit 5.0 Problem Identification in Research 47\nModule 2 …………………………………………………… 47\nUnit 6.0 Steps in Research Agenda 56\nUnit 7.0 The Typologies of The Research Methods I 67\nUnit 8.0 Philosophical and Historical Research 79\nUnit 9.0 Naturalistic Inquiry and Case Study 88\nUnit 10.0 Descriptive Research 101\nModule 3 …………………………………………………… 110\nUnit 11.0 Experimental and Action Researches 110\nUnit 12.0 Population and Sampling 121\nUnit 13.0 Statistical Tools of Analysis 130\nUnit 14.0 Writing Research Reports and Proposals. 143\nUnit 15.0 Research Referencing, Proposal Contents and Ethnical Issues 157', NULL, 0, 1, 1, '2025-10-25 14:25:12', NULL, NULL, '2025-10-25 14:25:12');

-- --------------------------------------------------------

--
-- Table structure for table `course_headers`
--

CREATE TABLE `course_headers` (
  `id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `header_number` varchar(50) DEFAULT NULL,
  `content` text DEFAULT NULL,
  `level` int(11) DEFAULT 1,
  `display_order` int(11) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `course_lessons`
--

CREATE TABLE `course_lessons` (
  `id` int(11) NOT NULL,
  `chapter_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `content` text DEFAULT NULL,
  `video_url` varchar(255) DEFAULT NULL,
  `duration` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `course_modules`
--

CREATE TABLE `course_modules` (
  `id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `module_number` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `display_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `course_modules`
--

INSERT INTO `course_modules` (`id`, `course_id`, `module_number`, `title`, `description`, `display_order`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 5, 1, 'Advanced Academic Writing & Research Methodology', 'CONTENTS PAGE\r\nModule 1 …………………………………………………… 1\r\nUnit 1: Conceptual Frame Work of Research 1\r\nUnit 2.0: Skills of Scientific Investigation 14\r\nUnit 3.0 Methods of Data Collection in Research – 1 24\r\nUnit 4.0 Interviews and Observations 35\r\nUnit 5.0 Problem Identification in Research 47\r\nModule 2 …………………………………………………… 47\r\nUnit 6.0 Steps in Research Agenda 56\r\nUnit 7.0 The Typologies of The Research Methods I 67\r\nUnit 8.0 Philosophical and Historical Research 79\r\nUnit 9.0 Naturalistic Inquiry and Case Study 88\r\nUnit 10.0 Descriptive Research 101\r\nModule 3 …………………………………………………… 110\r\nUnit 11.0 Experimental and Action Researches 110\r\nUnit 12.0 Population and Sampling 121\r\nUnit 13.0 Statistical Tools of Analysis 130\r\nUnit 14.0 Writing Research Reports and Proposals. 143\r\nUnit 15.0 Research Referencing, Proposal Contents and Ethnical Issues 157\r\n4\r\nUNIT 1: CONCEPTUAL FRAME WORK OF RESEARCH\r\nCONTENT\r\n1.0 Introduction\r\n2.0 Objectives\r\n3.0 Main Content\r\n3.1 The Concept of Research\r\n3.2 Characteristics Of Research\r\n3.3 Types Of Research\r\n3.4 Purpose Of Research\r\n4.0 Conclusion\r\n5.0 Summary\r\n6.0 Tutor Marked Assignment\r\n7.0 References / Further Reading', 1, 1, '2025-10-19 06:29:00', '2025-10-19 06:29:00');

-- --------------------------------------------------------

--
-- Table structure for table `course_subheaders`
--

CREATE TABLE `course_subheaders` (
  `id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `chapter_id` int(11) NOT NULL,
  `subheader_number` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `content` text DEFAULT NULL,
  `display_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `course_subheaders`
--

INSERT INTO `course_subheaders` (`id`, `course_id`, `chapter_id`, `subheader_number`, `title`, `content`, `display_order`, `is_active`, `created_at`, `updated_at`) VALUES
(3, 5, 13, 1, 'INTRODUCTION:', 'As you may have noticed, the word research is used in every day speech to cover a broad\nspectrum of meaning.\n5\nThis is why some of the times students get confused by the term. But you will learn and make use\nof it in its specialized denotation. This is because, in everything we do and everywhere we go we\nfind out that our knowledge is incomplete and problems are waiting to be solved. We have to\naddress the void in our knowledge and try to resolve those unresolved problems we encounter by\nasking relevant questions and seeking answers and solutions to them. Research therefore provides\na technique for obtaining these answers and solutions. This is obtained through inquiringly\nstudying evidences we obtain through scientific methods.\nYour first unit in this course will take you through the concept of research, characteristics, types\nand purposes to enable you make up your mind on what research as a technical subject is all\nabout', 0, 1, '2025-10-25 14:31:24', '2025-10-25 14:31:24'),
(4, 5, 13, 2, 'OBJECTIVES:', '<h3>At this end of this unit, you should be able to Describe the meaning of research Explain the characteristics of research Discuss the types of research Explain the purpose of research</h3>', 0, 1, '2025-10-25 14:32:39', '2025-10-25 14:34:06');

-- --------------------------------------------------------

--
-- Table structure for table `course_units`
--

CREATE TABLE `course_units` (
  `id` int(11) NOT NULL,
  `chapter_id` int(11) NOT NULL,
  `unit_number` varchar(10) NOT NULL,
  `title` varchar(255) NOT NULL,
  `content` text DEFAULT NULL,
  `page_start` int(11) DEFAULT NULL,
  `page_end` int(11) DEFAULT NULL,
  `display_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `enrollments`
--

CREATE TABLE `enrollments` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `course_id` int(11) DEFAULT NULL,
  `order_id` int(11) DEFAULT NULL,
  `enrollment_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `completion_date` timestamp NULL DEFAULT NULL,
  `progress_percentage` int(11) DEFAULT 0,
  `certificate_issued` tinyint(1) DEFAULT 0,
  `certificate_url` varchar(500) DEFAULT NULL,
  `status` enum('active','completed','cancelled','paused') DEFAULT 'active',
  `last_accessed` timestamp NULL DEFAULT NULL,
  `current_lesson_id` int(11) DEFAULT NULL,
  `current_section_id` int(11) DEFAULT NULL,
  `current_section_type` enum('chapter','subheader') DEFAULT NULL,
  `access_granted` tinyint(1) DEFAULT 0,
  `payment_status` enum('pending','completed','failed') DEFAULT 'completed'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `enrollments`
--

INSERT INTO `enrollments` (`id`, `user_id`, `course_id`, `order_id`, `enrollment_date`, `completion_date`, `progress_percentage`, `certificate_issued`, `certificate_url`, `status`, `last_accessed`, `current_lesson_id`, `current_section_id`, `current_section_type`, `access_granted`, `payment_status`) VALUES
(1, 2, 2, 14, '2025-10-06 18:19:54', NULL, 0, 0, NULL, 'active', '2025-11-01 12:34:43', NULL, NULL, NULL, 1, 'completed'),
(2, 2, 5, 22, '2025-10-11 15:30:04', '2025-10-12 13:09:47', 150, 1, NULL, 'completed', '2025-11-05 19:54:08', NULL, NULL, NULL, 1, 'completed'),
(3, 3, 4, 23, '2025-10-12 09:28:59', NULL, 0, 0, NULL, 'active', NULL, NULL, NULL, NULL, 1, 'completed'),
(4, 2, 5, NULL, '2025-10-12 16:08:31', '2025-10-29 17:16:51', 150, 1, NULL, 'completed', '2025-11-05 19:54:08', NULL, NULL, NULL, 0, 'completed');

-- --------------------------------------------------------

--
-- Table structure for table `file_processing_log`
--

CREATE TABLE `file_processing_log` (
  `id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `file_type` varchar(10) NOT NULL,
  `status` enum('processing','completed','failed') DEFAULT 'processing',
  `extracted_content` longtext DEFAULT NULL,
  `modules_count` int(11) DEFAULT 0,
  `units_count` int(11) DEFAULT 0,
  `headers_count` int(11) DEFAULT 0,
  `error_message` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `hero_videos`
--

CREATE TABLE `hero_videos` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `youtube_url` varchar(500) NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `display_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `hero_videos`
--

INSERT INTO `hero_videos` (`id`, `title`, `youtube_url`, `description`, `is_active`, `display_order`, `created_at`) VALUES
(1, 'Global Affairs TV', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'Debates and discussions on global issues, trade, and international affairs', 1, 1, '2025-10-12 10:55:05'),
(2, 'Scholar360 TV', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'Research and writing tips for academic excellence', 1, 2, '2025-10-12 10:55:05'),
(3, 'Triple Play TV', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'Sports and entertainment insights', 1, 3, '2025-10-12 10:55:05');

-- --------------------------------------------------------

--
-- Table structure for table `lessons`
--

CREATE TABLE `lessons` (
  `id` int(11) NOT NULL,
  `chapter_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `content` longtext DEFAULT NULL,
  `video_url` varchar(500) DEFAULT NULL,
  `duration` int(11) DEFAULT 0,
  `display_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `is_free` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `managers`
--

CREATE TABLE `managers` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `permissions` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`permissions`)),
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` enum('order','payment','course','system') DEFAULT 'system',
  `related_id` int(11) DEFAULT NULL,
  `related_type` varchar(50) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `type`, `related_id`, `related_type`, `is_read`, `created_at`) VALUES
(1, 1, 'Pending Payment Approval', 'New offline payment pending approval for Advanced Academic Writing &amp; Research Methodology - Amount: RWF 230,000', 'order', 22, 'order', 0, '2025-10-11 15:28:42'),
(2, 2, 'Payment Approved', 'Your offline payment has been approved. You can now access your purchase.', '', NULL, NULL, 0, '2025-10-11 15:30:05');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `customer_name` varchar(255) DEFAULT NULL,
  `customer_email` varchar(255) DEFAULT NULL,
  `customer_phone` varchar(20) DEFAULT NULL,
  `billing_address` text DEFAULT NULL,
  `service_id` int(11) DEFAULT NULL,
  `course_id` int(11) DEFAULT NULL,
  `order_type` enum('service','course') DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `currency` varchar(3) DEFAULT 'RWF',
  `payment_status` enum('pending','paid','failed','refunded') DEFAULT 'pending',
  `status` enum('pending','completed','cancelled') DEFAULT 'pending',
  `payment_method` varchar(100) DEFAULT NULL,
  `payment_gateway` enum('stripe','mobile_money','bank_transfer','flutterwave') DEFAULT 'stripe',
  `transaction_id` varchar(255) DEFAULT NULL,
  `flutterwave_reference` varchar(255) DEFAULT NULL,
  `payment_details` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`payment_details`)),
  `gateway_response` longtext DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `invoice_number` varchar(100) DEFAULT NULL,
  `order_status` enum('pending','confirmed','in_progress','completed','cancelled') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `paid_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `reject_reason` text DEFAULT NULL,
  `reject_action` varchar(50) DEFAULT NULL,
  `reject_notes` text DEFAULT NULL,
  `admin_notes` text DEFAULT NULL,
  `offline_payment_proof` varchar(500) DEFAULT NULL,
  `offline_payment_date` date DEFAULT NULL,
  `offline_payment_verified_by` int(11) DEFAULT NULL,
  `offline_payment_verified_at` timestamp NULL DEFAULT NULL,
  `requires_approval` tinyint(1) DEFAULT 1,
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `document_path` varchar(500) DEFAULT NULL,
  `document_name` varchar(255) DEFAULT NULL,
  `document_type` varchar(50) DEFAULT NULL,
  `document_uploaded_at` timestamp NULL DEFAULT NULL,
  `document_uploaded_by` int(11) DEFAULT NULL,
  `order_date` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `customer_name`, `customer_email`, `customer_phone`, `billing_address`, `service_id`, `course_id`, `order_type`, `amount`, `currency`, `payment_status`, `status`, `payment_method`, `payment_gateway`, `transaction_id`, `flutterwave_reference`, `payment_details`, `gateway_response`, `notes`, `invoice_number`, `order_status`, `created_at`, `paid_at`, `updated_at`, `reject_reason`, `reject_action`, `reject_notes`, `admin_notes`, `offline_payment_proof`, `offline_payment_date`, `offline_payment_verified_by`, `offline_payment_verified_at`, `requires_approval`, `approved_by`, `approved_at`, `document_path`, `document_name`, `document_type`, `document_uploaded_at`, `document_uploaded_by`, `order_date`) VALUES
(14, 2, 'Aime BARIHUJE', 'jeanaime@gmail.com', '+250788712679', '', NULL, 2, 'course', 280000.00, 'RWF', 'paid', 'completed', 'mobile_money', 'stripe', 'TXN-20251006201952-1559', NULL, '{\"payment_method\":\"mobile_money\",\"transaction_id\":\"TXN-20251006201952-1559\",\"processed_at\":\"2025-10-06 20:19:54\"}', NULL, 'course and courses', 'INV-20251006201951-2584', 'confirmed', '2025-10-06 18:19:51', '2025-10-06 18:19:54', '2025-10-12 12:41:51', NULL, NULL, NULL, '\nDocument uploaded: order_14_1760048454.pdf (2025-10-10 00:20:54)\nDocument uploaded: order_14_1760050795.pdf (2025-10-10 00:59:55)\nDocument uploaded: order_14_1760138735.pdf (2025-10-11 01:25:35)', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2025-10-18 01:35:43'),
(22, 2, 'Aime BARIHUJE', 'jeanaime@gmail.com', '+250788712679', 'KICUKIRI', NULL, 5, 'course', 230000.00, 'RWF', 'paid', 'completed', 'bank_transfer', 'stripe', 'TXN-20251011172842-5', NULL, NULL, NULL, NULL, 'INV-20251011172842-4937', 'completed', '2025-10-11 15:28:42', NULL, '2025-10-12 12:41:51', NULL, NULL, NULL, '\nAdmin Note (2025-10-11 17:29:58): BE READY', NULL, NULL, NULL, NULL, 1, NULL, NULL, 'uploads/documents/document_1760258057_68eb68095b74d.pdf', 'Course Certificate - Advanced Academic Writing &amp; Research Methodology', 'pdf', '2025-10-12 08:34:17', 1, '2025-10-18 01:35:43'),
(23, 3, 'Jean Aime', 'aimejean@gmail.com', '0788712679', 'Kicukiro', NULL, 4, 'course', 185000.00, 'RWF', 'paid', 'completed', 'mobile_money', 'stripe', 'TXN-20251012112858-4002', NULL, NULL, NULL, NULL, 'INV-20251012-6253', 'confirmed', '2025-10-12 09:28:58', '2025-10-12 09:28:58', '2025-10-12 12:41:51', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2025-10-18 01:35:43'),
(24, 2, 'Aime BARIHUJE', 'jeanaime@gmail.com', NULL, NULL, 1, NULL, 'service', 850000.00, 'RWF', 'paid', 'pending', NULL, 'stripe', NULL, NULL, NULL, NULL, NULL, 'INV-20251018-8798', 'pending', '2025-10-17 22:10:45', NULL, '2025-10-29 17:17:08', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2025-10-18 01:35:43'),
(25, 2, 'Aime BARIHUJE', 'jeanaime@gmail.com', NULL, NULL, 6, NULL, 'service', 1200000.00, 'RWF', 'paid', 'pending', NULL, 'stripe', NULL, NULL, NULL, NULL, NULL, 'INV-20251018-5419', 'pending', '2025-10-17 22:13:21', NULL, '2025-11-02 04:38:43', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2025-10-18 01:35:43'),
(26, 2, 'Aime BARIHUJE', 'jeanaime@gmail.com', NULL, NULL, 8, NULL, 'service', 550000.00, 'RWF', 'paid', 'completed', 'mobile_money', 'stripe', 'TXN-20251018002254-9183', NULL, '{\"payment_method\":\"mobile_money\",\"phone\":\"+250788712679\",\"reference\":\"0781234567\",\"transaction_id\":\"TXN-20251018002254-9183\",\"processed_at\":\"2025-10-18 00:22:54\"}', NULL, NULL, 'INV-20251018-5474', 'confirmed', '2025-10-17 22:22:33', '2025-10-17 22:22:54', '2025-10-17 22:38:41', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2025-10-18 01:35:43'),
(27, 2, 'Aime BARIHUJE', 'jeanaime@gmail.com', NULL, NULL, 4, NULL, 'service', 350000.00, 'RWF', 'paid', 'completed', 'mobile_money', 'stripe', 'TXN-20251102045938-2056', NULL, '{\"payment_method\":\"mobile_money\",\"phone\":\"+250788712679\",\"reference\":\"\",\"transaction_id\":\"TXN-20251102045938-2056\",\"processed_at\":\"2025-11-02 04:59:38\"}', NULL, NULL, 'INV-20251102-6746', 'confirmed', '2025-11-02 03:59:13', '2025-11-02 03:59:38', '2025-11-02 04:27:44', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-02 05:59:13'),
(28, 2, 'Aime BARIHUJE', 'jeanaime@gmail.com', NULL, NULL, 33, NULL, 'service', 8000.00, 'RWF', 'paid', 'completed', 'mobile_money', 'stripe', 'TXN-20251102050859-6034', NULL, '{\"payment_method\":\"mobile_money\",\"phone\":\"+250788712679\",\"reference\":\"\",\"transaction_id\":\"TXN-20251102050859-6034\",\"processed_at\":\"2025-11-02 05:08:59\"}', NULL, NULL, 'INV-20251102-8901', 'confirmed', '2025-11-02 04:08:49', '2025-11-02 04:08:59', '2025-11-02 04:08:59', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-02 06:08:49');

-- --------------------------------------------------------

--
-- Table structure for table `order_audit_log`
--

CREATE TABLE `order_audit_log` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `action` varchar(500) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_audit_log`
--

INSERT INTO `order_audit_log` (`id`, `order_id`, `admin_id`, `action`, `created_at`) VALUES
(2, 14, 1, 'Order status updated to confirmed', '2025-10-06 19:33:56'),
(31, 22, 2, 'Offline payment submitted: bank_transfer - Reference: 12345678239E092878256', '2025-10-11 15:28:42'),
(33, 22, 1, 'Offline payment approved and enrollment created', '2025-10-11 15:30:05');

-- --------------------------------------------------------

--
-- Table structure for table `order_documents`
--

CREATE TABLE `order_documents` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `document_path` varchar(500) NOT NULL,
  `document_name` varchar(255) NOT NULL,
  `uploaded_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payment_methods`
--

CREATE TABLE `payment_methods` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `gateway_name` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `is_online` tinyint(1) DEFAULT 1,
  `config` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`config`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payment_methods`
--

INSERT INTO `payment_methods` (`id`, `name`, `gateway_name`, `description`, `is_active`, `is_online`, `config`, `created_at`) VALUES
(1, 'stripe', 'flutterwave', 'Credit/Debit Card via Stripe', 1, 1, '{\"type\": \"card\", \"currency\": \"RWF\"}', '2025-10-05 08:19:18'),
(2, 'mobile_money', NULL, 'Mobile Money (MTN & Airtel)', 1, 1, '{\"type\": \"mobile\", \"networks\": [\"MTN\", \"Airtel\"]}', '2025-10-05 08:19:18'),
(3, 'bank_transfer', NULL, 'Direct Bank Transfer', 1, 1, '{\"type\": \"bank\", \"banks\": [\"BK\", \"BCR\", \"COGEBANK\"]}', '2025-10-05 08:19:18'),
(4, 'stripe', 'flutterwave', 'Credit/Debit Card Payment', 1, 1, NULL, '2025-10-06 17:09:39'),
(5, 'mobile_money', NULL, 'Mobile Money Payment', 1, 1, NULL, '2025-10-06 17:09:39'),
(6, 'bank_transfer', NULL, 'Bank Transfer', 1, 1, NULL, '2025-10-06 17:09:39'),
(7, 'flutterwave_card', 'flutterwave', 'Credit/Debit Card via Flutterwave', 1, 1, '{\"type\": \"card\", \"currency\": \"RWF\"}', '2025-10-09 19:57:27'),
(8, 'mobile_money', 'flutterwave', 'Mobile Money (MTN & Airtel)', 1, 1, '{\"type\": \"mobile\", \"networks\": [\"MTN\", \"Airtel\"]}', '2025-10-09 19:57:27'),
(9, 'bank_transfer', 'bank_transfer', 'Direct Bank Transfer', 1, 0, '{\"type\": \"bank\", \"banks\": [\"BK\", \"BCR\", \"COGEBANK\"]}', '2025-10-09 19:57:27');

-- --------------------------------------------------------

--
-- Table structure for table `publications`
--

CREATE TABLE `publications` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `excerpt` text DEFAULT NULL,
  `featured_image` varchar(500) DEFAULT NULL,
  `category` enum('news','events','research','blog') DEFAULT 'blog',
  `author` varchar(100) DEFAULT 'GIRA Team',
  `is_published` tinyint(1) DEFAULT 1,
  `is_featured` tinyint(1) DEFAULT 0,
  `views_count` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `attachment_path` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `publications`
--

INSERT INTO `publications` (`id`, `title`, `content`, `excerpt`, `featured_image`, `category`, `author`, `is_published`, `is_featured`, `views_count`, `created_at`, `updated_at`, `attachment_path`) VALUES
(1, 'What Is a Default Judgment After Service by Publication?', 'A default judgment is a binding court decision entered in a plaintiff’s favor when a defendant fails to respond to a lawsuit. When a defendant cannot be located for traditional in-person delivery of court documents, a plaintiff may be permitted to use service by publication, which involves publishing a notice of the lawsuit in a newspaper. Because this method is less likely to provide actual notice to the defendant, it is considered a last resort and is subject to strict legal requirements.\r\n\r\nA default judgment is a binding court decision entered in a plaintiff’s favor when a defendant fails to respond to a lawsuit. When a defendant cannot be located for traditional in-person delivery of court documents, a plaintiff may be permitted to use service by publication, which involves publishing a notice of the lawsuit in a newspaper. Because this method is less likely to provide actual notice to the defendant, it is considered a last resort and is subject to strict legal requirements.', 'A default judgment is a binding court decision entered in a plaintiff’s favor when a defendant fails to respond to a lawsuit. When a defendant cannot be located for traditional in-person delivery of', 'uploads/publications/pub_1761996178_6905ed92ee525.jpg', 'blog', 'admin', 1, 1, 3, '2025-11-01 11:22:58', '2025-11-05 16:53:00', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `publication_images`
--

CREATE TABLE `publication_images` (
  `id` int(11) NOT NULL,
  `publication_id` int(11) NOT NULL,
  `image_path` varchar(500) NOT NULL,
  `caption` text DEFAULT NULL,
  `display_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `quizzes`
--

CREATE TABLE `quizzes` (
  `id` int(11) NOT NULL,
  `lesson_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `max_attempts` int(11) DEFAULT 1,
  `time_limit` int(11) DEFAULT 0,
  `passing_score` int(11) DEFAULT 70,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `quiz_answers`
--

CREATE TABLE `quiz_answers` (
  `id` int(11) NOT NULL,
  `question_id` int(11) NOT NULL,
  `answer_text` text NOT NULL,
  `is_correct` tinyint(1) DEFAULT 0,
  `display_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `quiz_questions`
--

CREATE TABLE `quiz_questions` (
  `id` int(11) NOT NULL,
  `quiz_id` int(11) NOT NULL,
  `question_text` text NOT NULL,
  `question_type` enum('multiple_choice','true_false','short_answer') DEFAULT 'multiple_choice',
  `display_order` int(11) DEFAULT 0,
  `points` int(11) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `request_timeline`
--

CREATE TABLE `request_timeline` (
  `id` int(11) NOT NULL,
  `request_id` int(11) NOT NULL,
  `action` varchar(50) NOT NULL,
  `description` text NOT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `request_timeline`
--

INSERT INTO `request_timeline` (`id`, `request_id`, `action`, `description`, `created_by`, `created_at`) VALUES
(1, 1, 'note', 'make sure you won\'t miss this course on 08,october 2025', 1, '2025-10-05 20:37:15'),
(2, 1, 'progress_started', 'Status changed to in progress: make sure you won\'t miss this course on 08,october 2025', 1, '2025-10-05 20:37:53'),
(3, 1, 'completed', 'Status changed to completed', 1, '2025-10-05 20:38:07'),
(4, 1, 'invoice_created', 'Invoice created: RWF 850000.00 - Request for Thesis/Dissertation Writing - Thesis/Dissertation Writing', 1, '2025-10-05 21:39:33');

-- --------------------------------------------------------

--
-- Table structure for table `services`
--

CREATE TABLE `services` (
  `id` int(11) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `subservice_name` varchar(255) DEFAULT NULL,
  `detailed_description` longtext DEFAULT NULL,
  `base_price` decimal(12,2) DEFAULT 0.00,
  `price_range_min` decimal(12,2) DEFAULT 0.00,
  `price_range_max` decimal(12,2) DEFAULT 0.00,
  `pricing_unit` enum('project','hour','session','document','course','month','day') DEFAULT NULL,
  `pricing_notes` text DEFAULT NULL,
  `duration` varchar(100) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `features` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`features`)),
  `requirements` text DEFAULT NULL,
  `delivery_method` enum('online','in-person','hybrid') DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `services`
--

INSERT INTO `services` (`id`, `category_id`, `name`, `description`, `subservice_name`, `detailed_description`, `base_price`, `price_range_min`, `price_range_max`, `pricing_unit`, `pricing_notes`, `duration`, `is_active`, `features`, `requirements`, `delivery_method`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 1, 'Thesis/Dissertation Writing', 'Complete dissertation development including advanced theoretical frameworks, comprehensive data analysis, and rigorous academic rigor for PhD candidates.', 'Doctoral Level Writing', 'Our doctoral dissertation writing service provides end-to-end support for PhD candidates. We assist with dissertation conceptualization, literature review, methodology design, data analysis using advanced statistical tools, results interpretation, and final dissertation formatting. Our team of PhD-level experts ensures your dissertation meets the highest academic standards and contributes original knowledge to your field.', 850000.00, 300000.00, 850000.00, 'project', 'Tiered pricing based on complexity: Undergraduate (300,000-450,000), Master\'s (450,000-650,000), Doctoral (650,000-850,000) RWF', '3-6 months', 1, '[\"Comprehensive dissertation development\",\"Advanced statistical analysis\",\"Theoretical framework design\"]', 'Research topic, available data/literature, university guidelines, draft materials if available', 'hybrid', 1, '2025-10-04 14:08:50', '2025-10-04 14:08:50'),
(2, 1, 'Academic Mentorship & Coaching', 'One-on-one mentorship and coaching for research writing and academic defense preparation', 'Personalized Research Coaching', 'Personalized guidance from experienced academics to help refine research concepts, improve writing quality, and prepare for academic defenses. Includes regular feedback sessions and strategic planning.', 200000.00, 200000.00, 600000.00, 'session', 'More intensive support for postgraduate levels', 'Flexible scheduling', 1, '[\"Individualized coaching sessions\",\"Writing quality improvement\",\"Defense preparation\",\"Research strategy development\",\"Progress tracking\"]', 'Research materials, specific challenges', 'hybrid', 1, '2025-10-07 19:22:20', '2025-10-07 19:22:20'),
(3, 1, 'Professional Editing & Formatting', 'Professional editing for grammar, style, and formatting compliance with major citation styles', 'Academic Document Polishing', 'Comprehensive editing service ensuring documents meet highest academic standards. Includes grammar correction, style improvement, structural refinement, and formatting according to APA, MLA, Chicago, or Harvard styles.', 120000.00, 120000.00, 250000.00, 'document', 'Higher pricing for PhD-level rigor and complexity', '3-7 days', 1, '[\"Grammar and spelling correction\",\"Style and clarity improvement\",\"Citation formatting\",\"Structural refinement\",\"Formatting compliance check\"]', 'Complete draft document, formatting requirements', 'online', 1, '2025-10-07 19:26:33', '2025-10-07 19:26:33'),
(4, 2, 'Research Methodology Support', 'Expert guidance in research design, methodology selection, and ethical compliance', 'Proposal Development Coaching', 'Comprehensive support for developing robust research proposals including methodology design, tool development, sampling strategies, and ethical compliance documentation. Includes digital tool integration training.', 350000.00, 350000.00, 500000.00, 'project', 'Includes digital tool integration support', '2-4 weeks', 1, '[\"Research design development\",\"Methodology selection guidance\",\"Ethical compliance support\",\"Digital tool training\",\"Proposal structuring\"]', 'Research concept, objectives, available resources', 'hybrid', 1, '2025-10-07 19:29:19', '2025-10-07 19:29:19'),
(5, 2, 'Field Data Collection Services', 'Training, supervision, and execution of reliable field data collection using modern digital tools', 'Digital Data Gathering Support', 'End-to-end data collection support including survey design, enumerator training, field supervision, and quality control using digital tools like KoboToolbox, ODK, and SurveyCTO for efficient and accurate data gathering.', 400000.00, 400000.00, 550000.00, 'project', 'Includes field digital tools usage and training', '1-8 weeks depending on scope', 1, '[\"Survey instrument design\",\"Enumerator training\",\"Field supervision\",\"Quality control\",\"Data validation\"]', 'Research objectives, target population, budget', '', 1, '2025-10-07 19:33:00', '2025-10-07 19:33:00'),
(6, 3, 'Comprehensive Business Strategy', 'Development of comprehensive strategic plans for business growth and market entry', 'Strategic Plan Development', 'In-depth strategic planning service including market analysis, competitive assessment, goal setting, implementation frameworks, and performance metrics for business growth, market entry, and organizational development.', 1200000.00, 1200000.00, 1500000.00, 'project', 'Premium pricing for full-scale strategic projects', '4-8 weeks', 0, '[\"Market analysis\",\"Competitive assessment\",\"Strategic goal setting\",\"Implementation framework\",\"Performance metrics\"]', 'Business objectives, market information, resources', 'hybrid', 1, '2025-10-07 19:35:49', '2025-10-29 17:03:20'),
(7, 3, 'Policy Review & Reform', 'Comprehensive policy analysis, gap identification, and reform recommendations', 'Government Policy Analysis', 'Expert analysis of existing policies, identification of implementation gaps, and development of actionable reform proposals tailored to public and private sector needs with evidence-based recommendations.', 400000.00, 400000.00, 600000.00, 'session', 'Tailored for public and private sectors', '3-6 weeks', 1, '[\"Policy gap analysis\",\"Stakeholder consultation\",\"Reform recommendations\",\"Implementation strategy\",\"Impact assessment\"]', 'Policy documents, implementation data, objectives', 'online', 1, '2025-10-07 19:39:03', '2025-10-07 19:39:03'),
(8, 6, 'Professional Development Workshop', 'Interactive training sessions on leadership, management, negotiation, and project management', 'Leadership & Management Training', 'ands-on professional skills training covering essential workplace competencies including leadership development, management techniques, negotiation skills, project management, and monitoring & evaluation.', 550000.00, 550000.00, 700000.00, 'session', 'Hybrid delivery available (in-person/online)', '1-5 days', 1, '[\"Interactive workshops\",\"Practical exercises\",\"Case studies\",\"Skill assessments\",\"Certificate of completion\"]', 'Training venue, participant list, specific needs', 'hybrid', 1, '2025-10-07 19:42:29', '2025-10-07 19:42:29'),
(9, 6, 'Digital Literacy Program', 'Comprehensive digital skills training including MS Office, LMS platforms, and data analysis tools', 'Office Software Training', 'Practical training on essential digital tools and platforms including Microsoft Office suite, Learning Management Systems, digital marketing tools, and basic data analysis software for workplace efficiency.', 400000.00, 400000.00, 650000.00, 'session', 'Industry-relevant digital capacity building', '2-5 days', 1, '[\"Hands-on software training\",\"Practical applications\",\"Skill assessments\",\"Customized curriculum\",\"Industry best practices\"]', 'Computers, software access, internet', 'hybrid', 1, '2025-10-07 19:45:26', '2025-10-07 19:45:26'),
(10, 7, 'Learning Management System Setup', 'Custom learning management system setup and content creation for institutions', 'Custom E-Learning Platform', 'Complete LMS setup service including platform configuration, user management, content creation, and staff training. Tailored digital solutions for educational institutions and corporate training programs.', 350000.00, 350000.00, 420000.00, 'project', 'Tailored digital solutions with ongoing support', '2-4 weeks', 1, '[\"Platform setup and configuration\",\"User management system\",\"Content migration\",\"Staff training\",\"Technical support\"]', 'Content materials, user requirements, branding', 'online', 1, '2025-10-07 19:48:10', '2025-10-07 19:48:10'),
(11, 1, 'Academic & Professional Writing', 'Prepare your manuscript for journal submission or your research for a conference presentation.', 'Publication & Conference Support', 'We help you navigate the final steps of the research lifecycle. This includes tailoring your manuscript to meet specific journal guidelines, managing submission processes, and coaching you to deliver a compelling conference presentation.', 135000.00, 120000.00, 150000.00, 'project', 'Can be priced per service (e.g., journal formatting vs. presentation coaching).', '2-4 weeks', 1, '[\"Manuscript formatting for journal compliance\",\"Cover letter and submission guidance\",\"Presentation slide design and preparation\",\"Public speaking and Q&A coaching for conferences\",\"Focus on achieving publishable quality\"]', 'Client must have a near-final research paper or accepted conference abstract.', 'online', 1, '2025-10-22 08:12:32', '2025-10-22 08:12:32'),
(12, 2, 'Research, Data & Knowledge Services', 'Professional training, supervision, and execution of digital data collection for your research.', 'Data Collection Support', 'We manage the entire data collection process for you. This includes training enumerators, supervising field activities, and leveraging digital tools like KoboToolbox and ODK to ensure efficient, accurate, and high-quality data gathering for your project.', 450000.00, 400000.00, 550000.00, 'project', 'Price is scaled based on the sample size and number of data collection tools. Includes the use of field digital tools.', '2-6 weeks', 1, '[\"Full digital survey setup on KoboToolbox, ODK, etc.\",\"Enumerator training and field supervision\",\"Data quality assurance and validation checks\",\"Real-time data upload and monitoring\",\"Provision of clean, raw datasets\"]', 'Client must provide final survey instruments and a target population/sample.', 'hybrid', 1, '2025-10-22 08:16:20', '2025-10-22 08:16:20'),
(13, 2, 'Research, Data & Knowledge Services', 'Advanced quantitative & qualitative analysis with clear visualization and reporting.', 'Data Analysis & Visualization', 'Our experts transform your raw data into meaningful insights. We conduct sophisticated analyses using software like SPSS, Stata, R, or NVivo, and create compelling visualizations, including dashboards and graphs, to clearly communicate your findings in reports and presentations.', 500000.00, 350000.00, 950000.00, 'project', 'iered pricing by analysis complexity: Basic (Descriptive stats), Intermediate (Correlation, Regression), Advanced (Multivariate analysis, Qualitative coding).', '2-4 weeks', 1, '[\"Statistical analysis (descriptive, inferential, regression, etc.)\",\"Thematic analysis for qualitative data (NVivo)\",\"Custom data visualization and dashboard creation\",\"Comprehensive report of findings and interpretation\",\"Support with SPSS, Stata, R, Python, NVivo\"]', 'Client must provide a clean dataset and research objectives.', 'online', 1, '2025-10-22 08:19:22', '2025-10-22 08:19:22'),
(14, 2, 'Research, Data & Knowledge Services', 'Structured literature synthesis through training or full execution by our experts.', 'Systematic & Literature Review', 'We offer a dual approach: we can either execute a complete, rigorous systematic or structured literature review for you, or we can train and coach you through the process. This service includes database search, paper screening, data extraction, and thematic synthesis following academic best practices', 400000.00, 300000.00, 600000.00, 'project', 'Price depends on the scope of the review and whether it is a full execution or a coaching package.', '4-8 weeks', 1, '[\"Comprehensive database searching and bibliographic management\",\"Rigorous paper screening and selection process\",\"Data extraction and thematic synthesis\",\"PRISMA-compliant reporting (for systematic reviews)\",\"Option for full execution or coaching\\/mentorship\"]', 'Client must provide the research question and scope for the review.', 'online', 1, '2025-10-22 08:23:49', '2025-10-22 08:23:49'),
(15, 3, 'Consulting & Strategic Advisory', 'Develop comprehensive business and strategic plans for market entry, growth, or new startups.', 'Strategic & Business Planning', 'We partner with you to build a robust roadmap for your business. This end-to-end service covers market analysis, competitive landscaping, financial modeling, and operational planning. Whether you are launching a startup, entering a new market, or seeking direction for sustainable growth, we deliver a professional, investor-ready plan.', 1350000.00, 1200000.00, 1500000.00, 'project', 'Premium pricing for full-scale, comprehensive strategic projects. Final quote depends on the complexity and scope of the business idea.', '4-8 weeks', 1, '[\"Comprehensive market and competitor analysis\",\"Financial projections and valuation modeling\",\"Operational structure and implementation roadmap\",\"Investor-ready document formatting and pitching support\",\"Startup advisory and growth strategy formulation\"]', 'Client must provide initial business concept, available data, and key objectives.\r\n\r\n', 'online', 1, '2025-10-22 09:04:03', '2025-10-22 09:04:03'),
(16, 3, 'Consulting & Strategic Advisory', 'Expert analysis of existing policies with actionable recommendations for reform.', 'Policy Analysis & Reform', 'We conduct in-depth policy gap analyses to identify inefficiencies and areas for improvement. Our service includes developing evidence-based policy briefs and providing clear, actionable recommendations for reform, tailored to both public institutions and private sector organizations.', 500000.00, 400000.00, 600000.00, 'project', 'Pricing is tailored to the scope and sector (public or private) of the policy review.', '3-6 weeks', 1, '[\"In-depth policy and regulatory gap analysis\",\"Stakeholder mapping and impact assessment\",\"Development of concise policy briefs and reports\",\"Evidence-based reform recommendations\",\"Support for policy implementation planning\"]', 'Client must provide the policy documents for review and the key objectives for the analysis.', 'online', 1, '2025-10-22 09:06:39', '2025-10-22 09:06:39'),
(17, 3, 'Consulting & Strategic Advisory', ' End-to-end grant writing and strategy to secure funding and build donor relationships.', 'Grant Proposal & Donor Engagement', 'We specialize in crafting compelling grant proposals and managing the donor engagement process. From identifying suitable funding opportunities and writing persuasive narratives to developing logframes and budgets, we focus on maximizing your chances of securing grants and building lasting donor partnerships.', 450000.00, 350000.00, 600000.00, 'project', 'Price varies based on the complexity and requirements of the grant application. Focus is on achieving funding success.', '2-5 weeks', 0, '[\"Donor and funding opportunity mapping\",\"Professional grant proposal and application writing\",\"Development of logical frameworks (logframes) and M&E plans\",\"Budget preparation and justification narratives\",\"Donor communication and relationship management support\"]', 'Client must provide information about their organization and the project requiring funding.', 'online', 1, '2025-10-22 09:09:17', '2025-10-29 17:03:43'),
(18, 3, 'Consulting & Strategic Advisory', 'Expert guidance on designing Corporate Social Responsibility programs and structuring Public-Private Partnerships.', 'CSR & PPP Advisory', 'We provide specialized consultancy to navigate the complexities of CSR and PPPs. Our services include designing impactful CSR strategies, identifying partnership opportunities, structuring mutually beneficial PPP agreements, and providing end-to-end support through the negotiation and implementation phases.', 750000.00, 600000.00, 900000.00, 'project', 'Premium consultancy service due to the complex, multi-stakeholder nature of CSR and PPP projects.', '4-12 weeks', 1, '[\"CSR strategy development and impact measurement\",\"PPP feasibility studies and stakeholder alignment\",\"Contract structuring and negotiation support\",\"Risk assessment and management for complex partnerships\"]', 'Client must provide their core objectives and any existing documentation related to the potential partnership or CSR initiative.', 'online', 1, '2025-10-22 09:22:04', '2025-10-22 09:22:04'),
(19, 4, 'Legal & Compliance Advisory', 'Expert review of contracts and guidance on corporate governance compliance.', 'Corporate Governance & Contract Review', 'We provide essential non-litigation legal support for your business. Our service includes thorough contract drafting and review to protect your interests, alongside comprehensive guidance to ensure your company adheres to complex corporate governance frameworks and regulatory requirements.', 550000.00, 400000.00, 750000.00, 'project', 'Pricing is tiered based on the complexity and length of the contract or the scope of the governance framework.', '2-4 weeks', 0, '[\"Detailed contract review, drafting, and guidance\",\"Corporate governance compliance checks\",\"Development of corporate policies and charters\",\"Risk assessment and mitigation advice\",\"Non-litigation advisory focus\"]', 'Client must provide the contract document(s) for review or a draft for refinement.', 'online', 1, '2025-10-22 09:29:40', '2025-10-28 19:30:03'),
(20, 4, 'Legal & Compliance Advisory', 'Navigate complex international trade regulations and tax compliance across borders.', 'International Trade & Tax Law', 'Our advisory service helps businesses comply with international trade laws and tax regulations, including WTO rules, the African Continental Free Trade Area (AfCFTA), and the East African Community (EAC) protocols. We provide guidance to facilitate smooth export/import operations and optimize your cross-border tax position.', 500000.00, 350000.00, 700000.00, 'project', 'Price depends on the specific trade agreement and the complexity of the tax and compliance issues.', '3-6 weeks', 1, '[\"Compliance advisory for WTO, AfCFTA, and EAC regulations\",\"Guidance on export\\/import procedures and documentation\",\"Cross-border tax planning and compliance\",\"Trade dispute advisory (non-litigation)\",\"Support for trade facilitation and market access\"]', 'Client must provide details of their trade activities and relevant documents.', 'online', 1, '2025-10-22 09:32:11', '2025-10-22 09:32:11'),
(21, 4, 'Legal & Compliance Advisory', 'End-to-end legal support for NGO registration and ongoing regulatory compliance.', 'NGO Registration & Compliance', 'We streamline the process of establishing and maintaining a non-governmental organization. Our service covers the entire lifecycle, from initial registration with the relevant government bodies to ensuring ongoing compliance with all specific legal and reporting requirements for NGOs.', 350000.00, 250000.00, 500000.00, 'project', 'Can be priced as a package for full registration or as separate services for compliance checks.', '4-8 weeks', 1, '[\"End-to-end support for NGO registration\",\"Preparation and submission of all required legal documents\",\"Advisory on NGO-specific regulatory frameworks\",\"Guidance on ongoing annual compliance and reporting\",\"Support with statutory meetings and governance\"]', 'Client must provide details about the NGO\'s mission, founders, and governing documents.', 'online', 1, '2025-10-22 09:34:15', '2025-10-22 09:34:15'),
(22, 5, 'MEAL (Monitoring, Evaluation, Accountability & Learning)', 'Build a robust MEAL framework from the ground up and train your team on its implementation.', 'MEAL System Design & Training', 'We design customized, practical MEAL systems tailored to your project\'s goals. This service includes developing logical frameworks, SMART indicators, data collection tools, and a comprehensive learning plan. We also provide hands-on Results-Based Management (RBM) training to empower your team to effectively use the system for decision-making and accountability.', 675000.00, 600000.00, 750000.00, 'project', 'High-value service due to its strategic importance. Can be split into system design (project-based) and team training (session-based).', '3-6 weeks', 1, '[\"Custom MEAL framework and logframe development\",\"Creation of SMART indicators and performance tracking tools\",\"Design of data collection methodologies and tools\",\"Comprehensive Results-Based Management (RBM) training sessions\",\"Integration of learning and feedback mechanisms for adaptive management\"]', 'Client must provide project documents, objectives, and involve key team members in training.', 'online', 1, '2025-10-22 09:41:51', '2025-10-22 09:41:51'),
(23, 5, 'MEAL (Monitoring, Evaluation, Accountability & Learning)', 'Conduct rigorous midline, endline, and impact evaluations to measure project success.', 'Monitoring & Evaluation', 'We provide in-depth, independent evaluation services to assess the performance, outcomes, and impact of your projects and programs. Using mixed-method approaches, we deliver evidence-based reports that demonstrate value to stakeholders, inform future programming, and fulfill donor requirements.', 2500000.00, 1800000.00, 3900000.00, 'project', 'Tiered by evaluation type and complexity: Midline (~1.8M RWF), Endline (~2.5M RWF), Complex Impact Evaluation (~3.9M RWF)', '6-12 weeks', 1, '[\"Rigorous impact evaluation study design\",\"Data collection for midline and endline assessments\",\"Quantitative and qualitative data analysis\",\"Comprehensive evaluation report with findings and recommendations\",\"Statistical analysis of outcomes and impact attribution\"]', 'Client must provide project baseline data, logframe, and evaluation objectives.', 'online', 1, '2025-10-22 09:47:23', '2025-10-22 09:47:23'),
(24, 6, 'Capacity Building & Professional Training', 'Enhance leadership, management, and project execution skills through expert-led workshops.', 'Professional Skills Training', 'Our interactive workshops are designed to elevate your team\'s core professional competencies. We cover essential areas such as strategic leadership, effective management, advanced negotiation, project management (PM), and Monitoring & Evaluation (M&E), using real-world scenarios to ensure practical application and immediate impact.', 625000.00, 550000.00, 700000.00, 'project', 'Price is per training day/session. Discounts may be available for multi-day or large-group bookings.', '1-5 days', 1, '[\"Leadership and strategic thinking development\",\"Project Management (PM) and M&E fundamentals\",\"Effective communication and negotiation techniques\",\"Team management and performance optimization\",\"Hybrid delivery (in-person or online) for flexibility\"]', 'Client must specify training needs and participant profiles.', 'online', 1, '2025-10-22 09:55:19', '2025-10-22 09:55:19'),
(25, 6, 'Capacity Building & Professional Training', 'Build industry-relevant digital capacity from office suites to data analysis.', 'Digital Skills Training', 'Equip your team with the essential digital skills needed in today\'s workplace. Our training covers a wide spectrum, from foundational MS Office proficiency and Learning Management System (LMS) use to advanced Digital Marketing strategies and introductory Data Analysis, ensuring your organization stays competitive.', 525000.00, 400000.00, 650000.00, 'session', 'Pricing varies based on the software/topic complexity (e.g., basic MS Office vs. advanced data analysis).', '1-3 days', 1, '[\"MS Office Suite mastery (Word, Excel, PowerPoint)\",\"Learning Management System (LMS) navigation and use\",\"Digital Marketing and social media strategy\",\"Introduction to Data Analysis and visualization tools\",\"Focus on practical, industry-relevant applications\"]', 'Client should specify the current skill level of participants and desired software/tools.', 'hybrid', 1, '2025-10-22 09:57:50', '2025-10-22 09:57:50'),
(26, 6, 'Capacity Building & Professional Training', 'Customized workshops tailored to the unique challenges of Education, Health, and Agriculture sectors.', 'Sector-Specific Training', 'We develop and deliver specialized training programs that address the specific operational, managerial, and technical needs of key sectors. Our workshops for Education, Health, and Agriculture professionals are highly customizable to solve your organization\'s unique challenges and leverage sector-specific best practices.', 600000.00, 550000.00, 650000.00, 'session', 'A customization fee may apply for highly specialized content development.', '1-5 days', 1, '[\"Curriculum and workshop content fully tailored to client needs\",\"Expertise in Education, Health, and Agriculture sectors\",\"Focus on sector-specific regulations and best practices\",\"Interactive case studies from the relevant industry\",\"Training for technical, managerial, and field staff\"]', 'Client must provide details on the sector, target audience, and specific challenges to be addressed', 'hybrid', 1, '2025-10-22 09:59:45', '2025-10-22 09:59:45'),
(27, 6, 'Capacity Building & Professional Training', 'Boost confidence and impact through personalized communication and leadership coaching.\r\n\r\n', 'Public Speaking & Leadership', 'This intensive coaching service focuses on personal development for emerging and established leaders. We work on mastering the art of public speaking, from small meetings to large conferences, and developing the charismatic leadership qualities that inspire teams and drive change.', 425000.00, 350000.00, 500000.00, 'session', 'Priced for individual or small group sessions to ensure personalized attention.', '2-hour', 1, '[\"One-on-one or small group coaching for maximum impact\",\"Public speaking and presentation skills mastery\",\"Personal development and executive presence coaching\",\"Techniques for inspiring and motivating teams\",\"Practical exercises with video feedback and critique\"]', 'Client should indicate if training is for an individual or a small, curated group.', 'hybrid', 1, '2025-10-22 10:01:35', '2025-10-22 10:01:35'),
(28, 7, 'E-Learning & Online Short Courses', '4-week certified online modules in leadership, project management, MEAL, and compliance.', 'Professional Development Courses', 'Advance your career with our focused, 4-week online courses. Designed for working professionals, these modules provide practical skills in high-demand areas like Leadership, Project Management, Monitoring, Evaluation, Accountability & Learning (MEAL), and Compliance Basics. Participants receive a certificate upon successful completion.', 285000.00, 250000.00, 320000.00, 'session', 'All-inclusive price for the 4-week module and certification.', '4 weeks', 1, '[\"Self-paced 4-week modules with instructor support\",\"Courses in Leadership, Project Management, MEAL, and Compliance\",\"Interactive assignments and real-world case studies\",\"Official certificate of completion\",\"Access to a dedicated online learning portal\"]', 'A stable internet connection and device for accessing the course materials.', 'online', 1, '2025-10-22 10:05:34', '2025-10-22 10:05:34'),
(29, 7, 'E-Learning & Online Short Courses', '6-week foundation courses in core subjects to prepare for university entry.', 'Secondary School Prep Programs', 'Strengthen your academic foundation with our intensive 6-week courses in Math, English, and Science. Specifically tailored for students preparing for university entrance exams, this program bridges curriculum gaps and builds confidence in core subjects.', 185000.00, 160000.00, 210000.00, 'session', 'Price is per subject. Discounts may be available for enrolling in multiple subjects', '6 weeks', 1, '[\"Focus on core subjects: Math, English, and Science\",\"6-week intensive program\",\"Tailored curriculum for university entry preparation\",\"Practice tests and exam-style questions\",\"Progress tracking and performance reports\"]', 'Student should have basic secondary school knowledge of the subject', 'online', 1, '2025-10-22 10:07:54', '2025-10-22 10:07:54'),
(30, 7, 'E-Learning & Online Short Courses', 'Remedial and skill-building courses in academic writing, research methods, and data analysis.', 'Academic Upgrading & Writing', 'Master the essential skills for academic success. This course offers remedial support and advanced training in academic writing, research methodology, and introductory data analysis. It is ideal for students who need to upgrade their skills for higher education, delivered in a flexible blended or fully online format.', 230000.00, 200000.00, 260000.00, 'course', 'Comprehensive course covering multiple essential academic skills.', '4-5 weeks', 1, '[\"Remedial academic writing and composition\",\"Introduction to research methods and ethics\",\"Basic data analysis and interpretation skills\",\"Flexible blended or fully online delivery\",\"Personalized feedback on assignments\"]', 'Designed for students entering or struggling in higher education.', 'online', 1, '2025-10-22 10:09:53', '2025-10-22 10:09:53'),
(31, 7, 'E-Learning & Online Short Courses', 'End-to-end setup of Learning Management Systems and creation of custom digital learning content', 'Custom LMS & Blended Solutions', 'We provide tailored digital learning solutions for your institution or organization. This end-to-end service includes selecting and setting up a Learning Management System (LMS), migrating existing content, and creating new, engaging custom e-learning modules and materials for blended or fully online programs', 385000.00, 350000.00, 420000.00, 'project', 'Project-based pricing varies significantly with the scope of the LMS setup and the volume of custom content required.', '4-8 weeks', 1, '[\"Custom Learning Management System (LMS) setup and configuration\",\"Migration of existing training materials to the digital platform\",\"Custom e-learning content and multimedia module creation\",\"Training for administrators and instructors on the platform\",\"Support for blended learning program design\"]', 'Client must provide existing content (if any) and outline their learning objectives.', 'online', 1, '2025-10-22 10:19:25', '2025-10-22 10:19:25'),
(32, 7, 'E-Learning & Online Short Courses', 'Optional add-on services for platform orientation, dedicated learner support, and official certification.', 'Support & Certification', 'Enhance the learning experience with our flexible add-on services. These are designed to provide extra support and recognition for participants in any of our courses. Options include a comprehensive platform orientation session, ongoing dedicated learner support for troubleshooting, and the issuance of official, verifiable certificates of completion.', 30000.00, 15000.00, 75000.00, 'session', 'Tiered pricing for optional add-ons: Orientation Session (~15,000 RWF), Digital Certificate (~30,000 RWF), Comprehensive Support Package (~75,000 RWF)', '1-hour', 1, '[\"Live platform orientation and navigation session\",\"Dedicated learner support for technical and course-related queries\",\"Issuance of official, verifiable digital certificates\",\"Optional printed and mailed physical certificates\",\"Flexible services that can be added to any course\"]', 'Must be enrolled in one of our E-Learning courses', 'online', 1, '2025-10-22 10:23:14', '2025-10-22 10:23:14'),
(33, 8, 'Specialized Products & Digital Media', 'High-quality branded stationery including notebooks, academic planners, and pens.', 'GIRA Stationery & Academic Products', 'Elevate your academic and professional toolkit with our GIRA-branded stationery. Our range includes durable notebooks, detailed academic planners, and premium pens, designed to support organization and productivity. Available for both retail and bulk orders.', 8000.00, 4000.00, 15000.00, 'hour', 'etail pricing varies by product. Bulk order discounts apply for quantities above 50 units.', 'N/A (Product-based)', 1, '[\"Custom-branded notebooks and academic planners\",\"Premium quality pens and writing tools\",\"Retail purchases for individual customers\",\"Significant discounts for bulk and corporate orders\",\"Products designed to enhance productivity and organization\"]', 'N/A for retail. Bulk orders require a minimum quantity.', 'in-person', 1, '2025-10-22 10:32:52', '2025-10-22 10:32:52'),
(34, 8, 'Specialized Products & Digital Media', 'Flexible, intensive hourly or project-based coaching for academic writing and thesis preparation.', 'Academized Coaching & Thesis Prep', 'Get personalized, one-on-one support for your most challenging academic projects. This service offers flexible coaching packages, from hourly sessions to address specific problems to comprehensive project-based support for your entire thesis or dissertation, tailored to your pace and intensity needs.', 80000.00, 30000.00, 200000.00, 'project', 'Flexibly priced based on the intensity and scope of support required (e.g., hourly help vs. full thesis coaching).', 'Varies by project scope', 1, '[\"One-on-one academic coaching and mentoring\",\"Thesis and dissertation proposal development\",\"Research methodology guidance\",\"Flexible hourly or full-project pricing\",\"Intensive support for tight deadlines\"]', 'Student must provide their project guidelines and current progress.', 'online', 1, '2025-10-22 10:34:59', '2025-10-22 10:34:59'),
(35, 8, 'Specialized Products & Digital Media', 'End-to-end digital presence management, from website design to social media content.', 'Web & Social Media Management', 'We build and maintain your digital footprint. Our services include professional website design and development, plus ongoing social media management—including content creation, posting, and community engagement—through flexible monthly retainers or one-time project fees.', 100000.00, 45000.00, 210000.00, 'project', 'Social media management starts at lower monthly retainers. Website design is a higher one-time project fee.', '2-4 weeks', 1, '[\"Professional website design and development\",\"Social media content creation and scheduling\",\"Monthly analytics and performance reports\",\"Community engagement and management\",\"Available as monthly retainers or project-based fees\"]', 'Client must provide brand guidelines, key messages, and content access.', 'online', 1, '2025-10-22 10:37:00', '2025-10-22 10:37:00'),
(36, 8, 'Specialized Products & Digital Media', ' In-depth policy briefs, economic reports, and market analysis for informed decision-making.', 'Strategic & Policy Studies', 'We deliver high-quality, evidence-based research products to guide strategy and policy. Our experts produce comprehensive policy briefs, detailed economic reports, and rigorous market analyses that provide clear insights and actionable recommendations for public and private sector clients.', 350000.00, 200000.00, 550000.00, 'project', ' Pricing is tiered based on the depth of research, length of the report, and urgency.', '3-8 weeks', 1, '[\"In-depth policy briefs and reform recommendations\",\"Economic and market analysis reports\",\"Data-driven insights and forecasting\",\"Executive summaries and presentation of findings\",\"High-quality, publishable-grade research\"]', 'Client must define the research scope, key questions, and target audience.', 'online', 1, '2025-10-22 10:39:49', '2025-10-22 10:39:49'),
(37, 8, 'Specialized Products & Digital Media', 'Professional facilitation and end-to-end management for panels, workshops, and conferences.', 'Event Facilitation & Workshop Management', 'Ensure your event\'s success with our professional facilitation and management services. We handle everything from agenda design and participant engagement during panels and workshops to overall conference coordination, including all necessary preparation and post-event reporting.', 600000.00, 400000.00, 850000.00, 'session', ' Price is per day/session and includes preparation and delivery. Complex multi-day events are priced at the higher end.', '1 day to 1 week', 1, '[\"Professional event facilitation and moderation\",\"Workshop and conference agenda design\",\"Participant engagement and activity management\",\"Full logistical and administrative preparation\",\"Post-event summary and reporting\"]', 'Client must provide event objectives, theme, and target audience.', 'hybrid', 1, '2025-10-22 10:41:43', '2025-10-22 10:41:43'),
(38, 1, 'Academic & Professional Writing Support', 'Comprehensive academic writing support for developing high-quality research proposals, theses, and dissertations from undergraduate to doctoral levels.', 'Thesis, Dissertation & Proposal Writing', 'We provide end-to-end assistance in the development of your academic research projects. Our service ensures your work meets rigorous academic standards and ethical guidelines. We help with topic refinement, structuring, literature review, methodology, data analysis presentation, and final polishing, tailored to the specific requirements of your institution and study level.', 150000.00, 50000.00, 1000000.00, 'project', 'Final price is quoted after assessing the document length, academic level, complexity, and deadline.', '2-8 weeks', 1, '[\"Custom writing for Undergraduate, Master\'s, and Doctoral levels\",\"Full proposal development from introduction to methodology\",\"In-depth chapter-wise development (Introduction, Lit Review, Methodology, etc.)\",\"Adherence to academic formatting styles (APA, Harvard, MLA, Chicago)\",\"Strict confidentiality and plagiarism-free guarantee\"]', 'Student must provide university guidelines, any existing drafts, research data, and clear communication regarding expectations.', 'online', 1, '2025-10-26 05:56:30', '2025-10-26 05:56:30'),
(39, 1, 'Academic & Professional Writing', 'Personalized one-on-one guidance to refine your research concepts, improve writing quality, and prepare successfully for your academic defense.', 'Academic Mentorship & Coaching', 'Our expert mentors provide tailored coaching at every stage of your academic journey. This includes:\r\n\r\nUndergraduate Mentorship: Support with topic selection, writing structure, and revision feedback.\r\n\r\nMaster’s Mentorship: Detailed coaching on methodology, data interpretation, and argument strengthening.\r\n\r\nDoctoral Mentorship: Intensive support with dissertation conceptualization, advanced analysis, and publication strategy.', 75000.00, 25000.00, 300000.00, 'hour', 'Can be purchased as a single session or a discounted multi-session package.', '1-2 hours', 1, '[\"Personalized one-on-one sessions\",\"Feedback on research concepts and drafts\",\"Defense preparation and mock presentations\",\"Methodology and data analysis guidance\"]', 'Client must provide current drafts, research materials, and specific areas where support is needed.', 'online', 1, '2025-10-26 05:59:19', '2025-10-26 05:59:19'),
(41, 3, 'Consulting & Strategic Advisory', 'Expert evaluation of existing policies, identification of gaps, and development of actionable reform recommendations.', 'Policy Analysis & Reform', 'We conduct thorough policy reviews to assess effectiveness and alignment with goals. We deliver clear analysis, identify gaps, and provide concrete, evidence-based recommendations for reform tailored to public and private sector clients.', 500000.00, 400000.00, 600000.00, 'project', 'Price is tailored for public & private sectors based on the policy\'s scope.', '2-4 weeks', 1, '[\"Gap analysis\",\"Stakeholder impact assessment\",\"Policy brief drafting\",\"Reform implementation roadmap.\"]', 'Client must provide the policy documents for review and specify key objectives.', 'online', 1, '2025-10-27 17:21:53', '2025-10-27 17:21:53'),
(42, 3, 'Consulting & Strategic Advisory', 'End-to-end support in crafting compelling grant proposals and building strong donor relationships to secure funding.', 'Grant Proposal & Donor Engagement', 'We manage the entire grant application process, from identifying funding opportunities and writing persuasive narratives to developing budgets and engagement strategies to build lasting relationships with donors.', 475000.00, 350000.00, 600000.00, 'project', 'Focus on maximizing funding success. Price varies with proposal complexity.', '2-6 weeks', 1, '[\"Donor mapping\",\"Proposal writing & editing\",\"Budget development\",\"Application submission support.\"]', 'Client must provide organizational information, project concept, and any previous proposals.', 'online', 1, '2025-10-27 17:24:27', '2025-10-27 17:24:27'),
(43, 3, 'Consulting & Strategic Advisory', 'Expert guidance in designing Corporate Social Responsibility initiatives and structuring Public-Private Partnerships.', 'CSR & PPP Advisory', 'We help businesses and government bodies design impactful CSR programs and navigate the complexities of PPPs. Our advisory ensures strategic alignment, risk mitigation, and measurable social impact.', 750000.00, 600000.00, 900000.00, 'project', 'Consultancy pricing for complex, multi-stakeholder partnerships.', '4-8 weeks', 1, '[\"CSR program design\",\"PPP feasibility studies\",\"Partnership structuring\",\"Impact measurement framework.\"]', 'Client to outline partnership or CSR goals and any existing agreements.', 'online', 1, '2025-10-27 17:27:42', '2025-10-27 17:27:42'),
(44, 3, 'Consulting & Strategic Advisory', 'In-depth assessment of organizational health using tools like SWOT and PESTLE to identify strengths and areas for improvement.', 'Organizational Diagnostics', ' We conduct a comprehensive analysis of your organization\'s internal capabilities and external environment. The deliverable is a clear diagnostic report with prioritized recommendations to enhance performance and efficiency.', 550000.00, 400000.00, 700000.00, 'project', 'Price is scaled based on the size of the organization.', '2-3 weeks', 1, '[\"SWOT & PESTLE analysis\",\"Staff interviews & surveys\",\"Capability maturity assessment\",\"Strategic recommendations report.\"]', 'Access to key staff and organizational data for the assessment period.', 'online', 1, '2025-10-27 17:30:06', '2025-10-27 17:30:06'),
(45, 3, 'Consulting & Strategic Advisory', 'Development and support of implementation strategies to guide your organization through structural or cultural change.\r\n\r\n', 'Change Management Consulting', 'We help organizations manage transitions smoothly, minimizing disruption and maximizing employee buy-in. We develop tailored change management plans, communication strategies, and training to ensure successful adoption.', 650000.00, 500000.00, 800000.00, 'project', 'Focused on ensuring smooth adoption and long-term success.Focused on ensuring smooth adoption and long-term success.', '3-6 weeks', 1, '[\"Change impact assessment\",\"Communication & training plan development\",\"Resistance management strategy\",\"Progress monitoring.\"]', 'Client to share the nature of the change and the key stakeholders involved.', 'hybrid', 1, '2025-10-27 17:32:08', '2025-10-27 17:32:08'),
(46, 3, 'Consulting & Strategic Advisory', 'Data-driven insights into your market, customers, and competitors to identify opportunities and inform strategy.', 'Market Research & Competitor Analysis', 'We gather and analyze quantitative and qualitative data to provide a clear picture of the competitive landscape, customer preferences, and market trends, empowering you to make informed strategic decisions.', 500000.00, 350000.00, 650000.00, 'project', 'Final cost depends on the depth of research and data collection required.', '3-5 weeks', 1, '[\"Competitor profiling\",\"Customer segmentation\",\"Market sizing & trend analysis\",\"Strategic opportunity report.\"]', 'Clear definition of the target market and key competitors to be analyzed.', 'online', 1, '2025-10-27 17:33:56', '2025-10-27 17:33:56'),
(47, 3, 'Consulting & Strategic Advisory', 'Detailed analysis of business ideas or investment opportunities to determine viability and potential return on investment.', 'Feasibility & Investment Studies', 'We conduct thorough feasibility studies that assess market demand, technical requirements, financial projections, and potential risks. The final report provides a clear \"go/no-go\" recommendation supported by data.', 800000.00, 600000.00, 1000000.00, 'project', 'Comprehensive pricing for studies that support critical investment decisions.', '4-6 weeks', 1, '[\"Market feasibility analysis\",\"Technical & operational assessment\",\"Financial modeling & ROI calculation\",\"Risk analysis.\"]', 'Detailed concept note or business idea from the client.', 'online', 1, '2025-10-27 17:36:51', '2025-10-27 17:36:51'),
(48, 3, 'Consulting & Strategic Advisory', 'Development of tailored plans to map, consult, and communicate with stakeholders for project success.', 'Stakeholder Engagement Strategies', 'We create comprehensive stakeholder engagement plans that identify key groups, define communication channels, and outline consultation activities to build trust, ensure buy-in, and foster collaboration throughout your project\'s lifecycle.', 75000.00, 350000.00, 600000.00, 'project', 'Essential for promoting buy-in and minimizing project risks.', '2-4 weeks', 1, '[\"Stakeholder mapping & analysis\",\"Consultation plan development\",\"Communication materials design\",\"Feedback integration mechanism.\"]', 'Client to provide project details and any known stakeholder groups.', 'online', 1, '2025-10-27 17:40:56', '2025-10-27 17:40:56'),
(49, 3, 'Consulting & Strategic Advisory', 'Systematic identification of operational and strategic risks, with the development of plans to manage and mitigate them.', 'Risk Assessment & Mitigation', 'We help organizations proactively identify potential risks, assess their impact and likelihood, and develop practical mitigation and contingency plans. This service ensures that your organization is prepared and can make risk-informed decisions.', 575000.00, 400000.00, 750000.00, 'project', 'Pricing reflects the critical nature of safeguarding organizational objectives.', '2-4 weeks', 1, '[\"Risk identification workshops\",\"Risk matrix development\",\"Mitigation & contingency planning\",\"Monitoring framework setup.\"]', 'Access to project plans or organizational strategies for review.', 'online', 1, '2025-10-27 17:43:14', '2025-10-27 17:43:14'),
(52, 6, 'Capacity Building & Professional Training', 'Tailored workshops designed to build technical capacities in specialized sectors like Education, Health, and Agriculture.', 'Sector-Specific Training', 'We develop and deliver customized training programs that address the unique challenges and opportunities within your specific sector. Our experts create relevant content and case studies to ensure maximum applicability and impact for participants in fields such as education administration, public health, and agricultural development.', 600000.00, 550000.00, 650000.00, 'session', 'Fully customizable per client needs. A development fee may apply for highly specialized content.', '1-3 Days', 1, '[\"Deeply customized curriculum\",\"Sector-specific case studies\",\"Expert facilitators from the field\",\"Practical action planning.\"]', 'Client must provide details on the target sector, participant roles, and key learning objectives.', 'hybrid', 1, '2025-10-27 18:40:31', '2025-10-27 18:40:31'),
(53, 6, 'Capacity Building & Professional Training', 'Coaching to enhance communication, confidence, and leadership presence in professional environments.', ' Public Speaking & Leadership Development', 'This program focuses on the soft skills essential for effective leadership. Through personalized coaching and small-group workshops, participants learn to articulate ideas with clarity, lead meetings with confidence, and present themselves as compelling leaders.', 425000.00, 350000.00, 500000.00, 'session', 'Optimized for small group or individual coaching for maximum impact.', '3-4 Hours (per session)', 1, '[\"Individualized feedback\",\"Video-recorded practice sessions\",\"Techniques for managing anxiety\",\"Executive presence development.\"]', 'Participants should be prepared to engage in interactive speaking exercises.', 'hybrid', 1, '2025-10-27 18:42:30', '2025-10-27 18:42:30'),
(54, 6, 'Capacity Building & Professional Training', 'Engaging workshops designed to improve organizational cohesion, communication, and team performance.', 'Team-Building Workshops', 'We facilitate dynamic, activity-based workshops that break down silos and build trust within teams. Our exercises are designed to improve collaboration, problem-solving, and communication, leading to a more cohesive and high-performing unit, with a follow-up report to sustain gains.', 500000.00, 400000.00, 600000.00, 'session', 'Price includes all materials for engaging exercises & a follow-up report.', '1 Day', 1, '[\"Engaging collaborative exercises\",\"Communication skill drills\",\"Debrief and reflection sessions\",\"Post-workshop performance follow-up.\"]', 'A venue suitable for group activities (indoor/outdoor).', 'in-person', 1, '2025-10-27 18:49:53', '2025-10-27 18:49:53'),
(55, 6, 'Capacity Building & Professional Training', 'Empowering teams to adapt to new technologies, processes, and practices effectively.', 'Change & Innovation Training', 'This training provides the mindset and tools needed to thrive in a changing environment. We focus on building resilience, fostering a culture of innovation, and providing practical frameworks for managing and adopting new technologies and practices within an organization.', 600000.00, 500000.00, 700000.00, 'session', 'Focused on building strategic capacity for long-term adaptability.', '1-2 Days', 1, '[\"Change management frameworks\",\"Innovation mindset cultivation\",\"Technology adoption strategies\",\"Resilience building exercises.\"]', 'None.', 'hybrid', 1, '2025-10-27 18:51:29', '2025-10-27 18:51:29');
INSERT INTO `services` (`id`, `category_id`, `name`, `description`, `subservice_name`, `detailed_description`, `base_price`, `price_range_min`, `price_range_max`, `pricing_unit`, `pricing_notes`, `duration`, `is_active`, `features`, `requirements`, `delivery_method`, `created_by`, `created_at`, `updated_at`) VALUES
(56, 6, 'Capacity Building & Professional Training', 'Practical training in problem-solving, de-escalation, and reaching mutually beneficial agreements.', 'Conflict Management & Negotiation', 'This workshop equips participants with the skills to handle workplace conflict constructively and to negotiate effectively. Through role-playing and simulations, attendees learn to identify conflict sources, communicate under pressure, and achieve win-win outcomes.', 475000.00, 400000.00, 550000.00, 'session', 'Highly suitable for organizations and teams facing internal or external', '1 Day', 1, '[\"Role-playing real-world scenarios\",\"De-escalation techniques\",\"Interest-based negotiation models\",\"Communication skills refinement.\"]', 'None.', 'in-person', 1, '2025-10-27 18:53:15', '2025-10-27 18:53:15'),
(57, 6, 'Capacity Building & Professional Training', 'Intensive training on project management methodologies, tools, and PMP certification preparation.', 'Project Management Professional Training', 'A comprehensive course covering the entire project lifecycle, from initiation and planning to execution, monitoring, and closure. This training is ideal for those seeking to solidify their project management skills or prepare for the Project Management Professional (PMP) certification exam, featuring practical exercises and exam-taking strategies.', 650000.00, 550000.00, 750000.00, 'session', 'Includes all practical exercises and training materials. Exam fee is separate.', '3-5 Days', 1, '[\"PMP exam preparation\",\"Agile & Waterfall methodology overview\",\"Practical tool training (e.g., MS Project, Asana)\",\"Case studies and practice exams.\"]', 'Participants should have some prior project experience.', 'hybrid', 1, '2025-10-27 18:55:09', '2025-10-27 18:55:09'),
(58, 6, 'Capacity Building & Professional Training', 'Individualized development plans and one-on-one guidance for long-term professional growth.', 'Coaching & Mentoring Programs', 'We pair professionals with experienced coaches to work on personalized development goals. This sustained, one-on-one engagement focuses on unlocking potential, overcoming specific challenges, and achieving long-term career objectives through actionable plans and accountable support.', 350000.00, 250000.00, 450000.00, 'session', 'Typically sold in packages to support long-term skill building.', '1-2 Hours (per session)', 1, '[\"One-on-one coaching sessions\",\"Personalized development plan\",\"Progress tracking and accountability\",\"Career guidance and advice.\"]', 'Client commitment to the full program duration.', 'hybrid', 1, '2025-10-27 18:56:59', '2025-10-27 18:56:59'),
(59, 6, 'Capacity Building & Professional Training', 'Professional certificate programs to validate skills and add credential value for participants.', 'Certification Programs', 'We offer structured programs that culminate in a formal professional certification. These programs combine training, assessments, and practical projects to ensure competency, providing participants with a valuable credential that enhances their resumes and professional credibility.', 225000.00, 150000.00, 300000.00, 'session', 'Price adds significant credential value and is per participant upon successful completion.', '4-8 weeks', 1, '[\"Structured curriculum\",\"Final assessment or project\",\"Officially branded certificate\",\"Digital badging option.\"]', 'Participants must complete all modules and pass the final assessment.', 'hybrid', 1, '2025-10-27 18:59:11', '2025-10-27 18:59:11'),
(60, 2, 'Research, Data & Knowledge Services', 'Expert guidance in research design, methodology selection, and tool development for academic and professional studies.', 'Proposal & Methodology Coaching', 'We provide one-on-one coaching to help you design a robust research framework. Our service includes selecting appropriate quantitative, qualitative, or mixed methods, developing data collection tools, and ensuring your proposal meets all ethical compliance standards. We also integrate modern digital tools to streamline your research process.', 425000.00, 350000.00, 500000.00, 'project', 'Comprehensive pricing includes digital tool integration support.\r\n ', '2-4 weeks', 0, '{\"0\":\"Research question and objective refinement\",\"2\":\"Methodology selection and justification\",\"3\":\"Data collection tool (e.g., questionnaire, interview guide) development\",\"4\":\"Ethical compliance and IRB application support\",\"5\":\"Integration of digital research tools\"}', 'Client must provide a initial research idea or draft concept note.', 'hybrid', 1, '2025-10-28 08:15:13', '2025-10-29 16:52:17'),
(61, 2, 'Research, Data & Knowledge Services', 'Professional design of reliable and valid data collection instruments, from surveys to interview guides.', 'Survey Design & Questionnaire Development', 'We craft precise and effective data collection tools. Our process includes item development, scale selection, sequencing, pilot testing, and reliability checks to ensure your instrument collects the high-quality data you need, all while aligning with ethical standards.', 325000.00, 200000.00, 450000.00, 'session', 'Final cost depends on the length and complexity of the instrument.\r\n ', '1-3 weeks', 1, '[\"Question and scale development\",\"Logical flow and sequencing\",\"Pilot testing and cognitive interviews\",\"Reliability and validity checks.\"]', 'Client must provide the key constructs/variables to be measured.', 'online', 1, '2025-10-28 08:24:04', '2025-10-28 08:24:04'),
(62, 2, 'Research, Data & Knowledge Services', 'On-the-ground oversight and quality assurance to ensure the integrity of your data collection process', 'Field Data Supervision', 'We provide active supervision during data collection to maintain the highest standards. This includes spot-checking enumerators, verifying collected data, troubleshooting technical issues with digital tools, and ensuring protocols are followed to guarantee data integrity.', 275000.00, 150000.00, 400000.00, 'project', ' Essential for ensuring data integrity in large-scale or complex surveys.', 'Concurrent with data collection period', 1, '[\"Real-time field monitoring\",\"Data quality verification\",\"Enumerator performance feedback\",\"Issue resolution and reporting.\"]', 'Data collection must be planned and instruments finalized.', 'in-person', 1, '2025-10-28 08:35:13', '2025-10-28 08:35:13'),
(63, 2, 'Research, Data & Knowledge Services', 'Meticulous preparation of raw datasets for analysis, ensuring accuracy and consistency.', 'Data Cleaning & Coding', 'We take your raw, collected data and prepare it for analysis. This service includes checking for errors, handling missing data, recoding variables, and structuring the dataset for seamless import into statistical software, saving you time and ensuring the reliability of your results.', 225000.00, 100000.00, 350000.00, 'project', 'Pricing is based on the size and messiness of the raw dataset.\r\n', '1-2 weeks', 1, '[\"Data entry error checks\",\"Missing data analysis and handling\",\"Variable recoding and transformation\",\"Dataset structuring and labeling.\"]', 'Client must provide the raw data file (e.g., CSV, Excel, SPSS file).', 'online', 1, '2025-10-28 08:45:31', '2025-10-28 08:45:31'),
(64, 2, 'Research, Data & Knowledge Services', 'Applied research studies to evaluate and inform government and NGO policies and programs.', 'Policy & Program Research', 'We conduct evidence-based research to assess the need, implementation, and impact of public policies and development programs. Our findings provide actionable insights and tailored recommendations to enhance effectiveness and achieve strategic objectives.', 575000.00, 400000.00, 750000.00, 'course', 'Tailored to provide practical, evidence-based policy insights.', '4-10 weeks', 1, '[\"Program evaluation and impact assessment\",\"Stakeholder analysis\",\"Policy gap analysis\",\"Actionable recommendation report.\"]', 'Client to share the policy/program documents and key evaluation questions.\r\n\r\n', 'hybrid', 1, '2025-10-28 08:50:51', '2025-10-28 08:50:51'),
(65, 2, 'Research, Data & Knowledge Services', 'Designing and implementing systems to capture, store, and leverage organizational knowledge', 'Knowledge Management Systems', 'We help organizations stop losing valuable knowledge. We design and set up digital knowledge management systems that allow you to capture lessons learned, best practices, and critical data, making it easily accessible for analysis, learning, and strategic decision-making.', 750000.00, 500000.00, 1000000.00, 'project', 'Comprehensive pricing includes digital system integration and setup.\r\n', '4-12 weeks', 1, '[\"Knowledge audit and mapping\",\"Digital platform selection and setup\",\"Process design for knowledge capture\",\"Training and rollout support.\"]', 'Access to key organizational personnel and existing information repositories.', 'hybrid', 1, '2025-10-28 08:55:18', '2025-10-28 08:55:18'),
(66, 2, 'Research, Data & Knowledge Services', 'Customized workshops to build your team\'s capacity in research methods, tools, and data management.', 'Research Training Workshops', 'We equip your staff with the skills to conduct their own research. Our workshops are fully customizable, covering topics from basic research design and survey creation to advanced data analysis and ethical practices, using relevant software and tools.', 400000.00, 300000.00, 500000.00, 'session', 'Content is fully customized to participant needs and skill levels.\r\n', '1-5 Days', 1, '[\"Customized curriculum development\",\"Hands-on software practice\",\"Ethical research practice training\",\"Take-home toolkits and resources.\"]', 'A training venue and computers for participants if software training is included.', 'hybrid', 1, '2025-10-28 09:54:47', '2025-10-28 09:54:47'),
(67, 7, 'E-Learning & Online Short Courses', 'Flexible online modules focused on high-demand technical skills like data analysis, digital marketing, and coding.', 'Short Skill-Based Courses', ' Get job-ready quickly with our focused skill-based courses. These flexible, self-paced or instructor-led modules provide practical, hands-on training in high-demand fields, allowing learners to build specific competencies without a long-term commitment.', 185000.00, 120000.00, 250000.00, '', 'Pricing varies based on the technical complexity and duration of the course.\r\n', '2-4 Weeks', 1, '[\"Focused on practical\",\"job-ready skills\",\"Flexible self-paced or instructor-led options\",\"Hands-on projects and exercise\",\"sAccess to software and tools.\"]', 'Varies by course (e.g., basic computer skills for data analysis).', 'online', 1, '2025-10-28 19:13:14', '2025-10-28 19:13:14'),
(68, 7, 'E-Learning & Online Short Courses', 'Targeted preparation courses for national exams, GRE, GMAT, and SAT, offered in individualized or group sessions.', 'Exam Prep & Tutoring', 'Achieve your target score with our expert exam preparation. Our courses include comprehensive content review, test-taking strategies, and full-length practice exams. Available in group classes or personalized one-on-one tutoring sessions to fit your learning style.', 240000.00, 180000.00, 300000.00, 'course', 'Premium pricing for individualized tutoring sessions.', '4-8 Weeks', 1, '[\"Comprehensive test content review\",\"Practice tests and performance analytics\",\"Test-taking strategy sessions\",\"Individualized or small group formats.\"]', 'None', 'online', 1, '2025-10-28 19:14:52', '2025-10-28 19:14:52'),
(69, 7, 'E-Learning & Online Short Courses', 'Comprehensive courses in English, French, Kinyarwanda, and other languages, from beginner to advanced levels.', 'Language Learning Courses', 'Master a new language through our structured online program. Focusing on conversational fluency, grammar, reading, and writing, our courses are designed for all levels and are taught by experienced language instructors.', 215000.00, 150000.00, 280000.00, 'session', 'Price depends on the language and course level (Beginner, Intermediate, Advanced).', '6-10 Weeks', 1, '[\"Beginner to advanced level progression\",\"Focus on conversational fluency and grammar\",\"Interactive speaking and listening exercises\",\"Cultural context integration.\"]', 'None for beginner levels.', 'online', 1, '2025-10-28 19:17:35', '2025-10-28 19:17:35'),
(70, 7, 'E-Learning & Online Short Courses', 'Practical courses covering startup planning, financial management, and marketing for aspiring entrepreneurs.', 'Entrepreneurship & Business Skills', 'Turn your business idea into a reality. This course provides the essential toolkit for launching and managing a successful venture, covering ideation, business plan development, basic finance, and digital marketing strategies through practical exercises.', 260000.00, 200000.00, 320000.00, 'course', 'Includes practical digital content, templates, and exercises.', '5 Weeks', 1, '[\"Business model canvas development\",\"Startup financial planning basics\",\"Digital marketing strategy\",\"Practical business plan creation.\"]', 'An idea for a business or project is recommended.', 'online', 1, '2025-10-28 19:19:04', '2025-10-28 19:19:04'),
(71, 7, 'E-Learning & Online Short Courses', 'Premium, accredited programs offering digital certificates recognized in local and global markets.', 'Professional Certification Programs', 'Advance your career with our premium certification programs. These in-depth courses are often developed in partnership with industry bodies and include rigorous assessments, resulting in a professional certificate that adds significant credibility and value to your resume.', 25000.00, 250000.00, 400000.00, 'hour', 'Premium pricing for accredited, market-recognized courses.', ' 6-12 Weeks', 1, '[\"In-depth, accredited curriculum\",\"Rigorous final assessment\",\"Industry-recognized digital certificate\",\"Potential for continuing education units (CEUs).\"]', 'May have prerequisites based on the certification.', 'online', 1, '2025-10-28 19:20:49', '2025-10-28 19:20:49'),
(72, 7, 'E-Learning & Online Short Courses', '1-3 hour focused online sessions designed for quick, targeted skill acquisition.', 'Microlearning & Mini Modules', ' Learn a specific skill in a single sitting. Our microlearning modules are perfect for busy professionals who need to quickly upskill in a narrow area, such as using a specific Excel function, writing a business email, or understanding a new regulation.', 75000.00, 50000.00, 100000.00, 'course', 'Affordable, targeted pricing for quick knowledge boosts.', '1-3 Hours', 1, '[\"Highly focused\",\"single-topic sessions\",\"Bite-sized video content and quizzes\",\"Instant access and on-demand learning\",\"Digital badge of completion.\"]', 'E-Learning & Online Short Courses', 'online', 1, '2025-10-28 19:22:42', '2025-10-28 19:22:42'),
(73, 4, 'Legal & Corporate Compliance Advisory', 'Expert compliance checks and contract drafting guidance to strengthen your corporate governance and mitigate legal risk.', 'Corporate Governance & Contract Review', 'We provide a thorough review of your existing corporate governance structures and key contracts. Our service ensures compliance with local regulations, identifies potential risks, and offers clear, actionable guidance for drafting and improving agreements—all from a non-litigation, preventative advisory standpoint.', 575000.00, 400000.00, 750000.00, 'project', 'Project-based pricing focused on non-litigation advisory. Final cost depends on the number and complexity of documents.', '2-4 weeks', 1, '[\"Corporate charter and bylaw compliance review\",\"Contract drafting guidance and template provision\",\"Identification of potential legal and financial risks\",\"Recommendations for governance structure improvement\",\"Clear, actionable advisory report\"]', 'Client must provide all relevant corporate documents and contracts for review.', 'hybrid', 1, '2025-10-28 19:26:47', '2025-10-28 19:26:47'),
(74, 4, 'Legal & Corporate Compliance Advisory', 'Development of compliant HR policies and advisory on labor laws to protect your organization from disputes.', 'Labor & Employment Compliance', 'Ensure your workplace practices are fully aligned with Rwandan labor laws. We help you draft legally sound employment contracts, staff manuals, and HR policies, and provide advisory on employee relations to minimize the risk of litigation.', 425000.00, 300000.00, 550000.00, 'project', 'Proactive service designed to protect against costly litigation.\r\n\r\n', '2-4 weeks', 1, '[\"Employment contract and policy review; Staff manual development; Labor law compliance audit; Dispute resolution advisory.\"]', 'Client to provide existing HR documents (if any).', 'online', 1, '2025-10-28 19:32:10', '2025-10-28 19:32:10'),
(75, 4, 'Legal & Corporate Compliance Advisory', 'Protection for your innovations and brands through trademark, patent, and copyright support.', 'Intellectual Property & Copyright Advisory', 'Safeguard your most valuable assets. We guide businesses and innovators through the process of securing trademarks, patents, and copyrights, and provide advisory on licensing agreements to ensure your intellectual property is protected and monetized effectively.', 550000.00, 400000.00, 700000.00, 'project', 'Tailored advisory for innovators, creators, and businesses.', '4-10 weeks', 1, '[\"Trademark and patent search and filing guidance\",\"Copyright registration support\",\"Licensing agreement advisory\",\"IP portfolio strategy.\"]', 'Client must provide details of the intellectual property (e.g., brand name, invention, creative work).', 'hybrid', 1, '2025-10-28 19:33:54', '2025-10-28 19:33:54'),
(76, 4, 'Legal & Corporate Compliance Advisory', 'Legal guidance for company registration, shareholding structure, and initial governance setup.', 'Corporate Structuring & Incorporation', 'Launch your business on a solid legal foundation. We provide comprehensive support for registering your company with the Rwanda Development Board (RDB), advising on optimal shareholding structures, and establishing sound initial governance frameworks tailored for SMEs and startups.', 475000.00, 350000.00, 600000.00, 'project', 'Customized legal packages for SMEs and startups.', '3-6 weeks', 1, '[\"Business registration support\",\"Shareholding agreement guidance\",\"Initial governance framework setup\",\"Post-incorporation compliance briefing.\"]', 'Client must provide proposed company name, details of directors/shareholders, and business activity.', 'hybrid', 1, '2025-10-28 19:35:34', '2025-10-28 19:35:34'),
(77, 4, 'Legal & Corporate Compliance Advisory', 'Compliance audits and sector-specific assessments to identify and mitigate regulatory risks.', 'Regulatory Risk Assessment', 'Proactively manage your regulatory exposure. We conduct in-depth audits of your operations against sector-specific laws and regulations, identifying gaps and providing a prioritized plan for mitigation to prevent fines, sanctions, or operational disruptions.', 575000.00, 400000.00, 750000.00, 'session', 'Provides crucial sector-specific guidance for high-risk industries.', '3-5 weeks', 1, '[\"Comprehensive compliance audit\",\"Sector-specific regulatory gap analysis\",\"Risk mitigation action plan\",\"Follow-up review support.\"]', 'Access to organizational operations and compliance documents.', 'hybrid', 1, '2025-10-28 19:37:29', '2025-10-28 19:37:29'),
(78, 4, 'Legal & Corporate Compliance Advisory', 'Expert drafting, review, and advisory support during contract negotiations to ensure your interests are protected.', 'Contract Negotiation Support', 'Before you sign on the dotted line, let us ensure the terms are fair and legally sound. We provide critical support by drafting, reviewing, and advising on key contracts, helping you negotiate favorable terms and avoid potential pitfalls.', 375000.00, 250000.00, 500000.00, 'project', 'Essential for ensuring legal and financial protection in any agreement.', '1-3 weeks', 1, '[\"Pre-signing contract review\",\"Redlining and clause negotiation advisory\",\"Risk identification and explanation\",\"Final contract summary and explanation.\"]', 'Client must provide the draft contract and context of the agreement.\r\n\r\n', 'hybrid', 1, '2025-10-28 19:39:11', '2025-10-28 19:39:11'),
(79, 4, 'Legal & Corporate Compliance Advisory', 'Custom workshops on corporate governance, compliance, and regulatory frameworks for your team.', 'Policy & Legal Training', 'Build your organization\'s internal capacity with our specialized training. We deliver engaging workshops tailored to your industry, covering essential topics in corporate governance, regulatory compliance, and key laws affecting your business.', 400000.00, 300000.00, 500000.00, 'session', 'Builds long-term organizational capacity and compliance awareness.', ' 1-2 Days', 1, '[\"Customized training curriculum\",\"Interactive case studies and scenarios\",\"Key legal principle explanation\",\"Compliance best practices.\"]', 'A training venue and participant list.', 'hybrid', 1, '2025-10-28 19:40:58', '2025-10-28 19:40:58'),
(80, 4, 'Legal & Corporate Compliance Advisory', 'Non-representative analysis of potential legal disputes to help you anticipate and navigate challenges.', 'Litigation Risk Advisory', 'Facing a potential dispute? We provide strategic, non-representative advisory to assess your legal position, evaluate the strengths and weaknesses of your case, and outline potential strategies and outcomes. This service is for guidance only and does not include court representation.\r\n\r\n', 525000.00, 400000.00, 650000.00, 'project', 'Advisory-only service to help clients anticipate and prepare for legal challenges.', '2-3 weeks', 1, '[\"Case strength and weakness analysis; Outcome and risk probability assessment; Strategic options and next-step advisory; Settlement evaluation.\"]', 'Client must provide all facts and documents related to the potential dispute.', 'hybrid', 1, '2025-10-28 19:45:09', '2025-10-28 19:45:09'),
(81, 5, 'Monitoring, Evaluation, Accountability & Learning (MEAL)', 'Design and implementation of robust feedback and complaints mechanisms to enhance project transparency and stakeholder engagement.', 'Accountability Systems Setup', 'We build structured systems that allow beneficiaries and stakeholders to provide feedback and report complaints safely and effectively. This includes setting up communication channels, defining response protocols, and creating reporting tools, fostering greater transparency and trust in your projects.', 650000.00, 600000.00, 700000.00, 'session', 'Comprehensive pricing for end-to-end system design and implementation.', '3-5 weeks', 1, '{\"0\":\"Design of multiple feedback channels (hotline, SMS, in-person)\",\"2\":\"Development of standard operating procedures for handling complaints\",\"3\":\"Confidentiality and data protection safeguards\",\"4\":\"Stakeholder sensitization and communication plan\",\"5\":\"Reporting template for accountability data\"}', 'Client must provide project details and identify key stakeholder groups.', 'hybrid', 1, '2025-10-28 19:51:57', '2025-10-28 19:51:57'),
(82, 5, 'Monitoring, Evaluation, Accountability & Learning (MEAL)', 'Independent, objective evaluations and social research conducted by external experts to measure project impact.', 'Third-Party & Social Impact Evaluation', ' We provide rigorous, unbiased assessments of your project\'s outcomes and overall social impact. As an external body, we ensure objectivity and credibility, delivering findings that are essential for donor reporting, strategic decision-making, and public accountability.', 3000000.00, 2000000.00, 4000000.00, 'project', 'Premium pricing for external audit-level engagements requiring high objectivity.\r\n', '6-12 weeks', 1, '[\"dependent and objective analysis\",\"Mixed-methods approach (quantitative\\/qualitative)\",\"Social return on investment (SROI) assessment\",\"Comprehensive final evaluation report.\"]', 'Full access to project data, staff, and beneficiaries for the evaluation period.', 'hybrid', 1, '2025-10-28 19:54:19', '2025-10-28 19:54:19'),
(83, 5, 'Monitoring, Evaluation, Accountability & Learning (MEAL)', ' Creating SMART indicators and conducting initial baseline surveys to establish a starting point for measurement.', ' Indicator Development & Baseline Survey', 'We help you define what success looks like by developing clear, measurable indicators aligned with your project\'s goals. We then conduct a comprehensive baseline survey to measure the initial situation, providing a critical benchmark for tracking progress and impact throughout the project lifecycle.', 575000.00, 450000.00, 700000.00, 'project', 'Foundational service that supports all future data-driven decisions.\r\n', '4-6 weeks', 1, '[\"Development of SMART indicators\",\"Baseline survey design and implementation\",\"Data collection and analysis\",\"Baseline study report with targets.\"]', 'Client must provide the project proposal and logical framework.', 'hybrid', 1, '2025-10-28 19:55:50', '2025-10-28 19:55:50'),
(84, 5, 'Monitoring, Evaluation, Accountability & Learning (MEAL)', 'Development of interactive, user-friendly dashboards for real-time performance monitoring and data visualization.', 'Performance Dashboards', 'Transform your M&E data into actionable insights. We design and build custom digital dashboards that visualize key performance indicators (KPIs) in real-time, allowing managers to track progress, identify trends, and make informed decisions quickly.', 525000.00, 400000.00, 650000.00, 'project', 'Pricing depends on the complexity and number of data sources integrated.\r\n ', '3-5 weeks', 1, '[\"Interactive charts, graphs, and maps\",\"Real-time or frequent data updates\",\"User-friendly interface\",\"Customized to stakeholder needs.\"]', 'lient must have collected data and defined key performance indicators.', 'online', 1, '2025-10-28 19:58:04', '2025-10-28 19:58:04'),
(85, 5, 'Monitoring, Evaluation, Accountability & Learning (MEAL)', 'Practical, hands-on training for M&E teams and project staff on MEAL concepts, tools, and practices.', ' Capacity Building Workshops', 'Strengthen your internal capacity with our tailored training workshops. We equip your team with the practical skills needed to design MEAL systems, collect quality data, and use findings for management decisions, fostering a culture of evidence-based programming.', 475000.00, 350000.00, 600000.00, 'session', 'Focused on practical, hands-on skill transfer for immediate application.', '1-5 Days', 1, '[\"Results Framework and Theory of Change development\",\"Data collection tool design\",\"Data analysis and interpretation\",\"Use of findings for adaptive management.\"]', 'Monitoring, Evaluation, Accountability & Learning (MEAL)', 'hybrid', 1, '2025-10-28 19:59:57', '2025-10-28 19:59:57'),
(86, 5, 'Monitoring, Evaluation, Accountability & Learning (MEAL)', 'Verification and validation processes to ensure the reliability, accuracy, and consistency of collected M&E data.', 'Data Quality Assurance', 'We conduct rigorous data quality assessments (DQAs) to verify the integrity of your data. Our process includes spot-checking, data auditing, and validation to ensure that the information you base your decisions on is reliable and trustworthy.', 425000.00, 300000.00, 550000.00, 'project', 'Critical for ensuring the reliability of data used for reporting and decision-making.', '2-3 weeks', 1, '[\"Data quality audit framework; Field verification and spot-checks; Data consistency and completeness checks; Data quality assessment report.\"]', 'Access to raw datasets and data collection tools.', 'hybrid', 1, '2025-10-28 20:01:38', '2025-10-28 20:01:38'),
(87, 5, 'Monitoring, Evaluation, Accountability & Learning (MEAL)', 'Professional drafting of detailed, clear, and compelling M&E reports tailored for stakeholders and donors.\r\n\r\n', 'Evaluation Report Writing', 'We transform complex M&E data and findings into well-structured, narrative-driven reports. Our reports clearly communicate achievements, challenges, and lessons learned, meeting the specific formatting and content requirements of donors and senior management.', 375000.00, 250000.00, 500000.00, 'project', 'Price varies with the length, complexity, and required turnaround time of the report.', '2-4 weeks', 1, '[\"Synthesis of quantitative and qualitative findings\",\"Clear visualization of data\",\"Tailored recommendations section\",\"Editing and formatting to professional standards.\"]', 'Client must provide all raw data, findings, and initial analysis.', 'online', 1, '2025-10-28 20:03:25', '2025-10-28 20:03:25'),
(88, 5, 'Monitoring, Evaluation, Accountability & Learning (MEAL)', 'Facilitation of workshops, dissemination meetings, and webinars to share findings and promote adaptive management.', 'Knowledge Sharing & Learning Events', 'We design and facilitate engaging learning events that bring stakeholders together to reflect on M&E findings. These sessions translate data into actionable learning, fostering a culture of adaptation and continuous improvement within your organization and among partners.', 25000.00, 400000.00, 650000.00, 'session', 'Essential for promoting learning and adaptive management based on evidence.', '1-2 Days', 1, '[\"Event design and facilitation\",\"Presentation of key findings\",\"Participatory sense-making exercises\",\"Development of summary learning briefs.\"]', 'Key evaluation or monitoring findings to be shared.', 'hybrid', 1, '2025-10-28 20:05:10', '2025-10-28 20:05:10'),
(89, 8, 'Specialized Products & Digital Media', 'Professional logo creation and marketing material design to build a strong, cohesive brand identity.', 'Graphic Design & Branding', 'We craft visually compelling identities that make your organization stand out. Our services range from logo design and brand guideline development to the creation of full marketing kits—including business cards, brochures, social media graphics, and banners—ensuring a consistent and professional image across all touchpoints.', 190000.00, 80000.00, 300000.00, 'project', 'Project-based pricing for professional branding solutions. Cost varies by scope (e.g., logo-only vs. full brand kit).\r\n\r\n', '1-3 weeks', 1, '[\"Logo design and concept development\",\"Business card, letterhead, and brochure design\",\"Social media graphics and banner creation\",\"Basic brand style guide\",\"Source file delivery and format variations\"]', 'Client must provide company information, preferred styles, and any existing brand assets.', 'online', 1, '2025-10-28 20:12:45', '2025-10-28 20:12:45'),
(90, 8, 'Specialized Products & Digital Media', 'End-to-end video production for promotional content, training modules, and event documentation.', 'Video Production & Editing', 'We tell your story through high-quality video. Our service covers the entire production process, from scripting and filming to professional post-production editing, motion graphics, and color grading, delivering a polished final product for marketing, training, or archival purposes.', 275000.00, 150000.00, 400000.00, 'project', 'All-inclusive pricing covers filming and post-production. Varies by video length and complexity.\r\n', '2-5 weeks', 1, '[\"Scripting and storyboarding\",\"Professional filming\",\"Post-production editing and color correction\",\"Motion graphics and sound design.\"]', 'Client to provide core message, target audience, and any existing footage or branding materials.', 'hybrid', 1, '2025-10-28 20:14:50', '2025-10-28 20:14:50'),
(91, 8, 'Specialized Products & Digital Media', 'Creation of engaging and persuasive written content for websites, blogs, and marketing campaigns.', 'Content Writing & Copywriting', 'We craft words that connect and convert. Our writing services include SEO-optimized website copy, engaging blog articles, compelling social media posts, and professional marketing materials, all tailored to your brand voice and business objectives.', 125000.00, 50000.00, 200000.00, 'project', ' Pricing is per piece (e.g., one blog article) or per project (e.g., entire website copy). SEO optimization included.\r\n', '1-2 weeks', 1, '[\"Website and landing page copy; Blog articles and thought leadership pieces; Social media content; SEO keyword integration.\"]', ' Client must provide topic, target audience, and key messages.', 'online', 1, '2025-10-28 20:16:17', '2025-10-28 20:16:17'),
(92, 8, 'Specialized Products & Digital Media', 'Strategic management and execution of targeted ad campaigns on Facebook, Instagram, and LinkedIn.', 'Digital Advertising Campaigns', 'We drive growth through data-driven advertising. We handle everything from audience targeting and ad creative development to campaign management, A/B testing, and performance optimization, ensuring your budget delivers maximum reach and conversions.', 235000.00, 120000.00, 350000.00, 'project', 'Service fee for campaign management. Performance-based pricing models are available for qualified clients.\r\n', '1-4 weeks', 1, '[\"Campaign strategy and audience targeting\",\"Ad creative copy and design\",\"A\\/B testing and performance monitoring\",\"Detailed performance analytics report.\"]', 'Client must provide advertising budget (ad spend is separate from service fee).\r\n\r\n', 'online', 1, '2025-10-28 20:17:53', '2025-10-28 20:17:53'),
(93, 8, 'Specialized Products & Digital Media', 'Development of custom digital textbooks, training guides, and interactive learning manuals.', ' E-Book & Online Learning Materials', 'We transform your expertise into structured, engaging digital learning materials. This service includes content writing, instructional design, graphic layout, and formatting to create professional e-books, training manuals, or online course content for educational institutions and corporate training programs.\r\n\r\n', 175000.00, 100000.00, 250000.00, 'project', 'Ideal for schools, universities, and corporate training programs. Price scales with page count and complexity.', '3-6 weeks', 1, '[\"Instructional design and content structuring\",\"Professional writing and editing\",\"Graphic design and interactive layout\",\"Formatting for PDF or e-reader.\"]', 'Client must provide raw content, data, and learning objectives.', 'online', 1, '2025-10-28 20:21:57', '2025-10-28 20:21:57'),
(94, 8, 'Specialized Products & Digital Media', 'In-depth analysis and reporting on website and social media performance metrics.', 'Analytics & Performance Reporting', 'Make sense of your digital data. We set up tracking, analyze key metrics from your website and social media channels, and provide clear, actionable reports or live dashboards that show what’s working, what’s not, and how to improve your online presence.', 140000.00, 80000.00, 200000.00, 'project', 'Can be a one-time project or an ongoing service for monthly/quarterly reports.', '1-2 weeks', 1, '[\"Google Analytics \\/ social media insights setup\",\"Custom performance dashboard creation\",\"Monthly or one-time analysis reports\",\"Actionable recommendations for growth.\"]', 'Client must provide access to analytics accounts (e.g., Google Analytics, social media platforms).', 'online', 1, '2025-10-28 20:24:09', '2025-10-28 20:24:09');

-- --------------------------------------------------------

--
-- Table structure for table `service_categories`
--

CREATE TABLE `service_categories` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `display_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `service_categories`
--

INSERT INTO `service_categories` (`id`, `name`, `description`, `display_order`, `is_active`, `created_at`) VALUES
(1, 'Academic & Professional Writing', '', 1, 1, '2025-10-03 10:48:46'),
(2, 'Research, Data & Knowledge Services', NULL, 2, 1, '2025-10-03 10:48:46'),
(3, 'Consulting & Strategic Advisory', NULL, 3, 1, '2025-10-03 10:48:46'),
(4, 'Legal & Corporate Compliance Advisory', NULL, 4, 1, '2025-10-03 10:48:46'),
(5, 'Monitoring, Evaluation, Accountability & Learning (MEAL)', NULL, 5, 1, '2025-10-03 10:48:46'),
(6, 'Capacity Building & Professional Training', NULL, 6, 1, '2025-10-03 10:48:46'),
(7, 'E-Learning & Online Short Courses', NULL, 7, 1, '2025-10-03 10:48:46'),
(8, 'Specialized Products & Digital Media', NULL, 8, 1, '2025-10-03 10:48:46');

-- --------------------------------------------------------

--
-- Table structure for table `service_payments`
--

CREATE TABLE `service_payments` (
  `id` int(11) NOT NULL,
  `service_request_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `payment_reference` varchar(100) DEFAULT NULL,
  `payment_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('pending','completed','failed') DEFAULT 'completed'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `service_payments`
--

INSERT INTO `service_payments` (`id`, `service_request_id`, `user_id`, `amount`, `payment_method`, `payment_reference`, `payment_date`, `status`) VALUES
(1, 6, 2, 8000.00, 'momo', 'PAY_1762057960_6', '2025-11-02 04:32:40', 'completed'),
(2, 5, 2, 350000.00, 'momo', 'PAY_1762057981_5', '2025-11-02 04:33:01', 'completed');

-- --------------------------------------------------------

--
-- Table structure for table `service_requests`
--

CREATE TABLE `service_requests` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `service_id` int(11) DEFAULT NULL,
  `course_id` int(11) DEFAULT NULL,
  `request_type` enum('service','course','consultation') DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `requirements` text DEFAULT NULL,
  `urgency` enum('low','medium','high','urgent') DEFAULT NULL,
  `budget_range` varchar(100) DEFAULT NULL,
  `deadline` date DEFAULT NULL,
  `status` enum('pending','assigned','in_progress','completed','cancelled') DEFAULT 'pending',
  `admin_notes` text DEFAULT NULL,
  `assigned_to` int(11) DEFAULT NULL,
  `assigned_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `client_rating` int(11) DEFAULT NULL,
  `client_feedback` text DEFAULT NULL,
  `document_path` varchar(500) DEFAULT NULL,
  `document_name` varchar(255) DEFAULT NULL,
  `document_type` varchar(50) DEFAULT NULL,
  `document_uploaded_at` timestamp NULL DEFAULT NULL,
  `document_uploaded_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `payment_status` enum('pending','paid','failed') DEFAULT 'pending',
  `payment_date` timestamp NULL DEFAULT NULL,
  `base_price` decimal(10,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `service_requests`
--

INSERT INTO `service_requests` (`id`, `user_id`, `service_id`, `course_id`, `request_type`, `title`, `description`, `requirements`, `urgency`, `budget_range`, `deadline`, `status`, `admin_notes`, `assigned_to`, `assigned_at`, `completed_at`, `client_rating`, `client_feedback`, `document_path`, `document_name`, `document_type`, `document_uploaded_at`, `document_uploaded_by`, `created_at`, `updated_at`, `payment_status`, `payment_date`, `base_price`) VALUES
(1, 2, 1, NULL, 'service', 'Request for Thesis/Dissertation Writing', 'r doctoral dissertation writing service provides end-to-end support for PhD candidates. We assist with dissertation conceptualization, literature review, metho', 'ertation writing service provides end-to-end support for PhD candidates. We assist with dissertation conceptualization, literatur', 'medium', '900000', '2025-10-08', 'in_progress', NULL, NULL, NULL, '2025-10-05 20:38:07', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2025-10-05 20:23:55', '2025-10-10 21:35:16', 'pending', NULL, 0.00),
(2, 2, 1, NULL, 'service', 'Request for Thesis/Dissertation Writing', 'Complete dissertation development including advanced theoretical frameworks, comprehensive data analysis, and rigorous academic rigor for PhD candidates.', 'Research topic, available data/literature, university guidelines, draft materials if available', 'medium', '850,000', NULL, 'in_progress', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2025-10-17 22:10:45', '2025-11-02 04:07:51', 'pending', NULL, 0.00),
(3, 2, 6, NULL, 'service', 'Request for Comprehensive Business Strategy', 'Development of comprehensive strategic plans for business growth and market entry', 'Business objectives, market information, resources', 'medium', '1,200,000', NULL, 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2025-10-17 22:13:20', '2025-10-17 22:13:20', 'pending', NULL, 0.00),
(4, 2, 8, NULL, 'service', 'Request for Professional Development Workshop', 'Interactive training sessions on leadership, management, negotiation, and project management', 'Training venue, participant list, specific needs', 'medium', '550,000', '2025-10-30', 'assigned', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2025-10-17 22:22:33', '2025-10-17 22:22:54', 'pending', NULL, 0.00),
(5, 2, 4, NULL, 'service', 'Request for Proposal Development Coaching', 'Expert guidance in research design, methodology selection, and ethical compliance', 'Research concept, objectives, available resources', 'medium', '350,000 - 500,000', '2025-11-27', 'assigned', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-02 03:59:13', '2025-11-02 04:33:01', 'paid', '2025-11-02 04:33:01', 0.00),
(6, 2, 33, NULL, 'service', 'Request for GIRA Stationery & Academic Products', 'High-quality branded stationery including notebooks, academic planners, and pens.', 'N/A for retail. Bulk orders require a minimum quantity.', 'low', '4,000 - 15,000', '2025-11-04', 'in_progress', NULL, NULL, NULL, '2025-11-02 04:29:26', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-02 04:08:49', '2025-11-02 04:33:37', 'paid', '2025-11-02 04:32:39', 0.00);

-- --------------------------------------------------------

--
-- Table structure for table `service_request_documents`
--

CREATE TABLE `service_request_documents` (
  `id` int(11) NOT NULL,
  `request_id` int(11) NOT NULL,
  `document_path` varchar(500) NOT NULL,
  `document_name` varchar(255) NOT NULL,
  `uploaded_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `service_resources`
--

CREATE TABLE `service_resources` (
  `id` int(11) NOT NULL,
  `service_request_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `file_path` varchar(500) DEFAULT NULL,
  `file_type` varchar(50) DEFAULT NULL,
  `shared_by` int(11) NOT NULL,
  `shared_by_role` enum('admin','student') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `service_resources`
--

INSERT INTO `service_resources` (`id`, `service_request_id`, `title`, `description`, `file_path`, `file_type`, `shared_by`, `shared_by_role`, `created_at`) VALUES
(1, 5, 'project', 'hdjksalsak', 'uploads/service_resources/service_resource_5_1762058874_6906e27a22a2a.pdf', 'pdf', 2, 'student', '2025-11-02 04:47:54');

-- --------------------------------------------------------

--
-- Table structure for table `shared_resources`
--

CREATE TABLE `shared_resources` (
  `id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `resource_type` enum('document','video','link') NOT NULL,
  `file_path` varchar(500) DEFAULT NULL,
  `file_name` varchar(255) DEFAULT NULL,
  `video_url` varchar(500) DEFAULT NULL,
  `external_link` varchar(500) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `shared_resources`
--

INSERT INTO `shared_resources` (`id`, `admin_id`, `student_id`, `title`, `description`, `resource_type`, `file_path`, `file_name`, `video_url`, `external_link`, `is_read`, `created_at`) VALUES
(8, 1, 19, 'asux', 'xcdkkldwed', '', '../uploads/shared/videos/1761692833_4174142-hd_1920_1080_30fps.mp4', '4174142-hd_1920_1080_30fps.mp4', NULL, NULL, 1, '2025-10-28 23:07:13');

-- --------------------------------------------------------

--
-- Table structure for table `team_members`
--

CREATE TABLE `team_members` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `position` varchar(255) NOT NULL,
  `bio` text DEFAULT NULL,
  `image_url` varchar(500) DEFAULT NULL,
  `linkedin_url` varchar(500) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `display_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_future` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `team_members`
--

INSERT INTO `team_members` (`id`, `name`, `position`, `bio`, `image_url`, `linkedin_url`, `email`, `phone`, `is_active`, `display_order`, `created_at`, `is_future`) VALUES
(1, 'Dr. TUYISENGE Theoneste', 'Founder & Managing Director', 'DRIRSM, LLM-IEBL, MIRD, MAME, BIP/R. Providing strategic leadership and guiding the vision of GIRA.', 'uploads/team/68eba56f36515.jpeg', '', 'director@gira.org', '+250 788663754', 1, 1, '2025-10-12 10:45:00', 0),
(2, 'Muhawenimana Vestine', 'Director of HR, Administration & Finance', 'B.A.Ed. Oversees organizational human resource management, financial administration, and operational systems to ensure smooth functioning and sustainable growth.', 'uploads/team/68eba398b35a6.jpeg', '', 'hr@gira.org', '+250 784450138', 1, 2, '2025-10-12 10:45:00', 0);

-- --------------------------------------------------------

--
-- Table structure for table `unit_sections`
--

CREATE TABLE `unit_sections` (
  `id` int(11) NOT NULL,
  `unit_id` int(11) NOT NULL,
  `section_type` enum('introduction','objectives','main_content','conclusion','summary','assignment','references') NOT NULL,
  `section_number` varchar(10) NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `content` longtext DEFAULT NULL,
  `display_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('student','admin','manager') DEFAULT 'student',
  `full_name` varchar(255) DEFAULT NULL,
  `first_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `user_type` enum('admin','staff','client','student') DEFAULT 'client',
  `is_approved` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `is_active` tinyint(1) DEFAULT 1,
  `email_verified` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `role`, `full_name`, `first_name`, `last_name`, `phone`, `bio`, `user_type`, `is_approved`, `created_at`, `updated_at`, `is_active`, `email_verified`) VALUES
(1, 'admin', 'admin@gira.com', '$2y$10$JBjwQplV1778oKa5346WKeSOh6W7yVKbF5vzqK9/ycYNtaNV5Duvm', 'admin', 'GIRA Administrator', 'System', 'Administrator', NULL, NULL, 'admin', 1, '2025-10-03 10:48:46', '2025-11-08 07:49:11', 1, 1),
(2, 'jeanaime', 'jeanaime@gmail.com', '$2y$10$NXhiC2rmmVukTWrdq7Mc0OA85hg3Tb0C6JlZcuJFmmGtHAFEG3Y1i', 'student', 'Aime BARIHUJE', 'Aime', 'BARIHUJE', '+250788712679', NULL, 'client', 1, '2025-10-03 11:51:19', '2025-10-12 12:41:50', 1, 0),
(3, 'aime', 'aimejean@gmail.com', '$2y$10$tDZP6MVIXm7UOBw9eOgNae.J/TtixUenVXhAsCv85/axGp6Nze3t2', 'student', 'Jean Aime', 'Jean', 'Aime', '0788712679', NULL, 'client', 1, '2025-10-12 09:23:30', '2025-10-12 12:41:50', 1, 0),
(5, '', 'dzkosxhz@testform.xyz', '$2y$12$Tk15Ff9ogrcPaFsbIz/EW.gcu71cQzHVSoCfP4Yg0gJu3pAuNyhWi', 'student', 'rtnjityiou', NULL, NULL, NULL, NULL, 'client', 0, '2025-10-26 21:32:52', '2025-10-26 21:32:52', 1, 0),
(19, 'student', '', '', 'student', 'Student', NULL, NULL, NULL, NULL, 'client', 0, '2025-10-28 22:23:34', '2025-10-28 22:23:34', 1, 0),
(22, 'jeanaime465', 'ericphotosynthesis@gmail.com', '$2y$10$B3cUzVG9DPQta5qOTu6T1uucZU.Oiksl7Ms0jdTYBmnCZqdGsAhwW', 'student', 'Jean Aime', NULL, NULL, NULL, NULL, 'client', 0, '2025-11-08 07:40:19', '2025-11-08 07:40:19', 1, 1),
(23, 'jeanaime787', 'baraime450@gmail.com', '$2y$10$5LQD7gFUo3V21dcTovEWeegpyIemZF2ySPiI7g6KObyAvzLXhkwW.', 'student', 'Jean aime', NULL, NULL, NULL, NULL, 'client', 0, '2025-11-08 08:09:13', '2025-11-08 08:13:14', 1, 1),
(25, 'jeanaime409', 'baraime@gmail.com', '$2y$10$1AaJlb/U0/dPP8B1wZbC7ODU6dRuoQMOelJAt2IpjLlqH3BB2hfuy', 'manager', 'Jean aime', NULL, NULL, NULL, NULL, 'client', 0, '2025-11-08 08:13:43', '2025-11-08 08:13:43', 1, 1);

-- --------------------------------------------------------

--
-- Table structure for table `user_progress`
--

CREATE TABLE `user_progress` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `lesson_id` int(11) NOT NULL,
  `completed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `progress_percentage` decimal(5,2) DEFAULT 0.00,
  `time_spent` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user_quiz_attempts`
--

CREATE TABLE `user_quiz_attempts` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `quiz_id` int(11) NOT NULL,
  `score` decimal(5,2) DEFAULT 0.00,
  `max_score` int(11) DEFAULT 0,
  `time_taken` int(11) DEFAULT 0,
  `attempt_number` int(11) DEFAULT 1,
  `passed` tinyint(1) DEFAULT 0,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user_section_progress`
--

CREATE TABLE `user_section_progress` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `section_id` int(11) NOT NULL,
  `section_type` enum('chapter','subheader') NOT NULL,
  `is_completed` tinyint(1) DEFAULT 0,
  `completed_at` timestamp NULL DEFAULT NULL,
  `time_spent` int(11) DEFAULT 0,
  `last_accessed` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_section_progress`
--

INSERT INTO `user_section_progress` (`id`, `user_id`, `course_id`, `section_id`, `section_type`, `is_completed`, `completed_at`, `time_spent`, `last_accessed`, `created_at`) VALUES
(1, 2, 5, 1, 'subheader', 1, '2025-10-19 06:57:28', 0, NULL, '2025-10-19 06:57:28'),
(2, 2, 5, 3, 'subheader', 1, '2025-10-29 17:32:38', 0, NULL, '2025-10-29 17:32:38'),
(3, 2, 5, 4, 'subheader', 1, '2025-10-29 17:32:46', 0, NULL, '2025-10-29 17:32:46');

-- --------------------------------------------------------

--
-- Table structure for table `zoom_classes`
--

CREATE TABLE `zoom_classes` (
  `id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `zoom_link` varchar(500) NOT NULL,
  `scheduled_datetime` datetime NOT NULL,
  `duration_minutes` int(11) DEFAULT 60,
  `is_active` tinyint(1) DEFAULT 1,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `zoom_classes`
--

INSERT INTO `zoom_classes` (`id`, `course_id`, `title`, `description`, `zoom_link`, `scheduled_datetime`, `duration_minutes`, `is_active`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 5, 'course', 'more for live', 'https://meet.google.com/hmp-gtgu-pfh', '2025-11-14 15:45:00', 60, 1, 1, '2025-11-01 11:41:31', '2025-11-01 11:41:31');

-- --------------------------------------------------------

--
-- Table structure for table `zoom_class_students`
--

CREATE TABLE `zoom_class_students` (
  `id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `zoom_class_students`
--

INSERT INTO `zoom_class_students` (`id`, `class_id`, `student_id`, `created_at`) VALUES
(2, 1, 2, '2025-11-01 11:45:32');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `advertisement_banners`
--
ALTER TABLE `advertisement_banners`
  ADD PRIMARY KEY (`id`),
  ADD KEY `is_active` (`is_active`),
  ADD KEY `display_order` (`display_order`);

--
-- Indexes for table `aws_processing_log`
--
ALTER TABLE `aws_processing_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `course_id` (`course_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `certificates`
--
ALTER TABLE `certificates`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `certificate_number` (`certificate_number`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `course_id` (`course_id`);

--
-- Indexes for table `chapters`
--
ALTER TABLE `chapters`
  ADD PRIMARY KEY (`id`),
  ADD KEY `course_id` (`course_id`);

--
-- Indexes for table `chat_conversations`
--
ALTER TABLE `chat_conversations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_conversation` (`student_id`,`admin_id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `admin_id` (`admin_id`);

--
-- Indexes for table `chat_messages`
--
ALTER TABLE `chat_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sender_id` (`sender_id`),
  ADD KEY `receiver_id` (`receiver_id`),
  ADD KEY `created_at` (`created_at`);

--
-- Indexes for table `courses`
--
ALTER TABLE `courses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `service_id` (`service_id`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `idx_course_title` (`title`);

--
-- Indexes for table `course_chapters`
--
ALTER TABLE `course_chapters`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_course_chapter` (`course_id`,`chapter_number`);

--
-- Indexes for table `course_headers`
--
ALTER TABLE `course_headers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `course_id` (`course_id`);

--
-- Indexes for table `course_lessons`
--
ALTER TABLE `course_lessons`
  ADD PRIMARY KEY (`id`),
  ADD KEY `chapter_id` (`chapter_id`);

--
-- Indexes for table `course_modules`
--
ALTER TABLE `course_modules`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_course_module` (`course_id`,`module_number`);

--
-- Indexes for table `course_subheaders`
--
ALTER TABLE `course_subheaders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_chapter_subheader` (`chapter_id`,`subheader_number`),
  ADD KEY `course_id` (`course_id`);

--
-- Indexes for table `course_units`
--
ALTER TABLE `course_units`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_chapter_unit` (`chapter_id`,`unit_number`),
  ADD KEY `chapter_id` (`chapter_id`);

--
-- Indexes for table `enrollments`
--
ALTER TABLE `enrollments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `course_id` (`course_id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `file_processing_log`
--
ALTER TABLE `file_processing_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `course_id` (`course_id`);

--
-- Indexes for table `hero_videos`
--
ALTER TABLE `hero_videos`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `lessons`
--
ALTER TABLE `lessons`
  ADD PRIMARY KEY (`id`),
  ADD KEY `chapter_id` (`chapter_id`);

--
-- Indexes for table `managers`
--
ALTER TABLE `managers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_type` (`type`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `invoice_number` (`invoice_number`),
  ADD KEY `service_id` (`service_id`),
  ADD KEY `idx_invoice_number` (`invoice_number`),
  ADD KEY `idx_order_status` (`order_status`),
  ADD KEY `idx_payment_status` (`payment_status`),
  ADD KEY `idx_orders_user` (`user_id`),
  ADD KEY `idx_orders_course` (`course_id`);

--
-- Indexes for table `order_audit_log`
--
ALTER TABLE `order_audit_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `admin_id` (`admin_id`);

--
-- Indexes for table `order_documents`
--
ALTER TABLE `order_documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `uploaded_by` (`uploaded_by`);

--
-- Indexes for table `payment_methods`
--
ALTER TABLE `payment_methods`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `publications`
--
ALTER TABLE `publications`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `publication_images`
--
ALTER TABLE `publication_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `publication_id` (`publication_id`);

--
-- Indexes for table `quizzes`
--
ALTER TABLE `quizzes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `lesson_id` (`lesson_id`);

--
-- Indexes for table `quiz_answers`
--
ALTER TABLE `quiz_answers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `question_id` (`question_id`);

--
-- Indexes for table `quiz_questions`
--
ALTER TABLE `quiz_questions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `quiz_id` (`quiz_id`);

--
-- Indexes for table `request_timeline`
--
ALTER TABLE `request_timeline`
  ADD PRIMARY KEY (`id`),
  ADD KEY `request_id` (`request_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `services`
--
ALTER TABLE `services`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `service_categories`
--
ALTER TABLE `service_categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `service_payments`
--
ALTER TABLE `service_payments`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `service_requests`
--
ALTER TABLE `service_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `service_id` (`service_id`),
  ADD KEY `course_id` (`course_id`),
  ADD KEY `assigned_to` (`assigned_to`);

--
-- Indexes for table `service_request_documents`
--
ALTER TABLE `service_request_documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `request_id` (`request_id`),
  ADD KEY `uploaded_by` (`uploaded_by`);

--
-- Indexes for table `service_resources`
--
ALTER TABLE `service_resources`
  ADD PRIMARY KEY (`id`),
  ADD KEY `service_request_id` (`service_request_id`),
  ADD KEY `shared_by` (`shared_by`);

--
-- Indexes for table `shared_resources`
--
ALTER TABLE `shared_resources`
  ADD PRIMARY KEY (`id`),
  ADD KEY `admin_id` (`admin_id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `team_members`
--
ALTER TABLE `team_members`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `unit_sections`
--
ALTER TABLE `unit_sections`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_unit_section` (`unit_id`,`section_type`),
  ADD KEY `unit_id` (`unit_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_user_email` (`email`);

--
-- Indexes for table `user_progress`
--
ALTER TABLE `user_progress`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_lesson` (`user_id`,`lesson_id`),
  ADD KEY `course_id` (`course_id`),
  ADD KEY `lesson_id` (`lesson_id`);

--
-- Indexes for table `user_quiz_attempts`
--
ALTER TABLE `user_quiz_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `quiz_id` (`quiz_id`);

--
-- Indexes for table `user_section_progress`
--
ALTER TABLE `user_section_progress`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_section` (`user_id`,`section_id`,`section_type`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `course_id` (`course_id`),
  ADD KEY `section_id` (`section_id`);

--
-- Indexes for table `zoom_classes`
--
ALTER TABLE `zoom_classes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `course_id` (`course_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `scheduled_datetime` (`scheduled_datetime`);

--
-- Indexes for table `zoom_class_students`
--
ALTER TABLE `zoom_class_students`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_class_student` (`class_id`,`student_id`),
  ADD KEY `class_id` (`class_id`),
  ADD KEY `student_id` (`student_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `advertisement_banners`
--
ALTER TABLE `advertisement_banners`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `aws_processing_log`
--
ALTER TABLE `aws_processing_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `certificates`
--
ALTER TABLE `certificates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `chapters`
--
ALTER TABLE `chapters`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `chat_conversations`
--
ALTER TABLE `chat_conversations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `chat_messages`
--
ALTER TABLE `chat_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `courses`
--
ALTER TABLE `courses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `course_chapters`
--
ALTER TABLE `course_chapters`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `course_headers`
--
ALTER TABLE `course_headers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `course_lessons`
--
ALTER TABLE `course_lessons`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `course_modules`
--
ALTER TABLE `course_modules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `course_subheaders`
--
ALTER TABLE `course_subheaders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `course_units`
--
ALTER TABLE `course_units`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `enrollments`
--
ALTER TABLE `enrollments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `file_processing_log`
--
ALTER TABLE `file_processing_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `hero_videos`
--
ALTER TABLE `hero_videos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `lessons`
--
ALTER TABLE `lessons`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `managers`
--
ALTER TABLE `managers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `order_audit_log`
--
ALTER TABLE `order_audit_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `order_documents`
--
ALTER TABLE `order_documents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payment_methods`
--
ALTER TABLE `payment_methods`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `publications`
--
ALTER TABLE `publications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `publication_images`
--
ALTER TABLE `publication_images`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `quizzes`
--
ALTER TABLE `quizzes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `quiz_answers`
--
ALTER TABLE `quiz_answers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `quiz_questions`
--
ALTER TABLE `quiz_questions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `request_timeline`
--
ALTER TABLE `request_timeline`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `services`
--
ALTER TABLE `services`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=95;

--
-- AUTO_INCREMENT for table `service_categories`
--
ALTER TABLE `service_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `service_payments`
--
ALTER TABLE `service_payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `service_requests`
--
ALTER TABLE `service_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `service_request_documents`
--
ALTER TABLE `service_request_documents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `service_resources`
--
ALTER TABLE `service_resources`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `shared_resources`
--
ALTER TABLE `shared_resources`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `team_members`
--
ALTER TABLE `team_members`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `unit_sections`
--
ALTER TABLE `unit_sections`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `user_progress`
--
ALTER TABLE `user_progress`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `user_quiz_attempts`
--
ALTER TABLE `user_quiz_attempts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `user_section_progress`
--
ALTER TABLE `user_section_progress`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `zoom_classes`
--
ALTER TABLE `zoom_classes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `zoom_class_students`
--
ALTER TABLE `zoom_class_students`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `certificates`
--
ALTER TABLE `certificates`
  ADD CONSTRAINT `certificates_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `certificates_ibfk_2` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `chapters`
--
ALTER TABLE `chapters`
  ADD CONSTRAINT `chapters_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `chat_conversations`
--
ALTER TABLE `chat_conversations`
  ADD CONSTRAINT `chat_conversations_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `chat_conversations_ibfk_2` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `chat_messages`
--
ALTER TABLE `chat_messages`
  ADD CONSTRAINT `chat_messages_ibfk_1` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `chat_messages_ibfk_2` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `courses`
--
ALTER TABLE `courses`
  ADD CONSTRAINT `courses_ibfk_1` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`),
  ADD CONSTRAINT `courses_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `service_categories` (`id`),
  ADD CONSTRAINT `courses_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `course_chapters`
--
ALTER TABLE `course_chapters`
  ADD CONSTRAINT `course_chapters_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `course_headers`
--
ALTER TABLE `course_headers`
  ADD CONSTRAINT `course_headers_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `course_lessons`
--
ALTER TABLE `course_lessons`
  ADD CONSTRAINT `course_lessons_ibfk_1` FOREIGN KEY (`chapter_id`) REFERENCES `course_chapters` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `course_modules`
--
ALTER TABLE `course_modules`
  ADD CONSTRAINT `course_modules_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `course_subheaders`
--
ALTER TABLE `course_subheaders`
  ADD CONSTRAINT `course_subheaders_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `course_subheaders_ibfk_2` FOREIGN KEY (`chapter_id`) REFERENCES `course_chapters` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `course_units`
--
ALTER TABLE `course_units`
  ADD CONSTRAINT `course_units_ibfk_1` FOREIGN KEY (`chapter_id`) REFERENCES `course_chapters` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `enrollments`
--
ALTER TABLE `enrollments`
  ADD CONSTRAINT `enrollments_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `enrollments_ibfk_2` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`),
  ADD CONSTRAINT `enrollments_ibfk_3` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  ADD CONSTRAINT `enrollments_ibfk_4` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`);

--
-- Constraints for table `lessons`
--
ALTER TABLE `lessons`
  ADD CONSTRAINT `lessons_ibfk_1` FOREIGN KEY (`chapter_id`) REFERENCES `chapters` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `managers`
--
ALTER TABLE `managers`
  ADD CONSTRAINT `managers_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `managers_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`),
  ADD CONSTRAINT `orders_ibfk_3` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`);

--
-- Constraints for table `order_audit_log`
--
ALTER TABLE `order_audit_log`
  ADD CONSTRAINT `fk_order_audit_admin` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_order_audit_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `publication_images`
--
ALTER TABLE `publication_images`
  ADD CONSTRAINT `publication_images_ibfk_1` FOREIGN KEY (`publication_id`) REFERENCES `publications` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `quizzes`
--
ALTER TABLE `quizzes`
  ADD CONSTRAINT `quizzes_ibfk_1` FOREIGN KEY (`lesson_id`) REFERENCES `lessons` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `quiz_answers`
--
ALTER TABLE `quiz_answers`
  ADD CONSTRAINT `quiz_answers_ibfk_1` FOREIGN KEY (`question_id`) REFERENCES `quiz_questions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `quiz_questions`
--
ALTER TABLE `quiz_questions`
  ADD CONSTRAINT `quiz_questions_ibfk_1` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `request_timeline`
--
ALTER TABLE `request_timeline`
  ADD CONSTRAINT `request_timeline_ibfk_1` FOREIGN KEY (`request_id`) REFERENCES `service_requests` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `request_timeline_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `services`
--
ALTER TABLE `services`
  ADD CONSTRAINT `services_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `service_categories` (`id`),
  ADD CONSTRAINT `services_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `service_requests`
--
ALTER TABLE `service_requests`
  ADD CONSTRAINT `service_requests_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `service_requests_ibfk_2` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`),
  ADD CONSTRAINT `service_requests_ibfk_3` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`),
  ADD CONSTRAINT `service_requests_ibfk_4` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`);

--
-- Constraints for table `shared_resources`
--
ALTER TABLE `shared_resources`
  ADD CONSTRAINT `shared_resources_ibfk_1` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `shared_resources_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `unit_sections`
--
ALTER TABLE `unit_sections`
  ADD CONSTRAINT `unit_sections_ibfk_1` FOREIGN KEY (`unit_id`) REFERENCES `course_units` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_progress`
--
ALTER TABLE `user_progress`
  ADD CONSTRAINT `user_progress_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_progress_ibfk_2` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_progress_ibfk_3` FOREIGN KEY (`lesson_id`) REFERENCES `lessons` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_quiz_attempts`
--
ALTER TABLE `user_quiz_attempts`
  ADD CONSTRAINT `user_quiz_attempts_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_quiz_attempts_ibfk_2` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_section_progress`
--
ALTER TABLE `user_section_progress`
  ADD CONSTRAINT `user_section_progress_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_section_progress_ibfk_2` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `zoom_classes`
--
ALTER TABLE `zoom_classes`
  ADD CONSTRAINT `zoom_classes_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `zoom_classes_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `zoom_class_students`
--
ALTER TABLE `zoom_class_students`
  ADD CONSTRAINT `zoom_class_students_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `zoom_classes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `zoom_class_students_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
