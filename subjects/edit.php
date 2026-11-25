<?php
include '../config/db.php';
include '../includes/header.php';

$error = '';

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: index.php');
    exit;
}

$id = intval($_GET['id']);

// Fetch existing record
$stmt = mysqli_prepare($db, "SELECT * FROM subjects WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($result);

if (!$row) {
    echo "<script>alert('Subject not found!'); window.location.href='index.php';</script>";
    exit;
}

if (isset($_POST['submit'])) {
    $subject_code = trim($_POST['subject_code']);
    $subject_name = trim($_POST['subject_name']);
    $semester = intval($_POST['semester']);
    $credits = intval($_POST['credits']);
    $type = trim($_POST['type']);

    if (empty($subject_code) || empty($subject_name) || empty($semester) || empty($credits) || empty($type)) {
        $error = "Please fill in all required fields.";
    } else {
        // Check duplicate subject code excluding current record
        $check_stmt = mysqli_prepare($db, "SELECT id FROM subjects WHERE subject_code = ? AND id != ?");
        mysqli_stmt_bind_param($check_stmt, "si", $subject_code, $id);
        mysqli_stmt_execute($check_stmt);
        mysqli_stmt_store_result($check_stmt);

        if (mysqli_stmt_num_rows($check_stmt) > 0) {
            $error = "Subject Code already in use by another subject!";
        } else {
            $update_stmt = mysqli_prepare($db, "UPDATE subjects SET subject_code=?, subject_name=?, semester=?, credits=?, type=? WHERE id=?");
            mysqli_stmt_bind_param($update_stmt, "ssiisi", $subject_code, $subject_name, $semester, $credits, $type, $id);

            if (mysqli_stmt_execute($update_stmt)) {
                echo "<script>
                        alert('Subject updated successfully!');
                        window.location.href = 'index.php';
                      </script>";
                exit;
            } else {
                $error = "Database Error: " . mysqli_error($db);
            }
        }
    }
}
?>

<?php include '../includes/sidebar.php'; ?>

<div class="content-wrapper">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h3 class="page-header-title"><i class="fas fa-edit me-2" style="color: #087F8C;"></i>Edit Course Subject</h3>
            <p class="page-header-subtitle mb-0">Modify subject details for <?php echo htmlspecialchars($row['subject_code']); ?></p>
        </div>
        <div class="mt-3 mt-md-0">
            <a href="index.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-1"></i> Back to Subjects
            </a>
        </div>
    </div>

    <?php if (!empty($error)) { ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php } ?>

    <div class="card">
        <div class="card-header">
            <span style="color: #0B2239;"><i class="fas fa-book-open me-2" style="color: #087F8C;"></i>Update Subject: <?php echo htmlspecialchars($row['subject_code']); ?></span>
        </div>
        <div class="card-body p-4">
            <form action="" method="POST">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Subject Code <span class="text-danger">*</span></label>
                        <input type="text" name="subject_code" class="form-control" required value="<?php echo htmlspecialchars($row['subject_code']); ?>">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Subject Name <span class="text-danger">*</span></label>
                        <input type="text" name="subject_name" class="form-control" required value="<?php echo htmlspecialchars($row['subject_name']); ?>">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Semester <span class="text-danger">*</span></label>
                        <select name="semester" class="form-select" required>
                            <?php for ($i = 1; $i <= 8; $i++) { ?>
                                <option value="<?php echo $i; ?>" <?php echo ($row['semester'] == $i) ? 'selected' : ''; ?>>Semester <?php echo $i; ?></option>
                            <?php } ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Credits <span class="text-danger">*</span></label>
                        <select name="credits" class="form-select" required>
                            <?php for ($c = 1; $c <= 6; $c++) { ?>
                                <option value="<?php echo $c; ?>" <?php echo ($row['credits'] == $c) ? 'selected' : ''; ?>><?php echo $c; ?> Credit<?php echo $c > 1 ? 's' : ''; ?></option>
                            <?php } ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Subject Type <span class="text-danger">*</span></label>
                        <select name="type" class="form-select" required>
                            <option value="Theory" <?php echo ($row['type'] == 'Theory') ? 'selected' : ''; ?>>Theory</option>
                            <option value="Practical" <?php echo ($row['type'] == 'Practical') ? 'selected' : ''; ?>>Practical</option>
                        </select>
                    </div>
                </div>

                <div class="mt-4 pt-3 border-top d-flex gap-2">
                    <button type="submit" name="submit" class="btn btn-primary px-4">
                        <i class="fas fa-save me-1"></i> Update Subject
                    </button>
                    <a href="index.php" class="btn btn-secondary px-4">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
