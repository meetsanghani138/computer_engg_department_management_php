<?php
$page_title = 'My Profile';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/security.php';
require_role(['faculty']);

$fid = (int)($_SESSION['faculty_id'] ?? 0);
$faculty_stmt = mysqli_prepare($db, "SELECT * FROM faculty WHERE id=? LIMIT 1");
mysqli_stmt_bind_param($faculty_stmt, 'i', $fid);
mysqli_stmt_execute($faculty_stmt);
$faculty = mysqli_fetch_assoc(mysqli_stmt_get_result($faculty_stmt)) ?: [];
$full_name = trim(($faculty['first_name'] ?? '') . ' ' . ($faculty['last_name'] ?? ''));
if ($full_name === '') $full_name = $faculty['name'] ?? ($_SESSION['faculty_name'] ?? 'Faculty');

require_once __DIR__ . '/faculty_header.php';
?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4 text-center p-4">
            <div class="rounded-circle text-white d-inline-flex align-items-center justify-content-center fw-bold mx-auto mb-3" style="width:90px;height:90px;background:var(--mu-primary);font-size:36px;">
                <?php echo strtoupper(substr($full_name, 0, 1)); ?>
            </div>
            <h4 class="fw-bold mb-1"><?php echo htmlspecialchars($full_name); ?></h4>
            <div class="text-muted mb-2"><?php echo htmlspecialchars($faculty['designation'] ?? 'Faculty'); ?></div>
            <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-2 rounded-pill mx-auto mb-3">Code: <?php echo htmlspecialchars($faculty['faculty_code'] ?? 'N/A'); ?></span>
            <div class="border-top pt-3 text-start small">
                <div class="mb-2"><i class="fas fa-envelope text-primary me-2"></i> <?php echo htmlspecialchars($faculty['email'] ?? 'N/A'); ?></div>
                <div class="mb-2"><i class="fas fa-phone text-success me-2"></i> <?php echo htmlspecialchars($faculty['phone'] ?? 'N/A'); ?></div>
                <div><i class="fas fa-door-open text-warning me-2"></i> Cabin: <?php echo htmlspecialchars($faculty['cabin_no'] ?? 'N/A'); ?></div>
            </div>
            <a href="profile_settings.php" class="btn btn-outline-primary btn-sm mt-3 w-100"><i class="fas fa-edit me-1"></i> Edit Profile Details</a>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white border-0 pt-4 px-4 pb-2">
                <h5 class="fw-bold mb-0 text-dark"><i class="fas fa-id-card text-primary me-2"></i> Academic & Professional Credentials</h5>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="text-muted small">Department</label>
                        <div class="fw-semibold"><?php echo htmlspecialchars($faculty['department'] ?? 'Computer Engineering'); ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted small">Qualification</label>
                        <div class="fw-semibold"><?php echo htmlspecialchars($faculty['qualification'] ?? 'M.Tech / Ph.D'); ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted small">Specialization</label>
                        <div class="fw-semibold"><?php echo htmlspecialchars($faculty['specialization'] ?? 'Computer Science & Engineering'); ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted small">Account Status</label>
                        <div><span class="badge bg-success"><?php echo htmlspecialchars($faculty['account_status'] ?? 'Active'); ?></span></div>
                    </div>
                </div>

                <hr class="my-4">

                <h6 class="fw-bold text-dark mb-3">Currently Assigned Subjects & Batches</h6>
                <?php
                $sub_stmt = mysqli_prepare($db, "SELECT fs.*, s.subject_name, s.subject_code, s.credits FROM faculty_subjects fs JOIN subjects s ON s.id=fs.subject_id WHERE fs.faculty_id=? ORDER BY fs.semester, s.subject_name");
                mysqli_stmt_bind_param($sub_stmt, 'i', $fid);
                mysqli_stmt_execute($sub_stmt);
                $sub_res = mysqli_stmt_get_result($sub_stmt);
                ?>
                <div class="table-responsive">
                    <table class="table table-bordered align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Subject Code</th>
                                <th>Subject Name</th>
                                <th>Semester</th>
                                <th>Division</th>
                                <th>Credits</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($sub_res) === 0): ?>
                                <tr><td colspan="5" class="text-center text-muted">No subject assignments on record.</td></tr>
                            <?php else: while ($sb = mysqli_fetch_assoc($sub_res)): ?>
                                <tr>
                                    <td><span class="badge bg-secondary"><?php echo htmlspecialchars($sb['subject_code']); ?></span></td>
                                    <td class="fw-semibold"><?php echo htmlspecialchars($sb['subject_name']); ?></td>
                                    <td>Semester <?php echo htmlspecialchars($sb['semester']); ?></td>
                                    <td>Division <?php echo htmlspecialchars($sb['division']); ?></td>
                                    <td><?php echo htmlspecialchars($sb['credits']); ?></td>
                                </tr>
                            <?php endwhile; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/faculty_footer.php'; ?>
