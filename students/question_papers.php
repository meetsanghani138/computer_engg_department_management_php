<?php
$page_title = 'Question Papers';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/security.php';
require_role(['student']);

$sid = (int)($_SESSION['student_id'] ?? 0);
$st_q = mysqli_prepare($db, "SELECT semester FROM students WHERE id=?");
mysqli_stmt_bind_param($st_q, 'i', $sid);
mysqli_stmt_execute($st_q);
$student = mysqli_fetch_assoc(mysqli_stmt_get_result($st_q));
$sem = (int)($student['semester'] ?? 1);

// Fetch question papers for this student's semester or previous semesters
$filter_sem = (int)($_GET['semester'] ?? $sem);
$qp_stmt = mysqli_prepare($db, "SELECT qp.*, s.subject_name, s.subject_code 
    FROM question_papers qp 
    JOIN subjects s ON s.id=qp.subject_id 
    WHERE qp.semester=? 
    ORDER BY qp.exam_year DESC, qp.exam_type ASC");
mysqli_stmt_bind_param($qp_stmt, 'i', $filter_sem);
mysqli_stmt_execute($qp_stmt);
$papers = mysqli_stmt_get_result($qp_stmt);

require_once __DIR__ . '/student_header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-file-alt text-primary me-2"></i> University Question Papers Archive</h4>
        <p class="text-muted small mb-0">Past mid-semester, remedial, and end-semester university examination papers.</p>
    </div>
    <form method="get" class="d-flex gap-2">
        <select name="semester" class="form-select form-select-sm" style="width:140px;" onchange="this.form.submit()">
            <?php for ($i = 1; $i <= 8; $i++): ?>
                <option value="<?php echo $i; ?>" <?php echo $filter_sem === $i ? 'selected' : ''; ?>>Semester <?php echo $i; ?></option>
            <?php endfor; ?>
        </select>
    </form>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Title / Exam Paper</th>
                        <th>Subject</th>
                        <th>Examination Type</th>
                        <th>Year & Session</th>
                        <th class="text-end">Download</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($papers) === 0): ?>
                        <tr><td colspan="5" class="text-center py-4 text-muted">No question papers uploaded for Semester <?php echo $filter_sem; ?>.</td></tr>
                    <?php else: while ($qp = mysqli_fetch_assoc($papers)): 
                        $badge_t = ($qp['exam_type'] === 'End-Semester') ? 'bg-danger' : (($qp['exam_type'] === 'Remedial') ? 'bg-warning text-dark' : 'bg-primary');
                    ?>
                        <tr>
                            <td class="fw-bold text-dark"><?php echo htmlspecialchars($qp['title']); ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($qp['subject_code']); ?></strong><br>
                                <small class="text-muted"><?php echo htmlspecialchars($qp['subject_name']); ?></small>
                            </td>
                            <td><span class="badge <?php echo $badge_t; ?>"><?php echo htmlspecialchars($qp['exam_type']); ?></span></td>
                            <td><?php echo htmlspecialchars($qp['exam_month'] ? $qp['exam_month'] . ' ' : '') . htmlspecialchars($qp['exam_year']); ?></td>
                            <td class="text-end">
                                <a href="<?php echo $base_url . '/' . htmlspecialchars($qp['file_path']); ?>" download class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-file-pdf me-1"></i> Download PDF
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/student_footer.php'; ?>
