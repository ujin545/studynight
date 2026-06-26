<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Database Check</h1>";

// Check connection
$conn = new mysqli('localhost', 'root', '', 'studynight_db');

if ($conn->connect_error) {
    die("<p style='color:red;'>❌ Connection failed: " . $conn->connect_error . "</p>");
}
echo "<p style='color:green;'>✅ Database connected</p>";

// Check tables
$tables = ['users', 'user_sessions', 'courses', 'enrollments', 'sessions', 'messages'];
echo "<h2>Tables:</h2>";
foreach ($tables as $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    if ($result->num_rows > 0) {
        echo "<p style='color:green;'>✅ Table '$table' exists</p>";
    } else {
        echo "<p style='color:red;'>❌ Table '$table' missing</p>";
    }
}

// Check users
echo "<h2>Users:</h2>";
$result = $conn->query("SELECT id, username, email, role FROM users");
if ($result->num_rows > 0) {
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>ID</th><th>Username</th><th>Email</th><th>Role</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['username'] . "</td>";
        echo "<td>" . $row['email'] . "</td>";
        echo "<td>" . $row['role'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color:red;'>❌ No users found</p>";
}

$conn->close();

echo "<br><a href='register.php'>← Back to Register</a>";
echo " | <a href='login.php'>Login</a>";
?>