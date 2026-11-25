<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/security.php';
require_role(['student']);

$base_url = get_base_url();
$student_id = (int)($_SESSION['student_id'] ?? 0);
$student_name = $_SESSION['student_name'] ?? 'Student';
$student_enrollment = $_SESSION['student_enrollment'] ?? '';

// Student info
$st_info_stmt = mysqli_prepare($db, "SELECT * FROM students WHERE id=? LIMIT 1");
mysqli_stmt_bind_param($st_info_stmt, 'i', $student_id);
mysqli_stmt_execute($st_info_stmt);
$cur_student = mysqli_fetch_assoc(mysqli_stmt_get_result($st_info_stmt)) ?: [];

$sem = (int)($cur_student['semester'] ?? 1);
$div = trim($cur_student['division'] ?? 'A');

// Notifications unread count
$notif_res = mysqli_query($db, "SELECT COUNT(*) as c FROM notifications WHERE (user_type IN ('student','all') OR (user_type='student' AND user_id=$student_id) OR (user_type='student' AND semester='$sem' AND (division='all' OR division='$div'))) AND is_read = 0");
$unread_notifs = $notif_res ? (int)mysqli_fetch_assoc($notif_res)['c'] : 0;

$current_script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME']);
$current_page = basename($current_script);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? htmlspecialchars($page_title) . ' | Student Portal' : 'Student Portal | Marwadi University'; ?></title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts - Poppins -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Custom Style -->
    <link href="<?php echo $base_url; ?>/assets/css/style.css" rel="stylesheet">
    <style>
        :root {
            --stu-primary: #087F8C;
            --stu-secondary: #0C2340;
            --stu-gold: #D6A84B;
            --stu-sidebar-bg: #0F1E36;
            --stu-sidebar-hover: #182B4B;
        }
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f4f6fa;
        }
        .student-sidebar {
            width: 270px;
            background: var(--stu-sidebar-bg);
            color: #d1d5db;
            position: fixed;
            top: 0;
            bottom: 0;
            left: 0;
            z-index: 1040;
            overflow-y: auto;
            transition: all 0.3s ease;
            box-shadow: 2px 0 12px rgba(0,0,0,0.1);
        }
        .student-sidebar::-webkit-scrollbar {
            width: 5px;
        }
        .student-sidebar::-webkit-scrollbar-thumb {
            background: rgba(255,255,255,0.2);
            border-radius: 4px;
        }
        .sidebar-brand {
            padding: 18px 20px;
            background: #091322;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid rgba(255,255,255,0.06);
        }
        .sidebar-brand img {
            max-height: 38px;
            background: white;
            padding: 2px 8px;
            border-radius: 6px;
        }
        .student-sidebar .menu-section {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #8c9cb3;
            padding: 14px 20px 6px;
            font-weight: 700;
        }
        .student-sidebar .nav-item {
            list-style: none;
        }
        .student-sidebar .nav-link {
            display: flex;
            align-items: center;
            padding: 9px 20px;
            color: #c2cde0;
            font-size: 13.5px;
            text-decoration: none;
            transition: all 0.2s ease;
            border-left: 3px solid transparent;
        }
        .student-sidebar .nav-link i {
            width: 24px;
            font-size: 15px;
            margin-right: 12px;
            color: #8ca3c7;
            text-align: center;
        }
        .student-sidebar .nav-link:hover {
            color: #ffffff;
            background: var(--stu-sidebar-hover);
            border-left-color: var(--stu-gold);
        }
        .student-sidebar .nav-link:hover i {
            color: var(--stu-gold);
        }
        .student-sidebar .nav-link.active {
            color: #ffffff;
            background: linear-gradient(90deg, rgba(8,127,140,0.35) 0%, rgba(8,127,140,0.05) 100%);
            border-left-color: var(--stu-primary);
            font-weight: 600;
        }
        .student-sidebar .nav-link.active i {
            color: #2ed1e2;
        }
        .student-main {
            margin-left: 270px;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            transition: all 0.3s ease;
        }
        .student-navbar {
            height: 64px;
            background: #ffffff;
            border-bottom: 1px solid #e5e9f2;
            padding: 0 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 1020;
            box-shadow: 0 2px 4px rgba(0,0,0,0.02);
        }
        .content-area {
            padding: 24px;
            flex: 1;
        }
        @media (max-width: 991.98px) {
            .student-sidebar {
                margin-left: -270px;
            }
            .student-sidebar.active {
                margin-left: 0;
            }
            .student-main {
                margin-left: 0;
            }
        }
        .sidebar-backdrop {
            display: none;
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 1035;
        }
        .sidebar-backdrop.active {
            display: block;
        }
    </style>
</head>
<body>

<div class="sidebar-backdrop" id="stuSidebarBackdrop" onclick="toggleStudentSidebar()"></div>

<!-- Collapsible Student Sidebar -->
<aside class="student-sidebar" id="stuSidebar">
    <div class="sidebar-brand">
        <a href="<?php echo $base_url; ?>/students/dashboard.php">
            <img src="<?php echo $base_url; ?>/assets/images/marwadi-logo.svg" alt="Marwadi University">
        </a>
        <button class="btn btn-sm btn-link text-white-50 d-lg-none" onclick="toggleStudentSidebar()">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <div class="px-3 py-3 border-bottom border-secondary border-opacity-25 d-flex align-items-center gap-3">
        <div class="rounded-circle text-white d-flex align-items-center justify-content-center fw-bold" style="width:42px;height:42px;background:var(--stu-primary);font-size:18px;">
            <?php echo strtoupper(substr($student_name, 0, 1)); ?>
        </div>
        <div class="overflow-hidden">
            <div class="text-white fw-semibold text-truncate small"><?php echo htmlspecialchars($student_name); ?></div>
            <div class="text-muted text-truncate" style="font-size:11px;"><?php echo htmlspecialchars($student_enrollment); ?> &bull; Sem <?php echo $sem; ?> (<?php echo htmlspecialchars($div); ?>)</div>
        </div>
    </div>

    <ul class="nav flex-column py-2 mb-0">
        <!-- A. Dashboard -->
        <li class="menu-section">A. Dashboard</li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($current_page === 'dashboard.php' || $current_page === 'student_portal.php') ? 'active' : ''; ?>" href="<?php echo $base_url; ?>/students/dashboard.php">
                <i class="fas fa-th-large"></i> <span>Dashboard</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($current_page === 'my_profile.php') ? 'active' : ''; ?>" href="<?php echo $base_url; ?>/students/my_profile.php">
                <i class="fas fa-user-graduate"></i> <span>My Profile</span>
            </a>
        </li>

        <!-- B. Academics -->
        <li class="menu-section">B. Academics</li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($current_page === 'my_subjects.php' || $current_page === 'my_learning.php') ? 'active' : ''; ?>" href="<?php echo $base_url; ?>/students/my_subjects.php">
                <i class="fas fa-book-open"></i> <span>My Subjects</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($current_page === 'my_timetable.php') ? 'active' : ''; ?>" href="<?php echo $base_url; ?>/students/my_timetable.php">
                <i class="fas fa-calendar-alt"></i> <span>My Timetable</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($current_page === 'attendance.php') ? 'active' : ''; ?>" href="<?php echo $base_url; ?>/students/attendance.php">
                <i class="fas fa-clipboard-check"></i> <span>Attendance</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($current_page === 'assignments.php') ? 'active' : ''; ?>" href="<?php echo $base_url; ?>/students/assignments.php">
                <i class="fas fa-tasks"></i> <span>Assignments</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($current_page === 'assignment_submissions.php' || $current_page === 'my_submissions.php') ? 'active' : ''; ?>" href="<?php echo $base_url; ?>/students/assignment_submissions.php">
                <i class="fas fa-file-upload"></i> <span>Assignment Submissions</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($current_page === 'study_materials.php') ? 'active' : ''; ?>" href="<?php echo $base_url; ?>/students/study_materials.php">
                <i class="fas fa-folder-open"></i> <span>Study Materials</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($current_page === 'ppt_notes.php') ? 'active' : ''; ?>" href="<?php echo $base_url; ?>/students/ppt_notes.php">
                <i class="fas fa-file-powerpoint"></i> <span>PPT & Notes</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($current_page === 'question_papers.php') ? 'active' : ''; ?>" href="<?php echo $base_url; ?>/students/question_papers.php">
                <i class="fas fa-file-alt"></i> <span>Question Papers</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($current_page === 'academic_calendar.php') ? 'active' : ''; ?>" href="<?php echo $base_url; ?>/students/academic_calendar.php">
                <i class="fas fa-calendar-check"></i> <span>Academic Calendar</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($current_page === 'examination_results.php') ? 'active' : ''; ?>" href="<?php echo $base_url; ?>/students/examination_results.php">
                <i class="fas fa-award"></i> <span>Examination Results</span>
            </a>
        </li>

        <!-- C. Placement -->
        <li class="menu-section">C. Placement</li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($current_page === 'placement_drives.php') ? 'active' : ''; ?>" href="<?php echo $base_url; ?>/students/placement_drives.php">
                <i class="fas fa-building"></i> <span>Placement Drives</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($current_page === 'my_applications.php') ? 'active' : ''; ?>" href="<?php echo $base_url; ?>/students/my_applications.php">
                <i class="fas fa-briefcase"></i> <span>My Applications</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($current_page === 'placement_notifications.php') ? 'active' : ''; ?>" href="<?php echo $base_url; ?>/students/placement_notifications.php">
                <i class="fas fa-bullhorn"></i> <span>Placement Notifications</span>
            </a>
        </li>

        <!-- D. Communication -->
        <li class="menu-section">D. Communication</li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($current_page === 'announcements.php') ? 'active' : ''; ?>" href="<?php echo $base_url; ?>/students/announcements.php">
                <i class="fas fa-scroll"></i> <span>Announcements</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($current_page === 'notifications.php') ? 'active' : ''; ?>" href="<?php echo $base_url; ?>/students/notifications.php">
                <i class="fas fa-bell"></i> <span>Notifications</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($current_page === 'contact_faculty.php' || $current_page === 'messages.php') ? 'active' : ''; ?>" href="<?php echo $base_url; ?>/students/contact_faculty.php">
                <i class="fas fa-comments"></i> <span>Contact Faculty</span>
            </a>
        </li>

        <!-- E. Account -->
        <li class="menu-section">E. Account</li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($current_page === 'edit_profile.php') ? 'active' : ''; ?>" href="<?php echo $base_url; ?>/students/edit_profile.php">
                <i class="fas fa-user-edit"></i> <span>Edit Profile</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($current_page === 'change_password.php') ? 'active' : ''; ?>" href="<?php echo $base_url; ?>/students/change_password.php">
                <i class="fas fa-key"></i> <span>Change Password</span>
            </a>
        </li>
        <li class="nav-item pb-4">
            <a class="nav-link text-danger" href="<?php echo $base_url; ?>/auth/login.php?logout=1">
                <i class="fas fa-sign-out-alt text-danger"></i> <span>Logout</span>
            </a>
        </li>
    </ul>
</aside>

<!-- Main Wrapper -->
<div class="student-main">
    <!-- Top Navbar -->
    <header class="student-navbar">
        <div class="d-flex align-items-center gap-3">
            <button class="btn btn-outline-secondary btn-sm" onclick="toggleStudentSidebar()" aria-label="Toggle navigation">
                <i class="fas fa-bars"></i>
            </button>
            <div class="d-flex align-items-center gap-2">
                <img src="<?php echo $base_url; ?>/assets/images/marwadi-logo.svg" alt="MU Logo" style="height:26px;" class="d-none d-sm-inline">
                <span class="fw-bold text-dark fs-6 d-none d-md-inline">Computer Engineering Student Portal</span>
                <span class="badge text-bg-light border text-muted ms-2 d-none d-lg-inline"><?php echo htmlspecialchars($page_title ?? 'Dashboard'); ?></span>
            </div>
        </div>

        <div class="d-flex align-items-center gap-3">
            <!-- Notifications Icon with Unread Count -->
            <a href="<?php echo $base_url; ?>/students/notifications.php" class="btn btn-light position-relative rounded-circle p-2" title="Notifications" style="width:40px;height:40px;">
                <i class="fas fa-bell text-secondary"></i>
                <?php if ($unread_notifs > 0): ?>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:10px;">
                        <?php echo $unread_notifs > 9 ? '9+' : $unread_notifs; ?>
                    </span>
                <?php endif; ?>
            </a>

            <!-- Student Profile Dropdown -->
            <div class="dropdown">
                <button class="btn btn-light d-flex align-items-center gap-2 px-2 py-1 rounded-pill border" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <div class="rounded-circle text-white d-flex align-items-center justify-content-center fw-bold" style="width:32px;height:32px;background:var(--stu-primary);font-size:14px;">
                        <?php echo strtoupper(substr($student_name, 0, 1)); ?>
                    </div>
                    <span class="fw-semibold small d-none d-sm-inline text-dark"><?php echo htmlspecialchars($student_name); ?></span>
                    <i class="fas fa-chevron-down text-muted small me-1"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-2">
                    <li class="px-3 py-2 border-bottom">
                        <div class="fw-bold text-dark"><?php echo htmlspecialchars($student_name); ?></div>
                        <div class="small text-muted"><?php echo htmlspecialchars($student_enrollment); ?></div>
                    </li>
                    <li><a class="dropdown-item py-2" href="<?php echo $base_url; ?>/students/my_profile.php"><i class="fas fa-user-graduate me-2 text-primary"></i> My Profile</a></li>
                    <li><a class="dropdown-item py-2" href="<?php echo $base_url; ?>/students/edit_profile.php"><i class="fas fa-cog me-2 text-secondary"></i> Edit Profile</a></li>
                    <li><a class="dropdown-item py-2" href="<?php echo $base_url; ?>/students/change_password.php"><i class="fas fa-key me-2 text-warning"></i> Change Password</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item py-2 text-danger" href="<?php echo $base_url; ?>/auth/login.php?logout=1"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
                </ul>
            </div>
        </div>
    </header>

    <div class="content-area">
