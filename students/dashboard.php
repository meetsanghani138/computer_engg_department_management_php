<?php
$page_title = 'Student Dashboard';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/security.php';
require_role(['student']);

$sid = (int)($_SESSION['student_id'] ?? 0);
if ($sid <= 0) { 
    $base = get_base_url();
    header('Location: ' . $base . '/auth/login.php?role=student'); 
    exit; 
}

// 1. Fetch student record
$st_stmt = mysqli_prepare($db, "SELECT * FROM students WHERE id=? LIMIT 1");
mysqli_stmt_bind_param($st_stmt, 'i', $sid);
mysqli_stmt_execute($st_stmt);
$student = mysqli_fetch_assoc(mysqli_stmt_get_result($st_stmt)) ?: [];
$student_name = trim(($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? ''));
if ($student_name === '') $student_name = $student['name'] ?? ($_SESSION['student_name'] ?? 'Student');

$sem = (int)($student['semester'] ?? 1);
$div = trim($student['division'] ?? 'A');

// 2. Six Dynamic Statistics Cards
// 1. Total Subjects
$sub_count_q = mysqli_query($db, "SELECT COUNT(*) as c FROM subjects WHERE semester=$sem");
$stat_subjects = $sub_count_q ? (int)mysqli_fetch_assoc($sub_count_q)['c'] : 0;

// 2. Attendance Percentage
$att_q = mysqli_query($db, "SELECT 
    COUNT(*) as total, 
    SUM(status='Present') as present 
    FROM attendance 
    WHERE student_id=$sid");
$att_data = mysqli_fetch_assoc($att_q);
$stat_att_pct = ($att_data && $att_data['total'] > 0) ? round(($att_data['present'] / $att_data['total']) * 100, 1) : 100.0;

// 3. Pending Assignments
$asg_pending_q = mysqli_query($db, "SELECT COUNT(*) as c 
    FROM assignments a 
    WHERE a.semester=$sem AND (TRIM(UPPER(a.division))=TRIM(UPPER('$div')) OR LOWER(a.division)='all' OR a.division='' OR a.division IS NULL) 
    AND a.assignment_id NOT IN (SELECT assignment_id FROM assignment_submissions WHERE student_id=$sid)");
$stat_pending_asg = $asg_pending_q ? (int)mysqli_fetch_assoc($asg_pending_q)['c'] : 0;

// 4. Submitted Assignments
$asg_sub_q = mysqli_query($db, "SELECT COUNT(*) as c FROM assignment_submissions WHERE student_id=$sid");
$stat_submitted_asg = $asg_sub_q ? (int)mysqli_fetch_assoc($asg_sub_q)['c'] : 0;

// 5. Available Study Materials
$mat_q = mysqli_query($db, "SELECT COUNT(*) as c FROM e_contents WHERE semester=$sem AND (division='$div' OR division='all') AND visibility_status='Published'");
$stat_materials = $mat_q ? (int)mysqli_fetch_assoc($mat_q)['c'] : 0;

// 6. Eligible Placement Drives
$drives_q = mysqli_query($db, "SELECT * FROM placement_drives WHERE drive_status IN ('Upcoming','Active')");
$stat_eligible_drives = 0;
while ($dr = mysqli_fetch_assoc($drives_q)) {
    $ok = ($dr['minimum_cgpa'] <= 0 || ($student['cgpa'] !== null && $student['cgpa'] >= $dr['minimum_cgpa']))
        && (!$dr['eligible_semester'] || in_array((string)$sem, array_map('trim', explode(',', $dr['eligible_semester']))))
        && ((int)$dr['backlogs_allowed'] === 1 || (int)($student['backlogs_count'] ?? 0) === 0);
    if ($ok) $stat_eligible_drives++;
}

// 3. Today's Timetable
$today_stmt = mysqli_prepare($db, "SELECT t.*, s.subject_name, s.subject_code, 
    COALESCE(NULLIF(f.name,''), CONCAT(f.first_name, ' ', f.last_name)) as faculty_name 
    FROM timetable t 
    JOIN subjects s ON s.id=t.subject_id 
    LEFT JOIN faculty f ON f.id=t.faculty_id 
    WHERE t.semester=? AND t.division=? AND t.day_of_week=DAYNAME(CURDATE()) 
    ORDER BY t.start_time");
mysqli_stmt_bind_param($today_stmt, 'is', $sem, $div);
mysqli_stmt_execute($today_stmt);
$today_rows = mysqli_stmt_get_result($today_stmt);

// 4. Upcoming Assignments
$upcoming_asg = mysqli_query($db, "SELECT a.*, s.subject_name, s.subject_code,
    (SELECT status FROM assignment_submissions WHERE assignment_id=a.assignment_id AND student_id=$sid) as submission_status
    FROM assignments a
    JOIN subjects s ON s.id=a.subject_id
    WHERE a.semester=$sem AND (TRIM(UPPER(a.division))=TRIM(UPPER('$div')) OR LOWER(a.division)='all' OR a.division='' OR a.division IS NULL)
    ORDER BY a.due_date ASC LIMIT 5");

// 5. Recent Study Materials
$recent_mat = mysqli_query($db, "SELECT e.*, s.subject_name, s.subject_code 
    FROM e_contents e 
    JOIN subjects s ON s.id=e.subject_id 
    WHERE e.semester=$sem AND (TRIM(UPPER(e.division))=TRIM(UPPER('$div')) OR LOWER(e.division)='all' OR e.division='' OR e.division IS NULL) AND e.visibility_status='Published' 
    ORDER BY e.uploaded_at DESC LIMIT 5");

// 6. Recent Announcements
$ann_res = mysqli_query($db, "SELECT * FROM announcements 
    WHERE (target_role IN ('student','all')) AND (target_semester='all' OR target_semester='$sem') 
    ORDER BY is_pinned DESC, created_at DESC LIMIT 4");

// 7. Upcoming Placement Drives
$placement_res = mysqli_query($db, "SELECT d.*, 
    (SELECT status FROM placement_applications WHERE drive_id=d.drive_id AND student_id=$sid) as my_app_status 
    FROM placement_drives d 
    WHERE d.drive_status IN ('Upcoming','Active') 
    ORDER BY d.drive_date ASC LIMIT 4");

// 8. Notification Panel
$notif_res = mysqli_query($db, "SELECT * FROM notifications 
    WHERE (user_type IN ('student','all') OR (user_type='student' AND user_id=$sid) OR (user_type='student' AND semester='$sem')) 
    ORDER BY created_at DESC LIMIT 5");

require_once __DIR__ . '/student_header.php';
?>

<!-- Welcome Banner -->
<div class="card border-0 shadow-sm mb-4" style="background: linear-gradient(135deg, #0C2340 0%, #087F8C 100%); color: #fff; border-radius: 16px;">
    <div class="card-body p-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <span class="badge bg-warning text-dark mb-2 px-3 py-1 fw-semibold"><i class="fas fa-user-graduate me-1"></i> Computer Engineering Student Portal</span>
                <h2 class="fw-bold mb-1">Welcome back, <?php echo htmlspecialchars($student_name); ?>!</h2>
                <p class="mb-0 text-white-50">
                    Enrollment No: <strong><?php echo htmlspecialchars($student['enrollment_no'] ?? ''); ?></strong> &bull; 
                    Semester <strong><?php echo $sem; ?></strong> (Division <strong><?php echo htmlspecialchars($div); ?></strong>) &bull; 
                    Current CGPA: <strong><?php echo htmlspecialchars($student['cgpa'] !== null ? $student['cgpa'] : 'N/A'); ?></strong>
                </p>
            </div>
            <div class="d-flex gap-2">
                <a href="<?php echo $base_url; ?>/students/assignments.php" class="btn btn-warning fw-semibold shadow-sm text-dark">
                    <i class="fas fa-file-upload me-1"></i> Submit Assignment
                </a>
                <a href="<?php echo $base_url; ?>/students/study_materials.php" class="btn btn-light fw-semibold shadow-sm">
                    <i class="fas fa-book-open text-primary me-1"></i> Study Materials
                </a>
            </div>
        </div>
    </div>
</div>

<!-- 6 Statistics Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-2">
        <div class="card border-0 shadow-sm h-100 rounded-4">
            <div class="card-body p-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-medium">Total Subjects</span>
                    <div class="rounded-3 p-2 bg-primary bg-opacity-10 text-primary">
                        <i class="fas fa-book-open"></i>
                    </div>
                </div>
                <h3 class="fw-bold mb-0 text-dark"><?php echo $stat_subjects; ?></h3>
                <small class="text-muted">Semester <?php echo $sem; ?> curriculum</small>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="card border-0 shadow-sm h-100 rounded-4">
            <div class="card-body p-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-medium">Attendance</span>
                    <div class="rounded-3 p-2 <?php echo $stat_att_pct >= 75 ? 'bg-success bg-opacity-10 text-success' : 'bg-danger bg-opacity-10 text-danger'; ?>">
                        <i class="fas fa-clipboard-check"></i>
                    </div>
                </div>
                <h3 class="fw-bold mb-0 <?php echo $stat_att_pct >= 75 ? 'text-success' : 'text-danger'; ?>"><?php echo $stat_att_pct; ?>%</h3>
                <small class="text-muted"><?php echo $stat_att_pct >= 75 ? 'Good Standing' : 'Below 75% Criteria'; ?></small>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="card border-0 shadow-sm h-100 rounded-4">
            <div class="card-body p-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-medium">Pending Tasks</span>
                    <div class="rounded-3 p-2 bg-warning bg-opacity-10 text-warning">
                        <i class="fas fa-hourglass-half"></i>
                    </div>
                </div>
                <h3 class="fw-bold mb-0 text-dark"><?php echo $stat_pending_asg; ?></h3>
                <small class="text-muted">Assignments due</small>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="card border-0 shadow-sm h-100 rounded-4">
            <div class="card-body p-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-medium">Submitted</span>
                    <div class="rounded-3 p-2 bg-info bg-opacity-10 text-info">
                        <i class="fas fa-file-signature"></i>
                    </div>
                </div>
                <h3 class="fw-bold mb-0 text-dark"><?php echo $stat_submitted_asg; ?></h3>
                <small class="text-muted">Solutions turned in</small>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="card border-0 shadow-sm h-100 rounded-4">
            <div class="card-body p-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-medium">Course Notes</span>
                    <div class="rounded-3 p-2 bg-success bg-opacity-10 text-success">
                        <i class="fas fa-folder-open"></i>
                    </div>
                </div>
                <h3 class="fw-bold mb-0 text-dark"><?php echo $stat_materials; ?></h3>
                <small class="text-muted">Available materials</small>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="card border-0 shadow-sm h-100 rounded-4">
            <div class="card-body p-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-medium">Eligible Drives</span>
                    <div class="rounded-3 p-2 bg-secondary bg-opacity-10 text-secondary">
                        <i class="fas fa-briefcase"></i>
                    </div>
                </div>
                <h3 class="fw-bold mb-0 text-dark"><?php echo $stat_eligible_drives; ?></h3>
                <small class="text-muted">Placement drives</small>
            </div>
        </div>
    </div>
</div>

<!-- Main Row: Timetable & Assignments -->
<div class="row g-4 mb-4">
    <!-- Today's Timetable -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-white border-0 pt-4 px-4 pb-2 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-dark">
                    <i class="fas fa-calendar-day text-primary me-2"></i> Today's Lectures (<?php echo date('l'); ?>)
                </h5>
                <a href="<?php echo $base_url; ?>/students/my_timetable.php" class="btn btn-sm btn-outline-primary">Full Schedule</a>
            </div>
            <div class="card-body p-4">
                <?php if (mysqli_num_rows($today_rows) === 0): ?>
                    <div class="text-center py-4 text-muted">
                        <i class="fas fa-coffee fs-1 mb-2 text-secondary opacity-50"></i>
                        <p class="mb-0">No lectures scheduled for today.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Time</th>
                                    <th>Subject</th>
                                    <th>Faculty</th>
                                    <th>Room</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($t = mysqli_fetch_assoc($today_rows)): ?>
                                    <tr>
                                        <td class="fw-semibold text-nowrap"><?php echo date('g:i A', strtotime($t['start_time'])); ?> - <?php echo date('g:i A', strtotime($t['end_time'])); ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($t['subject_code']); ?></strong><br>
                                            <small class="text-muted"><?php echo htmlspecialchars($t['subject_name']); ?></small>
                                        </td>
                                        <td><small class="text-muted"><?php echo htmlspecialchars($t['faculty_name'] ?? 'Faculty'); ?></small></td>
                                        <td><span class="badge bg-primary bg-opacity-10 text-primary"><?php echo htmlspecialchars($t['classroom'] ?: 'TBA'); ?></span></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Upcoming Assignments -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-white border-0 pt-4 px-4 pb-2 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-dark">
                    <i class="fas fa-tasks text-warning me-2"></i> Assignments & Homework
                </h5>
                <a href="<?php echo $base_url; ?>/students/assignments.php" class="btn btn-sm btn-outline-warning text-dark">View All</a>
            </div>
            <div class="card-body p-4">
                <?php if (mysqli_num_rows($upcoming_asg) === 0): ?>
                    <div class="text-center py-4 text-muted">
                        <i class="fas fa-check-double fs-1 mb-2 text-secondary opacity-50"></i>
                        <p class="mb-0">No active assignments for your class.</p>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php while ($as = mysqli_fetch_assoc($upcoming_asg)): ?>
                            <div class="list-group-item px-0 py-3 d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-semibold text-dark"><?php echo htmlspecialchars($as['title']); ?></div>
                                    <small class="text-muted">
                                        <?php echo htmlspecialchars($as['subject_code']); ?> &bull; Due: <strong class="text-danger"><?php echo date('d M Y', strtotime($as['due_date'])); ?></strong>
                                    </small>
                                </div>
                                <div>
                                    <?php if ($as['submission_status']): ?>
                                        <span class="badge bg-success"><i class="fas fa-check me-1"></i> Submitted</span>
                                    <?php else: ?>
                                        <a href="<?php echo $base_url; ?>/students/assignments.php?id=<?php echo $as['assignment_id']; ?>" class="btn btn-sm btn-outline-primary">
                                            Submit Now
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Secondary Row: Recent Materials & Announcements -->
<div class="row g-4 mb-4">
    <!-- Recent Study Materials -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-white border-0 pt-4 px-4 pb-2 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-dark">
                    <i class="fas fa-file-download text-success me-2"></i> Recent Study Materials
                </h5>
                <a href="<?php echo $base_url; ?>/students/study_materials.php" class="btn btn-sm btn-outline-success">Browse All</a>
            </div>
            <div class="card-body p-4">
                <?php if (mysqli_num_rows($recent_mat) === 0): ?>
                    <div class="text-center py-4 text-muted">
                        <i class="fas fa-folder-minus fs-1 mb-2 text-secondary opacity-50"></i>
                        <p class="mb-0">No materials published yet.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <tbody>
                                <?php while ($mat = mysqli_fetch_assoc($recent_mat)): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold"><?php echo htmlspecialchars($mat['title']); ?></div>
                                            <small class="text-muted"><?php echo htmlspecialchars($mat['subject_code']); ?> &bull; Unit <?php echo htmlspecialchars($mat['unit_number']); ?></small>
                                        </td>
                                        <td class="text-end">
                                            <?php if (!empty($mat['file_path'])): ?>
                                                <a href="<?php echo $base_url . '/' . htmlspecialchars($mat['file_path']); ?>" download class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-download"></i>
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Recent Announcements -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-white border-0 pt-4 px-4 pb-2 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-dark">
                    <i class="fas fa-bullhorn text-warning me-2"></i> Announcements
                </h5>
                <a href="<?php echo $base_url; ?>/students/announcements.php" class="btn btn-sm btn-outline-warning text-dark">View All</a>
            </div>
            <div class="card-body p-4">
                <?php if (mysqli_num_rows($ann_res) === 0): ?>
                    <div class="text-center py-4 text-muted">
                        <i class="fas fa-scroll fs-1 mb-2 text-secondary opacity-50"></i>
                        <p class="mb-0">No current announcements.</p>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php while ($ann = mysqli_fetch_assoc($ann_res)): ?>
                            <div class="list-group-item px-0 py-3">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <strong class="text-dark"><?php echo htmlspecialchars($ann['title']); ?></strong>
                                    <small class="text-muted"><?php echo date('d M Y', strtotime($ann['created_at'])); ?></small>
                                </div>
                                <p class="mb-0 text-muted small"><?php echo htmlspecialchars(substr($ann['content'], 0, 120)) . '...'; ?></p>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Bottom Row: Placement Drives & Notifications -->
<div class="row g-4 mb-4">
    <!-- Upcoming Placement Drives -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-white border-0 pt-4 px-4 pb-2 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-dark">
                    <i class="fas fa-building text-primary me-2"></i> Campus Placement Opportunities
                </h5>
                <a href="<?php echo $base_url; ?>/students/placement_drives.php" class="btn btn-sm btn-outline-primary">Explore Drives</a>
            </div>
            <div class="card-body p-4">
                <?php if (!$placement_res || mysqli_num_rows($placement_res) === 0): ?>
                    <div class="text-center py-4 text-muted">No placement drives currently active.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <tbody>
                                <?php while ($d = mysqli_fetch_assoc($placement_res)): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold text-dark"><?php echo htmlspecialchars($d['company_name']); ?></div>
                                            <small class="text-muted"><?php echo htmlspecialchars($d['job_role']); ?> &bull; <?php echo htmlspecialchars($d['salary_package'] ?: ($d['package_lpa'] ? $d['package_lpa'] . ' LPA' : '')); ?></small>
                                        </td>
                                        <td><small class="text-muted">Deadline: <?php echo date('d M Y', strtotime($d['application_deadline'])); ?></small></td>
                                        <td class="text-end">
                                            <?php if ($d['my_app_status']): ?>
                                                <span class="badge bg-success">Applied</span>
                                            <?php else: ?>
                                                <a href="<?php echo $base_url; ?>/students/placement_drives.php" class="btn btn-sm btn-outline-primary">View</a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Notification Panel -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-white border-0 pt-4 px-4 pb-2 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-dark">
                    <i class="fas fa-bell text-warning me-2"></i> Notification Panel
                </h5>
                <a href="<?php echo $base_url; ?>/students/notifications.php" class="btn btn-sm btn-outline-warning text-dark">All Alerts</a>
            </div>
            <div class="card-body p-4">
                <?php if (mysqli_num_rows($notif_res) === 0): ?>
                    <div class="text-center py-4 text-muted">No notifications found.</div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php while ($n = mysqli_fetch_assoc($notif_res)): ?>
                            <div class="list-group-item px-0 py-3">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <strong class="text-dark"><?php echo htmlspecialchars($n['title']); ?></strong>
                                    <small class="text-muted"><?php echo date('d M Y, g:i A', strtotime($n['created_at'])); ?></small>
                                </div>
                                <p class="mb-0 text-muted small"><?php echo htmlspecialchars($n['message']); ?></p>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/student_footer.php'; ?>
