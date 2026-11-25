<?php
$page_title = 'PPT & Notes';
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

// Handle upload PPT or handwritten notes
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_ppt_notes'])) {
    $sub_id = (int)$_POST['subject_id'];
    $sem = (int)$_POST['semester'];
    $div = trim($_POST['division']);
    $unit = (int)($_POST['unit_number'] ?? 1);
    $category = trim($_POST['category'] ?? 'Presentation (PPT)');
    $title = trim($_POST['title']);
    $desc = trim($_POST['description']);
    $file_path = null;

    if (!empty($_FILES['file']['name'])) {
        $up_dir = __DIR__ . '/../uploads/ppt_notes';
        if (!is_dir($up_dir)) mkdir($up_dir, 0777, true);
        $ext = pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION);
        $fn = 'ppt_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
        if (move_uploaded_file($_FILES['file']['tmp_name'], $up_dir . '/' . $fn)) {
            $file_path = 'uploads/ppt_notes/' . $fn;
        }
    }

    if (empty($title)) {
        $err = "Title is required.";
    } elseif (!$file_path) {
        $err = "Please select a PowerPoint (.ppt/.pptx) or PDF notes file.";
    } else {
        $ins = mysqli_prepare($db, "INSERT INTO e_contents (faculty_id, subject_id, semester, division, unit_number, category, title, description, file_path, file_type, visibility_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Published')");
        $ftype = pathinfo($file_path, PATHINFO_EXTENSION);
        mysqli_stmt_bind_param($ins, 'iiiissssss', $fid, $sub_id, $sem, $div, $unit, $category, $title, $desc, $file_path, $ftype);
        if (mysqli_stmt_execute($ins)) {
            $msg = "Slide deck / Notes uploaded successfully!";
        } else {
            $err = "Database error: " . mysqli_error($db);
        }
    }
}

// Fetch PPT & Lecture notes
$ppt_q = mysqli_prepare($db, "SELECT e.*, s.subject_name, s.subject_code 
    FROM e_contents e 
    JOIN subjects s ON s.id=e.subject_id 
    WHERE e.faculty_id=? AND e.category IN ('Presentation (PPT)', 'Lecture Slides', 'Handwritten Notes', 'Lecture Notes')
    ORDER BY e.uploaded_at DESC");
mysqli_stmt_bind_param($ppt_q, 'i', $fid);
mysqli_stmt_execute($ppt_q);
$ppt_notes = mysqli_stmt_get_result($ppt_q);

require_once __DIR__ . '/faculty_header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-file-powerpoint text-warning me-2"></i> PowerPoint Presentations & Notes</h4>
        <p class="text-muted small mb-0">Upload and organize lecture slide decks, presentation outlines, and handwritten notes.</p>
    </div>
    <button class="btn btn-warning text-dark fw-semibold btn-sm" data-bs-toggle="modal" data-bs-target="#uploadPptModal">
        <i class="fas fa-plus me-1"></i> Upload PPT / Notes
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

<div class="row g-4">
    <?php if (mysqli_num_rows($ppt_notes) === 0): ?>
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-4 p-5 text-center text-muted">
                <i class="fas fa-file-powerpoint fs-1 mb-3 text-warning opacity-50"></i>
                <h5>No Presentations or Notes Uploaded</h5>
                <p>Click "Upload PPT / Notes" to upload lecture slide decks for your students.</p>
            </div>
        </div>
    <?php else: while ($p = mysqli_fetch_assoc($ppt_notes)): 
        $is_ppt = in_array(strtolower($p['file_type'] ?? ''), ['ppt', 'pptx']);
    ?>
        <div class="col-md-6 col-xl-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div class="rounded-3 p-2 <?php echo $is_ppt ? 'bg-warning bg-opacity-10 text-warning' : 'bg-danger bg-opacity-10 text-danger'; ?>">
                            <i class="<?php echo $is_ppt ? 'fas fa-file-powerpoint' : 'fas fa-file-pdf'; ?> fs-4"></i>
                        </div>
                        <span class="badge bg-secondary"><?php echo htmlspecialchars($p['subject_code']); ?> (Sem <?php echo htmlspecialchars($p['semester']); ?>)</span>
                    </div>
                    <h5 class="fw-bold text-dark mb-1"><?php echo htmlspecialchars($p['title']); ?></h5>
                    <small class="text-muted mb-2">Unit <?php echo htmlspecialchars($p['unit_number']); ?> &bull; <?php echo htmlspecialchars($p['category']); ?></small>
                    <p class="text-muted small flex-grow-1"><?php echo htmlspecialchars($p['description'] ?? 'No extra description provided.'); ?></p>
                    <div class="d-flex justify-content-between align-items-center pt-3 border-top mt-auto">
                        <small class="text-muted"><?php echo date('d M Y', strtotime($p['uploaded_at'])); ?></small>
                        <?php if (!empty($p['file_path'])): ?>
                            <a href="<?php echo $base_url . '/' . htmlspecialchars($p['file_path']); ?>" download class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-download me-1"></i> Download Deck
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endwhile; endif; ?>
</div>

<!-- Upload PPT Modal -->
<div class="modal fade" id="uploadPptModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Upload Slide Deck / Notes</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="post" enctype="multipart/form-data">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Subject & Class *</label>
                        <select name="subject_selection" class="form-select" required onchange="
                            const opt = this.options[this.selectedIndex];
                            document.getElementById('ppt_sub').value = opt.dataset.sub;
                            document.getElementById('ppt_sem').value = opt.dataset.sem;
                            document.getElementById('ppt_div').value = opt.dataset.div;
                        ">
                            <option value="">-- Choose Subject & Class --</option>
                            <?php foreach ($assigned as $as): ?>
                                <option value="<?php echo $as['subject_id']; ?>" data-sub="<?php echo $as['subject_id']; ?>" data-sem="<?php echo $as['semester']; ?>" data-div="<?php echo $as['division']; ?>">
                                    <?php echo htmlspecialchars($as['subject_code']); ?> - <?php echo htmlspecialchars($as['subject_name']); ?> (Sem <?php echo $as['semester']; ?> - <?php echo $as['division']; ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <input type="hidden" name="subject_id" id="ppt_sub">
                        <input type="hidden" name="semester" id="ppt_sem">
                        <input type="hidden" name="division" id="ppt_div">
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-7">
                            <label class="form-label small fw-semibold">Material Type</label>
                            <select name="category" class="form-select">
                                <option value="Presentation (PPT)">Presentation (PPT/PPTX)</option>
                                <option value="Handwritten Notes">Handwritten Notes (PDF)</option>
                                <option value="Lecture Slides">Lecture Slides</option>
                            </select>
                        </div>
                        <div class="col-5">
                            <label class="form-label small fw-semibold">Unit Number</label>
                            <input type="number" name="unit_number" class="form-control" value="1" min="1" max="10">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Title *</label>
                        <input type="text" name="title" class="form-control" placeholder="E.g., Unit 3: Deadlocks, Avoidance & Banker's Algorithm" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Presentation File (PPT, PPTX, PDF) *</label>
                        <input type="file" name="file" class="form-control" accept=".ppt,.pptx,.pdf" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Description</label>
                        <textarea name="description" class="form-control" rows="2" placeholder="Lecture overview, slide topics..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="upload_ppt_notes" class="btn btn-warning text-dark fw-semibold px-4">Upload Slides</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/faculty_footer.php'; ?>
