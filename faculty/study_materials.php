<?php
$page_title = 'Study Materials';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/security.php';
require_role(['faculty', 'admin']);

$fid = (int)($_SESSION['faculty_id'] ?? 0);
$msg = '';
$err = '';

// Assigned subjects
$assigned = [];
$ass_q = mysqli_prepare($db, "SELECT fs.*, s.subject_name, s.subject_code FROM faculty_subjects fs JOIN subjects s ON s.id=fs.subject_id WHERE fs.faculty_id=? ORDER BY fs.semester, s.subject_name");
mysqli_stmt_bind_param($ass_q, 'i', $fid);
mysqli_stmt_execute($ass_q);
$ass_res = mysqli_stmt_get_result($ass_q);
while ($r = mysqli_fetch_assoc($ass_res)) $assigned[] = $r;

// Handle Upload Study Material
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_material'])) {
    $sub_id = (int)$_POST['subject_id'];
    $sem = (int)$_POST['semester'];
    $div = trim($_POST['division']);
    $unit = (int)($_POST['unit_number'] ?? 1);
    $category = trim($_POST['category'] ?? 'Lecture Notes');
    $title = trim($_POST['title']);
    $desc = trim($_POST['description']);
    $video_url = trim($_POST['video_url'] ?? '');
    $file_path = null;

    if (!empty($_FILES['material_file']['name'])) {
        $up_dir = __DIR__ . '/../uploads/materials';
        if (!is_dir($up_dir)) mkdir($up_dir, 0777, true);
        $ext = pathinfo($_FILES['material_file']['name'], PATHINFO_EXTENSION);
        $fn = 'mat_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
        if (move_uploaded_file($_FILES['material_file']['tmp_name'], $up_dir . '/' . $fn)) {
            $file_path = 'uploads/materials/' . $fn;
        }
    }

    if (empty($title)) {
        $err = "Title is required.";
    } else {
        $ins = mysqli_prepare($db, "INSERT INTO e_contents (faculty_id, subject_id, semester, division, unit_number, category, title, description, file_path, file_type, video_url, visibility_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Published')");
        $ftype = pathinfo($file_path ?? '', PATHINFO_EXTENSION);
        mysqli_stmt_bind_param($ins, 'iiiisssssss', $fid, $sub_id, $sem, $div, $unit, $category, $title, $desc, $file_path, $ftype, $video_url);
        if (mysqli_stmt_execute($ins)) {
            $msg = "Study material uploaded successfully!";

            // Notify students
            $notif_title = "New Study Material: " . $title;
            $notif_msg = "New $category uploaded for your subject. Access it under study materials.";
            $n_stmt = mysqli_prepare($db, "INSERT INTO notifications (user_type, semester, division, title, message, notification_type, reference_url, created_by, creator_role) VALUES ('student', ?, ?, ?, ?, 'material', '/CEDMS/auth/learning_subject.php', ?, 'faculty')");
            $s_str = (string)$sem;
            mysqli_stmt_bind_param($n_stmt, 'ssssi', $s_str, $div, $notif_title, $notif_msg, $fid);
            mysqli_stmt_execute($n_stmt);
        } else {
            $err = "Database error uploading material: " . mysqli_error($db);
        }
    }
}

// Fetch all materials uploaded by this faculty
$list_q = mysqli_prepare($db, "SELECT e.*, s.subject_name, s.subject_code 
    FROM e_contents e 
    JOIN subjects s ON s.id=e.subject_id 
    WHERE e.faculty_id=? 
    ORDER BY e.uploaded_at DESC");
mysqli_stmt_bind_param($list_q, 'i', $fid);
mysqli_stmt_execute($list_q);
$materials = mysqli_stmt_get_result($list_q);

require_once __DIR__ . '/faculty_header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-folder-open text-primary me-2"></i> Study Materials Repository</h4>
        <p class="text-muted small mb-0">Publish lecture notes, lab manuals, reference materials, and video lectures.</p>
    </div>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#uploadMaterialModal">
        <i class="fas fa-upload me-1"></i> Upload Material
    </button>
</div>

<?php if ($msg): ?>
    <div class="alert alert-success alert-dismissible fade show rounded-4" role="alert">
        <i class="fas fa-check-circle me-2"></i> <?php echo htmlspecialchars($msg); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
<?php if ($err): ?>
    <div class="alert alert-danger alert-dismissible fade show rounded-4" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i> <?php echo htmlspecialchars($err); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Title & Description</th>
                        <th>Subject / Class</th>
                        <th>Category</th>
                        <th>Unit</th>
                        <th>Uploaded Date</th>
                        <th class="text-end">Download / Link</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($materials) === 0): ?>
                        <tr><td colspan="6" class="text-center py-4 text-muted">No materials uploaded yet. Click "Upload Material" to share resources.</td></tr>
                    <?php else: while ($m = mysqli_fetch_assoc($materials)): ?>
                        <tr>
                            <td>
                                <div class="fw-bold text-dark"><?php echo htmlspecialchars($m['title']); ?></div>
                                <small class="text-muted"><?php echo htmlspecialchars($m['description'] ?? ''); ?></small>
                            </td>
                            <td>
                                <strong><?php echo htmlspecialchars($m['subject_code']); ?></strong><br>
                                <span class="badge bg-light text-dark border">Sem <?php echo htmlspecialchars($m['semester']); ?> (<?php echo htmlspecialchars($m['division']); ?>)</span>
                            </td>
                            <td><span class="badge bg-primary bg-opacity-10 text-primary"><?php echo htmlspecialchars($m['category']); ?></span></td>
                            <td>Unit <?php echo htmlspecialchars($m['unit_number']); ?></td>
                            <td class="text-nowrap small text-muted"><?php echo date('d M Y', strtotime($m['uploaded_at'])); ?></td>
                            <td class="text-end">
                                <?php if (!empty($m['file_path'])): ?>
                                    <a href="<?php echo $base_url . '/' . htmlspecialchars($m['file_path']); ?>" download class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-download me-1"></i> File
                                    </a>
                                <?php endif; ?>
                                <?php if (!empty($m['video_url'])): ?>
                                    <a href="<?php echo htmlspecialchars($m['video_url']); ?>" target="_blank" class="btn btn-sm btn-outline-danger">
                                        <i class="fas fa-video me-1"></i> Video
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Upload Material Modal -->
<div class="modal fade" id="uploadMaterialModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Upload Study Material</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="post" enctype="multipart/form-data">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Subject & Class *</label>
                            <select name="subject_selection" class="form-select" required onchange="
                                const opt = this.options[this.selectedIndex];
                                document.getElementById('mat_sub').value = opt.dataset.sub;
                                document.getElementById('mat_sem').value = opt.dataset.sem;
                                document.getElementById('mat_div').value = opt.dataset.div;
                            ">
                                <option value="">-- Choose Subject & Class --</option>
                                <?php foreach ($assigned as $as): ?>
                                    <option value="<?php echo $as['subject_id']; ?>" data-sub="<?php echo $as['subject_id']; ?>" data-sem="<?php echo $as['semester']; ?>" data-div="<?php echo $as['division']; ?>">
                                        <?php echo htmlspecialchars($as['subject_code']); ?> - <?php echo htmlspecialchars($as['subject_name']); ?> (Sem <?php echo $as['semester']; ?> - <?php echo $as['division']; ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <input type="hidden" name="subject_id" id="mat_sub">
                            <input type="hidden" name="semester" id="mat_sem">
                            <input type="hidden" name="division" id="mat_div">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Category *</label>
                            <select name="category" class="form-select" required>
                                <option value="Lecture Notes">Lecture Notes</option>
                                <option value="Lab Manual">Lab Manual</option>
                                <option value="Reference Book">Reference Book</option>
                                <option value="Syllabus & Course Plan">Syllabus & Course Plan</option>
                                <option value="Tutorial Sheet">Tutorial Sheet</option>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Unit Number</label>
                            <input type="number" name="unit_number" class="form-control" value="1" min="1" max="10">
                        </div>

                        <div class="col-md-12">
                            <label class="form-label small fw-semibold">Material Title *</label>
                            <input type="text" name="title" class="form-control" placeholder="E.g., Complete Unit 2 Notes - Process Synchronization & Semaphores" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Upload Document (PDF / DOCX / ZIP)</label>
                            <input type="file" name="material_file" class="form-control" accept=".pdf,.doc,.docx,.ppt,.pptx,.zip">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Video URL (YouTube / Google Drive)</label>
                            <input type="url" name="video_url" class="form-control" placeholder="https://youtube.com/...">
                        </div>

                        <div class="col-md-12">
                            <label class="form-label small fw-semibold">Brief Description</label>
                            <textarea name="description" class="form-control" rows="2" placeholder="Key topics covered in this material..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="upload_material" class="btn btn-primary px-4">Upload & Share</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/faculty_footer.php'; ?>
