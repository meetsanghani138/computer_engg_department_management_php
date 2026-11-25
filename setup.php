<?php
// Automatic Database Setup & Migration Script for CEDMS
include 'config/db.php';

$sql_file = __DIR__ . '/database.sql';

if (!file_exists($sql_file)) {
    die("Error: database.sql not found at $sql_file");
}

$sql_content = file_get_contents($sql_file);

// Multi-query execution
if (mysqli_multi_query($db, $sql_content)) {
    do {
        // Store first result set
        if ($result = mysqli_store_result($db)) {
            mysqli_free_result($result);
        }
    } while (mysqli_more_results($db) && mysqli_next_result($db));
    
    $success = true;
} else {
    $error = mysqli_error($db);
    $success = false;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Setup | CEDMS Marwadi University</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: #F4F7FA;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .setup-card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 8px 30px rgba(18, 54, 90, 0.08);
            max-width: 540px;
            width: 100%;
            padding: 40px;
            border-top: 5px solid #087F8C;
        }
        .btn-mu {
            background: #087F8C;
            color: #fff;
            font-weight: 600;
            padding: 10px 24px;
            border-radius: 6px;
            text-decoration: none;
            display: inline-block;
        }
        .btn-mu:hover {
            background: #066873;
            color: #fff;
        }
    </style>
</head>
<body>
    <div class="setup-card text-center">
        <?php if ($success) { ?>
            <div class="mb-3">
                <i class="fas fa-check-circle fa-4x" style="color: #087F8C;"></i>
            </div>
            <h3 class="fw-bold mb-2" style="color: #0B2239;">Database Installed Successfully!</h3>
            <p class="text-muted mb-4">
                Core department tables have been created and the default admin account is ready.
            </p>
            <div class="alert alert-light border text-start p-3 mb-4">
                <div class="small fw-bold text-muted mb-1 text-uppercase">Admin Login Credentials</div>
                <div><strong>Username:</strong> <code>admin</code></div>
                <div><strong>Password:</strong> <code>admin123</code></div>
            </div>
            <a href="auth/login.php" class="btn-mu w-100">
                <i class="fas fa-sign-in-alt me-2"></i> Go to Admin Login
            </a>
        <?php } else { ?>
            <div class="mb-3">
                <i class="fas fa-exclamation-triangle fa-4x text-danger"></i>
            </div>
            <h3 class="fw-bold text-danger mb-2">Database Setup Error</h3>
            <p class="text-muted mb-3">
                Could not automatically run database.sql. Error details:
            </p>
            <div class="alert alert-danger text-start p-3 small mb-4">
                <?php echo htmlspecialchars($error); ?>
            </div>
            <a href="http://localhost/phpmyadmin/" target="_blank" class="btn btn-secondary w-100">
                Open phpMyAdmin to Import Manually
            </a>
        <?php } ?>
    </div>
</body>
</html>

