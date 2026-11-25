<?php
include '../config/db.php';
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $application_id = intval($_POST['application_id']);
    $placement_id = intval($_POST['placement_id']);
    $status = trim($_POST['status']);

    $allowed = ['Applied', 'Shortlisted', 'Selected', 'Rejected'];
    if (in_array($status, $allowed)) {
        $stmt = mysqli_prepare($db, "UPDATE placement_applications SET status = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "si", $status, $application_id);
        mysqli_stmt_execute($stmt);
    }

    header("Location: applications.php?id=" . $placement_id);
    exit;
} else {
    header("Location: index.php");
    exit;
}
?>

