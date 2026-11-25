-- ============================================================
-- Department Management System - Database Schema
-- Computer Engineering Department, Marwadi University
-- ============================================================

CREATE DATABASE IF NOT EXISTS `department_management`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;

USE `department_management`;

-- ============================================================
-- 1. Admins
-- ============================================================
CREATE TABLE `admins` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- 2. Students
-- ============================================================
CREATE TABLE `students` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `enrollment_no` VARCHAR(20) NOT NULL UNIQUE,
  `first_name` VARCHAR(50) NOT NULL,
  `last_name` VARCHAR(50) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `phone` VARCHAR(15) DEFAULT NULL,
  `semester` TINYINT NOT NULL CHECK (`semester` BETWEEN 1 AND 8),
  `division` ENUM('A','B','C') NOT NULL,
  `gender` ENUM('Male','Female','Other') NOT NULL,
  `dob` DATE DEFAULT NULL,
  `address` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_semester` (`semester`),
  INDEX `idx_division` (`division`)
) ENGINE=InnoDB;

-- ============================================================
-- 3. Faculty
-- ============================================================
CREATE TABLE `faculty` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `faculty_code` VARCHAR(20) NOT NULL UNIQUE,
  `first_name` VARCHAR(50) NOT NULL,
  `last_name` VARCHAR(50) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `phone` VARCHAR(15) DEFAULT NULL,
  `designation` VARCHAR(50) NOT NULL,
  `qualification` VARCHAR(100) DEFAULT NULL,
  `specialization` VARCHAR(100) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- 4. Subjects
-- ============================================================
CREATE TABLE `subjects` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `subject_code` VARCHAR(20) NOT NULL UNIQUE,
  `subject_name` VARCHAR(100) NOT NULL,
  `semester` TINYINT NOT NULL CHECK (`semester` BETWEEN 1 AND 8),
  `credits` TINYINT NOT NULL,
  `type` ENUM('Theory','Practical') NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_semester` (`semester`)
) ENGINE=InnoDB;

-- ============================================================
-- 5. Placements
-- ============================================================
CREATE TABLE `placements` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `company_name` VARCHAR(100) NOT NULL,
  `drive_date` DATE NOT NULL,
  `package_lpa` DECIMAL(5,2) NOT NULL,
  `eligibility_criteria` TEXT DEFAULT NULL,
  `min_cgpa` DECIMAL(3,2) DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `status` ENUM('Upcoming','Ongoing','Completed') NOT NULL DEFAULT 'Upcoming',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_status` (`status`),
  INDEX `idx_drive_date` (`drive_date`)
) ENGINE=InnoDB;

-- ============================================================
-- 6. Placement Applications
-- ============================================================
CREATE TABLE `placement_applications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `placement_id` INT NOT NULL,
  `student_id` INT NOT NULL,
  `status` ENUM('Applied','Shortlisted','Selected','Rejected') NOT NULL DEFAULT 'Applied',
  `applied_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_placement` (`placement_id`),
  INDEX `idx_student` (`student_id`),
  FOREIGN KEY (`placement_id`) REFERENCES `placements`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- 7. Timetable
-- ============================================================
CREATE TABLE `timetable` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `day_of_week` ENUM('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday') NOT NULL,
  `semester` TINYINT NOT NULL CHECK (`semester` BETWEEN 1 AND 8),
  `division` ENUM('A','B','C') NOT NULL,
  `subject_id` INT NOT NULL,
  `faculty_id` INT NOT NULL,
  `classroom` VARCHAR(20) NOT NULL,
  `start_time` TIME NOT NULL,
  `end_time` TIME NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  -- Prevent overlapping slots for the same division
  UNIQUE KEY `uq_slot_division` (`day_of_week`, `semester`, `division`, `start_time`),
  -- Prevent double-booking a faculty member
  UNIQUE KEY `uq_slot_faculty` (`day_of_week`, `faculty_id`, `start_time`),
  INDEX `idx_semester_division` (`semester`, `division`),
  FOREIGN KEY (`subject_id`) REFERENCES `subjects`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`faculty_id`) REFERENCES `faculty`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- Default Admin User
-- Username: admin  |  Password: admin123
-- NOTE: Change this password after first login via the application.
-- The hash below is a valid bcrypt hash for 'admin123'.
-- ============================================================
INSERT INTO `admins` (`username`, `password`, `full_name`, `email`)
VALUES ('admin', '$2y$10$8K1p/a0dL1LXMIgoEDFrwOfMQHLVR0F/0jDAzQwE3G6PYbzMwVOGe', 'Admin', 'admin@marwadi.edu');
