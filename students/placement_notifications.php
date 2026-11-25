<?php
$page_title = 'Placement Notifications';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/security.php';
require_role(['student']);

$sid = (int)($_SESSION['student_id'] ?? 0);
$st_q = mysqli_prepare($db, "SELECT semester FROM students WHERE id=?");
mysqli_stmt_bind_param($st_q, 'i', $sid);
mysqli_stmt_execute($st_q);
$student = mysqli_fetch_assoc(mysqli_stmt_get_result($st_q));
$sem = (int)($student['semester'] ?? 1);

// Fetch placement notifications
$notifs = mysqli_query($db, "SELECT * FROM notifications 
    WHERE (notification_type='placement' OR title LIKE '%Placement%' OR title LIKE '%Drive%')
    AND (user_type IN ('student','all') OR (user_type='student' AND user_id=$sid) OR (user_type='student' AND semester='$sem'))
    ORDER BY created_at DESC");

require_once __DIR__ . '/student_header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-bullhorn text-primary me-2"></i> Placement Alerts & Notifications</h4>
        <p class="text-muted small mb-0">Updates on newly opened corporate drives, interview shortlists, and test instructions.</p>
    </div>
    <a href="<?php echo $base_url; ?>/students/placement_drives.php" class="btn btn-primary btn-sm">
        <i class="fas fa-building me-1"></i> View All Drives
    </a>
</div>

<div class="row g-4">
    <?php if (!$notifs || mysqli_num_rows($notifs) === 0): ?>
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-4 p-5 text-center text-muted">
                <i class="fas fa-bell-slash fs-1 mb-3 text-secondary opacity-50"></i>
                <h5>No Placement Alerts</h5>
                <p>New placement drive alerts and shortlist updates will appear here.</p>
            </div>
        </div>
    <?php else: while ($n = mysqli_fetch_assoc($notifs)): ?>
        <div class="col-md-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold"><i class="fas fa-building me-1"></i> Placement Alert</span>
                        <small class="text-muted"><?php echo date('d M Y, g:i A', strtotime($n['created_at'])); ?></small>
                    </div>
                    <h5 class="fw-bold text-dark mb-2"><?php echo htmlspecialchars($n['title']); ?></h5>
                    <p class="text-muted small mb-3"><?php echo htmlspecialchars($n['message']); ?></p>

                    <a href="<?php echo $base_url; ?>/students/placement_drives.php" class="btn btn-sm btn-outline-primary">
                        View Drives &rarr;
                    </a>
                </div>
            </div>
        </div>
    <?php endwhile; endif; ?>
</div>

<?php require_once __DIR__ . '/student_footer.php'; ?>
