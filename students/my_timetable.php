<?php
$page_title = 'My Timetable';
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
$today_name = date('l');

$q = mysqli_prepare($db, "SELECT t.*, s.subject_name, s.subject_code,
    COALESCE(NULLIF(f.name,''), CONCAT(f.first_name, ' ', f.last_name)) as faculty_name 
    FROM timetable t 
    JOIN subjects s ON s.id=t.subject_id 
    LEFT JOIN faculty f ON f.id=t.faculty_id 
    WHERE t.semester=? AND t.division=? 
    ORDER BY FIELD(t.day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'), t.start_time");
mysqli_stmt_bind_param($q, 'is', $sem, $div);
mysqli_stmt_execute($q);
$res = mysqli_stmt_get_result($q);

$schedule = [
    'Monday' => [], 'Tuesday' => [], 'Wednesday' => [], 'Thursday' => [], 'Friday' => [], 'Saturday' => []
];
while ($r = mysqli_fetch_assoc($res)) {
    if (isset($schedule[$r['day_of_week']])) {
        $schedule[$r['day_of_week']][] = $r;
    }
}

require_once __DIR__ . '/student_header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-calendar-alt text-primary me-2"></i> Class Weekly Schedule</h4>
        <p class="text-muted small mb-0">Class timetable for Semester <?php echo $sem; ?> (Division <?php echo htmlspecialchars($div); ?>).</p>
    </div>
    <span class="badge bg-warning text-dark px-3 py-2 rounded-pill fs-6"><i class="fas fa-clock me-1"></i> Today is <?php echo date('l, d F Y'); ?></span>
</div>

<div class="row g-4">
    <?php foreach (['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'] as $day): 
        $is_today = ($day === $today_name);
        $classes = $schedule[$day];
    ?>
        <div class="col-lg-6 col-xl-4">
            <div class="card border-0 shadow-sm rounded-4 h-100 <?php echo $is_today ? 'border-2 border-primary' : ''; ?>" <?php echo $is_today ? 'style="border: 2px solid var(--stu-primary) !important;"' : ''; ?>>
                <div class="card-header border-0 d-flex justify-content-between align-items-center py-3 px-4 <?php echo $is_today ? 'bg-primary text-white' : 'bg-white'; ?>">
                    <h5 class="fw-bold mb-0"><?php echo $day; ?></h5>
                    <?php if ($is_today): ?>
                        <span class="badge bg-warning text-dark fw-bold">TODAY</span>
                    <?php else: ?>
                        <span class="badge bg-light text-muted border"><?php echo count($classes); ?> Lectures</span>
                    <?php endif; ?>
                </div>
                <div class="card-body p-4">
                    <?php if (empty($classes)): ?>
                        <div class="text-center py-3 text-muted small">
                            <i class="fas fa-coffee mb-2 fs-4 opacity-50"></i>
                            <p class="mb-0">No classes scheduled</p>
                        </div>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($classes as $c): ?>
                                <div class="list-group-item px-0 py-3 border-bottom">
                                    <div class="d-flex justify-content-between align-items-start mb-1">
                                        <span class="badge bg-secondary"><?php echo htmlspecialchars($c['subject_code']); ?></span>
                                        <span class="badge bg-primary bg-opacity-10 text-primary">Room: <?php echo htmlspecialchars($c['classroom'] ?: $c['room_no'] ?: 'TBA'); ?></span>
                                    </div>
                                    <div class="fw-bold text-dark"><?php echo htmlspecialchars($c['subject_name']); ?></div>
                                    <div class="small text-muted d-flex justify-content-between align-items-center mt-2">
                                        <span><i class="fas fa-clock text-warning me-1"></i> <?php echo date('g:i A', strtotime($c['start_time'])); ?> - <?php echo date('g:i A', strtotime($c['end_time'])); ?></span>
                                        <span><i class="fas fa-user-tie text-info me-1"></i> <?php echo htmlspecialchars($c['faculty_name'] ?? 'Faculty'); ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/student_footer.php'; ?>
