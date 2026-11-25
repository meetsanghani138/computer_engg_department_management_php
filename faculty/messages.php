<?php
$page_title = 'Messages / Queries';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/security.php';
require_role(['faculty', 'admin', 'student']);

$role = $_SESSION['user_role'] ?? 'faculty';
$my_id = ($role === 'faculty') ? (int)($_SESSION['faculty_id'] ?? 0) : (($role === 'student') ? (int)($_SESSION['student_id'] ?? 0) : 1);
$msg = '';
$err = '';

// Handle Send Reply / Message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $receiver_type = trim($_POST['receiver_type']);
    $receiver_id = (int)$_POST['receiver_id'];
    $subject = trim($_POST['subject']);
    $message = trim($_POST['message']);

    if (empty($subject) || empty($message)) {
        $err = "Subject and message are required.";
    } else {
        $ins = mysqli_prepare($db, "INSERT INTO messages (sender_type, sender_id, receiver_type, receiver_id, subject, message) VALUES (?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($ins, 'sisiss', $role, $my_id, $receiver_type, $receiver_id, $subject, $message);
        if (mysqli_stmt_execute($ins)) {
            $msg = "Message sent successfully!";
        } else {
            $err = "Failed to send message: " . mysqli_error($db);
        }
    }
}

// Fetch messages received by this user
$rec_stmt = mysqli_prepare($db, "SELECT m.*, 
    CASE 
        WHEN m.sender_type='student' THEN (SELECT CONCAT(s.first_name, ' ', s.last_name, ' (', s.enrollment_no, ')') FROM students s WHERE s.id=m.sender_id)
        WHEN m.sender_type='faculty' THEN (SELECT CONCAT(f.first_name, ' ', f.last_name, ' (', f.faculty_code, ')') FROM faculty f WHERE f.id=m.sender_id)
        ELSE 'Department Admin'
    END as sender_name
    FROM messages m 
    WHERE m.receiver_type=? AND m.receiver_id=?
    ORDER BY m.created_at DESC");
mysqli_stmt_bind_param($rec_stmt, 'si', $role, $my_id);
mysqli_stmt_execute($rec_stmt);
$inbox = mysqli_stmt_get_result($rec_stmt);

// Fetch students for composing message (if faculty)
$students_res = mysqli_query($db, "SELECT id, enrollment_no, first_name, last_name FROM students ORDER BY enrollment_no ASC LIMIT 50");

if ($role === 'faculty') {
    require_once __DIR__ . '/faculty_header.php';
} else {
    require_once __DIR__ . '/../includes/header.php';
    require_once __DIR__ . '/../includes/sidebar.php';
}
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-comments text-primary me-2"></i> Messages & Student Queries</h4>
        <p class="text-muted small mb-0">Communicate directly with students, answer academic queries, and provide guidance.</p>
    </div>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#composeModal">
        <i class="fas fa-edit me-1"></i> Compose Message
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
        <h6 class="fw-bold text-dark mb-3"><i class="fas fa-inbox text-secondary me-2"></i> Inbox (<?php echo mysqli_num_rows($inbox); ?>)</h6>
        <div class="list-group list-group-flush">
            <?php if (mysqli_num_rows($inbox) === 0): ?>
                <div class="text-center py-4 text-muted">No messages in your inbox.</div>
            <?php else: while ($m = mysqli_fetch_assoc($inbox)): ?>
                <div class="list-group-item px-0 py-3 border-bottom">
                    <div class="d-flex justify-content-between align-items-start mb-1">
                        <div>
                            <span class="badge bg-secondary me-2"><?php echo strtoupper(htmlspecialchars($m['sender_type'])); ?></span>
                            <strong class="text-dark"><?php echo htmlspecialchars($m['sender_name'] ?: 'Unknown'); ?></strong>
                        </div>
                        <small class="text-muted"><?php echo date('d M Y, g:i A', strtotime($m['created_at'])); ?></small>
                    </div>
                    <div class="fw-semibold text-primary mt-1"><?php echo htmlspecialchars($m['subject']); ?></div>
                    <p class="text-muted small mb-0 mt-1"><?php echo nl2br(htmlspecialchars($m['message'])); ?></p>
                </div>
            <?php endwhile; endif; ?>
        </div>
    </div>
</div>

<!-- Compose Modal -->
<div class="modal fade" id="composeModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Send Message</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="post">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Recipient Type</label>
                        <select name="receiver_type" class="form-select" required>
                            <option value="student">Student</option>
                            <option value="admin">Administrator / HOD</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Student Recipient</label>
                        <select name="receiver_id" class="form-select" required>
                            <?php while ($st = mysqli_fetch_assoc($students_res)): 
                                $sn = trim(($st['first_name'] ?? '') . ' ' . ($st['last_name'] ?? ''));
                            ?>
                                <option value="<?php echo $st['id']; ?>"><?php echo htmlspecialchars($st['enrollment_no']); ?> - <?php echo htmlspecialchars($sn); ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Subject *</label>
                        <input type="text" name="subject" class="form-control" placeholder="E.g., Query regarding Assignment 2 submission" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Message *</label>
                        <textarea name="message" class="form-control" rows="4" placeholder="Enter message..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="send_message" class="btn btn-primary px-4">Send Message</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php 
if ($role === 'faculty') {
    require_once __DIR__ . '/faculty_footer.php';
} else {
    require_once __DIR__ . '/../includes/footer.php';
}
?>
