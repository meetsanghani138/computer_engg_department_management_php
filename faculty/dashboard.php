<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$page_title = 'Faculty Dashboard';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/security.php';
require_role(['faculty']);

$fid = (int)($_SESSION['faculty_id'] ?? 0);
if ($fid <= 0) { 
    $base = get_base_url();
    header('Location: ' . $base . '/auth/login.php?role=faculty'); 
    exit; 
}

// Helper count function
function faculty_stat_count(mysqli $db, string $sql, int $id): int {
    $s = mysqli_prepare($db, $sql);
    if (!$s) return 0;
    mysqli_stmt_bind_param($s, 'i', $id);
    mysqli_stmt_execute($s);
    $r = mysqli_stmt_get_result($s);
    $v = mysqli_fetch_assoc($r);
    return (int)($v['total'] ?? 0);
}

// 1. Profile information
$faculty_stmt = mysqli_prepare($db, "SELECT * FROM faculty WHERE id=? LIMIT 1");
mysqli_stmt_bind_param($faculty_stmt, 'i', $fid);
mysqli_stmt_execute($faculty_stmt);
$profile = mysqli_fetch_assoc(mysqli_stmt_get_result($faculty_stmt)) ?: [];
$full_name = trim(($profile['first_name'] ?? '') . ' ' . ($profile['last_name'] ?? ''));
if ($full_name === '') $full_name = $profile['name'] ?? ($_SESSION['faculty_name'] ?? 'Faculty');

// 2. Six Dynamic Statistics Cards
// 1. Assigned Subjects
$stat_subjects = faculty_stat_count($db, "SELECT COUNT(*) total FROM faculty_subjects WHERE faculty_id=?", $fid);
// 2. Enrolled Students
$stat_students = faculty_stat_count($db, "SELECT COUNT(DISTINCT s.id) total FROM faculty_subjects fs JOIN students s ON s.semester=fs.semester AND s.division COLLATE utf8mb4_unicode_ci = fs.division COLLATE utf8mb4_unicode_ci WHERE fs.faculty_id=?", $fid);
// 3. Active Assignments
$stat_assignments = faculty_stat_count($db, "SELECT COUNT(*) total FROM assignments WHERE faculty_id=?", $fid);
// 4. Study Materials
$stat_materials = faculty_stat_count($db, "SELECT COUNT(*) total FROM e_contents WHERE faculty_id=?", $fid);
// 5. Total Submissions Received
$stat_submissions = faculty_stat_count($db, "SELECT COUNT(sub.submission_id) total FROM assignment_submissions sub JOIN assignments a ON a.assignment_id=sub.assignment_id WHERE a.faculty_id=?", $fid);
// 6. Placement Drives
$stat_drives = 0;
$dr_res = mysqli_query($db, "SELECT COUNT(*) total FROM placement_drives WHERE drive_status IN ('Upcoming','Active')");
if ($dr_res) { $dr_row = mysqli_fetch_assoc($dr_res); $stat_drives = (int)($dr_row['total'] ?? 0); }

// 3. Today's Timetable
$today_stmt = mysqli_prepare($db, "SELECT t.start_time, t.end_time, t.classroom, t.semester, t.division, s.subject_code, s.subject_name 
    FROM timetable t 
    JOIN subjects s ON s.id=t.subject_id 
    WHERE t.faculty_id=? AND t.day_of_week=DAYNAME(CURDATE()) 
    ORDER BY t.start_time");
mysqli_stmt_bind_param($today_stmt, 'i', $fid);
mysqli_stmt_execute($today_stmt);
$today_rows = mysqli_stmt_get_result($today_stmt);

// 4. Upcoming Assignments created by this faculty
$assign_stmt = mysqli_prepare($db, "SELECT a.*, s.subject_name, s.subject_code,
    (SELECT COUNT(*) FROM assignment_submissions WHERE assignment_id=a.assignment_id) as submissions_count
    FROM assignments a
    JOIN subjects s ON s.id=a.subject_id
    WHERE a.faculty_id=?
    ORDER BY a.due_date ASC LIMIT 5");
mysqli_stmt_bind_param($assign_stmt, 'i', $fid);
mysqli_stmt_execute($assign_stmt);
$upcoming_assignments = mysqli_stmt_get_result($assign_stmt);

// 5. Recent Uploaded Materials
$recent_stmt = mysqli_prepare($db, "SELECT e.*, s.subject_code, s.subject_name 
    FROM e_contents e 
    JOIN subjects s ON s.id=e.subject_id 
    WHERE e.faculty_id=? 
    ORDER BY e.uploaded_at DESC LIMIT 5");
mysqli_stmt_bind_param($recent_stmt, 'i', $fid);
mysqli_stmt_execute($recent_stmt);
$recent_materials = mysqli_stmt_get_result($recent_stmt);

// 6. Recent Student Submissions
$sub_stmt = mysqli_prepare($db, "SELECT sub.*, st.enrollment_no, st.first_name, st.last_name, a.title as assignment_title, s.subject_code
    FROM assignment_submissions sub
    JOIN assignments a ON a.assignment_id=sub.assignment_id
    JOIN subjects s ON s.id=a.subject_id
    JOIN students st ON st.id=sub.student_id
    WHERE a.faculty_id=?
    ORDER BY sub.submission_date DESC LIMIT 5");
mysqli_stmt_bind_param($sub_stmt, 'i', $fid);
mysqli_stmt_execute($sub_stmt);
$recent_submissions = mysqli_stmt_get_result($sub_stmt);

// 7. Upcoming Placement Drives
$placement_res = mysqli_query($db, "SELECT * FROM placement_drives WHERE drive_status IN ('Upcoming','Active') ORDER BY drive_date ASC LIMIT 4");

// 8. Recent Notifications
$notif_stmt = mysqli_prepare($db, "SELECT * FROM notifications 
    WHERE (user_type IN ('faculty','all') OR (user_type='faculty' AND user_id=?))
    ORDER BY created_at DESC LIMIT 5");
mysqli_stmt_bind_param($notif_stmt, 'i', $fid);
mysqli_stmt_execute($notif_stmt);
$recent_notifs = mysqli_stmt_get_result($notif_stmt);

require_once __DIR__ . '/faculty_header.php';
?>

<!-- Welcome Banner -->
<div class="card border-0 shadow-sm mb-4" style="background: linear-gradient(135deg, #0C2340 0%, #087F8C 100%); color: #fff; border-radius: 16px;">
    <div class="card-body p-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <span class="badge bg-warning text-dark mb-2 px-3 py-1 fw-semibold"><i class="fas fa-university me-1"></i> Computer Engineering Department</span>
                <h2 class="fw-bold mb-1">Welcome back, <?php echo htmlspecialchars($full_name); ?>!</h2>
                <p class="mb-0 text-white-50">
                    <?php echo htmlspecialchars($profile['designation'] ?? 'Faculty Member'); ?> &bull; 
                    Faculty Code: <strong><?php echo htmlspecialchars($profile['faculty_code'] ?? 'N/A'); ?></strong> &bull; 
                    <?php echo htmlspecialchars($profile['email'] ?? ''); ?>
                </p>
            </div>
            <div class="d-flex gap-2">
                <a href="<?php echo $base_url; ?>/faculty/attendance.php" class="btn btn-light fw-semibold shadow-sm">
                    <i class="fas fa-clipboard-check text-primary me-1"></i> Mark Attendance
                </a>
                <a href="<?php echo $base_url; ?>/faculty/assignments.php" class="btn btn-warning fw-semibold shadow-sm text-dark">
                    <i class="fas fa-plus me-1"></i> Create Assignment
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
                    <span class="text-muted small fw-medium">My Subjects</span>
                    <div class="rounded-3 p-2 bg-info bg-opacity-10 text-info">
                        <i class="fas fa-book-open"></i>
                    </div>
                </div>
                <h3 class="fw-bold mb-0 text-dark"><?php echo $stat_subjects; ?></h3>
                <small class="text-muted">Assigned classes</small>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="card border-0 shadow-sm h-100 rounded-4">
            <div class="card-body p-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-medium">Students</span>
                    <div class="rounded-3 p-2 bg-primary bg-opacity-10 text-primary">
                        <i class="fas fa-user-graduate"></i>
                    </div>
                </div>
                <h3 class="fw-bold mb-0 text-dark"><?php echo $stat_students; ?></h3>
                <small class="text-muted">In your divisions</small>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="card border-0 shadow-sm h-100 rounded-4">
            <div class="card-body p-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-medium">Assignments</span>
                    <div class="rounded-3 p-2 bg-warning bg-opacity-10 text-warning">
                        <i class="fas fa-tasks"></i>
                    </div>
                </div>
                <h3 class="fw-bold mb-0 text-dark"><?php echo $stat_assignments; ?></h3>
                <small class="text-muted">Given to classes</small>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="card border-0 shadow-sm h-100 rounded-4">
            <div class="card-body p-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-medium">Study Materials</span>
                    <div class="rounded-3 p-2 bg-success bg-opacity-10 text-success">
                        <i class="fas fa-folder-open"></i>
                    </div>
                </div>
                <h3 class="fw-bold mb-0 text-dark"><?php echo $stat_materials; ?></h3>
                <small class="text-muted">Files & PPTs</small>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="card border-0 shadow-sm h-100 rounded-4">
            <div class="card-body p-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-medium">Submissions</span>
                    <div class="rounded-3 p-2 bg-danger bg-opacity-10 text-danger">
                        <i class="fas fa-file-signature"></i>
                    </div>
                </div>
                <h3 class="fw-bold mb-0 text-dark"><?php echo $stat_submissions; ?></h3>
                <small class="text-muted">Student solutions</small>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="card border-0 shadow-sm h-100 rounded-4">
            <div class="card-body p-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-medium">Active Drives</span>
                    <div class="rounded-3 p-2 bg-secondary bg-opacity-10 text-secondary">
                        <i class="fas fa-briefcase"></i>
                    </div>
                </div>
                <h3 class="fw-bold mb-0 text-dark"><?php echo $stat_drives; ?></h3>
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
                    <i class="fas fa-calendar-day text-primary me-2"></i> Today's Schedule (<?php echo date('l'); ?>)
                </h5>
                <a href="<?php echo $base_url; ?>/faculty/my_timetable.php" class="btn btn-sm btn-outline-primary">Full Timetable</a>
            </div>
            <div class="card-body p-4">
                <?php if (mysqli_num_rows($today_rows) === 0): ?>
                    <div class="text-center py-4 text-muted">
                        <i class="fas fa-mug-hot fs-1 mb-2 text-secondary opacity-50"></i>
                        <p class="mb-0">No classes scheduled for today. Enjoy your day!</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Time</th>
                                    <th>Subject</th>
                                    <th>Class</th>
                                    <th>Room</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($t = mysqli_fetch_assoc($today_rows)): ?>
                                    <tr>
                                        <td class="fw-semibold text-nowrap">
                                            <?php echo date('g:i A', strtotime($t['start_time'])); ?> - <?php echo date('g:i A', strtotime($t['end_time'])); ?>
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($t['subject_code']); ?></strong><br>
                                            <small class="text-muted"><?php echo htmlspecialchars($t['subject_name']); ?></small>
                                        </td>
                                        <td><span class="badge bg-light text-dark border">Sem <?php echo htmlspecialchars($t['semester']); ?> (<?php echo htmlspecialchars($t['division']); ?>)</span></td>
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
                    <i class="fas fa-tasks text-warning me-2"></i> Upcoming Assignments
                </h5>
                <a href="<?php echo $base_url; ?>/faculty/assignments.php" class="btn btn-sm btn-outline-warning text-dark">Manage All</a>
            </div>
            <div class="card-body p-4">
                <?php if (mysqli_num_rows($upcoming_assignments) === 0): ?>
                    <div class="text-center py-4 text-muted">
                        <i class="fas fa-clipboard-list fs-1 mb-2 text-secondary opacity-50"></i>
                        <p class="mb-0">No active assignments found.</p>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php while ($as = mysqli_fetch_assoc($upcoming_assignments)): ?>
                            <div class="list-group-item px-0 py-3 d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-semibold text-dark"><?php echo htmlspecialchars($as['title']); ?></div>
                                    <small class="text-muted">
                                        <?php echo htmlspecialchars($as['subject_code']); ?> &bull; Sem <?php echo htmlspecialchars($as['semester']); ?> (<?php echo htmlspecialchars($as['division']); ?>) &bull; 
                                        Due: <strong class="text-danger"><?php echo htmlspecialchars($as['due_date'] ? date('d M Y', strtotime($as['due_date'])) : 'No date'); ?></strong>
                                    </small>
                                </div>
                                <div class="text-end">
                                    <span class="badge bg-secondary"><?php echo (int)$as['submissions_count']; ?> Submissions</span>
                                    <a href="<?php echo $base_url; ?>/faculty/assignment_submissions.php?assignment_id=<?php echo $as['assignment_id']; ?>" class="btn btn-sm btn-outline-primary ms-2">Review</a>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Secondary Row: Recent Materials & Recent Submissions -->
<div class="row g-4 mb-4">
    <!-- Recent Materials -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-white border-0 pt-4 px-4 pb-2 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-dark">
                    <i class="fas fa-file-download text-success me-2"></i> Recently Uploaded Materials
                </h5>
                <a href="<?php echo $base_url; ?>/faculty/study_materials.php" class="btn btn-sm btn-outline-success">View All</a>
            </div>
            <div class="card-body p-4">
                <?php if (mysqli_num_rows($recent_materials) === 0): ?>
                    <div class="text-center py-4 text-muted">
                        <i class="fas fa-folder-minus fs-1 mb-2 text-secondary opacity-50"></i>
                        <p class="mb-0">No study materials uploaded yet.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <tbody>
                                <?php while ($mat = mysqli_fetch_assoc($recent_materials)): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold"><?php echo htmlspecialchars($mat['title']); ?></div>
                                            <small class="text-muted"><?php echo htmlspecialchars($mat['subject_code']); ?> &bull; <?php echo htmlspecialchars($mat['category']); ?></small>
                                        </td>
                                        <td class="text-nowrap small text-muted">
                                            <?php echo date('d M Y', strtotime($mat['uploaded_at'])); ?>
                                        </td>
                                        <td class="text-end">
                                            <?php if (!empty($mat['file_path'])): ?>
                                                <a href="<?php echo $base_url; ?>/<?php echo htmlspecialchars($mat['file_path']); ?>" download class="btn btn-sm btn-outline-primary" title="Download">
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

    <!-- Recent Student Submissions -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-white border-0 pt-4 px-4 pb-2 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-dark">
                    <i class="fas fa-user-edit text-danger me-2"></i> Recent Student Submissions
                </h5>
                <a href="<?php echo $base_url; ?>/faculty/assignment_submissions.php" class="btn btn-sm btn-outline-danger">Review Submissions</a>
            </div>
            <div class="card-body p-4">
                <?php if (mysqli_num_rows($recent_submissions) === 0): ?>
                    <div class="text-center py-4 text-muted">
                        <i class="fas fa-inbox fs-1 mb-2 text-secondary opacity-50"></i>
                        <p class="mb-0">No submissions received recently.</p>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php while ($sub = mysqli_fetch_assoc($recent_submissions)): 
                            $st_name = trim(($sub['first_name'] ?? '') . ' ' . ($sub['last_name'] ?? ''));
                        ?>
                            <div class="list-group-item px-0 py-3 d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-semibold text-dark"><?php echo htmlspecialchars($st_name ?: $sub['enrollment_no']); ?></div>
                                    <small class="text-muted">
                                        <?php echo htmlspecialchars($sub['assignment_title']); ?> (<?php echo htmlspecialchars($sub['subject_code']); ?>) &bull; 
                                        <?php echo date('d M, g:i A', strtotime($sub['submission_date'])); ?>
                                    </small>
                                </div>
                                <span class="badge <?php echo $sub['status'] === 'Reviewed' ? 'bg-success' : 'bg-warning text-dark'; ?>">
                                    <?php echo htmlspecialchars($sub['status']); ?>
                                </span>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Bottom Row: Upcoming Placements & Recent Notifications -->
<div class="row g-4 mb-4">
    <!-- Upcoming Placement Drives -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-white border-0 pt-4 px-4 pb-2 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-dark">
                    <i class="fas fa-briefcase text-primary me-2"></i> Placement Drives
                </h5>
                <a href="<?php echo $base_url; ?>/faculty/placement_drives.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body p-4">
                <?php if (!$placement_res || mysqli_num_rows($placement_res) === 0): ?>
                    <div class="text-center py-4 text-muted">
                        <i class="fas fa-building fs-1 mb-2 text-secondary opacity-50"></i>
                        <p class="mb-0">No upcoming placement drives registered.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Company</th>
                                    <th>Role / Package</th>
                                    <th>Drive Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($d = mysqli_fetch_assoc($placement_res)): ?>
                                    <tr>
                                        <td class="fw-bold"><?php echo htmlspecialchars($d['company_name']); ?></td>
                                        <td>
                                            <?php echo htmlspecialchars($d['job_role']); ?><br>
                                            <small class="text-muted"><?php echo htmlspecialchars($d['salary_package'] ?: ($d['package_lpa'] ? $d['package_lpa'] . ' LPA' : 'Best in Industry')); ?></small>
                                        </td>
                                        <td class="text-nowrap small"><?php echo htmlspecialchars(date('d M Y', strtotime($d['drive_date']))); ?></td>
                                        <td><span class="badge bg-info text-dark"><?php echo htmlspecialchars($d['drive_status'] ?: $d['status']); ?></span></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Recent Notifications -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-white border-0 pt-4 px-4 pb-2 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-dark">
                    <i class="fas fa-bell text-warning me-2"></i> Recent Notifications
                </h5>
                <a href="<?php echo $base_url; ?>/faculty/student_notifications.php" class="btn btn-sm btn-outline-warning text-dark">Open Panel</a>
            </div>
            <div class="card-body p-4">
                <?php if (mysqli_num_rows($recent_notifs) === 0): ?>
                    <div class="text-center py-4 text-muted">
                        <i class="fas fa-bell-slash fs-1 mb-2 text-secondary opacity-50"></i>
                        <p class="mb-0">No notifications found.</p>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php while ($n = mysqli_fetch_assoc($recent_notifs)): ?>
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

<?php require_once __DIR__ . '/faculty_footer.php'; ?>
