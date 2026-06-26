<?php
session_start();
require_once 'db.php';

$auth = new Auth($conn);
$user = $auth->checkAuth();

if (!$user || $user['role'] !== 'tutor') {
    echo "Not authorized. Please login as tutor.";
    echo "<br><a href='login.php'>Go to Login</a>";
    exit();
}

$userId = $user['id'];
?>
<!DOCTYPE html>
<html>
<head>
    <title>Tutor Dashboard - Simple Test</title>
    <style>
        body { background: #0a0f1e; color: #f1f5f9; font-family: Arial, sans-serif; padding: 40px; }
        .card { background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.06); border-radius: 16px; padding: 24px; margin-bottom: 20px; }
    </style>
</head>
<body>
    <h1>✅ Tutor Dashboard - Working!</h1>
    <div class="card">
        <h2>Welcome, <?php echo htmlspecialchars($user['full_name'] ?? 'Tutor'); ?>!</h2>
        <p>Email: <?php echo htmlspecialchars($user['email'] ?? ''); ?></p>
        <p>Role: <?php echo htmlspecialchars($user['role'] ?? ''); ?></p>
        <p>User ID: <?php echo $userId; ?></p>
    </div>
    
    <div class="card">
        <h2>Stats</h2>
        <?php
        $totalCourses = $conn->query("SELECT COUNT(*) as count FROM courses WHERE tutor_id = $userId")->fetch_assoc()['count'] ?? 0;
        $totalStudents = $conn->query("SELECT COUNT(DISTINCT e.student_id) as count FROM enrollments e JOIN courses c ON e.course_id = c.id WHERE c.tutor_id = $userId")->fetch_assoc()['count'] ?? 0;
        ?>
        <p>Total Courses: <?php echo $totalCourses; ?></p>
        <p>Total Students: <?php echo $totalStudents; ?></p>
    </div>
    
    <div class="card">
        <h2>Actions</h2>
        <a href="logout.php" style="color: #ef4444;">Logout</a>
    </div>
</body>
</html>