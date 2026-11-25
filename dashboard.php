<?php
include 'config/db.php';
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (($_SESSION['user_role'] ?? '') === 'faculty') { 
    $base = get_base_url();
    header('Location: ' . $base . '/faculty/dashboard.php'); 
    exit; 
}
if (($_SESSION['user_role'] ?? '') === 'student') { 
    $base = get_base_url();
    header('Location: ' . $base . '/students/dashboard.php'); 
    exit; 
}
include 'includes/header.php';
?>

<?php include 'includes/sidebar.php'; ?>

<div class="content-wrapper">
    <!-- Welcome Header Banner -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h3 class="page-header-title">
                <i class="fas fa-th-large me-2" style="color: #087F8C;"></i>Department Overview Dashboard
            </h3>
            <p class="page-header-subtitle mb-0">
                Welcome back, <strong><?php echo htmlspecialchars($admin_name); ?></strong>! Real-time statistics for Computer Engineering Department.
            </p>
        </div>
        <div class="mt-3 mt-md-0 d-flex gap-2">
            <a href="students/add.php" class="btn btn-primary">
                <i class="fas fa-user-plus me-1"></i> Add Student
            </a>
            <a href="timetable/index.php" class="btn btn-secondary">
                <i class="fas fa-calendar-alt me-1"></i> View Schedule
            </a>
        </div>
    </div>

    <?php
    // Safe dynamic stat counts from MySQL
    $total_students = 0;
    $total_faculty = 0;
    $total_subjects = 0;
    $active_placements = 0;

    $result = @mysqli_query($db, "SELECT COUNT(*) AS total FROM students");
    if ($result) { $row = mysqli_fetch_assoc($result); $total_students = $row['total']; }

    $result = @mysqli_query($db, "SELECT COUNT(*) AS total FROM faculty");
    if ($result) { $row = mysqli_fetch_assoc($result); $total_faculty = $row['total']; }

    $result = @mysqli_query($db, "SELECT COUNT(*) AS total FROM subjects");
    if ($result) { $row = mysqli_fetch_assoc($result); $total_subjects = $row['total']; }

    $has_placements = @mysqli_query($db, "SHOW TABLES LIKE 'placements'");
    if ($has_placements && mysqli_num_rows($has_placements) > 0) {
        $new_drive_table = @mysqli_query($db, "SHOW TABLES LIKE 'placement_drives'");
        if ($new_drive_table && mysqli_num_rows($new_drive_table) > 0) { $result = @mysqli_query($db, "SELECT COUNT(*) AS total FROM placement_drives WHERE drive_status IN ('Upcoming','Active')"); } else { $result = @mysqli_query($db, "SELECT COUNT(*) AS total FROM placements WHERE status IN ('Upcoming', 'Ongoing')"); }
        if ($result) { $row = mysqli_fetch_assoc($result); $active_placements = $row['total']; }
    }
    ?>

    <!-- 4 Dynamic Stat Metric Cards -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-md-6 col-sm-6">
            <div class="stat-card-widget border-turquoise">
                <div class="stat-card-icon bg-turquoise-light">
                    <i class="fas fa-user-graduate"></i>
                </div>
                <div>
                    <div class="stat-card-label">Enrolled Students</div>
                    <div class="stat-card-number"><?php echo $total_students; ?></div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 col-sm-6">
            <div class="stat-card-widget border-royal">
                <div class="stat-card-icon bg-royal-light">
                    <i class="fas fa-chalkboard-teacher"></i>
                </div>
                <div>
                    <div class="stat-card-label">Total Faculty</div>
                    <div class="stat-card-number"><?php echo $total_faculty; ?></div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 col-sm-6">
            <div class="stat-card-widget border-dark">
                <div class="stat-card-icon bg-dark-light">
                    <i class="fas fa-book-open"></i>
                </div>
                <div>
                    <div class="stat-card-label">Active Subjects</div>
                    <div class="stat-card-number"><?php echo $total_subjects; ?></div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 col-sm-6">
            <div class="stat-card-widget border-gold">
                <div class="stat-card-icon bg-gold-light">
                    <i class="fas fa-briefcase"></i>
                </div>
                <div>
                    <div class="stat-card-label">Placement Drives</div>
                    <div class="stat-card-number"><?php echo $active_placements; ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Action Launchpad -->
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span style="color: #0B2239;"><i class="fas fa-bolt me-2" style="color: #D6A84B;"></i>Quick Department Actions</span>
        </div>
        <div class="card-body py-3">
            <div class="row g-2">
                <div class="col-md-3 col-6">
                    <a href="students/add.php" class="btn btn-secondary w-100 text-start py-2">
                        <i class="fas fa-user-plus me-2" style="color: #087F8C;"></i> Add New Student
                    </a>
                </div>
                <div class="col-md-3 col-6">
                    <a href="faculty/add.php" class="btn btn-secondary w-100 text-start py-2">
                        <i class="fas fa-chalkboard-teacher me-2" style="color: #12365A;"></i> Add Faculty
                    </a>
                </div>
                <div class="col-md-3 col-6">
                    <a href="timetable/add.php" class="btn btn-secondary w-100 text-start py-2">
                        <i class="fas fa-calendar-plus me-2" style="color: #087F8C;"></i> Schedule Lecture
                    </a>
                </div>
                <div class="col-md-3 col-6">
                    <a href="placements/drive_add.php" class="btn btn-secondary w-100 text-start py-2">
                        <i class="fas fa-plus-circle me-2" style="color: #D6A84B;"></i> Create Drive
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Middle Row: Recent Students & Placement Drives -->
    <div class="row">
        <!-- Recent Students -->
        <div class="col-lg-6 mb-4">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span style="color: #0B2239;"><i class="fas fa-user-graduate me-2" style="color: #087F8C;"></i>Recent Student Registrations</span>
                    <a href="students/" class="btn btn-sm btn-secondary">View All</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>Enrollment No</th>
                                    <th>Student Name</th>
                                    <th>Sem / Div</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $result = @mysqli_query($db, "SELECT s.*, u.full_name AS u_full_name 
                                                              FROM students s 
                                                              LEFT JOIN users u ON s.user_id = u.id 
                                                              ORDER BY s.id DESC LIMIT 5");
                                if ($result && mysqli_num_rows($result) > 0) {
                                    while ($st = mysqli_fetch_assoc($result)) {
                                        $s_name = trim(($st['first_name'] ?? '') . ' ' . ($st['last_name'] ?? ''));
                                        if (empty($s_name) && !empty($st['u_full_name'])) $s_name = $st['u_full_name'];
                                        if (empty($s_name) && isset($st['name'])) $s_name = $st['name'];
                                        if (empty($s_name)) $s_name = 'Student (' . $st['enrollment_no'] . ')';
                                ?>
                                    <tr>
                                        <td><strong style="color: #0B2239;"><?php echo htmlspecialchars($st['enrollment_no']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($s_name); ?></td>
                                        <td><span class="badge bg-secondary">Sem <?php echo $st['semester'] ?? '1'; ?> (<?php echo $st['division'] ?? 'A'; ?>)</span></td>
                                    </tr>
                                <?php
                                    }
                                } else {
                                ?>
                                    <tr><td colspan="3" class="text-center text-muted p-4">No student records found in database</td></tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Placement Drives -->
        <div class="col-lg-6 mb-4">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span style="color: #0B2239;"><i class="fas fa-briefcase me-2" style="color: #12365A;"></i>Upcoming Campus Placement Drives</span>
                    <a href="placements/drives.php" class="btn btn-sm btn-secondary">View All</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>Company</th>
                                    <th>Package</th>
                                    <th>Drive Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                if ($has_placements && mysqli_num_rows($has_placements) > 0) {
                                    $result = @mysqli_query($db, "SELECT * FROM placements ORDER BY drive_date ASC LIMIT 5");
                                    if ($result && mysqli_num_rows($result) > 0) {
                                        while ($p = mysqli_fetch_assoc($result)) {
                                ?>
                                        <tr>
                                            <td><strong style="color: #0B2239;"><?php echo htmlspecialchars($p['company_name']); ?></strong></td>
                                            <td><span class="text-success fw-bold">₹<?php echo htmlspecialchars($p['package_lpa']); ?> LPA</span></td>
                                            <td><?php echo date('d M, Y', strtotime($p['drive_date'])); ?></td>
                                            <td>
                                                <?php 
                                                if ($p['status'] == 'Upcoming') echo '<span class="badge bg-primary">Upcoming</span>';
                                                elseif ($p['status'] == 'Ongoing') echo '<span class="badge bg-warning">Ongoing</span>';
                                                else echo '<span class="badge bg-secondary">Completed</span>';
                                                ?>
                                            </td>
                                        </tr>
                                <?php
                                        }
                                    } else {
                                        echo '<tr><td colspan="4" class="text-center text-muted p-4">No placement drives found</td></tr>';
                                    }
                                } else {
                                    echo '<tr><td colspan="4" class="text-center text-muted p-4">Placements table ready</td></tr>';
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Today's Timetable Preview -->
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span style="color: #0B2239;">
                <i class="fas fa-calendar-day me-2" style="color: #087F8C;"></i>Today's Scheduled Lectures (<?php echo date('l'); ?>)
            </span>
            <a href="timetable/" class="btn btn-sm btn-secondary">Full Weekly Grid</a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Time Slot</th>
                            <th>Class / Div</th>
                            <th>Subject</th>
                            <th>Faculty In-Charge</th>
                            <th>Classroom</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $today_day = date('l');
                        $has_timetable = @mysqli_query($db, "SHOW TABLES LIKE 'timetable'");
                        if ($has_timetable && mysqli_num_rows($has_timetable) > 0) {
                            $t_sql = "SELECT t.*, s.subject_code, s.subject_name, f.first_name, f.last_name, f.name, f.faculty_code, u.full_name AS u_full_name 
                                      FROM timetable t
                                      JOIN subjects s ON t.subject_id = s.id
                                      JOIN faculty f ON t.faculty_id = f.id
                                      LEFT JOIN users u ON f.user_id = u.id
                                      WHERE t.day_of_week = '$today_day'
                                      ORDER BY t.start_time ASC LIMIT 6";
                            $t_res = @mysqli_query($db, $t_sql);

                            if ($t_res && mysqli_num_rows($t_res) > 0) {
                                while ($t = mysqli_fetch_assoc($t_res)) {
                                    $fac_name = trim(($t['first_name'] ?? '') . ' ' . ($t['last_name'] ?? ''));
                                    if (empty($fac_name) && !empty($t['u_full_name'])) {
                                        $fac_name = trim(str_ireplace('Prof. ', '', $t['u_full_name']));
                                    }
                                    if (empty($fac_name) && isset($t['name'])) $fac_name = $t['name'];
                                    if (empty($fac_name)) $fac_name = 'Faculty (' . ($t['faculty_code'] ?? 'ID') . ')';
                            ?>
                                <tr>
                                    <td>
                                        <i class="far fa-clock me-1 text-muted"></i>
                                        <strong><?php echo date('h:i A', strtotime($t['start_time'])); ?> - <?php echo date('h:i A', strtotime($t['end_time'])); ?></strong>
                                    </td>
                                    <td>Sem <?php echo $t['semester']; ?> - Div <?php echo $t['division']; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($t['subject_code']); ?></strong>: <?php echo htmlspecialchars($t['subject_name']); ?>
                                    </td>
                                    <td>Prof. <?php echo htmlspecialchars($fac_name); ?></td>
                                    <td><span class="badge bg-secondary"><?php echo htmlspecialchars($t['classroom'] ?? ($t['room_no'] ?? 'N/A')); ?></span></td>
                                </tr>
                            <?php 
                                }
                            } else {
                            ?>
                                <tr><td colspan="5" class="text-center text-muted p-4">No lectures scheduled for today (<?php echo $today_day; ?>). Check full weekly schedule.</td></tr>
                            <?php } 
                        } else { ?>
                            <tr><td colspan="5" class="text-center text-muted p-4">Timetable ready to be populated.</td></tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
