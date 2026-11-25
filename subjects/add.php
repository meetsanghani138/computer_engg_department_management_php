<?php
include '../config/db.php';
include '../includes/header.php';

$error = '';

if (isset($_POST['submit'])) {
    $subject_code = trim($_POST['subject_code']);
    $subject_name = trim($_POST['subject_name']);
    $semester = intval($_POST['semester']);
    $credits = intval($_POST['credits']);
    $type = trim($_POST['type']);

    if (empty($subject_code) || empty($subject_name) || empty($semester) || empty($credits) || empty($type)) {
        $error = "Please fill in all required fields.";
    } else {
        // Check duplicate subject code
        $check_stmt = mysqli_prepare($db, "SELECT id FROM subjects WHERE subject_code = ?");
        mysqli_stmt_bind_param($check_stmt, "s", $subject_code);
        mysqli_stmt_execute($check_stmt);
        mysqli_stmt_store_result($check_stmt);

        if (mysqli_stmt_num_rows($check_stmt) > 0) {
            $error = "Subject Code already exists! Please use a unique subject code.";
        } else {
            $insert_stmt = mysqli_prepare($db, "INSERT INTO subjects (subject_code, subject_name, semester, credits, type) VALUES (?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($insert_stmt, "ssiis", $subject_code, $subject_name, $semester, $credits, $type);

            if (mysqli_stmt_execute($insert_stmt)) {
                echo "<script>
                        alert('Subject added successfully!');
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
            <h3 class="page-header-title"><i class="fas fa-plus-circle me-2" style="color: #087F8C;"></i>Add New Subject</h3>
            <p class="page-header-subtitle mb-0">Define course code, credits, and classification for Computer Engineering syllabus</p>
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
            <span style="color: #0B2239;"><i class="fas fa-book-open me-2" style="color: #087F8C;"></i>Subject Details</span>
        </div>
        <div class="card-body p-4">
            <form action="" method="POST">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Subject Code <span class="text-danger">*</span></label>
                        <input type="text" name="subject_code" class="form-control" placeholder="e.g. 01CE0401" required value="<?php echo isset($_POST['subject_code']) ? htmlspecialchars($_POST['subject_code']) : ''; ?>">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Subject Name <span class="text-danger">*</span></label>
                        <input type="text" name="subject_name" class="form-control" placeholder="e.g. Data Structures & Algorithms" required value="<?php echo isset($_POST['subject_name']) ? htmlspecialchars($_POST['subject_name']) : ''; ?>">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Semester <span class="text-danger">*</span></label>
                        <select name="semester" class="form-select" required>
                            <option value="">Select Semester</option>
                            <?php for ($i = 1; $i <= 8; $i++) { ?>
                                <option value="<?php echo $i; ?>" <?php echo (isset($_POST['semester']) && $_POST['semester'] == $i) ? 'selected' : ''; ?>>Semester <?php echo $i; ?></option>
                            <?php } ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Credits <span class="text-danger">*</span></label>
                        <select name="credits" class="form-select" required>
                            <option value="">Select Credits</option>
                            <?php for ($c = 1; $c <= 6; $c++) { ?>
                                <option value="<?php echo $c; ?>" <?php echo (isset($_POST['credits']) && $_POST['credits'] == $c) ? 'selected' : ''; ?>><?php echo $c; ?> Credit<?php echo $c > 1 ? 's' : ''; ?></option>
                            <?php } ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Subject Type <span class="text-danger">*</span></label>
                        <select name="type" class="form-select" required>
                            <option value="">Select Type</option>
                            <option value="Theory" <?php echo (isset($_POST['type']) && $_POST['type'] == 'Theory') ? 'selected' : ''; ?>>Theory</option>
                            <option value="Practical" <?php echo (isset($_POST['type']) && $_POST['type'] == 'Practical') ? 'selected' : ''; ?>>Practical</option>
                        </select>
                    </div>
                </div>

                <div class="mt-4 pt-3 border-top d-flex gap-2">
                    <button type="submit" name="submit" class="btn btn-primary px-4">
                        <i class="fas fa-save me-1"></i> Save Subject
                    </button>
                    <a href="index.php" class="btn btn-secondary px-4">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
