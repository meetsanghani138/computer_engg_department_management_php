<?php
include '../config/db.php';
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

if (isset($_GET['id']) && !empty($_GET['id'])) {
    $id = intval($_GET['id']);

    $stmt = mysqli_prepare($db, "DELETE FROM placements WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);

    if (mysqli_stmt_execute($stmt)) {
        echo "<script>
                alert('Placement drive and associated applications deleted successfully!');
                window.location.href = 'index.php';
              </script>";
    } else {
        echo "<script>
                alert('Error deleting placement drive: " . addslashes(mysqli_error($db)) . "');
                window.location.href = 'index.php';
              </script>";
    }
} else {
    header('Location: index.php');
}
exit;
?>

