<?php
$page_title = 'Attendance Records';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/security.php';
require_role(['student']);

$sid = (int)($_SESSION['student_id'] ?? 0);
$st_q = mysqli_prepare($db, "SELECT semester, division FROM students WHERE id=?");
mysqli_stmt_bind_param($st_q, 'i', $sid);
mysqli_stmt_execute($st_q);
$student = mysqli_fetch_assoc(mysqli_stmt_get_result($st_q));
$sem = (int)($student['semester'] ?? 1);

// Overall student attendance
$overall_q = mysqli_query($db, "SELECT 
    COUNT(*) as total,
    SUM(status='Present') as present,
    SUM(status='Absent') as absent,
    SUM(status='Leave') as `leave`
    FROM attendance WHERE student_id=$sid");
$overall = mysqli_fetch_assoc($overall_q);
$tot = (int)($overall['total'] ?? 0);
$pres = (int)($overall['present'] ?? 0);
$abs = (int)($overall['absent'] ?? 0);
$lev = (int)($overall['leave'] ?? 0);
$overall_pct = $tot > 0 ? round(($pres / $tot) * 100, 1) : 100.0;

// Subject-wise attendance calculation
$sub_att_q = mysqli_query($db, "SELECT s.id, s.subject_code, s.subject_name,
    (SELECT COUNT(*) FROM attendance WHERE student_id=$sid AND subject_id=s.id) as total_held,
    (SELECT COUNT(*) FROM attendance WHERE student_id=$sid AND subject_id=s.id AND status='Present') as total_present,
    (SELECT COUNT(*) FROM attendance WHERE student_id=$sid AND subject_id=s.id AND status='Absent') as total_absent,
    (SELECT COUNT(*) FROM attendance WHERE student_id=$sid AND subject_id=s.id AND status='Leave') as total_leave
    FROM subjects s 
    WHERE s.semester=$sem 
    ORDER BY s.subject_name");

// Detailed attendance log
$log_q = mysqli_query($db, "SELECT a.*, s.subject_code, s.subject_name,
    COALESCE(NULLIF(f.name,''), CONCAT(f.first_name, ' ', f.last_name)) as faculty_name
    FROM attendance a
    JOIN subjects s ON s.id=a.subject_id
    LEFT JOIN faculty f ON f.id=a.faculty_id
    WHERE a.student_id=$sid
    ORDER BY a.attendance_date DESC, a.created_at DESC LIMIT 50");

require_once __DIR__ . '/student_header.php';
?>
<!-- Overall Stats -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 text-center">
            <small class="text-muted">Overall Percentage</small>
            <h2 class="fw-bold mb-0 <?php echo $overall_pct >= 75 ? 'text-success' : 'text-danger'; ?>"><?php echo $overall_pct; ?>%</h2>
            <small class="text-muted"><?php echo $overall_pct >= 75 ? 'Eligible for Exams' : 'Attendance Shortage'; ?></small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 text-center">
            <small class="text-muted">Total Lectures Conducted</small>
            <h2 class="fw-bold mb-0 text-dark"><?php echo $tot; ?></h2>
            <small class="text-muted">All Subjects</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 text-center">
            <small class="text-muted">Attended (Present)</small>
            <h2 class="fw-bold mb-0 text-success"><?php echo $pres; ?></h2>
            <small class="text-muted">Recorded Present</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 text-center">
            <small class="text-muted">Absences / Leaves</small>
            <h2 class="fw-bold mb-0 text-danger"><?php echo $abs + $lev; ?></h2>
            <small class="text-muted"><?php echo $abs; ?> Absent &bull; <?php echo $lev; ?> Leave</small>
        </div>
    </div>
</div>

<!-- Subject-Wise Attendance -->
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-header bg-white border-0 pt-4 px-4 pb-2">
        <h5 class="fw-bold mb-0 text-dark"><i class="fas fa-book text-primary me-2"></i> Subject-Wise Attendance Overview</h5>
    </div>
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Subject Code</th>
                        <th>Subject Name</th>
                        <th>Conducted</th>
                        <th>Present</th>
                        <th>Absent</th>
                        <th>Percentage</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$sub_att_q || mysqli_num_rows($sub_att_q) === 0): ?>
                        <tr><td colspan="7" class="text-center py-4 text-muted">No attendance data found.</td></tr>
                    <?php else: while ($row = mysqli_fetch_assoc($sub_att_q)): 
                        $sub_tot = (int)$row['total_held'];
                        $sub_pres = (int)$row['total_present'];
                        $pct = $sub_tot > 0 ? round(($sub_pres / $sub_tot) * 100, 1) : 100.0;
                    ?>
                        <tr>
                            <td><span class="badge bg-secondary"><?php echo htmlspecialchars($row['subject_code']); ?></span></td>
                            <td class="fw-bold text-dark"><?php echo htmlspecialchars($row['subject_name']); ?></td>
                            <td><?php echo $sub_tot; ?></td>
                            <td class="text-success fw-bold"><?php echo $sub_pres; ?></td>
                            <td class="text-danger fw-bold"><?php echo (int)$row['total_absent']; ?></td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="progress flex-grow-1" style="height: 6px; width: 70px;">
                                        <div class="progress-bar <?php echo $pct >= 75 ? 'bg-success' : 'bg-danger'; ?>" style="width: <?php echo $pct; ?>%"></div>
                                    </div>
                                    <span class="small fw-semibold"><?php echo $pct; ?>%</span>
                                </div>
                            </td>
                            <td>
                                <?php if ($pct >= 75): ?>
                                    <span class="badge bg-success">Eligible</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Low Attendance</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Daily Attendance Log -->
<div class="card border-0 shadow-sm rounded-4">
    <div class="card-header bg-white border-0 pt-4 px-4 pb-2">
        <h5 class="fw-bold mb-0 text-dark"><i class="fas fa-history text-secondary me-2"></i> Recent Attendance Log</h5>
    </div>
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Lecture Slot</th>
                        <th>Subject</th>
                        <th>Faculty</th>
                        <th>Status</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$log_q || mysqli_num_rows($log_q) === 0): ?>
                        <tr><td colspan="6" class="text-center py-4 text-muted">No attendance logs available yet.</td></tr>
                    <?php else: while ($lg = mysqli_fetch_assoc($log_q)): 
                        $badge = ($lg['status'] === 'Present') ? 'bg-success' : (($lg['status'] === 'Leave') ? 'bg-warning text-dark' : 'bg-danger');
                    ?>
                        <tr>
                            <td class="fw-semibold text-nowrap"><?php echo date('d M Y', strtotime($lg['attendance_date'])); ?></td>
                            <td><small class="text-muted"><?php echo htmlspecialchars($lg['lecture_slot'] ?: 'Regular'); ?></small></td>
                            <td><strong><?php echo htmlspecialchars($lg['subject_code']); ?></strong> - <?php echo htmlspecialchars($lg['subject_name']); ?></td>
                            <td><?php echo htmlspecialchars($lg['faculty_name'] ?? 'Faculty'); ?></td>
                            <td><span class="badge <?php echo $badge; ?>"><?php echo htmlspecialchars($lg['status']); ?></span></td>
                            <td><small class="text-muted"><?php echo htmlspecialchars($lg['remarks'] ?? '—'); ?></small></td>
                        </tr>
                    <?php endwhile; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/student_footer.php'; ?>
