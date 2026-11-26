<?php
// Database Configuration - Department Management System
$db = @mysqli_connect("localhost", "root", "" , "department_management");

if (!$db) {
    die("Database Connection failed: " . mysqli_connect_error());
}

// Ensure database exists
mysqli_query($db, "CREATE DATABASE IF NOT EXISTS `department_management` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
mysqli_select_db($db, "department_management");

// AUTO-CREATE ALL REQUIRED TABLES IF MISSING (Self-Healing on every connection)
mysqli_query($db, "CREATE TABLE IF NOT EXISTS `admins` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `full_name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

mysqli_query($db, "CREATE TABLE IF NOT EXISTS `students` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `enrollment_no` VARCHAR(50) NOT NULL UNIQUE,
    `first_name` VARCHAR(100) NULL,
    `last_name` VARCHAR(100) NULL,
    `name` VARCHAR(150) NULL,
    `email` VARCHAR(150) NULL,
    `phone` VARCHAR(30) NULL,
    `semester` INT DEFAULT 1,
    `division` VARCHAR(10) DEFAULT 'A',
    `gender` VARCHAR(20) DEFAULT 'Male',
    `dob` DATE NULL,
    `address` TEXT NULL,
    `password` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

mysqli_query($db, "CREATE TABLE IF NOT EXISTS `faculty` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `faculty_code` VARCHAR(50) NOT NULL UNIQUE,
    `first_name` VARCHAR(100) NULL,
    `last_name` VARCHAR(100) NULL,
    `name` VARCHAR(150) NULL,
    `email` VARCHAR(150) NULL,
    `phone` VARCHAR(30) NULL,
    `designation` VARCHAR(100) DEFAULT 'Assistant Professor',
    `qualification` VARCHAR(100) DEFAULT 'M.Tech / Ph.D',
    `specialization` VARCHAR(150) NULL,
    `password` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

mysqli_query($db, "CREATE TABLE IF NOT EXISTS `subjects` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `subject_code` VARCHAR(50) NOT NULL UNIQUE,
    `subject_name` VARCHAR(150) NOT NULL,
    `semester` INT DEFAULT 1,
    `credits` INT DEFAULT 3,
    `type` ENUM('Theory','Practical') DEFAULT 'Theory',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

mysqli_query($db, "CREATE TABLE IF NOT EXISTS `placements` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `company_name` VARCHAR(150) NOT NULL,
    `drive_date` DATE NOT NULL,
    `package_lpa` DECIMAL(6,2) NOT NULL,
    `min_cgpa` DECIMAL(3,2) NULL,
    `eligibility_criteria` TEXT NULL,
    `description` TEXT NULL,
    `status` ENUM('Upcoming','Ongoing','Completed') DEFAULT 'Upcoming',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

mysqli_query($db, "CREATE TABLE IF NOT EXISTS `placement_applications` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `placement_id` INT NOT NULL,
    `student_id` INT NOT NULL,
    `status` ENUM('Applied','Shortlisted','Selected','Rejected') DEFAULT 'Applied',
    `applied_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

mysqli_query($db, "CREATE TABLE IF NOT EXISTS `timetable` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `day_of_week` ENUM('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday') NOT NULL,
    `semester` INT NOT NULL,
    `division` VARCHAR(10) NOT NULL,
    `subject_id` INT NOT NULL,
    `faculty_id` INT NOT NULL,
    `classroom` VARCHAR(50) NOT NULL,
    `start_time` TIME NOT NULL,
    `end_time` TIME NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");


// AUTO ENSURE COLUMNS EXIST (Self-healing migration for existing databases)
function _ensure_col($db, $table, $column, $definition) {
    $res = @mysqli_query($db, "SHOW COLUMNS FROM `$table` LIKE '$column'");
    if ($res && mysqli_num_rows($res) == 0) {
        @mysqli_query($db, "ALTER TABLE `$table` ADD `$column` $definition");
    }
}

// Ensure students columns
_ensure_col($db, 'students', 'first_name', 'VARCHAR(100) NULL');
_ensure_col($db, 'students', 'last_name', 'VARCHAR(100) NULL');
_ensure_col($db, 'students', 'name', 'VARCHAR(150) NULL');
_ensure_col($db, 'students', 'email', 'VARCHAR(150) NULL');
_ensure_col($db, 'students', 'phone', 'VARCHAR(30) NULL');
_ensure_col($db, 'students', 'semester', 'INT DEFAULT 1');
_ensure_col($db, 'students', 'division', 'VARCHAR(10) DEFAULT "A"');
_ensure_col($db, 'students', 'gender', 'VARCHAR(20) DEFAULT "Male"');
_ensure_col($db, 'students', 'dob', 'DATE NULL');
_ensure_col($db, 'students', 'address', 'TEXT NULL');
_ensure_col($db, 'students', 'password', 'VARCHAR(255) NULL');

// Ensure faculty columns
_ensure_col($db, 'faculty', 'first_name', 'VARCHAR(100) NULL');
_ensure_col($db, 'faculty', 'last_name', 'VARCHAR(100) NULL');
_ensure_col($db, 'faculty', 'name', 'VARCHAR(150) NULL');
_ensure_col($db, 'faculty', 'email', 'VARCHAR(150) NULL');
_ensure_col($db, 'faculty', 'phone', 'VARCHAR(30) NULL');
_ensure_col($db, 'faculty', 'designation', 'VARCHAR(100) DEFAULT "Assistant Professor"');
_ensure_col($db, 'faculty', 'qualification', 'VARCHAR(100) DEFAULT "M.Tech / Ph.D"');
_ensure_col($db, 'faculty', 'specialization', 'VARCHAR(150) NULL');
_ensure_col($db, 'faculty', 'password', 'VARCHAR(255) NULL');

// Ensure timetable columns
_ensure_col($db, 'timetable', 'classroom', 'VARCHAR(50) NULL');
_ensure_col($db, 'timetable', 'room_no', 'VARCHAR(50) NULL');

// Sync classroom and room_no if one is empty
@mysqli_query($db, "UPDATE `timetable` SET `classroom` = `room_no` WHERE (`classroom` IS NULL OR `classroom` = '') AND `room_no` IS NOT NULL AND `room_no` != ''");
@mysqli_query($db, "UPDATE `timetable` SET `room_no` = `classroom` WHERE (`room_no` IS NULL OR `room_no` = '') AND `classroom` IS NOT NULL AND `classroom` != ''");

// Ensure placement_applications columns
_ensure_col($db, 'placement_applications', 'applied_at', 'TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP');
_ensure_col($db, 'placement_applications', 'application_date', 'TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP');

// Sync applied_at and application_date
@mysqli_query($db, "UPDATE `placement_applications` SET `applied_at` = `application_date` WHERE `applied_at` IS NULL AND `application_date` IS NOT NULL");
@mysqli_query($db, "UPDATE `placement_applications` SET `application_date` = `applied_at` WHERE `application_date` IS NULL AND `applied_at` IS NOT NULL");

// Ensure subjects columns
_ensure_col($db, 'subjects', 'type', 'ENUM("Theory","Practical") DEFAULT "Theory"');
_ensure_col($db, 'subjects', 'credits', 'INT DEFAULT 3');

// Synchronize names if empty in students or faculty
@mysqli_query($db, "UPDATE `students` SET `first_name` = SUBSTRING_INDEX(`name`, ' ', 1), `last_name` = SUBSTRING(`name`, LENGTH(SUBSTRING_INDEX(`name`, ' ', 1)) + 2) WHERE (`first_name` IS NULL OR `first_name` = '') AND `name` IS NOT NULL AND `name` != ''");
@mysqli_query($db, "UPDATE `faculty` SET `first_name` = SUBSTRING_INDEX(`name`, ' ', 1), `last_name` = SUBSTRING(`name`, LENGTH(SUBSTRING_INDEX(`name`, ' ', 1)) + 2) WHERE (`first_name` IS NULL OR `first_name` = '') AND `name` IS NOT NULL AND `name` != ''");

// -----------------------------------------------------------------------------
// Compatibility schema repair for existing installations.
// These CREATE/ALTER statements are idempotent and preserve all existing rows.
// -----------------------------------------------------------------------------
@mysqli_query($db, "CREATE TABLE IF NOT EXISTS faculty_subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    faculty_id INT NOT NULL,
    subject_id INT NOT NULL,
    semester INT NOT NULL,
    division VARCHAR(10) NOT NULL DEFAULT 'A',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_faculty_subject_scope (faculty_id, subject_id, semester, division),
    INDEX idx_subject_scope (subject_id, semester, division)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

@mysqli_query($db, "CREATE TABLE IF NOT EXISTS e_contents (
    content_id INT AUTO_INCREMENT PRIMARY KEY,
    faculty_id INT NOT NULL,
    subject_id INT NOT NULL,
    semester INT NOT NULL,
    division VARCHAR(10) NOT NULL,
    unit_number INT NOT NULL DEFAULT 1,
    category VARCHAR(60) NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT NULL,
    file_path VARCHAR(500) NULL,
    file_type VARCHAR(30) NULL,
    video_url VARCHAR(500) NULL,
    visibility_status ENUM('Draft','Published') NOT NULL DEFAULT 'Draft',
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_content_scope (subject_id, semester, division, unit_number, visibility_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

_ensure_col($db, 'faculty_subjects', 'faculty_id', 'INT NOT NULL');
_ensure_col($db, 'faculty_subjects', 'subject_id', 'INT NOT NULL');
_ensure_col($db, 'faculty_subjects', 'semester', 'INT NOT NULL DEFAULT 1');
_ensure_col($db, 'faculty_subjects', 'division', "VARCHAR(10) NOT NULL DEFAULT 'A'");
_ensure_col($db, 'e_contents', 'faculty_id', 'INT NOT NULL');
_ensure_col($db, 'e_contents', 'subject_id', 'INT NOT NULL');
_ensure_col($db, 'e_contents', 'semester', 'INT NOT NULL DEFAULT 1');
_ensure_col($db, 'e_contents', 'division', "VARCHAR(10) NOT NULL DEFAULT 'A'");
_ensure_col($db, 'e_contents', 'unit_number', 'INT NOT NULL DEFAULT 1');
_ensure_col($db, 'e_contents', 'category', "VARCHAR(60) NOT NULL DEFAULT 'Additional Resources'");
_ensure_col($db, 'e_contents', 'title', "VARCHAR(200) NOT NULL DEFAULT 'Untitled'");
_ensure_col($db, 'e_contents', 'description', 'TEXT NULL');
_ensure_col($db, 'e_contents', 'file_path', 'VARCHAR(500) NULL');
_ensure_col($db, 'e_contents', 'file_type', 'VARCHAR(30) NULL');
_ensure_col($db, 'e_contents', 'video_url', 'VARCHAR(500) NULL');
_ensure_col($db, 'e_contents', 'visibility_status', "VARCHAR(20) NOT NULL DEFAULT 'Draft'");
_ensure_col($db, 'e_contents', 'uploaded_at', 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP');
_ensure_col($db, 'e_contents', 'updated_at', 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP');

@mysqli_query($db, "CREATE TABLE IF NOT EXISTS placement_permissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    faculty_id INT NOT NULL UNIQUE,
    can_manage_placements TINYINT(1) NOT NULL DEFAULT 0,
    assigned_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

@mysqli_query($db, "CREATE TABLE IF NOT EXISTS placement_drives (
    drive_id INT AUTO_INCREMENT PRIMARY KEY,
    company_name VARCHAR(180) NOT NULL,
    company_logo VARCHAR(500) NULL,
    job_role VARCHAR(180) NOT NULL,
    job_description TEXT NULL,
    required_skills TEXT NULL,
    eligibility_criteria TEXT NULL,
    minimum_cgpa DECIMAL(4,2) NOT NULL DEFAULT 0,
    eligible_branch VARCHAR(120) DEFAULT 'Computer Engineering',
    eligible_semester VARCHAR(80) NULL,
    minimum_10th_percentage DECIMAL(5,2) NULL,
    minimum_12th_percentage DECIMAL(5,2) NULL,
    backlogs_allowed TINYINT(1) NOT NULL DEFAULT 0,
    job_location VARCHAR(180) NULL,
    salary_package VARCHAR(100) NULL,
    employment_type VARCHAR(80) NULL,
    drive_date DATE NULL,
    application_start_date DATE NULL,
    application_deadline DATE NULL,
    interview_details TEXT NULL,
    company_website VARCHAR(500) NULL,
    application_instructions TEXT NULL,
    drive_status ENUM('Upcoming','Active','Closed') NOT NULL DEFAULT 'Upcoming',
    created_by INT NOT NULL DEFAULT 1,
    created_role ENUM('admin','faculty') NOT NULL DEFAULT 'admin',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_drive_status (drive_status),
    INDEX idx_drive_deadline (application_deadline)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Repair legacy placement_drives tables whose primary key is named `id`
// instead of `drive_id`. Preserve the existing AUTO_INCREMENT primary key.
_ensure_col($db, 'placement_drives', 'drive_id', 'INT NULL');
$legacyDriveId = false;
$driveCols = @mysqli_query($db, "SHOW COLUMNS FROM `placement_drives` LIKE 'id'");
if ($driveCols && mysqli_num_rows($driveCols) > 0) {
    $legacyDriveId = true;
    @mysqli_query($db, "UPDATE `placement_drives` SET `drive_id` = `id` WHERE `drive_id` IS NULL OR `drive_id` = 0");
}
$driveIndex = @mysqli_query($db, "SHOW INDEX FROM `placement_drives` WHERE Column_name = 'drive_id'");
if ($driveIndex && mysqli_num_rows($driveIndex) === 0) {
    @mysqli_query($db, "ALTER TABLE `placement_drives` ADD UNIQUE KEY `uq_placement_drives_drive_id` (`drive_id`)");
}
// Correctly-created tables use drive_id as AUTO_INCREMENT. Legacy tables keep
// their existing id AUTO_INCREMENT and drive_add.php mirrors that value.
if (!$legacyDriveId) {
    @mysqli_query($db, "ALTER TABLE `placement_drives` MODIFY `drive_id` INT NOT NULL AUTO_INCREMENT");
}

// Repair partially-created placement_drives tables as well (CREATE TABLE IF NOT EXISTS
// does not add columns to a table created by an earlier incomplete migration).
_ensure_col($db, 'placement_drives', 'company_logo', 'VARCHAR(500) NULL');
_ensure_col($db, 'placement_drives', 'job_role', 'VARCHAR(180) NULL');
_ensure_col($db, 'placement_drives', 'job_description', 'TEXT NULL');
_ensure_col($db, 'placement_drives', 'required_skills', 'TEXT NULL');
_ensure_col($db, 'placement_drives', 'eligibility_criteria', 'TEXT NULL');
_ensure_col($db, 'placement_drives', 'minimum_cgpa', 'DECIMAL(4,2) NOT NULL DEFAULT 0');
_ensure_col($db, 'placement_drives', 'eligible_branch', "VARCHAR(120) DEFAULT 'Computer Engineering'");
_ensure_col($db, 'placement_drives', 'eligible_semester', 'VARCHAR(80) NULL');
_ensure_col($db, 'placement_drives', 'minimum_10th_percentage', 'DECIMAL(5,2) NULL');
_ensure_col($db, 'placement_drives', 'minimum_12th_percentage', 'DECIMAL(5,2) NULL');
_ensure_col($db, 'placement_drives', 'backlogs_allowed', 'TINYINT(1) NOT NULL DEFAULT 0');
_ensure_col($db, 'placement_drives', 'job_location', 'VARCHAR(180) NULL');
_ensure_col($db, 'placement_drives', 'salary_package', 'VARCHAR(100) NULL');
_ensure_col($db, 'placement_drives', 'employment_type', 'VARCHAR(80) NULL');
_ensure_col($db, 'placement_drives', 'drive_date', 'DATE NULL');
_ensure_col($db, 'placement_drives', 'application_start_date', 'DATE NULL');
_ensure_col($db, 'placement_drives', 'application_deadline', 'DATE NULL');
_ensure_col($db, 'placement_drives', 'interview_details', 'TEXT NULL');
_ensure_col($db, 'placement_drives', 'company_website', 'VARCHAR(500) NULL');
_ensure_col($db, 'placement_drives', 'application_instructions', 'TEXT NULL');
_ensure_col($db, 'placement_drives', 'drive_status', "VARCHAR(20) NOT NULL DEFAULT 'Upcoming'");
_ensure_col($db, 'placement_drives', 'created_by', 'INT NOT NULL DEFAULT 1');
_ensure_col($db, 'placement_drives', 'created_role', "VARCHAR(20) NOT NULL DEFAULT 'admin'");
_ensure_col($db, 'placement_drives', 'created_at', 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP');

// Old databases use placement_id/status/applied_at. New pages also need drive_id,
// application_date, remarks and the expanded status values.
_ensure_col($db, 'placement_applications', 'drive_id', 'INT NULL');
_ensure_col($db, 'placement_applications', 'application_date', 'TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP');
_ensure_col($db, 'placement_applications', 'remarks', 'TEXT NULL');
_ensure_col($db, 'placement_applications', 'updated_at', 'TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP');
_ensure_col($db, 'placement_applications', 'status', "VARCHAR(30) NOT NULL DEFAULT 'Applied'");
_ensure_col($db, 'placement_applications', 'placement_id', 'INT NULL');
@mysqli_query($db, "ALTER TABLE placement_applications MODIFY placement_id INT NULL");
@mysqli_query($db, "ALTER TABLE placement_applications MODIFY status VARCHAR(30) NOT NULL DEFAULT 'Applied'");
@mysqli_query($db, "UPDATE placement_applications SET application_date=applied_at WHERE application_date IS NULL AND applied_at IS NOT NULL");

// Profile fields used by the placement eligibility checks.
_ensure_col($db, 'students', 'cgpa', 'DECIMAL(4,2) NULL');
_ensure_col($db, 'students', 'tenth_percentage', 'DECIMAL(5,2) NULL');
_ensure_col($db, 'students', 'twelfth_percentage', 'DECIMAL(5,2) NULL');
_ensure_col($db, 'students', 'backlogs_count', 'INT NOT NULL DEFAULT 0');
_ensure_col($db, 'students', 'account_status', "VARCHAR(20) NOT NULL DEFAULT 'Active'");
_ensure_col($db, 'faculty', 'account_status', "VARCHAR(20) NOT NULL DEFAULT 'Active'");

// The legacy placements table remains intact for old pages. Add compatible
// detail columns only when absent; no records or tables are dropped.
_ensure_col($db, 'placements', 'company_logo', 'VARCHAR(500) NULL');
_ensure_col($db, 'placements', 'job_role', 'VARCHAR(180) NULL');
_ensure_col($db, 'placements', 'job_description', 'TEXT NULL');
_ensure_col($db, 'placements', 'required_skills', 'TEXT NULL');
_ensure_col($db, 'placements', 'eligible_branch', 'VARCHAR(120) NULL');
_ensure_col($db, 'placements', 'eligible_semester', 'VARCHAR(80) NULL');
_ensure_col($db, 'placements', 'application_start_date', 'DATE NULL');
_ensure_col($db, 'placements', 'application_deadline', 'DATE NULL');
_ensure_col($db, 'placements', 'job_location', 'VARCHAR(180) NULL');
_ensure_col($db, 'placements', 'employment_type', 'VARCHAR(80) NULL');
_ensure_col($db, 'placements', 'interview_details', 'TEXT NULL');
_ensure_col($db, 'placements', 'company_website', 'VARCHAR(500) NULL');
_ensure_col($db, 'placements', 'application_instructions', 'TEXT NULL');

// Synchronize students and faculty with existing users table if user_id or identifier matches
$has_u = @mysqli_query($db, "SHOW TABLES LIKE 'users'");
if ($has_u && mysqli_num_rows($has_u) > 0) {
    // 1. Sync students user_id by enrollment_no = identifier
    @mysqli_query($db, "UPDATE students s INNER JOIN users u ON s.enrollment_no = u.identifier SET s.user_id = u.id WHERE s.user_id IS NULL OR s.user_id = 0");
    // 2. Sync students user_id by id = user_id
    @mysqli_query($db, "UPDATE students s INNER JOIN users u ON s.user_id = u.id SET 
        s.email = IF(s.email IS NULL OR s.email = '', u.email, s.email),
        s.first_name = IF(s.first_name IS NULL OR s.first_name = '', SUBSTRING_INDEX(u.full_name, ' ', 1), s.first_name),
        s.last_name = IF(s.last_name IS NULL OR s.last_name = '', SUBSTRING(u.full_name, LENGTH(SUBSTRING_INDEX(u.full_name, ' ', 1)) + 2), s.last_name),
        s.name = IF(s.name IS NULL OR s.name = '', u.full_name, s.name)");

    // 3. Sync faculty user_id by faculty_code = identifier
    @mysqli_query($db, "UPDATE faculty f INNER JOIN users u ON f.faculty_code = u.identifier SET f.user_id = u.id WHERE f.user_id IS NULL OR f.user_id = 0");
    // 4. Sync faculty details from users
    @mysqli_query($db, "UPDATE faculty f INNER JOIN users u ON f.user_id = u.id SET 
        f.email = IF(f.email IS NULL OR f.email = '', u.email, f.email),
        f.first_name = IF(f.first_name IS NULL OR f.first_name = '', SUBSTRING_INDEX(REPLACE(u.full_name, 'Prof. ', ''), ' ', 1), f.first_name),
        f.last_name = IF(f.last_name IS NULL OR f.last_name = '', SUBSTRING(REPLACE(u.full_name, 'Prof. ', ''), LENGTH(SUBSTRING_INDEX(REPLACE(u.full_name, 'Prof. ', ''), ' ', 1)) + 2), f.last_name),
        f.name = IF(f.name IS NULL OR f.name = '', REPLACE(u.full_name, 'Prof. ', ''), f.name)");
}

// Additional academic modules required by Faculty and Student portals.
@mysqli_query($db, "CREATE TABLE IF NOT EXISTS assignments (
 assignment_id INT AUTO_INCREMENT PRIMARY KEY, faculty_id INT NOT NULL, subject_id INT NOT NULL,
 semester INT NOT NULL, division VARCHAR(10) NOT NULL, unit_number INT NOT NULL DEFAULT 1,
 title VARCHAR(200) NOT NULL, description TEXT NULL, instructions TEXT NULL, file_path VARCHAR(500) NULL,
 issue_date DATE NULL, due_date DATE NULL, maximum_marks DECIMAL(7,2) NOT NULL DEFAULT 100,
 allow_late_submission TINYINT(1) NOT NULL DEFAULT 0, status VARCHAR(20) NOT NULL DEFAULT 'Draft',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX idx_assignment_faculty(faculty_id), INDEX idx_assignment_scope(subject_id,semester,division)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
@mysqli_query($db, "CREATE TABLE IF NOT EXISTS assignment_submissions (
 submission_id INT AUTO_INCREMENT PRIMARY KEY, assignment_id INT NOT NULL, student_id INT NOT NULL,
 file_path VARCHAR(500) NULL, submission_date DATETIME DEFAULT CURRENT_TIMESTAMP,
 status VARCHAR(30) NOT NULL DEFAULT 'Submitted', marks DECIMAL(7,2) NULL, feedback TEXT NULL,
 evaluated_at DATETIME NULL, UNIQUE KEY uq_assignment_student(assignment_id,student_id), INDEX idx_submission_student(student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
_ensure_col($db, 'assignments', 'instructions', 'TEXT NULL');
_ensure_col($db, 'assignments', 'unit_number', 'INT NOT NULL DEFAULT 1');
_ensure_col($db, 'assignments', 'allow_late_submission', 'TINYINT(1) NOT NULL DEFAULT 0');
_ensure_col($db, 'assignment_submissions', 'marks', 'DECIMAL(7,2) NULL');
_ensure_col($db, 'assignment_submissions', 'feedback', 'TEXT NULL');
_ensure_col($db, 'assignment_submissions', 'evaluated_at', 'DATETIME NULL');

// Update attendance status ENUM to include 'Leave'
@mysqli_query($db, "ALTER TABLE `attendance` MODIFY COLUMN `status` ENUM('Present','Absent','Late','Leave') NOT NULL DEFAULT 'Present'");
_ensure_col($db, 'attendance', 'remarks', 'VARCHAR(255) NULL');

// Attendance Records table (summary / session header)
@mysqli_query($db, "CREATE TABLE IF NOT EXISTS attendance_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    faculty_id INT NOT NULL,
    subject_id INT NOT NULL,
    semester INT NOT NULL,
    division VARCHAR(10) NOT NULL,
    attendance_date DATE NOT NULL,
    lecture_slot VARCHAR(50) NULL,
    topic_covered VARCHAR(255) NULL,
    total_students INT DEFAULT 0,
    present_count INT DEFAULT 0,
    absent_count INT DEFAULT 0,
    leave_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_att_records (faculty_id, subject_id, semester, division, attendance_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Question Papers table
@mysqli_query($db, "CREATE TABLE IF NOT EXISTS question_papers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    subject_id INT NOT NULL,
    semester INT NOT NULL,
    exam_type ENUM('Mid-Semester','Remedial','End-Semester') NOT NULL DEFAULT 'Mid-Semester',
    exam_year INT NOT NULL,
    exam_month VARCHAR(20) NULL,
    title VARCHAR(200) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    uploaded_by INT NOT NULL,
    uploaded_role VARCHAR(20) NOT NULL DEFAULT 'faculty',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_qp_sub (subject_id, semester, exam_type, exam_year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Announcements table
@mysqli_query($db, "CREATE TABLE IF NOT EXISTS announcements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    posted_by INT NOT NULL,
    poster_role VARCHAR(20) NOT NULL DEFAULT 'faculty',
    target_role VARCHAR(20) NOT NULL DEFAULT 'all',
    target_semester VARCHAR(50) NOT NULL DEFAULT 'all',
    target_division VARCHAR(50) NOT NULL DEFAULT 'all',
    subject_id INT NULL,
    attachment_path VARCHAR(500) NULL,
    is_pinned TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ann_target (target_role, target_semester, target_division)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Notifications table
@mysqli_query($db, "CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_type ENUM('student','faculty','admin','all') NOT NULL DEFAULT 'all',
    user_id INT NULL,
    semester VARCHAR(50) NULL,
    division VARCHAR(50) NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    notification_type VARCHAR(50) NOT NULL DEFAULT 'general',
    reference_id INT NULL,
    reference_url VARCHAR(255) NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_by INT NULL,
    creator_role VARCHAR(20) DEFAULT 'admin',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_notif_user (user_type, user_id, is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Academic Calendar table
@mysqli_query($db, "CREATE TABLE IF NOT EXISTS academic_calendar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT NULL,
    event_type ENUM('Holiday','Examination','Event','Deadline') NOT NULL DEFAULT 'Event',
    start_date DATE NOT NULL,
    end_date DATE NULL,
    semester INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_cal_date (start_date, end_date, event_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Examination Results table
@mysqli_query($db, "CREATE TABLE IF NOT EXISTS examination_results (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    subject_id INT NOT NULL,
    semester INT NOT NULL,
    exam_type ENUM('Mid-Semester','Remedial','End-Semester') NOT NULL DEFAULT 'Mid-Semester',
    exam_year INT NOT NULL,
    marks_obtained DECIMAL(5,2) NOT NULL DEFAULT 0,
    max_marks DECIMAL(5,2) NOT NULL DEFAULT 100,
    grade VARCHAR(5) NULL,
    status ENUM('Pass','Fail') NOT NULL DEFAULT 'Pass',
    remarks VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_student_exam (student_id, subject_id, exam_type, exam_year),
    INDEX idx_res_student (student_id, semester)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Messages / Queries table
@mysqli_query($db, "CREATE TABLE IF NOT EXISTS messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sender_type ENUM('student','faculty','admin') NOT NULL,
    sender_id INT NOT NULL,
    receiver_type ENUM('student','faculty','admin') NOT NULL,
    receiver_id INT NOT NULL,
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_msg_receiver (receiver_type, receiver_id, is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Assignment Feedback table (for detailed rubric/reviews)
@mysqli_query($db, "CREATE TABLE IF NOT EXISTS assignment_feedback (
    id INT AUTO_INCREMENT PRIMARY KEY,
    submission_id INT NOT NULL,
    faculty_id INT NOT NULL,
    marks DECIMAL(7,2) NOT NULL DEFAULT 0,
    feedback TEXT NOT NULL,
    reviewed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_fb_sub (submission_id, faculty_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Placement documents table
@mysqli_query($db, "CREATE TABLE IF NOT EXISTS placement_documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    drive_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_type VARCHAR(50) NULL,
    uploaded_by INT NOT NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_pd_drive (drive_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
?>
