<?php
$page_title = 'Assignment Submissions';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/security.php';
require_role(['student']);

$sid = (int)($_SESSION['student_id'] ?? 0);

// Fetch all student submissions
$sql = "SELECT sub.*, a.title as assignment_title, a.due_date, a.maximum_marks, s.subject_code, s.subject_name,
    COALESCE(NULLIF(f.name,''), CONCAT(f.first_name, ' ', f.last_name)) as faculty_name
    FROM assignment_submissions sub
    JOIN assignments a ON a.assignment_id=sub.assignment_id
    JOIN subjects s ON s.id=a.subject_id
    LEFT JOIN faculty f ON f.id=a.faculty_id
    WHERE sub.student_id=?
    ORDER BY sub.submission_date DESC";

$stmt = mysqli_prepare($db, $sql);
mysqli_stmt_bind_param($stmt, 'i', $sid);
mysqli_stmt_execute($stmt);
$submissions = mysqli_stmt_get_result($stmt);

require_once __DIR__ . '/student_header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-file-upload text-primary me-2"></i> My Assignment Submissions</h4>
        <p class="text-muted small mb-0">Track all your submitted homework, evaluations, marks, and faculty comments.</p>
    </div>
    <a href="<?php echo $base_url; ?>/students/assignments.php" class="btn btn-primary btn-sm">
        <i class="fas fa-tasks me-1"></i> View All Assignments
    </a>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Assignment</th>
                        <th>Subject</th>
                        <th>Submitted At</th>
                        <th>Status</th>
                        <th>My File</th>
                        <th>Marks Awarded</th>
                        <th>Faculty Feedback</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($submissions) === 0): ?>
                        <tr><td colspan="7" class="text-center py-4 text-muted">You have not submitted any assignments yet.</td></tr>
                    <?php else: while ($sub = mysqli_fetch_assoc($submissions)): 
                        $status_badge = 'bg-info text-dark';
                        if ($sub['status'] === 'Reviewed') $status_badge = 'bg-success';
                        elseif ($sub['status'] === 'Late Submitted') $status_badge = 'bg-warning text-dark';
                    ?>
                        <tr>
                            <td class="fw-bold text-dark"><?php echo htmlspecialchars($sub['assignment_title']); ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($sub['subject_code']); ?></strong><br>
                                <small class="text-muted"><?php echo htmlspecialchars($sub['subject_name']); ?></small>
                            </td>
                            <td class="text-nowrap small text-muted">
                                <?php echo date('d M Y, g:i A', strtotime($sub['submission_date'])); ?>
                            </td>
                            <td>
                                <span class="badge <?php echo $status_badge; ?>"><?php echo htmlspecialchars($sub['status']); ?></span>
                            </td>
                            <td>
                                <?php if (!empty($sub['file_path'])): ?>
                                    <a href="<?php echo $base_url . '/' . htmlspecialchars($sub['file_path']); ?>" download class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-download me-1"></i> Download
                                    </a>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($sub['marks'] !== null): ?>
                                    <strong class="text-success"><?php echo htmlspecialchars($sub['marks']); ?></strong> / <?php echo htmlspecialchars($sub['maximum_marks']); ?>
                                <?php else: ?>
                                    <span class="text-muted small">Pending Review</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($sub['feedback'])): ?>
                                    <small class="text-dark fw-medium"><?php echo htmlspecialchars($sub['feedback']); ?></small>
                                <?php else: ?>
                                    <span class="text-muted small">—</span>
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
