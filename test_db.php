<?php
echo "<h1>PHP is Working!</h1>";
echo "<p>Current time: " . date('Y-m-d H:i:s') . "</p>";

// Test database connection
$conn = new mysqli('localhost', 'root', '', 'studynight_db');
if ($conn->connect_error) {
    echo "<p style='color:red;'>❌ Database connection failed: " . $conn->connect_error . "</p>";
} else {
    echo "<p style='color:green;'>✅ Database connected successfully!</p>";
    $conn->close();
}
?>