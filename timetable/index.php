<?php
include '../config/db.php';
include '../includes/header.php';

$semester = isset($_GET['semester']) && !empty($_GET['semester']) ? intval($_GET['semester']) : 4;
$division = isset($_GET['division']) && !empty($_GET['division']) ? $_GET['division'] : 'A';

// Allowed days
$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

// Time slots
$time_slots = [
    ['09:00:00', '10:00:00', '09:00 AM - 10:00 AM'],
    ['10:00:00', '11:00:00', '10:00 AM - 11:00 AM'],
    ['11:15:00', '12:15:00', '11:15 AM - 12:15 PM'],
    ['12:15:00', '01:15:00', '12:15 PM - 01:15 PM'],
    ['02:00:00', '03:00:00', '02:00 PM - 03:00 PM'],
    ['03:00:00', '04:00:00', '03:00 PM - 04:00 PM']
];

// Query timetable for selected semester and division
// Robust against both legacy 'name' and 'first_name/last_name' schemas
$sql = "SELECT t.*, s.subject_code, s.subject_name, f.first_name, f.last_name, f.name, f.faculty_code,
               u.full_name AS u_full_name 
        FROM timetable t
        JOIN subjects s ON t.subject_id = s.id
        JOIN faculty f ON t.faculty_id = f.id
        LEFT JOIN users u ON f.user_id = u.id
        WHERE t.semester = ? AND t.division = ?";
$stmt = mysqli_prepare($db, $sql);
mysqli_stmt_bind_param($stmt, "is", $semester, $division);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

// Organize by [day][start_time]
$schedule = [];
while ($row = mysqli_fetch_assoc($res)) {
    $schedule[$row['day_of_week']][$row['start_time']] = $row;
}
?>

<?php include '../includes/sidebar.php'; ?>

<div class="content-wrapper">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h3 class="page-header-title"><i class="fas fa-calendar-alt me-2" style="color: #087F8C;"></i>Weekly Timetable Schedule</h3>
            <p class="page-header-subtitle mb-0">Class lecture distribution and laboratory sessions for Computer Engineering</p>
        </div>
        <div class="mt-3 mt-md-0 d-flex gap-2">
            <a href="manage.php" class="btn btn-secondary">
                <i class="fas fa-list me-1"></i> Manage Entries
            </a>
            <a href="add.php" class="btn btn-primary">
                <i class="fas fa-plus-circle me-1"></i> Schedule Lecture
            </a>
        </div>
    </div>

    <!-- Filter Form -->
    <div class="card mb-4">
        <div class="card-body py-3">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Select Semester</label>
                    <select name="semester" class="form-select">
                        <?php for ($i = 1; $i <= 8; $i++) { ?>
                            <option value="<?php echo $i; ?>" <?php echo ($semester == $i) ? 'selected' : ''; ?>>Semester <?php echo $i; ?></option>
                        <?php } ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Select Division</label>
                    <select name="division" class="form-select">
                        <option value="A" <?php echo ($division == 'A') ? 'selected' : ''; ?>>Division A</option>
                        <option value="B" <?php echo ($division == 'B') ? 'selected' : ''; ?>>Division B</option>
                        <option value="C" <?php echo ($division == 'C') ? 'selected' : ''; ?>>Division C</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="fas fa-search me-1"></i> View Schedule
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Timetable Grid -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span style="color: #0B2239;">
                <i class="fas fa-chalkboard me-2" style="color: #087F8C;"></i>Schedule Grid: Semester <?php echo $semester; ?> - Division <?php echo $division; ?>
            </span>
            <span class="badge bg-warning" style="background-color: #D6A84B !important;">Weekly Routine</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered text-center align-middle mb-0">
                    <thead style="background-color: #0B2239; color: #FFFFFF;">
                        <tr>
                            <th style="width: 14%; background-color: #0B2239; color: #FFFFFF; border-color: #1c4b78;">Time Slot</th>
                            <?php foreach ($days as $day) { ?>
                                <th style="width: 14.3%; background-color: #0B2239; color: #FFFFFF; border-color: #1c4b78;"><?php echo $day; ?></th>
                            <?php } ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $slot_index = 0;
                        foreach ($time_slots as $slot) { 
                            $slot_index++;
                            // Lunch break indicator between slots 4 and 5
                            if ($slot_index == 5) {
                        ?>
                            <tr style="background-color: #fff9ed;">
                                <td class="fw-bold text-muted py-2" style="font-size: 12px;">01:15 - 02:00</td>
                                <td colspan="6" class="fw-bold text-center text-uppercase py-2" style="letter-spacing: 2px; color: #976b1b; font-size: 12px;">
                                    <i class="fas fa-utensils me-2"></i>Campus Lunch Recess
                                </td>
                            </tr>
                        <?php } ?>
                            <tr>
                                <td class="bg-light text-nowrap p-2">
                                    <small class="text-muted d-block"><i class="far fa-clock me-1"></i>Slot <?php echo $slot_index; ?></small>
                                    <span class="fw-semibold" style="font-size: 12.5px;"><?php echo $slot[2]; ?></span>
                                </td>
                                <?php 
                                foreach ($days as $day) {
                                    $entry = isset($schedule[$day][$slot[0]]) ? $schedule[$day][$slot[0]] : null;
                                    if ($entry) {
                                        $f_name = trim(($entry['first_name'] ?? '') . ' ' . ($entry['last_name'] ?? ''));
                                        if (empty($f_name) && !empty($entry['u_full_name'])) {
                                            $f_name = trim(str_ireplace('Prof. ', '', $entry['u_full_name']));
                                        }
                                        if (empty($f_name) && !empty($entry['name'])) {
                                            $f_name = trim($entry['name']);
                                        }
                                        if (empty($f_name)) {
                                            $f_name = 'Faculty (' . ($entry['faculty_code'] ?? 'CE') . ')';
                                        }
                                ?>
                                    <td class="p-2" style="background-color: #f0f9fa; border-left: 3px solid #087F8C;">
                                        <div class="fw-bold" style="color: #0B2239;"><?php echo htmlspecialchars($entry['subject_code']); ?></div>
                                        <small class="d-block fw-semibold" style="color: #087F8C;"><?php echo htmlspecialchars($entry['subject_name']); ?></small>
                                        <small class="text-muted d-block mt-1">
                                            <i class="fas fa-user-tie me-1"></i>Prof. <?php echo htmlspecialchars($f_name); ?>
                                        </small>
                                        <span class="badge bg-secondary mt-1" style="font-size: 10px;">
                                            <i class="fas fa-map-marker-alt me-1"></i><?php echo htmlspecialchars($entry['classroom'] ?? ($entry['room_no'] ?? 'Classroom')); ?>
                                        </span>
                                    </td>
                                <?php } else { ?>
                                    <td class="text-muted p-2" style="background-color: #fafbfc;">
                                        <span class="text-black-50 small">- Free -</span>
                                    </td>
                                <?php } } ?>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
