<?php
include '../config/db.php';
require_once '../includes/security.php';
require_role(['admin']); // Faculty accounts may only be created by an administrator.
include '../includes/header.php';

$error = '';

// AUTO-GENERATE FACULTY CODE
$last_fac_query = mysqli_query($db, "SELECT faculty_code FROM faculty WHERE faculty_code REGEXP '^[0-9]+$' ORDER BY CAST(faculty_code AS UNSIGNED) DESC LIMIT 1");
$auto_faculty_code = '4203';

if ($last_fac_query && mysqli_num_rows($last_fac_query) > 0) {
    $last_fac_row = mysqli_fetch_assoc($last_fac_query);
    $last_code = $last_fac_row['faculty_code'];
    if (is_numeric($last_code)) {
        $auto_faculty_code = strval(intval($last_code) + 1);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $faculty_code = trim($_POST['faculty_code']);
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = make_university_email($db, trim($first_name . ' ' . $last_name), 'marwadiuniversity.edu.in', 'faculty');
    $phone = trim($_POST['phone']);
    $designation = trim($_POST['designation']);
    $qualification = trim($_POST['qualification']);
    $specialization = trim($_POST['specialization']);
    $account_status = in_array($_POST['account_status'] ?? 'Active', ['Active','Inactive'], true) ? $_POST['account_status'] : 'Active';
    $default_password = password_hash('123456', PASSWORD_DEFAULT);

    if (empty($faculty_code) || empty($first_name) || empty($last_name) || empty($email) || empty($designation)) {
        $error = "Please fill in all required fields.";
    } else {
        // Check duplicate faculty code
        $stmt = mysqli_prepare($db, "SELECT id FROM faculty WHERE faculty_code = ?");
        mysqli_stmt_bind_param($stmt, "s", $faculty_code);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($result) > 0) {
            $error = "Faculty Code already exists in the department database!";
        } else {
            $full_name = trim($first_name . ' ' . $last_name);

            // Dynamically inspect columns in faculty table
            $columns = [];
            $col_res = mysqli_query($db, "SHOW COLUMNS FROM faculty");
            while ($col = mysqli_fetch_assoc($col_res)) {
                $columns[] = $col['Field'];
            }

            // Check if user_id foreign key exists
            $user_id_val = null;
            if (in_array('user_id', $columns)) {
                $has_users = mysqli_query($db, "SHOW TABLES LIKE 'users'");
                if ($has_users && mysqli_num_rows($has_users) > 0) {
                    $existing_u = mysqli_query($db, "SELECT id FROM users WHERE identifier = '$faculty_code' OR email = '" . mysqli_real_escape_string($db, $email) . "' LIMIT 1");
                    if ($existing_u && mysqli_num_rows($existing_u) > 0) {
                        $u_row = mysqli_fetch_assoc($existing_u);
                        $user_id_val = $u_row['id'];
                    } else {
                        $u_cols = [];
                        $u_res = mysqli_query($db, "SHOW COLUMNS FROM users");
                        while ($c = mysqli_fetch_assoc($u_res)) { $u_cols[] = $c['Field']; }

                        $u_fields = [];
                        $u_placeholders = [];
                        $u_params = [];
                        $u_types = "";

                        if (in_array('identifier', $u_cols)) {
                            $u_fields[] = '`identifier`'; $u_placeholders[] = '?'; $u_params[] = $faculty_code; $u_types .= 's';
                        } elseif (in_array('username', $u_cols)) {
                            $u_fields[] = '`username`'; $u_placeholders[] = '?'; $u_params[] = $faculty_code; $u_types .= 's';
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
                            $u_fields[] = '`role`'; $u_placeholders[] = "'faculty'";
                        }

                        if (in_array('status', $u_cols)) {
                            $u_fields[] = '`status`'; $u_placeholders[] = "'Active'";
                        }

                        if (in_array('full_name', $u_cols)) {
                            $u_fields[] = '`full_name`'; $u_placeholders[] = '?'; $u_params[] = 'Prof. ' . $full_name; $u_types .= 's';
                        } elseif (in_array('name', $u_cols)) {
                            $u_fields[] = '`name`'; $u_placeholders[] = '?'; $u_params[] = 'Prof. ' . $full_name; $u_types .= 's';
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

            $fields = ['faculty_code'];
            $values = [$faculty_code];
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
            if (in_array('designation', $columns)) {
                $fields[] = 'designation';
                $values[] = $designation;
                $types .= "s";
            }
            if (in_array('qualification', $columns)) {
                $fields[] = 'qualification';
                $values[] = $qualification;
                $types .= "s";
            }
            if (in_array('specialization', $columns)) {
                $fields[] = 'specialization';
                $values[] = $specialization;
                $types .= "s";
            }
            if (in_array('account_status', $columns)) { $fields[] = 'account_status'; $values[] = $account_status; $types .= 's'; }
            if (in_array('password', $columns)) {
                $fields[] = 'password';
                $values[] = $default_password;
                $types .= "s";
            }

            $fields_sql = implode(", ", array_map(function($f) { return "`$f`"; }, $fields));
            $placeholders = implode(", ", array_fill(0, count($fields), "?"));

            mysqli_query($db, "SET FOREIGN_KEY_CHECKS = 0");

            $insert_query = "INSERT INTO faculty ($fields_sql) VALUES ($placeholders)";
            $stmt = mysqli_prepare($db, $insert_query);

            if ($stmt) {
                mysqli_stmt_bind_param($stmt, $types, ...$values);
                if (mysqli_stmt_execute($stmt)) {
                    mysqli_query($db, "SET FOREIGN_KEY_CHECKS = 1");
                    $newFacultyId = (int)mysqli_insert_id($db);
                    if (!empty($_POST['can_manage_placements'])) { $pp=mysqli_prepare($db, "INSERT INTO placement_permissions(faculty_id,can_manage_placements,assigned_by) VALUES(?,1,?) ON DUPLICATE KEY UPDATE can_manage_placements=1"); $adminId=(int)($_SESSION['admin_id']??0); mysqli_stmt_bind_param($pp,'ii',$newFacultyId,$adminId); mysqli_stmt_execute($pp); }
                    if (!empty($_POST['assigned_subjects']) && is_array($_POST['assigned_subjects'])) { $division=$_POST['assigned_division']??'A'; if (!in_array($division,['A','B','C'],true)) $division='A'; $subCheck=mysqli_prepare($db, "SELECT semester FROM subjects WHERE id=?"); $subInsert=mysqli_prepare($db, "INSERT IGNORE INTO faculty_subjects(faculty_id,subject_id,semester,division) VALUES(?,?,?,?)"); foreach($_POST['assigned_subjects'] as $subjectChoice) { $subjectId=(int)$subjectChoice; mysqli_stmt_bind_param($subCheck,'i',$subjectId); mysqli_stmt_execute($subCheck); $subRow=mysqli_fetch_assoc(mysqli_stmt_get_result($subCheck)); if($subRow){$subSemester=(int)$subRow['semester'];mysqli_stmt_bind_param($subInsert,'iiis',$newFacultyId,$subjectId,$subSemester,$division);mysqli_stmt_execute($subInsert);} } }
                    echo "<script>
                            alert('Faculty registered successfully! Generated Faculty Code: $faculty_code');
                            window.location.href = 'index.php';
                          </script>";
                    exit;
                } else {
                    mysqli_query($db, "SET FOREIGN_KEY_CHECKS = 1");
                    $error = "Error adding faculty: " . mysqli_error($db);
                }
            } else {
                mysqli_query($db, "SET FOREIGN_KEY_CHECKS = 1");
                $error = "Preparation Error: " . mysqli_error($db);
            }
        }
    }
}
?>

<?php include '../includes/sidebar.php'; ?>

<div class="content-wrapper">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h3 class="page-header-title"><i class="fas fa-user-plus me-2" style="color: #087F8C;"></i>Add New Faculty</h3>
            <p class="page-header-subtitle mb-0">Faculty code is automatically incremented based on department records</p>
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
        <div class="card-header d-flex justify-content-between align-items-center">
            <span style="color: #0B2239;"><i class="fas fa-chalkboard-teacher me-2" style="color: #087F8C;"></i>Faculty Profile Details</span>
            <span class="badge bg-warning" style="background-color: #D6A84B !important;">
                <i class="fas fa-magic me-1"></i> Auto-Generated Code
            </span>
        </div>
        <div class="card-body p-4">
            <form action="" method="POST">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="faculty_code" class="form-label">
                            Faculty Code / ID <span class="badge bg-success ms-1">Auto-Generated</span>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted"><i class="fas fa-id-badge"></i></span>
                            <input type="text" name="faculty_code" id="faculty_code" class="form-control fw-bold" style="background-color: #f0f9fa; color: #0B2239;" required value="<?php echo isset($_POST['faculty_code']) ? htmlspecialchars($_POST['faculty_code']) : $auto_faculty_code; ?>">
                        </div>
                        <small class="text-muted">Auto-incremented from latest faculty code (editable if needed)</small>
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
                        <label for="email" class="form-label">Official University Email <span class="text-danger">*</span></label>
                        <input type="email" name="email" id="email" class="form-control" readonly placeholder="professor@marwadiuniversity.ac.in" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                    </div>

                    <div class="col-md-6">
                        <label for="phone" class="form-label">Phone Number</label>
                        <input type="tel" name="phone" id="phone" class="form-control" placeholder="Mobile / Ext. number" value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                    </div>

                    <div class="col-md-4">
                        <label for="designation" class="form-label">Academic Designation <span class="text-danger">*</span></label>
                        <select name="designation" id="designation" class="form-select" required>
                            <option value="">Choose Designation</option>
                            <option value="Professor" <?php echo (isset($_POST['designation']) && $_POST['designation'] == 'Professor') ? 'selected' : ''; ?>>Professor</option>
                            <option value="Associate Professor" <?php echo (isset($_POST['designation']) && $_POST['designation'] == 'Associate Professor') ? 'selected' : ''; ?>>Associate Professor</option>
                            <option value="Assistant Professor" <?php echo (isset($_POST['designation']) && $_POST['designation'] == 'Assistant Professor') ? 'selected' : 'selected'; ?>>Assistant Professor</option>
                            <option value="Head of Department" <?php echo (isset($_POST['designation']) && $_POST['designation'] == 'Head of Department') ? 'selected' : ''; ?>>Head of Department (HoD)</option>
                            <option value="Lecturer" <?php echo (isset($_POST['designation']) && $_POST['designation'] == 'Lecturer') ? 'selected' : ''; ?>>Lecturer</option>
                            <option value="Lab Assistant" <?php echo (isset($_POST['designation']) && $_POST['designation'] == 'Lab Assistant') ? 'selected' : ''; ?>>Lab Assistant</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label for="qualification" class="form-label">Highest Qualification</label>
                        <input type="text" name="qualification" id="qualification" class="form-control" placeholder="e.g. Ph.D, M.Tech" value="<?php echo isset($_POST['qualification']) ? htmlspecialchars($_POST['qualification']) : 'M.Tech / Ph.D'; ?>">
                    </div>

                    <div class="col-md-4">
                        <label for="specialization" class="form-label">Research / Specialization Area</label>
                        <input type="text" name="specialization" id="specialization" class="form-control" placeholder="e.g. Machine Learning, Cloud Computing" value="<?php echo isset($_POST['specialization']) ? htmlspecialchars($_POST['specialization']) : ''; ?>">
                    </div>
                </div>

                <div class="mt-4 pt-3 border-top">
                    <div class="row g-3 align-items-start">
                    <div class="col-md-4"><label class="form-label">Account Status</label><select name="account_status" class="form-select"><option value="Active">Active</option><option value="Inactive">Inactive</option></select></div>
                    <div class="col-md-8"><label class="form-label">Assigned Subjects</label><select name="assigned_subjects[]" class="form-select" multiple size="5"><?php $subjectOptions=mysqli_query($db,"SELECT id,subject_code,subject_name,semester FROM subjects ORDER BY semester,subject_name");while($so=mysqli_fetch_assoc($subjectOptions)):?><option value="<?=$so['id']?>"><?=htmlspecialchars($so['subject_code'].' - '.$so['subject_name'].' (Sem '.$so['semester'].')')?></option><?php endwhile;?></select><small class="text-muted">Select one or more subjects. Semester is taken from each subject record.</small></div><div class="col-md-4"><label class="form-label">Assigned Division</label><select name="assigned_division" class="form-select"><option>A</option><option>B</option><option>C</option></select></div>
                    <div class="col-12 form-check mt-3"><input class="form-check-input" type="checkbox" name="can_manage_placements" id="can_manage_placements"><label class="form-check-label" for="can_manage_placements">Allow this faculty to manage placement drives</label></div>
                    <button type="submit" name="submit" class="btn btn-primary px-4">
                        <i class="fas fa-save me-1"></i> Register Faculty
                    </button>
                    <a href="index.php" class="btn btn-secondary px-4">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(function(){const a=document.getElementById('first_name'),b=document.getElementById('last_name'),e=document.getElementById('email');if(!a||!b||!e)return;function slug(v){return v.toLowerCase().replace(/[^a-z0-9]+/g,'').trim();}function refresh(){let first=slug(a.value);e.value=first?(first+'@marwadiuniversity.edu.in'):'';}a.addEventListener('input',refresh);b.addEventListener('input',refresh);refresh();})();
</script>
<?php include '../includes/footer.php'; ?>
