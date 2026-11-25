<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/security.php';
$base = get_base_url();
header('Location: ' . $base . '/students/assignment_submissions.php');
exit;
?>