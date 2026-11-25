<?php
$page_title = 'Placement Drives';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/security.php';
require_role(['faculty', 'admin']);

$fid = (int)($_SESSION['faculty_id'] ?? 0);
$can_manage = faculty_can_manage_placements($db, $fid);

$status_filter = trim($_GET['status'] ?? '');
$sql = "SELECT d.*, 
    (SELECT COUNT(*) FROM placement_applications WHERE drive_id=d.drive_id) as total_applicants,
    (SELECT COUNT(*) FROM placement_applications WHERE drive_id=d.drive_id AND status='Selected') as selected_count
    FROM placement_drives d WHERE 1=1";

if (!empty($status_filter)) {
    $sf = mysqli_real_escape_string($db, $status_filter);
    $sql .= " AND (d.drive_status='$sf' OR d.status='$sf')";
}
$sql .= " ORDER BY d.drive_date ASC";
$drives = mysqli_query($db, $sql);

require_once __DIR__ . '/faculty_header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-building text-primary me-2"></i> Campus Placement Drives</h4>
        <p class="text-muted small mb-0">Monitor department campus placement drives, track eligible students, and view company profiles.</p>
    </div>
    <div class="d-flex gap-2">
        <?php if ($can_manage): ?>
            <a href="<?php echo $base_url; ?>/placements/drive_add.php" class="btn btn-primary btn-sm">
                <i class="fas fa-plus me-1"></i> Add Drive
            </a>
        <?php endif; ?>
        <a href="eligible_students.php" class="btn btn-outline-primary btn-sm">
            <i class="fas fa-user-check me-1"></i> Eligible Students
        </a>
    </div>
</div>

<div class="row g-4">
    <?php if (!$drives || mysqli_num_rows($drives) === 0): ?>
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-4 p-5 text-center text-muted">
                <i class="fas fa-briefcase fs-1 mb-3 text-secondary opacity-50"></i>
                <h5>No Placement Drives Found</h5>
                <p>No placement drives match the current criteria.</p>
            </div>
        </div>
    <?php else: while ($d = mysqli_fetch_assoc($drives)): 
        $st = $d['drive_status'] ?: $d['status'];
        $badge_c = ($st === 'Active') ? 'bg-success' : (($st === 'Upcoming') ? 'bg-primary' : 'bg-secondary');
    ?>
        <div class="col-md-6 col-xl-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="badge <?php echo $badge_c; ?> px-3 py-1"><?php echo htmlspecialchars($st); ?></span>
                        <small class="text-muted"><i class="fas fa-calendar-day me-1"></i> <?php echo date('d M Y', strtotime($d['drive_date'])); ?></small>
                    </div>

                    <div class="d-flex align-items-center gap-3 mb-3">
                        <?php if (!empty($d['company_logo'])): ?>
                            <img src="<?php echo $base_url . '/' . htmlspecialchars($d['company_logo']); ?>" alt="Logo" style="height:44px; width:44px; object-fit:contain;" class="border rounded-2 p-1 bg-white">
                        <?php else: ?>
                            <div class="rounded-2 p-2 bg-light border text-primary" style="width:44px;height:44px;display:grid;place-items:center;">
                                <i class="fas fa-building fs-4"></i>
                            </div>
                        <?php endif; ?>
                        <div>
                            <h5 class="fw-bold mb-0 text-dark"><?php echo htmlspecialchars($d['company_name']); ?></h5>
                            <small class="text-muted"><?php echo htmlspecialchars($d['job_location'] ?? 'India'); ?></small>
                        </div>
                    </div>

                    <div class="fw-semibold text-primary mb-2"><?php echo htmlspecialchars($d['job_role']); ?></div>
                    <div class="small text-muted mb-3 flex-grow-1">
                        <div><i class="fas fa-money-bill-wave text-success me-1"></i> <strong>Package:</strong> <?php echo htmlspecialchars($d['salary_package'] ?: ($d['package_lpa'] ? $d['package_lpa'] . ' LPA' : 'Best in Industry')); ?></div>
                        <div><i class="fas fa-user-graduate text-info me-1"></i> <strong>Min. CGPA:</strong> <?php echo htmlspecialchars($d['minimum_cgpa'] ?? '0.00'); ?></div>
                        <div><i class="fas fa-clock text-warning me-1"></i> <strong>Deadline:</strong> <?php echo htmlspecialchars($d['application_deadline'] ? date('d M Y', strtotime($d['application_deadline'])) : 'Open'); ?></div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center pt-3 border-top mt-auto">
                        <span class="small fw-semibold text-muted">
                            <i class="fas fa-users me-1"></i> <?php echo (int)$d['total_applicants']; ?> Applied (<?php echo (int)$d['selected_count']; ?> Selected)
                        </span>
                        <a href="<?php echo $base_url; ?>/placements/drive_applications.php?id=<?php echo $d['drive_id'] ?: $d['id']; ?>" class="btn btn-sm btn-outline-primary">
                            Applicants &rarr;
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php endwhile; endif; ?>
</div>

<?php require_once __DIR__ . '/faculty_footer.php'; ?>
