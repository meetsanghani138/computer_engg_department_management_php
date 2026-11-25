<?php
$page_title = 'Eligible Students';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/security.php';
require_role(['faculty', 'admin']);

$drives_res = mysqli_query($db, "SELECT drive_id, company_name, job_role, minimum_cgpa, eligible_semester, minimum_10th_percentage, minimum_12th_percentage, backlogs_allowed FROM placement_drives WHERE drive_status IN ('Upcoming','Active') ORDER BY drive_date ASC");
$drives = [];
while ($dr = mysqli_fetch_assoc($drives_res)) $drives[] = $dr;

$sel_drive_id = (int)($_GET['drive_id'] ?? ($drives[0]['drive_id'] ?? 0));
$sel_drive = null;
foreach ($drives as $d) {
    if ($d['drive_id'] == $sel_drive_id) { $sel_drive = $d; break; }
}

$eligible_students = [];
if ($sel_drive) {
    $min_cgpa = (float)($sel_drive['minimum_cgpa'] ?? 0);
    $sem_list = !empty($sel_drive['eligible_semester']) ? array_map('intval', explode(',', $sel_drive['eligible_semester'])) : [7, 8];
    $sem_in = implode(',', $sem_list);
    if (empty($sem_in)) $sem_in = '7,8';
    
    $allow_backlogs = (int)($sel_drive['backlogs_allowed'] ?? 0);

    $sql = "SELECT s.*, 
        (SELECT status FROM placement_applications WHERE drive_id={$sel_drive['drive_id']} AND student_id=s.id LIMIT 1) as app_status
        FROM students s 
        WHERE s.semester IN ($sem_in) AND (s.cgpa >= $min_cgpa OR s.cgpa IS NULL)";
    
    if (!$allow_backlogs) {
        $sql .= " AND s.backlogs_count = 0";
    }
    $sql .= " ORDER BY s.cgpa DESC, s.enrollment_no ASC";

    $res = mysqli_query($db, $sql);
    if ($res) {
        while ($st = mysqli_fetch_assoc($res)) $eligible_students[] = $st;
    }
}

require_once __DIR__ . '/faculty_header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-user-check text-primary me-2"></i> Placement Eligible Students</h4>
        <p class="text-muted small mb-0">Filter and list department students who meet company criteria (CGPA, semester, backlogs).</p>
    </div>
    <form method="get" class="d-flex gap-2">
        <select name="drive_id" class="form-select form-select-sm" style="max-width:300px;" onchange="this.form.submit()">
            <?php foreach ($drives as $dr): ?>
                <option value="<?php echo $dr['drive_id']; ?>" <?php echo $sel_drive_id == $dr['drive_id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($dr['company_name']); ?> - <?php echo htmlspecialchars($dr['job_role']); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </form>
</div>

<?php if ($sel_drive): ?>
    <div class="card border-0 shadow-sm rounded-4 mb-4 bg-light">
        <div class="card-body p-3">
            <div class="row g-2 small text-muted">
                <div class="col-sm-3"><strong>Company:</strong> <?php echo htmlspecialchars($sel_drive['company_name']); ?></div>
                <div class="col-sm-3"><strong>Job Role:</strong> <?php echo htmlspecialchars($sel_drive['job_role']); ?></div>
                <div class="col-sm-3"><strong>Min CGPA:</strong> <?php echo htmlspecialchars($sel_drive['minimum_cgpa']); ?></div>
                <div class="col-sm-3"><strong>Backlogs Allowed:</strong> <?php echo $sel_drive['backlogs_allowed'] ? 'Yes' : 'No'; ?></div>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Enrollment No</th>
                        <th>Student Name</th>
                        <th>Class</th>
                        <th>CGPA</th>
                        <th>Backlogs</th>
                        <th>10th / 12th %</th>
                        <th>Application Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($eligible_students)): ?>
                        <tr><td colspan="7" class="text-center py-4 text-muted">No students qualify for this drive criteria.</td></tr>
                    <?php else: foreach ($eligible_students as $st): 
                        $s_name = trim(($st['first_name'] ?? '') . ' ' . ($st['last_name'] ?? ''));
                        if ($s_name === '') $s_name = $st['name'] ?? 'Student';
                    ?>
                        <tr>
                            <td class="fw-bold text-dark"><?php echo htmlspecialchars($st['enrollment_no']); ?></td>
                            <td>
                                <div class="fw-semibold"><?php echo htmlspecialchars($s_name); ?></div>
                                <small class="text-muted"><?php echo htmlspecialchars($st['email']); ?></small>
                            </td>
                            <td>Sem <?php echo htmlspecialchars($st['semester']); ?> (<?php echo htmlspecialchars($st['division']); ?>)</td>
                            <td><span class="badge bg-primary bg-opacity-10 text-primary fw-bold"><?php echo htmlspecialchars($st['cgpa'] ?? '0.00'); ?></span></td>
                            <td><?php echo (int)($st['backlogs_count'] ?? 0); ?></td>
                            <td><?php echo htmlspecialchars($st['tenth_percentage'] ?? '—'); ?>% / <?php echo htmlspecialchars($st['twelfth_percentage'] ?? '—'); ?>%</td>
                            <td>
                                <?php if ($st['app_status']): ?>
                                    <span class="badge bg-success"><?php echo htmlspecialchars($st['app_status']); ?></span>
                                <?php else: ?>
                                    <span class="badge bg-light text-muted border">Not Applied</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/faculty_footer.php'; ?>
