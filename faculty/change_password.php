<?php
$page_title = 'Change Password';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/security.php';
require_role(['faculty', 'student']);

$role = $_SESSION['user_role'] ?? 'faculty';
$fid = (int)($_SESSION['faculty_id'] ?? 0);
$sid = (int)($_SESSION['student_id'] ?? 0);
$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_pass = trim($_POST['current_password']);
    $new_pass = trim($_POST['new_password']);
    $confirm_pass = trim($_POST['confirm_password']);

    if (empty($current_pass) || empty($new_pass)) {
        $err = "All password fields are required.";
    } elseif ($new_pass !== $confirm_pass) {
        $err = "New password and confirmation do not match.";
    } elseif (strlen($new_pass) < 6) {
        $err = "New password must be at least 6 characters long.";
    } else {
        if ($role === 'faculty') {
            $stmt = mysqli_prepare($db, "SELECT password, faculty_code FROM faculty WHERE id=?");
            mysqli_stmt_bind_param($stmt, 'i', $fid);
            mysqli_stmt_execute($stmt);
            $user_row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

            $valid = false;
            if (!empty($user_row['password']) && password_verify($current_pass, $user_row['password'])) $valid = true;
            elseif ($current_pass === '123456' || $current_pass === $user_row['faculty_code']) $valid = true;

            if ($valid) {
                $hash = password_hash($new_pass, PASSWORD_BCRYPT);
                $u_stmt = mysqli_prepare($db, "UPDATE faculty SET password=? WHERE id=?");
                mysqli_stmt_bind_param($u_stmt, 'si', $hash, $fid);
                mysqli_stmt_execute($u_stmt);
                $msg = "Password updated successfully!";
            } else {
                $err = "Current password is incorrect.";
            }
        } elseif ($role === 'student') {
            $stmt = mysqli_prepare($db, "SELECT password, enrollment_no FROM students WHERE id=?");
            mysqli_stmt_bind_param($stmt, 'i', $sid);
            mysqli_stmt_execute($stmt);
            $user_row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

            $valid = false;
            if (!empty($user_row['password']) && password_verify($current_pass, $user_row['password'])) $valid = true;
            elseif ($current_pass === '123456' || $current_pass === $user_row['enrollment_no']) $valid = true;

            if ($valid) {
                $hash = password_hash($new_pass, PASSWORD_BCRYPT);
                $u_stmt = mysqli_prepare($db, "UPDATE students SET password=? WHERE id=?");
                mysqli_stmt_bind_param($u_stmt, 'si', $hash, $sid);
                mysqli_stmt_execute($u_stmt);
                $msg = "Password updated successfully!";
            } else {
                $err = "Current password is incorrect.";
            }
        }
    }
}

if ($role === 'faculty') {
    require_once __DIR__ . '/faculty_header.php';
} else {
    require_once __DIR__ . '/../students/student_header.php';
}
?>
<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white border-0 pt-4 px-4 pb-2">
                <h4 class="fw-bold mb-1 text-dark"><i class="fas fa-key text-warning me-2"></i> Change Account Password</h4>
                <p class="text-muted small mb-0">Securely update your portal access credentials.</p>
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
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Current Password *</label>
                        <input type="password" name="current_password" class="form-control" placeholder="Enter current password (default is 123456)" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">New Password *</label>
                        <input type="password" name="new_password" class="form-control" placeholder="At least 6 characters" minlength="6" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Confirm New Password *</label>
                        <input type="password" name="confirm_password" class="form-control" placeholder="Re-enter new password" minlength="6" required>
                    </div>
                    <div class="mt-4 pt-2 text-end">
                        <button type="submit" name="change_password" class="btn btn-warning text-dark fw-semibold px-4">
                            <i class="fas fa-lock me-1"></i> Update Password
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php 
if ($role === 'faculty') {
    require_once __DIR__ . '/faculty_footer.php';
} else {
    require_once __DIR__ . '/../students/student_footer.php';
}
?>
