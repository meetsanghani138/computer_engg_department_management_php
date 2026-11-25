<?php
$page_title = 'Attendance Management';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/security.php';
require_role(['faculty', 'admin']);

$fid = (int)($_SESSION['faculty_id'] ?? 0);
$success_msg = '';
$error_msg = '';

// Assigned subjects
$assigned_stmt = mysqli_prepare($db, "SELECT fs.*, s.subject_name, s.subject_code 
    FROM faculty_subjects fs 
    JOIN subjects s ON s.id=fs.subject_id 
    WHERE fs.faculty_id=? 
    ORDER BY fs.semester, s.subject_name");
mysqli_stmt_bind_param($assigned_stmt, 'i', $fid);
mysqli_stmt_execute($assigned_stmt);
$assigned_res = mysqli_stmt_get_result($assigned_stmt);

$assigned = [];
while ($a = mysqli_fetch_assoc($assigned_res)) {
    $assigned[] = $a;
}

// Current selection
$sub_id = (int)($_GET['subject_id'] ?? ($assigned[0]['subject_id'] ?? 0));
$sem = (int)($_GET['semester'] ?? ($assigned[0]['semester'] ?? 1));
$div = trim($_GET['division'] ?? ($assigned[0]['division'] ?? 'A'));
$att_date = trim($_GET['date'] ?? date('Y-m-d'));
$lecture_slot = trim($_GET['slot'] ?? 'Lecture 1 (09:00 - 10:00 AM)');

// Handle Save Attendance
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_attendance'])) {
    $statuses = $_POST['status'] ?? [];
    $remarks_arr = $_POST['remarks'] ?? [];
    $sub_id = (int)$_POST['subject_id'];
    $sem = (int)$_POST['semester'];
    $div = trim($_POST['division']);
    $att_date = trim($_POST['attendance_date']);
    $lecture_slot = trim($_POST['lecture_slot']);
    $topic = trim($_POST['topic_covered'] ?? '');

    $present_c = 0;
    $absent_c = 0;
    $leave_c = 0;
    $total_c = count($statuses);

    foreach ($statuses as $st_id => $st_val) {
        $st_id = (int)$st_id;
        $rem = trim($remarks_arr[$st_id] ?? '');
        if ($st_val === 'Present') $present_c++;
        elseif ($st_val === 'Absent') $absent_c++;
        elseif ($st_val === 'Leave') $leave_c++;

        // Insert or update attendance row
        $chk = mysqli_prepare($db, "SELECT id FROM attendance WHERE student_id=? AND subject_id=? AND attendance_date=? AND lecture_slot=?");
        mysqli_stmt_bind_param($chk, 'iiss', $st_id, $sub_id, $att_date, $lecture_slot);
        mysqli_stmt_execute($chk);
        $exists_row = mysqli_fetch_assoc(mysqli_stmt_get_result($chk));

        if ($exists_row) {
            $upd = mysqli_prepare($db, "UPDATE attendance SET status=?, remarks=?, faculty_id=? WHERE id=?");
            mysqli_stmt_bind_param($upd, 'ssii', $st_val, $rem, $fid, $exists_row['id']);
            mysqli_stmt_execute($upd);
        } else {
            $ins = mysqli_prepare($db, "INSERT INTO attendance (student_id, subject_id, faculty_id, attendance_date, lecture_slot, status, remarks) VALUES (?, ?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($ins, 'iiissss', $st_id, $sub_id, $fid, $att_date, $lecture_slot, $st_val, $rem);
            mysqli_stmt_execute($ins);
        }
    }

    // Save/update attendance_records summary
    $rec_chk = mysqli_prepare($db, "SELECT id FROM attendance_records WHERE faculty_id=? AND subject_id=? AND semester=? AND division=? AND attendance_date=?");
    mysqli_stmt_bind_param($rec_chk, 'iiiss', $fid, $sub_id, $sem, $div, $att_date);
    mysqli_stmt_execute($rec_chk);
    $rec_res = mysqli_fetch_assoc(mysqli_stmt_get_result($rec_chk));

    if ($rec_res) {
        $u_rec = mysqli_prepare($db, "UPDATE attendance_records SET lecture_slot=?, topic_covered=?, total_students=?, present_count=?, absent_count=?, leave_count=? WHERE id=?");
        mysqli_stmt_bind_param($u_rec, 'ssiiiii', $lecture_slot, $topic, $total_c, $present_c, $absent_c, $leave_c, $rec_res['id']);
        mysqli_stmt_execute($u_rec);
    } else {
        $i_rec = mysqli_prepare($db, "INSERT INTO attendance_records (faculty_id, subject_id, semester, division, attendance_date, lecture_slot, topic_covered, total_students, present_count, absent_count, leave_count) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($i_rec, 'iiissssiiii', $fid, $sub_id, $sem, $div, $att_date, $lecture_slot, $topic, $total_c, $present_c, $absent_c, $leave_c);
        mysqli_stmt_execute($i_rec);
    }

    $success_msg = "Attendance saved successfully for " . count($statuses) . " students on " . htmlspecialchars($att_date) . "!";
}

// Fetch students for current semester and division
$st_query = mysqli_prepare($db, "SELECT s.*, 
    (SELECT status FROM attendance WHERE student_id=s.id AND subject_id=? AND attendance_date=? AND lecture_slot=?) as current_status,
    (SELECT remarks FROM attendance WHERE student_id=s.id AND subject_id=? AND attendance_date=? AND lecture_slot=?) as current_remarks
    FROM students s 
    WHERE s.semester=? AND s.division=? 
    ORDER BY s.enrollment_no ASC");
mysqli_stmt_bind_param($st_query, 'isssis', $sub_id, $att_date, $lecture_slot, $sub_id, $att_date, $lecture_slot, $sem, $div);
mysqli_stmt_execute($st_query);
$students_res = mysqli_stmt_get_result($st_query);

require_once __DIR__ . '/faculty_header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-clipboard-check text-primary me-2"></i> Attendance Management</h4>
        <p class="text-muted small mb-0">Record, edit, and review student lecture attendance with automatic calculation.</p>
    </div>
    <a href="<?php echo $base_url; ?>/faculty/class_performance.php" class="btn btn-outline-secondary btn-sm">
        <i class="fas fa-chart-line me-1"></i> Attendance Reports
    </a>
</div>

<?php if ($success_msg): ?>
    <div class="alert alert-success alert-dismissible fade show rounded-4" role="alert">
        <i class="fas fa-check-circle me-2"></i> <?php echo $success_msg; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Class Selector Filter -->
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-4">
        <form method="get" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Subject & Class</label>
                <select name="subject_selection" class="form-select" onchange="
                    const opt = this.options[this.selectedIndex];
                    document.getElementById('in_sub').value = opt.dataset.sub;
                    document.getElementById('in_sem').value = opt.dataset.sem;
                    document.getElementById('in_div').value = opt.dataset.div;
                    this.form.submit();
                ">
                    <?php foreach ($assigned as $as): 
                        $is_sel = ($as['subject_id'] == $sub_id && $as['semester'] == $sem && $as['division'] === $div);
                    ?>
                        <option value="<?php echo $as['subject_id']; ?>" data-sub="<?php echo $as['subject_id']; ?>" data-sem="<?php echo $as['semester']; ?>" data-div="<?php echo $as['division']; ?>" <?php echo $is_sel ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($as['subject_code']); ?> - <?php echo htmlspecialchars($as['subject_name']); ?> (Sem <?php echo $as['semester']; ?> - <?php echo $as['division']; ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <input type="hidden" name="subject_id" id="in_sub" value="<?php echo $sub_id; ?>">
                <input type="hidden" name="semester" id="in_sem" value="<?php echo $sem; ?>">
                <input type="hidden" name="division" id="in_div" value="<?php echo htmlspecialchars($div); ?>">
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-semibold">Attendance Date</label>
                <input type="date" name="date" class="form-control" value="<?php echo htmlspecialchars($att_date); ?>" onchange="this.form.submit()">
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-semibold">Lecture Slot</label>
                <select name="slot" class="form-select" onchange="this.form.submit()">
                    <option value="Lecture 1 (09:00 - 10:00 AM)" <?php echo $lecture_slot === 'Lecture 1 (09:00 - 10:00 AM)' ? 'selected' : ''; ?>>Lecture 1 (09:00 - 10:00 AM)</option>
                    <option value="Lecture 2 (10:00 - 11:00 AM)" <?php echo $lecture_slot === 'Lecture 2 (10:00 - 11:00 AM)' ? 'selected' : ''; ?>>Lecture 2 (10:00 - 11:00 AM)</option>
                    <option value="Lecture 3 (11:15 - 12:15 PM)" <?php echo $lecture_slot === 'Lecture 3 (11:15 - 12:15 PM)' ? 'selected' : ''; ?>>Lecture 3 (11:15 - 12:15 PM)</option>
                    <option value="Lecture 4 (12:15 - 01:15 PM)" <?php echo $lecture_slot === 'Lecture 4 (12:15 - 01:15 PM)' ? 'selected' : ''; ?>>Lecture 4 (12:15 - 01:15 PM)</option>
                    <option value="Lab / Practical (02:00 - 04:00 PM)" <?php echo $lecture_slot === 'Lab / Practical (02:00 - 04:00 PM)' ? 'selected' : ''; ?>>Lab / Practical (02:00 - 04:00 PM)</option>
                </select>
            </div>

            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100"><i class="fas fa-sync-alt me-1"></i> Refresh</button>
            </div>
        </form>
    </div>
</div>

<!-- Attendance Form -->
<form method="post" action="attendance.php">
    <input type="hidden" name="subject_id" value="<?php echo $sub_id; ?>">
    <input type="hidden" name="semester" value="<?php echo $sem; ?>">
    <input type="hidden" name="division" value="<?php echo htmlspecialchars($div); ?>">
    <input type="hidden" name="attendance_date" value="<?php echo htmlspecialchars($att_date); ?>">
    <input type="hidden" name="lecture_slot" value="<?php echo htmlspecialchars($lecture_slot); ?>">

    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white border-0 pt-4 px-4 pb-2 d-flex justify-content-between align-items-center">
            <div>
                <h5 class="fw-bold mb-0 text-dark">
                    Student Attendance Sheet &bull; <span class="text-primary"><?php echo date('d M Y', strtotime($att_date)); ?></span>
                </h5>
                <small class="text-muted">Semester <?php echo $sem; ?> (Division <?php echo htmlspecialchars($div); ?>) &bull; <?php echo htmlspecialchars($lecture_slot); ?></small>
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-sm btn-outline-success" onclick="markAll('Present')">Mark All Present</button>
                <button type="button" class="btn btn-sm btn-outline-danger" onclick="markAll('Absent')">Mark All Absent</button>
            </div>
        </div>
        <div class="card-body p-4">
            <div class="mb-3">
                <label class="form-label small fw-semibold">Topic Covered / Lecture Objective</label>
                <input type="text" name="topic_covered" class="form-control" placeholder="E.g., Binary Search Trees, Process Scheduling Algorithms...">
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 50px;">#</th>
                            <th>Enrollment No</th>
                            <th>Student Name</th>
                            <th class="text-center" style="width: 320px;">Attendance Status</th>
                            <th>Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $counter = 1;
                        if (mysqli_num_rows($students_res) === 0): 
                        ?>
                            <tr><td colspan="5" class="text-center py-4 text-muted">No students enrolled in Semester <?php echo $sem; ?> Division <?php echo htmlspecialchars($div); ?>.</td></tr>
                        <?php else: while ($st = mysqli_fetch_assoc($students_res)): 
                            $st_name = trim(($st['first_name'] ?? '') . ' ' . ($st['last_name'] ?? ''));
                            if ($st_name === '') $st_name = $st['name'] ?? 'Student';
                            $cur_status = $st['current_status'] ?? 'Present';
                        ?>
                            <tr>
                                <td><?php echo $counter++; ?></td>
                                <td class="fw-bold text-dark"><?php echo htmlspecialchars($st['enrollment_no']); ?></td>
                                <td><?php echo htmlspecialchars($st_name); ?></td>
                                <td class="text-center">
                                    <div class="btn-group w-100" role="group">
                                        <input type="radio" class="btn-check att-radio" name="status[<?php echo $st['id']; ?>]" id="pres_<?php echo $st['id']; ?>" value="Present" <?php echo $cur_status === 'Present' ? 'checked' : ''; ?>>
                                        <label class="btn btn-outline-success btn-sm" for="pres_<?php echo $st['id']; ?>"><i class="fas fa-check me-1"></i> Present</label>

                                        <input type="radio" class="btn-check att-radio" name="status[<?php echo $st['id']; ?>]" id="abs_<?php echo $st['id']; ?>" value="Absent" <?php echo $cur_status === 'Absent' ? 'checked' : ''; ?>>
                                        <label class="btn btn-outline-danger btn-sm" for="abs_<?php echo $st['id']; ?>"><i class="fas fa-times me-1"></i> Absent</label>

                                        <input type="radio" class="btn-check att-radio" name="status[<?php echo $st['id']; ?>]" id="leave_<?php echo $st['id']; ?>" value="Leave" <?php echo $cur_status === 'Leave' ? 'checked' : ''; ?>>
                                        <label class="btn btn-outline-warning btn-sm text-dark" for="leave_<?php echo $st['id']; ?>"><i class="fas fa-clock me-1"></i> Leave</label>
                                    </div>
                                </td>
                                <td>
                                    <input type="text" name="remarks[<?php echo $st['id']; ?>]" class="form-control form-control-sm" placeholder="Optional notes" value="<?php echo htmlspecialchars($st['current_remarks'] ?? ''); ?>">
                                </td>
                            </tr>
                        <?php endwhile; endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if (mysqli_num_rows($students_res) > 0): ?>
                <div class="mt-4 text-end">
                    <button type="submit" name="save_attendance" class="btn btn-primary px-4 py-2 fw-semibold">
                        <i class="fas fa-save me-1"></i> Save Attendance to Database
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </div>
</form>

<script>
function markAll(status) {
    document.querySelectorAll('.att-radio').forEach(radio => {
        if (radio.value === status) {
            radio.checked = true;
        }
    });
}
</script>

<?php require_once __DIR__ . '/faculty_footer.php'; ?>
