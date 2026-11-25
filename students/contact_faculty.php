<?php
$page_title = 'Contact Faculty';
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

$msg = '';
$err = '';

// Handle Send Query
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_query'])) {
    $fac_id = (int)$_POST['faculty_id'];
    $subject = trim($_POST['subject']);
    $message = trim($_POST['message']);

    if (empty($subject) || empty($message)) {
        $err = "Subject and message are required.";
    } else {
        $ins = mysqli_prepare($db, "INSERT INTO messages (sender_type, sender_id, receiver_type, receiver_id, subject, message) VALUES ('student', ?, 'faculty', ?, ?, ?)");
        mysqli_stmt_bind_param($ins, 'iiss', $sid, $fac_id, $subject, $message);
        if (mysqli_stmt_execute($ins)) {
            $msg = "Message sent to faculty successfully!";
        } else {
            $err = "Database error: " . mysqli_error($db);
        }
    }
}

// Fetch assigned faculty for this student's semester and division
$faculty_stmt = mysqli_prepare($db, "SELECT DISTINCT f.*, s.subject_name, s.subject_code 
    FROM faculty_subjects fs 
    JOIN faculty f ON f.id=fs.faculty_id 
    JOIN subjects s ON s.id=fs.subject_id 
    WHERE fs.semester=? AND (fs.division=? OR fs.division='all') 
    ORDER BY f.first_name, s.subject_name");
mysqli_stmt_bind_param($faculty_stmt, 'is', $sem, $div);
mysqli_stmt_execute($faculty_stmt);
$faculty_list = mysqli_stmt_get_result($faculty_stmt);

// Fetch student's sent/received messages
$msg_q = mysqli_query($db, "SELECT m.*, 
    COALESCE(NULLIF(f.name,''), CONCAT(f.first_name, ' ', f.last_name)) as faculty_name 
    FROM messages m 
    JOIN faculty f ON f.id=IF(m.sender_type='faculty', m.sender_id, m.receiver_id) 
    WHERE (m.sender_type='student' AND m.sender_id=$sid) OR (m.receiver_type='student' AND m.receiver_id=$sid) 
    ORDER BY m.created_at DESC");

require_once __DIR__ . '/student_header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-comments text-primary me-2"></i> Contact Faculty & Academic Queries</h4>
        <p class="text-muted small mb-0">Reach out directly to your semester professors, mentors, and lab in-charges.</p>
    </div>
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

<!-- Assigned Faculty Cards -->
<h5 class="fw-bold text-dark mb-3"><i class="fas fa-chalkboard-teacher text-primary me-2"></i> Your Course Professors</h5>
<div class="row g-4 mb-4">
    <?php if (mysqli_num_rows($faculty_list) === 0): ?>
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-4 p-4 text-center text-muted">
                No faculty members assigned to your semester and division currently.
            </div>
        </div>
    <?php else: while ($f = mysqli_fetch_assoc($faculty_list)): 
        $fn = trim(($f['first_name'] ?? '') . ' ' . ($f['last_name'] ?? ''));
        if ($fn === '') $fn = $f['name'] ?? 'Faculty Member';
    ?>
        <div class="col-md-6 col-xl-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4 d-flex flex-column">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="rounded-circle text-white d-flex align-items-center justify-content-center fw-bold" style="width:48px;height:48px;background:var(--stu-primary);font-size:18px;">
                            <?php echo strtoupper(substr($fn, 0, 1)); ?>
                        </div>
                        <div>
                            <h6 class="fw-bold text-dark mb-0"><?php echo htmlspecialchars($fn); ?></h6>
                            <small class="text-muted"><?php echo htmlspecialchars($f['designation'] ?? 'Professor'); ?></small>
                        </div>
                    </div>
                    <div class="small text-muted mb-3 flex-grow-1">
                        <div><i class="fas fa-book text-primary me-1"></i> <strong>Subject:</strong> <?php echo htmlspecialchars($f['subject_code']); ?> - <?php echo htmlspecialchars($f['subject_name']); ?></div>
                        <div><i class="fas fa-envelope text-success me-1"></i> <?php echo htmlspecialchars($f['email'] ?? '—'); ?></div>
                        <div><i class="fas fa-door-open text-warning me-1"></i> Cabin: <?php echo htmlspecialchars($f['cabin_no'] ?? 'Department Block'); ?></div>
                    </div>
                    <button class="btn btn-outline-primary btn-sm mt-auto" data-bs-toggle="modal" data-bs-target="#sendQueryModal_<?php echo $f['id']; ?>">
                        <i class="fas fa-envelope me-1"></i> Send Query
                    </button>
                </div>
            </div>
        </div>

        <!-- Query Modal -->
        <div class="modal fade" id="sendQueryModal_<?php echo $f['id']; ?>" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Message <?php echo htmlspecialchars($fn); ?></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form method="post">
                        <input type="hidden" name="faculty_id" value="<?php echo $f['id']; ?>">
                        <div class="modal-body p-4">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Subject / Query Topic *</label>
                                <input type="text" name="subject" class="form-control" placeholder="E.g., Query regarding project deadline / lab viva" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Detailed Query *</label>
                                <textarea name="message" class="form-control" rows="4" placeholder="Type your academic question or message..." required></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" name="send_query" class="btn btn-primary px-4">Send Message</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endwhile; endif; ?>
</div>

<!-- Conversation History -->
<div class="card border-0 shadow-sm rounded-4">
    <div class="card-header bg-white border-0 pt-4 px-4 pb-2">
        <h5 class="fw-bold mb-0 text-dark"><i class="fas fa-history text-secondary me-2"></i> Query Thread & Responses</h5>
    </div>
    <div class="card-body p-4">
        <div class="list-group list-group-flush">
            <?php if (!$msg_q || mysqli_num_rows($msg_q) === 0): ?>
                <div class="text-center py-4 text-muted">You have not sent any queries yet.</div>
            <?php else: while ($m = mysqli_fetch_assoc($msg_q)): 
                $is_from_me = ($m['sender_type'] === 'student');
            ?>
                <div class="list-group-item px-0 py-3 border-bottom">
                    <div class="d-flex justify-content-between align-items-start mb-1">
                        <div>
                            <span class="badge <?php echo $is_from_me ? 'bg-secondary' : 'bg-primary'; ?> me-2">
                                <?php echo $is_from_me ? 'Sent to: ' . htmlspecialchars($m['faculty_name']) : 'From: ' . htmlspecialchars($m['faculty_name']); ?>
                            </span>
                            <strong class="text-dark"><?php echo htmlspecialchars($m['subject']); ?></strong>
                        </div>
                        <small class="text-muted"><?php echo date('d M Y, g:i A', strtotime($m['created_at'])); ?></small>
                    </div>
                    <p class="text-muted small mb-0 mt-2" style="white-space:pre-line;"><?php echo htmlspecialchars($m['message']); ?></p>
                </div>
            <?php endwhile; endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/student_footer.php'; ?>
