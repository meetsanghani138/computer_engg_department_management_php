<?php
$page_title = 'My Placement Applications';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/security.php';
require_role(['student']);

$sid = (int)($_SESSION['student_id'] ?? 0);

// Fetch student applications
$apps_stmt = mysqli_prepare($db, "SELECT a.*, d.company_name, d.company_logo, d.job_role, d.drive_date, d.job_location, d.salary_package, d.package_lpa 
    FROM placement_applications a 
    JOIN placement_drives d ON d.drive_id=a.drive_id 
    WHERE a.student_id=? 
    ORDER BY a.application_date DESC");
mysqli_stmt_bind_param($apps_stmt, 'i', $sid);
mysqli_stmt_execute($apps_stmt);
$myapps = mysqli_stmt_get_result($apps_stmt);

require_once __DIR__ . '/student_header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-briefcase text-primary me-2"></i> My Placement Applications</h4>
        <p class="text-muted small mb-0">Track application statuses, selection rounds, and feedback from recruiters.</p>
    </div>
    <a href="<?php echo $base_url; ?>/students/placement_drives.php" class="btn btn-outline-primary btn-sm">
        <i class="fas fa-building me-1"></i> Browse Other Drives
    </a>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Company</th>
                        <th>Job Role</th>
                        <th>Package</th>
                        <th>Applied On</th>
                        <th>Drive Date</th>
                        <th>Status</th>
                        <th>Remarks / Updates</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($myapps) === 0): ?>
                        <tr><td colspan="7" class="text-center py-4 text-muted">You have not applied for any placement drives yet.</td></tr>
                    <?php else: while ($a = mysqli_fetch_assoc($myapps)): 
                        $status_badge = 'bg-info text-dark';
                        if ($a['status'] === 'Selected') $status_badge = 'bg-success';
                        elseif ($a['status'] === 'Rejected') $status_badge = 'bg-danger';
                        elseif ($a['status'] === 'Shortlisted') $status_badge = 'bg-warning text-dark';
                    ?>
                        <tr>
                            <td>
                                <div class="fw-bold text-dark"><?php echo htmlspecialchars($a['company_name']); ?></div>
                                <small class="text-muted"><?php echo htmlspecialchars($a['job_location'] ?? ''); ?></small>
                            </td>
                            <td><?php echo htmlspecialchars($a['job_role']); ?></td>
                            <td><?php echo htmlspecialchars($a['salary_package'] ?: ($a['package_lpa'] ? $a['package_lpa'] . ' LPA' : '—')); ?></td>
                            <td class="text-nowrap small text-muted"><?php echo date('d M Y', strtotime($a['application_date'])); ?></td>
                            <td class="text-nowrap small"><?php echo date('d M Y', strtotime($a['drive_date'])); ?></td>
                            <td><span class="badge <?php echo $status_badge; ?> px-3 py-1"><?php echo htmlspecialchars($a['status']); ?></span></td>
                            <td><small class="text-muted"><?php echo htmlspecialchars($a['remarks'] ?? 'Application submitted and forwarded to HR.'); ?></small></td>
                        </tr>
                    <?php endwhile; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/student_footer.php'; ?>
