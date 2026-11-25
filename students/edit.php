<?php
include '../config/db.php';
include '../includes/header.php';

$error = '';

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: index.php');
    exit;
}

$id = intval($_GET['id']);

// Fetch student with possible user join
$has_users = mysqli_query($db, "SHOW TABLES LIKE 'users'");
$user_join = "";
$user_sel = "";
if ($has_users && mysqli_num_rows($has_users) > 0) {
    $check_uid = mysqli_query($db, "SHOW COLUMNS FROM students LIKE 'user_id'");
    if ($check_uid && mysqli_num_rows($check_uid) > 0) {
        $user_join = " LEFT JOIN users u ON s.user_id = u.id ";
        $user_sel = ", u.full_name AS u_full_name, u.email AS u_email ";
    }
}

$stmt = mysqli_prepare($db, "SELECT s.* $user_sel FROM students s $user_join WHERE s.id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$student = mysqli_fetch_assoc($result);

if (!$student) {
    echo "<script>alert('Student record not found!'); window.location.href = 'index.php';</script>";
    exit;
}

// Safely extract names
$first_name_val = !empty($student['first_name']) ? $student['first_name'] : '';
$last_name_val = !empty($student['last_name']) ? $student['last_name'] : '';

if (empty($first_name_val) && empty($last_name_val)) {
    $raw_name = !empty($student['name']) ? $student['name'] : (!empty($student['u_full_name']) ? $student['u_full_name'] : '');
    if (!empty($raw_name)) {
        $parts = explode(' ', trim($raw_name), 2);
        $first_name_val = $parts[0] ?? '';
        $last_name_val = $parts[1] ?? '';
    }
}

$email_val = !empty($student['email']) ? $student['email'] : (!empty($student['u_email']) ? $student['u_email'] : '');
if (empty($email_val)) {
    $email_val = strtolower($student['enrollment_no']) . '@marwadiuniversity.ac.in';
}

$phone_val = $student['phone'] ?? ($student['contact'] ?? ($student['mobile'] ?? ''));
$gender_val = !empty($student['gender']) ? $student['gender'] : 'Male';
$dob_val = !empty($student['dob']) ? $student['dob'] : '';
$address_val = !empty($student['address']) ? $student['address'] : '';
$semester_val = !empty($student['semester']) ? $student['semester'] : 5;
$division_val = !empty($student['division']) ? $student['division'] : 'A';

if (isset($_POST['submit'])) {
    $enrollment_no = trim($_POST['enrollment_no']);
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $semester = intval($_POST['semester']);
    $division = trim($_POST['division']);
    $gender = trim($_POST['gender']);
    $dob = !empty($_POST['dob']) ? trim($_POST['dob']) : null;
    $address = trim($_POST['address']);
    $full_name = trim($first_name . ' ' . $last_name);

    // Check duplicate enrollment on other students
    $stmt = mysqli_prepare($db, "SELECT id FROM students WHERE enrollment_no = ? AND id != ?");
    mysqli_stmt_bind_param($stmt, "si", $enrollment_no, $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) > 0) {
        $error = "Enrollment Number already in use by another student!";
    } else {
        // Inspect available columns
        $cols = [];
        $c_res = mysqli_query($db, "SHOW COLUMNS FROM students");
        while ($c = mysqli_fetch_assoc($c_res)) { $cols[] = $c['Field']; }

        $updates = ["`enrollment_no` = ?"];
        $vals = [$enrollment_no];
        $types = "s";

        if (in_array('name', $cols)) { $updates[] = "`name` = ?"; $vals[] = $full_name; $types .= "s"; }
        if (in_array('first_name', $cols)) { $updates[] = "`first_name` = ?"; $vals[] = $first_name; $types .= "s"; }
        if (in_array('last_name', $cols)) { $updates[] = "`last_name` = ?"; $vals[] = $last_name; $types .= "s"; }
        if (in_array('email', $cols)) { $updates[] = "`email` = ?"; $vals[] = $email; $types .= "s"; }
        if (in_array('phone', $cols)) { $updates[] = "`phone` = ?"; $vals[] = $phone; $types .= "s"; }
        if (in_array('semester', $cols)) { $updates[] = "`semester` = ?"; $vals[] = $semester; $types .= "i"; }
        if (in_array('division', $cols)) { $updates[] = "`division` = ?"; $vals[] = $division; $types .= "s"; }
        if (in_array('gender', $cols)) { $updates[] = "`gender` = ?"; $vals[] = $gender; $types .= "s"; }
        if (in_array('dob', $cols)) { $updates[] = "`dob` = ?"; $vals[] = $dob; $types .= "s"; }
        if (in_array('address', $cols)) { $updates[] = "`address` = ?"; $vals[] = $address; $types .= "s"; }

        $vals[] = $id;
        $types .= "i";

        $sql = "UPDATE students SET " . implode(", ", $updates) . " WHERE id = ?";
        $stmt = mysqli_prepare($db, $sql);
        mysqli_stmt_bind_param($stmt, $types, ...$vals);

        if (mysqli_stmt_execute($stmt)) {
            // Also update users table if user_id linked
            if (!empty($student['user_id'])) {
                $u_id = intval($student['user_id']);
                $u_cols = [];
                $u_c_res = mysqli_query($db, "SHOW COLUMNS FROM users");
                while ($c = mysqli_fetch_assoc($u_c_res)) { $u_cols[] = $c['Field']; }
                $name_col = in_array('full_name', $u_cols) ? 'full_name' : 'name';
                $u_upd = mysqli_prepare($db, "UPDATE users SET `$name_col` = ?, email = ? WHERE id = ?");
                if ($u_upd) {
                    mysqli_stmt_bind_param($u_upd, "ssi", $full_name, $email, $u_id);
                    mysqli_stmt_execute($u_upd);
                }
            }

            echo "<script>
                    alert('Student updated successfully!');
                    window.location.href = 'index.php';
                  </script>";
            exit;
        } else {
            $error = "Error updating student: " . mysqli_error($db);
        }
    }
}
?>

<?php include '../includes/sidebar.php'; ?>

<div class="content-wrapper">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h3 class="page-header-title"><i class="fas fa-user-edit me-2" style="color: #087F8C;"></i>Edit Student Profile</h3>
            <p class="page-header-subtitle mb-0">Update information for <?php echo htmlspecialchars($first_name_val . ' ' . $last_name_val); ?> (<?php echo htmlspecialchars($student['enrollment_no']); ?>)</p>
        </div>
        <div class="mt-3 mt-md-0">
            <a href="index.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-1"></i> Back to Student Directory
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
            <span style="color: #0B2239;"><i class="fas fa-id-card me-2" style="color: #087F8C;"></i>Update Student Record</span>
        </div>
        <div class="card-body p-4">
            <form action="" method="POST">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="enrollment_no" class="form-label">Enrollment Number <span class="text-danger">*</span></label>
                        <input type="text" name="enrollment_no" id="enrollment_no" class="form-control" required value="<?php echo htmlspecialchars($student['enrollment_no']); ?>">
                    </div>

                    <div class="col-md-4">
                        <label for="first_name" class="form-label">First Name <span class="text-danger">*</span></label>
                        <input type="text" name="first_name" id="first_name" class="form-control" placeholder="Enter first name" required value="<?php echo htmlspecialchars($first_name_val); ?>">
                    </div>

                    <div class="col-md-4">
                        <label for="last_name" class="form-label">Last Name <span class="text-danger">*</span></label>
                        <input type="text" name="last_name" id="last_name" class="form-control" placeholder="Enter last name" required value="<?php echo htmlspecialchars($last_name_val); ?>">
                    </div>

                    <div class="col-md-6">
                        <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                        <input type="email" name="email" id="email" class="form-control" required value="<?php echo htmlspecialchars($email_val); ?>">
                    </div>

                    <div class="col-md-6">
                        <label for="phone" class="form-label">Phone Number</label>
                        <input type="tel" name="phone" id="phone" class="form-control" value="<?php echo htmlspecialchars($phone_val); ?>">
                    </div>

                    <div class="col-md-3">
                        <label for="semester" class="form-label">Academic Semester <span class="text-danger">*</span></label>
                        <select name="semester" id="semester" class="form-select" required>
                            <?php for ($i = 1; $i <= 8; $i++) { ?>
                                <option value="<?php echo $i; ?>" <?php echo ($semester_val == $i) ? 'selected' : ''; ?>>Semester <?php echo $i; ?></option>
                            <?php } ?>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label for="division" class="form-label">Class Division <span class="text-danger">*</span></label>
                        <select name="division" id="division" class="form-select" required>
                            <option value="A" <?php echo ($division_val == 'A') ? 'selected' : ''; ?>>Division A</option>
                            <option value="B" <?php echo ($division_val == 'B') ? 'selected' : ''; ?>>Division B</option>
                            <option value="C" <?php echo ($division_val == 'C') ? 'selected' : ''; ?>>Division C</option>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Gender <span class="text-danger">*</span></label>
                        <div class="d-flex gap-3 pt-2">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="gender" id="male" value="Male" <?php echo ($gender_val == 'Male') ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="male">Male</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="gender" id="female" value="Female" <?php echo ($gender_val == 'Female') ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="female">Female</label>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label for="dob" class="form-label">Date of Birth</label>
                        <input type="date" name="dob" id="dob" class="form-control" value="<?php echo htmlspecialchars($dob_val); ?>">
                    </div>

                    <div class="col-12">
                        <label for="address" class="form-label">Permanent Address</label>
                        <textarea name="address" id="address" class="form-control" rows="3"><?php echo htmlspecialchars($address_val); ?></textarea>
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
