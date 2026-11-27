<?php
$page_title = 'PPT & Notes';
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

$q = mysqli_prepare($db, "SELECT e.*, s.subject_name, s.subject_code,
    COALESCE(NULLIF(f.name,''), CONCAT(f.first_name, ' ', f.last_name)) as faculty_name
    FROM e_contents e
    JOIN subjects s ON s.id=e.subject_id
    LEFT JOIN faculty f ON f.id=e.faculty_id
    WHERE e.semester=? AND (TRIM(UPPER(e.division))=TRIM(UPPER(?)) OR LOWER(e.division)='all' OR e.division='' OR e.division IS NULL) 
    AND e.category IN ('Presentation (PPT)', 'Lecture Slides', 'Handwritten Notes', 'Lecture Notes')
    AND e.visibility_status='Published'
    ORDER BY e.uploaded_at DESC");
mysqli_stmt_bind_param($q, 'is', $sem, $div);
mysqli_stmt_execute($q);
$ppt_notes = mysqli_stmt_get_result($q);

require_once __DIR__ . '/student_header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-file-powerpoint text-warning me-2"></i> PowerPoint Slide Decks & Notes</h4>
        <p class="text-muted small mb-0">Download faculty lecture slides and handwritten notes for Semester <?php echo $sem; ?>.</p>
    </div>
</div>

<div class="row g-4">
    <?php if (mysqli_num_rows($ppt_notes) === 0): ?>
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-4 p-5 text-center text-muted">
                <i class="fas fa-file-powerpoint fs-1 mb-3 text-warning opacity-50"></i>
                <h5>No Lecture Slides Available</h5>
                <p>Faculty have not uploaded presentation slides for this semester yet.</p>
            </div>
        </div>
    <?php else: while ($p = mysqli_fetch_assoc($ppt_notes)): 
        $is_ppt = in_array(strtolower($p['file_type'] ?? ''), ['ppt', 'pptx']);
    ?>
        <div class="col-md-6 col-xl-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div class="rounded-3 p-2 <?php echo $is_ppt ? 'bg-warning bg-opacity-10 text-warning' : 'bg-danger bg-opacity-10 text-danger'; ?>">
                            <i class="<?php echo $is_ppt ? 'fas fa-file-powerpoint' : 'fas fa-file-pdf'; ?> fs-4"></i>
                        </div>
                        <span class="badge bg-secondary"><?php echo htmlspecialchars($p['subject_code']); ?> (Unit <?php echo htmlspecialchars($p['unit_number']); ?>)</span>
                    </div>

                    <h5 class="fw-bold text-dark mb-1"><?php echo htmlspecialchars($p['title']); ?></h5>
                    <small class="text-muted mb-2">Faculty: <?php echo htmlspecialchars($p['faculty_name'] ?? 'Faculty'); ?></small>

                    <?php if (!empty($p['description'])): ?>
                        <p class="text-muted small flex-grow-1 mb-3"><?php echo htmlspecialchars($p['description']); ?></p>
                    <?php endif; ?>

                    <div class="d-flex justify-content-between align-items-center pt-3 border-top mt-auto">
                        <small class="text-muted"><?php echo date('d M Y', strtotime($p['uploaded_at'])); ?></small>
                        <?php if (!empty($p['file_path'])): ?>
                            <a href="<?php echo $base_url . '/' . htmlspecialchars($p['file_path']); ?>" download class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-download me-1"></i> Download Deck
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endwhile; endif; ?>
</div>

<?php require_once __DIR__ . '/student_footer.php'; ?>
