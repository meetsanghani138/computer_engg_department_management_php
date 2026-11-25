<?php
include '../config/db.php';
include '../includes/header.php';
?>

<?php include '../includes/sidebar.php'; ?>

<div class="content-wrapper">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h3 class="page-header-title"><i class="fas fa-user-graduate me-2" style="color: #087F8C;"></i>Student Directory</h3>
            <p class="page-header-subtitle mb-0">Manage Computer Engineering student enrollments, details, and records</p>
        </div>
        <div class="mt-3 mt-md-0">
            <a href="add.php" class="btn btn-primary">
                <i class="fas fa-plus-circle me-1"></i> Add New Student
            </a>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="card mb-4">
        <div class="card-body py-3">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label for="semester" class="form-label">Filter by Academic Semester</label>
                    <select name="semester" id="semester" class="form-select">
                        <option value="">All Semesters (1 to 8)</option>
                        <?php for ($i = 1; $i <= 8; $i++) { ?>
                            <option value="<?php echo $i; ?>" <?php echo (isset($_GET['semester']) && $_GET['semester'] == $i) ? 'selected' : ''; ?>>Semester <?php echo $i; ?></option>
                        <?php } ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="search" class="form-label">Search Student</label>
                    <input type="text" name="search" id="search" class="form-control" placeholder="Search by name or enrollment..." value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary me-2">
                        <i class="fas fa-filter me-1"></i> Filter
                    </button>
                    <?php if (isset($_GET['semester']) || isset($_GET['search'])) { ?>
                        <a href="index.php" class="btn btn-secondary">Reset</a>
                    <?php } ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Students Table -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span style="color: #0B2239;"><i class="fas fa-list-alt me-2" style="color: #087F8C;"></i>Enrolled Students List</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 5%;">#</th>
                            <th style="width: 15%;">Enrollment No</th>
                            <th style="width: 22%;">Student Name</th>
                            <th style="width: 22%;">Email Address</th>
                            <th style="width: 14%;">Phone</th>
                            <th style="width: 10%;">Sem / Div</th>
                            <th style="width: 12%;" class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Check if users table exists for join
                        $has_users = mysqli_query($db, "SHOW TABLES LIKE 'users'");
                        $join_sql = "";
                        $user_select = "";
                        if ($has_users && mysqli_num_rows($has_users) > 0) {
                            $check_uid = mysqli_query($db, "SHOW COLUMNS FROM students LIKE 'user_id'");
                            if ($check_uid && mysqli_num_rows($check_uid) > 0) {
                                $join_sql = " LEFT JOIN users u ON s.user_id = u.id ";
                                $user_select = ", u.full_name AS u_full_name, u.email AS u_email, u.identifier AS u_identifier ";
                            }
                        }

                        $sql = "SELECT s.* $user_select FROM students s $join_sql WHERE 1=1";
                        if (isset($_GET['semester']) && $_GET['semester'] != '') {
                            $sem = intval($_GET['semester']);
                            $sql .= " AND s.semester = $sem";
                        }
                        if (isset($_GET['search']) && trim($_GET['search']) != '') {
                            $q = mysqli_real_escape_string($db, trim($_GET['search']));
                            $sql .= " AND (s.enrollment_no LIKE '%$q%' OR s.first_name LIKE '%$q%' OR s.last_name LIKE '%$q%')";
                        }
                        $sql .= " ORDER BY s.id DESC";
                        $result = mysqli_query($db, $sql);
                        $count = 0;

                        if ($result && mysqli_num_rows($result) > 0) {
                            while ($student = mysqli_fetch_assoc($result)) {
                                $count++;

                                // Exhaustive intelligent resolver for Student Name across any database schema:
                                $full_name = '';
                                if (!empty($student['first_name']) || !empty($student['last_name'])) {
                                    $full_name = trim(($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? ''));
                                } elseif (!empty($student['u_full_name'])) {
                                    $full_name = trim($student['u_full_name']);
                                } elseif (!empty($student['name'])) {
                                    $full_name = trim($student['name']);
                                } elseif (!empty($student['student_name'])) {
                                    $full_name = trim($student['student_name']);
                                } elseif (!empty($student['u_name'])) {
                                    $full_name = trim($student['u_name']);
                                } elseif (!empty($student['full_name'])) {
                                    $full_name = trim($student['full_name']);
                                }

                                if (empty($full_name)) {
                                    $full_name = 'Student (' . $student['enrollment_no'] . ')';
                                }

                                // Exhaustive resolver for Email:
                                $email = '';
                                if (!empty($student['email'])) {
                                    $email = $student['email'];
                                } elseif (!empty($student['email_id'])) {
                                    $email = $student['email_id'];
                                } elseif (!empty($student['student_email'])) {
                                    $email = $student['student_email'];
                                } elseif (!empty($student['u_email'])) {
                                    $email = $student['u_email'];
                                } else {
                                    // Generate standard Marwadi University student email if empty in DB
                                    $email = strtolower($student['enrollment_no']) . '@marwadiuniversity.ac.in';
                                }

                                // Phone number
                                $phone = $student['phone'] ?? ($student['contact'] ?? ($student['mobile'] ?? 'N/A'));
                        ?>
                            <tr>
                                <td><?php echo $count; ?></td>
                                <td><strong style="color: #0B2239;"><?php echo htmlspecialchars($student['enrollment_no']); ?></strong></td>
                                <td>
                                    <div class="fw-semibold text-dark">
                                        <?php echo htmlspecialchars($full_name); ?>
                                    </div>
                                </td>
                                <td>
                                    <small class="text-muted"><i class="fas fa-envelope me-1" style="color: #087F8C;"></i><?php echo htmlspecialchars($email); ?></small>
                                </td>
                                <td>
                                    <small class="text-muted"><i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($phone); ?></small>
                                </td>
                                <td><span class="badge bg-secondary">Sem <?php echo $student['semester'] ?? '5'; ?> (<?php echo $student['division'] ?? 'A'; ?>)</span></td>
                                <td class="text-center">
                                    <a href="edit.php?id=<?php echo $student['id']; ?>" class="btn btn-sm btn-action-edit me-1" title="Edit Student">
                                        <i class="fas fa-pencil-alt"></i> Edit
                                    </a>
                                    <a href="delete.php?id=<?php echo $student['id']; ?>" class="btn btn-sm btn-action-delete" title="Delete Student" onclick="return confirm('Are you sure you want to delete this student record?');">
                                        <i class="fas fa-trash-alt"></i> Delete
                                    </a>
                                </td>
                            </tr>
                        <?php
                            }
                        } else {
                        ?>
                            <tr><td colspan="7" class="text-center text-muted p-4">No students found matching current filters</td></tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
