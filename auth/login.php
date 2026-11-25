<?php
session_start();
include '../config/db.php';

if (isset($_GET['logout'])) { $_SESSION = []; session_destroy(); header('Location: login.php'); exit; }
$role = isset($_GET['role']) ? $_GET['role'] : 'admin'; // 'admin', 'faculty', 'student'
$error = '';

if (isset($_POST['submit'])) {
    $selected_role = $_POST['role'];
    $identifier = trim($_POST['identifier']); // username, faculty_code, or enrollment_no
    $password = trim($_POST['password']);

    if (empty($identifier) || empty($password)) {
        $error = "Please fill in all credentials.";
    } else {
        if ($selected_role === 'student') {
            $stmt = mysqli_prepare($db, "SELECT * FROM students WHERE enrollment_no = ?");
            mysqli_stmt_bind_param($stmt, "s", $identifier);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            if ($row = mysqli_fetch_assoc($res)) {
                // If password exists, verify with bcrypt or default '123456'
                $is_valid = false;
                if (($row['account_status'] ?? 'Active') === 'Active' && !empty($row['password']) && password_verify($password, $row['password'])) {
                    $is_valid = true;
                } elseif (($row['account_status'] ?? 'Active') === 'Active' && ($password === '123456' || $password === $row['enrollment_no'])) {
                    $is_valid = true;
                }

                if ($is_valid) {
                    $student_name = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
                    if (empty($student_name) && isset($row['name'])) $student_name = $row['name'];
                    
                    $_SESSION['student_id'] = $row['id'];
                    $_SESSION['student_enrollment'] = $row['enrollment_no'];
                    $_SESSION['student_name'] = $student_name;
                    $_SESSION['user_role'] = 'student';
                    header('Location: ../students/dashboard.php');
                    exit;
                } else {
                    $error = (($row['account_status'] ?? 'Active') !== 'Active') ? 'Student account is inactive.' : 'Invalid password for enrollment number. (Default is 123456)';
                }
            } else {
                $error = "No student found with enrollment number '$identifier'.";
            }
        } elseif ($selected_role === 'faculty') {
            $stmt = mysqli_prepare($db, "SELECT * FROM faculty WHERE faculty_code = ? OR email = ?");
            mysqli_stmt_bind_param($stmt, "ss", $identifier, $identifier);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            if ($row = mysqli_fetch_assoc($res)) {
                $is_valid = false;
                if (($row['account_status'] ?? 'Active') === 'Active' && !empty($row['password']) && password_verify($password, $row['password'])) {
                    $is_valid = true;
                } elseif (($row['account_status'] ?? 'Active') === 'Active' && ($password === '123456' || $password === $row['faculty_code'])) {
                    $is_valid = true;
                }

                if ($is_valid) {
                    $faculty_name = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
                    if (empty($faculty_name) && isset($row['name'])) $faculty_name = $row['name'];

                    $_SESSION['faculty_id'] = $row['id'];
                    $_SESSION['faculty_code'] = $row['faculty_code'];
                    $_SESSION['faculty_name'] = $faculty_name;
                    $_SESSION['admin_name'] = "Prof. " . $faculty_name;
                    $_SESSION['user_role'] = 'faculty';
                    header('Location: ../faculty/dashboard.php');
                    exit;
                } else {
                    $error = (($row['account_status'] ?? 'Active') !== 'Active') ? 'Faculty account is inactive.' : 'Invalid password for faculty code. (Default is 123456)';
                }
            } else {
                $error = "No faculty found with code or email '$identifier'.";
            }
        } else {
            // Admin authentication
            $stmt = mysqli_prepare($db, "SELECT * FROM admins WHERE username = ?");
            mysqli_stmt_bind_param($stmt, "s", $identifier);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            if ($row = mysqli_fetch_assoc($res)) {
                if (password_verify($password, $row['password'])) {
                    $_SESSION['admin_id'] = $row['id'];
                    $_SESSION['admin_name'] = $row['full_name'];
                    $_SESSION['user_role'] = 'admin';
                    header('Location: ../dashboard.php');
                    exit;
                } else {
                    $error = "Invalid password for admin account.";
                }
            } else {
                $error = "No administrative account found with username '$identifier'.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Login | Marwadi University</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        .role-tab-btn {
            border: 1px solid #E5EAF0;
            background: #fff;
            padding: 8px 16px;
            font-size: 13px;
            font-weight: 600;
            color: #718096;
            cursor: pointer;
            border-radius: 6px;
            flex-grow: 1;
            text-align: center;
            transition: all 0.2s ease;
        }
        .role-tab-btn.active {
            background: #087F8C;
            border-color: #087F8C;
            color: #fff;
        }
    </style>
</head>
<body class="login-page-bg">

    <div class="login-card-container">
        <!-- Logo Area -->
        <div class="login-logo-holder">
            <img src="../assets/images/marwadi-logo.svg" alt="Marwadi University">
        </div>

        <div class="login-header-text">
            <h3>Department ERP Portal</h3>
            <p id="subheading">Select your role to sign in to your dashboard</p>
        </div>

        <!-- Role Selector Tabs -->
        <div class="d-flex gap-2 mb-4">
            <button type="button" class="role-tab-btn active" onclick="switchRole('admin', event)">
                <i class="fas fa-user-shield me-1"></i> Admin
            </button>
            <button type="button" class="role-tab-btn" onclick="switchRole('faculty', event)">
                <i class="fas fa-chalkboard-teacher me-1"></i> Faculty
            </button>
            <button type="button" class="role-tab-btn" onclick="switchRole('student', event)">
                <i class="fas fa-user-graduate me-1"></i> Student
            </button>
        </div>

        <?php if (!empty($error)) { ?>
            <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center py-2" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i>
                <div class="small"><?php echo htmlspecialchars($error); ?></div>
                <button type="button" class="btn-close ms-auto p-2" data-bs-dismiss="alert"></button>
            </div>
        <?php } ?>

        <form action="" method="POST">
            <input type="hidden" name="role" id="roleInput" value="admin">

            <div class="mb-3">
                <label for="identifier" class="form-label" id="identifierLabel">
                    <i class="fas fa-user me-1" style="color: #087F8C;"></i> Username
                </label>
                <input type="text" name="identifier" id="identifier" class="form-control" placeholder="Enter username" required>
            </div>

            <div class="mb-4">
                <label for="password" class="form-label">
                    <i class="fas fa-lock me-1" style="color: #087F8C;"></i> Password
                </label>
                <input type="password" name="password" id="password" class="form-control" placeholder="Enter password" required>
                <small class="text-muted d-block mt-1" id="passHelp">Default password for Students & Faculty is <code>123456</code></small>
            </div>

            <button type="submit" name="submit" class="login-btn-submit">
                <i class="fas fa-sign-in-alt me-2"></i> Sign In to ERP
            </button>
        </form>

        <div class="text-center mt-3 pt-3 border-top">
            <small class="text-muted">
                <i class="fas fa-shield-alt me-1" style="color: #D6A84B;"></i> Marwadi University &copy; <?php echo date('Y'); ?>
            </small>
        </div>
    </div>

    <script>
    function switchRole(role, evt) {
        document.querySelectorAll('.role-tab-btn').forEach(b => b.classList.remove('active'));
        document.getElementById('roleInput').value = role;

        const idLabel = document.getElementById('identifierLabel');
        const idInput = document.getElementById('identifier');
        const passHelp = document.getElementById('passHelp');

        if (role === 'student') {
            evt.currentTarget.classList.add('active');
            idLabel.innerHTML = '<i class="fas fa-id-card me-1" style="color: #087F8C;"></i> Student Enrollment Number';
            idInput.placeholder = 'e.g. 92420103001';
            passHelp.style.display = 'block';
        } else if (role === 'faculty') {
            evt.currentTarget.classList.add('active');
            idLabel.innerHTML = '<i class="fas fa-user-tie me-1" style="color: #087F8C;"></i> Faculty Code or Email';
            idInput.placeholder = 'e.g. 4201';
            passHelp.style.display = 'block';
        } else {
            evt.currentTarget.classList.add('active');
            idLabel.innerHTML = '<i class="fas fa-user-shield me-1" style="color: #087F8C;"></i> Admin Username';
            idInput.placeholder = 'e.g. admin';
            passHelp.style.display = 'none';
        }
    }
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
