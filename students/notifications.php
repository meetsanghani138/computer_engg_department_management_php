<?php
$page_title = 'Notifications';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/security.php';
require_role(['student']);

$sid = (int)($_SESSION['student_id'] ?? 0);
$st_q = mysqli_prepare($db, "SELECT semester, division FROM students WHERE id=?");
mysqli_stmt_bind_param($st_q, 'i', $sid);
mysqli_stmt_execute($st_q);
$student = mysqli_fetch_assoc(mysqli_stmt_get_result($st_q));
$sem = (int)($student['semester'] ?? 1);
$div = trim($student['division'] ?? 'A');

// Mark unread as read
mysqli_query($db, "UPDATE notifications SET is_read=1 WHERE user_type IN ('student','all') AND (user_id=$sid OR user_id IS NULL OR semester='$sem')");

$notifs = mysqli_query($db, "SELECT * FROM notifications 
    WHERE (user_type IN ('student','all') OR (user_type='student' AND user_id=$sid) OR (user_type='student' AND semester='$sem' AND (division='all' OR division='$div' OR division IS NULL)))
    ORDER BY created_at DESC LIMIT 50");

require_once __DIR__ . '/student_header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-bell text-primary me-2"></i> All Student Notifications</h4>
        <p class="text-muted small mb-0">System alerts, assignment deadlines, and faculty circulars.</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-4">
        <div class="list-group list-group-flush">
            <?php if (!$notifs || mysqli_num_rows($notifs) === 0): ?>
                <div class="text-center py-4 text-muted">No notifications found in your inbox.</div>
            <?php else: while ($n = mysqli_fetch_assoc($notifs)): ?>
                <div class="list-group-item px-0 py-3 border-bottom">
                    <div class="d-flex justify-content-between align-items-start mb-1">
                        <div>
                            <span class="badge bg-primary bg-opacity-10 text-primary me-2"><?php echo htmlspecialchars($n['notification_type']); ?></span>
                            <?php if (!empty($n['creator_role'])): ?>
                                <span class="badge bg-secondary"><?php echo strtoupper(htmlspecialchars($n['creator_role'])); ?></span>
                            <?php endif; ?>
                        </div>
                        <small class="text-muted"><?php echo date('d M Y, g:i A', strtotime($n['created_at'])); ?></small>
                    </div>
                    <h6 class="fw-bold text-dark mt-2 mb-1"><?php echo htmlspecialchars($n['title']); ?></h6>
                    <p class="text-muted small mb-0"><?php echo htmlspecialchars($n['message']); ?></p>
                    <?php if (!empty($n['reference_url'])): ?>
                        <div class="mt-2">
                            <a href="<?php echo htmlspecialchars($n['reference_url']); ?>" class="btn btn-sm btn-outline-primary py-0 px-2 small">Open Link &rarr;</a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endwhile; endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/student_footer.php'; ?>
