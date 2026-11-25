<?php
$page_title = 'Announcements';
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

$ann_res = mysqli_query($db, "SELECT * FROM announcements 
    WHERE target_role IN ('student','all') 
    AND (target_semester='all' OR target_semester='$sem')
    AND (target_division='all' OR target_division='$div')
    ORDER BY is_pinned DESC, created_at DESC");

require_once __DIR__ . '/student_header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-scroll text-primary me-2"></i> Department Announcements</h4>
        <p class="text-muted small mb-0">Official academic notices, exam circulars, and departmental guidelines.</p>
    </div>
</div>

<div class="row g-4">
    <?php if (!$ann_res || mysqli_num_rows($ann_res) === 0): ?>
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-4 p-5 text-center text-muted">
                <i class="fas fa-scroll fs-1 mb-3 text-secondary opacity-50"></i>
                <h5>No Announcements Published</h5>
                <p>New notices from the department will appear here.</p>
            </div>
        </div>
    <?php else: while ($a = mysqli_fetch_assoc($ann_res)): ?>
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-4 <?php echo $a['is_pinned'] ? 'border-start border-4 border-warning' : ''; ?>">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div>
                            <?php if ($a['is_pinned']): ?>
                                <span class="badge bg-warning text-dark me-2"><i class="fas fa-thumbtack me-1"></i> Pinned</span>
                            <?php endif; ?>
                            <span class="badge bg-secondary"><?php echo strtoupper(htmlspecialchars($a['poster_role'])); ?></span>
                            <?php if ($a['target_semester'] !== 'all'): ?>
                                <span class="badge bg-light text-dark border ms-1">Sem <?php echo htmlspecialchars($a['target_semester']); ?></span>
                            <?php endif; ?>
                        </div>
                        <small class="text-muted"><i class="fas fa-clock me-1"></i> <?php echo date('d M Y, g:i A', strtotime($a['created_at'])); ?></small>
                    </div>
                    <h5 class="fw-bold text-dark mt-2 mb-2"><?php echo htmlspecialchars($a['title']); ?></h5>
                    <p class="text-muted mb-0" style="white-space: pre-line;"><?php echo htmlspecialchars($a['content']); ?></p>
                </div>
            </div>
        </div>
    <?php endwhile; endif; ?>
</div>

<?php require_once __DIR__ . '/student_footer.php'; ?>
