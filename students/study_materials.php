<?php
$page_title = 'Study Materials';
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

$sel_sub = (int)($_GET['subject_id'] ?? 0);

$sql = "SELECT e.*, s.subject_name, s.subject_code,
    COALESCE(NULLIF(f.name,''), CONCAT(f.first_name, ' ', f.last_name)) as faculty_name
    FROM e_contents e
    JOIN subjects s ON s.id=e.subject_id
    LEFT JOIN faculty f ON f.id=e.faculty_id
    WHERE e.semester=? AND (TRIM(UPPER(e.division))=TRIM(UPPER(?)) OR LOWER(e.division)='all' OR e.division='' OR e.division IS NULL) AND e.visibility_status='Published'";

$params = [$sem, $div];
$types = 'is';

if ($sel_sub > 0) {
    $sql .= " AND e.subject_id=?";
    $params[] = $sel_sub;
    $types .= 'i';
}

$sql .= " ORDER BY e.uploaded_at DESC";

$stmt = mysqli_prepare($db, $sql);
mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$materials = mysqli_stmt_get_result($stmt);

// Fetch subjects for filter
$sub_q = mysqli_query($db, "SELECT id, subject_code, subject_name FROM subjects WHERE semester=$sem ORDER BY subject_name");

require_once __DIR__ . '/student_header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-folder-open text-primary me-2"></i> Course Study Materials</h4>
        <p class="text-muted small mb-0">Faculty notes, reference materials, syllabus, and video tutorials for Semester <?php echo $sem; ?>.</p>
    </div>
    <form method="get" class="d-flex gap-2">
        <select name="subject_id" class="form-select form-select-sm" style="max-width:240px;" onchange="this.form.submit()">
            <option value="0">All Subjects</option>
            <?php while ($sb = mysqli_fetch_assoc($sub_q)): ?>
                <option value="<?php echo $sb['id']; ?>" <?php echo ($sel_sub == $sb['id']) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($sb['subject_code']); ?> - <?php echo htmlspecialchars($sb['subject_name']); ?>
                </option>
            <?php endwhile; ?>
        </select>
    </form>
</div>

<div class="row g-4">
    <?php if (mysqli_num_rows($materials) === 0): ?>
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-4 p-5 text-center text-muted">
                <i class="fas fa-folder-minus fs-1 mb-3 text-secondary opacity-50"></i>
                <h5>No Study Materials Found</h5>
                <p>Faculty have not published study materials for the selected criteria.</p>
            </div>
        </div>
    <?php else: while ($m = mysqli_fetch_assoc($materials)): ?>
        <div class="col-md-6 col-xl-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <span class="badge bg-secondary"><?php echo htmlspecialchars($m['subject_code']); ?></span>
                        <span class="badge bg-primary bg-opacity-10 text-primary">Unit <?php echo htmlspecialchars($m['unit_number']); ?></span>
                    </div>

                    <h5 class="fw-bold text-dark mb-1"><?php echo htmlspecialchars($m['title']); ?></h5>
                    <small class="text-muted mb-2"><i class="fas fa-tag me-1"></i> <?php echo htmlspecialchars($m['category']); ?> &bull; Faculty: <?php echo htmlspecialchars($m['faculty_name'] ?? 'Faculty'); ?></small>

                    <?php if (!empty($m['description'])): ?>
                        <p class="text-muted small flex-grow-1 mb-3"><?php echo htmlspecialchars($m['description']); ?></p>
                    <?php endif; ?>

                    <div class="d-flex justify-content-between align-items-center pt-3 border-top mt-auto">
                        <small class="text-muted"><?php echo date('d M Y', strtotime($m['uploaded_at'])); ?></small>
                        <div class="d-flex gap-2">
                            <?php if (!empty($m['file_path'])): ?>
                                <a href="<?php echo $base_url . '/' . htmlspecialchars($m['file_path']); ?>" download class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-download me-1"></i> Download
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($m['video_url'])): ?>
                                <a href="<?php echo htmlspecialchars($m['video_url']); ?>" target="_blank" class="btn btn-sm btn-outline-danger">
                                    <i class="fas fa-video me-1"></i> Video
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endwhile; endif; ?>
</div>

<?php require_once __DIR__ . '/student_footer.php'; ?>
