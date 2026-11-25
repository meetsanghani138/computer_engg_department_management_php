<?php
$page_title = 'Assignment Submissions';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/security.php';
require_role(['faculty', 'admin']);

$fid = (int)($_SESSION['faculty_id'] ?? 0);
$success_msg = '';

// Handle Review / Grade submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_evaluation'])) {
    $sub_id = (int)$_POST['submission_id'];
    $marks = (float)$_POST['marks'];
    $feedback = trim($_POST['feedback']);

    $upd = mysqli_prepare($db, "UPDATE assignment_submissions SET marks=?, feedback=?, status='Reviewed', evaluated_at=NOW() WHERE submission_id=?");
    mysqli_stmt_bind_param($upd, 'dsi', $marks, $feedback, $sub_id);
    if (mysqli_stmt_execute($upd)) {
        // Also insert into assignment_feedback
        $fb_ins = mysqli_prepare($db, "INSERT INTO assignment_feedback (submission_id, faculty_id, marks, feedback) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE marks=VALUES(marks), feedback=VALUES(feedback), reviewed_at=NOW()");
        mysqli_stmt_bind_param($fb_ins, 'iids', $sub_id, $fid, $marks, $feedback);
        mysqli_stmt_execute($fb_ins);

        $success_msg = "Evaluation saved successfully!";
    }
}

// Fetch faculty assignments for filter dropdown
$my_assignments = [];
$a_q = mysqli_prepare($db, "SELECT a.assignment_id, a.title, a.semester, a.division, s.subject_code FROM assignments a JOIN subjects s ON s.id=a.subject_id WHERE a.faculty_id=? ORDER BY a.created_at DESC");
mysqli_stmt_bind_param($a_q, 'i', $fid);
mysqli_stmt_execute($a_q);
$a_res = mysqli_stmt_get_result($a_q);
while ($ar = mysqli_fetch_assoc($a_res)) $my_assignments[] = $ar;

$sel_assign_id = (int)($_GET['assignment_id'] ?? ($my_assignments[0]['assignment_id'] ?? 0));

// Fetch submissions
$sql = "SELECT sub.*, st.enrollment_no, st.first_name, st.last_name, st.email, a.title as assignment_title, a.due_date, a.maximum_marks, s.subject_code
    FROM assignment_submissions sub
    JOIN assignments a ON a.assignment_id=sub.assignment_id
    JOIN subjects s ON s.id=a.subject_id
    JOIN students st ON st.id=sub.student_id
    WHERE a.faculty_id=?";
$params = [$fid];
$types = 'i';

if ($sel_assign_id > 0) {
    $sql .= " AND a.assignment_id=?";
    $params[] = $sel_assign_id;
    $types .= 'i';
}

$sql .= " ORDER BY sub.submission_date DESC";

$stmt = mysqli_prepare($db, $sql);
mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$submissions = mysqli_stmt_get_result($stmt);

require_once __DIR__ . '/faculty_header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-file-upload text-primary me-2"></i> Assignment Submissions Review</h4>
        <p class="text-muted small mb-0">Grade submitted student documents, check late status, and provide feedback.</p>
    </div>
    <form method="get" class="d-flex gap-2">
        <select name="assignment_id" class="form-select form-select-sm" style="max-width:280px;" onchange="this.form.submit()">
            <option value="0">All Assignments</option>
            <?php foreach ($my_assignments as $ma): ?>
                <option value="<?php echo $ma['assignment_id']; ?>" <?php echo $sel_assign_id == $ma['assignment_id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($ma['subject_code']); ?> - <?php echo htmlspecialchars($ma['title']); ?> (Sem <?php echo $ma['semester']; ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </form>
</div>

<?php if ($success_msg): ?>
    <div class="alert alert-success alert-dismissible fade show rounded-4" role="alert">
        <i class="fas fa-check-circle me-2"></i> <?php echo htmlspecialchars($success_msg); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Student</th>
                        <th>Assignment</th>
                        <th>Submitted On</th>
                        <th>Status</th>
                        <th>Submission File</th>
                        <th>Marks / Evaluation</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($submissions) === 0): ?>
                        <tr><td colspan="7" class="text-center py-4 text-muted">No student submissions found.</td></tr>
                    <?php else: while ($s = mysqli_fetch_assoc($submissions)): 
                        $s_name = trim(($s['first_name'] ?? '') . ' ' . ($s['last_name'] ?? ''));
                        if ($s_name === '') $s_name = 'Student';
                        $is_late = ($s['status'] === 'Late Submitted' || (strtotime($s['submission_date']) > strtotime($s['due_date'] . ' 23:59:59')));
                    ?>
                        <tr>
                            <td>
                                <div class="fw-bold text-dark"><?php echo htmlspecialchars($s_name); ?></div>
                                <small class="text-muted"><?php echo htmlspecialchars($s['enrollment_no']); ?></small>
                            </td>
                            <td>
                                <strong><?php echo htmlspecialchars($s['subject_code']); ?></strong><br>
                                <small class="text-muted"><?php echo htmlspecialchars($s['assignment_title']); ?></small>
                            </td>
                            <td class="text-nowrap">
                                <div><?php echo date('d M Y, g:i A', strtotime($s['submission_date'])); ?></div>
                                <?php if ($is_late): ?>
                                    <span class="badge bg-danger"><i class="fas fa-clock me-1"></i> Late Submission</span>
                                <?php else: ?>
                                    <span class="badge bg-success bg-opacity-10 text-success"><i class="fas fa-check me-1"></i> On Time</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge <?php echo $s['status'] === 'Reviewed' ? 'bg-success' : 'bg-warning text-dark'; ?>">
                                    <?php echo htmlspecialchars($s['status']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if (!empty($s['file_path'])): ?>
                                    <a href="<?php echo $base_url . '/' . htmlspecialchars($s['file_path']); ?>" download class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-file-download me-1"></i> Download Solution
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted small">No file</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($s['marks'] !== null): ?>
                                    <strong><?php echo htmlspecialchars($s['marks']); ?></strong> / <?php echo htmlspecialchars($s['maximum_marks']); ?><br>
                                    <small class="text-muted text-truncate d-inline-block" style="max-width:140px;"><?php echo htmlspecialchars($s['feedback'] ?? ''); ?></small>
                                <?php else: ?>
                                    <span class="text-muted small">Pending Review</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#gradeModal_<?php echo $s['submission_id']; ?>">
                                    <i class="fas fa-check-double me-1"></i> Grade & Feedback
                                </button>

                                <!-- Grade Modal -->
                                <div class="modal fade text-start" id="gradeModal_<?php echo $s['submission_id']; ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <div class="modal-content border-0 shadow">
                                            <div class="modal-header">
                                                <h5 class="modal-title fw-bold">Evaluate Submission</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <form method="post">
                                                <input type="hidden" name="submission_id" value="<?php echo $s['submission_id']; ?>">
                                                <div class="modal-body p-4">
                                                    <div class="mb-3">
                                                        <label class="form-label small text-muted">Student</label>
                                                        <div class="fw-bold"><?php echo htmlspecialchars($s_name); ?> (<?php echo htmlspecialchars($s['enrollment_no']); ?>)</div>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label small text-muted">Assignment</label>
                                                        <div><?php echo htmlspecialchars($s['assignment_title']); ?> (Max Marks: <?php echo htmlspecialchars($s['maximum_marks']); ?>)</div>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label small fw-semibold">Marks Awarded *</label>
                                                        <input type="number" step="0.5" min="0" max="<?php echo htmlspecialchars($s['maximum_marks']); ?>" name="marks" class="form-control" value="<?php echo htmlspecialchars($s['marks'] ?? ''); ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label small fw-semibold">Faculty Feedback / Comments</label>
                                                        <textarea name="feedback" class="form-control" rows="3" placeholder="Provide actionable constructive feedback..."><?php echo htmlspecialchars($s['feedback'] ?? ''); ?></textarea>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" name="save_evaluation" class="btn btn-success px-4">Save Grade</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/faculty_footer.php'; ?>
