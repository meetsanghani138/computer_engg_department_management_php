<?php
include '../config/db.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id == 0) {
    echo "<script>alert('Invalid faculty ID!'); window.location.href='index.php';</script>";
    exit;
}

// Delete faculty using prepared statement
$sql = "DELETE FROM faculty WHERE id = ?";
$stmt = mysqli_prepare($db, $sql);
mysqli_stmt_bind_param($stmt, "i", $id);

if (mysqli_stmt_execute($stmt)) {
    echo "<script>alert('Faculty deleted successfully!'); window.location.href='index.php';</script>";
} else {
    echo "<script>alert('Error deleting faculty: " . mysqli_error($db) . "'); window.location.href='index.php';</script>";
}
mysqli_stmt_close($stmt);
?>
