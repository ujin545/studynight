<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Tutor Dashboard Debug</h1>";

// Check database connection
require_once 'db.php';

echo "<p style='color:green;'>✅ Database connected</p>";

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    echo "<p style='color:red;'>❌ Not logged in. Please login first.</p>";
    echo "<a href='login.php'>Go to Login</a>";
    exit();
}

echo "<p style='color:green;'>✅ User is logged in</p>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

// Check if user is tutor
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'tutor') {
    echo "<p style='color:red;'>❌ User is not a tutor. Role: " . ($_SESSION['role'] ?? 'not set') . "</p>";
    echo "<a href='dashboard_student.php'>Go to Student Dashboard</a>";
    exit();
}

echo "<p style='color:green;'>✅ User is a tutor</p>";

// Get user data
$userId = $_SESSION['user_id'] ?? 0;
$user = $auth->getUserById($userId);
echo "<p style='color:green;'>✅ User data loaded</p>";
echo "<pre>";
print_r($user);
echo "</pre>";

// Check tutor location
$location = $conn->query("SELECT * FROM tutor_location WHERE tutor_id = $userId")->fetch_assoc();
if ($location) {
    echo "<p style='color:green;'>✅ Location data found</p>";
    echo "<pre>";
    print_r($location);
    echo "</pre>";
} else {
    echo "<p style='color:yellow;'>⚠️ No location data for this tutor</p>";
}

// Test queries
echo "<h2>Testing Queries</h2>";

$totalCourses = $conn->query("SELECT COUNT(*) as count FROM courses WHERE tutor_id = $userId")->fetch_assoc()['count'] ?? 0;
echo "<p>Total Courses: $totalCourses</p>";

$totalStudents = $conn->query("SELECT COUNT(DISTINCT e.student_id) as count FROM enrollments e JOIN courses c ON e.course_id = c.id WHERE c.tutor_id = $userId")->fetch_assoc()['count'] ?? 0;
echo "<p>Total Students: $totalStudents</p>";

$upcomingSessions = $conn->query("SELECT COUNT(*) as count FROM sessions WHERE tutor_id = $userId AND status = 'scheduled' AND scheduled_at > NOW()")->fetch_assoc()['count'] ?? 0;
echo "<p>Upcoming Sessions: $upcomingSessions</p>";

echo "<h2>All Tables Check</h2>";
$tables = ['users', 'tutor_location', 'tutor_documents', 'courses', 'enrollments', 'sessions', 'messages'];
foreach ($tables as $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    if ($result->num_rows > 0) {
        echo "<p style='color:green;'>✅ Table '$table' exists</p>";
    } else {
        echo "<p style='color:red;'>❌ Table '$table' missing</p>";
    }
}

echo "<br><a href='dashboard_tutor.php'>Go to Tutor Dashboard</a>";
?>