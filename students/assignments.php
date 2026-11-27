<?php
$page_title = 'Assignments';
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

// Handle Student Assignment Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_assignment'])) {
    $assign_id = (int)$_POST['assignment_id'];

    // Verify assignment belongs to student's semester and division
    $v_stmt = mysqli_prepare($db, "SELECT * FROM assignments WHERE assignment_id=? AND semester=? AND (TRIM(UPPER(division))=TRIM(UPPER(?)) OR LOWER(division)='all' OR division='')");
    mysqli_stmt_bind_param($v_stmt, 'iis', $assign_id, $sem, $div);
    mysqli_stmt_execute($v_stmt);
    $assign = mysqli_fetch_assoc(mysqli_stmt_get_result($v_stmt));

    if (!$assign) {
        $err = "Unauthorized or invalid assignment.";
    } elseif (empty($_FILES['submission_file']['name'])) {
        $err = "Please select a file (PDF or DOC/DOCX) to upload.";
    } else {
        $up_dir = __DIR__ . '/../uploads/submissions';
        if (!is_dir($up_dir)) mkdir($up_dir, 0777, true);
        
        $ext = strtolower(pathinfo($_FILES['submission_file']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['pdf', 'doc', 'docx', 'zip'])) {
            $err = "Only PDF, DOC, DOCX, or ZIP files are allowed.";
        } else {
            $fn = 'sub_' . $assign_id . '_' . $sid . '_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['submission_file']['tmp_name'], $up_dir . '/' . $fn)) {
                $sub_path = 'uploads/submissions/' . $fn;
                
                // Determine if late
                $due_ts = strtotime($assign['due_date'] . ' 23:59:59');
                $is_late = time() > $due_ts;
                $status = $is_late ? 'Late Submitted' : 'Submitted';

                // Check existing submission
                $chk = mysqli_prepare($db, "SELECT submission_id FROM assignment_submissions WHERE assignment_id=? AND student_id=?");
                mysqli_stmt_bind_param($chk, 'ii', $assign_id, $sid);
                mysqli_stmt_execute($chk);
                $existing = mysqli_fetch_assoc(mysqli_stmt_get_result($chk));

                if ($existing) {
                    $u_sub = mysqli_prepare($db, "UPDATE assignment_submissions SET file_path=?, submission_date=NOW(), status=? WHERE submission_id=?");
                    mysqli_stmt_bind_param($u_sub, 'ssi', $sub_path, $status, $existing['submission_id']);
                    mysqli_stmt_execute($u_sub);
                    $msg = "Assignment submission replaced successfully!";
                } else {
                    $i_sub = mysqli_prepare($db, "INSERT INTO assignment_submissions (assignment_id, student_id, file_path, status) VALUES (?, ?, ?, ?)");
                    mysqli_stmt_bind_param($i_sub, 'iiss', $assign_id, $sid, $sub_path, $status);
                    mysqli_stmt_execute($i_sub);
                    $msg = "Assignment submitted successfully!";
                }
            } else {
                $err = "File upload failed. Please try again.";
            }
        }
    }
}

// Fetch all assignments for this student
$asg_query = mysqli_prepare($db, "SELECT a.*, s.subject_name, s.subject_code,
    COALESCE(NULLIF(f.name,''), CONCAT(f.first_name, ' ', f.last_name)) as faculty_name,
    sub.submission_id, sub.file_path as submitted_file, sub.submission_date, sub.status as submission_status, sub.marks as awarded_marks, sub.feedback
    FROM assignments a
    JOIN subjects s ON s.id=a.subject_id
    LEFT JOIN faculty f ON f.id=a.faculty_id
    LEFT JOIN assignment_submissions sub ON sub.assignment_id=a.assignment_id AND sub.student_id=?
    WHERE a.semester=? AND (TRIM(UPPER(a.division))=TRIM(UPPER(?)) OR LOWER(a.division)='all' OR a.division='' OR a.division IS NULL)
    ORDER BY a.due_date ASC");
mysqli_stmt_bind_param($asg_query, 'iis', $sid, $sem, $div);
mysqli_stmt_execute($asg_query);
$assignments = mysqli_stmt_get_result($asg_query);

require_once __DIR__ . '/student_header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-tasks text-primary me-2"></i> Class Assignments & Projects</h4>
        <p class="text-muted small mb-0">View instructions, deadlines, download problem statements, and submit solutions.</p>
    </div>
    <a href="<?php echo $base_url; ?>/students/assignment_submissions.php" class="btn btn-outline-primary btn-sm">
        <i class="fas fa-file-signature me-1"></i> My Submission History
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
    <?php if (mysqli_num_rows($assignments) === 0): ?>
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-4 p-5 text-center text-muted">
                <i class="fas fa-clipboard-check fs-1 mb-3 text-secondary opacity-50"></i>
                <h5>No Assignments Found</h5>
                <p>No active assignments published for Semester <?php echo $sem; ?> (Division <?php echo htmlspecialchars($div); ?>).</p>
            </div>
        </div>
    <?php else: while ($a = mysqli_fetch_assoc($assignments)): 
        $is_submitted = !empty($a['submission_id']);
        $sub_st = $a['submission_status'] ?? 'Not Submitted';
        $due_ts = strtotime($a['due_date'] . ' 23:59:59');
        $is_overdue = time() > $due_ts;

        $badge_color = 'bg-secondary';
        if ($sub_st === 'Reviewed') $badge_color = 'bg-success';
        elseif ($sub_st === 'Submitted') $badge_color = 'bg-info text-dark';
        elseif ($sub_st === 'Late Submitted') $badge_color = 'bg-warning text-dark';
        elseif ($is_overdue) $badge_color = 'bg-danger';
    ?>
        <div class="col-md-6 col-xl-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <span class="badge bg-secondary"><?php echo htmlspecialchars($a['subject_code']); ?></span>
                        <span class="badge <?php echo $badge_color; ?> px-3 py-1"><?php echo htmlspecialchars($sub_st); ?></span>
                    </div>

                    <h5 class="fw-bold text-dark mb-1"><?php echo htmlspecialchars($a['title']); ?></h5>
                    <small class="text-muted mb-3">Unit <?php echo htmlspecialchars($a['unit_number']); ?> &bull; Faculty: <?php echo htmlspecialchars($a['faculty_name'] ?? 'Faculty'); ?></small>

                    <?php if (!empty($a['description'])): ?>
                        <p class="text-muted small mb-2"><?php echo htmlspecialchars($a['description']); ?></p>
                    <?php endif; ?>

                    <?php if (!empty($a['instructions'])): ?>
                        <div class="p-2 bg-light rounded-3 small text-muted mb-3 border-start border-3 border-primary">
                            <strong>Instructions:</strong> <?php echo htmlspecialchars($a['instructions']); ?>
                        </div>
                    <?php endif; ?>

                    <div class="row g-2 small text-muted py-2 border-top border-bottom my-auto">
                        <div class="col-6">
                            <i class="fas fa-calendar-alt text-warning me-1"></i> Due: <strong class="<?php echo $is_overdue && !$is_submitted ? 'text-danger' : ''; ?>"><?php echo date('d M Y', strtotime($a['due_date'])); ?></strong>
                        </div>
                        <div class="col-6 text-end">
                            <i class="fas fa-award text-primary me-1"></i> Max Marks: <strong><?php echo htmlspecialchars($a['maximum_marks']); ?></strong>
                        </div>
                    </div>

                    <?php if ($is_submitted && $a['awarded_marks'] !== null): ?>
                        <div class="mt-3 p-3 bg-success bg-opacity-10 rounded-3">
                            <div class="d-flex justify-content-between">
                                <span class="fw-bold text-success">Grade Awarded:</span>
                                <strong class="fs-5 text-dark"><?php echo htmlspecialchars($a['awarded_marks']); ?> / <?php echo htmlspecialchars($a['maximum_marks']); ?></strong>
                            </div>
                            <?php if (!empty($a['feedback'])): ?>
                                <small class="text-muted d-block mt-1"><strong>Feedback:</strong> <?php echo htmlspecialchars($a['feedback']); ?></small>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <div class="d-flex gap-2 mt-3 pt-2">
                        <?php if (!empty($a['file_path'])): ?>
                            <a href="<?php echo $base_url . '/' . htmlspecialchars($a['file_path']); ?>" download class="btn btn-outline-secondary btn-sm flex-fill">
                                <i class="fas fa-download me-1"></i> Questions
                            </a>
                        <?php endif; ?>

                        <button class="btn btn-primary btn-sm flex-fill" data-bs-toggle="modal" data-bs-target="#submitModal_<?php echo $a['assignment_id']; ?>">
                            <i class="fas fa-upload me-1"></i> <?php echo $is_submitted ? 'Replace File' : 'Submit Solution'; ?>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Submit Assignment Modal -->
        <div class="modal fade" id="submitModal_<?php echo $a['assignment_id']; ?>" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Submit Assignment</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form method="post" enctype="multipart/form-data">
                        <input type="hidden" name="assignment_id" value="<?php echo $a['assignment_id']; ?>">
                        <div class="modal-body p-4">
                            <h6 class="fw-bold mb-1"><?php echo htmlspecialchars($a['title']); ?></h6>
                            <small class="text-muted d-block mb-3"><?php echo htmlspecialchars($a['subject_code']); ?> &bull; Deadline: <?php echo date('d M Y', strtotime($a['due_date'])); ?></small>

                            <?php if ($is_submitted): ?>
                                <div class="alert alert-info py-2 small mb-3">
                                    <i class="fas fa-info-circle me-1"></i> You have already submitted. Uploading a new file will replace your previous submission.
                                </div>
                            <?php endif; ?>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Select File (PDF or DOC/DOCX) *</label>
                                <input type="file" name="submission_file" class="form-control" accept=".pdf,.doc,.docx,.zip" required>
                                <small class="text-muted">Maximum file size: 25MB.</small>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" name="submit_assignment" class="btn btn-primary px-4">Submit</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endwhile; endif; ?>
</div>

<?php require_once __DIR__ . '/student_footer.php'; ?>
