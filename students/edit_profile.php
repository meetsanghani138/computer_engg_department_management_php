<?php
$page_title = 'Edit Profile';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/security.php';
require_role(['student']);

$sid = (int)($_SESSION['student_id'] ?? 0);
$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_profile'])) {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $phone = trim($_POST['phone']);
    $dob = trim($_POST['dob'] ?? '');
    $address = trim($_POST['address'] ?? '');

    if (empty($first_name)) {
        $err = "First name is required.";
    } else {
        $full = trim($first_name . ' ' . $last_name);
        $dob_val = !empty($dob) ? $dob : null;
        $up = mysqli_prepare($db, "UPDATE students SET first_name=?, last_name=?, name=?, phone=?, dob=?, address=? WHERE id=?");
        mysqli_stmt_bind_param($up, 'ssssssi', $first_name, $last_name, $full, $phone, $dob_val, $address, $sid);
        if (mysqli_stmt_execute($up)) {
            $_SESSION['student_name'] = $full;
            $msg = "Profile updated successfully!";
        } else {
            $err = "Database error: " . mysqli_error($db);
        }
    }
}

// Fetch student details
$st_stmt = mysqli_prepare($db, "SELECT * FROM students WHERE id=? LIMIT 1");
mysqli_stmt_bind_param($st_stmt, 'i', $sid);
mysqli_stmt_execute($st_stmt);
$student = mysqli_fetch_assoc(mysqli_stmt_get_result($st_stmt)) ?: [];

require_once __DIR__ . '/student_header.php';
?>
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white border-0 pt-4 px-4 pb-2">
                <h4 class="fw-bold mb-1 text-dark"><i class="fas fa-user-edit text-primary me-2"></i> Edit Student Profile</h4>
                <p class="text-muted small mb-0">Update your permitted personal details and communication contacts.</p>
            </div>
            <div class="card-body p-4">
                <?php if ($msg): ?>
                    <div class="alert alert-success alert-dismissible fade show rounded-4" role="alert">
                        <i class="fas fa-check-circle me-2"></i> <?php echo htmlspecialchars($msg); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                <?php if ($err): ?>
                    <div class="alert alert-danger alert-dismissible fade show rounded-4" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i> <?php echo htmlspecialchars($err); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <form method="post">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Enrollment Number</label>
                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($student['enrollment_no'] ?? ''); ?>" disabled readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">University Email</label>
                            <input type="email" class="form-control" value="<?php echo htmlspecialchars($student['email'] ?? ''); ?>" disabled readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Semester & Division</label>
                            <input type="text" class="form-control" value="Semester <?php echo htmlspecialchars($student['semester'] ?? '1'); ?> (Division <?php echo htmlspecialchars($student['division'] ?? 'A'); ?>)" disabled readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Current CGPA</label>
                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($student['cgpa'] !== null ? $student['cgpa'] : 'N/A'); ?>" disabled readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">First Name *</label>
                            <input type="text" name="first_name" class="form-control" value="<?php echo htmlspecialchars($student['first_name'] ?? ''); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Last Name</label>
                            <input type="text" name="last_name" class="form-control" value="<?php echo htmlspecialchars($student['last_name'] ?? ''); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Mobile Number</label>
                            <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($student['phone'] ?? ''); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Date of Birth</label>
                            <input type="date" name="dob" class="form-control" value="<?php echo htmlspecialchars($student['dob'] ?? ''); ?>">
                        </div>
                        <div class="col-md-12">
                            <label class="form-label small fw-semibold">Residential Address</label>
                            <textarea name="address" class="form-control" rows="3"><?php echo htmlspecialchars($student['address'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <div class="mt-4 pt-2 text-end">
                        <button type="submit" name="save_profile" class="btn btn-primary px-4 fw-semibold">
                            <i class="fas fa-save me-1"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/student_footer.php'; ?>
