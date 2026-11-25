<?php
$page_title = 'Question Paper Management';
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

// Handle Delete Question Paper
if (isset($_GET['action']) && $_GET['action'] === 'delete') {
    $del_id = (int)($_GET['id'] ?? 0);
    $del = mysqli_prepare($db, "DELETE FROM question_papers WHERE id=? AND uploaded_by=?");
    mysqli_stmt_bind_param($del, 'ii', $del_id, $fid);
    if (mysqli_stmt_execute($del)) {
        $msg = "Question paper deleted successfully.";
    }
}

// Handle Upload Question Paper
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_paper'])) {
    $sub_id = (int)$_POST['subject_id'];
    $sem = (int)$_POST['semester'];
    $exam_type = trim($_POST['exam_type']);
    $exam_year = (int)$_POST['exam_year'];
    $exam_month = trim($_POST['exam_month']);
    $title = trim($_POST['title']);
    $file_path = null;

    if (!empty($_FILES['paper_pdf']['name'])) {
        $up_dir = __DIR__ . '/../uploads/question_papers';
        if (!is_dir($up_dir)) mkdir($up_dir, 0777, true);
        $ext = strtolower(pathinfo($_FILES['paper_pdf']['name'], PATHINFO_EXTENSION));
        if ($ext !== 'pdf') {
            $err = "Question papers must be uploaded in PDF format.";
        } else {
            $fn = 'qp_' . time() . '_' . rand(1000, 9999) . '.pdf';
            if (move_uploaded_file($_FILES['paper_pdf']['tmp_name'], $up_dir . '/' . $fn)) {
                $file_path = 'uploads/question_papers/' . $fn;
            }
        }
    } else {
        $err = "Please select a PDF file.";
    }

    if (!$err && !empty($title) && $file_path) {
        $ins = mysqli_prepare($db, "INSERT INTO question_papers (subject_id, semester, exam_type, exam_year, exam_month, title, file_path, uploaded_by, uploaded_role) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'faculty')");
        mysqli_stmt_bind_param($ins, 'iisisssi', $sub_id, $sem, $exam_type, $exam_year, $exam_month, $title, $file_path, $fid);
        if (mysqli_stmt_execute($ins)) {
            $msg = "Question paper uploaded successfully and made available to enrolled students.";
        } else {
            $err = "Database error: " . mysqli_error($db);
        }
    }
}

// Fetch question papers
$qp_stmt = mysqli_prepare($db, "SELECT qp.*, s.subject_name, s.subject_code 
    FROM question_papers qp 
    JOIN subjects s ON s.id=qp.subject_id 
    WHERE qp.uploaded_by=? 
    ORDER BY qp.exam_year DESC, qp.created_at DESC");
mysqli_stmt_bind_param($qp_stmt, 'i', $fid);
mysqli_stmt_execute($qp_stmt);
$papers = mysqli_stmt_get_result($qp_stmt);

require_once __DIR__ . '/faculty_header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-file-alt text-primary me-2"></i> Question Paper Management</h4>
        <p class="text-muted small mb-0">Upload past and current examination papers (Mid-Sem, Remedial, End-Sem) in PDF format.</p>
    </div>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#uploadPaperModal">
        <i class="fas fa-upload me-1"></i> Upload Question Paper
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
                        <th>Title / Exam</th>
                        <th>Subject</th>
                        <th>Semester</th>
                        <th>Exam Type</th>
                        <th>Year & Session</th>
                        <th>File</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($papers) === 0): ?>
                        <tr><td colspan="7" class="text-center py-4 text-muted">No question papers uploaded yet. Click "Upload Question Paper" to add.</td></tr>
                    <?php else: while ($qp = mysqli_fetch_assoc($papers)): 
                        $badge_t = ($qp['exam_type'] === 'End-Semester') ? 'bg-danger' : (($qp['exam_type'] === 'Remedial') ? 'bg-warning text-dark' : 'bg-primary');
                    ?>
                        <tr>
                            <td class="fw-bold text-dark"><?php echo htmlspecialchars($qp['title']); ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($qp['subject_code']); ?></strong><br>
                                <small class="text-muted"><?php echo htmlspecialchars($qp['subject_name']); ?></small>
                            </td>
                            <td>Semester <?php echo htmlspecialchars($qp['semester']); ?></td>
                            <td><span class="badge <?php echo $badge_t; ?>"><?php echo htmlspecialchars($qp['exam_type']); ?></span></td>
                            <td><?php echo htmlspecialchars($qp['exam_month'] ? $qp['exam_month'] . ' ' : '') . htmlspecialchars($qp['exam_year']); ?></td>
                            <td>
                                <a href="<?php echo $base_url . '/' . htmlspecialchars($qp['file_path']); ?>" download class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-file-pdf me-1"></i> Download PDF
                                </a>
                            </td>
                            <td class="text-end">
                                <a href="question_papers.php?action=delete&id=<?php echo $qp['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this question paper permanently?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Upload Question Paper Modal -->
<div class="modal fade" id="uploadPaperModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Upload Question Paper (PDF)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="post" enctype="multipart/form-data">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Subject & Semester *</label>
                        <select name="subject_selection" class="form-select" required onchange="
                            const opt = this.options[this.selectedIndex];
                            document.getElementById('qp_sub').value = opt.dataset.sub;
                            document.getElementById('qp_sem').value = opt.dataset.sem;
                        ">
                            <option value="">-- Choose Subject & Semester --</option>
                            <?php foreach ($assigned as $as): ?>
                                <option value="<?php echo $as['subject_id']; ?>" data-sub="<?php echo $as['subject_id']; ?>" data-sem="<?php echo $as['semester']; ?>">
                                    <?php echo htmlspecialchars($as['subject_code']); ?> - <?php echo htmlspecialchars($as['subject_name']); ?> (Sem <?php echo $as['semester']; ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <input type="hidden" name="subject_id" id="qp_sub">
                        <input type="hidden" name="semester" id="qp_sem">
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Examination Type *</label>
                            <select name="exam_type" class="form-select" required>
                                <option value="Mid-Semester">Mid-Semester</option>
                                <option value="Remedial">Remedial</option>
                                <option value="End-Semester">End-Semester</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Examination Year *</label>
                            <input type="number" name="exam_year" class="form-control" value="<?php echo date('Y'); ?>" min="2018" max="<?php echo date('Y') + 1; ?>" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Exam Month / Session</label>
                        <select name="exam_month" class="form-select">
                            <option value="January">January</option>
                            <option value="March" selected>March</option>
                            <option value="May">May</option>
                            <option value="October">October</option>
                            <option value="November">November</option>
                            <option value="December">December</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Paper Title *</label>
                        <input type="text" name="title" class="form-control" placeholder="E.g., Mid-Sem Exam Paper - Operating Systems (March 2025)" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Question Paper PDF File *</label>
                        <input type="file" name="paper_pdf" class="form-control" accept=".pdf" required>
                        <small class="text-muted">Must be in PDF format.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="upload_paper" class="btn btn-primary px-4">Upload Paper</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/faculty_footer.php'; ?>
