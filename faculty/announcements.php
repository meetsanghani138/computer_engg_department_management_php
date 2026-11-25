<?php
$page_title = 'Announcements';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/security.php';
require_role(['faculty', 'admin', 'student']);

$fid = (int)($_SESSION['faculty_id'] ?? 0);
$role = $_SESSION['user_role'] ?? 'student';
$msg = '';
$err = '';

// Handle Post Announcement (faculty & admin)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['post_announcement']) && in_array($role, ['faculty','admin'])) {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $target_role = trim($_POST['target_role'] ?? 'all');
    $target_sem = trim($_POST['target_semester'] ?? 'all');
    $target_div = trim($_POST['target_division'] ?? 'all');
    $is_pinned = isset($_POST['is_pinned']) ? 1 : 0;

    if (empty($title) || empty($content)) {
        $err = "Title and announcement content are required.";
    } else {
        $ins = mysqli_prepare($db, "INSERT INTO announcements (title, content, posted_by, poster_role, target_role, target_semester, target_division, is_pinned) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($ins, 'ssissssi', $title, $content, $fid, $role, $target_role, $target_sem, $target_div, $is_pinned);
        if (mysqli_stmt_execute($ins)) {
            $msg = "Announcement posted successfully!";
        } else {
            $err = "Error posting announcement: " . mysqli_error($db);
        }
    }
}

// Fetch announcements
$ann_res = mysqli_query($db, "SELECT * FROM announcements ORDER BY is_pinned DESC, created_at DESC");

if ($role === 'faculty') {
    require_once __DIR__ . '/faculty_header.php';
} else {
    require_once __DIR__ . '/../includes/header.php';
    require_once __DIR__ . '/../includes/sidebar.php';
}
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-bullhorn text-primary me-2"></i> Department Announcements</h4>
        <p class="text-muted small mb-0">Official circulars, academic notices, and department updates.</p>
    </div>
    <?php if ($role === 'faculty' || $role === 'admin'): ?>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#postAnnouncementModal">
            <i class="fas fa-plus me-1"></i> Post Announcement
        </button>
    <?php endif; ?>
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
    <?php if (!$ann_res || mysqli_num_rows($ann_res) === 0): ?>
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-4 p-5 text-center text-muted">
                <i class="fas fa-scroll fs-1 mb-3 text-secondary opacity-50"></i>
                <h5>No Announcements Published</h5>
                <p>New announcements will appear here.</p>
            </div>
        </div>
    <?php else: while ($a = mysqli_fetch_assoc($ann_res)): ?>
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-4 <?php echo $a['is_pinned'] ? 'border-start border-4 border-warning' : ''; ?>">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div>
                            <?php if ($a['is_pinned']): ?>
                                <span class="badge bg-warning text-dark me-2"><i class="fas fa-thumbtack me-1"></i> Pinned</span>
                            <?php endif; ?>
                            <span class="badge bg-secondary"><?php echo strtoupper(htmlspecialchars($a['poster_role'])); ?></span>
                            <?php if ($a['target_semester'] !== 'all'): ?>
                                <span class="badge bg-light text-dark border ms-1">Sem <?php echo htmlspecialchars($a['target_semester']); ?></span>
                            <?php endif; ?>
                        </div>
                        <small class="text-muted"><i class="fas fa-clock me-1"></i> <?php echo date('d M Y, g:i A', strtotime($a['created_at'])); ?></small>
                    </div>
                    <h5 class="fw-bold text-dark mt-2 mb-2"><?php echo htmlspecialchars($a['title']); ?></h5>
                    <p class="text-muted mb-0" style="white-space: pre-line;"><?php echo htmlspecialchars($a['content']); ?></p>
                </div>
            </div>
        </div>
    <?php endwhile; endif; ?>
</div>

<!-- Modal: Post Announcement -->
<div class="modal fade" id="postAnnouncementModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Post New Announcement</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="post">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Target Group</label>
                            <select name="target_role" class="form-select">
                                <option value="all">Everyone (Students & Faculty)</option>
                                <option value="student">Students Only</option>
                                <option value="faculty">Faculty Only</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Target Semester</label>
                            <select name="target_semester" class="form-select">
                                <option value="all">All Semesters</option>
                                <?php for ($s = 1; $s <= 8; $s++): ?>
                                    <option value="<?php echo $s; ?>">Semester <?php echo $s; ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Division</label>
                            <select name="target_division" class="form-select">
                                <option value="all">All Divisions</option>
                                <option value="A">Division A</option>
                                <option value="B">Division B</option>
                                <option value="C">Division C</option>
                            </select>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label small fw-semibold">Announcement Title *</label>
                            <input type="text" name="title" class="form-control" placeholder="E.g., Submission of Final Year Project Documentation" required>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label small fw-semibold">Announcement Details *</label>
                            <textarea name="content" class="form-control" rows="5" placeholder="Detailed content of the announcement..." required></textarea>
                        </div>
                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_pinned" id="pinCheck" value="1">
                                <label class="form-check-label small" for="pinCheck">Pin this announcement to the top</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="post_announcement" class="btn btn-primary px-4">Publish Announcement</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php 
if ($role === 'faculty') {
    require_once __DIR__ . '/faculty_footer.php';
} else {
    require_once __DIR__ . '/../includes/footer.php';
}
?>
