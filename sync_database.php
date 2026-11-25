<?php
// Smart Schema Migrator & Repair Script
// Automatically adapts existing tables (adds missing columns without deleting existing records)
include 'config/db.php';

$log = [];

function addColumnIfNotExists($db, $table, $column, $definition) {
    global $log;
    $res = mysqli_query($db, "SHOW COLUMNS FROM `$table` LIKE '$column'");
    if (mysqli_num_rows($res) == 0) {
        $sql = "ALTER TABLE `$table` ADD `$column` $definition";
        if (mysqli_query($db, $sql)) {
            $log[] = "Added column <strong>$column</strong> to <code>$table</code>";
        } else {
            $log[] = "Failed to add $column to $table: " . mysqli_error($db);
        }
    }
}

// 1. Check & adapt students table
mysqli_query($db, "CREATE TABLE IF NOT EXISTS `students` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `enrollment_no` VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB");

// Detect if table has 'name' instead of first_name / last_name
$col_check = mysqli_query($db, "SHOW COLUMNS FROM `students` LIKE 'name'");
if (mysqli_num_rows($col_check) > 0) {
    // Add first_name and last_name if missing
    addColumnIfNotExists($db, 'students', 'first_name', "VARCHAR(100) NULL AFTER `enrollment_no`");
    addColumnIfNotExists($db, 'students', 'last_name', "VARCHAR(100) NULL AFTER `first_name`");
    // Copy name to first_name
    mysqli_query($db, "UPDATE `students` SET `first_name` = `name`, `last_name` = '' WHERE (`first_name` IS NULL OR `first_name` = '') AND `name` IS NOT NULL");
} else {
    addColumnIfNotExists($db, 'students', 'first_name', "VARCHAR(100) NULL AFTER `enrollment_no`");
    addColumnIfNotExists($db, 'students', 'last_name', "VARCHAR(100) NULL AFTER `first_name`");
}

addColumnIfNotExists($db, 'students', 'email', "VARCHAR(150) NULL");
addColumnIfNotExists($db, 'students', 'phone', "VARCHAR(30) NULL");
addColumnIfNotExists($db, 'students', 'semester', "INT DEFAULT 1");
addColumnIfNotExists($db, 'students', 'division', "VARCHAR(10) DEFAULT 'A'");
addColumnIfNotExists($db, 'students', 'gender', "VARCHAR(20) DEFAULT 'Male'");
addColumnIfNotExists($db, 'students', 'dob', "DATE NULL");
addColumnIfNotExists($db, 'students', 'address', "TEXT NULL");
addColumnIfNotExists($db, 'students', 'password', "VARCHAR(255) NULL");
addColumnIfNotExists($db, 'students', 'created_at', "TIMESTAMP DEFAULT CURRENT_TIMESTAMP");

// 2. Check & adapt faculty table
mysqli_query($db, "CREATE TABLE IF NOT EXISTS `faculty` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `faculty_code` VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB");

$col_check = mysqli_query($db, "SHOW COLUMNS FROM `faculty` LIKE 'name'");
if (mysqli_num_rows($col_check) > 0) {
    addColumnIfNotExists($db, 'faculty', 'first_name', "VARCHAR(100) NULL AFTER `faculty_code`");
    addColumnIfNotExists($db, 'faculty', 'last_name', "VARCHAR(100) NULL AFTER `first_name`");
    mysqli_query($db, "UPDATE `faculty` SET `first_name` = `name`, `last_name` = '' WHERE (`first_name` IS NULL OR `first_name` = '') AND `name` IS NOT NULL");
} else {
    addColumnIfNotExists($db, 'faculty', 'first_name', "VARCHAR(100) NULL AFTER `faculty_code`");
    addColumnIfNotExists($db, 'faculty', 'last_name', "VARCHAR(100) NULL AFTER `first_name`");
}

addColumnIfNotExists($db, 'faculty', 'email', "VARCHAR(150) NULL");
addColumnIfNotExists($db, 'faculty', 'phone', "VARCHAR(30) NULL");
addColumnIfNotExists($db, 'faculty', 'designation', "VARCHAR(100) DEFAULT 'Assistant Professor'");
addColumnIfNotExists($db, 'faculty', 'qualification', "VARCHAR(100) DEFAULT 'M.Tech / Ph.D'");
addColumnIfNotExists($db, 'faculty', 'specialization', "VARCHAR(150) NULL");
addColumnIfNotExists($db, 'faculty', 'password', "VARCHAR(255) NULL");
addColumnIfNotExists($db, 'faculty', 'created_at', "TIMESTAMP DEFAULT CURRENT_TIMESTAMP");

// 3. Check & adapt subjects table
mysqli_query($db, "CREATE TABLE IF NOT EXISTS `subjects` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `subject_code` VARCHAR(50) NOT NULL UNIQUE,
    `subject_name` VARCHAR(150) NOT NULL
) ENGINE=InnoDB");

addColumnIfNotExists($db, 'subjects', 'semester', "INT DEFAULT 1");
addColumnIfNotExists($db, 'subjects', 'credits', "INT DEFAULT 3");
addColumnIfNotExists($db, 'subjects', 'type', "ENUM('Theory','Practical') DEFAULT 'Theory'");
addColumnIfNotExists($db, 'subjects', 'created_at', "TIMESTAMP DEFAULT CURRENT_TIMESTAMP");

// 4. Create placements table if missing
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

// 5. Create placement_applications if missing
mysqli_query($db, "CREATE TABLE IF NOT EXISTS `placement_applications` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `placement_id` INT NOT NULL,
    `student_id` INT NOT NULL,
    `status` ENUM('Applied','Shortlisted','Selected','Rejected') DEFAULT 'Applied',
    `applied_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

// 6. Create timetable if missing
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


// 8. Create admins if missing
mysqli_query($db, "CREATE TABLE IF NOT EXISTS `admins` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `full_name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

// Ensure default admin exists
$chk_adm = mysqli_query($db, "SELECT id FROM `admins` WHERE `username` = 'admin'");
if (mysqli_num_rows($chk_adm) == 0) {
    $h = password_hash('admin123', PASSWORD_DEFAULT);
    mysqli_query($db, "INSERT INTO `admins` (`username`, `password`, `full_name`, `email`) VALUES ('admin', '$h', 'Administrator', 'admin@marwadi.edu')");
    $log[] = "Created default admin account (<code>admin</code> / <code>admin123</code>)";
}

// Ensure default password for existing students and faculty for their logins
$default_user_pass = password_hash('123456', PASSWORD_DEFAULT);
mysqli_query($db, "UPDATE `students` SET `password` = '$default_user_pass' WHERE `password` IS NULL OR `password` = ''");
mysqli_query($db, "UPDATE `faculty` SET `password` = '$default_user_pass' WHERE `password` IS NULL OR `password` = ''");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Database Sync & Migration | CEDMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: #F4F7FA; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
        .card { background: #fff; border-radius: 12px; max-width: 600px; width: 100%; padding: 36px; box-shadow: 0 4px 25px rgba(18,54,90,0.08); border-top: 5px solid #087F8C; }
    </style>
</head>
<body>
    <div class="card text-center">
        <div class="mb-3">
            <i class="fas fa-database fa-3x" style="color: #087F8C;"></i>
        </div>
        <h3 class="fw-bold mb-2" style="color: #0B2239;">Database Synchronized Successfully!</h3>
        <p class="text-muted small mb-4">
            Existing records have been preserved, missing tables (<code>placements</code>, <code>timetable</code>) created, and missing columns mapped automatically.
        </p>

        <?php if (!empty($log)) { ?>
            <div class="alert alert-light border text-start small mb-4">
                <div class="fw-bold text-muted mb-2 text-uppercase">Changes Applied:</div>
                <ul class="mb-0 ps-3">
                    <?php foreach ($log as $item) { echo "<li>$item</li>"; } ?>
                </ul>
            </div>
        <?php } ?>

        <div class="d-flex gap-2">
            <a href="dashboard.php" class="btn btn-primary flex-grow-1" style="background-color: #087F8C; border-color: #087F8C;">
                <i class="fas fa-th-large me-1"></i> Open Dashboard
            </a>
            <a href="auth/login.php" class="btn btn-secondary">
                <i class="fas fa-sign-in-alt me-1"></i> Login Page
            </a>
        </div>
    </div>
</body>
</html>

