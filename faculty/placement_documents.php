<?php
$page_title = 'Placement Documents';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/security.php';
require_role(['faculty', 'admin']);

$fid = (int)($_SESSION['faculty_id'] ?? 0);
$msg = '';
$err = '';

// Handle Upload Document
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_doc'])) {
    $drive_id = (int)$_POST['drive_id'];
    $title = trim($_POST['title']);
    $file_path = null;

    if (!empty($_FILES['doc_file']['name'])) {
        $up_dir = __DIR__ . '/../uploads/placements';
        if (!is_dir($up_dir)) mkdir($up_dir, 0777, true);
        $ext = pathinfo($_FILES['doc_file']['name'], PATHINFO_EXTENSION);
        $fn = 'pdoc_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
        if (move_uploaded_file($_FILES['doc_file']['tmp_name'], $up_dir . '/' . $fn)) {
            $file_path = 'uploads/placements/' . $fn;
        }
    }

    if (empty($title) || !$file_path) {
        $err = "Title and document file are required.";
    } else {
        $ftype = pathinfo($file_path, PATHINFO_EXTENSION);
        $ins = mysqli_prepare($db, "INSERT INTO placement_documents (drive_id, title, file_path, file_type, uploaded_by) VALUES (?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($ins, 'isssi', $drive_id, $title, $file_path, $ftype, $fid);
        if (mysqli_stmt_execute($ins)) {
            $msg = "Placement document uploaded successfully.";
        } else {
            $err = "Database error: " . mysqli_error($db);
        }
    }
}

// Fetch drives
$drives = [];
$dr_res = mysqli_query($db, "SELECT drive_id, company_name, job_role FROM placement_drives ORDER BY drive_date DESC");
while ($dr = mysqli_fetch_assoc($dr_res)) $drives[] = $dr;

// Fetch documents
$docs_q = mysqli_query($db, "SELECT pd.*, d.company_name, d.job_role 
    FROM placement_documents pd 
    JOIN placement_drives d ON d.drive_id=pd.drive_id 
    ORDER BY pd.uploaded_at DESC");

require_once __DIR__ . '/faculty_header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-file-pdf text-primary me-2"></i> Placement Documents & Job Descriptions</h4>
        <p class="text-muted small mb-0">Brochures, company JDs, aptitude syllabus, and official selection lists.</p>
    </div>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#uploadDocModal">
        <i class="fas fa-upload me-1"></i> Upload Document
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
                        <th>Document Title</th>
                        <th>Associated Company</th>
                        <th>Job Role</th>
                        <th>Format</th>
                        <th>Uploaded On</th>
                        <th class="text-end">Download</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$docs_q || mysqli_num_rows($docs_q) === 0): ?>
                        <tr><td colspan="6" class="text-center py-4 text-muted">No placement documents uploaded yet.</td></tr>
                    <?php else: while ($doc = mysqli_fetch_assoc($docs_q)): ?>
                        <tr>
                            <td class="fw-bold text-dark"><?php echo htmlspecialchars($doc['title']); ?></td>
                            <td><?php echo htmlspecialchars($doc['company_name']); ?></td>
                            <td><?php echo htmlspecialchars($doc['job_role']); ?></td>
                            <td><span class="badge bg-secondary"><?php echo strtoupper(htmlspecialchars($doc['file_type'] ?? 'PDF')); ?></span></td>
                            <td class="text-muted small"><?php echo date('d M Y', strtotime($doc['uploaded_at'])); ?></td>
                            <td class="text-end">
                                <a href="<?php echo $base_url . '/' . htmlspecialchars($doc['file_path']); ?>" download class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-download me-1"></i> Download
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Upload Modal -->
<div class="modal fade" id="uploadDocModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Upload Placement Document</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="post" enctype="multipart/form-data">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Company / Placement Drive *</label>
                        <select name="drive_id" class="form-select" required>
                            <?php foreach ($drives as $dr): ?>
                                <option value="<?php echo $dr['drive_id']; ?>"><?php echo htmlspecialchars($dr['company_name']); ?> - <?php echo htmlspecialchars($dr['job_role']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Document Title *</label>
                        <input type="text" name="title" class="form-control" placeholder="E.g., Company Job Description & Test Pattern" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">File (PDF / DOCX) *</label>
                        <input type="file" name="doc_file" class="form-control" accept=".pdf,.doc,.docx,.xls,.xlsx" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="upload_doc" class="btn btn-primary px-4">Upload File</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/faculty_footer.php'; ?>
