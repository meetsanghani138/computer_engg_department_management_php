<?php
$page_title = 'Student Notifications';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/security.php';
require_role(['faculty', 'admin']);

$fid = (int)($_SESSION['faculty_id'] ?? 0);
$msg = '';
$err = '';

// Assigned classes
$class_stmt = mysqli_prepare($db, "SELECT DISTINCT semester, division FROM faculty_subjects WHERE faculty_id=? ORDER BY semester, division");
mysqli_stmt_bind_param($class_stmt, 'i', $fid);
mysqli_stmt_execute($class_stmt);
$classes_res = mysqli_stmt_get_result($class_stmt);
$classes = [];
while ($c = mysqli_fetch_assoc($classes_res)) $classes[] = $c;

// Send Notification to Students
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_notification'])) {
    $target_scope = trim($_POST['target_scope']); // 'all' or 'specific'
    $title = trim($_POST['title']);
    $message = trim($_POST['message']);
    $sem = ($target_scope === 'all') ? 'all' : trim($_POST['semester']);
    $div = ($target_scope === 'all') ? 'all' : trim($_POST['division']);

    if (empty($title) || empty($message)) {
        $err = "Title and message are required.";
    } else {
        $ins = mysqli_prepare($db, "INSERT INTO notifications (user_type, semester, division, title, message, notification_type, created_by, creator_role) VALUES ('student', ?, ?, ?, ?, 'faculty_broadcast', ?, 'faculty')");
        mysqli_stmt_bind_param($ins, 'ssssi', $sem, $div, $title, $message, $fid);
        if (mysqli_stmt_execute($ins)) {
            $msg = "Notification sent successfully to students!";
        } else {
            $err = "Error sending notification: " . mysqli_error($db);
        }
    }
}

// Fetch notifications sent by this faculty or department
$notif_list = mysqli_query($db, "SELECT * FROM notifications WHERE created_by=$fid OR (user_type IN ('faculty','all')) ORDER BY created_at DESC LIMIT 30");

require_once __DIR__ . '/faculty_header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-bell text-primary me-2"></i> Student Notifications & Alerts</h4>
        <p class="text-muted small mb-0">Broadcast instant notifications and critical alerts to specific classes or all students.</p>
    </div>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#sendNotifModal">
        <i class="fas fa-paper-plane me-1"></i> Send Notification
    </button>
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

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-4">
        <div class="list-group list-group-flush">
            <?php if (!$notif_list || mysqli_num_rows($notif_list) === 0): ?>
                <div class="text-center py-4 text-muted">No notifications sent yet. Click "Send Notification" to broadcast.</div>
            <?php else: while ($n = mysqli_fetch_assoc($notif_list)): ?>
                <div class="list-group-item px-0 py-3">
                    <div class="d-flex justify-content-between align-items-start mb-1">
                        <div>
                            <span class="badge bg-primary bg-opacity-10 text-primary me-2"><?php echo htmlspecialchars($n['notification_type']); ?></span>
                            <?php if ($n['semester'] !== 'all'): ?>
                                <span class="badge bg-light text-dark border">Sem <?php echo htmlspecialchars($n['semester']); ?> (<?php echo htmlspecialchars($n['division']); ?>)</span>
                            <?php else: ?>
                                <span class="badge bg-light text-dark border">All Students</span>
                            <?php endif; ?>
                        </div>
                        <small class="text-muted"><?php echo date('d M Y, g:i A', strtotime($n['created_at'])); ?></small>
                    </div>
                    <h6 class="fw-bold text-dark mt-2 mb-1"><?php echo htmlspecialchars($n['title']); ?></h6>
                    <p class="text-muted small mb-0"><?php echo htmlspecialchars($n['message']); ?></p>
                </div>
            <?php endwhile; endif; ?>
        </div>
    </div>
</div>

<!-- Send Notification Modal -->
<div class="modal fade" id="sendNotifModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Broadcast Student Notification</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="post">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Target Audience *</label>
                        <select name="target_scope" class="form-select" id="targetScope" onchange="
                            document.getElementById('specificScopeRow').style.display = (this.value === 'specific') ? 'flex' : 'none';
                        ">
                            <option value="all">All My Assigned Students</option>
                            <option value="specific">Specific Semester & Division</option>
                        </select>
                    </div>

                    <div class="row g-2 mb-3" id="specificScopeRow" style="display:none;">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Semester</label>
                            <select name="semester" class="form-select">
                                <?php foreach ($classes as $c): ?>
                                    <option value="<?php echo $c['semester']; ?>">Semester <?php echo $c['semester']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Division</label>
                            <select name="division" class="form-select">
                                <?php foreach ($classes as $c): ?>
                                    <option value="<?php echo $c['division']; ?>">Division <?php echo $c['division']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Notification Title *</label>
                        <input type="text" name="title" class="form-control" placeholder="E.g., Reminder: Submit Project Synopsis by Tomorrow" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Message Content *</label>
                        <textarea name="message" class="form-control" rows="4" placeholder="Type notification details..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="send_notification" class="btn btn-primary px-4">Broadcast</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/faculty_footer.php'; ?>
