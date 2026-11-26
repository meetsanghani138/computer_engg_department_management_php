<?php
require_once '../config/db.php';
require_once '../includes/security.php';
require_role(['admin']);

$msg = '';
$err = '';

// Handle Delete Allocation
if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    $del_stmt = mysqli_prepare($db, "DELETE FROM faculty_subjects WHERE id=?");
    mysqli_stmt_bind_param($del_stmt, 'i', $del_id);
    if (mysqli_stmt_execute($del_stmt)) {
        $msg = "Faculty subject allocation removed successfully.";
    } else {
        $err = "Error removing allocation: " . mysqli_error($db);
    }
}

// Handle Add/Save Allocation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $f = (int)$_POST['faculty_id'];
    $s = (int)$_POST['subject_id'];
    $sem = (int)$_POST['semester'];
    $d = trim($_POST['division']);

    $check = mysqli_prepare($db, "SELECT id FROM subjects WHERE id=? AND semester=?");
    mysqli_stmt_bind_param($check, 'ii', $s, $sem);
    mysqli_stmt_execute($check);
    if (!mysqli_num_rows(mysqli_stmt_get_result($check))) {
        $err = 'Selected semester does not match the subject’s registered semester.';
    } else {
        $st = mysqli_prepare($db, "INSERT INTO faculty_subjects (faculty_id, subject_id, semester, division) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE id=id");
        mysqli_stmt_bind_param($st, 'iiis', $f, $s, $sem, $d);
        if (mysqli_stmt_execute($st)) {
            $msg = 'Faculty subject allocation saved successfully!';
        } else {
            $err = 'Could not save allocation: ' . mysqli_error($db);
        }
    }
}

$fac = mysqli_query($db, "SELECT id, faculty_code, COALESCE(NULLIF(name,''), CONCAT(first_name, ' ', last_name)) nm FROM faculty ORDER BY nm");
$subs = mysqli_query($db, "SELECT id, subject_code, subject_name, semester FROM subjects ORDER BY semester, subject_name");

// Fetch current allocations
$alloc_q = mysqli_query($db, "SELECT fs.id, fs.semester, fs.division, f.faculty_code, COALESCE(NULLIF(f.name,''), CONCAT(f.first_name, ' ', f.last_name)) faculty_name, s.subject_code, s.subject_name 
    FROM faculty_subjects fs 
    JOIN faculty f ON f.id=fs.faculty_id 
    JOIN subjects s ON s.id=fs.subject_id 
    ORDER BY fs.semester ASC, fs.division ASC, f.faculty_code ASC");

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="content-wrapper">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="page-header-title"><i class="fas fa-user-tag me-2" style="color: #087F8C;"></i>Assign Subjects & Classes to Faculty</h3>
            <p class="text-muted mb-0">Allocate semester, division (class), and subject to faculty members for materials & assignment management.</p>
        </div>
    </div>

    <?php if ($msg): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i><?= h($msg) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($err): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i><?= h($err) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Allocation Form Card -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white border-0 pt-4 px-4 pb-2">
            <h5 class="fw-bold mb-0 text-dark"><i class="fas fa-plus-circle text-primary me-2"></i> New Faculty-Subject Allocation</h5>
        </div>
        <div class="card-body p-4">
            <form method="post" class="row g-3">
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Faculty Member *</label>
                    <select name="faculty_id" class="form-select" required>
                        <option value="">-- Choose Faculty --</option>
                        <?php while ($f = mysqli_fetch_assoc($fac)): ?>
                            <option value="<?= $f['id'] ?>"><?= h($f['nm'] . ' (' . $f['faculty_code'] . ')') ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold">Subject *</label>
                    <select name="subject_id" id="subjectSelect" class="form-select" required onchange="
                        const opt = this.options[this.selectedIndex];
                        if (opt && opt.dataset.sem) {
                            document.getElementById('semSelect').value = opt.dataset.sem;
                        }
                    ">
                        <option value="">-- Choose Subject --</option>
                        <?php while ($s = mysqli_fetch_assoc($subs)): ?>
                            <option value="<?= $s['id'] ?>" data-sem="<?= $s['semester'] ?>">
                                <?= h($s['subject_code'] . ' - ' . $s['subject_name'] . ' (Sem ' . $s['semester'] . ')') ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label fw-semibold">Semester *</label>
                    <select name="semester" id="semSelect" class="form-select" required>
                        <?php for ($i = 1; $i <= 8; $i++): ?>
                            <option value="<?= $i ?>">Semester <?= $i ?></option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label fw-semibold">Division (Class) *</label>
                    <select name="division" class="form-select" required>
                        <option value="A">Division A</option>
                        <option value="B">Division B</option>
                        <option value="C">Division C</option>
                    </select>
                </div>

                <div class="col-12 mt-3 text-end">
                    <button type="submit" class="btn btn-primary px-4 fw-semibold">
                        <i class="fas fa-save me-1"></i> Save Allocation
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Active Allocations List Card -->
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-header bg-white border-0 pt-4 px-4 pb-2 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0 text-dark"><i class="fas fa-list text-primary me-2"></i> Current Allocated Subjects & Classes</h5>
            <span class="badge bg-primary px-3 py-2"><?= mysqli_num_rows($alloc_q) ?> Allocations</span>
        </div>
        <div class="card-body p-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Faculty Name & Code</th>
                            <th>Subject</th>
                            <th>Semester</th>
                            <th>Class (Division)</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($alloc_q) === 0): ?>
                            <tr><td colspan="5" class="text-center py-4 text-muted">No faculty subject allocations found. Use the form above to assign subjects.</td></tr>
                        <?php else: while ($row = mysqli_fetch_assoc($alloc_q)): ?>
                            <tr>
                                <td>
                                    <strong><?= h($row['faculty_name']) ?></strong><br>
                                    <small class="text-muted">Code: <?= h($row['faculty_code']) ?></small>
                                </td>
                                <td>
                                    <strong><?= h($row['subject_code']) ?></strong> - <?= h($row['subject_name']) ?>
                                </td>
                                <td><span class="badge bg-info text-dark">Semester <?= $row['semester'] ?></span></td>
                                <td><span class="badge bg-secondary">Division <?= h($row['division']) ?></span></td>
                                <td class="text-end">
                                    <a href="?delete=<?= $row['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Remove this subject allocation from the faculty?');">
                                        <i class="fas fa-trash-alt me-1"></i> Remove
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
