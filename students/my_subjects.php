<?php
$page_title = 'My Subjects';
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

$q = mysqli_prepare($db, "SELECT s.*, 
    (SELECT COUNT(*) FROM e_contents WHERE subject_id=s.id AND semester=? AND (division=? OR division='all') AND visibility_status='Published') as materials_count,
    (SELECT COUNT(*) FROM assignments WHERE subject_id=s.id AND semester=? AND (division=? OR division='all')) as assignments_count,
    (SELECT COUNT(*) FROM question_papers WHERE subject_id=s.id) as papers_count,
    GROUP_CONCAT(DISTINCT COALESCE(NULLIF(f.name,''), CONCAT(f.first_name, ' ', f.last_name)) SEPARATOR ', ') as faculty_names
    FROM subjects s 
    LEFT JOIN faculty_subjects fs ON fs.subject_id=s.id AND fs.semester=? AND fs.division=?
    LEFT JOIN faculty f ON f.id=fs.faculty_id
    WHERE s.semester=? 
    GROUP BY s.id 
    ORDER BY s.subject_name");
mysqli_stmt_bind_param($q, 'isisisi', $sem, $div, $sem, $div, $sem, $div, $sem);
mysqli_stmt_execute($q);
$subjects = mysqli_stmt_get_result($q);

require_once __DIR__ . '/student_header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-book-open text-primary me-2"></i> My Semester Subjects</h4>
        <p class="text-muted small mb-0">Assigned curriculum for Semester <?php echo $sem; ?> (Division <?php echo htmlspecialchars($div); ?>).</p>
    </div>
</div>

<div class="row g-4">
    <?php if (mysqli_num_rows($subjects) === 0): ?>
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-4 p-5 text-center text-muted">
                <i class="fas fa-book-reader fs-1 mb-3 text-secondary opacity-50"></i>
                <h5>No Subjects Enrolled</h5>
                <p>No subjects found for Semester <?php echo $sem; ?>. Contact the administration.</p>
            </div>
        </div>
    <?php else: while ($sub = mysqli_fetch_assoc($subjects)): ?>
        <div class="col-md-6 col-xl-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="badge bg-secondary"><?php echo htmlspecialchars($sub['subject_code']); ?></span>
                        <span class="badge bg-primary bg-opacity-10 text-primary"><?php echo htmlspecialchars($sub['type'] ?? 'Theory'); ?> &bull; <?php echo htmlspecialchars($sub['credits']); ?> Credits</span>
                    </div>
                    <h5 class="fw-bold text-dark mb-2"><?php echo htmlspecialchars($sub['subject_name']); ?></h5>
                    <div class="small text-muted mb-3">
                        <i class="fas fa-chalkboard-teacher text-primary me-1"></i> Faculty: <strong><?php echo htmlspecialchars($sub['faculty_names'] ?: 'Assigned Faculty'); ?></strong>
                    </div>

                    <div class="row g-2 text-center py-2 border-top border-bottom my-auto">
                        <div class="col-4">
                            <div class="fw-bold text-dark"><?php echo (int)$sub['materials_count']; ?></div>
                            <small class="text-muted" style="font-size:11px;">Materials</small>
                        </div>
                        <div class="col-4">
                            <div class="fw-bold text-dark"><?php echo (int)$sub['assignments_count']; ?></div>
                            <small class="text-muted" style="font-size:11px;">Assignments</small>
                        </div>
                        <div class="col-4">
                            <div class="fw-bold text-dark"><?php echo (int)$sub['papers_count']; ?></div>
                            <small class="text-muted" style="font-size:11px;">Papers</small>
                        </div>
                    </div>

                    <div class="d-flex gap-2 mt-3 pt-2">
                        <a href="<?php echo $base_url; ?>/students/study_materials.php?subject_id=<?php echo $sub['id']; ?>" class="btn btn-outline-primary btn-sm flex-fill">
                            <i class="fas fa-folder-open me-1"></i> Materials
                        </a>
                        <a href="<?php echo $base_url; ?>/students/assignments.php?subject_id=<?php echo $sub['id']; ?>" class="btn btn-outline-warning text-dark btn-sm flex-fill">
                            <i class="fas fa-tasks me-1"></i> Assignments
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php endwhile; endif; ?>
</div>
<?php require_once __DIR__ . '/student_footer.php'; ?>
