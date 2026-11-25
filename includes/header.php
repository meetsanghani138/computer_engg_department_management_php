<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once __DIR__ . '/security.php';

$base_url = get_base_url();

// Redirect to login if not logged in
if (!in_array($_SESSION['user_role'] ?? '', ['admin','faculty','student'], true)) {
    header('Location: ' . $base_url . '/auth/login.php');
    exit;
}

$admin_name = $_SESSION['admin_name'] ?? $_SESSION['faculty_name'] ?? $_SESSION['student_name'] ?? 'User';

// Determine active module for breadcrumb
$current_uri = $_SERVER['REQUEST_URI'];
$current_module = 'Dashboard';
if (strpos($current_uri, 'students') !== false) $current_module = 'Students';
elseif (strpos($current_uri, 'faculty') !== false) $current_module = 'Faculty';
elseif (strpos($current_uri, 'subjects') !== false) $current_module = 'Subjects';
elseif (strpos($current_uri, 'placements') !== false) $current_module = 'Placements';
elseif (strpos($current_uri, 'timetable') !== false) $current_module = 'Timetable';
elseif (strpos($current_uri, 'econtent') !== false) $current_module = 'E-Content';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CE Department | Marwadi University</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts - Poppins -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Custom Marwadi University ERP CSS -->
    <link href="<?php echo $base_url; ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>

<!-- Top Navbar -->
<nav class="top-navbar">
    <div class="navbar-title-wrap">
        <button class="sidebar-toggle me-3" onclick="toggleSidebar()" aria-label="Toggle Navigation">
            <i class="fas fa-bars"></i>
        </button>
        <div>
            <div class="navbar-title">
                <i class="fas fa-university text-primary" style="color: #087F8C !important;"></i>
                <span>Computer Engineering Department</span>
            </div>
            <div class="navbar-breadcrumb">
                <span>Marwadi University ERP</span> &gt; 
                <span class="text-dark fw-semibold"><?php echo $current_module; ?></span>
            </div>
        </div>
    </div>
    
    <div class="navbar-right">
        <span class="quick-badge d-none d-md-inline-block">
            <i class="fas fa-award me-1" style="color: #D6A84B;"></i> NAAC A+ Accredited
        </span>
        <div class="admin-profile">
            <div class="admin-avatar">
                <?php echo strtoupper(substr($admin_name, 0, 1)); ?>
            </div>
            <div class="admin-info d-none d-sm-block">
                <div class="admin-name"><?php echo htmlspecialchars($admin_name); ?></div>
                <div class="admin-role"><?php echo (($_SESSION['user_role'] ?? '') === 'faculty') ? 'Faculty' : 'System Admin'; ?></div>
            </div>
        </div>
        <a href="<?php echo $base_url; ?>/auth/login.php?logout=1" class="btn-logout-nav" title="Sign Out">
            <i class="fas fa-power-off"></i>
        </a>
    </div>
</nav>
