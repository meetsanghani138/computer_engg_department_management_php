<?php
include '../config/db.php';
include '../includes/header.php';

$error = '';

if (isset($_POST['submit'])) {
    $company_name = trim($_POST['company_name']);
    $drive_date = trim($_POST['drive_date']);
    $package_lpa = floatval($_POST['package_lpa']);
    $min_cgpa = !empty($_POST['min_cgpa']) ? floatval($_POST['min_cgpa']) : null;
    $eligibility_criteria = trim($_POST['eligibility_criteria']);
    $description = trim($_POST['description']);
    $status = trim($_POST['status']);

    if (empty($company_name) || empty($drive_date) || empty($package_lpa) || empty($status)) {
        $error = "Please fill in all required fields.";
    } else {
        $stmt = mysqli_prepare($db, "INSERT INTO placements (company_name, drive_date, package_lpa, min_cgpa, eligibility_criteria, description, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "ssdssss", $company_name, $drive_date, $package_lpa, $min_cgpa, $eligibility_criteria, $description, $status);

        if (mysqli_stmt_execute($stmt)) {
            echo "<script>
                    alert('Placement drive added successfully!');
                    window.location.href = 'index.php';
                  </script>";
            exit;
        } else {
            $error = "Database Error: " . mysqli_error($db);
        }
    }
}
?>

<?php include '../includes/sidebar.php'; ?>

<div class="content-wrapper">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h3 class="page-header-title"><i class="fas fa-plus-circle me-2" style="color: #087F8C;"></i>Add Placement Drive</h3>
            <p class="page-header-subtitle mb-0">Schedule campus recruitment drives for eligible Computer Engineering students</p>
        </div>
        <div class="mt-3 mt-md-0">
            <a href="index.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-1"></i> Back to Drives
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
            <span style="color: #0B2239;"><i class="fas fa-building me-2" style="color: #087F8C;"></i>Company & Drive Information</span>
        </div>
        <div class="card-body p-4">
            <form action="" method="POST">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Company Name <span class="text-danger">*</span></label>
                        <input type="text" name="company_name" class="form-control" placeholder="e.g. Tata Consultancy Services, Infosys, Amazon" required value="<?php echo isset($_POST['company_name']) ? htmlspecialchars($_POST['company_name']) : ''; ?>">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Drive Date <span class="text-danger">*</span></label>
                        <input type="date" name="drive_date" class="form-control" required value="<?php echo isset($_POST['drive_date']) ? htmlspecialchars($_POST['drive_date']) : ''; ?>">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Package (in LPA) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" name="package_lpa" class="form-control" placeholder="e.g. 7.50" required value="<?php echo isset($_POST['package_lpa']) ? htmlspecialchars($_POST['package_lpa']) : ''; ?>">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Minimum CGPA Cutoff</label>
                        <input type="number" step="0.01" min="0" max="10" name="min_cgpa" class="form-control" placeholder="e.g. 6.50" value="<?php echo isset($_POST['min_cgpa']) ? htmlspecialchars($_POST['min_cgpa']) : ''; ?>">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Drive Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-select" required>
                            <option value="Upcoming" <?php echo (isset($_POST['status']) && $_POST['status'] == 'Upcoming') ? 'selected' : ''; ?>>Upcoming</option>
                            <option value="Ongoing" <?php echo (isset($_POST['status']) && $_POST['status'] == 'Ongoing') ? 'selected' : ''; ?>>Ongoing</option>
                            <option value="Completed" <?php echo (isset($_POST['status']) && $_POST['status'] == 'Completed') ? 'selected' : ''; ?>>Completed</option>
                        </select>
                    </div>

                    <div class="col-md-12">
                        <label class="form-label">Eligibility Criteria</label>
                        <textarea name="eligibility_criteria" class="form-control" rows="3" placeholder="e.g. B.Tech Computer Engineering, 60% or above in 10th, 12th & Graduation, No active backlogs."><?php echo isset($_POST['eligibility_criteria']) ? htmlspecialchars($_POST['eligibility_criteria']) : ''; ?></textarea>
                    </div>

                    <div class="col-md-12">
                        <label class="form-label">Job Description & Interview Rounds</label>
                        <textarea name="description" class="form-control" rows="4" placeholder="Brief about job profile, technical requirements, round details etc."><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                    </div>
                </div>

                <div class="mt-4 pt-3 border-top d-flex gap-2">
                    <button type="submit" name="submit" class="btn btn-primary px-4">
                        <i class="fas fa-save me-1"></i> Save Drive
                    </button>
                    <a href="index.php" class="btn btn-secondary px-4">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
