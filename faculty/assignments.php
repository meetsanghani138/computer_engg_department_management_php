<?php
$page_title = 'Assignment Management';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/security.php';
require_role(['faculty', 'admin']);

$fid = (int)($_SESSION['faculty_id'] ?? 0);
$msg = '';
$err = '';

// Assigned subjects
$assigned = [];
$ass_q = mysqli_prepare($db, "SELECT fs.*, s.subject_name, s.subject_code FROM faculty_subjects fs JOIN subjects s ON s.id=fs.subject_id WHERE fs.faculty_id=? ORDER BY fs.semester, s.subject_name");
mysqli_stmt_bind_param($ass_q, 'i', $fid);
mysqli_stmt_execute($ass_q);
$ass_res = mysqli_stmt_get_result($ass_q);
while ($r = mysqli_fetch_assoc($ass_res)) $assigned[] = $r;

// Create New Assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_assignment'])) {
    $sub_id = (int)$_POST['subject_id'];
    $sem = (int)$_POST['semester'];
    $div = trim($_POST['division']);
    $title = trim($_POST['title']);
    $desc = trim($_POST['description']);
    $instructions = trim($_POST['instructions']);
    $due_date = trim($_POST['due_date']);
    $max_marks = (float)($_POST['maximum_marks'] ?? 100);
    $unit = (int)($_POST['unit_number'] ?? 1);
    $allow_late = isset($_POST['allow_late']) ? 1 : 0;
    $file_path = null;

    if (!empty($_FILES['file']['name'])) {
        $up_dir = __DIR__ . '/../uploads/assignments';
        if (!is_dir($up_dir)) mkdir($up_dir, 0777, true);
        $ext = pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION);
        $fn = 'assign_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
        if (move_uploaded_file($_FILES['file']['tmp_name'], $up_dir . '/' . $fn)) {
            $file_path = 'uploads/assignments/' . $fn;
        }
    }

    if (empty($title)) {
        $err = "Assignment title is required.";
    } else {
        $ins = mysqli_prepare($db, "INSERT INTO assignments (faculty_id, subject_id, semester, division, unit_number, title, description, instructions, file_path, issue_date, due_date, maximum_marks, allow_late_submission, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, CURDATE(), ?, ?, ?, 'Published')");
        mysqli_stmt_bind_param($ins, 'iiiissssssdi', $fid, $sub_id, $sem, $div, $unit, $title, $desc, $instructions, $file_path, $due_date, $max_marks, $allow_late);
        if (mysqli_stmt_execute($ins)) {
            $msg = "Assignment '$title' created and published successfully!";

            // Notify students
            $notif_title = "New Assignment: " . $title;
            $notif_msg = "A new assignment has been uploaded for Semester $sem Division $div. Due date: " . date('d M Y', strtotime($due_date));
            $n_stmt = mysqli_prepare($db, "INSERT INTO notifications (user_type, semester, division, title, message, notification_type, reference_url, created_by, creator_role) VALUES ('student', ?, ?, ?, ?, 'assignment', '/CEDMS/auth/learning_subject.php', ?, 'faculty')");
            $s_str = (string)$sem;
            mysqli_stmt_bind_param($n_stmt, 'ssssi', $s_str, $div, $notif_title, $notif_msg, $fid);
            mysqli_stmt_execute($n_stmt);
        } else {
            $err = "Database error creating assignment: " . mysqli_error($db);
        }
    }
}

// Fetch all assignments created by faculty
$list_q = mysqli_prepare($db, "SELECT a.*, s.subject_name, s.subject_code,
    (SELECT COUNT(*) FROM assignment_submissions WHERE assignment_id=a.assignment_id) as total_submissions,
    (SELECT COUNT(*) FROM assignment_submissions WHERE assignment_id=a.assignment_id AND status='Reviewed') as reviewed_submissions,
    (SELECT COUNT(*) FROM students WHERE semester=a.semester AND division=a.division) as enrolled_students
    FROM assignments a
    JOIN subjects s ON s.id=a.subject_id
    WHERE a.faculty_id=?
    ORDER BY a.created_at DESC");
mysqli_stmt_bind_param($list_q, 'i', $fid);
mysqli_stmt_execute($list_q);
$assignments = mysqli_stmt_get_result($list_q);

require_once __DIR__ . '/faculty_header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-tasks text-primary me-2"></i> Assignment Management</h4>
        <p class="text-muted small mb-0">Create homework, projects, and lab assignments for your assigned subjects.</p>
    </div>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createAssignmentModal">
        <i class="fas fa-plus me-1"></i> Create Assignment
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
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Title & Details</th>
                        <th>Subject / Class</th>
                        <th>Due Date</th>
                        <th>Max Marks</th>
                        <th>Submissions</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($assignments) === 0): ?>
                        <tr><td colspan="6" class="text-center py-4 text-muted">No assignments created yet. Click "Create Assignment" to add one.</td></tr>
                    <?php else: while ($a = mysqli_fetch_assoc($assignments)): 
                        $pct = $a['enrolled_students'] > 0 ? round(($a['total_submissions'] / $a['enrolled_students']) * 100) : 0;
                    ?>
                        <tr>
                            <td>
                                <div class="fw-bold text-dark"><?php echo htmlspecialchars($a['title']); ?></div>
                                <small class="text-muted">Unit <?php echo htmlspecialchars($a['unit_number']); ?> &bull; Issued: <?php echo date('d M Y', strtotime($a['issue_date'])); ?></small>
                                <?php if (!empty($a['file_path'])): ?>
                                    <div class="mt-1"><a href="<?php echo $base_url . '/' . htmlspecialchars($a['file_path']); ?>" download class="badge bg-light text-primary border text-decoration-none"><i class="fas fa-paperclip me-1"></i> Attachment</a></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?php echo htmlspecialchars($a['subject_code']); ?></strong><br>
                                <span class="badge bg-light text-dark border">Sem <?php echo htmlspecialchars($a['semester']); ?> (<?php echo htmlspecialchars($a['division']); ?>)</span>
                            </td>
                            <td class="text-nowrap">
                                <span class="<?php echo (strtotime($a['due_date']) < time()) ? 'text-danger fw-bold' : 'text-dark'; ?>">
                                    <?php echo date('d M Y', strtotime($a['due_date'])); ?>
                                </span>
                            </td>
                            <td><strong><?php echo htmlspecialchars($a['maximum_marks']); ?></strong></td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge bg-primary"><?php echo (int)$a['total_submissions']; ?> / <?php echo (int)$a['enrolled_students']; ?></span>
                                    <small class="text-muted">(<?php echo (int)$a['reviewed_submissions']; ?> reviewed)</small>
                                </div>
                            </td>
                            <td class="text-end">
                                <a href="assignment_submissions.php?assignment_id=<?php echo $a['assignment_id']; ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-file-signature me-1"></i> View Submissions
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: Create Assignment -->
<div class="modal fade" id="createAssignmentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Create New Assignment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="post" enctype="multipart/form-data">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Subject & Class *</label>
                            <select name="subject_selection" class="form-select" required onchange="
                                const opt = this.options[this.selectedIndex];
                                document.getElementById('m_sub').value = opt.dataset.sub;
                                document.getElementById('m_sem').value = opt.dataset.sem;
                                document.getElementById('m_div').value = opt.dataset.div;
                            ">
                                <option value="">-- Choose Subject & Class --</option>
                                <?php foreach ($assigned as $as): ?>
                                    <option value="<?php echo $as['subject_id']; ?>" data-sub="<?php echo $as['subject_id']; ?>" data-sem="<?php echo $as['semester']; ?>" data-div="<?php echo $as['division']; ?>">
                                        <?php echo htmlspecialchars($as['subject_code']); ?> - <?php echo htmlspecialchars($as['subject_name']); ?> (Sem <?php echo $as['semester']; ?> - <?php echo $as['division']; ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <input type="hidden" name="subject_id" id="m_sub">
                            <input type="hidden" name="semester" id="m_sem">
                            <input type="hidden" name="division" id="m_div">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Unit Number</label>
                            <input type="number" name="unit_number" class="form-control" value="1" min="1" max="10">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Maximum Marks</label>
                            <input type="number" name="maximum_marks" class="form-control" value="100" min="10" max="100">
                        </div>

                        <div class="col-md-12">
                            <label class="form-label small fw-semibold">Assignment Title *</label>
                            <input type="text" name="title" class="form-control" placeholder="E.g., Assignment 1: CPU Scheduling & Process Synchronization" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Submission Deadline *</label>
                            <input type="date" name="due_date" class="form-control" required value="<?php echo date('Y-m-d', strtotime('+14 days')); ?>">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Assignment File (PDF/DOCX)</label>
                            <input type="file" name="file" class="form-control" accept=".pdf,.doc,.docx,.zip">
                        </div>

                        <div class="col-md-12">
                            <label class="form-label small fw-semibold">Problem Statement / Questions</label>
                            <textarea name="description" class="form-control" rows="3" placeholder="Enter problem statements or overview of the assignment..."></textarea>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label small fw-semibold">Instructions for Students</label>
                            <textarea name="instructions" class="form-control" rows="2" placeholder="Submission format, plagiarism warning, naming conventions..."></textarea>
                        </div>

                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="allow_late" id="allowLate" value="1">
                                <label class="form-check-label small" for="allowLate">Allow late submissions with penalty / late flag</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="create_assignment" class="btn btn-primary px-4">Publish Assignment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/faculty_footer.php'; ?>
