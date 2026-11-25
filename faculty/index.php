<?php
include '../config/db.php';
include '../includes/header.php';
?>

<?php include '../includes/sidebar.php'; ?>

<div class="content-wrapper">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h3 class="page-header-title"><i class="fas fa-chalkboard-teacher me-2" style="color: #087F8C;"></i>Faculty Directory</h3>
            <p class="page-header-subtitle mb-0">Computer Engineering teaching faculty profiles, designations, and contacts</p>
        </div>
        <div class="mt-3 mt-md-0">
            <a href="add.php" class="btn btn-primary">
                <i class="fas fa-plus-circle me-1"></i> Add New Faculty
            </a>
        </div>
    </div>

    <!-- Faculty Table Card -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span style="color: #0B2239;"><i class="fas fa-users-cog me-2" style="color: #087F8C;"></i>Department Faculty Members</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 5%;">#</th>
                            <th style="width: 14%;">Faculty Code</th>
                            <th style="width: 22%;">Faculty Name</th>
                            <th style="width: 16%;">Designation</th>
                            <th style="width: 18%;">Contact Information</th>
                            <th style="width: 13%;">Qualification</th>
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
                            $check_uid = mysqli_query($db, "SHOW COLUMNS FROM faculty LIKE 'user_id'");
                            if ($check_uid && mysqli_num_rows($check_uid) > 0) {
                                $join_sql = " LEFT JOIN users u ON f.user_id = u.id ";
                                $user_select = ", u.full_name AS u_full_name, u.email AS u_email ";
                            }
                        }

                        $sql = "SELECT f.* $user_select FROM faculty f $join_sql ORDER BY f.id DESC";
                        $result = mysqli_query($db, $sql);
                        $count = 0;

                        if ($result && mysqli_num_rows($result) > 0) {
                            while ($faculty = mysqli_fetch_assoc($result)) {
                                $count++;
                                
                                // Exhaustive resolver for Faculty Name
                                $faculty_name = '';
                                if (!empty($faculty['first_name']) || !empty($faculty['last_name'])) {
                                    $faculty_name = trim(($faculty['first_name'] ?? '') . ' ' . ($faculty['last_name'] ?? ''));
                                } elseif (!empty($faculty['u_full_name'])) {
                                    $faculty_name = trim(str_ireplace('Prof. ', '', $faculty['u_full_name']));
                                } elseif (!empty($faculty['name'])) {
                                    $faculty_name = trim($faculty['name']);
                                } elseif (!empty($faculty['faculty_name'])) {
                                    $faculty_name = trim($faculty['faculty_name']);
                                } elseif (!empty($faculty['u_name'])) {
                                    $faculty_name = trim($faculty['u_name']);
                                }

                                if (empty($faculty_name)) {
                                    $faculty_name = 'Faculty (' . $faculty['faculty_code'] . ')';
                                }

                                // Exhaustive resolver for Email
                                $email = '';
                                if (!empty($faculty['email'])) {
                                    $email = $faculty['email'];
                                } elseif (!empty($faculty['u_email'])) {
                                    $email = $faculty['u_email'];
                                } elseif (!empty($faculty['faculty_email'])) {
                                    $email = $faculty['faculty_email'];
                                } else {
                                    $email = 'faculty.' . strtolower($faculty['faculty_code']) . '@marwadiuniversity.ac.in';
                                }

                                $phone = $faculty['phone'] ?? ($faculty['contact'] ?? ($faculty['mobile'] ?? 'N/A'));
                                $desig = $faculty['designation'] ?? 'Assistant Professor';
                                $qual = $faculty['qualification'] ?? 'M.Tech / Ph.D';
                        ?>
                            <tr>
                                <td><?php echo $count; ?></td>
                                <td><strong style="color: #0B2239;"><?php echo htmlspecialchars($faculty['faculty_code']); ?></strong></td>
                                <td>
                                    <div class="fw-semibold text-dark">
                                        Prof. <?php echo htmlspecialchars($faculty_name); ?>
                                    </div>
                                    <?php if (!empty($faculty['specialization'])) { ?>
                                        <small class="text-muted"><i class="fas fa-microchip me-1"></i><?php echo htmlspecialchars($faculty['specialization']); ?></small>
                                    <?php } ?>
                                </td>
                                <td>
                                    <span class="badge bg-primary" style="background-color: #12365A !important;">
                                        <?php echo htmlspecialchars($desig); ?>
                                    </span>
                                </td>
                                <td>
                                    <small class="d-block text-muted"><i class="fas fa-envelope me-1" style="color: #087F8C;"></i><?php echo htmlspecialchars($email); ?></small>
                                    <small class="d-block text-muted"><i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($phone); ?></small>
                                </td>
                                <td><span class="badge bg-secondary"><?php echo htmlspecialchars($qual); ?></span></td>
                                <td class="text-center">
                                    <a href="edit.php?id=<?php echo $faculty['id']; ?>" class="btn btn-sm btn-action-edit me-1" title="Edit Faculty">
                                        <i class="fas fa-pencil-alt"></i> Edit
                                    </a>
                                    <a href="delete.php?id=<?php echo $faculty['id']; ?>" class="btn btn-sm btn-action-delete" title="Delete Faculty" onclick="return confirm('Are you sure you want to delete this faculty member?');">
                                        <i class="fas fa-trash-alt"></i> Delete
                                    </a>
                                </td>
                            </tr>
                        <?php
                            }
                        } else {
                        ?>
                            <tr><td colspan="7" class="text-center text-muted p-4">No faculty members found in database</td></tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
