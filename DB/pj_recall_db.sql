-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jan 21, 2026 at 06:05 PM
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
-- Database: `pj_recall_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_log`
--

CREATE TABLE `activity_log` (
  `id` int(11) NOT NULL,
  `item_type` enum('user','project','file','member') NOT NULL,
  `item_id` int(11) NOT NULL,
  `item_data` longtext NOT NULL,
  `deleted_by` varchar(150) NOT NULL,
  `deleted_at` datetime NOT NULL DEFAULT current_timestamp(),
  `restore_status` tinyint(1) NOT NULL DEFAULT 0,
  `restored_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `projects`
--

CREATE TABLE `projects` (
  `project_id` int(11) NOT NULL,
  `project_code` varchar(6) DEFAULT NULL,
  `title_th` varchar(255) NOT NULL,
  `title_en` varchar(255) DEFAULT NULL,
  `education_level` enum('ประกาศนียบัตรวิชาชีพ','ประกาศนียบัตรวิชาชีพชั้นสูง') NOT NULL,
  `department` enum('เทคโนโลยีสารสนเทศ','การบัญชี','คหกรรมศาสตร์','ช่างยนต์','ช่างไฟฟ้ากำลัง','ช่างโยธา','ช่างอิเล็กทรอนิกส์','ช่างเชื่อมโลหะ','ช่างกลโรงงาน','สามัญสัมพันธ์') NOT NULL,
  `creator_id` int(11) NOT NULL,
  `objective` text DEFAULT NULL,
  `scope` text DEFAULT NULL,
  `tools` text DEFAULT NULL,
  `working_principle` text DEFAULT NULL,
  `highlight` text DEFAULT NULL,
  `benefit` text DEFAULT NULL,
  `duration` varchar(50) DEFAULT NULL,
  `github_link` varchar(255) DEFAULT NULL,
  `abstract` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `college` varchar(255) DEFAULT 'วิทยาลัยเทคนิคสว่างแดนดิน',
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `approved_at` datetime DEFAULT NULL,
  `academic_year` varchar(4) DEFAULT NULL COMMENT 'ปีการศึกษา เช่น 2567',
  `project_type` varchar(100) DEFAULT NULL COMMENT 'ประเภท เช่น สิ่งประดิษฐ์/ซอฟต์แวร์'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `projects`
--

INSERT INTO `projects` (`project_id`, `project_code`, `title_th`, `title_en`, `education_level`, `department`, `creator_id`, `objective`, `scope`, `tools`, `working_principle`, `highlight`, `benefit`, `duration`, `github_link`, `abstract`, `created_at`, `college`, `status`, `approved_at`, `academic_year`, `project_type`) VALUES
(14, '260002', 'โปรเจกต์รีคอล', 'Project Recall', 'ประกาศนียบัตรวิชาชีพชั้นสูง', 'เทคโนโลยีสารสนเทศ', 1, 'ภถฟุุ้', '่รึคตเทเพสยรมเยัาพำยกะััี', 'ะพีรคจสคตจ', 'ึุหถไึนคึจน', 'ตคจตคขคยย', 'ุคึจ', '20 ตุลาคม 2568 – 30 มกราคม 2569', 'https://github.com/Sasira48/ssira.pk.git', 'โครงงานนี้มีวัตถุประสงค์เพื่อพัฒนาเว็บไซต์สำหรับจัดเก็บและสืบค้นข้อมูลโครงงานเก่าของนักศึกษาแผนกเทคโนโลยีสารสนเทศ เพื่อเพิ่มความสะดวกในการเข้าถึงข้อมูลโครงงานตัวอย่าง และส่งเสริมการเรียนรู้และการต่อยอดความรู้จากผลงานรุ่นก่อน วิธีการดำเนินงานเริ่มจากการศึกษาข้อมูลและวิเคราะห์ปัญหา จากนั้นออกแบบโครงสร้างระบบและฐานข้อมูล พัฒนาระบบด้วยภาษา PHP, HTML, CSS (Tailwind CSS), JavaScript และใช้ฐานข้อมูล MySQL ทำการทดสอบและปรับปรุงระบบให้สามารถใช้งานได้อย่างมีประสิทธิภาพ\r\nผลการดำเนินโครงงานพบว่า ระบบเว็บไซต์ที่พัฒนาขึ้นสามารถจัดเก็บ แสดงผล และสืบค้นข้อมูลโครงงานได้อย่างเป็นระบบ ฟังก์ชันการค้นหาสามารถแสดงผลได้รวดเร็วและถูกต้อง ช่วยลดระยะเวลาในการค้นหาข้อมูลเมื่อเปรียบเทียบกับการจัดเก็บในรูปแบบเอกสาร ระบบดังกล่าวสามารถนำไปใช้เป็นแหล่งข้อมูลอ้างอิงสำหรับนักศึกษาและครูผู้สอนได้อย่างเหมาะสม', '2026-01-07 05:58:50', 'วิทยาลัยเทคนิคสว่างแดนดิน', 'approved', '2026-01-07 14:05:34', '2567', 'ซอฟต์แวร์/แอปพลิเคชัน'),
(30, '690001', 'เว็บไซต์หมูกระทะ Online', 'WEBSITE MOOKRATHA ONLINE', 'ประกาศนียบัตรวิชาชีพชั้นสูง', 'เทคโนโลยีสารสนเทศ', 912, 'เพื่อเป็นการจัดทำเว็บไซต์เว็บไซต์หมูกระทะ Online ในการศึกษาประสิทธิภาพของ\r\nการใช้ งานเว็บไซต์ รวมถึงเป็นการโปรโมทร้านหมูกระทะ และยังเป็นการอำนวยความสะดวกให้แก่\r\nลูกค้า ผู้ใช้บริการ และเจ้าของกิจการ', 'ได้เว็บไซต์หมูกระทะ Online นอกจากจะได้ทำการศึกษาประสิทธิภาพในการที่จะนำไป \r\nใช้งานแล้วยังสามารถโปรโมทร้านให้เห็นกันโดยทั่วไปในโลกอินเทอร์เน็ต พร้อมทั้งยังสามารถอำนวย \r\nความสะดวกให้ลูกค้ำผู้ใช้บริการเว็บไซต์ และเจ้าของร้านเอง', 'ภาษาที่ใช้ในการพัฒนาเว็บไซต์ \r\n- HTML  \r\n- PHP  \r\n- Java Script  \r\n- CSS  \r\n- MySQL', 'โครงงานพัฒนาเว็บไซต์ ร้านหมูกระทะ Online เป็นโครงงานที่ดำเนินงานตามกระบวนการพัฒนาระบบสารสนเทศ (System Development Life Cycle : SDLC) โดยมีวัตถุประสงค์เพื่อแก้ไขปัญหาการจำหน่ายหมูกระทะแบบเดิมที่จำกัดเฉพาะหน้าร้าน ลูกค้าไม่สามารถเห็นสินค้า สั่งซื้อ หรือชำระเงินล่วงหน้าได้ ส่งผลให้ร้านขาดโอกาสทางการแข่งขันและไม่สามารถตอบสนองความต้องการของผู้บริโภคได้อย่างทั่วถึง\r\n\r\nในขั้นตอน การเข้าใจปัญหา (Problem Recognition) พบว่าระบบงานเดิมยังขาดการใช้เทคโนโลยีสารสนเทศมาช่วยในการขายและประชาสัมพันธ์สินค้า ต่อมาในขั้น การศึกษาความเป็นไปได้ (Feasibility Study) ผู้จัดทำจึงเสนอแนวทางพัฒนาเว็บไซต์ร้านหมูกระทะ Online เพื่อเพิ่มช่องทางการจำหน่าย อำนวยความสะดวกแก่ลูกค้าในการเลือกสินค้า สั่งซื้อ ชำระเงิน และจัดส่งสินค้าได้ด้วยตนเองผ่านระบบออนไลน์\r\n\r\nขั้น การวิเคราะห์ระบบ (Analysis) ได้มีการศึกษากระบวนการจำหน่ายสินค้าเดิม เก็บรวบรวมข้อมูลจากเอกสารที่เกี่ยวข้อง และแบบสอบถามจากผู้บริโภคและผู้มีส่วนเกี่ยวข้อง เพื่อนำข้อมูลมากำหนดความต้องการของระบบใหม่ให้เหมาะสมกับการใช้งานจริง\r\n\r\nในขั้น การออกแบบระบบ (Design) ได้ออกแบบโครงสร้างการทำงานของระบบ แบ่งออกเป็น 2 ส่วน ได้แก่ ส่วนการใช้งานหน้าร้าน (Front End) สำหรับลูกค้า ใช้ในการดูสินค้า สั่งซื้อ ชำระเงิน และอ่านข้อมูลข่าวสาร และส่วนการทำงานหลังร้าน (Back End) สำหรับผู้ดูแลระบบ ใช้ในการจัดการสินค้า ประเภทสินค้า คำสั่งซื้อ และข้อมูลภายในเว็บไซต์ พร้อมทั้งออกแบบแผนภาพ Context Diagram, Data Flow Diagram และ Entity Relationship Diagram เพื่อแสดงความสัมพันธ์ของข้อมูลภายในระบบ\r\n\r\nขั้น การพัฒนาระบบ (Construction) เป็นการสร้างและทดสอบเว็บไซต์ด้วยข้อมูลจริง เพื่อให้ระบบสามารถทำงานได้อย่างถูกต้องและพร้อมนำไปใช้งานจริง และในขั้น การบำรุงรักษา (Maintenance) ได้มีการปรับปรุงและอัปเดตเนื้อหา เพิ่มข้อมูลสินค้า และแก้ไขปัญหาที่เกิดขึ้น เพื่อให้เว็บไซต์มีความทันสมัยและสามารถตอบสนองความต้องการของผู้ใช้งานได้อย่างต่อเนื่อง\r\n\r\nนอกจากนี้ โครงงานยังมีการประเมินความพึงพอใจของผู้ใช้งาน โดยใช้แบบสอบถามแบ่งเป็น 3 ด้าน ได้แก่ ด้านเนื้อหา ด้านการออกแบบเว็บไซต์ และด้านประโยชน์ในการใช้งาน กลุ่มตัวอย่างเป็นนักศึกษาแผนกเทคโนโลยีสารสนเทศ ระดับประกาศนียบัตรวิชาชีพชั้นสูง จำนวน 102 คน นำข้อมูลที่ได้มาวิเคราะห์ด้วยสถิติพื้นฐาน ค่าเฉลี่ย และส่วนเบี่ยงเบนมาตรฐาน เพื่อใช้เป็นแนวทางในการปรับปรุงและพัฒนาเว็บไซต์ต่อไปในอนาคต', '- การขยายฐานลูกค้า \r\n- ความสะดวกในการสั่งซื้อ \r\n- การตลาดและโปรโมชั่นออนไลน์', 'ได้เว็บไซต์หมูกระทะ Online นอกจากจะได้ทำการศึกษาประสิทธิภาพในการที่จะนำไป \r\nใช้งานแล้วยังสามารถโปรโมทร้านให้เห็นกันโดยทั่วไปในโลกอินเทอร์เน็ต พร้อมทั้งยังสามารถอำนวย \r\nความสะดวกให้ลูกค้ำผู้ใช้บริการเว็บไซต์ และเจ้าของร้านเอง', '01 ต.ค. 67 - 31 ม.ค. 68', '', 'การศึกษาครั้งนี้มีวัตถุประสงค์เพื่อจัดทำเว็บไซต์หมูกระทะ Online พร้อมทั้งศึกษา\r\nประสิทธิภาพในการอำนวยความสะดวกให้แก่เจ้าของร้านและลูกค้า ทั้งนี้ยังเป็นการโปรโมทอีกทาง\r\nหนึ่งบนเว็บไซต์ของประชากรยังศึกษาทัศนคติที่มีต่อระดับความสำคัญของปัจจัยทางการตลาดที่ส่งผล\r\nต่อการตัดสินใจเข้าใช้งานเว็บไซต์หมูกระทะ Online เครื่องมือที่ใช้คือแบบสอบถาม กลุ่มตัวอย่าง\r\nได้แก่ นักศึกษาแผนกเทคโนโลยีสารสนเทศ ระดับประกาศนียบัตรวิชาชีพชั้นสูง ชั้นปีที่ 2 \r\nวิทยาลัยเทคนิคสว่างแดนดิน จำนวน 80 คน โดยอ้างอิงจากตารางของตารางของเครจซีและมอร์แกน \r\n(Krejcie & Morgan) การวิเคราะห์ข้อมูล ได้แก่ ค่าร้อยละ ค่าเฉลี่ย การทดสอบค่าทีและการ\r\nวิเคราะห์ความ แปรปรวนทางเดียว  \r\nผลจากการศึกษาพบว่า ผู้ตอบแบบสอบถามส่วนใหญ่เป็นเพศหญิง ที่ตอบแบบสอบถาม \r\nเว็บไซต์หมูกระทะ Online ( ร้อยละ 68 ) ของผู้ตอบแบบสอบถามส่วนใหญ่เป็นนักศึกษาอายุ ตั้งแต่ \r\n20 ปีขึ้นไป ( ร้อยละ 100 ) ความพึงพอใจโครงงานเว็บไซต์หมูกระทะ Online โดยภาพรวมอยู่ใน\r\nระดับมากที่สุดในทุกด้าน คือด้านที่ 1 ด้านเนื้อหา พบว่ามีค่า (𝑥 = 4.62 S.D. = 0.64) ด้านที่ 2 การ\r\nออกแบบและการจัดการรูปแบบของเว็บไซต์ พบว่ามีค่า (𝑥 = 4.61 S.D. = 0.66) และด้านที่ 3 \r\n(𝑥 = 4.59 S.D. = 0.67) ค่าเฉลี่ยรวมทั้งหมดคือ (𝑥 = 4.61 S.D. = 0.66)', '2026-01-21 09:16:15', 'วิทยาลัยเทคนิคสว่างแดนดิน', 'pending', NULL, '2567', 'ซอฟต์แวร์/แอปพลิเคชัน');

-- --------------------------------------------------------

--
-- Table structure for table `project_files`
--

CREATE TABLE `project_files` (
  `file_id` int(11) NOT NULL,
  `project_id` int(11) NOT NULL,
  `file_name` varchar(255) DEFAULT NULL,
  `file_type` varchar(50) DEFAULT NULL,
  `file_path` text DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `access_count` int(11) NOT NULL DEFAULT 0,
  `last_access` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `project_files`
--

INSERT INTO `project_files` (`file_id`, `project_id`, `file_name`, `file_type`, `file_path`, `uploaded_at`, `access_count`, `last_access`) VALUES
(35, 14, 'บทที่ 1.docx', NULL, NULL, '2026-01-07 06:30:18', 1, '2026-01-09 10:32:34'),
(36, 14, 'บทที่ 2.docx', NULL, NULL, '2026-01-07 06:30:18', 1, '2026-01-11 14:54:14'),
(37, 14, 'บทที่ 3.docx', NULL, NULL, '2026-01-07 06:30:18', 1, '2026-01-11 14:54:33'),
(39, 14, 'บทที่ 4.docx', NULL, NULL, '2026-01-07 06:57:37', 1, '2026-01-11 14:54:20'),
(40, 14, 'แบบเสนอโครงงาน Project Recall.docx', NULL, NULL, '2026-01-07 06:57:37', 1, '2026-01-11 14:54:36'),
(79, 30, 'บทที่ 1 ล่าสุด.pdf', NULL, 'pj_6970995fc8eca_1768986975.pdf', '2026-01-21 09:16:15', 0, NULL),
(80, 30, 'แบบประเมินความพึงพอใจ เว็บไซต์หมูกระทะ Online.pdf', NULL, 'pj_6970995fc93a9_1768986975.pdf', '2026-01-21 09:16:15', 0, NULL),
(81, 30, 'แบบฟอร์มเสนอโครงการ67.pdf', NULL, 'pj_6970995fc9838_1768986975.pdf', '2026-01-21 09:16:15', 0, NULL),
(82, 30, 'แบบเสนอโครงงาน นักเรียน นักศึกษา 2.pdf', NULL, 'pj_6970995fca7d7_1768986975.pdf', '2026-01-21 09:16:15', 0, NULL),
(83, 30, 'ใบสมัครโครงการ 2567.pdf', NULL, 'pj_6970995fcb406_1768986975.pdf', '2026-01-21 09:16:15', 0, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `project_teacher_project`
--

CREATE TABLE `project_teacher_project` (
  `id` int(11) NOT NULL,
  `project_id` int(11) NOT NULL,
  `advisor_main_id` int(11) NOT NULL,
  `advisor_main` varchar(255) NOT NULL,
  `advisor_co_id` int(11) DEFAULT NULL,
  `advisor_co` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `project_teacher_project`
--

INSERT INTO `project_teacher_project` (`id`, `project_id`, `advisor_main_id`, `advisor_main`, `advisor_co_id`, `advisor_co`, `created_at`) VALUES
(1, 14, 902, 'นางสาวนงค์เยาว์ ราชหงส์', 907, 'นายนักขัต ครุฑนอก', '2026-01-20 16:16:42'),
(2, 30, 902, 'นางสาวนงค์เยาว์ ราชหงส์', 906, 'นายทศพร แสงจำปี', '2026-01-21 09:16:15');

-- --------------------------------------------------------

--
-- Table structure for table `project_users`
--

CREATE TABLE `project_users` (
  `id` int(11) NOT NULL,
  `project_id` int(11) NOT NULL,
  `user_name` varchar(255) DEFAULT NULL,
  `student_id` varchar(20) DEFAULT NULL,
  `education_level` enum('ประกาศนียบัตรวิชาชีพ','ประกาศนียบัตรวิชาชีพชั้นสูง') DEFAULT NULL,
  `proposal_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `project_users`
--

INSERT INTO `project_users` (`id`, `project_id`, `user_name`, `student_id`, `education_level`, `proposal_id`) VALUES
(104, 14, 'นายน้ำพุ งามเถื่อน', '67319010037', 'ประกาศนียบัตรวิชาชีพชั้นสูง', NULL),
(105, 14, 'น.ส.ศศิรา ปาสกิต', '67319010071', 'ประกาศนียบัตรวิชาชีพชั้นสูง', NULL),
(149, 30, 'นายธีรภัทร์ วรรณสาร', '66309010011', 'ประกาศนียบัตรวิชาชีพชั้นสูง', NULL),
(150, 30, 'นางสาวสุจิตรา  เจริญ', '66309010032', 'ประกาศนียบัตรวิชาชีพชั้นสูง', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `student_id` varchar(20) DEFAULT NULL,
  `id_card` varchar(13) DEFAULT NULL,
  `birth_date` date NOT NULL,
  `department` enum('เทคโนโลยีสารสนเทศ','การบัญชี','คหกรรมศาสตร์','ช่างยนต์','ช่างไฟฟ้ากำลัง','ช่างโยธา','ช่างอิเล็กทรอนิกส์','ช่างเชื่อมโลหะ','ช่างกลโรงงาน','สามัญสัมพันธ์') NOT NULL,
  `education_level` enum('ประกาศนียบัตรวิชาชีพ','ประกาศนียบัตรวิชาชีพชั้นสูง','อาจารย์','ผู้ดูแลระบบ') NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `college` varchar(255) DEFAULT 'วิทยาลัยเทคนิคสว่างแดนดิน',
  `role` enum('student','teacher','admin') NOT NULL DEFAULT 'student',
  `remember_token` varchar(64) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `profile_img` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `full_name`, `student_id`, `id_card`, `birth_date`, `department`, `education_level`, `email`, `password`, `college`, `role`, `remember_token`, `created_at`, `profile_img`) VALUES
(1, 'ศศิรา ปาสกิต(admin)', NULL, '1139900483682', '2005-08-04', 'เทคโนโลยีสารสนเทศ', 'ประกาศนียบัตรวิชาชีพชั้นสูง', 'ssirapaskit@gmail.com', '$2y$10$Al.7xFhB5qW5N7Ole282ru2WFJ6nBm0VrD5U9lCXVBZ0Za1xOGH7C', 'วิทยาลัยเทคนิคสว่างแดนดิน', 'admin', 'e8ff70a9b98fabdaf6c5d02cee00f85ddf7b99fddc38cb3c6459fc58d804c24e', '2025-12-19 06:34:54', 'profile_1_1768979234.jpg'),
(897, 'นางสาวกรรณิการ์  คงเจริญ', '67319010003', NULL, '2005-08-25', 'เทคโนโลยีสารสนเทศ', 'ประกาศนียบัตรวิชาชีพชั้นสูง', '67319010003@swdtcmail.com', '$2y$10$1Xl2EG/ahZ7YZG0PmYzFSOEs6s/QOGPGFvgNpigpH1veIhIabgweq', 'วิทยาลัยเทคนิคสว่างแดนดิน', 'student', NULL, '2026-01-14 07:10:01', NULL),
(898, 'นางสาวกรวรรณ  แก้วบุญมา', '67319010004', NULL, '2005-01-02', 'การบัญชี', 'ประกาศนียบัตรวิชาชีพ', '67319010004@swdtcmail.com', '$2y$10$Gsjst0qdXvEjPkXH2zxiSuXj4TYmXB4i17OMvZ9alDzp65lqJTpzW', 'วิทยาลัยเทคนิคสว่างแดนดิน', 'student', NULL, '2026-01-14 07:10:01', NULL),
(899, 'นายกลทีป์  รุณพันธุ์', '67319010005', NULL, '2005-06-30', 'คหกรรมศาสตร์', 'ประกาศนียบัตรวิชาชีพชั้นสูง', '67319010005@swdtcmail.com', '$2y$10$GpJnSITGKNqlotEPK1ACjufiOkWLk7NIfqJgGVvRnsIeMTszjWz9K', 'วิทยาลัยเทคนิคสว่างแดนดิน', 'student', NULL, '2026-01-14 07:10:01', NULL),
(900, 'นายชานน  กอสุวรรณ์', '67319010018', NULL, '2005-01-04', 'ช่างยนต์', 'ประกาศนียบัตรวิชาชีพ', '67319010018@swdtcmail.com', '$2y$10$0McJC.E9bDxGwzElTkvM5urhaHQkv6pJaW29ZnqH2.cPanIoebzhe', 'วิทยาลัยเทคนิคสว่างแดนดิน', 'student', NULL, '2026-01-14 07:10:01', NULL),
(901, 'นางสุกัญญา ดนัยสวิสดิ์', NULL, '11223344003', '2005-01-03', 'เทคโนโลยีสารสนเทศ', 'อาจารย์', '003teacher@gmail.com', '$2y$10$I0xrjI/LiNWQ8F5DcrCryuj40k/BvW35kiRh3MP2n4VylLqaj/UNW', 'วิทยาลัยเทคนิคสว่างแดนดิน', 'teacher', NULL, '2026-01-14 07:10:15', NULL),
(902, 'นางสาวนงค์เยาว์ ราชหงส์', NULL, '11223344004', '2005-01-04', 'เทคโนโลยีสารสนเทศ', 'อาจารย์', '004teacher@gmail.com', '$2y$10$Mf7B5xfZEJxM4.ECgzqwfe9Y.1/6rHGcPUVV9ipzdEiZRiNCqALRG', 'วิทยาลัยเทคนิคสว่างแดนดิน', 'teacher', NULL, '2026-01-14 07:10:15', 'profile_902_1768979297.jpg'),
(903, 'นางสาวจุฑาพันธ์ วงศ์ปรีดี', NULL, '11223344005', '2005-01-05', 'เทคโนโลยีสารสนเทศ', 'อาจารย์', '005teacher@gmail.com', '$2y$10$whcWdwc795vNjcoBaAIpw.S63mQOGzjo2ElSJP66zw.vihinDbSeq', 'วิทยาลัยเทคนิคสว่างแดนดิน', 'teacher', NULL, '2026-01-14 07:10:15', NULL),
(906, 'นายทศพร แสงจำปี', NULL, '11223344001', '2005-01-01', 'เทคโนโลยีสารสนเทศ', 'ผู้ดูแลระบบ', '001admin@gmail.com', '$2y$10$H.Y1qq55pyOf1UcXdEK/0eZL8zskyaBkJTgMp1LLxV5xzSzfegKfu', 'วิทยาลัยเทคนิคสว่างแดนดิน', 'admin', NULL, '2026-01-14 07:13:01', 'profile_906_1768979825.jpg'),
(907, 'นายนักขัต ครุฑนอก', NULL, '11223344002', '2005-01-02', 'เทคโนโลยีสารสนเทศ', 'ผู้ดูแลระบบ', '002admin@gmail.com', '$2y$10$LhzS5LIhCD2RKfiPaxLghuXSGfQvvv48vFt/mTWlw5bmm7oHNISrC', 'วิทยาลัยเทคนิคสว่างแดนดิน', 'admin', NULL, '2026-01-14 07:13:01', 'profile_907_1768979336.jpg'),
(908, 'นายณัฐพงษ์  เหิมหอม', '67319010024', NULL, '2005-01-06', 'เทคโนโลยีสารสนเทศ', 'ประกาศนียบัตรวิชาชีพชั้นสูง', '67319010024@swdtcmail.com', '$2y$10$MPtDIZsJAM7HQ0zbebFkYeRgAvaWPNFVrDDfC1o.qyxga/x6DagpK', 'วิทยาลัยเทคนิคสว่างแดนดิน', 'student', NULL, '2026-01-14 17:49:19', NULL),
(909, 'นายน้ำพุ  งามเถื่อน', '67319010037', NULL, '2005-01-26', 'เทคโนโลยีสารสนเทศ', 'ประกาศนียบัตรวิชาชีพชั้นสูง', '67319010037@swdtcmail.com', '$2y$10$jJaVPNUwUNKcZobPnYD9k.ZxLvRZ7Hmt4Ln9U92W7GVJLogWmUz/i', 'วิทยาลัยเทคนิคสว่างแดนดิน', 'student', NULL, '2026-01-17 03:06:01', NULL),
(910, 'นางสาวสิริภาพร พิมพ์วัน', NULL, '11223344006', '2005-01-06', 'เทคโนโลยีสารสนเทศ', 'อาจารย์', '006teacher@gmail.com', '$2y$10$FsgqisA/7WhmlyQKtCwi9.4ptyoBt9pZVSXE577crvn3Cl5KFQXJ2', 'วิทยาลัยเทคนิคสว่างแดนดิน', 'teacher', NULL, '2026-01-19 08:16:09', NULL),
(911, 'นางสุวิมล อักษรกลาง', NULL, '11223344007', '2005-01-07', 'เทคโนโลยีสารสนเทศ', 'อาจารย์', '007teacher@gmail.com', '$2y$10$t1TjjDF6jUwbJ7lZ2Ks54OCEHY.q.o0CEizwIHjFC.wX2kOFtWjZS', 'วิทยาลัยเทคนิคสว่างแดนดิน', 'teacher', NULL, '2026-01-19 08:16:09', NULL),
(912, 'นายธีรภัทร์ วรรณสาร', '66309010011', NULL, '2005-01-09', 'เทคโนโลยีสารสนเทศ', 'ประกาศนียบัตรวิชาชีพชั้นสูง', '66309010011@swdtcmail.com', '$2y$10$yLHKHplIRHtAZjOcZK2Uqu84mLayTQ0JLDJ025lD7uUiia4D0yNr6', 'วิทยาลัยเทคนิคสว่างแดนดิน', 'student', NULL, '2026-01-21 07:18:19', NULL),
(913, 'นางสาวสุจิตรา  เจริญ', '66309010032', NULL, '2005-01-10', 'เทคโนโลยีสารสนเทศ', 'ประกาศนียบัตรวิชาชีพชั้นสูง', '66309010032@swdtcmail.com', '$2y$10$hPpf1I4/FFOz9yro89rIpOtpE0tRApbWeXBfXs/nmzQmG/1chK80W', 'วิทยาลัยเทคนิคสว่างแดนดิน', 'student', NULL, '2026-01-21 07:19:19', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_log`
--
ALTER TABLE `activity_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_item_type` (`item_type`),
  ADD KEY `idx_item_id` (`item_id`),
  ADD KEY `idx_deleted_at` (`deleted_at`),
  ADD KEY `idx_restore_status` (`restore_status`);

--
-- Indexes for table `projects`
--
ALTER TABLE `projects`
  ADD PRIMARY KEY (`project_id`),
  ADD UNIQUE KEY `project_code` (`project_code`),
  ADD KEY `creator_id` (`creator_id`);

--
-- Indexes for table `project_files`
--
ALTER TABLE `project_files`
  ADD PRIMARY KEY (`file_id`),
  ADD KEY `project_id` (`project_id`);

--
-- Indexes for table `project_teacher_project`
--
ALTER TABLE `project_teacher_project`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_project` (`project_id`),
  ADD KEY `fk_ptp_advisor_main` (`advisor_main_id`),
  ADD KEY `fk_ptp_advisor_co` (`advisor_co_id`);

--
-- Indexes for table `project_users`
--
ALTER TABLE `project_users`
  ADD PRIMARY KEY (`id`),
  ADD KEY `project_id` (`project_id`),
  ADD KEY `fk_proposal` (`proposal_id`);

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
-- AUTO_INCREMENT for table `activity_log`
--
ALTER TABLE `activity_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=38;

--
-- AUTO_INCREMENT for table `projects`
--
ALTER TABLE `projects`
  MODIFY `project_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `project_files`
--
ALTER TABLE `project_files`
  MODIFY `file_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=84;

--
-- AUTO_INCREMENT for table `project_teacher_project`
--
ALTER TABLE `project_teacher_project`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `project_users`
--
ALTER TABLE `project_users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=151;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=914;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `projects`
--
ALTER TABLE `projects`
  ADD CONSTRAINT `projects_ibfk_1` FOREIGN KEY (`creator_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `project_files`
--
ALTER TABLE `project_files`
  ADD CONSTRAINT `project_files_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`project_id`) ON DELETE CASCADE;

--
-- Constraints for table `project_teacher_project`
--
ALTER TABLE `project_teacher_project`
  ADD CONSTRAINT `fk_ptp_advisor_co` FOREIGN KEY (`advisor_co_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `fk_ptp_advisor_main` FOREIGN KEY (`advisor_main_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `fk_ptp_project` FOREIGN KEY (`project_id`) REFERENCES `projects` (`project_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
