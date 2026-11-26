<?php
$page_title = 'My Subjects';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/security.php';
require_role(['faculty']);

$fid = (int)($_SESSION['faculty_id'] ?? 0);
$q = mysqli_prepare($db, "SELECT fs.subject_id, fs.semester, fs.division, s.subject_code, s.subject_name, s.type, s.credits,
    (SELECT COUNT(*) FROM e_contents WHERE subject_id=fs.subject_id AND semester=fs.semester AND division=fs.division) as materials_count,
    (SELECT COUNT(*) FROM assignments WHERE subject_id=fs.subject_id AND semester=fs.semester AND division=fs.division) as assignments_count,
    (SELECT COUNT(*) FROM students WHERE semester=fs.semester AND division COLLATE utf8mb4_unicode_ci = fs.division COLLATE utf8mb4_unicode_ci) as students_count
    FROM faculty_subjects fs 
    JOIN subjects s ON s.id=fs.subject_id 
    WHERE fs.faculty_id=? 
    ORDER BY fs.semester, s.subject_name");
mysqli_stmt_bind_param($q, 'i', $fid);
mysqli_stmt_execute($q);
$subjects = mysqli_stmt_get_result($q);

require_once __DIR__ . '/faculty_header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-book-open text-primary me-2"></i> My Assigned Subjects</h4>
        <p class="text-muted small mb-0">View all curriculum courses, divisions, and linked courseware assigned to you.</p>
    </div>
    <a href="<?php echo $base_url; ?>/econtent/index.php" class="btn btn-primary btn-sm">
        <i class="fas fa-cloud-upload-alt me-1"></i> Upload E-Content
    </a>
</div>

<div class="row g-4">
    <?php if (mysqli_num_rows($subjects) === 0): ?>
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-4 p-5 text-center text-muted">
                <i class="fas fa-book-reader fs-1 mb-3 text-secondary opacity-50"></i>
                <h5>No Assigned Subjects Found</h5>
                <p>You have not been assigned any subjects yet. Contact the Computer Engineering Department HOD or Administrator.</p>
            </div>
        </div>
    <?php else: while ($sub = mysqli_fetch_assoc($subjects)): ?>
        <div class="col-md-6 col-xl-4">
            <div class="card border-0 shadow-sm rounded-4 h-100 hover-shadow transition">
                <div class="card-body p-4 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="badge bg-secondary"><?php echo htmlspecialchars($sub['subject_code']); ?></span>
                        <span class="badge bg-primary bg-opacity-10 text-primary">Sem <?php echo htmlspecialchars($sub['semester']); ?> &bull; Div <?php echo htmlspecialchars($sub['division']); ?></span>
                    </div>
                    <h5 class="fw-bold text-dark mb-2"><?php echo htmlspecialchars($sub['subject_name']); ?></h5>
                    <div class="text-muted small mb-3">
                        <span class="me-3"><i class="fas fa-graduation-cap me-1"></i> <?php echo htmlspecialchars($sub['type'] ?? 'Theory'); ?></span>
                        <span><i class="fas fa-award me-1"></i> <?php echo htmlspecialchars($sub['credits']); ?> Credits</span>
                    </div>
                    <div class="row g-2 text-center py-2 border-top border-bottom my-auto">
                        <div class="col-4">
                            <div class="fw-bold text-dark"><?php echo (int)$sub['students_count']; ?></div>
                            <small class="text-muted" style="font-size:11px;">Students</small>
                        </div>
                        <div class="col-4">
                            <div class="fw-bold text-dark"><?php echo (int)$sub['materials_count']; ?></div>
                            <small class="text-muted" style="font-size:11px;">Materials</small>
                        </div>
                        <div class="col-4">
                            <div class="fw-bold text-dark"><?php echo (int)$sub['assignments_count']; ?></div>
                            <small class="text-muted" style="font-size:11px;">Assignments</small>
                        </div>
                    </div>
                    <div class="d-flex gap-2 mt-3 pt-2">
                        <a href="<?php echo $base_url; ?>/econtent/manage.php?subject_id=<?php echo $sub['subject_id']; ?>&semester=<?php echo $sub['semester']; ?>&division=<?php echo urlencode($sub['division']); ?>" class="btn btn-outline-primary btn-sm flex-fill">
                            <i class="fas fa-folder-open me-1"></i> Courseware
                        </a>
                        <a href="<?php echo $base_url; ?>/faculty/attendance.php?subject_id=<?php echo $sub['subject_id']; ?>&semester=<?php echo $sub['semester']; ?>&division=<?php echo urlencode($sub['division']); ?>" class="btn btn-outline-success btn-sm flex-fill">
                            <i class="fas fa-clipboard-check me-1"></i> Attendance
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php endwhile; endif; ?>
</div>
<?php require_once __DIR__ . '/faculty_footer.php'; ?>
