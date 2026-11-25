<?php
include '../config/db.php';
include '../includes/header.php';

$error = '';

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: index.php');
    exit;
}

$id = intval($_GET['id']);

// Fetch current record
$has_users = mysqli_query($db, "SHOW TABLES LIKE 'users'");
$user_join = "";
$user_sel = "";
if ($has_users && mysqli_num_rows($has_users) > 0) {
    $check_uid = mysqli_query($db, "SHOW COLUMNS FROM faculty LIKE 'user_id'");
    if ($check_uid && mysqli_num_rows($check_uid) > 0) {
        $user_join = " LEFT JOIN users u ON f.user_id = u.id ";
        $user_sel = ", u.full_name AS u_full_name, u.email AS u_email ";
    }
}

$stmt = mysqli_prepare($db, "SELECT f.* $user_sel FROM faculty f $user_join WHERE f.id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$faculty = mysqli_fetch_assoc($result);

if (!$faculty) {
    echo "<script>alert('Faculty record not found!'); window.location.href = 'index.php';</script>";
    exit;
}

// Safely extract names
$first_name_val = !empty($faculty['first_name']) ? $faculty['first_name'] : '';
$last_name_val = !empty($faculty['last_name']) ? $faculty['last_name'] : '';

if (empty($first_name_val) && empty($last_name_val)) {
    $raw_name = !empty($faculty['name']) ? $faculty['name'] : (!empty($faculty['u_full_name']) ? str_ireplace('Prof. ', '', $faculty['u_full_name']) : '');
    if (!empty($raw_name)) {
        $parts = explode(' ', trim($raw_name), 2);
        $first_name_val = $parts[0] ?? '';
        $last_name_val = $parts[1] ?? '';
    }
}

$email_val = !empty($faculty['email']) ? $faculty['email'] : (!empty($faculty['u_email']) ? $faculty['u_email'] : '');
if (empty($email_val)) {
    $email_val = 'faculty.' . strtolower($faculty['faculty_code']) . '@marwadiuniversity.ac.in';
}

$phone_val = $faculty['phone'] ?? '';
$designation_val = $faculty['designation'] ?? 'Assistant Professor';
$qualification_val = $faculty['qualification'] ?? 'M.Tech / Ph.D';
$specialization_val = $faculty['specialization'] ?? '';

if (isset($_POST['submit'])) {
    $faculty_code = trim($_POST['faculty_code']);
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $designation = trim($_POST['designation']);
    $qualification = trim($_POST['qualification']);
    $specialization = trim($_POST['specialization']);
    $full_name = trim($first_name . ' ' . $last_name);

    if (empty($faculty_code) || empty($first_name) || empty($last_name) || empty($email) || empty($designation)) {
        $error = "Please fill in all required fields.";
    } else {
        // Check duplicate code on other faculty
        $stmt = mysqli_prepare($db, "SELECT id FROM faculty WHERE faculty_code = ? AND id != ?");
        mysqli_stmt_bind_param($stmt, "si", $faculty_code, $id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($result) > 0) {
            $error = "Faculty Code already in use by another member!";
        } else {
            // Inspect available columns
            $cols = [];
            $c_res = mysqli_query($db, "SHOW COLUMNS FROM faculty");
            while ($c = mysqli_fetch_assoc($c_res)) { $cols[] = $c['Field']; }

            $updates = ["`faculty_code` = ?"];
            $vals = [$faculty_code];
            $types = "s";

            if (in_array('name', $cols)) { $updates[] = "`name` = ?"; $vals[] = $full_name; $types .= "s"; }
            if (in_array('first_name', $cols)) { $updates[] = "`first_name` = ?"; $vals[] = $first_name; $types .= "s"; }
            if (in_array('last_name', $cols)) { $updates[] = "`last_name` = ?"; $vals[] = $last_name; $types .= "s"; }
            if (in_array('email', $cols)) { $updates[] = "`email` = ?"; $vals[] = $email; $types .= "s"; }
            if (in_array('phone', $cols)) { $updates[] = "`phone` = ?"; $vals[] = $phone; $types .= "s"; }
            if (in_array('designation', $cols)) { $updates[] = "`designation` = ?"; $vals[] = $designation; $types .= "s"; }
            if (in_array('qualification', $cols)) { $updates[] = "`qualification` = ?"; $vals[] = $qualification; $types .= "s"; }
            if (in_array('specialization', $cols)) { $updates[] = "`specialization` = ?"; $vals[] = $specialization; $types .= "s"; }

            $vals[] = $id;
            $types .= "i";

            $sql = "UPDATE faculty SET " . implode(", ", $updates) . " WHERE id = ?";
            $stmt = mysqli_prepare($db, $sql);
            mysqli_stmt_bind_param($stmt, $types, ...$vals);

            if (mysqli_stmt_execute($stmt)) {
                // Also update users table if user_id linked
                if (!empty($faculty['user_id'])) {
                    $u_id = intval($faculty['user_id']);
                    $u_cols = [];
                    $u_c_res = mysqli_query($db, "SHOW COLUMNS FROM users");
                    while ($c = mysqli_fetch_assoc($u_c_res)) { $u_cols[] = $c['Field']; }
                    $name_col = in_array('full_name', $u_cols) ? 'full_name' : 'name';
                    $u_upd = mysqli_prepare($db, "UPDATE users SET `$name_col` = ?, email = ? WHERE id = ?");
                    if ($u_upd) {
                        $prof_name = 'Prof. ' . $full_name;
                        mysqli_stmt_bind_param($u_upd, "ssi", $prof_name, $email, $u_id);
                        mysqli_stmt_execute($u_upd);
                    }
                }

                echo "<script>
                        alert('Faculty updated successfully!');
                        window.location.href = 'index.php';
                      </script>";
                exit;
            } else {
                $error = "Error updating faculty: " . mysqli_error($db);
            }
        }
    }
}
?>

<?php include '../includes/sidebar.php'; ?>

<div class="content-wrapper">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h3 class="page-header-title"><i class="fas fa-edit me-2" style="color: #087F8C;"></i>Edit Faculty Profile</h3>
            <p class="page-header-subtitle mb-0">Update information for Prof. <?php echo htmlspecialchars($first_name_val . ' ' . $last_name_val); ?> (<?php echo htmlspecialchars($faculty['faculty_code']); ?>)</p>
        </div>
        <div class="mt-3 mt-md-0">
            <a href="index.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-1"></i> Back to Faculty Directory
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
            <span style="color: #0B2239;"><i class="fas fa-chalkboard-teacher me-2" style="color: #087F8C;"></i>Update Faculty Information</span>
        </div>
        <div class="card-body p-4">
            <form action="" method="POST">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="faculty_code" class="form-label">Faculty Code / ID <span class="text-danger">*</span></label>
                        <input type="text" name="faculty_code" id="faculty_code" class="form-control" required value="<?php echo htmlspecialchars($faculty['faculty_code']); ?>">
                    </div>

                    <div class="col-md-4">
                        <label for="first_name" class="form-label">First Name <span class="text-danger">*</span></label>
                        <input type="text" name="first_name" id="first_name" class="form-control" required value="<?php echo htmlspecialchars($first_name_val); ?>">
                    </div>

                    <div class="col-md-4">
                        <label for="last_name" class="form-label">Last Name <span class="text-danger">*</span></label>
                        <input type="text" name="last_name" id="last_name" class="form-control" required value="<?php echo htmlspecialchars($last_name_val); ?>">
                    </div>

                    <div class="col-md-6">
                        <label for="email" class="form-label">Official University Email <span class="text-danger">*</span></label>
                        <input type="email" name="email" id="email" class="form-control" required value="<?php echo htmlspecialchars($email_val); ?>">
                    </div>

                    <div class="col-md-6">
                        <label for="phone" class="form-label">Phone Number</label>
                        <input type="tel" name="phone" id="phone" class="form-control" value="<?php echo htmlspecialchars($phone_val); ?>">
                    </div>

                    <div class="col-md-4">
                        <label for="designation" class="form-label">Academic Designation <span class="text-danger">*</span></label>
                        <select name="designation" id="designation" class="form-select" required>
                            <option value="Professor" <?php echo ($designation_val == 'Professor') ? 'selected' : ''; ?>>Professor</option>
                            <option value="Associate Professor" <?php echo ($designation_val == 'Associate Professor') ? 'selected' : ''; ?>>Associate Professor</option>
                            <option value="Assistant Professor" <?php echo ($designation_val == 'Assistant Professor') ? 'selected' : ''; ?>>Assistant Professor</option>
                            <option value="Head of Department" <?php echo ($designation_val == 'Head of Department') ? 'selected' : ''; ?>>Head of Department (HoD)</option>
                            <option value="Lecturer" <?php echo ($designation_val == 'Lecturer') ? 'selected' : ''; ?>>Lecturer</option>
                            <option value="Lab Assistant" <?php echo ($designation_val == 'Lab Assistant') ? 'selected' : ''; ?>>Lab Assistant</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label for="qualification" class="form-label">Highest Qualification</label>
                        <input type="text" name="qualification" id="qualification" class="form-control" value="<?php echo htmlspecialchars($qualification_val); ?>">
                    </div>

                    <div class="col-md-4">
                        <label for="specialization" class="form-label">Research / Specialization Area</label>
                        <input type="text" name="specialization" id="specialization" class="form-control" value="<?php echo htmlspecialchars($specialization_val); ?>">
                    </div>
                </div>

                <div class="mt-4 pt-3 border-top d-flex gap-2">
                    <button type="submit" name="submit" class="btn btn-primary px-4">
                        <i class="fas fa-save me-1"></i> Save Changes
                    </button>
                    <a href="index.php" class="btn btn-secondary px-4">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
