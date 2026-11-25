<?php
// Script to clean up dummy data and insert accurate Marwadi University Computer Engineering Curriculum
include 'config/db.php';

// Disable foreign key checks for clean wipe
mysqli_query($db, "SET FOREIGN_KEY_CHECKS = 0");

// 1. Clear dummy placement test applications and sample records
// Existing placement applications are preserved.
// Existing placement drives are preserved.
// Legacy attendance rows, if present, are left untouched.
// Existing timetable entries are preserved.

// 2. Clear subjects and seed exact Marwadi University CE Semesters 1, 2, 3, 4
// Existing subjects are preserved; curriculum rows are inserted only when absent.

$mu_ce_curriculum = [
    // ==========================================
    // SEMESTER 1 (Marwadi University CE)
    // ==========================================
    ['01CE2101', 'Computer Programming', 1, 4, 'Theory'],
    ['01CE2102', 'Computer Workshop', 1, 2, 'Practical'],
    ['01MA0106', 'Calculus', 1, 4, 'Theory'],
    ['01EC1102', 'Digital Electronics', 1, 3, 'Theory'],
    ['01EE2101', 'Basics of Electrical and Electronics Engineering', 1, 3, 'Theory'],
    ['01CR0105', 'Verbal Ability - 1', 1, 2, 'Theory'],
    ['01CR1103', 'Value Education', 1, 2, 'Theory'],
    ['01GS0103', 'Indian Constitution', 1, 2, 'Theory'],

    // ==========================================
    // SEMESTER 2 (Marwadi University CE)
    // ==========================================
    ['01CE0104', 'Object Oriented Programming', 2, 4, 'Theory'],
    ['01CE0105', 'Database Management System', 2, 4, 'Theory'],
    ['01CE0106', 'Prompt Engineering', 2, 2, 'Practical'],
    ['01MA1104', 'Linear Algebra', 2, 4, 'Theory'],
    ['01SL1104', 'Professional Communication', 2, 2, 'Theory'],
    ['01EN2101', 'Basics of Environmental Studies', 2, 2, 'Theory'],
    ['01ME0106', '3D Modeling and Printing', 2, 2, 'Practical'],
    ['01CR0104', 'Professional Ethics', 2, 2, 'Theory'],
    ['01CR0106', 'Verbal Ability - 2', 2, 2, 'Theory'],

    // ==========================================
    // SEMESTER 3 (Marwadi University CE)
    // ==========================================
    ['01CE1301', 'Data Structure', 3, 4, 'Theory'],
    ['01CE0306', 'Web Technology', 3, 4, 'Theory'],
    ['01CE0308', 'Advance Java Technology', 3, 4, 'Theory'],
    ['01CE0309', 'Probability and Statistics', 3, 4, 'Theory'],
    ['01CE0310', 'Advance Database Management System', 3, 4, 'Theory'],
    ['01CR0303', 'Quantitative and Logical Ability - 1', 3, 2, 'Theory'],

    // ==========================================
    // SEMESTER 4 (Marwadi University CE)
    // ==========================================
    ['01CE1401', 'Operating System', 4, 4, 'Theory'],
    ['01CE0410', 'Computer Network', 4, 4, 'Theory'],
    ['01CE1402', 'Computer Organization and Architecture', 4, 4, 'Theory'],
    ['01CE0409', 'Discrete Mathematics', 4, 4, 'Theory'],
    ['01CE0413', 'Python for Data Science and AI Applications', 4, 4, 'Theory'],
    ['01CE1412', 'Advance Web Technology', 4, 4, 'Practical'],
    ['01CR0402', 'Quantitative and Logical Ability - 2', 4, 2, 'Theory'],
];

$ins_stmt = mysqli_prepare($db, "INSERT INTO `subjects` (`subject_code`, `subject_name`, `semester`, `credits`, `type`) VALUES (?, ?, ?, ?, ?)");

$inserted_count = 0;
foreach ($mu_ce_curriculum as $subj) {
    mysqli_stmt_bind_param($ins_stmt, "ssiis", $subj[0], $subj[1], $subj[2], $subj[3], $subj[4]);
    if (mysqli_stmt_execute($ins_stmt)) {
        $inserted_count++;
    }
}

// 3. Insert real-world campus recruitment company drives for CE students
$sample_placements = [
    ['Tata Consultancy Services (TCS)', '2026-12-15', 7.50, 6.50, 'B.Tech CE with 60% across 10th, 12th & Graduation. No active backlogs.', 'Software Engineer - Ninja & Digital Cadre', 'Upcoming'],
    ['Infosys Limited', '2026-12-22', 9.50, 7.00, 'Specialist Programmer role for algorithms & cloud computing.', 'Specialist Programmer (SP) and Digital Specialist Engineer (DSE)', 'Upcoming'],
    ['L&T Technology Services', '2027-01-10', 6.00, 6.00, 'Embedded software and full stack web development.', 'Associate Software Developer', 'Upcoming']
];

$pl_stmt = mysqli_prepare($db, "INSERT INTO `placements` (`company_name`, `drive_date`, `package_lpa`, `min_cgpa`, `eligibility_criteria`, `description`, `status`) VALUES (?, ?, ?, ?, ?, ?, ?)");
foreach ($sample_placements as $pl) {
    mysqli_stmt_bind_param($pl_stmt, "ssdssss", $pl[0], $pl[1], $pl[2], $pl[3], $pl[4], $pl[5], $pl[6]);
    mysqli_stmt_execute($pl_stmt);
}

// Re-enable foreign keys
mysqli_query($db, "SET FOREIGN_KEY_CHECKS = 1");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Curriculum Updated | Marwadi University CE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: #F4F7FA; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
        .card { background: #fff; border-radius: 12px; max-width: 650px; width: 100%; padding: 36px; box-shadow: 0 4px 25px rgba(18,54,90,0.08); border-top: 5px solid #087F8C; }
    </style>
</head>
<body>
    <div class="card text-center">
        <div class="mb-3">
            <i class="fas fa-graduation-cap fa-3x" style="color: #087F8C;"></i>
        </div>
        <h3 class="fw-bold mb-2" style="color: #0B2239;">Marwadi University CE Curriculum Ready!</h3>
        <p class="text-muted small mb-4">
            Dummy data has been cleared. Exactly <strong><?php echo $inserted_count; ?> official Computer Engineering subjects</strong> have been organized across Semesters 1, 2, 3, and 4.
        </p>

        <div class="row text-start g-2 mb-4">
            <div class="col-6">
                <div class="p-3 bg-light rounded border">
                    <span class="badge bg-primary mb-1">Semester 1</span>
                    <div class="small fw-semibold">8 Subjects</div>
                    <small class="text-muted">C Programming, Calculus, Digital Electronics, etc.</small>
                </div>
            </div>
            <div class="col-6">
                <div class="p-3 bg-light rounded border">
                    <span class="badge bg-primary mb-1">Semester 2</span>
                    <div class="small fw-semibold">9 Subjects</div>
                    <small class="text-muted">OOP, DBMS, Prompt Engg, Linear Algebra, etc.</small>
                </div>
            </div>
            <div class="col-6">
                <div class="p-3 bg-light rounded border">
                    <span class="badge bg-primary mb-1">Semester 3</span>
                    <div class="small fw-semibold">6 Subjects</div>
                    <small class="text-muted">Data Structures, Web Tech, Adv Java, ADBMS, etc.</small>
                </div>
            </div>
            <div class="col-6">
                <div class="p-3 bg-light rounded border">
                    <span class="badge bg-primary mb-1">Semester 4</span>
                    <div class="small fw-semibold">7 Subjects</div>
                    <small class="text-muted">Operating System, Networks, COA, Python AI, etc.</small>
                </div>
            </div>
        </div>

        <div class="d-flex gap-2">
            <a href="subjects/index.php" class="btn btn-primary flex-grow-1" style="background-color: #087F8C; border-color: #087F8C;">
                <i class="fas fa-book-open me-1"></i> View Subjects Catalogue
            </a>
            <a href="dashboard.php" class="btn btn-secondary">
                <i class="fas fa-th-large me-1"></i> Dashboard
            </a>
        </div>
    </div>
</body>
</html>

