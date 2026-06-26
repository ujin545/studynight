<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Testing Registration</h1>";

// Test database
$conn = new mysqli('localhost', 'root', '', 'studynight_db');
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
echo "<p style='color:green;'>✅ Database connected</p>";

// Test insert directly
$username = 'testuser_' . rand(100, 999);
$email = 'test' . rand(100, 999) . '@example.com';
$password = password_hash('TestPassword123', PASSWORD_DEFAULT);
$fullName = 'Test User';
$role = 'student';

$sql = "INSERT INTO users (username, email, password_hash, full_name, role) 
        VALUES ('$username', '$email', '$password', '$fullName', '$role')";

if ($conn->query($sql)) {
    echo "<p style='color:green;'>✅ Direct insert successful! Username: $username</p>";
} else {
    echo "<p style='color:red;'>❌ Direct insert failed: " . $conn->error . "</p>";
}

// Test Auth class
echo "<h2>Testing Auth Class</h2>";
require_once 'db.php';
$auth = new Auth();

$result = $auth->register('testuser_' . rand(100, 999), 'test' . rand(100, 999) . '@example.com', 'TestPassword123', 'Test User', 'student');

echo "<pre>";
print_r($result);
echo "</pre>";

$conn->close();
?>