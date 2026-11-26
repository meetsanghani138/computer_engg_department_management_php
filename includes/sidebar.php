<?php
// Determine active page from current URL
$current_page = $_SERVER['REQUEST_URI'];
?>

<!-- Sidebar Overlay (mobile) -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <!-- Brand / Logo Area -->
    <div class="brand">
        <a href="<?php echo $base_url; ?>/<?php echo (($_SESSION['user_role'] ?? '') === 'faculty') ? 'econtent/index.php' : 'dashboard.php'; ?>">
            <img src="<?php echo $base_url; ?>/assets/images/marwadi-logo.svg" alt="Marwadi University Logo" class="brand-logo-img">
        </a>
    </div>

    <div class="sidebar-category">Academic Portal</div>

    <ul class="nav-links">
        <li>
            <a href="<?php echo $base_url; ?>/<?php echo (($_SESSION['user_role'] ?? '') === 'faculty') ? 'econtent/index.php' : 'dashboard.php'; ?>" class="<?php echo (strpos($current_page, 'dashboard') !== false) ? 'active' : ''; ?>">
                <i class="fas fa-th-large"></i> Dashboard
            </a>
        </li>
        <?php if (($_SESSION['user_role'] ?? '') === 'admin') { ?>
        <li>
            <a href="<?php echo $base_url; ?>/students/" class="<?php echo (strpos($current_page, 'students') !== false) ? 'active' : ''; ?>">
                <i class="fas fa-user-graduate"></i> Students
            </a>
        </li>
        <li>
            <a href="<?php echo $base_url; ?>/faculty/" class="<?php echo (strpos($current_page, 'faculty') !== false) ? 'active' : ''; ?>">
                <i class="fas fa-chalkboard-teacher"></i> Faculty
            </a>
        </li>
        <li>
            <a href="<?php echo $base_url; ?>/subjects/" class="<?php echo (strpos($current_page, 'subjects') !== false && strpos($current_page, 'assign') === false) ? 'active' : ''; ?>">
                <i class="fas fa-book-open"></i> Subjects
            </a>
        </li>
        <li>
            <a href="<?php echo $base_url; ?>/econtent/assign.php" class="<?php echo (strpos($current_page, 'assign') !== false) ? 'active' : ''; ?>">
                <i class="fas fa-user-tag"></i> Assign Subjects
            </a>
        </li>
        <li>
            <a href="<?php echo $base_url; ?>/timetable/" class="<?php echo (strpos($current_page, 'timetable') !== false) ? 'active' : ''; ?>">
                <i class="fas fa-calendar-alt"></i> Timetable
            </a>
        </li>
        <li>
            <a href="<?php echo $base_url; ?>/placements/drives.php" class="<?php echo (strpos($current_page, 'placements') !== false) ? 'active' : ''; ?>">
                <i class="fas fa-briefcase"></i> Placement Drives
            </a>
        </li>

        <?php } elseif (($_SESSION['user_role'] ?? '') === 'faculty') { ?>
        <li><a href="<?php echo $base_url; ?>/faculty/dashboard.php" class="<?php echo (strpos($current_page, 'faculty/dashboard') !== false) ? 'active' : ''; ?>"><i class="fas fa-th-large"></i> Dashboard</a></li>
        <li><a href="<?php echo $base_url; ?>/econtent/"><i class="fas fa-book-open"></i> My Subjects & E-Content</a></li>
        <li><a href="<?php echo $base_url; ?>/econtent/submissions.php"><i class="fas fa-file-signature"></i> Assignment Submissions</a></li>
        <li><a href="<?php echo $base_url; ?>/auth/my_timetable.php"><i class="fas fa-calendar-alt"></i> My Timetable</a></li>
        <li><a href="<?php echo $base_url; ?>/placements/drives.php"><i class="fas fa-briefcase"></i> Placement Drives</a></li>
        <?php } ?>
        <li class="sidebar-category mt-3">Account</li>
        <li class="logout-item">
            <a href="<?php echo $base_url; ?>/auth/login.php?logout=1">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </li>
    </ul>
</div>

<!-- Main Content Wrapper -->
<div class="main-content">
