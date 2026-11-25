<?php
$page_title = 'Profile Settings';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/security.php';
require_role(['faculty']);

$fid = (int)($_SESSION['faculty_id'] ?? 0);
$msg = '';
$err = '';

// Update Profile
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_profile'])) {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $phone = trim($_POST['phone']);
    $cabin_no = trim($_POST['cabin_no']);
    $specialization = trim($_POST['specialization']);

    if (empty($first_name)) {
        $err = "First name is required.";
    } else {
        $full = trim($first_name . ' ' . $last_name);
        $up = mysqli_prepare($db, "UPDATE faculty SET first_name=?, last_name=?, name=?, phone=?, cabin_no=?, specialization=? WHERE id=?");
        mysqli_stmt_bind_param($up, 'ssssssi', $first_name, $last_name, $full, $phone, $cabin_no, $specialization, $fid);
        if (mysqli_stmt_execute($up)) {
            $_SESSION['faculty_name'] = $full;
            $msg = "Profile settings updated successfully!";
        } else {
            $err = "Database error: " . mysqli_error($db);
        }
    }
}

// Fetch faculty info
$faculty_stmt = mysqli_prepare($db, "SELECT * FROM faculty WHERE id=? LIMIT 1");
mysqli_stmt_bind_param($faculty_stmt, 'i', $fid);
mysqli_stmt_execute($faculty_stmt);
$faculty = mysqli_fetch_assoc(mysqli_stmt_get_result($faculty_stmt)) ?: [];

require_once __DIR__ . '/faculty_header.php';
?>
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white border-0 pt-4 px-4 pb-2">
                <h4 class="fw-bold mb-1 text-dark"><i class="fas fa-user-cog text-primary me-2"></i> Faculty Profile Settings</h4>
                <p class="text-muted small mb-0">Update your contact information, office cabin, and academic specialization details.</p>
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
                            <label class="form-label small fw-semibold">Faculty ID / Code</label>
                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($faculty['faculty_code'] ?? ''); ?>" disabled readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">University Email</label>
                            <input type="email" class="form-control" value="<?php echo htmlspecialchars($faculty['email'] ?? ''); ?>" disabled readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">First Name *</label>
                            <input type="text" name="first_name" class="form-control" value="<?php echo htmlspecialchars($faculty['first_name'] ?? ''); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Last Name</label>
                            <input type="text" name="last_name" class="form-control" value="<?php echo htmlspecialchars($faculty['last_name'] ?? ''); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Phone / Mobile</label>
                            <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($faculty['phone'] ?? ''); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Cabin / Office Location</label>
                            <input type="text" name="cabin_no" class="form-control" value="<?php echo htmlspecialchars($faculty['cabin_no'] ?? ''); ?>" placeholder="E.g., Academic Block 3, Cabin 304">
                        </div>
                        <div class="col-md-12">
                            <label class="form-label small fw-semibold">Academic Specialization / Research Area</label>
                            <input type="text" name="specialization" class="form-control" value="<?php echo htmlspecialchars($faculty['specialization'] ?? ''); ?>" placeholder="E.g., Cloud Computing, Machine Learning, Cyber Security">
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
<?php require_once __DIR__ . '/faculty_footer.php'; ?>
