<?php
$page_title = 'Placement Drives';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/security.php';
require_role(['student']);

$sid = (int)($_SESSION['student_id'] ?? 0);
$st_q = mysqli_prepare($db, "SELECT * FROM students WHERE id=?");
mysqli_stmt_bind_param($st_q, 'i', $sid);
mysqli_stmt_execute($st_q);
$student = mysqli_fetch_assoc(mysqli_stmt_get_result($st_q));

$msg = '';
$err = '';

// Handle Direct Application
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply_drive'])) {
    $drive_id = (int)$_POST['drive_id'];

    // Check existing application
    $chk = mysqli_prepare($db, "SELECT id FROM placement_applications WHERE drive_id=? AND student_id=?");
    mysqli_stmt_bind_param($chk, 'ii', $drive_id, $sid);
    mysqli_stmt_execute($chk);
    if (mysqli_num_rows(mysqli_stmt_get_result($chk)) > 0) {
        $err = "You have already applied for this placement drive.";
    } else {
        $ins = mysqli_prepare($db, "INSERT INTO placement_applications (drive_id, student_id, status, application_date, applied_at) VALUES (?, ?, 'Applied', NOW(), NOW())");
        mysqli_stmt_bind_param($ins, 'ii', $drive_id, $sid);
        if (mysqli_stmt_execute($ins)) {
            $msg = "Application submitted successfully! Track your status under My Applications.";
        } else {
            $err = "Database error: " . mysqli_error($db);
        }
    }
}

// Fetch placement drives
$drives = mysqli_query($db, "SELECT d.*, 
    (SELECT status FROM placement_applications WHERE drive_id=d.drive_id AND student_id=$sid) as applied_status
    FROM placement_drives d 
    WHERE d.drive_status IN ('Upcoming','Active') 
    ORDER BY d.drive_date ASC");

require_once __DIR__ . '/student_header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-building text-primary me-2"></i> Campus Placement Opportunities</h4>
        <p class="text-muted small mb-0">Check eligibility, verify job descriptions, and apply for on-campus company drives.</p>
    </div>
    <a href="<?php echo $base_url; ?>/students/my_applications.php" class="btn btn-primary btn-sm">
        <i class="fas fa-briefcase me-1"></i> My Applications
    </a>
</div>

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

<div class="row g-4">
    <?php if (!$drives || mysqli_num_rows($drives) === 0): ?>
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-4 p-5 text-center text-muted">
                <i class="fas fa-briefcase fs-1 mb-3 text-secondary opacity-50"></i>
                <h5>No Active Placement Drives</h5>
                <p>New campus recruitment drives will be posted here as soon as announced.</p>
            </div>
        </div>
    <?php else: while ($d = mysqli_fetch_assoc($drives)): 
        // Eligibility check
        $eligible = ($d['minimum_cgpa'] <= 0 || ($student['cgpa'] !== null && $student['cgpa'] >= $d['minimum_cgpa']))
            && (!$d['eligible_semester'] || in_array((string)$student['semester'], array_map('trim', explode(',', $d['eligible_semester']))))
            && ((int)$d['backlogs_allowed'] === 1 || (int)($student['backlogs_count'] ?? 0) === 0);
    ?>
        <div class="col-md-6 col-xl-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-1"><?php echo htmlspecialchars($d['drive_status'] ?: 'Active'); ?></span>
                        <small class="text-muted"><i class="fas fa-calendar-day me-1"></i> <?php echo date('d M Y', strtotime($d['drive_date'])); ?></small>
                    </div>

                    <div class="d-flex align-items-center gap-3 mb-3">
                        <?php if (!empty($d['company_logo'])): ?>
                            <img src="<?php echo $base_url . '/' . htmlspecialchars($d['company_logo']); ?>" alt="Logo" style="height:44px; width:44px; object-fit:contain;" class="border rounded-2 p-1 bg-white">
                        <?php else: ?>
                            <div class="rounded-2 p-2 bg-light border text-primary" style="width:44px;height:44px;display:grid;place-items:center;">
                                <i class="fas fa-building fs-4"></i>
                            </div>
                        <?php endif; ?>
                        <div>
                            <h5 class="fw-bold mb-0 text-dark"><?php echo htmlspecialchars($d['company_name']); ?></h5>
                            <small class="text-muted"><?php echo htmlspecialchars($d['job_location'] ?? 'India'); ?></small>
                        </div>
                    </div>

                    <h6 class="fw-semibold text-primary mb-2"><?php echo htmlspecialchars($d['job_role']); ?></h6>

                    <div class="small text-muted mb-3 flex-grow-1">
                        <div><i class="fas fa-money-bill-wave text-success me-1"></i> <strong>Package:</strong> <?php echo htmlspecialchars($d['salary_package'] ?: ($d['package_lpa'] ? $d['package_lpa'] . ' LPA' : 'Best in Industry')); ?></div>
                        <div><i class="fas fa-user-graduate text-info me-1"></i> <strong>Min. CGPA:</strong> <?php echo htmlspecialchars($d['minimum_cgpa'] ?? '0.00'); ?></div>
                        <div><i class="fas fa-clock text-warning me-1"></i> <strong>Deadline:</strong> <?php echo htmlspecialchars($d['application_deadline'] ? date('d M Y', strtotime($d['application_deadline'])) : 'Open'); ?></div>
                        <?php if (!empty($d['required_skills'])): ?>
                            <div class="mt-1"><i class="fas fa-code text-secondary me-1"></i> <strong>Skills:</strong> <?php echo htmlspecialchars($d['required_skills']); ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="pt-3 border-top mt-auto">
                        <?php if ($d['applied_status']): ?>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="badge bg-success py-2 px-3"><i class="fas fa-check me-1"></i> <?php echo htmlspecialchars($d['applied_status']); ?></span>
                                <a href="<?php echo $base_url; ?>/students/my_applications.php" class="btn btn-sm btn-outline-secondary">Track Status</a>
                            </div>
                        <?php elseif (!$eligible): ?>
                            <div class="alert alert-warning py-2 small mb-0">
                                <i class="fas fa-exclamation-triangle me-1"></i> Eligibility criteria not met (CGPA or Semester).
                            </div>
                        <?php else: ?>
                            <form method="post">
                                <input type="hidden" name="drive_id" value="<?php echo $d['drive_id'] ?: $d['id']; ?>">
                                <button type="submit" name="apply_drive" class="btn btn-primary btn-sm w-100 fw-semibold" onclick="return confirm('Confirm application for <?php echo addslashes($d['company_name']); ?>?')">
                                    <i class="fas fa-paper-plane me-1"></i> Apply for this Drive
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endwhile; endif; ?>
</div>

<?php require_once __DIR__ . '/student_footer.php'; ?>
