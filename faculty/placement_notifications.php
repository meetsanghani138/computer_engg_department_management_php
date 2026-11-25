<?php
$page_title = 'Placement Notifications';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/security.php';
require_role(['faculty', 'admin']);

$fid = (int)($_SESSION['faculty_id'] ?? 0);

// Fetch placement specific notifications
$notif_res = mysqli_query($db, "SELECT n.*, d.company_name, d.job_role, d.salary_package, d.application_deadline, d.drive_date 
    FROM notifications n 
    LEFT JOIN placement_drives d ON d.drive_id=n.reference_id 
    WHERE n.notification_type='placement' OR n.title LIKE '%Placement%' OR n.title LIKE '%Drive%'
    ORDER BY n.created_at DESC");

// Mark as read
mysqli_query($db, "UPDATE notifications SET is_read=1 WHERE user_type IN ('faculty','all') AND (notification_type='placement' OR title LIKE '%Placement%')");

require_once __DIR__ . '/faculty_header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-bullhorn text-primary me-2"></i> Placement Alerts & Notifications</h4>
        <p class="text-muted small mb-0">Updates on new company drives, candidate shortlists, and test schedules.</p>
    </div>
    <a href="<?php echo $base_url; ?>/faculty/placement_drives.php" class="btn btn-primary btn-sm">
        <i class="fas fa-briefcase me-1"></i> View All Drives
    </a>
</div>

<div class="row g-4">
    <?php if (!$notif_res || mysqli_num_rows($notif_res) === 0): ?>
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-4 p-5 text-center text-muted">
                <i class="fas fa-bell-slash fs-1 mb-3 text-secondary opacity-50"></i>
                <h5>No Placement Alerts Available</h5>
                <p>New placement drive alerts and shortlist updates will appear here.</p>
            </div>
        </div>
    <?php else: while ($n = mysqli_fetch_assoc($notif_res)): ?>
        <div class="col-md-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold"><i class="fas fa-building me-1"></i> Placement Alert</span>
                        <small class="text-muted"><?php echo date('d M Y, g:i A', strtotime($n['created_at'])); ?></small>
                    </div>
                    <h5 class="fw-bold text-dark mb-2"><?php echo htmlspecialchars($n['title']); ?></h5>
                    <p class="text-muted small mb-3"><?php echo htmlspecialchars($n['message']); ?></p>

                    <?php if (!empty($n['company_name'])): ?>
                        <div class="p-3 bg-light rounded-3 small text-muted mb-3">
                            <div><strong>Company:</strong> <?php echo htmlspecialchars($n['company_name']); ?></div>
                            <div><strong>Role:</strong> <?php echo htmlspecialchars($n['job_role']); ?> &bull; <strong>Package:</strong> <?php echo htmlspecialchars($n['salary_package'] ?? 'Best in class'); ?></div>
                            <div><strong>Drive Date:</strong> <?php echo htmlspecialchars($n['drive_date'] ? date('d M Y', strtotime($n['drive_date'])) : 'TBA'); ?></div>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($n['reference_url'])): ?>
                        <a href="<?php echo htmlspecialchars($n['reference_url']); ?>" class="btn btn-sm btn-outline-primary">
                            Details &rarr;
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endwhile; endif; ?>
</div>

<?php require_once __DIR__ . '/faculty_footer.php'; ?>
