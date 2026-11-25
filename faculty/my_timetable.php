<?php
$page_title = 'My Timetable';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/security.php';
require_role(['faculty']);

$fid = (int)($_SESSION['faculty_id'] ?? 0);

// Today's Day Name
$today_name = date('l');

// Fetch weekly schedule for faculty
$q = mysqli_prepare($db, "SELECT t.*, s.subject_name, s.subject_code 
    FROM timetable t 
    JOIN subjects s ON s.id=t.subject_id 
    WHERE t.faculty_id=? 
    ORDER BY FIELD(t.day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'), t.start_time");
mysqli_stmt_bind_param($q, 'i', $fid);
mysqli_stmt_execute($q);
$res = mysqli_stmt_get_result($q);

$timetable_by_day = [
    'Monday' => [],
    'Tuesday' => [],
    'Wednesday' => [],
    'Thursday' => [],
    'Friday' => [],
    'Saturday' => []
];

while ($row = mysqli_fetch_assoc($res)) {
    if (isset($timetable_by_day[$row['day_of_week']])) {
        $timetable_by_day[$row['day_of_week']][] = $row;
    }
}

require_once __DIR__ . '/faculty_header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-calendar-alt text-primary me-2"></i> Weekly Faculty Timetable</h4>
        <p class="text-muted small mb-0">Your complete teaching schedule across all days of the week.</p>
    </div>
    <span class="badge bg-warning text-dark px-3 py-2 rounded-pill fs-6"><i class="fas fa-clock me-1"></i> Today is <?php echo date('l, d F Y'); ?></span>
</div>

<!-- Weekly Schedule Tabs / Cards -->
<div class="row g-4">
    <?php foreach (['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'] as $day): 
        $is_today = ($day === $today_name);
        $classes = $timetable_by_day[$day];
    ?>
        <div class="col-lg-6 col-xl-4">
            <div class="card border-0 shadow-sm rounded-4 h-100 <?php echo $is_today ? 'border-2 border-primary' : ''; ?>" <?php echo $is_today ? 'style="border: 2px solid var(--mu-primary) !important;"' : ''; ?>>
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
                            <p class="mb-0">No lectures scheduled</p>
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
                                        <span><i class="fas fa-users text-info me-1"></i> Sem <?php echo htmlspecialchars($c['semester']); ?> (<?php echo htmlspecialchars($c['division']); ?>)</span>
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

<?php require_once __DIR__ . '/faculty_footer.php'; ?>
