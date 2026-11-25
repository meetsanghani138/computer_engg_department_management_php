<?php
$page_title = 'Student List';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/security.php';
require_role(['faculty', 'admin']);

$fid = (int)($_SESSION['faculty_id'] ?? 0);

// Get distinct semesters and divisions assigned to this faculty
$class_stmt = mysqli_prepare($db, "SELECT DISTINCT semester, division FROM faculty_subjects WHERE faculty_id=? ORDER BY semester, division");
mysqli_stmt_bind_param($class_stmt, 'i', $fid);
mysqli_stmt_execute($class_stmt);
$classes_res = mysqli_stmt_get_result($class_stmt);

$classes = [];
while ($c = mysqli_fetch_assoc($classes_res)) {
    $classes[] = $c;
}

$sel_sem = $_GET['semester'] ?? ($classes[0]['semester'] ?? 1);
$sel_div = $_GET['division'] ?? ($classes[0]['division'] ?? 'A');
$search = trim($_GET['search'] ?? '');

$sql = "SELECT s.*, 
    (SELECT COUNT(*) FROM attendance a WHERE a.student_id=s.id AND a.status='Present') as attended_count,
    (SELECT COUNT(*) FROM attendance a WHERE a.student_id=s.id) as total_attendance
    FROM students s 
    WHERE s.semester=? AND s.division=?";

$params = [$sel_sem, $sel_div];
$types = 'is';

if ($search !== '') {
    $sql .= " AND (s.enrollment_no LIKE ? OR s.first_name LIKE ? OR s.last_name LIKE ? OR s.name LIKE ?)";
    $like = '%' . $search . '%';
    $params = array_merge($params, [$like, $like, $like, $like]);
    $types .= 'ssss';
}

$sql .= " ORDER BY s.enrollment_no ASC";

$stmt = mysqli_prepare($db, $sql);
mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$students = mysqli_stmt_get_result($stmt);

require_once __DIR__ . '/faculty_header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-user-graduate text-primary me-2"></i> Enrolled Students Directory</h4>
        <p class="text-muted small mb-0">Students in your assigned semesters and divisions with academic profiles and attendance.</p>
    </div>
    <form method="get" class="d-flex flex-wrap gap-2 align-items-center">
        <select name="semester" class="form-select form-select-sm" style="width:130px;" onchange="this.form.submit()">
            <?php foreach ($classes as $c): ?>
                <option value="<?php echo $c['semester']; ?>" <?php echo ($sel_sem == $c['semester']) ? 'selected' : ''; ?>>
                    Sem <?php echo $c['semester']; ?>
                </option>
            <?php endforeach; ?>
            <?php if (empty($classes)): ?>
                <option value="1">Sem 1</option>
            <?php endif; ?>
        </select>

        <select name="division" class="form-select form-select-sm" style="width:110px;" onchange="this.form.submit()">
            <?php foreach ($classes as $c): ?>
                <?php if ($c['semester'] == $sel_sem): ?>
                    <option value="<?php echo $c['division']; ?>" <?php echo ($sel_div === $c['division']) ? 'selected' : ''; ?>>
                        Div <?php echo $c['division']; ?>
                    </option>
                <?php endif; ?>
            <?php endforeach; ?>
            <?php if (empty($classes)): ?>
                <option value="A">Div A</option>
            <?php endif; ?>
        </select>

        <div class="input-group input-group-sm" style="width:200px;">
            <input type="text" name="search" class="form-control" placeholder="Search name/roll..." value="<?php echo htmlspecialchars($search); ?>">
            <button class="btn btn-outline-secondary" type="submit"><i class="fas fa-search"></i></button>
        </div>
    </form>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Enrollment No</th>
                        <th>Student Name</th>
                        <th>Email / Contact</th>
                        <th>Class Details</th>
                        <th>CGPA</th>
                        <th>Attendance %</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($students) === 0): ?>
                        <tr><td colspan="6" class="text-center py-4 text-muted">No students found matching your criteria.</td></tr>
                    <?php else: while ($st = mysqli_fetch_assoc($students)): 
                        $full_st = trim(($st['first_name'] ?? '') . ' ' . ($st['last_name'] ?? ''));
                        if ($full_st === '') $full_st = $st['name'] ?? 'Student';
                        
                        $pct = $st['total_attendance'] > 0 ? round(($st['attended_count'] / $st['total_attendance']) * 100, 1) : 0;
                    ?>
                        <tr>
                            <td class="fw-bold text-dark"><?php echo htmlspecialchars($st['enrollment_no']); ?></td>
                            <td>
                                <div class="fw-semibold"><?php echo htmlspecialchars($full_st); ?></div>
                                <small class="text-muted"><?php echo htmlspecialchars($st['gender'] ?? 'N/A'); ?></small>
                            </td>
                            <td>
                                <div class="small"><i class="fas fa-envelope text-muted me-1"></i> <?php echo htmlspecialchars($st['email'] ?? '—'); ?></div>
                                <div class="small text-muted"><i class="fas fa-phone text-muted me-1"></i> <?php echo htmlspecialchars($st['phone'] ?? '—'); ?></div>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">Sem <?php echo htmlspecialchars($st['semester']); ?> (<?php echo htmlspecialchars($st['division']); ?>)</span>
                            </td>
                            <td>
                                <strong><?php echo htmlspecialchars($st['cgpa'] !== null ? $st['cgpa'] : '—'); ?></strong>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="progress flex-grow-1" style="height: 6px; width: 70px;">
                                        <div class="progress-bar <?php echo $pct >= 75 ? 'bg-success' : ($pct >= 60 ? 'bg-warning' : 'bg-danger'); ?>" style="width: <?php echo $pct; ?>%"></div>
                                    </div>
                                    <span class="small fw-semibold"><?php echo $pct; ?>%</span>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/faculty_footer.php'; ?>
