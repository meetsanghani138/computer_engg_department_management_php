<?php
include 'config/db.php';

// Generate a fresh bcrypt hash for 'admin123'
$password = 'admin123';
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// Check if admin already exists
$check = mysqli_query($db, "SELECT * FROM admins WHERE username = 'admin'");

if (mysqli_num_rows($check) > 0) {
    // Update existing admin with fresh password hash
    $stmt = mysqli_prepare($db, "UPDATE admins SET password = ? WHERE username = 'admin'");
    mysqli_stmt_bind_param($stmt, "s", $hashed_password);
    mysqli_stmt_execute($stmt);
    $status = "Admin account exists — password has been reset to: <strong>admin123</strong>";
} else {
    // Insert new admin
    $stmt = mysqli_prepare($db, "INSERT INTO admins (username, password, full_name, email) VALUES ('admin', ?, 'Administrator', 'admin@marwadi.edu')");
    mysqli_stmt_bind_param($stmt, "s", $hashed_password);
    mysqli_stmt_execute($stmt);
    $status = "Admin account created successfully with password: <strong>admin123</strong>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Account Ready</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #F4F7FA; display: flex; align-items: center; justify-content: center; min-height: 100vh; }
        .card { max-width: 460px; width: 100%; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border-top: 4px solid #087F8C; }
    </style>
</head>
<body>
    <div class="card p-4 text-center">
        <h4 class="fw-bold mb-3" style="color: #0B2239;">Admin Credentials Verified</h4>
        <div class="alert alert-success text-start">
            <?php echo $status; ?>
        </div>
        <div class="card bg-light p-3 text-start mb-3">
            <div><strong>Username:</strong> <code>admin</code></div>
            <div><strong>Password:</strong> <code>admin123</code></div>
        </div>
        <a href="auth/login.php" class="btn btn-primary" style="background-color: #087F8C; border-color: #087F8C;">
            Click Here to Login Now
        </a>
    </div>
</body>
</html>

