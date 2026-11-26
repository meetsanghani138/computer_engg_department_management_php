<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h2>1. PHP is working!</h2>";
echo "PHP Version: " . phpversion() . "<br>";

echo "<h2>2. Testing Database Connection...</h2>";
require_once __DIR__ . '/config/db.php';

if (isset($db) && $db) {
    echo "<p style='color:green;font-weight:bold;'>Database Connected Successfully to " . htmlspecialchars($db_name) . "!</p>";
    $res = mysqli_query($db, "SHOW TABLES");
    if ($res) {
        echo "<b>Tables found (" . mysqli_num_rows($res) . "):</b><br>";
        while ($row = mysqli_fetch_row($res)) {
            echo "- " . htmlspecialchars($row[0]) . "<br>";
        }
    } else {
        echo "<p style='color:red;'>Query failed: " . mysqli_error($db) . "</p>";
    }
} else {
    echo "<p style='color:red;'>Database variable \$db is not set or false.</p>";
}

echo "<h2>3. Testing Session & Security Helper...</h2>";
require_once __DIR__ . '/includes/security.php';
echo "Base URL detected: [" . htmlspecialchars(get_base_url()) . "]<br>";
echo "<p style='color:green;font-weight:bold;'>Everything checked without fatal errors!</p>";
?>
