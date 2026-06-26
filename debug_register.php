<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Register Debug</h1>";

// Test database connection
try {
    $conn = new mysqli('localhost', 'root', '', 'studynight_db');
    if ($conn->connect_error) {
        throw new Exception($conn->connect_error);
    }
    echo "<p style='color:green;'>✅ Database connected!</p>";
    
    // Check users table
    $result = $conn->query("SHOW TABLES LIKE 'users'");
    if ($result->num_rows > 0) {
        echo "<p style='color:green;'>✅ Users table exists</p>";
    } else {
        echo "<p style='color:red;'>❌ Users table missing! Please run install.php first.</p>";
    }
    
    $conn->close();
} catch (Exception $e) {
    echo "<p style='color:red;'>❌ Error: " . $e->getMessage() . "</p>";
}

// Test Auth class
try {
    require_once 'db.php';
    echo "<p style='color:green;'>✅ db.php loaded</p>";
    
    $auth = new Auth();
    echo "<p style='color:green;'>✅ Auth class created</p>";
    
    // Test register method
    $result = $auth->register('testuser2', 'test2@example.com', 'TestPassword123!', 'Test User 2', 'student');
    echo "<pre>";
    print_r($result);
    echo "</pre>";
    
} catch (Exception $e) {
    echo "<p style='color:red;'>❌ Error: " . $e->getMessage() . "</p>";
}

echo "<br><a href='register.php'>← Back to Register</a>";
?>