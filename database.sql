
/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `academic_calendar`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `academic_calendar` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `event_type` enum('Holiday','Examination','Event','Deadline') NOT NULL DEFAULT 'Event',
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `semester` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_cal_date` (`start_date`,`end_date`,`event_type`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `academic_calendar` WRITE;
/*!40000 ALTER TABLE `academic_calendar` DISABLE KEYS */;
INSERT INTO `academic_calendar` VALUES (1,'Commencement of Term (Even Sem)','Classes begin for all semesters of Computer Engineering','Event','2026-10-26',NULL,NULL,'2026-11-25 14:08:12'),(2,'Mid-Semester Examination','Mid-term exams for Semester 4, 6 and 8','Examination','2026-12-09','2026-12-16',NULL,'2026-11-25 14:08:12'),(3,'National Science & Innovation Day','University-wide technical paper and project competition','Event','2026-12-20',NULL,NULL,'2026-11-25 14:08:12'),(4,'Holi & Dhuleti Break','University holiday for students and faculty','Holiday','2026-12-30','2026-12-31',NULL,'2026-11-25 14:08:12'),(5,'Assignment 2 Submission Deadline','Final deadline for all assignments across semester courses','Deadline','2027-01-04',NULL,NULL,'2026-11-25 14:08:12'),(6,'Remedial Examination','Remedial exams for previous backlogs','Examination','2027-01-14','2027-01-19',NULL,'2026-11-25 14:08:12'),(7,'End-Semester University Exams','Final End Semester Theory & Practical Examinations','Examination','2027-01-24','2027-02-08',NULL,'2026-11-25 14:08:12');
/*!40000 ALTER TABLE `academic_calendar` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `admins`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `admins` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `admins` WRITE;
/*!40000 ALTER TABLE `admins` DISABLE KEYS */;
INSERT INTO `admins` VALUES (1,'admin','$2y$10$pcx0T7ESnm0/cuU0S18rEesajWAMhByu8mLS7nRnYxVkh59V9asIa','Administrator','admin@marwadi.edu','2026-11-18 16:12:59');
/*!40000 ALTER TABLE `admins` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `announcements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `announcements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `posted_by` int(11) NOT NULL,
  `poster_role` varchar(20) NOT NULL DEFAULT 'faculty',
  `target_role` varchar(20) NOT NULL DEFAULT 'all',
  `target_semester` varchar(50) NOT NULL DEFAULT 'all',
  `target_division` varchar(50) NOT NULL DEFAULT 'all',
  `subject_id` int(11) DEFAULT NULL,
  `attachment_path` varchar(500) DEFAULT NULL,
  `is_pinned` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_ann_target` (`target_role`,`target_semester`,`target_division`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `announcements` WRITE;
/*!40000 ALTER TABLE `announcements` DISABLE KEYS */;
INSERT INTO `announcements` VALUES (1,'Submission of Mid-Semester Assignments','All students must submit their Unit 1 and Unit 2 assignments via the student portal before the upcoming deadline.',1,'admin','all','all','all',NULL,NULL,1,'2026-11-25 14:08:12'),(2,'Campus Placement Drive - TCS Digital & Innovator','TCS has announced their upcoming on-campus recruitment drive. Eligible Semester 8 students should verify their CGPA and apply.',1,'admin','student','8','all',NULL,NULL,1,'2026-11-25 14:08:12'),(3,'Faculty Meeting regarding NAAC Documentation','All Computer Engineering Department faculty are requested to attend the review meeting this Friday at 3:30 PM in Seminar Hall.',1,'admin','faculty','all','all',NULL,NULL,0,'2026-11-25 14:08:12');
/*!40000 ALTER TABLE `announcements` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `assignment_feedback`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `assignment_feedback` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `submission_id` int(11) NOT NULL,
  `faculty_id` int(11) NOT NULL,
  `marks` decimal(7,2) NOT NULL DEFAULT 0.00,
  `feedback` text NOT NULL,
  `reviewed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_fb_sub` (`submission_id`,`faculty_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `assignment_feedback` WRITE;
/*!40000 ALTER TABLE `assignment_feedback` DISABLE KEYS */;
/*!40000 ALTER TABLE `assignment_feedback` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `assignment_submissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `assignment_submissions` (
  `submission_id` int(11) NOT NULL AUTO_INCREMENT,
  `assignment_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `file_path` varchar(500) DEFAULT NULL,
  `submission_date` datetime DEFAULT current_timestamp(),
  `status` varchar(30) NOT NULL DEFAULT 'Submitted',
  `marks` decimal(7,2) DEFAULT NULL,
  `feedback` text DEFAULT NULL,
  `evaluated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`submission_id`),
  UNIQUE KEY `uq_assignment_student` (`assignment_id`,`student_id`),
  KEY `idx_submission_student` (`student_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `assignment_submissions` WRITE;
/*!40000 ALTER TABLE `assignment_submissions` DISABLE KEYS */;
/*!40000 ALTER TABLE `assignment_submissions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `assignments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `assignments` (
  `assignment_id` int(11) NOT NULL AUTO_INCREMENT,
  `faculty_id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `semester` int(11) NOT NULL,
  `division` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'A',
  `unit_number` int(11) NOT NULL DEFAULT 1,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `instructions` text DEFAULT NULL,
  `file_path` varchar(500) DEFAULT NULL,
  `issue_date` date DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `maximum_marks` decimal(7,2) NOT NULL DEFAULT 100.00,
  `allow_late_submission` tinyint(1) NOT NULL DEFAULT 0,
  `status` varchar(20) NOT NULL DEFAULT 'Draft',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`assignment_id`),
  KEY `idx_assignment_faculty` (`faculty_id`),
  KEY `idx_assignment_scope` (`subject_id`,`semester`,`division`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `assignments` WRITE;
/*!40000 ALTER TABLE `assignments` DISABLE KEYS */;
INSERT INTO `assignments` VALUES (1,4,1,6,'A',1,'Assignment 1: Distributed Transactions & Concurrency Control','Theoretical and practical implementation of 2-Phase Locking and Raft Consensus algorithm.','Submit report in PDF format.',NULL,'2026-11-27','2026-12-11',100.00,1,'Published','2026-11-27 04:32:49'),(2,4,5,1,'A',1,'Calculus Assignment 1: Differential Equations & Limits','Practice assignment on limits and partial derivatives.','Handwritten or typed PDF accepted.',NULL,'2026-11-27','2026-12-11',100.00,1,'Published','2026-11-27 04:32:49'),(3,4,36,5,'A',1,'Assignment 1: Recurrence Relations & Sorting Complexity','Solve recurrence relations using Master Theorem and implement Quick Sort with median-of-three pivot.','Submit typed PDF with code and recurrence derivations.',NULL,'2026-11-27','2026-12-11',100.00,1,'Published','2026-11-27 04:46:56');
/*!40000 ALTER TABLE `assignments` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `attendance`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `attendance` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `faculty_id` int(11) NOT NULL,
  `timetable_id` int(11) DEFAULT NULL,
  `attendance_date` date NOT NULL,
  `lecture_slot` varchar(50) NOT NULL,
  `status` enum('Present','Absent','Late','Leave') NOT NULL DEFAULT 'Present',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `remarks` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_student_lecture_att` (`student_id`,`subject_id`,`attendance_date`,`lecture_slot`),
  KEY `fk_att_subject` (`subject_id`),
  KEY `fk_att_faculty` (`faculty_id`),
  CONSTRAINT `fk_att_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `faculty` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_att_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_att_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `attendance` WRITE;
/*!40000 ALTER TABLE `attendance` DISABLE KEYS */;
/*!40000 ALTER TABLE `attendance` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `attendance_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `attendance_records` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `faculty_id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `semester` int(11) NOT NULL,
  `division` varchar(10) NOT NULL,
  `attendance_date` date NOT NULL,
  `lecture_slot` varchar(50) DEFAULT NULL,
  `topic_covered` varchar(255) DEFAULT NULL,
  `total_students` int(11) DEFAULT 0,
  `present_count` int(11) DEFAULT 0,
  `absent_count` int(11) DEFAULT 0,
  `leave_count` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_att_records` (`faculty_id`,`subject_id`,`semester`,`division`,`attendance_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `attendance_records` WRITE;
/*!40000 ALTER TABLE `attendance_records` DISABLE KEYS */;
/*!40000 ALTER TABLE `attendance_records` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `e_contents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `e_contents` (
  `content_id` int(11) NOT NULL AUTO_INCREMENT,
  `faculty_id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `semester` int(11) NOT NULL,
  `division` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'A',
  `unit_number` int(11) NOT NULL DEFAULT 1,
  `category` varchar(60) NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `file_path` varchar(500) DEFAULT NULL,
  `file_type` varchar(30) DEFAULT NULL,
  `video_url` varchar(500) DEFAULT NULL,
  `visibility_status` enum('Draft','Published') NOT NULL DEFAULT 'Draft',
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`content_id`),
  KEY `idx_content_scope` (`subject_id`,`semester`,`division`,`unit_number`,`visibility_status`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `e_contents` WRITE;
/*!40000 ALTER TABLE `e_contents` DISABLE KEYS */;
INSERT INTO `e_contents` VALUES (1,4,1,6,'A',1,'Lecture Notes','Unit 1: Query Optimization and Indexing Complete Notes','Detailed notes on B+ Trees, Hash Indexes and Cost-based Query Execution Plans.','uploads/materials/sample_notes.pdf','pdf',NULL,'Published','2026-11-27 04:35:15','2026-11-27 04:35:15'),(2,4,1,6,'A',1,'Presentation (PPT)','Unit 1: Advanced Relational Algebra & Query Trees Slides','Official classroom presentation slide deck for Chapter 1.','uploads/ppt_notes/sample_slides.pptx','pptx',NULL,'Published','2026-11-27 04:35:15','2026-11-27 04:35:15'),(3,4,5,1,'A',1,'Lecture Notes','Unit 1: Differential Calculus Complete Formula Handbook','Core limits, continuous functions and derivatives formula sheet.','uploads/materials/calculus_notes.pdf','pdf',NULL,'Published','2026-11-27 04:35:15','2026-11-27 04:35:15'),(4,4,5,1,'A',1,'Presentation (PPT)','Unit 1: Limits & Continuity Slide Presentation','Classroom slide deck covering theorems and worked examples.','uploads/ppt_notes/calculus_slides.pptx','pptx',NULL,'Published','2026-11-27 04:35:15','2026-11-27 04:35:15'),(5,4,36,5,'A',1,'Presentation (PPT)','Unit 1: Asymptotic Notations & Divide-and-Conquer Slides','Classroom presentation deck on Big-O, Theta, Omega and Merge Sort analysis.','uploads/ppt_notes/daa_unit1_slides.pptx','pptx',NULL,'Published','2026-11-27 04:46:56','2026-11-27 04:46:56'),(6,4,38,5,'A',1,'Presentation (PPT)','Unit 1: Introduction to AI Agents & State Space Search Slides','Official PowerPoint lecture slides on BFS, DFS, and A* heuristic search.','uploads/ppt_notes/ai_unit1_slides.pptx','pptx',NULL,'Published','2026-11-27 04:46:56','2026-11-27 04:46:56'),(7,5,35,5,'A',1,'Lecture Notes','Unit 1: 8085 Microprocessor Architecture & Pin Diagram Notes','Handwritten comprehensive notes covering registers, bus structure and ALU.','uploads/materials/micro_unit1_notes.pdf','pdf',NULL,'Published','2026-11-27 04:46:56','2026-11-27 04:46:56'),(8,5,37,5,'A',1,'Lecture Notes','Unit 1: C# & .NET Core Framework Architecture Notes','Complete study guide on CLR, CTS, Garbage Collection and OOP in C#.','uploads/materials/dotnet_unit1_notes.pdf','pdf',NULL,'Published','2026-11-27 04:46:56','2026-11-27 04:46:56');
/*!40000 ALTER TABLE `e_contents` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `examination_results`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `examination_results` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `semester` int(11) NOT NULL,
  `exam_type` enum('Mid-Semester','Remedial','End-Semester') NOT NULL DEFAULT 'Mid-Semester',
  `exam_year` int(11) NOT NULL,
  `marks_obtained` decimal(5,2) NOT NULL DEFAULT 0.00,
  `max_marks` decimal(5,2) NOT NULL DEFAULT 100.00,
  `grade` varchar(5) DEFAULT NULL,
  `status` enum('Pass','Fail') NOT NULL DEFAULT 'Pass',
  `remarks` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_student_exam` (`student_id`,`subject_id`,`exam_type`,`exam_year`),
  KEY `idx_res_student` (`student_id`,`semester`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `examination_results` WRITE;
/*!40000 ALTER TABLE `examination_results` DISABLE KEYS */;
INSERT INTO `examination_results` VALUES (1,6,5,1,'Mid-Semester',2025,86.00,100.00,'AA','Pass',NULL,'2026-11-25 14:08:12'),(2,6,6,1,'Mid-Semester',2025,73.00,100.00,'BB','Pass',NULL,'2026-11-25 14:08:12'),(3,6,7,1,'Mid-Semester',2025,90.00,100.00,'AA','Pass',NULL,'2026-11-25 14:08:12'),(4,7,35,5,'Mid-Semester',2025,76.00,100.00,'AB','Pass',NULL,'2026-11-25 14:08:12'),(5,7,36,5,'Mid-Semester',2025,81.00,100.00,'AB','Pass',NULL,'2026-11-25 14:08:12'),(6,7,37,5,'Mid-Semester',2025,86.00,100.00,'AA','Pass',NULL,'2026-11-25 14:08:12'),(7,8,1,6,'Mid-Semester',2025,80.00,100.00,'AB','Pass',NULL,'2026-11-25 14:08:12'),(8,8,2,6,'Mid-Semester',2025,91.00,100.00,'AA','Pass',NULL,'2026-11-25 14:08:12'),(9,8,3,6,'Mid-Semester',2025,83.00,100.00,'AB','Pass',NULL,'2026-11-25 14:08:12');
/*!40000 ALTER TABLE `examination_results` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `faculty`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `faculty` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `faculty_code` varchar(50) NOT NULL,
  `designation` varchar(100) NOT NULL,
  `qualification` varchar(100) NOT NULL DEFAULT 'M.Tech / Ph.D',
  `department` varchar(100) NOT NULL DEFAULT 'Computer Engineering',
  `phone` varchar(20) DEFAULT NULL,
  `cabin_no` varchar(50) DEFAULT NULL,
  `first_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) DEFAULT NULL,
  `name` varchar(150) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `specialization` varchar(150) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `account_status` varchar(20) NOT NULL DEFAULT 'Active',
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`),
  UNIQUE KEY `faculty_code` (`faculty_code`),
  CONSTRAINT `fk_faculty_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `faculty` WRITE;
/*!40000 ALTER TABLE `faculty` DISABLE KEYS */;
INSERT INTO `faculty` VALUES (3,0,'4203','Assistant Professor','M.Tech / Ph.D','Computer Engineering','1234567890',NULL,'Amit','Patel','Amit Patel','amit.patel@marwadi.edu.in',NULL,NULL,'Active'),(4,4,'4201','Associate Professor','M.Tech / Ph.D','Computer Engineering','9876543210',NULL,'Rajesh','Sharma','Prof. Rajesh Sharma','rajesh.sharma@marwadi.edu.in',NULL,NULL,'Active'),(5,5,'4202','Associate Professor','M.Tech / Ph.D','Computer Engineering','9876543210',NULL,'Priya','Mehta','Prof. Priya Mehta','priya.mehta@marwadi.edu.in',NULL,NULL,'Active'),(6,6,'4204','Assistant Professor','M.Tech / Ph.D','Computer Engineering','1234567899',NULL,'shakti','maheta','shakti maheta','shakti.maheta@marwadiuniversity.edu.in','AI','$2y$10$EMTpYD4uHOcUGiOqpYCL3ugZ.cfMo0go1oM7fgnrNU4IznfEuv5Vu','Active'),(7,8,'4205','Assistant Professor','M.Tech / Ph.D','Computer Engineering','2132121245',NULL,'reshma','sunil','reshma sunil','reshma@marwadiuniversity.edu.in','','$2y$10$FQJph3uyI7g33r6kmuGFouRh/xNc1zhvz5j33Yi/yoPCWytTbViym','Active');
/*!40000 ALTER TABLE `faculty` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `faculty_placement_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `faculty_placement_permissions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `faculty_id` int(11) NOT NULL,
  `can_create` tinyint(1) NOT NULL DEFAULT 0,
  `can_edit` tinyint(1) NOT NULL DEFAULT 0,
  `can_manage_status` tinyint(1) NOT NULL DEFAULT 1,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `faculty_id` (`faculty_id`),
  CONSTRAINT `fk_fpp_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `faculty` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `faculty_placement_permissions` WRITE;
/*!40000 ALTER TABLE `faculty_placement_permissions` DISABLE KEYS */;
/*!40000 ALTER TABLE `faculty_placement_permissions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `faculty_subjects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `faculty_subjects` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `faculty_id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `semester` int(11) NOT NULL,
  `division` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'A',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_faculty_subject_scope` (`faculty_id`,`subject_id`,`semester`,`division`),
  KEY `idx_subject_scope` (`subject_id`,`semester`,`division`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `faculty_subjects` WRITE;
/*!40000 ALTER TABLE `faculty_subjects` DISABLE KEYS */;
INSERT INTO `faculty_subjects` VALUES (1,4,1,6,'A','2026-11-26 14:55:46'),(2,4,2,6,'A','2026-11-26 14:55:46'),(3,4,3,6,'B','2026-11-26 14:55:46'),(4,5,4,6,'A','2026-11-26 14:55:46'),(5,5,5,1,'A','2026-11-26 14:55:46'),(6,3,6,1,'A','2026-11-26 14:55:46'),(7,3,7,1,'B','2026-11-26 14:55:46'),(8,4,36,5,'A','2026-11-27 04:46:56'),(9,4,38,5,'A','2026-11-27 04:46:56'),(10,5,35,5,'A','2026-11-27 04:46:56'),(11,5,37,5,'A','2026-11-27 04:46:56');
/*!40000 ALTER TABLE `faculty_subjects` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `sender_type` enum('student','faculty','admin') NOT NULL,
  `sender_id` int(11) NOT NULL,
  `receiver_type` enum('student','faculty','admin') NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `subject` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_msg_receiver` (`receiver_type`,`receiver_id`,`is_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `messages` WRITE;
/*!40000 ALTER TABLE `messages` DISABLE KEYS */;
/*!40000 ALTER TABLE `messages` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_type` enum('student','faculty','admin','all') NOT NULL DEFAULT 'all',
  `user_id` int(11) DEFAULT NULL,
  `semester` varchar(50) DEFAULT NULL,
  `division` varchar(50) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `notification_type` varchar(50) NOT NULL DEFAULT 'general',
  `reference_id` int(11) DEFAULT NULL,
  `reference_url` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_by` int(11) DEFAULT NULL,
  `creator_role` varchar(20) DEFAULT 'admin',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_notif_user` (`user_type`,`user_id`,`is_read`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` VALUES (1,'student',NULL,NULL,NULL,'New Assignment Uploaded','Your subject faculty has published a new assignment. Check the assignments section.','assignment',NULL,'/CEDMS/auth/learning_subject.php',1,NULL,'admin','2026-11-25 14:08:12'),(2,'student',NULL,NULL,NULL,'Academic Calendar Updated','The mid-semester examination schedule has been officially released.','calendar',NULL,'/CEDMS/students/academic_calendar.php',1,NULL,'admin','2026-11-25 14:08:12'),(3,'faculty',NULL,NULL,NULL,'Placement Drive Notice','A new placement drive has been added by Placement Coordinator.','placement',NULL,'/CEDMS/faculty/placement_drives.php',0,NULL,'admin','2026-11-25 14:08:12'),(4,'all',NULL,NULL,NULL,'Department Portal Upgraded','Welcome to the upgraded Computer Engineering Management System with complete faculty and student suites.','system',NULL,'/CEDMS/dashboard.php',1,NULL,'admin','2026-11-25 14:08:12');
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `placement_applications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `placement_applications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `placement_id` int(11) DEFAULT NULL,
  `student_id` int(11) NOT NULL,
  `application_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` varchar(30) NOT NULL DEFAULT 'Applied',
  `remarks` text DEFAULT NULL,
  `applied_at` timestamp NULL DEFAULT current_timestamp(),
  `drive_id` int(11) DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_placement_student` (`placement_id`,`student_id`),
  KEY `fk_pa_student` (`student_id`),
  CONSTRAINT `fk_pa_placement` FOREIGN KEY (`placement_id`) REFERENCES `placement_drives` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pa_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `placement_applications` WRITE;
/*!40000 ALTER TABLE `placement_applications` DISABLE KEYS */;
INSERT INTO `placement_applications` VALUES (4,1,7,'2026-11-19 05:41:05','Applied',NULL,'2026-11-19 05:41:05',NULL,'2026-11-25 13:06:37'),(5,NULL,8,'2026-11-25 16:27:18','Applied',NULL,'2026-11-25 16:27:18',2,'2026-11-25 16:27:18');
/*!40000 ALTER TABLE `placement_applications` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `placement_documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `placement_documents` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `drive_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `file_type` varchar(50) DEFAULT NULL,
  `uploaded_by` int(11) NOT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_pd_drive` (`drive_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `placement_documents` WRITE;
/*!40000 ALTER TABLE `placement_documents` DISABLE KEYS */;
/*!40000 ALTER TABLE `placement_documents` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `placement_drive_managers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `placement_drive_managers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `placement_id` int(11) NOT NULL,
  `faculty_id` int(11) NOT NULL,
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_drive_manager` (`placement_id`,`faculty_id`),
  KEY `fk_pdm_faculty` (`faculty_id`),
  CONSTRAINT `fk_pdm_drive` FOREIGN KEY (`placement_id`) REFERENCES `placement_drives` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pdm_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `faculty` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `placement_drive_managers` WRITE;
/*!40000 ALTER TABLE `placement_drive_managers` DISABLE KEYS */;
/*!40000 ALTER TABLE `placement_drive_managers` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `placement_drives`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `placement_drives` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `company_name` varchar(150) NOT NULL,
  `job_role` varchar(150) NOT NULL,
  `package_lpa` decimal(5,2) NOT NULL,
  `eligibility_criteria` text NOT NULL,
  `drive_date` date NOT NULL,
  `venue` varchar(150) NOT NULL,
  `application_deadline` date NOT NULL,
  `status` enum('Upcoming','Ongoing','Completed') DEFAULT 'Upcoming',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `company_logo` varchar(500) DEFAULT NULL,
  `job_description` text DEFAULT NULL,
  `required_skills` text DEFAULT NULL,
  `minimum_cgpa` decimal(4,2) NOT NULL DEFAULT 0.00,
  `eligible_branch` varchar(120) DEFAULT 'Computer Engineering',
  `eligible_semester` varchar(80) DEFAULT NULL,
  `minimum_10th_percentage` decimal(5,2) DEFAULT NULL,
  `minimum_12th_percentage` decimal(5,2) DEFAULT NULL,
  `backlogs_allowed` tinyint(1) NOT NULL DEFAULT 0,
  `job_location` varchar(180) DEFAULT NULL,
  `salary_package` varchar(100) DEFAULT NULL,
  `employment_type` varchar(80) DEFAULT NULL,
  `application_start_date` date DEFAULT NULL,
  `interview_details` text DEFAULT NULL,
  `company_website` varchar(500) DEFAULT NULL,
  `application_instructions` text DEFAULT NULL,
  `drive_status` varchar(20) NOT NULL DEFAULT 'Upcoming',
  `created_by` int(11) NOT NULL DEFAULT 1,
  `created_role` varchar(20) NOT NULL DEFAULT 'admin',
  `drive_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_placement_drives_drive_id` (`drive_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `placement_drives` WRITE;
/*!40000 ALTER TABLE `placement_drives` DISABLE KEYS */;
INSERT INTO `placement_drives` VALUES (1,'Tata Consultancy Services','Systems Engineer (Digital)',7.00,'Minimum 6.5 CPI in CE/IT, No active backlogs','2026-10-25','Auditorium - MU Main Campus','2026-10-20','Upcoming','2026-10-13 15:26:39',NULL,NULL,NULL,0.00,'Computer Engineering',NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Upcoming',1,'admin',1),(2,'InfoSys Technologies','Specialist Programmer',9.50,'Minimum 7.0 CPI in CE/IT','2026-11-05','CE Department Seminar Hall','2026-10-30','Upcoming','2026-10-13 15:26:39',NULL,NULL,NULL,0.00,'Computer Engineering',NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Upcoming',1,'admin',2);
/*!40000 ALTER TABLE `placement_drives` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `placement_experiences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `placement_experiences` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `drive_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `rounds_cleared` varchar(100) NOT NULL,
  `interview_experience` text NOT NULL,
  `tips` text DEFAULT NULL,
  `offer_status` enum('Selected','Not Selected','Waiting Result') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_exp_drive` (`drive_id`),
  KEY `fk_exp_student` (`student_id`),
  CONSTRAINT `fk_exp_drive` FOREIGN KEY (`drive_id`) REFERENCES `placement_drives` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_exp_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `placement_experiences` WRITE;
/*!40000 ALTER TABLE `placement_experiences` DISABLE KEYS */;
/*!40000 ALTER TABLE `placement_experiences` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `placement_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `placement_permissions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `faculty_id` int(11) NOT NULL,
  `can_manage_placements` tinyint(1) NOT NULL DEFAULT 0,
  `assigned_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `faculty_id` (`faculty_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `placement_permissions` WRITE;
/*!40000 ALTER TABLE `placement_permissions` DISABLE KEYS */;
INSERT INTO `placement_permissions` VALUES (1,6,1,1,'2026-11-25 13:42:01');
/*!40000 ALTER TABLE `placement_permissions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `placements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `placements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `company_name` varchar(150) NOT NULL,
  `drive_date` date NOT NULL,
  `package_lpa` decimal(6,2) NOT NULL,
  `min_cgpa` decimal(3,2) DEFAULT NULL,
  `eligibility_criteria` text DEFAULT NULL,
  `description` text DEFAULT NULL,
  `status` enum('Upcoming','Ongoing','Completed') DEFAULT 'Upcoming',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `company_logo` varchar(500) DEFAULT NULL,
  `job_role` varchar(180) DEFAULT NULL,
  `job_description` text DEFAULT NULL,
  `required_skills` text DEFAULT NULL,
  `eligible_branch` varchar(120) DEFAULT NULL,
  `eligible_semester` varchar(80) DEFAULT NULL,
  `application_start_date` date DEFAULT NULL,
  `application_deadline` date DEFAULT NULL,
  `job_location` varchar(180) DEFAULT NULL,
  `employment_type` varchar(80) DEFAULT NULL,
  `interview_details` text DEFAULT NULL,
  `company_website` varchar(500) DEFAULT NULL,
  `application_instructions` text DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `placements` WRITE;
/*!40000 ALTER TABLE `placements` DISABLE KEYS */;
INSERT INTO `placements` VALUES (1,'tcs','2026-11-19',7.90,7.00,'10th and 12th 65% above and no backlogs in the whole university careears','apttitude , hr , interview,gd,technical','Upcoming','2026-11-18 16:41:08',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL);
/*!40000 ALTER TABLE `placements` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `question_papers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `question_papers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `subject_id` int(11) NOT NULL,
  `semester` int(11) NOT NULL,
  `exam_type` enum('Mid-Semester','Remedial','End-Semester') NOT NULL DEFAULT 'Mid-Semester',
  `exam_year` int(11) NOT NULL,
  `exam_month` varchar(20) DEFAULT NULL,
  `title` varchar(200) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `uploaded_by` int(11) NOT NULL,
  `uploaded_role` varchar(20) NOT NULL DEFAULT 'faculty',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_qp_sub` (`subject_id`,`semester`,`exam_type`,`exam_year`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `question_papers` WRITE;
/*!40000 ALTER TABLE `question_papers` DISABLE KEYS */;
INSERT INTO `question_papers` VALUES (1,5,1,'Mid-Semester',2025,'March','Mid-Sem Examination Paper - March 2025','uploads/question_papers/sample_mid_sem.pdf',1,'faculty','2026-11-25 14:08:12'),(2,5,1,'End-Semester',2024,'November','End-Sem University Question Paper - Winter 2024','uploads/question_papers/sample_end_sem.pdf',1,'faculty','2026-11-25 14:08:12'),(3,6,1,'Mid-Semester',2025,'March','Mid-Sem Examination Paper - March 2025','uploads/question_papers/sample_mid_sem.pdf',1,'faculty','2026-11-25 14:08:12'),(4,6,1,'End-Semester',2024,'November','End-Sem University Question Paper - Winter 2024','uploads/question_papers/sample_end_sem.pdf',1,'faculty','2026-11-25 14:08:12'),(5,7,1,'Mid-Semester',2025,'March','Mid-Sem Examination Paper - March 2025','uploads/question_papers/sample_mid_sem.pdf',1,'faculty','2026-11-25 14:08:12'),(6,7,1,'End-Semester',2024,'November','End-Sem University Question Paper - Winter 2024','uploads/question_papers/sample_end_sem.pdf',1,'faculty','2026-11-25 14:08:12');
/*!40000 ALTER TABLE `question_papers` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `students`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `students` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `enrollment_no` varchar(50) NOT NULL,
  `semester` tinyint(4) NOT NULL DEFAULT 1,
  `division` varchar(10) NOT NULL DEFAULT 'A',
  `batch` varchar(20) NOT NULL DEFAULT '2024-2028',
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `first_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) DEFAULT NULL,
  `name` varchar(150) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `gender` varchar(20) DEFAULT 'Male',
  `dob` date DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `cgpa` decimal(4,2) DEFAULT NULL,
  `tenth_percentage` decimal(5,2) DEFAULT NULL,
  `twelfth_percentage` decimal(5,2) DEFAULT NULL,
  `backlogs_count` int(11) NOT NULL DEFAULT 0,
  `account_status` varchar(20) NOT NULL DEFAULT 'Active',
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`),
  UNIQUE KEY `enrollment_no` (`enrollment_no`),
  CONSTRAINT `fk_students_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `students` WRITE;
/*!40000 ALTER TABLE `students` DISABLE KEYS */;
INSERT INTO `students` VALUES (6,2,'92420103001',1,'A','2024-2028','1242544445','daman','heny','patel','heny patel','heny.patel@marwadiuniversity.ac.in','Male','2006-12-12','$2y$10$C0R7RWFwNFWYCOmDbZWCI.utTi3./R1L7oCzma1YyzZp8jUEkHZIG',NULL,NULL,NULL,0,'Active'),(7,3,'92420103002',5,'A','2024-2028','0924563178','surat','radhesh','bhuva','radhesh bhuva','radheshbhuva@marwadiuniversity.ac.in','Male','2006-07-07','$2y$10$FEw.dwQSnMZMixkQNvNMa.dMhzYRQsnj13Fd0muOySmUVEJCa/3Y2',NULL,NULL,NULL,0,'Active'),(8,7,'92420103003',6,'A','2024-2028','1234569877','xyzzzz','kushal','nanda','kushal nanda','kushal.nanda@marwadiuniversity.ac.in','Male','2006-09-06','$2y$10$PB5F5aTGPatVKGFofnSG1OrvhVaIMKuZdZEcBbGSEr/9An.LF7QRG',NULL,NULL,NULL,0,'Active');
/*!40000 ALTER TABLE `students` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `study_materials`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `study_materials` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `subject_id` int(11) NOT NULL,
  `faculty_id` int(11) NOT NULL,
  `semester` tinyint(4) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `file_size` int(11) NOT NULL,
  `file_type` varchar(100) NOT NULL,
  `file_data` longblob DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_mat_subject` (`subject_id`),
  KEY `fk_mat_faculty` (`faculty_id`),
  CONSTRAINT `fk_mat_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `faculty` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_mat_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `study_materials` WRITE;
/*!40000 ALTER TABLE `study_materials` DISABLE KEYS */;
/*!40000 ALTER TABLE `study_materials` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `subject_registrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `subject_registrations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `semester` tinyint(4) NOT NULL,
  `registered_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('Enrolled','Approved','Dropped') DEFAULT 'Enrolled',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_student_subject` (`student_id`,`subject_id`),
  KEY `fk_sr_subject` (`subject_id`),
  CONSTRAINT `fk_sr_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sr_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `subject_registrations` WRITE;
/*!40000 ALTER TABLE `subject_registrations` DISABLE KEYS */;
/*!40000 ALTER TABLE `subject_registrations` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `subjects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `subjects` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `subject_code` varchar(20) NOT NULL,
  `subject_name` varchar(150) NOT NULL,
  `semester` tinyint(4) NOT NULL,
  `credits` tinyint(4) NOT NULL DEFAULT 4,
  `faculty_id` int(11) DEFAULT NULL,
  `type` enum('Theory','Practical') DEFAULT 'Theory',
  PRIMARY KEY (`id`),
  UNIQUE KEY `subject_code` (`subject_code`),
  KEY `idx_subjects_sem` (`semester`),
  KEY `fk_subject_faculty` (`faculty_id`),
  CONSTRAINT `fk_subject_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `faculty` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=50 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `subjects` WRITE;
/*!40000 ALTER TABLE `subjects` DISABLE KEYS */;
INSERT INTO `subjects` VALUES (1,'01CE0601','Advanced Database Systems',6,4,NULL,'Theory'),(2,'01CE0602','Web Development Technologies',6,4,NULL,'Theory'),(3,'01CE0603','Machine Learning & AI',6,4,NULL,'Theory'),(4,'01CE0604','Software Engineering & Agile',6,3,NULL,'Theory'),(5,'01MA0106','Calculus',1,4,NULL,'Theory'),(6,'01CE2101','Computer Programming',1,4,NULL,'Theory'),(7,'01CE2102','Computer Workshop',1,2,NULL,'Theory'),(8,'01EE2101','Basics of Electrical and Electronics Engineering',1,3,NULL,'Theory'),(9,'01EC1102','Digital Electronics',1,3,NULL,'Theory'),(10,'01CR1103','Value Education',1,2,NULL,'Theory'),(11,'01GS0103','Indian Constitution',1,2,NULL,'Theory'),(12,'01CR0105','Verbal Ability - 1',1,2,NULL,'Theory'),(13,'01MA1104','Linear Algebra',2,4,NULL,'Theory'),(14,'01CE0104','Object Oriented Programming',2,4,NULL,'Theory'),(15,'01CE0105','Database Management System',2,4,NULL,'Theory'),(16,'01ME0106','3D Modeling and Printing',2,2,NULL,'Theory'),(17,'01CE0106','Prompt Engineering',2,2,NULL,'Theory'),(18,'01SL1104','Professional Communication',2,2,NULL,'Theory'),(19,'01EN2101','Basics of Environmental Studies',2,2,NULL,'Theory'),(20,'01CR0104','Professional Ethics',2,2,NULL,'Theory'),(21,'01CR0106','Verbal Ability - 2',2,2,NULL,'Theory'),(22,'01CE0309','Probability and Statistics',3,4,NULL,'Theory'),(23,'01CE1301','Data Structure',3,4,NULL,'Theory'),(24,'01CE0310','Advance Database Management System',3,4,NULL,'Theory'),(25,'01CE0306','Web Technology',3,4,NULL,'Theory'),(26,'01CE0308','Advance Java Technology',3,4,NULL,'Theory'),(27,'01CR0303','Quantitative and Logical Ability - 1',3,2,NULL,'Theory'),(28,'01CE0409','Discrete Mathematics',4,4,NULL,'Theory'),(29,'01CE1401','Operating System',4,4,NULL,'Theory'),(30,'01CE1402','Computer Organization and Architecture',4,4,NULL,'Theory'),(31,'01CE0410','Computer Network',4,4,NULL,'Theory'),(32,'01CE0413','Python for Data Science and AI Applications',4,4,NULL,'Theory'),(33,'01CE1412','Advance Web Technology',4,4,NULL,'Theory'),(34,'01CR0402','Quantitative and Logical Ability - 2',4,2,NULL,'Theory'),(35,'01CE0509','Fundamentals of Microprocessors',5,4,NULL,'Theory'),(36,'01CE1503','Design and Analysis of Algorithm',5,4,NULL,'Theory'),(37,'01CE1523','.NET Technologies',5,4,NULL,'Theory'),(38,'01CE0525','Artificial Intelligence',5,4,NULL,'Theory'),(39,'01CE05XX-E1','Program Elective - 1',5,4,NULL,'Theory'),(40,'01CE05XX-E2','Program Elective - 2',5,4,NULL,'Theory'),(41,'01CR0503','Quantitative and Logical Ability - 3',5,2,NULL,'Theory'),(42,'01CE0607','Software Engineering',6,4,NULL,'Theory'),(43,'01CE1608','Theory of Computation',6,4,NULL,'Theory'),(44,'01CE0617','Machine Learning',6,4,NULL,'Theory'),(45,'01CE0619','Information and Network Security',6,4,NULL,'Theory'),(46,'01CE06XX-E3','Program Elective - 3',6,4,NULL,'Theory'),(47,'01CE06XX-E4','Program Elective - 4',6,4,NULL,'Theory'),(48,'01CE0609','Mini Project',6,2,NULL,'Theory'),(49,'01CR0602','Quantitative Aptitude and Verbal Ability',6,2,NULL,'Theory');
/*!40000 ALTER TABLE `subjects` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `timetable`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `timetable` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `day_of_week` enum('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday') NOT NULL,
  `semester` tinyint(4) NOT NULL,
  `division` varchar(5) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `faculty_id` int(11) NOT NULL,
  `room_no` varchar(50) NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `classroom` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_division_slot` (`day_of_week`,`semester`,`division`,`start_time`),
  UNIQUE KEY `uk_faculty_slot` (`day_of_week`,`faculty_id`,`start_time`),
  UNIQUE KEY `uk_room_slot` (`day_of_week`,`room_no`,`start_time`),
  KEY `fk_tt_subject` (`subject_id`),
  KEY `fk_tt_faculty` (`faculty_id`),
  CONSTRAINT `fk_tt_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `faculty` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tt_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=39 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `timetable` WRITE;
/*!40000 ALTER TABLE `timetable` DISABLE KEYS */;
INSERT INTO `timetable` VALUES (9,'Monday',4,'A',28,3,'CE-101','09:00:00','10:00:00','CE-101'),(10,'Monday',4,'A',29,4,'CE-101','10:00:00','11:00:00','CE-101'),(11,'Monday',4,'A',30,5,'Lab-3','11:15:00','12:15:00','Lab-3'),(12,'Monday',4,'A',31,3,'Lab-3','12:15:00','01:15:00','Lab-3'),(13,'Monday',4,'A',32,4,'CE-102','02:00:00','03:00:00','CE-102'),(14,'Monday',4,'A',33,5,'CE-102','03:00:00','04:00:00','CE-102'),(15,'Tuesday',4,'A',34,3,'CE-101','09:00:00','10:00:00','CE-101'),(16,'Tuesday',4,'A',28,4,'CE-101','10:00:00','11:00:00','CE-101'),(17,'Tuesday',4,'A',29,5,'Lab-3','11:15:00','12:15:00','Lab-3'),(18,'Tuesday',4,'A',30,3,'Lab-3','12:15:00','01:15:00','Lab-3'),(19,'Tuesday',4,'A',31,4,'CE-102','02:00:00','03:00:00','CE-102'),(20,'Tuesday',4,'A',32,5,'CE-102','03:00:00','04:00:00','CE-102'),(21,'Wednesday',4,'A',33,3,'CE-101','09:00:00','10:00:00','CE-101'),(22,'Wednesday',4,'A',34,4,'CE-101','10:00:00','11:00:00','CE-101'),(23,'Wednesday',4,'A',28,5,'Lab-3','11:15:00','12:15:00','Lab-3'),(24,'Wednesday',4,'A',29,3,'Lab-3','12:15:00','01:15:00','Lab-3'),(25,'Wednesday',4,'A',30,4,'CE-102','02:00:00','03:00:00','CE-102'),(26,'Wednesday',4,'A',31,5,'CE-102','03:00:00','04:00:00','CE-102'),(27,'Thursday',4,'A',32,3,'CE-101','09:00:00','10:00:00','CE-101'),(28,'Thursday',4,'A',33,4,'CE-101','10:00:00','11:00:00','CE-101'),(29,'Thursday',4,'A',34,5,'Lab-3','11:15:00','12:15:00','Lab-3'),(30,'Thursday',4,'A',28,3,'Lab-3','12:15:00','01:15:00','Lab-3'),(31,'Thursday',4,'A',29,4,'CE-102','02:00:00','03:00:00','CE-102'),(32,'Thursday',4,'A',30,5,'CE-102','03:00:00','04:00:00','CE-102'),(33,'Friday',4,'A',31,3,'CE-101','09:00:00','10:00:00','CE-101'),(34,'Friday',4,'A',32,4,'CE-101','10:00:00','11:00:00','CE-101'),(35,'Friday',4,'A',33,5,'Lab-3','11:15:00','12:15:00','Lab-3'),(36,'Friday',4,'A',34,3,'Lab-3','12:15:00','01:15:00','Lab-3'),(37,'Friday',4,'A',28,4,'CE-102','02:00:00','03:00:00','CE-102'),(38,'Friday',4,'A',29,5,'CE-102','03:00:00','04:00:00','CE-102');
/*!40000 ALTER TABLE `timetable` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `identifier` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','faculty','student') NOT NULL,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `full_name` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `identifier` (`identifier`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_users_role` (`role`),
  KEY `idx_users_identifier` (`identifier`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'ADMIN001','admin@marwadi.edu.in','$2y$10$ZlgJ0FmN0IdjGjN4Yq4ooe9tjVUkWxp9nm8Ygu2MMwIzDKMwW96ae','admin','Active','System Administrator','2026-10-13 17:05:18'),(2,'92420103001','kishan.dave@marwadi.edu.in','$2y$10$RS.9PV1ZFCsSsM.Mk4Hzbu0CxbRr75hH3Raq9vKTQ7ZaLi/1OyTJu','student','Active','Kishan Dave','2026-10-13 17:09:19'),(3,'92420103002','aayushi.shah@marwadi.edu.in','$2y$10$Yf3jRmxOaL.Hb38Psp2Vie1SAxCkUIj2n6SpJ3ZFpypoIXrVUi8bS','student','Active','Aayushi Shah','2026-10-13 17:10:04'),(4,'4201','rajesh.sharma@marwadi.edu.in','$2y$10$rshMyhe7326q5AyM2XZXwODOmjXacKY2bJ/910sq9UVgc0XkzSYwq','faculty','Active','Prof. Rajesh Sharma','2026-10-13 17:10:51'),(5,'4202','priya.mehta@marwadi.edu.in','$2y$10$dQAWituIN9qsXF.xlE4rYOwCqQnr2lVrKt/iR8g2MY2oxgfbQTbTm','faculty','Active','Prof. Priya Mehta','2026-10-13 17:11:02'),(6,'4204','shakti.maheta@marwadiuniversity.edu.in','$2y$10$EMTpYD4uHOcUGiOqpYCL3ugZ.cfMo0go1oM7fgnrNU4IznfEuv5Vu','faculty','Active','Prof. shakti maheta','2026-11-18 16:53:47'),(7,'92420103003','kushal.nanda@marwadiuniversity.ac.in','$2y$10$PB5F5aTGPatVKGFofnSG1OrvhVaIMKuZdZEcBbGSEr/9An.LF7QRG','student','Active','kushal nanda','2026-11-25 12:54:17'),(8,'4205','reshma@marwadiuniversity.edu.in','$2y$10$FQJph3uyI7g33r6kmuGFouRh/xNc1zhvz5j33Yi/yoPCWytTbViym','faculty','Active','Prof. reshma sunil','2026-11-25 12:55:18');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

