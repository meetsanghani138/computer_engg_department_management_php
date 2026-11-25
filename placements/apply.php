<?php
include '../config/db.php';
include '../includes/header.php';

$error = '';

if (!isset($_GET['placement_id']) || empty($_GET['placement_id'])) {
    header('Location: index.php');
    exit;
}

$placement_id = intval($_GET['placement_id']);

// Get drive details
$p_stmt = mysqli_prepare($db, "SELECT * FROM placements WHERE id = ?");
mysqli_stmt_bind_param($p_stmt, "i", $placement_id);
mysqli_stmt_execute($p_stmt);
$p_res = mysqli_stmt_get_result($p_stmt);
$placement = mysqli_fetch_assoc($p_res);

if (!$placement) {
    echo "<script>alert('Placement drive not found!'); window.location.href='index.php';</script>";
    exit;
}

if (isset($_POST['submit'])) {
    $student_id = intval($_POST['student_id']);
    $status = trim($_POST['status']);

    if (empty($student_id)) {
        $error = "Please select a student.";
    } else {
        // Check if already applied
        $check_stmt = mysqli_prepare($db, "SELECT id FROM placement_applications WHERE placement_id = ? AND student_id = ?");
        mysqli_stmt_bind_param($check_stmt, "ii", $placement_id, $student_id);
        mysqli_stmt_execute($check_stmt);
        mysqli_stmt_store_result($check_stmt);

        if (mysqli_stmt_num_rows($check_stmt) > 0) {
            $error = "This student has already applied for this placement drive!";
        } else {
            $ins_stmt = mysqli_prepare($db, "INSERT INTO placement_applications (placement_id, student_id, status) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($ins_stmt, "iis", $placement_id, $student_id, $status);

            if (mysqli_stmt_execute($ins_stmt)) {
                echo "<script>
                        alert('Student registered successfully for " . addslashes($placement['company_name']) . "!');
                        window.location.href = 'applications.php?id=" . $placement_id . "';
                      </script>";
                exit;
            } else {
                $error = "Database Error: " . mysqli_error($db);
            }
        }
    }
}
?>

<?php include '../includes/sidebar.php'; ?>

<div class="content-wrapper">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h3 class="page-header-title"><i class="fas fa-user-plus me-2" style="color: #087F8C;"></i>Register Candidate</h3>
            <p class="page-header-subtitle mb-0">Apply eligible student for <?php echo htmlspecialchars($placement['company_name']); ?> drive</p>
        </div>
        <div class="mt-3 mt-md-0">
            <a href="applications.php?id=<?php echo $placement_id; ?>" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-1"></i> Back to Applicants
            </a>
        </div>
    </div>

    <?php if (!empty($error)) { ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php } ?>

    <!-- Company info banner -->
    <div class="card mb-4" style="border-left: 4px solid #087F8C;">
        <div class="card-body">
            <h5 class="fw-bold mb-1" style="color: #0B2239;"><i class="fas fa-building me-2" style="color: #087F8C;"></i><?php echo htmlspecialchars($placement['company_name']); ?></h5>
            <p class="text-muted mb-2">Package: <strong class="text-success">₹<?php echo htmlspecialchars($placement['package_lpa']); ?> LPA</strong> | Drive Date: <strong><?php echo date('d M, Y', strtotime($placement['drive_date'])); ?></strong> | Status: <strong><?php echo htmlspecialchars($placement['status']); ?></strong></p>
            <?php if (!empty($placement['eligibility_criteria'])) { ?>
                <div class="alert alert-light border p-2 mb-0">
                    <small><strong>Eligibility Criteria:</strong> <?php echo nl2br(htmlspecialchars($placement['eligibility_criteria'])); ?></small>
                </div>
            <?php } ?>
        </div>
    </div>

    <!-- Application Form -->
    <div class="card">
        <div class="card-header">
            <span style="color: #0B2239;"><i class="fas fa-user-graduate me-2" style="color: #087F8C;"></i>Select Eligible Student</span>
        </div>
        <div class="card-body p-4">
            <form action="" method="POST">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label">Select Student <span class="text-danger">*</span></label>
                        <select name="student_id" class="form-select" required>
                            <option value="">-- Choose Candidate from Student Database --</option>
                            <?php
                            // Fetch students who haven't applied to this drive yet
                            $students_sql = "SELECT s.id, s.enrollment_no, s.first_name, s.last_name, s.name, s.semester, s.division,
                                                    u.full_name AS u_full_name 
                                            FROM students s
                                            LEFT JOIN users u ON s.user_id = u.id 
                                            WHERE s.id NOT IN (SELECT student_id FROM placement_applications WHERE placement_id = $placement_id)
                                            ORDER BY s.semester DESC, s.enrollment_no ASC";
                            $students_res = mysqli_query($db, $students_sql);
                            while ($st = mysqli_fetch_assoc($students_res)) {
                                $st_label = trim(($st['first_name'] ?? '') . ' ' . ($st['last_name'] ?? ''));
                                if (empty($st_label) && !empty($st['u_full_name'])) {
                                    $st_label = $st['u_full_name'];
                                }
                                if (empty($st_label) && !empty($st['name'])) {
                                    $st_label = $st['name'];
                                }
                                if (empty($st_label)) {
                                    $st_label = 'Student ' . $st['enrollment_no'];
                                }
                            ?>
                                <option value="<?php echo $st['id']; ?>">
                                    [<?php echo htmlspecialchars($st['enrollment_no']); ?>] <?php echo htmlspecialchars($st_label); ?> (Sem <?php echo $st['semester']; ?> - Div <?php echo $st['division']; ?>)
                                </option>
                            <?php } ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Application Status</label>
                        <select name="status" class="form-select" required>
                            <option value="Applied" selected>Applied</option>
                            <option value="Shortlisted">Shortlisted</option>
                            <option value="Selected">Selected</option>
                            <option value="Rejected">Rejected</option>
                        </select>
                    </div>
                </div>

                <div class="mt-4 pt-3 border-top d-flex gap-2">
                    <button type="submit" name="submit" class="btn btn-primary px-4">
                        <i class="fas fa-check-circle me-1"></i> Submit Application
                    </button>
                    <a href="applications.php?id=<?php echo $placement_id; ?>" class="btn btn-secondary px-4">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
