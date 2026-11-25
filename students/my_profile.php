<?php
$page_title = 'My Profile';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/security.php';
require_role(['student']);

$sid = (int)($_SESSION['student_id'] ?? 0);
$st_stmt = mysqli_prepare($db, "SELECT * FROM students WHERE id=? LIMIT 1");
mysqli_stmt_bind_param($st_stmt, 'i', $sid);
mysqli_stmt_execute($st_stmt);
$st = mysqli_fetch_assoc(mysqli_stmt_get_result($st_stmt)) ?: [];
$full_name = trim(($st['first_name'] ?? '') . ' ' . ($st['last_name'] ?? ''));
if ($full_name === '') $full_name = $st['name'] ?? ($_SESSION['student_name'] ?? 'Student');

require_once __DIR__ . '/student_header.php';
?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4 text-center p-4">
            <div class="rounded-circle text-white d-inline-flex align-items-center justify-content-center fw-bold mx-auto mb-3" style="width:90px;height:90px;background:var(--stu-primary);font-size:36px;">
                <?php echo strtoupper(substr($full_name, 0, 1)); ?>
            </div>
            <h4 class="fw-bold mb-1"><?php echo htmlspecialchars($full_name); ?></h4>
            <div class="text-muted mb-2">Computer Engineering Department</div>
            <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-2 rounded-pill mx-auto mb-3">Roll No: <?php echo htmlspecialchars($st['enrollment_no'] ?? 'N/A'); ?></span>
            
            <div class="border-top pt-3 text-start small">
                <div class="mb-2"><i class="fas fa-envelope text-primary me-2"></i> <?php echo htmlspecialchars($st['email'] ?? 'N/A'); ?></div>
                <div class="mb-2"><i class="fas fa-phone text-success me-2"></i> <?php echo htmlspecialchars($st['phone'] ?? 'N/A'); ?></div>
                <div class="mb-2"><i class="fas fa-calendar-alt text-warning me-2"></i> DOB: <?php echo htmlspecialchars($st['dob'] ? date('d M Y', strtotime($st['dob'])) : 'N/A'); ?></div>
                <div><i class="fas fa-map-marker-alt text-danger me-2"></i> <?php echo htmlspecialchars($st['address'] ?? 'Marwadi University Campus, Rajkot'); ?></div>
            </div>

            <a href="<?php echo $base_url; ?>/students/edit_profile.php" class="btn btn-outline-primary btn-sm mt-3 w-100">
                <i class="fas fa-user-edit me-1"></i> Edit Profile Details
            </a>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white border-0 pt-4 px-4 pb-2">
                <h5 class="fw-bold mb-0 text-dark"><i class="fas fa-graduation-cap text-primary me-2"></i> Academic Records & Status</h5>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="text-muted small">Current Semester</label>
                        <div class="fw-semibold">Semester <?php echo htmlspecialchars($st['semester'] ?? '1'); ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted small">Division / Section</label>
                        <div class="fw-semibold">Division <?php echo htmlspecialchars($st['division'] ?? 'A'); ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted small">Academic Batch</label>
                        <div class="fw-semibold"><?php echo htmlspecialchars($st['batch'] ?? '2024 - 2028'); ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted small">Current Cumulative GPA (CGPA)</label>
                        <div class="fw-bold text-primary fs-5"><?php echo htmlspecialchars($st['cgpa'] !== null ? $st['cgpa'] : 'N/A'); ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted small">10th Grade Percentage</label>
                        <div class="fw-semibold"><?php echo htmlspecialchars($st['tenth_percentage'] !== null ? $st['tenth_percentage'] . '%' : 'N/A'); ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted small">12th Grade / Diploma Percentage</label>
                        <div class="fw-semibold"><?php echo htmlspecialchars($st['twelfth_percentage'] !== null ? $st['twelfth_percentage'] . '%' : 'N/A'); ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted small">Active Backlogs</label>
                        <div>
                            <?php if ((int)($st['backlogs_count'] ?? 0) === 0): ?>
                                <span class="badge bg-success">0 Backlogs (Clear)</span>
                            <?php else: ?>
                                <span class="badge bg-danger"><?php echo (int)$st['backlogs_count']; ?> Backlogs</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted small">Account Status</label>
                        <div><span class="badge bg-success"><?php echo htmlspecialchars($st['account_status'] ?? 'Active'); ?></span></div>
                    </div>
                </div>

                <hr class="my-4">

                <h6 class="fw-bold text-dark mb-3">Enrolled Semester Subjects</h6>
                <?php
                $sub_stmt = mysqli_prepare($db, "SELECT * FROM subjects WHERE semester=? ORDER BY subject_name");
                mysqli_stmt_bind_param($sub_stmt, 'i', $st['semester']);
                mysqli_stmt_execute($sub_stmt);
                $subs = mysqli_stmt_get_result($sub_stmt);
                ?>
                <div class="table-responsive">
                    <table class="table table-bordered align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Code</th>
                                <th>Course Title</th>
                                <th>Type</th>
                                <th>Credits</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($subs) === 0): ?>
                                <tr><td colspan="4" class="text-center text-muted">No courses listed for this semester.</td></tr>
                            <?php else: while ($sb = mysqli_fetch_assoc($subs)): ?>
                                <tr>
                                    <td><span class="badge bg-secondary"><?php echo htmlspecialchars($sb['subject_code']); ?></span></td>
                                    <td class="fw-semibold"><?php echo htmlspecialchars($sb['subject_name']); ?></td>
                                    <td><?php echo htmlspecialchars($sb['type'] ?? 'Theory'); ?></td>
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
<?php require_once __DIR__ . '/student_footer.php'; ?>
