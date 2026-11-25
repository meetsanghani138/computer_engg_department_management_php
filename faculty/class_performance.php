<?php
$page_title = 'Class Performance';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/security.php';
require_role(['faculty', 'admin']);

$fid = (int)($_SESSION['faculty_id'] ?? 0);

// Assigned subjects
$assigned = [];
$ass_q = mysqli_prepare($db, "SELECT fs.*, s.subject_name, s.subject_code FROM faculty_subjects fs JOIN subjects s ON s.id=fs.subject_id WHERE fs.faculty_id=? ORDER BY fs.semester, s.subject_name");
mysqli_stmt_bind_param($ass_q, 'i', $fid);
mysqli_stmt_execute($ass_q);
$ass_res = mysqli_stmt_get_result($ass_q);
while ($r = mysqli_fetch_assoc($ass_res)) $assigned[] = $r;

$sub_id = (int)($_GET['subject_id'] ?? ($assigned[0]['subject_id'] ?? 0));
$sem = (int)($_GET['semester'] ?? ($assigned[0]['semester'] ?? 1));
$div = trim($_GET['division'] ?? ($assigned[0]['division'] ?? 'A'));
$search = trim($_GET['search'] ?? '');

// Fetch students with aggregated attendance and assignment marks
$sql = "SELECT s.id, s.enrollment_no, s.first_name, s.last_name, s.name, s.email, s.cgpa,
    (SELECT COUNT(*) FROM attendance a WHERE a.student_id=s.id AND a.subject_id=? AND a.status='Present') as present_lectures,
    (SELECT COUNT(*) FROM attendance a WHERE a.student_id=s.id AND a.subject_id=?) as total_lectures,
    (SELECT AVG(sub.marks) FROM assignment_submissions sub JOIN assignments asg ON asg.assignment_id=sub.assignment_id WHERE sub.student_id=s.id AND asg.subject_id=?) as avg_assignment_marks,
    (SELECT marks_obtained FROM examination_results er WHERE er.student_id=s.id AND er.subject_id=? ORDER BY id DESC LIMIT 1) as exam_marks
    FROM students s
    WHERE s.semester=? AND s.division=?";

$params = [$sub_id, $sub_id, $sub_id, $sub_id, $sem, $div];
$types = 'iiiiis';

if ($search !== '') {
    $sql .= " AND (s.enrollment_no LIKE ? OR s.first_name LIKE ? OR s.last_name LIKE ? OR s.name LIKE ?)";
    $like = "%$search%";
    $params = array_merge($params, [$like, $like, $like, $like]);
    $types .= 'ssss';
}

$sql .= " ORDER BY s.enrollment_no ASC";

$stmt = mysqli_prepare($db, $sql);
mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$results = mysqli_stmt_get_result($stmt);

// Calculate distribution for charts
$attendance_buckets = ['90-100%' => 0, '75-89%' => 0, '60-74%' => 0, '<60%' => 0];
$student_list = [];

while ($row = mysqli_fetch_assoc($results)) {
    $tot = (int)$row['total_lectures'];
    $pres = (int)$row['present_lectures'];
    $att_pct = $tot > 0 ? round(($pres / $tot) * 100, 1) : 0;
    $row['att_pct'] = $att_pct;

    if ($att_pct >= 90) $attendance_buckets['90-100%']++;
    elseif ($att_pct >= 75) $attendance_buckets['75-89%']++;
    elseif ($att_pct >= 60) $attendance_buckets['60-74%']++;
    else $attendance_buckets['<60%']++;

    $student_list[] = $row;
}

require_once __DIR__ . '/faculty_header.php';
?>
<!-- Include Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-chart-line text-primary me-2"></i> Class Academic Performance & Analytics</h4>
        <p class="text-muted small mb-0">Subject-wise student attendance, assignment evaluations, and examination score distribution.</p>
    </div>
    <form method="get" class="d-flex flex-wrap gap-2 align-items-center">
        <select name="subject_selection" class="form-select form-select-sm" style="max-width:240px;" onchange="
            const opt = this.options[this.selectedIndex];
            document.getElementById('cp_sub').value = opt.dataset.sub;
            document.getElementById('cp_sem').value = opt.dataset.sem;
            document.getElementById('cp_div').value = opt.dataset.div;
            this.form.submit();
        ">
            <?php foreach ($assigned as $as): 
                $is_sel = ($as['subject_id'] == $sub_id && $as['semester'] == $sem && $as['division'] === $div);
            ?>
                <option value="<?php echo $as['subject_id']; ?>" data-sub="<?php echo $as['subject_id']; ?>" data-sem="<?php echo $as['semester']; ?>" data-div="<?php echo $as['division']; ?>" <?php echo $is_sel ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($as['subject_code']); ?> (Sem <?php echo $as['semester']; ?> - <?php echo $as['division']; ?>)
                </option>
            <?php endforeach; ?>
        </select>
        <input type="hidden" name="subject_id" id="cp_sub" value="<?php echo $sub_id; ?>">
        <input type="hidden" name="semester" id="cp_sem" value="<?php echo $sem; ?>">
        <input type="hidden" name="division" id="cp_div" value="<?php echo htmlspecialchars($div); ?>">

        <div class="input-group input-group-sm" style="width:190px;">
            <input type="text" name="search" class="form-control" placeholder="Search roll/name..." value="<?php echo htmlspecialchars($search); ?>">
            <button class="btn btn-outline-secondary" type="submit"><i class="fas fa-search"></i></button>
        </div>
    </form>
</div>

<!-- Performance Charts Row -->
<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
                <h6 class="fw-bold text-dark mb-0"><i class="fas fa-chart-pie text-success me-2"></i> Attendance Distribution</h6>
            </div>
            <div class="card-body p-4 d-flex justify-content-center align-items-center" style="height:280px;">
                <canvas id="attChart"></canvas>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
                <h6 class="fw-bold text-dark mb-0"><i class="fas fa-chart-bar text-primary me-2"></i> Performance Benchmarks</h6>
            </div>
            <div class="card-body p-4 d-flex justify-content-center align-items-center" style="height:280px;">
                <canvas id="barChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Student Table -->
<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Enrollment No</th>
                        <th>Student Name</th>
                        <th>Attendance %</th>
                        <th>Avg. Assignment Marks</th>
                        <th>Exam Marks</th>
                        <th>Overall Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($student_list)): ?>
                        <tr><td colspan="6" class="text-center py-4 text-muted">No students found for this class.</td></tr>
                    <?php else: foreach ($student_list as $st): 
                        $st_name = trim(($st['first_name'] ?? '') . ' ' . ($st['last_name'] ?? ''));
                        if ($st_name === '') $st_name = $st['name'] ?? 'Student';
                        $pct = $st['att_pct'];
                        $avg_asg = $st['avg_assignment_marks'] !== null ? round($st['avg_assignment_marks'], 1) : null;
                        $exam = $st['exam_marks'] !== null ? round($st['exam_marks'], 1) : null;
                    ?>
                        <tr>
                            <td class="fw-bold text-dark"><?php echo htmlspecialchars($st['enrollment_no']); ?></td>
                            <td><?php echo htmlspecialchars($st_name); ?></td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="progress flex-grow-1" style="height: 6px; width: 70px;">
                                        <div class="progress-bar <?php echo $pct >= 75 ? 'bg-success' : ($pct >= 60 ? 'bg-warning' : 'bg-danger'); ?>" style="width: <?php echo $pct; ?>%"></div>
                                    </div>
                                    <span class="small fw-semibold"><?php echo $pct; ?>%</span>
                                </div>
                            </td>
                            <td>
                                <?php if ($avg_asg !== null): ?>
                                    <strong><?php echo $avg_asg; ?></strong> / 100
                                <?php else: ?>
                                    <span class="text-muted small">Not submitted</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($exam !== null): ?>
                                    <strong><?php echo $exam; ?></strong> / 100
                                <?php else: ?>
                                    <span class="text-muted small">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($pct >= 75 && ($avg_asg === null || $avg_asg >= 50)): ?>
                                    <span class="badge bg-success">Eligible</span>
                                <?php elseif ($pct < 75): ?>
                                    <span class="badge bg-danger">Short Attendance</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark">Needs Attention</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const ctxPie = document.getElementById('attChart').getContext('2d');
    new Chart(ctxPie, {
        type: 'doughnut',
        data: {
            labels: ['90-100%', '75-89%', '60-74%', '<60%'],
            datasets: [{
                data: [
                    <?php echo $attendance_buckets['90-100%']; ?>,
                    <?php echo $attendance_buckets['75-89%']; ?>,
                    <?php echo $attendance_buckets['60-74%']; ?>,
                    <?php echo $attendance_buckets['<60%']; ?>
                ],
                backgroundColor: ['#28a745', '#17a2b8', '#ffc107', '#dc3545']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } }
        }
    });

    const ctxBar = document.getElementById('barChart').getContext('2d');
    new Chart(ctxBar, {
        type: 'bar',
        data: {
            labels: ['Excellent (>85%)', 'Good (70-84%)', 'Average (50-69%)', 'Low (<50%)'],
            datasets: [{
                label: 'Student Count',
                data: [
                    <?php echo count(array_filter($student_list, fn($x) => ($x['att_pct'] >= 85))); ?>,
                    <?php echo count(array_filter($student_list, fn($x) => ($x['att_pct'] >= 70 && $x['att_pct'] < 85))); ?>,
                    <?php echo count(array_filter($student_list, fn($x) => ($x['att_pct'] >= 50 && $x['att_pct'] < 70))); ?>,
                    <?php echo count(array_filter($student_list, fn($x) => ($x['att_pct'] < 50))); ?>
                ],
                backgroundColor: '#087F8C'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
        }
    });
});
</script>

<?php require_once __DIR__ . '/faculty_footer.php'; ?>
