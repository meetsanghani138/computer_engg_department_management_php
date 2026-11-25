<?php
include '../config/db.php';
include '../includes/header.php';

$error = '';

if (isset($_POST['submit'])) {
    $day_of_week = trim($_POST['day_of_week']);
    $semester = intval($_POST['semester']);
    $division = trim($_POST['division']);
    $subject_id = intval($_POST['subject_id']);
    $faculty_id = intval($_POST['faculty_id']);
    $classroom = trim($_POST['classroom']);
    $start_time = trim($_POST['start_time']);
    $end_time = trim($_POST['end_time']);

    if (empty($day_of_week) || empty($semester) || empty($division) || empty($subject_id) || empty($faculty_id) || empty($classroom) || empty($start_time) || empty($end_time)) {
        $error = "Please fill in all required fields.";
    } elseif ($start_time >= $end_time) {
        $error = "End time must be strictly after Start time.";
    } else {
        // Check overlap 1: Same day + semester + division + start_time
        $stmt_div = mysqli_prepare($db, "SELECT id FROM timetable WHERE day_of_week = ? AND semester = ? AND division = ? AND start_time = ?");
        mysqli_stmt_bind_param($stmt_div, "siss", $day_of_week, $semester, $division, $start_time);
        mysqli_stmt_execute($stmt_div);
        mysqli_stmt_store_result($stmt_div);

        if (mysqli_stmt_num_rows($stmt_div) > 0) {
            $error = "Conflict Detected: This Semester and Division already has a lecture scheduled on $day_of_week at " . date('h:i A', strtotime($start_time)) . "!";
        } else {
            // Check overlap 2: Same day + faculty + start_time (Double booking faculty)
            $stmt_fac = mysqli_prepare($db, "SELECT id FROM timetable WHERE day_of_week = ? AND faculty_id = ? AND start_time = ?");
            mysqli_stmt_bind_param($stmt_fac, "sis", $day_of_week, $faculty_id, $start_time);
            mysqli_stmt_execute($stmt_fac);
            mysqli_stmt_store_result($stmt_fac);

            if (mysqli_stmt_num_rows($stmt_fac) > 0) {
                $error = "Faculty Conflict: The selected professor is already engaged in another class on $day_of_week at " . date('h:i A', strtotime($start_time)) . "!";
            } else {
                // Dynamically detect classroom vs room_no
                $tt_cols = [];
                $tt_c_res = mysqli_query($db, "SHOW COLUMNS FROM timetable");
                while ($c = mysqli_fetch_assoc($tt_c_res)) { $tt_cols[] = $c['Field']; }

                $f_list = ['day_of_week', 'semester', 'division', 'subject_id', 'faculty_id', 'start_time', 'end_time'];
                $v_list = [$day_of_week, $semester, $division, $subject_id, $faculty_id, $start_time, $end_time];
                $types = "sisiiss";

                if (in_array('classroom', $tt_cols)) {
                    $f_list[] = 'classroom';
                    $v_list[] = $classroom;
                    $types .= "s";
                }
                if (in_array('room_no', $tt_cols)) {
                    $f_list[] = 'room_no';
                    $v_list[] = $classroom;
                    $types .= "s";
                }

                $fields_str = implode(", ", array_map(function($f) { return "`$f`"; }, $f_list));
                $placeholders = implode(", ", array_fill(0, count($f_list), "?"));

                $ins = mysqli_prepare($db, "INSERT INTO timetable ($fields_str) VALUES ($placeholders)");
                mysqli_stmt_bind_param($ins, $types, ...$v_list);

                if (mysqli_stmt_execute($ins)) {
                    echo "<script>
                            alert('Timetable entry added successfully!');
                            window.location.href = 'manage.php';
                          </script>";
                    exit;
                } else {
                    $error = "Database Error: " . mysqli_error($db);
                }
            }
        }
    }
}
?>

<?php include '../includes/sidebar.php'; ?>

<div class="content-wrapper">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h3 class="page-header-title"><i class="fas fa-plus-circle me-2" style="color: #087F8C;"></i>Schedule New Lecture</h3>
            <p class="page-header-subtitle mb-0">Assign room, subject, and faculty time slot with automated conflict detection</p>
        </div>
        <div class="mt-3 mt-md-0">
            <a href="manage.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-1"></i> Back to Manage Entries
            </a>
        </div>
    </div>

    <?php if (!empty($error)) { ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php } ?>

    <div class="card">
        <div class="card-header">
            <span style="color: #0B2239;"><i class="fas fa-calendar-check me-2" style="color: #087F8C;"></i>Lecture Allocation Form</span>
        </div>
        <div class="card-body p-4">
            <form action="" method="POST">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Day of the Week <span class="text-danger">*</span></label>
                        <select name="day_of_week" class="form-select" required>
                            <option value="">Select Day</option>
                            <?php foreach (['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'] as $d) { ?>
                                <option value="<?php echo $d; ?>" <?php echo (isset($_POST['day_of_week']) && $_POST['day_of_week'] == $d) ? 'selected' : ''; ?>><?php echo $d; ?></option>
                            <?php } ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Semester <span class="text-danger">*</span></label>
                        <select name="semester" class="form-select" required>
                            <option value="">Select Semester</option>
                            <?php for ($i = 1; $i <= 8; $i++) { ?>
                                <option value="<?php echo $i; ?>" <?php echo (isset($_POST['semester']) && $_POST['semester'] == $i) ? 'selected' : ''; ?>>Semester <?php echo $i; ?></option>
                            <?php } ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Division <span class="text-danger">*</span></label>
                        <select name="division" class="form-select" required>
                            <option value="A" <?php echo (isset($_POST['division']) && $_POST['division'] == 'A') ? 'selected' : ''; ?>>Division A</option>
                            <option value="B" <?php echo (isset($_POST['division']) && $_POST['division'] == 'B') ? 'selected' : ''; ?>>Division B</option>
                            <option value="C" <?php echo (isset($_POST['division']) && $_POST['division'] == 'C') ? 'selected' : ''; ?>>Division C</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Subject <span class="text-danger">*</span></label>
                        <select name="subject_id" class="form-select" required>
                            <option value="">-- Select Subject from Database --</option>
                            <?php 
                            $s_query = mysqli_query($db, "SELECT id, subject_code, subject_name, semester FROM subjects ORDER BY semester, subject_code");
                            while ($s = mysqli_fetch_assoc($s_query)) {
                            ?>
                                <option value="<?php echo $s['id']; ?>" <?php echo (isset($_POST['subject_id']) && $_POST['subject_id'] == $s['id']) ? 'selected' : ''; ?>>
                                    [Sem <?php echo $s['semester']; ?>] <?php echo htmlspecialchars($s['subject_code'] . ' - ' . $s['subject_name']); ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Faculty Member <span class="text-danger">*</span></label>
                        <select name="faculty_id" class="form-select" required>
                            <option value="">-- Select Faculty from Database --</option>
                            <?php 
                            $f_query = mysqli_query($db, "SELECT f.id, f.faculty_code, f.first_name, f.last_name, f.name, f.designation, u.full_name AS u_full_name 
                                                           FROM faculty f 
                                                           LEFT JOIN users u ON f.user_id = u.id 
                                                           ORDER BY f.faculty_code ASC");
                            while ($f = mysqli_fetch_assoc($f_query)) {
                                $fac_display = trim(($f['first_name'] ?? '') . ' ' . ($f['last_name'] ?? ''));
                                if (empty($fac_display) && !empty($f['u_full_name'])) {
                                    $fac_display = trim(str_ireplace('Prof. ', '', $f['u_full_name']));
                                }
                                if (empty($fac_display) && !empty($f['name'])) {
                                    $fac_display = trim($f['name']);
                                }
                                if (empty($fac_display)) {
                                    $fac_display = 'Faculty ' . $f['faculty_code'];
                                }
                                $desig_display = !empty($f['designation']) ? $f['designation'] : 'Faculty';
                            ?>
                                <option value="<?php echo $f['id']; ?>" <?php echo (isset($_POST['faculty_id']) && $_POST['faculty_id'] == $f['id']) ? 'selected' : ''; ?>>
                                    Prof. <?php echo htmlspecialchars($fac_display); ?> (<?php echo htmlspecialchars($f['faculty_code']); ?> - <?php echo htmlspecialchars($desig_display); ?>)
                                </option>
                            <?php } ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Classroom / Lab <span class="text-danger">*</span></label>
                        <input type="text" name="classroom" class="form-control" placeholder="e.g. CE-104 or Lab-3" required value="<?php echo isset($_POST['classroom']) ? htmlspecialchars($_POST['classroom']) : ''; ?>">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Start Time <span class="text-danger">*</span></label>
                        <input type="time" name="start_time" class="form-control" required value="<?php echo isset($_POST['start_time']) ? htmlspecialchars($_POST['start_time']) : '09:00'; ?>">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">End Time <span class="text-danger">*</span></label>
                        <input type="time" name="end_time" class="form-control" required value="<?php echo isset($_POST['end_time']) ? htmlspecialchars($_POST['end_time']) : '10:00'; ?>">
                    </div>
                </div>

                <div class="mt-4 pt-3 border-top d-flex gap-2">
                    <button type="submit" name="submit" class="btn btn-primary px-4">
                        <i class="fas fa-save me-1"></i> Save Schedule
                    </button>
                    <a href="manage.php" class="btn btn-secondary px-4">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
