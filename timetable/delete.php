<?php
include '../config/db.php';
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

if (isset($_GET['id']) && !empty($_GET['id'])) {
    $id = intval($_GET['id']);

    $stmt = mysqli_prepare($db, "DELETE FROM timetable WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);

    if (mysqli_stmt_execute($stmt)) {
        echo "<script>
                alert('Timetable entry deleted successfully!');
                window.location.href = 'manage.php';
              </script>";
    } else {
        echo "<script>
                alert('Error deleting entry: " . addslashes(mysqli_error($db)) . "');
                window.location.href = 'manage.php';
              </script>";
    }
} else {
    header('Location: manage.php');
}
exit;
?>

