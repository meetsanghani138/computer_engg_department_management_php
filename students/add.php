<?php
include '../config/db.php';
require_once '../includes/security.php';
include '../includes/header.php';

$error = '';

// AUTO-GENERATE STUDENT ENROLLMENT NUMBER
// Pattern: 92420103XXX (Marwadi University CE pattern based on existing data)
$last_query = mysqli_query($db, "SELECT enrollment_no FROM students WHERE enrollment_no REGEXP '^[0-9]+$' ORDER BY CAST(enrollment_no AS UNSIGNED) DESC LIMIT 1");
$auto_enrollment = '92420103001';

if ($last_query && mysqli_num_rows($last_query) > 0) {
    $last_row = mysqli_fetch_assoc($last_query);
    $last_enr = $last_row['enrollment_no'];
    if (is_numeric($last_enr)) {
        $auto_enrollment = strval(bcadd($last_enr, '1'));
    }
}

if (isset($_POST['submit'])) {
    $enrollment_no = trim($_POST['enrollment_no']);
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = make_university_email($db, trim($first_name . ' ' . $last_name), 'marwadiuniversity.ac.in', 'students');
    $phone = trim($_POST['phone']);
    $semester = intval($_POST['semester']);
    $division = trim($_POST['division']);
    $gender = trim($_POST['gender']);
    $dob = !empty($_POST['dob']) ? trim($_POST['dob']) : null;
    $address = trim($_POST['address']);
    $cgpa = ($_POST['cgpa'] ?? '') !== '' ? (float)$_POST['cgpa'] : null;
    $tenth_percentage = ($_POST['tenth_percentage'] ?? '') !== '' ? (float)$_POST['tenth_percentage'] : null;
    $twelfth_percentage = ($_POST['twelfth_percentage'] ?? '') !== '' ? (float)$_POST['twelfth_percentage'] : null;
    $backlogs_count = max(0, (int)($_POST['backlogs_count'] ?? 0));
    $account_status = in_array($_POST['account_status'] ?? 'Active', ['Active','Inactive'], true) ? $_POST['account_status'] : 'Active';
    $default_password = password_hash('123456', PASSWORD_DEFAULT);

    // Check unique enrollment
    $stmt = mysqli_prepare($db, "SELECT id FROM students WHERE enrollment_no = ?");
    mysqli_stmt_bind_param($stmt, "s", $enrollment_no);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) > 0) {
        $error = "Enrollment Number already exists in the system!";
    } else {
        $full_name = trim($first_name . ' ' . $last_name);

        // Dynamically inspect columns in students table
        $columns = [];
        $col_res = mysqli_query($db, "SHOW COLUMNS FROM students");
        while ($col = mysqli_fetch_assoc($col_res)) {
            $columns[] = $col['Field'];
        }

        // Check if students table requires a user_id foreign key (from a users table)
        $user_id_val = null;
        if (in_array('user_id', $columns)) {
            // Check if users table exists
            $has_users = mysqli_query($db, "SHOW TABLES LIKE 'users'");
            if ($has_users && mysqli_num_rows($has_users) > 0) {
                // Check if user already exists in users table with this identifier or email
                $existing_u = mysqli_query($db, "SELECT id FROM users WHERE identifier = '$enrollment_no' OR email = '" . mysqli_real_escape_string($db, $email) . "' LIMIT 1");
                if ($existing_u && mysqli_num_rows($existing_u) > 0) {
                    $u_row = mysqli_fetch_assoc($existing_u);
                    $user_id_val = $u_row['id'];
                } else {
                    // Inspect columns of users table
                    $u_cols = [];
                    $u_res = mysqli_query($db, "SHOW COLUMNS FROM users");
                    while ($c = mysqli_fetch_assoc($u_res)) { $u_cols[] = $c['Field']; }

                    $u_fields = [];
                    $u_placeholders = [];
                    $u_params = [];
                    $u_types = "";

                    if (in_array('identifier', $u_cols)) {
                        $u_fields[] = '`identifier`'; $u_placeholders[] = '?'; $u_params[] = $enrollment_no; $u_types .= 's';
                    } elseif (in_array('username', $u_cols)) {
                        $u_fields[] = '`username`'; $u_placeholders[] = '?'; $u_params[] = $enrollment_no; $u_types .= 's';
                    }

                    if (in_array('email', $u_cols)) {
                        $u_fields[] = '`email`'; $u_placeholders[] = '?'; $u_params[] = $email; $u_types .= 's';
                    }

                    if (in_array('password_hash', $u_cols)) {
                        $u_fields[] = '`password_hash`'; $u_placeholders[] = '?'; $u_params[] = $default_password; $u_types .= 's';
                    } elseif (in_array('password', $u_cols)) {
                        $u_fields[] = '`password`'; $u_placeholders[] = '?'; $u_params[] = $default_password; $u_types .= 's';
                    }

                    if (in_array('role', $u_cols)) {
                        $u_fields[] = '`role`'; $u_placeholders[] = "'student'";
                    }

                    if (in_array('status', $u_cols)) {
                        $u_fields[] = '`status`'; $u_placeholders[] = "'Active'";
                    }

                    if (in_array('full_name', $u_cols)) {
                        $u_fields[] = '`full_name`'; $u_placeholders[] = '?'; $u_params[] = $full_name; $u_types .= 's';
                    } elseif (in_array('name', $u_cols)) {
                        $u_fields[] = '`name`'; $u_placeholders[] = '?'; $u_params[] = $full_name; $u_types .= 's';
                    }

                    if (!empty($u_fields)) {
                        $u_sql = "INSERT INTO users (" . implode(', ', $u_fields) . ") VALUES (" . implode(', ', $u_placeholders) . ")";
                        $u_stmt = mysqli_prepare($db, $u_sql);
                        if ($u_stmt) {
                            if (!empty($u_params)) {
                                mysqli_stmt_bind_param($u_stmt, $u_types, ...$u_params);
                            }
                            if (mysqli_stmt_execute($u_stmt)) {
                                $user_id_val = mysqli_insert_id($db);
                            }
                        }
                    }
                }
            }
        }

        // Build INSERT query dynamically based on existing table structure
        $fields = ['enrollment_no'];
        $values = [$enrollment_no];
        $types = "s";

        if (in_array('user_id', $columns) && $user_id_val !== null) {
            $fields[] = 'user_id';
            $values[] = $user_id_val;
            $types .= "i";
        }
        if (in_array('name', $columns)) {
            $fields[] = 'name';
            $values[] = $full_name;
            $types .= "s";
        }
        if (in_array('first_name', $columns)) {
            $fields[] = 'first_name';
            $values[] = $first_name;
            $types .= "s";
        }
        if (in_array('last_name', $columns)) {
            $fields[] = 'last_name';
            $values[] = $last_name;
            $types .= "s";
        }
        if (in_array('email', $columns)) {
            $fields[] = 'email';
            $values[] = $email;
            $types .= "s";
        }
        if (in_array('phone', $columns)) {
            $fields[] = 'phone';
            $values[] = $phone;
            $types .= "s";
        }
        if (in_array('semester', $columns)) {
            $fields[] = 'semester';
            $values[] = $semester;
            $types .= "i";
        }
        if (in_array('division', $columns)) {
            $fields[] = 'division';
            $values[] = $division;
            $types .= "s";
        }
        if (in_array('gender', $columns)) {
            $fields[] = 'gender';
            $values[] = $gender;
            $types .= "s";
        }
        if (in_array('dob', $columns)) {
            $fields[] = 'dob';
            $values[] = $dob;
            $types .= "s";
        }
        if (in_array('address', $columns)) {
            $fields[] = 'address';
            $values[] = $address;
            $types .= "s";
        }
        foreach (['cgpa' => $cgpa, 'tenth_percentage' => $tenth_percentage, 'twelfth_percentage' => $twelfth_percentage, 'backlogs_count' => $backlogs_count, 'account_status' => $account_status] as $extra_field => $extra_value) {
            if (in_array($extra_field, $columns)) { $fields[] = $extra_field; $values[] = $extra_value; $types .= ($extra_field === 'backlogs_count' ? 'i' : ($extra_field === 'account_status' ? 's' : 'd')); }
        }
        if (in_array('password', $columns)) {
            $fields[] = 'password';
            $values[] = $default_password;
            $types .= "s";
        }

        $fields_sql = implode(", ", array_map(function($f) { return "`$f`"; }, $fields));
        $placeholders = implode(", ", array_fill(0, count($fields), "?"));

        // Disable foreign key checks momentarily if user_id is orphaned in existing schema
        mysqli_query($db, "SET FOREIGN_KEY_CHECKS = 0");

        $insert_query = "INSERT INTO students ($fields_sql) VALUES ($placeholders)";
        $stmt = mysqli_prepare($db, $insert_query);
        
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, $types, ...$values);
            if (mysqli_stmt_execute($stmt)) {
                mysqli_query($db, "SET FOREIGN_KEY_CHECKS = 1");
                echo "<script>
                        alert('Student registered successfully! Generated Enrollment No: $enrollment_no');
                        window.location.href = 'index.php';
                      </script>";
                exit;
            } else {
                mysqli_query($db, "SET FOREIGN_KEY_CHECKS = 1");
                $error = "Database Error: " . mysqli_error($db);
            }
        } else {
            mysqli_query($db, "SET FOREIGN_KEY_CHECKS = 1");
            $error = "Preparation Error: " . mysqli_error($db);
        }
    }
}
?>

<?php include '../includes/sidebar.php'; ?>

<div class="content-wrapper">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h3 class="page-header-title"><i class="fas fa-user-plus me-2" style="color: #087F8C;"></i>Register New Student</h3>
            <p class="page-header-subtitle mb-0">Enrollment number is automatically generated based on University sequence</p>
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
        <div class="card-header d-flex justify-content-between align-items-center">
            <span style="color: #0B2239;"><i class="fas fa-id-card me-2" style="color: #087F8C;"></i>Student Enrollment Information</span>
            <span class="badge bg-warning" style="background-color: #D6A84B !important;">
                <i class="fas fa-magic me-1"></i> Auto-Generated Enrollment
            </span>
        </div>
        <div class="card-body p-4">
            <form action="" method="POST">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="enrollment_no" class="form-label">
                            Enrollment Number <span class="badge bg-success ms-1">Auto-Generated</span>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted"><i class="fas fa-hashtag"></i></span>
                            <input type="text" name="enrollment_no" id="enrollment_no" class="form-control fw-bold" style="background-color: #f0f9fa; color: #0B2239;" required value="<?php echo isset($_POST['enrollment_no']) ? htmlspecialchars($_POST['enrollment_no']) : $auto_enrollment; ?>">
                        </div>
                        <small class="text-muted">Auto-incremented from latest enrolled student (editable if needed)</small>
                    </div>

                    <div class="col-md-4">
                        <label for="first_name" class="form-label">First Name <span class="text-danger">*</span></label>
                        <input type="text" name="first_name" id="first_name" class="form-control" placeholder="Enter first name" required value="<?php echo isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : ''; ?>">
                    </div>

                    <div class="col-md-4">
                        <label for="last_name" class="form-label">Last Name <span class="text-danger">*</span></label>
                        <input type="text" name="last_name" id="last_name" class="form-control" placeholder="Enter last name" required value="<?php echo isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : ''; ?>">
                    </div>

                    <div class="col-md-6">
                        <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                        <input type="email" name="email" id="email" class="form-control" readonly placeholder="student@marwadiuniversity.ac.in" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                    </div>

                    <div class="col-md-6">
                        <label for="phone" class="form-label">Phone Number</label>
                        <input type="tel" name="phone" id="phone" class="form-control" placeholder="10-digit mobile number" value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                    </div>

                    <div class="col-md-3">
                        <label for="semester" class="form-label">Academic Semester <span class="text-danger">*</span></label>
                        <select name="semester" id="semester" class="form-select" required>
                            <option value="">Choose Semester</option>
                            <?php for ($i = 1; $i <= 8; $i++) { ?>
                                <option value="<?php echo $i; ?>" <?php echo (isset($_POST['semester']) && $_POST['semester'] == $i) ? 'selected' : ($i == 6 ? 'selected' : ''); ?>>Semester <?php echo $i; ?></option>
                            <?php } ?>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label for="division" class="form-label">Class Division <span class="text-danger">*</span></label>
                        <select name="division" id="division" class="form-select" required>
                            <option value="A" <?php echo (isset($_POST['division']) && $_POST['division'] == 'A') ? 'selected' : 'selected'; ?>>Division A</option>
                            <option value="B" <?php echo (isset($_POST['division']) && $_POST['division'] == 'B') ? 'selected' : ''; ?>>Division B</option>
                            <option value="C" <?php echo (isset($_POST['division']) && $_POST['division'] == 'C') ? 'selected' : ''; ?>>Division C</option>
                        </select>
                    </div>

                    <div class="col-md-4"><label class="form-label">CGPA</label><input type="number" step="0.01" min="0" max="10" name="cgpa" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label">10th Percentage</label><input type="number" step="0.01" min="0" max="100" name="tenth_percentage" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label">12th Percentage</label><input type="number" step="0.01" min="0" max="100" name="twelfth_percentage" class="form-control"></div><div class="col-md-4"><label class="form-label">Current Backlogs</label><input type="number" min="0" name="backlogs_count" class="form-control" value="0"></div><div class="col-md-4"><label class="form-label">Account Status</label><select name="account_status" class="form-select"><option>Active</option><option>Inactive</option></select></div>
                    <div class="col-md-3">
                        <label class="form-label">Gender <span class="text-danger">*</span></label>
                        <div class="d-flex gap-3 pt-2">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="gender" id="male" value="Male" <?php echo (!isset($_POST['gender']) || $_POST['gender'] == 'Male') ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="male">Male</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="gender" id="female" value="Female" <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'Female') ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="female">Female</label>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label for="dob" class="form-label">Date of Birth</label>
                        <input type="date" name="dob" id="dob" class="form-control" value="<?php echo isset($_POST['dob']) ? htmlspecialchars($_POST['dob']) : ''; ?>">
                    </div>

                    <div class="col-12">
                        <label for="address" class="form-label">Permanent Address</label>
                        <textarea name="address" id="address" class="form-control" rows="3" placeholder="Enter complete residential address"><?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?></textarea>
                    </div>
                </div>

                <div class="mt-4 pt-3 border-top d-flex gap-2">
                    <button type="submit" name="submit" class="btn btn-primary px-4">
                        <i class="fas fa-save me-1"></i> Register Student
                    </button>
                    <a href="index.php" class="btn btn-secondary px-4">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(function(){const a=document.getElementById('first_name'),b=document.getElementById('last_name'),e=document.getElementById('email');if(!a||!b||!e)return;function slug(v){return v.toLowerCase().replace(/[^a-z0-9]+/g,'').trim();}function refresh(){let first=slug(a.value),last=slug(b.value);e.value=first?(""+first+'.'+(last||'user')+'@marwadiuniversity.ac.in') : '';}a.addEventListener('input',refresh);b.addEventListener('input',refresh);refresh();})();
</script>
<?php include '../includes/footer.php'; ?>
