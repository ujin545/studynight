<?php
session_start();

// If not logged in, redirect to login
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: login.php');
    exit();
}

// If not tutor, redirect to login
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'tutor') {
    header('Location: login.php');
    exit();
}

// Get user data from session
$user_id = $_SESSION['user_id'] ?? 0;
$full_name = $_SESSION['full_name'] ?? 'Tutor';
$email = $_SESSION['email'] ?? '';

// Include database
require_once 'db.php';

$userId = $user_id;

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_course'])) {
        $title = $conn->real_escape_string($_POST['title']);
        $description = $conn->real_escape_string($_POST['description']);
        $price = floatval($_POST['price']);
        $level = $conn->real_escape_string($_POST['level']);
        
        $conn->query("INSERT INTO courses (tutor_id, title, description, price, level) 
                      VALUES ($userId, '$title', '$description', $price, '$level')");
        $_SESSION['tutor_message'] = 'Course added successfully!';
        header('Location: dashboard_tutor.php');
        exit();
    }
    
    if (isset($_POST['update_location'])) {
        $latitude = floatval($_POST['latitude']);
        $longitude = floatval($_POST['longitude']);
        $address = $conn->real_escape_string($_POST['address']);
        
        $conn->query("UPDATE users SET latitude = $latitude, longitude = $longitude, location_address = '$address' WHERE id = $userId");
        
        $check = $conn->query("SELECT id FROM tutor_location WHERE tutor_id = $userId");
        if ($check->num_rows > 0) {
            $conn->query("UPDATE tutor_location SET latitude = $latitude, longitude = $longitude, address = '$address' WHERE tutor_id = $userId");
        } else {
            $conn->query("INSERT INTO tutor_location (tutor_id, latitude, longitude, address) VALUES ($userId, $latitude, $longitude, '$address')");
        }
        
        $_SESSION['tutor_message'] = 'Location updated successfully!';
        header('Location: dashboard_tutor.php');
        exit();
    }
    
    if (isset($_POST['update_profile'])) {
        $fullName = $conn->real_escape_string($_POST['full_name']);
        $phone = $conn->real_escape_string($_POST['phone']);
        $specialization = $conn->real_escape_string($_POST['specialization']);
        $bio = $conn->real_escape_string($_POST['bio']);
        
        $conn->query("UPDATE users SET full_name = '$fullName', phone = '$phone', specialization = '$specialization', bio = '$bio' WHERE id = $userId");
        $_SESSION['tutor_message'] = 'Profile updated!';
        header('Location: dashboard_tutor.php');
        exit();
    }
    
    if (isset($_POST['update_availability'])) {
        $status = $conn->real_escape_string($_POST['availability']);
        $conn->query("UPDATE tutor_location SET availability_status = '$status' WHERE tutor_id = $userId");
        $_SESSION['tutor_message'] = 'Availability updated!';
        header('Location: dashboard_tutor.php');
        exit();
    }
    
    if (isset($_POST['respond_request']) && isset($_POST['request_id']) && isset($_POST['status'])) {
        $requestId = intval($_POST['request_id']);
        $status = $_POST['status'];
        $conn->query("UPDATE tutor_requests SET status = '$status' WHERE id = $requestId AND tutor_id = $userId");
        $_SESSION['tutor_message'] = 'Request ' . $status . '!';
        header('Location: dashboard_tutor.php');
        exit();
    }
    
    if (isset($_POST['send_message'])) {
        $receiverId = intval($_POST['receiver_id']);
        $message = $conn->real_escape_string($_POST['message']);
        $conn->query("INSERT INTO messages (sender_id, receiver_id, message) VALUES ($userId, $receiverId, '$message')");
        $_SESSION['tutor_message'] = 'Message sent!';
        header('Location: dashboard_tutor.php');
        exit();
    }
    
    if (isset($_POST['schedule_session'])) {
        $studentId = intval($_POST['student_id']);
        $title = $conn->real_escape_string($_POST['title']);
        $description = $conn->real_escape_string($_POST['description']);
        $scheduled_at = $conn->real_escape_string($_POST['scheduled_at']);
        $duration = intval($_POST['duration'] ?? 60);
        
        $conn->query("INSERT INTO sessions (tutor_id, student_id, title, description, scheduled_at, duration, status) 
                      VALUES ($userId, $studentId, '$title', '$description', '$scheduled_at', $duration, 'scheduled')");
        $_SESSION['tutor_message'] = 'Session scheduled successfully!';
        header('Location: dashboard_tutor.php');
        exit();
    }
}

// Get tutor stats
$totalCourses = $conn->query("SELECT COUNT(*) as count FROM courses WHERE tutor_id = $userId")->fetch_assoc()['count'] ?? 0;
$totalStudents = $conn->query("SELECT COUNT(DISTINCT e.student_id) as count FROM enrollments e JOIN courses c ON e.course_id = c.id WHERE c.tutor_id = $userId")->fetch_assoc()['count'] ?? 0;
$upcomingSessions = $conn->query("SELECT COUNT(*) as count FROM sessions WHERE tutor_id = $userId AND status = 'scheduled' AND scheduled_at > NOW()")->fetch_assoc()['count'] ?? 0;
$pendingRequests = $conn->query("SELECT COUNT(*) as count FROM tutor_requests WHERE tutor_id = $userId AND status = 'pending'")->fetch_assoc()['count'] ?? 0;
$totalEarnings = $conn->query("SELECT SUM(amount) as total FROM payments WHERE user_id = $userId AND status = 'completed'")->fetch_assoc()['total'] ?? 0;
$averageRating = $conn->query("SELECT AVG(rating) as avg FROM reviews WHERE tutor_id = $userId")->fetch_assoc()['avg'] ?? 0;

// Get data
$courses = $conn->query("SELECT c.*, COUNT(e.id) as student_count FROM courses c LEFT JOIN enrollments e ON c.id = e.course_id WHERE c.tutor_id = $userId GROUP BY c.id ORDER BY c.created_at DESC");
$requests = $conn->query("SELECT tr.*, u.full_name as student_name, u.email as student_email FROM tutor_requests tr JOIN users u ON tr.student_id = u.id WHERE tr.tutor_id = $userId AND tr.status = 'pending' ORDER BY tr.created_at DESC");
$sessions = $conn->query("SELECT s.*, u.full_name as student_name FROM sessions s LEFT JOIN users u ON s.student_id = u.id WHERE s.tutor_id = $userId AND s.status = 'scheduled' AND s.scheduled_at > NOW() ORDER BY s.scheduled_at ASC LIMIT 5");
$messages = $conn->query("SELECT m.*, u.full_name as sender_name FROM messages m JOIN users u ON m.sender_id = u.id WHERE m.receiver_id = $userId ORDER BY m.created_at DESC LIMIT 5");
$students = $conn->query("SELECT DISTINCT u.id, u.full_name, u.email, COUNT(e.id) as courses_enrolled FROM enrollments e JOIN users u ON e.student_id = u.id JOIN courses c ON e.course_id = c.id WHERE c.tutor_id = $userId GROUP BY u.id ORDER BY e.enrolled_at DESC LIMIT 10");
$location = $conn->query("SELECT * FROM tutor_location WHERE tutor_id = $userId")->fetch_assoc();

$tutorMessage = $_SESSION['tutor_message'] ?? '';
unset($_SESSION['tutor_message']);

$activeTab = isset($_GET['tab']) ? $_GET['tab'] : 'dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tutor Dashboard | StudyNight 2026</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background: #0a0f1e; color: #f1f5f9; font-family: Arial, sans-serif; min-height: 100vh; }
        .glass-card { background: rgba(255,255,255,0.03); backdrop-filter: blur(20px); border: 1px solid rgba(255,255,255,0.06); border-radius: 16px; padding: 20px; }
        .sidebar { width: 220px; min-height: 100vh; background: rgba(255,255,255,0.02); border-right: 1px solid rgba(255,255,255,0.06); padding: 20px; position: fixed; top: 0; left: 0; overflow-y: auto; z-index: 100; }
        .sidebar-item { padding: 10px 14px; border-radius: 10px; transition: 0.3s; cursor: pointer; display: flex; align-items: center; gap: 10px; color: #94a3b8; text-decoration: none; margin-bottom: 2px; font-size: 14px; }
        .sidebar-item:hover { background: rgba(255,255,255,0.05); color: white; }
        .sidebar-item.active { background: rgba(26,115,232,0.1); color: #60a5fa; }
        .badge { padding: 2px 10px; border-radius: 9999px; font-size: 11px; font-weight: 600; }
        .badge-active { background: rgba(16,185,129,0.15); color: #10b981; }
        .badge-pending { background: rgba(251,191,36,0.15); color: #fbbf24; }
        .badge-tutor { background: rgba(96,165,250,0.2); color: #60a5fa; }
        .badge-danger { background: rgba(239,68,68,0.15); color: #ef4444; }
        .main-content { margin-left: 220px; padding: 24px; }
        .btn-primary { background: linear-gradient(135deg, #1a73e8, #7c3aed); padding: 10px 20px; border: none; border-radius: 10px; color: white; font-weight: 600; cursor: pointer; font-family: Arial, sans-serif; transition: 0.3s; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 30px rgba(26,115,232,0.3); }
        .btn-success { background: #10b981; padding: 6px 16px; border: none; border-radius: 8px; color: white; font-weight: 600; cursor: pointer; transition: 0.3s; font-size: 13px; }
        .btn-success:hover { background: #059669; }
        .btn-danger { background: #ef4444; padding: 6px 16px; border: none; border-radius: 8px; color: white; font-weight: 600; cursor: pointer; transition: 0.3s; font-size: 13px; }
        .btn-danger:hover { background: #dc2626; }
        .message-success { background: rgba(16,185,129,0.15); border: 1px solid rgba(16,185,129,0.3); color: #10b981; padding: 12px 16px; border-radius: 12px; margin-bottom: 16px; }
        .section { display: none; }
        .section.active { display: block; }
        .input-field { width: 100%; padding: 12px 16px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.08); border-radius: 12px; color: #f1f5f9; font-size: 15px; outline: none; transition: 0.3s; font-family: Arial, sans-serif; }
        .input-field:focus { border-color: #1a73e8; box-shadow: 0 0 0 3px rgba(26,115,232,0.1); }
        select.input-field { appearance: none; }
        select.input-field option { background: #1a1a2e; color: white; }
        textarea.input-field { resize: vertical; min-height: 80px; }
        .modal { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.7); backdrop-filter: blur(10px); z-index: 1000; align-items: center; justify-content: center; }
        .modal.active { display: flex; }
        .modal-content { max-width: 500px; width: 90%; max-height: 90vh; overflow-y: auto; }
        .profile-avatar { width: 80px; height: 80px; border-radius: 50%; background: linear-gradient(135deg, #1a73e8, #7c3aed); display: flex; align-items: center; justify-content: center; font-size: 32px; color: white; }
        .grid-cols-4 { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; }
        .grid-cols-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; }
        .grid-cols-2 { display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px; }
        .flex { display: flex; }
        .items-center { align-items: center; }
        .justify-between { justify-content: space-between; }
        .gap-2 { gap: 8px; }
        .gap-3 { gap: 12px; }
        .gap-4 { gap: 16px; }
        .text-center { text-align: center; }
        .text-sm { font-size: 14px; }
        .text-xs { font-size: 12px; }
        .text-2xl { font-size: 24px; font-weight: bold; }
        .text-3xl { font-size: 30px; font-weight: bold; }
        .text-white { color: #f1f5f9; }
        .text-gray-400 { color: #94a3b8; }
        .text-gray-500 { color: #64748b; }
        .text-gray-600 { color: #64748b; }
        .text-yellow-400 { color: #fbbf24; }
        .text-green-400 { color: #10b981; }
        .text-red-400 { color: #ef4444; }
        .p-3 { padding: 12px; }
        .p-4 { padding: 16px; }
        .p-6 { padding: 24px; }
        .mt-4 { margin-top: 16px; }
        .mt-6 { margin-top: 24px; }
        .mt-8 { margin-top: 32px; }
        .mb-4 { margin-bottom: 16px; }
        .mb-8 { margin-bottom: 32px; }
        .bg-white\/5 { background: rgba(255,255,255,0.05); }
        .rounded-xl { border-radius: 12px; }
        .rounded-lg { border-radius: 8px; }
        .border { border: 1px solid rgba(255,255,255,0.06); }
        .border-yellow-500\/20 { border-color: rgba(251,191,36,0.2); }
        .ml-auto { margin-left: auto; }
        .w-full { width: 100%; }
        .col-span-2 { grid-column: span 2; }
        .space-y-3 > * + * { margin-top: 12px; }
        .space-y-4 > * + * { margin-top: 16px; }
        .text-2xl { font-size: 24px; font-weight: bold; }
        .text-3xl { font-size: 30px; font-weight: bold; }
        .text-xl { font-size: 20px; font-weight: bold; }
        .transition-all { transition: all 0.3s ease; }
        .hover\:border-blue-500\/30:hover { border-color: rgba(96,165,250,0.3); }
    </style>
</head>
<body>
<!-- Sidebar -->
<div class="sidebar">
    <div class="flex items-center gap-3 mb-8">
        <div style="width: 40px; height: 40px; background: linear-gradient(135deg, #1a73e8, #7c3aed); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: white; font-size: 20px;">📚</div>
        <span style="font-size: 18px; font-weight: bold; color: white;">StudyNight</span>
    </div>
    
    <a href="?tab=dashboard" class="sidebar-item <?php echo $activeTab == 'dashboard' ? 'active' : ''; ?>">
        📊 Dashboard
    </a>
    <a href="?tab=courses" class="sidebar-item <?php echo $activeTab == 'courses' ? 'active' : ''; ?>">
        📚 My Courses
        <span class="badge badge-active ml-auto"><?php echo $totalCourses; ?></span>
    </a>
    <a href="?tab=requests" class="sidebar-item <?php echo $activeTab == 'requests' ? 'active' : ''; ?>">
        📥 Requests
        <span class="badge badge-pending ml-auto"><?php echo $pendingRequests; ?></span>
    </a>
    <a href="?tab=sessions" class="sidebar-item <?php echo $activeTab == 'sessions' ? 'active' : ''; ?>">
        📅 Sessions
        <span class="badge badge-active ml-auto"><?php echo $upcomingSessions; ?></span>
    </a>
    <a href="?tab=students" class="sidebar-item <?php echo $activeTab == 'students' ? 'active' : ''; ?>">
        👨‍🎓 Students
        <span class="badge badge-active ml-auto"><?php echo $totalStudents; ?></span>
    </a>
    <a href="?tab=messages" class="sidebar-item <?php echo $activeTab == 'messages' ? 'active' : ''; ?>">
        💬 Messages
    </a>
    <a href="?tab=location" class="sidebar-item <?php echo $activeTab == 'location' ? 'active' : ''; ?>">
        📍 Location
    </a>
    <a href="?tab=profile" class="sidebar-item <?php echo $activeTab == 'profile' ? 'active' : ''; ?>">
        👤 Profile
    </a>
    <a href="?tab=earnings" class="sidebar-item <?php echo $activeTab == 'earnings' ? 'active' : ''; ?>">
        💰 Earnings
    </a>
    <a href="?tab=settings" class="sidebar-item <?php echo $activeTab == 'settings' ? 'active' : ''; ?>">
        ⚙️ Settings
    </a>

    <div style="margin-top: auto; padding-top: 20px; border-top: 1px solid rgba(255,255,255,0.06);">
        <div class="flex items-center gap-3 p-3 rounded-xl bg-white/5">
            <div style="width: 36px; height: 36px; border-radius: 50%; background: rgba(96,165,250,0.2); display: flex; align-items: center; justify-content: center; color: #60a5fa;">👤</div>
            <div>
                <p style="font-size: 14px; font-weight: 600; color: white;"><?php echo htmlspecialchars($full_name); ?></p>
                <p style="font-size: 11px; color: #94a3b8;">Tutor</p>
            </div>
            <a href="logout.php" style="margin-left: auto; color: #ef4444; text-decoration: none; font-size: 13px;">Logout</a>
        </div>
        <div style="text-align: center; font-size: 11px; color: #64748b; margin-top: 12px;">© 2026 StudyNight</div>
    </div>
</div>

<!-- Main Content -->
<div class="main-content">
    <div class="flex justify-between items-center mb-8">
        <div>
            <h1 class="text-3xl text-white">Tutor Dashboard</h1>
            <p class="text-gray-400">Welcome back, <?php echo htmlspecialchars($full_name); ?>! 👋</p>
        </div>
        <div class="flex gap-2">
            <span class="badge badge-tutor">Tutor</span>
            <?php if ($location && $location['availability_status'] === 'available'): ?>
            <span class="badge badge-active">🟢 Available</span>
            <?php elseif ($location && $location['availability_status'] === 'busy'): ?>
            <span class="badge badge-pending">🟡 Busy</span>
            <?php else: ?>
            <span class="badge badge-danger">🔴 Offline</span>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($tutorMessage): ?>
    <div class="message-success"><?php echo htmlspecialchars($tutorMessage); ?></div>
    <?php endif; ?>

    <!-- DASHBOARD -->
    <div class="section <?php echo $activeTab == 'dashboard' ? 'active' : ''; ?>">
        <div class="grid-cols-4 mb-8">
            <div class="glass-card text-center p-6">
                <p class="text-2xl text-white"><?php echo $totalCourses; ?></p>
                <p class="text-sm text-gray-400">My Courses</p>
            </div>
            <div class="glass-card text-center p-6">
                <p class="text-2xl text-white"><?php echo $totalStudents; ?></p>
                <p class="text-sm text-gray-400">Students</p>
            </div>
            <div class="glass-card text-center p-6 border-yellow-500/20">
                <p class="text-2xl text-yellow-400"><?php echo $pendingRequests; ?></p>
                <p class="text-sm text-gray-400">Pending Requests</p>
            </div>
            <div class="glass-card text-center p-6">
                <p class="text-2xl text-white"><?php echo $upcomingSessions; ?></p>
                <p class="text-sm text-gray-400">Upcoming Sessions</p>
            </div>
        </div>

        <div class="grid-cols-4 mb-8">
            <button class="glass-card p-4 text-center transition-all hover:border-blue-500/30" onclick="openModal('addCourseModal')">
                <div style="font-size: 32px;">➕</div>
                <p class="text-sm text-white mt-2">Create Course</p>
            </button>
            <a href="?tab=requests" class="glass-card p-4 text-center transition-all hover:border-blue-500/30" style="text-decoration: none;">
                <div style="font-size: 32px;">📥</div>
                <p class="text-sm text-white mt-2">View Requests</p>
                <?php if ($pendingRequests > 0): ?>
                <span class="badge badge-pending mt-1"><?php echo $pendingRequests; ?> pending</span>
                <?php endif; ?>
            </a>
            <button class="glass-card p-4 text-center transition-all hover:border-blue-500/30" onclick="openModal('scheduleSessionModal')">
                <div style="font-size: 32px;">📅</div>
                <p class="text-sm text-white mt-2">Schedule Session</p>
            </button>
            <a href="?tab=profile" class="glass-card p-4 text-center transition-all hover:border-blue-500/30" style="text-decoration: none;">
                <div style="font-size: 32px;">👤</div>
                <p class="text-sm text-white mt-2">My Profile</p>
            </a>
        </div>

        <div class="grid-cols-2">
            <div class="glass-card">
                <h2 class="text-lg font-bold text-white mb-4">Upcoming Sessions</h2>
                <?php if ($sessions && $sessions->num_rows > 0): ?>
                <div class="space-y-3">
                    <?php while($row = $sessions->fetch_assoc()): ?>
                    <div class="flex justify-between items-center p-3 bg-white/5 rounded-xl">
                        <div>
                            <p class="text-sm font-semibold text-white"><?php echo htmlspecialchars($row['title']); ?></p>
                            <p class="text-xs text-gray-400">With <?php echo htmlspecialchars($row['student_name'] ?? 'Student'); ?></p>
                            <p class="text-xs text-gray-500"><?php echo date('M d, Y', strtotime($row['scheduled_at'])); ?></p>
                        </div>
                        <span class="badge badge-active">Scheduled</span>
                    </div>
                    <?php endwhile; ?>
                </div>
                <?php else: ?>
                <p class="text-gray-400 text-center py-4">No upcoming sessions</p>
                <?php endif; ?>
            </div>
            <div class="glass-card">
                <h2 class="text-lg font-bold text-white mb-4">Recent Messages</h2>
                <?php if ($messages && $messages->num_rows > 0): ?>
                <div class="space-y-3">
                    <?php while($row = $messages->fetch_assoc()): ?>
                    <div class="flex items-center gap-3 p-3 bg-white/5 rounded-xl">
                        <div style="width: 32px; height: 32px; border-radius: 50%; background: rgba(167,139,250,0.2); display: flex; align-items: center; justify-content: center; color: #a78bfa;">👤</div>
                        <div class="flex-1">
                            <p class="text-sm font-semibold text-white"><?php echo htmlspecialchars($row['sender_name']); ?></p>
                            <p class="text-xs text-gray-400"><?php echo htmlspecialchars(substr($row['message'], 0, 40)); if (strlen($row['message']) > 40) echo '...'; ?></p>
                        </div>
                        <span class="text-xs text-gray-500"><?php echo date('M d', strtotime($row['created_at'])); ?></span>
                    </div>
                    <?php endwhile; ?>
                </div>
                <?php else: ?>
                <p class="text-gray-400 text-center py-4">No messages</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- COURSES -->
    <div class="section <?php echo $activeTab == 'courses' ? 'active' : ''; ?>">
        <div class="glass-card">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-lg font-bold text-white">My Courses</h2>
                <button class="btn-primary text-sm" onclick="openModal('addCourseModal')">+ Add Course</button>
            </div>
            <?php if ($courses && $courses->num_rows > 0): ?>
            <div class="grid-cols-3">
                <?php while($row = $courses->fetch_assoc()): ?>
                <div class="bg-white/5 p-4 rounded-xl border border-transparent transition-all hover:border-blue-500/30">
                    <h3 class="font-semibold text-white"><?php echo htmlspecialchars($row['title']); ?></h3>
                    <p class="text-sm text-gray-400 mt-1"><?php echo htmlspecialchars(substr($row['description'], 0, 50)); if (strlen($row['description']) > 50) echo '...'; ?></p>
                    <div class="flex justify-between mt-3 text-sm">
                        <span class="text-green-400">$<?php echo number_format($row['price'], 2); ?></span>
                        <span class="text-gray-400"><?php echo $row['student_count'] ?? 0; ?> students</span>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <p class="text-gray-400 text-center py-4">📚 You haven't created any courses yet</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- REQUESTS -->
    <div class="section <?php echo $activeTab == 'requests' ? 'active' : ''; ?>">
        <div class="glass-card">
            <h2 class="text-lg font-bold text-white mb-4">Student Requests</h2>
            <?php if ($requests && $requests->num_rows > 0): ?>
                <?php while($row = $requests->fetch_assoc()): ?>
                <div class="bg-white/5 p-4 rounded-xl mb-3">
                    <div class="flex justify-between items-start">
                        <div>
                            <h3 class="font-semibold text-white"><?php echo htmlspecialchars($row['student_name']); ?></h3>
                            <p class="text-sm text-gray-400">📧 <?php echo htmlspecialchars($row['student_email']); ?></p>
                            <p class="text-sm text-gray-400 mt-2">💬 <?php echo htmlspecialchars($row['message']); ?></p>
                        </div>
                        <div class="flex gap-2">
                            <form method="POST">
                                <input type="hidden" name="request_id" value="<?php echo $row['id']; ?>">
                                <input type="hidden" name="status" value="accepted">
                                <button type="submit" name="respond_request" class="btn-success">✅ Accept</button>
                            </form>
                            <form method="POST">
                                <input type="hidden" name="request_id" value="<?php echo $row['id']; ?>">
                                <input type="hidden" name="status" value="rejected">
                                <button type="submit" name="respond_request" class="btn-danger">❌ Reject</button>
                            </form>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
            <p class="text-gray-400 text-center py-4">📭 No pending requests</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- SESSIONS -->
    <div class="section <?php echo $activeTab == 'sessions' ? 'active' : ''; ?>">
        <div class="glass-card">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-lg font-bold text-white">All Sessions</h2>
                <button class="btn-primary text-sm" onclick="openModal('scheduleSessionModal')">+ Schedule</button>
            </div>
            <?php if ($sessions && $sessions->num_rows > 0): ?>
            <div class="space-y-3">
                <?php while($row = $sessions->fetch_assoc()): ?>
                <div class="flex justify-between items-center p-3 bg-white/5 rounded-xl">
                    <div>
                        <p class="text-sm font-semibold text-white"><?php echo htmlspecialchars($row['title']); ?></p>
                        <p class="text-xs text-gray-400">With <?php echo htmlspecialchars($row['student_name'] ?? 'Student'); ?></p>
                        <p class="text-xs text-gray-500"><?php echo date('M d, Y', strtotime($row['scheduled_at'])); ?></p>
                    </div>
                    <span class="badge badge-active">Scheduled</span>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <p class="text-gray-400 text-center py-4">No sessions scheduled</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- STUDENTS -->
    <div class="section <?php echo $activeTab == 'students' ? 'active' : ''; ?>">
        <div class="glass-card">
            <h2 class="text-lg font-bold text-white mb-4">My Students</h2>
            <?php if ($students && $students->num_rows > 0): ?>
            <div class="grid-cols-3">
                <?php while($row = $students->fetch_assoc()): ?>
                <div class="bg-white/5 p-4 rounded-xl">
                    <div class="flex items-center gap-3">
                        <div style="width: 48px; height: 48px; border-radius: 50%; background: rgba(52,211,153,0.2); display: flex; align-items: center; justify-content: center; color: #34d399;">👤</div>
                        <div>
                            <h3 class="font-semibold text-white"><?php echo htmlspecialchars($row['full_name']); ?></h3>
                            <p class="text-sm text-gray-400"><?php echo htmlspecialchars($row['email']); ?></p>
                            <span class="badge badge-active"><?php echo $row['courses_enrolled']; ?> courses</span>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <p class="text-gray-400 text-center py-4">No students enrolled yet</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- MESSAGES -->
    <div class="section <?php echo $activeTab == 'messages' ? 'active' : ''; ?>">
        <div class="glass-card">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-lg font-bold text-white">Messages</h2>
                <button class="btn-primary text-sm" onclick="openModal('sendMessageModal')">+ Send Message</button>
            </div>
            <?php if ($messages && $messages->num_rows > 0): ?>
            <div class="space-y-3">
                <?php while($row = $messages->fetch_assoc()): ?>
                <div class="flex items-center gap-3 p-3 bg-white/5 rounded-xl">
                    <div style="width: 40px; height: 40px; border-radius: 50%; background: rgba(167,139,250,0.2); display: flex; align-items: center; justify-content: center; color: #a78bfa;">👤</div>
                    <div class="flex-1">
                        <p class="text-sm font-semibold text-white"><?php echo htmlspecialchars($row['sender_name']); ?></p>
                        <p class="text-sm text-gray-400"><?php echo htmlspecialchars($row['message']); ?></p>
                    </div>
                    <span class="text-xs text-gray-500"><?php echo date('M d, Y', strtotime($row['created_at'])); ?></span>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <p class="text-gray-400 text-center py-4">No messages</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- LOCATION -->
    <div class="section <?php echo $activeTab == 'location' ? 'active' : ''; ?>">
        <div class="glass-card">
            <h2 class="text-lg font-bold text-white mb-4">Your Location</h2>
            <p class="text-sm text-gray-400 mb-4">📍 Set your location so students can find you</p>
            <form method="POST">
                <div class="grid-cols-2">
                    <div>
                        <label class="text-sm text-gray-400 block mb-1">Address</label>
                        <input type="text" name="address" class="input-field" placeholder="Your address" value="<?php echo htmlspecialchars($location['address'] ?? ''); ?>">
                    </div>
                    <div>
                        <label class="text-sm text-gray-400 block mb-1">Availability</label>
                        <select name="availability" class="input-field">
                            <option value="available" <?php echo ($location['availability_status'] ?? '') === 'available' ? 'selected' : ''; ?>>Available</option>
                            <option value="busy" <?php echo ($location['availability_status'] ?? '') === 'busy' ? 'selected' : ''; ?>>Busy</option>
                            <option value="offline" <?php echo ($location['availability_status'] ?? '') === 'offline' ? 'selected' : ''; ?>>Offline</option>
                        </select>
                    </div>
                </div>
                <input type="hidden" name="latitude" value="-6.7924">
                <input type="hidden" name="longitude" value="39.2083">
                <button type="submit" name="update_location" class="btn-primary mt-4">Save Location</button>
            </form>
            <?php if ($location && $location['latitude']): ?>
            <div class="mt-4 p-3 bg-green-500/10 border border-green-500/20 rounded-xl">
                <p class="text-green-400">✅ Location set!</p>
                <p class="text-sm text-gray-400">Address: <?php echo htmlspecialchars($location['address'] ?? 'N/A'); ?></p>
                <p class="text-sm text-gray-400">Status: <?php echo ucfirst($location['availability_status'] ?? 'available'); ?></p>
            </div>
            <?php else: ?>
            <div class="mt-4 p-3 bg-yellow-500/10 border border-yellow-500/20 rounded-xl">
                <p class="text-yellow-400">⚠️ Location not set. Please set your location above.</p>
            </div>
            <?php endif; ?>
            
            <form method="POST" class="mt-4">
                <div class="flex items-center gap-4 p-3 bg-white/5 rounded-xl">
                    <span class="text-sm text-gray-400">Update Availability:</span>
                    <select name="availability" class="input-field" style="width: auto; min-width: 150px;">
                        <option value="available" <?php echo ($location['availability_status'] ?? '') === 'available' ? 'selected' : ''; ?>>🟢 Available</option>
                        <option value="busy" <?php echo ($location['availability_status'] ?? '') === 'busy' ? 'selected' : ''; ?>>🟡 Busy</option>
                        <option value="offline" <?php echo ($location['availability_status'] ?? '') === 'offline' ? 'selected' : ''; ?>>🔴 Offline</option>
                    </select>
                    <button type="submit" name="update_availability" class="btn-primary">Update Status</button>
                </div>
            </form>
        </div>
    </div>

    <!-- PROFILE -->
    <div class="section <?php echo $activeTab == 'profile' ? 'active' : ''; ?>">
        <div class="glass-card">
            <h2 class="text-lg font-bold text-white mb-4">My Profile</h2>
            <form method="POST">
                <div class="flex items-center gap-6 mb-6">
                    <div class="profile-avatar"><?php echo strtoupper(substr($full_name, 0, 1)); ?></div>
                    <div>
                        <p class="text-xl font-bold text-white"><?php echo htmlspecialchars($full_name); ?></p>
                        <p class="text-gray-400"><?php echo htmlspecialchars($email); ?></p>
                        <span class="badge badge-tutor">Tutor</span>
                    </div>
                </div>
                <div class="grid-cols-2">
                    <div>
                        <label class="text-sm text-gray-400 block mb-1">Full Name</label>
                        <input type="text" name="full_name" class="input-field" value="<?php echo htmlspecialchars($full_name); ?>">
                    </div>
                    <div>
                        <label class="text-sm text-gray-400 block mb-1">Email</label>
                        <input type="email" class="input-field" value="<?php echo htmlspecialchars($email); ?>" disabled>
                    </div>
                    <div>
                        <label class="text-sm text-gray-400 block mb-1">Phone</label>
                        <input type="text" name="phone" class="input-field" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                    </div>
                    <div>
                        <label class="text-sm text-gray-400 block mb-1">Specialization</label>
                        <input type="text" name="specialization" class="input-field" value="<?php echo htmlspecialchars($user['specialization'] ?? ''); ?>">
                    </div>
                    <div class="col-span-2">
                        <label class="text-sm text-gray-400 block mb-1">Bio</label>
                        <textarea name="bio" rows="4" class="input-field" placeholder="Tell students about yourself..."><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                    </div>
                </div>
                <button type="submit" name="update_profile" class="btn-primary mt-4">Update Profile</button>
            </form>
        </div>
    </div>

    <!-- EARNINGS -->
    <div class="section <?php echo $activeTab == 'earnings' ? 'active' : ''; ?>">
        <div class="glass-card">
            <h2 class="text-lg font-bold text-white mb-4">Earnings Overview</h2>
            <div class="grid-cols-3 mb-6">
                <div class="bg-white/5 p-4 rounded-xl text-center">
                    <p class="text-2xl font-bold text-green-400">$<?php echo number_format($totalEarnings, 2); ?></p>
                    <p class="text-sm text-gray-400">Total Earnings</p>
                </div>
                <div class="bg-white/5 p-4 rounded-xl text-center">
                    <p class="text-2xl font-bold text-white"><?php echo $upcomingSessions; ?></p>
                    <p class="text-sm text-gray-400">Upcoming Sessions</p>
                </div>
                <div class="bg-white/5 p-4 rounded-xl text-center">
                    <p class="text-2xl font-bold text-yellow-400"><?php echo number_format($averageRating, 1); ?></p>
                    <p class="text-sm text-gray-400">⭐ Average Rating</p>
                </div>
            </div>
            <p class="text-gray-400 text-center py-4">Payment history will appear here as you complete sessions.</p>
        </div>
    </div>

    <!-- SETTINGS -->
    <div class="section <?php echo $activeTab == 'settings' ? 'active' : ''; ?>">
        <div class="glass-card">
            <h2 class="text-lg font-bold text-white mb-4">Settings</h2>
            <div class="space-y-4">
                <div class="flex justify-between items-center p-3 bg-white/5 rounded-xl">
                    <div>
                        <p class="text-white">Accept New Students</p>
                        <p class="text-sm text-gray-400">Allow new students to request sessions</p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" class="sr-only peer" checked>
                        <div class="w-11 h-6 bg-gray-700 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                    </label>
                </div>
                <div class="flex justify-between items-center p-3 bg-white/5 rounded-xl">
                    <div>
                        <p class="text-white">Email Notifications</p>
                        <p class="text-sm text-gray-400">Receive email updates about students</p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" class="sr-only peer" checked>
                        <div class="w-11 h-6 bg-gray-700 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                    </label>
                </div>
                <div class="flex justify-between items-center p-3 bg-white/5 rounded-xl">
                    <div>
                        <p class="text-white">Show on Map</p>
                        <p class="text-sm text-gray-400">Display your location to students</p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" class="sr-only peer" checked>
                        <div class="w-11 h-6 bg-gray-700 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                    </label>
                </div>
            </div>
        </div>
    </div>

    <div class="text-center text-xs text-gray-600 mt-8">© 2026 StudyNight. All rights reserved.</div>
</div>

<!-- Add Course Modal -->
<div id="addCourseModal" class="modal">
    <div class="modal-content glass-card">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-xl font-bold text-white">Create New Course</h3>
            <button onclick="closeModal('addCourseModal')" style="color: #94a3b8; background: none; border: none; font-size: 24px; cursor: pointer;">&times;</button>
        </div>
        <form method="POST">
            <div class="space-y-4">
                <div>
                    <label class="text-sm text-gray-400 block mb-1">Course Title *</label>
                    <input type="text" name="title" class="input-field" placeholder="e.g., Advanced Mathematics" required>
                </div>
                <div>
                    <label class="text-sm text-gray-400 block mb-1">Description</label>
                    <textarea name="description" rows="3" class="input-field" placeholder="Course description"></textarea>
                </div>
                <div>
                    <label class="text-sm text-gray-400 block mb-1">Price</label>
                    <input type="number" name="price" class="input-field" placeholder="49.99" step="0.01">
                </div>
                <div>
                    <label class="text-sm text-gray-400 block mb-1">Level</label>
                    <select name="level" class="input-field">
                        <option value="beginner">Beginner</option>
                        <option value="intermediate">Intermediate</option>
                        <option value="advanced">Advanced</option>
                    </select>
                </div>
                <button type="submit" name="add_course" class="btn-primary w-full">Create Course</button>
            </div>
        </form>
    </div>
</div>

<!-- Schedule Session Modal -->
<div id="scheduleSessionModal" class="modal">
    <div class="modal-content glass-card">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-xl font-bold text-white">Schedule Session</h3>
            <button onclick="closeModal('scheduleSessionModal')" style="color: #94a3b8; background: none; border: none; font-size: 24px; cursor: pointer;">&times;</button>
        </div>
        <form method="POST">
            <div class="space-y-4">
                <div>
                    <label class="text-sm text-gray-400 block mb-1">Student ID</label>
                    <input type="number" name="student_id" class="input-field" placeholder="Student ID">
                </div>
                <div>
                    <label class="text-sm text-gray-400 block mb-1">Session Title *</label>
                    <input type="text" name="title" class="input-field" placeholder="Session title" required>
                </div>
                <div>
                    <label class="text-sm text-gray-400 block mb-1">Description</label>
                    <textarea name="description" rows="3" class="input-field" placeholder="Session description"></textarea>
                </div>
                <div>
                    <label class="text-sm text-gray-400 block mb-1">Date & Time *</label>
                    <input type="datetime-local" name="scheduled_at" class="input-field" required>
                </div>
                <div>
                    <label class="text-sm text-gray-400 block mb-1">Duration (minutes)</label>
                    <input type="number" name="duration" class="input-field" placeholder="60" value="60">
                </div>
                <button type="submit" name="schedule_session" class="btn-primary w-full">Schedule Session</button>
            </div>
        </form>
    </div>
</div>

<!-- Send Message Modal -->
<div id="sendMessageModal" class="modal">
    <div class="modal-content glass-card">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-xl font-bold text-white">Send Message</h3>
            <button onclick="closeModal('sendMessageModal')" style="color: #94a3b8; background: none; border: none; font-size: 24px; cursor: pointer;">&times;</button>
        </div>
        <form method="POST">
            <div class="space-y-4">
                <div>
                    <label class="text-sm text-gray-400 block mb-1">Recipient ID</label>
                    <input type="number" name="receiver_id" class="input-field" placeholder="Student ID">
                </div>
                <div>
                    <label class="text-sm text-gray-400 block mb-1">Message *</label>
                    <textarea name="message" rows="4" class="input-field" placeholder="Type your message here..." required></textarea>
                </div>
                <button type="submit" name="send_message" class="btn-primary w-full">Send Message</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal(modalId) {
    document.getElementById(modalId).classList.add('active');
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.remove('active');
}

window.onclick = function(event) {
    document.querySelectorAll('.modal').forEach(modal => {
        if (event.target === modal) {
            modal.classList.remove('active');
        }
    });
}
</script>
</body>
</html>