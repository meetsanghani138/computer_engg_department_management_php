<?php
$page_title = 'Examination Results';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/security.php';
require_role(['student']);

$sid = (int)($_SESSION['student_id'] ?? 0);
$st_q = mysqli_prepare($db, "SELECT semester, cgpa FROM students WHERE id=?");
mysqli_stmt_bind_param($st_q, 'i', $sid);
mysqli_stmt_execute($st_q);
$student = mysqli_fetch_assoc(mysqli_stmt_get_result($st_q));
$sem = (int)($student['semester'] ?? 1);

// Fetch student examination results
$results_q = mysqli_prepare($db, "SELECT er.*, s.subject_code, s.subject_name, s.credits 
    FROM examination_results er 
    JOIN subjects s ON s.id=er.subject_id 
    WHERE er.student_id=? 
    ORDER BY er.exam_year DESC, er.semester DESC, s.subject_name ASC");
mysqli_stmt_bind_param($results_q, 'i', $sid);
mysqli_stmt_execute($results_q);
$results = mysqli_stmt_get_result($results_q);

require_once __DIR__ . '/student_header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-award text-primary me-2"></i> Semester Examination Results & Marks</h4>
        <p class="text-muted small mb-0">Official academic evaluation records, mid-semester, and university grades.</p>
    </div>
    <div class="card border-0 shadow-sm px-3 py-2 bg-white rounded-pill">
        <span class="small text-muted">Cumulative GPA:</span>
        <strong class="text-primary ms-1 fs-6"><?php echo htmlspecialchars($student['cgpa'] !== null ? $student['cgpa'] : 'N/A'); ?></strong>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Subject Code</th>
                        <th>Course Name</th>
                        <th>Semester</th>
                        <th>Exam Type</th>
                        <th>Year</th>
                        <th>Marks Obtained</th>
                        <th>Grade</th>
                        <th>Result Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($results) === 0): ?>
                        <tr><td colspan="8" class="text-center py-4 text-muted">No examination results published yet.</td></tr>
                    <?php else: while ($r = mysqli_fetch_assoc($results)): ?>
                        <tr>
                            <td><span class="badge bg-secondary"><?php echo htmlspecialchars($r['subject_code']); ?></span></td>
                            <td class="fw-bold text-dark"><?php echo htmlspecialchars($r['subject_name']); ?></td>
                            <td>Semester <?php echo htmlspecialchars($r['semester']); ?></td>
                            <td><?php echo htmlspecialchars($r['exam_type']); ?></td>
                            <td><?php echo htmlspecialchars($r['exam_year']); ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($r['marks_obtained']); ?></strong> / <?php echo htmlspecialchars($r['max_marks']); ?>
                            </td>
                            <td><span class="badge bg-primary bg-opacity-10 text-primary fw-bold"><?php echo htmlspecialchars($r['grade'] ?? '—'); ?></span></td>
                            <td>
                                <?php if ($r['status'] === 'Pass'): ?>
                                    <span class="badge bg-success">Pass</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Fail</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/student_footer.php'; ?>
