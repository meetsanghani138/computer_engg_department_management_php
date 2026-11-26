<?php
// Database Configuration - Department Management System
// Computer Engineering Department, Marwadi University

$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "department_management";

$db = @mysqli_connect($db_host, $db_user, $db_pass, $db_name);

if (!$db) {
    die("Database Connection failed: " . mysqli_connect_error());
}

mysqli_set_charset($db, "utf8mb4");
?>
