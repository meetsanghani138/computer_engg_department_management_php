<?php
include '../config/db.php';

if (!isset($_GET['id'])) {
    echo "<script>alert('Invalid request!'); window.location.href='index.php';</script>";
    exit;
}

$id = intval($_GET['id']);

// Delete using prepared statement
$sql = "DELETE FROM students WHERE id = ?";
$stmt = mysqli_prepare($db, $sql);
mysqli_stmt_bind_param($stmt, "i", $id);

if (mysqli_stmt_execute($stmt)) {
    echo "<script>alert('Student deleted successfully!'); window.location.href='index.php';</script>";
} else {
    echo "<script>alert('Error: " . mysqli_error($db) . "'); window.location.href='index.php';</script>";
}
?>
