<?php
include '../config/db.php';
include '../includes/header.php';

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: index.php');
    exit;
}

$placement_id = intval($_GET['id']);

// Get drive details
$p_stmt = mysqli_prepare($db, "SELECT * FROM placements WHERE id = ?");
mysqli_stmt_bind_param($p_stmt, "i", $placement_id);
mysqli_stmt_execute($p_stmt);
$p_res = mysqli_stmt_get_result($p_stmt);
$placement = mysqli_fetch_assoc($p_res);

if (!$placement) {
    echo "<script>alert('Placement drive not found!'); window.location.href='index.php';</script>";
    exit;
}
?>

<?php include '../includes/sidebar.php'; ?>

<div class="content-wrapper">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h3 class="page-header-title">
                <i class="fas fa-users me-2" style="color: #087F8C;"></i>Applicants: <?php echo htmlspecialchars($placement['company_name']); ?>
            </h3>
            <p class="page-header-subtitle mb-0">
                Package: <strong class="text-success">₹<?php echo htmlspecialchars($placement['package_lpa']); ?> LPA</strong> | 
                Drive Date: <strong><?php echo date('d M, Y', strtotime($placement['drive_date'])); ?></strong>
            </p>
        </div>
        <div class="mt-3 mt-md-0 d-flex gap-2">
            <a href="apply.php?placement_id=<?php echo $placement['id']; ?>" class="btn btn-primary">
                <i class="fas fa-user-plus me-1"></i> Register Student
            </a>
            <a href="index.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-1"></i> Back to Drives
            </a>
        </div>
    </div>

    <!-- Application List Table -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span style="color: #0B2239;"><i class="fas fa-list-alt me-2" style="color: #087F8C;"></i>Registered Student Candidates</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 5%;">#</th>
                            <th style="width: 15%;">Enrollment No</th>
                            <th style="width: 22%;">Student Name</th>
                            <th style="width: 12%;">Sem / Div</th>
                            <th style="width: 18%;">Contact Information</th>
                            <th style="width: 12%;">Applied Date</th>
                            <th style="width: 16%;">Current Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Check if applied_at or application_date exists
                        $pa_cols = [];
                        $pa_c_res = mysqli_query($db, "SHOW COLUMNS FROM placement_applications");
                        while ($c = mysqli_fetch_assoc($pa_c_res)) { $pa_cols[] = $c['Field']; }
                        $date_col = in_array('applied_at', $pa_cols) ? 'pa.applied_at' : (in_array('application_date', $pa_cols) ? 'pa.application_date' : 'pa.id');

                        $sql = "SELECT pa.*, s.enrollment_no, s.first_name, s.last_name, s.name, s.semester, s.division, s.email, s.phone,
                                       u.full_name AS u_full_name, u.email AS u_email 
                                FROM placement_applications pa 
                                JOIN students s ON pa.student_id = s.id 
                                LEFT JOIN users u ON s.user_id = u.id 
                                WHERE pa.placement_id = ? 
                                ORDER BY $date_col DESC";
                        $stmt = mysqli_prepare($db, $sql);
                        mysqli_stmt_bind_param($stmt, "i", $placement_id);
                        mysqli_stmt_execute($stmt);
                        $result = mysqli_stmt_get_result($stmt);
                        $count = 0;

                        if ($result && mysqli_num_rows($result) > 0) {
                            while ($row = mysqli_fetch_assoc($result)) {
                                $count++;

                                // Resolve student name
                                $st_name = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
                                if (empty($st_name) && !empty($row['u_full_name'])) {
                                    $st_name = $row['u_full_name'];
                                }
                                if (empty($st_name) && !empty($row['name'])) {
                                    $st_name = $row['name'];
                                }
                                if (empty($st_name)) {
                                    $st_name = 'Student (' . $row['enrollment_no'] . ')';
                                }

                                // Resolve email
                                $st_email = !empty($row['email']) ? $row['email'] : (!empty($row['u_email']) ? $row['u_email'] : strtolower($row['enrollment_no']) . '@marwadiuniversity.ac.in');
                                $st_phone = !empty($row['phone']) ? $row['phone'] : 'N/A';

                                // Resolve date
                                $app_date_val = $row['applied_at'] ?? ($row['application_date'] ?? date('Y-m-d'));
                        ?>
                            <tr>
                                <td><?php echo $count; ?></td>
                                <td><strong style="color: #0B2239;"><?php echo htmlspecialchars($row['enrollment_no']); ?></strong></td>
                                <td><?php echo htmlspecialchars($st_name); ?></td>
                                <td><span class="badge bg-secondary">Sem <?php echo $row['semester']; ?> (<?php echo $row['division']; ?>)</span></td>
                                <td>
                                    <small class="d-block text-muted"><i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($st_email); ?></small>
                                    <small class="d-block text-muted"><i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($st_phone); ?></small>
                                </td>
                                <td><?php echo date('d M, Y', strtotime($app_date_val)); ?></td>
                                <td>
                                    <form action="update_status.php" method="POST" class="d-inline-flex align-items-center gap-1">
                                        <input type="hidden" name="application_id" value="<?php echo $row['id']; ?>">
                                        <input type="hidden" name="placement_id" value="<?php echo $placement_id; ?>">
                                        <select name="status" class="form-select form-select-sm" style="width: 125px;">
                                            <option value="Applied" <?php echo ($row['status'] == 'Applied') ? 'selected' : ''; ?>>Applied</option>
                                            <option value="Shortlisted" <?php echo ($row['status'] == 'Shortlisted') ? 'selected' : ''; ?>>Shortlisted</option>
                                            <option value="Selected" <?php echo ($row['status'] == 'Selected') ? 'selected' : ''; ?>>Selected</option>
                                            <option value="Rejected" <?php echo ($row['status'] == 'Rejected') ? 'selected' : ''; ?>>Rejected</option>
                                        </select>
                                        <button type="submit" name="update_status" class="btn btn-sm btn-primary py-1 px-2" title="Save Status">
                                            <i class="fas fa-check"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php
                            }
                        } else {
                        ?>
                            <tr><td colspan="7" class="text-center text-muted p-4">No student applications yet for this drive.</td></tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
