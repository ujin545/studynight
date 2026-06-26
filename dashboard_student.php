<?php
session_start();
require_once 'db.php';

$auth = new Auth($conn);
$user = $auth->checkAuth();

if (!$user || $user['role'] !== 'student') {
    header('Location: login.php');
    exit();
}

$conn = getDBConnection();
$userId = $user['id'];

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['send_request'])) {
        $tutorId = intval($_POST['tutor_id']);
        $message = $conn->real_escape_string($_POST['message']);
        $subject = $conn->real_escape_string($_POST['subject'] ?? '');
        
        // Get or create subject
        $subjectId = null;
        if ($subject) {
            $checkSubject = $conn->query("SELECT id FROM subjects WHERE name = '$subject'");
            if ($checkSubject->num_rows > 0) {
                $subjectId = $checkSubject->fetch_assoc()['id'];
            } else {
                $conn->query("INSERT INTO subjects (name) VALUES ('$subject')");
                $subjectId = $conn->insert_id;
            }
        }
        
        $auth->sendTutorRequest($userId, $tutorId, $message, $subjectId);
        $_SESSION['student_message'] = 'Request sent successfully!';
        header('Location: dashboard_student.php');
        exit();
    }
    
    if (isset($_POST['update_location'])) {
        $latitude = floatval($_POST['latitude']);
        $longitude = floatval($_POST['longitude']);
        $address = $conn->real_escape_string($_POST['address']);
        $auth->updateLocation($userId, $latitude, $longitude, $address);
        $_SESSION['student_message'] = 'Location updated successfully!';
        header('Location: dashboard_student.php');
        exit();
    }
    
    if (isset($_POST['update_profile'])) {
        $fullName = $conn->real_escape_string($_POST['full_name']);
        $phone = $conn->real_escape_string($_POST['phone']);
        $education_level = $conn->real_escape_string($_POST['education_level']);
        $institution = $conn->real_escape_string($_POST['institution']);
        
        $conn->query("UPDATE users SET full_name = '$fullName', phone = '$phone', education_level = '$education_level', institution = '$institution' WHERE id = $userId");
        $_SESSION['student_message'] = 'Profile updated!';
        header('Location: dashboard_student.php');
        exit();
    }
}

// Get student stats
$totalCourses = $conn->query("SELECT COUNT(*) as count FROM enrollments WHERE student_id = $userId")->fetch_assoc()['count'] ?? 0;
$upcomingSessions = $conn->query("SELECT COUNT(*) as count FROM sessions WHERE student_id = $userId AND status = 'scheduled' AND scheduled_at > NOW()")->fetch_assoc()['count'] ?? 0;
$pendingRequests = $conn->query("SELECT COUNT(*) as count FROM tutor_requests WHERE student_id = $userId AND status = 'pending'")->fetch_assoc()['count'] ?? 0;
$completedSessions = $conn->query("SELECT COUNT(*) as count FROM sessions WHERE student_id = $userId AND status = 'completed'")->fetch_assoc()['count'] ?? 0;
$averageProgress = $conn->query("SELECT AVG(progress) as avg FROM enrollments WHERE student_id = $userId")->fetch_assoc()['avg'] ?? 0;

// Get data for tables
$courses = $conn->query("SELECT e.*, c.title, c.description, c.price, c.level, u.full_name as tutor_name, u.id as tutor_id 
                          FROM enrollments e 
                          JOIN courses c ON e.course_id = c.id 
                          JOIN users u ON c.tutor_id = u.id 
                          WHERE e.student_id = $userId 
                          ORDER BY e.enrolled_at DESC");

// Get nearby tutors
$nearbyTutors = [];
if ($user['latitude'] && $user['longitude']) {
    $nearbyTutors = $auth->getNearbyTutors($user['latitude'], $user['longitude'], 20);
}

$myRequests = $auth->getStudentRequests($userId);
$allRequests = $conn->query("SELECT tr.*, u.full_name as tutor_name, u.email as tutor_email FROM tutor_requests tr JOIN users u ON tr.tutor_id = u.id WHERE tr.student_id = $userId ORDER BY tr.created_at DESC");

$sessions = $conn->query("SELECT s.*, u.full_name as tutor_name, u.id as tutor_id 
                          FROM sessions s 
                          JOIN users u ON s.tutor_id = u.id 
                          WHERE s.student_id = $userId AND s.status = 'scheduled' AND s.scheduled_at > NOW() 
                          ORDER BY s.scheduled_at ASC LIMIT 10");

$allSessions = $conn->query("SELECT s.*, u.full_name as tutor_name FROM sessions s JOIN users u ON s.tutor_id = u.id WHERE s.student_id = $userId ORDER BY s.scheduled_at DESC");

$messages = $conn->query("SELECT m.*, u.full_name as sender_name 
                          FROM messages m 
                          JOIN users u ON m.sender_id = u.id 
                          WHERE m.receiver_id = $userId 
                          ORDER BY m.created_at DESC LIMIT 10");

$availableCourses = $conn->query("SELECT c.*, u.full_name as tutor_name, u.id as tutor_id 
                                  FROM courses c 
                                  JOIN users u ON c.tutor_id = u.id 
                                  WHERE c.id NOT IN (SELECT course_id FROM enrollments WHERE student_id = $userId) 
                                  LIMIT 6");

$allAvailableCourses = $conn->query("SELECT c.*, u.full_name as tutor_name, u.id as tutor_id 
                                     FROM courses c 
                                     JOIN users u ON c.tutor_id = u.id 
                                     WHERE c.id NOT IN (SELECT course_id FROM enrollments WHERE student_id = $userId)");

$studentLocation = $user['latitude'] && $user['longitude'];

// Get student message
$studentMessage = $_SESSION['student_message'] ?? '';
unset($_SESSION['student_message']);

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Student Dashboard | StudyNight 2026</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #0a0f1e; color: #f1f5f9; min-height: 100vh; }
        .glass-card { background: rgba(255, 255, 255, 0.03); backdrop-filter: blur(20px); border: 1px solid rgba(255, 255, 255, 0.06); border-radius: 16px; padding: 24px; }
        .stat-card { transition: 0.3s; cursor: pointer; }
        .stat-card:hover { transform: translateY(-4px); border-color: rgba(26, 115, 232, 0.3); }
        .sidebar { width: 260px; min-height: 100vh; background: rgba(255, 255, 255, 0.02); border-right: 1px solid rgba(255, 255, 255, 0.06); padding: 24px; position: fixed; top: 0; left: 0; overflow-y: auto; z-index: 100; }
        .sidebar-item { padding: 12px 16px; border-radius: 12px; transition: 0.3s; cursor: pointer; display: flex; align-items: center; gap: 12px; color: #94a3b8; text-decoration: none; }
        .sidebar-item:hover { background: rgba(255, 255, 255, 0.05); color: #f1f5f9; }
        .sidebar-item.active { background: rgba(26, 115, 232, 0.1); color: #60a5fa; }
        .sidebar-item .badge { margin-left: auto; }
        .main-content { margin-left: 260px; padding: 24px; }
        .badge { padding: 4px 12px; border-radius: 9999px; font-size: 12px; font-weight: 600; }
        .badge-active { background: rgba(16, 185, 129, 0.15); color: #10b981; }
        .badge-pending { background: rgba(251, 191, 36, 0.15); color: #fbbf24; }
        .badge-student { background: rgba(52, 211, 153, 0.2); color: #34d399; }
        .badge-danger { background: rgba(239, 68, 68, 0.15); color: #ef4444; }
        .btn-primary { background: linear-gradient(135deg, #1a73e8, #7c3aed); transition: 0.3s; padding: 10px 20px; border: none; border-radius: 10px; color: white; font-weight: 600; cursor: pointer; font-family: 'Inter', sans-serif; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 30px rgba(26, 115, 232, 0.3); }
        .btn-outline { background: transparent; border: 1px solid rgba(255,255,255,0.1); padding: 8px 16px; border-radius: 8px; color: #f1f5f9; font-weight: 600; cursor: pointer; transition: 0.3s; font-family: 'Inter', sans-serif; }
        .btn-outline:hover { background: rgba(255,255,255,0.05); }
        .message-success { background: rgba(16, 185, 129, 0.15); border: 1px solid rgba(16, 185, 129, 0.3); color: #10b981; padding: 12px 16px; border-radius: 12px; margin-bottom: 16px; }
        .tab-content { display: none; }
        .tab-content.active { display: block; }
        .input-field { width: 100%; padding: 12px 16px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.08); border-radius: 12px; color: #f1f5f9; font-size: 15px; font-family: 'Inter', sans-serif; outline: none; transition: 0.3s; }
        .input-field:focus { border-color: #1a73e8; box-shadow: 0 0 0 3px rgba(26,115,232,0.1); }
        .input-field::placeholder { color: #64748b; }
        textarea.input-field { resize: vertical; min-height: 80px; }
        .modal { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.7); backdrop-filter: blur(10px); z-index: 1000; align-items: center; justify-content: center; }
        .modal.active { display: flex; }
        .modal-content { max-width: 500px; width: 90%; max-height: 90vh; overflow-y: auto; }
        #map { height: 300px; border-radius: 12px; border: 1px solid rgba(255,255,255,0.06); margin-top: 12px; }
        .search-input { background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.06); border-radius: 12px; padding: 10px 16px; color: #f1f5f9; width: 100%; outline: none; transition: 0.3s; }
        .search-input:focus { border-color: #1a73e8; box-shadow: 0 0 0 3px rgba(26,115,232,0.1); }
        .search-input::placeholder { color: #64748b; }
        .tutor-card { transition: 0.3s; cursor: pointer; }
        .tutor-card:hover { transform: translateY(-4px); border-color: rgba(26, 115, 232, 0.3); }
        .progress-bar { height: 6px; background: #1a1a2e; border-radius: 10px; overflow: hidden; }
        .progress-fill { height: 100%; border-radius: 10px; transition: width 0.5s ease; }
        .profile-avatar { width: 80px; height: 80px; border-radius: 50%; background: linear-gradient(135deg, #10b981, #059669); display: flex; align-items: center; justify-content: center; font-size: 32px; color: white; }
        .table-row { border-bottom: 1px solid rgba(255,255,255,0.05); }
        .table-row:hover { background: rgba(255,255,255,0.02); }
    </style>
</head>
<body>
<!-- Sidebar -->
<div class="sidebar">
    <div class="flex items-center gap-3 mb-8">
        <div class="w-10 h-10 bg-gradient-to-r from-blue-500 to-purple-500 rounded-xl flex items-center justify-center">
            <span class="material-symbols-outlined text-white">auto_stories</span>
        </div>
        <span class="text-xl font-bold text-white">StudyNight</span>
    </div>
    
    <div class="space-y-1">
        <a href="#" class="sidebar-item active" onclick="switchTab('dashboard', this)">
            <span class="material-symbols-outlined">dashboard</span> Dashboard
        </a>
        <a href="#" class="sidebar-item" onclick="switchTab('courses', this)">
            <span class="material-symbols-outlined">menu_book</span> My Courses
            <span class="badge badge-active"><?php echo $totalCourses; ?></span>
        </a>
        <a href="#" class="sidebar-item" onclick="switchTab('tutors', this)">
            <span class="material-symbols-outlined">explore</span> Find Tutors
            <span class="badge badge-active"><?php echo count($nearbyTutors); ?></span>
        </a>
        <a href="#" class="sidebar-item" onclick="switchTab('sessions', this)">
            <span class="material-symbols-outlined">event</span> Sessions
            <span class="badge badge-active"><?php echo $upcomingSessions; ?></span>
        </a>
        <a href="#" class="sidebar-item" onclick="switchTab('requests', this)">
            <span class="material-symbols-outlined">outbox</span> My Requests
            <span class="badge badge-pending"><?php echo $pendingRequests; ?></span>
        </a>
        <a href="#" class="sidebar-item" onclick="switchTab('messages', this)">
            <span class="material-symbols-outlined">chat</span> Messages
        </a>
        <a href="#" class="sidebar-item" onclick="switchTab('location', this)">
            <span class="material-symbols-outlined">location_on</span> Location
        </a>
        <a href="#" class="sidebar-item" onclick="switchTab('profile', this)">
            <span class="material-symbols-outlined">account_circle</span> Profile
        </a>
        <a href="#" class="sidebar-item" onclick="switchTab('discover', this)">
            <span class="material-symbols-outlined">explore</span> Discover
        </a>
        <a href="#" class="sidebar-item" onclick="switchTab('settings', this)">
            <span class="material-symbols-outlined">settings</span> Settings
        </a>
    </div>

    <div style="margin-top: auto; padding-top: 24px; border-top: 1px solid rgba(255,255,255,0.06);">
        <div class="flex items-center gap-3 p-3 rounded-xl bg-white/5">
            <div class="w-10 h-10 rounded-full bg-green-500/20 flex items-center justify-center">
                <span class="material-symbols-outlined text-green-400">person</span>
            </div>
            <div>
                <p class="text-sm font-semibold text-white"><?php echo htmlspecialchars($user['full_name'] ?? 'Student'); ?></p>
                <p class="text-xs text-gray-400">Student</p>
            </div>
            <a href="logout.php" class="ml-auto text-red-400 hover:text-red-300 text-sm">Logout</a>
        </div>
        <div class="text-center text-xs text-gray-600 mt-4">© 2026 StudyNight</div>
    </div>
</div>

<!-- Main Content -->
<div class="main-content">
    <div class="flex justify-between items-center mb-8">
        <div>
            <h1 class="text-3xl font-bold text-white">Student Dashboard</h1>
            <p class="text-gray-400 mt-1">Welcome back, <?php echo htmlspecialchars($user['full_name'] ?? 'Student'); ?>!</p>
        </div>
        <span class="badge badge-student">Student</span>
    </div>

    <?php if ($studentMessage): ?>
    <div class="message-success"><?php echo htmlspecialchars($studentMessage); ?></div>
    <?php endif; ?>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        <div class="glass-card stat-card text-center p-6" onclick="switchTab('courses', document.querySelector('.sidebar-item:nth-child(2)'))">
            <p class="text-2xl font-bold text-white"><?php echo $totalCourses; ?></p>
            <p class="text-sm text-gray-400">Enrolled Courses</p>
        </div>
        <div class="glass-card stat-card text-center p-6" onclick="switchTab('sessions', document.querySelector('.sidebar-item:nth-child(4)'))">
            <p class="text-2xl font-bold text-white"><?php echo $upcomingSessions; ?></p>
            <p class="text-sm text-gray-400">Upcoming Sessions</p>
        </div>
        <div class="glass-card stat-card text-center p-6" onclick="switchTab('tutors', document.querySelector('.sidebar-item:nth-child(3)'))">
            <p class="text-2xl font-bold text-yellow-400"><?php echo count($nearbyTutors); ?></p>
            <p class="text-sm text-gray-400">Nearby Tutors</p>
        </div>
        <div class="glass-card stat-card text-center p-6">
            <p class="text-2xl font-bold text-white"><?php echo round($averageProgress); ?>%</p>
            <p class="text-sm text-gray-400">Average Progress</p>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8">
        <button class="glass-card p-4 text-center hover:border-green-500/30 transition-all" onclick="switchTab('courses', document.querySelector('.sidebar-item:nth-child(2)'))">
            <span class="material-symbols-outlined text-green-400 text-3xl">menu_book</span>
            <p class="text-sm text-white mt-2">My Courses</p>
        </button>
        <button class="glass-card p-4 text-center hover:border-green-500/30 transition-all" onclick="switchTab('tutors', document.querySelector('.sidebar-item:nth-child(3)'))">
            <span class="material-symbols-outlined text-blue-400 text-3xl">explore</span>
            <p class="text-sm text-white mt-2">Find Tutors</p>
        </button>
        <button class="glass-card p-4 text-center hover:border-green-500/30 transition-all" onclick="switchTab('sessions', document.querySelector('.sidebar-item:nth-child(4)'))">
            <span class="material-symbols-outlined text-purple-400 text-3xl">event</span>
            <p class="text-sm text-white mt-2">My Sessions</p>
        </button>
        <button class="glass-card p-4 text-center hover:border-green-500/30 transition-all" onclick="switchTab('profile', document.querySelector('.sidebar-item:nth-child(8)'))">
            <span class="material-symbols-outlined text-purple-400 text-3xl">account_circle</span>
            <p class="text-sm text-white mt-2">My Profile</p>
        </button>
    </div>

    <!-- Tab Content -->
    <!-- Dashboard Tab -->
    <div id="tab-dashboard" class="tab-content active">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- My Courses -->
            <div class="glass-card">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-lg font-bold text-white flex items-center gap-2">
                        <span class="material-symbols-outlined text-green-400">menu_book</span>
                        My Courses
                    </h2>
                    <button class="btn-outline text-sm" onclick="switchTab('courses', document.querySelector('.sidebar-item:nth-child(2)'))">View All</button>
                </div>
                <?php if ($courses && $courses->num_rows > 0): ?>
                <div class="space-y-3">
                    <?php 
                    $courses->data_seek(0);
                    $count = 0;
                    while($row = $courses->fetch_assoc() && $count < 3): 
                    $count++;
                    ?>
                    <div class="p-3 bg-white/5 rounded-xl">
                        <h3 class="font-semibold text-white"><?php echo htmlspecialchars($row['title']); ?></h3>
                        <p class="text-xs text-gray-400">By <?php echo htmlspecialchars($row['tutor_name']); ?></p>
                        <div class="mt-2">
                            <div class="flex justify-between text-sm">
                                <span class="text-gray-400">Progress</span>
                                <span class="text-white"><?php echo $row['progress']; ?>%</span>
                            </div>
                            <div class="progress-bar mt-1">
                                <div class="progress-fill bg-green-400" style="width: <?php echo $row['progress']; ?>%"></div>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
                <?php else: ?>
                <p class="text-gray-400 text-center py-4">You haven't enrolled in any courses yet</p>
                <?php endif; ?>
            </div>

            <!-- Upcoming Sessions -->
            <div class="glass-card">
                <h2 class="text-lg font-bold text-white mb-4 flex items-center gap-2">
                    <span class="material-symbols-outlined text-purple-400">event</span>
                    Upcoming Sessions
                </h2>
                <?php if ($sessions && $sessions->num_rows > 0): ?>
                <div class="space-y-3">
                    <?php while($row = $sessions->fetch_assoc()): ?>
                    <div class="flex items-center justify-between p-3 bg-white/5 rounded-xl">
                        <div>
                            <p class="text-sm font-semibold text-white"><?php echo htmlspecialchars($row['title']); ?></p>
                            <p class="text-xs text-gray-400">With <?php echo htmlspecialchars($row['tutor_name']); ?></p>
                            <p class="text-xs text-gray-500"><?php echo date('M d, Y h:i A', strtotime($row['scheduled_at'])); ?></p>
                        </div>
                        <span class="badge badge-active">Scheduled</span>
                    </div>
                    <?php endwhile; ?>
                </div>
                <?php else: ?>
                <p class="text-gray-400 text-center py-4">No upcoming sessions</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- My Courses Tab -->
    <div id="tab-courses" class="tab-content">
        <div class="glass-card">
            <h2 class="text-lg font-bold text-white mb-4 flex items-center gap-2">
                <span class="material-symbols-outlined text-green-400">menu_book</span>
                My Courses
                <span class="badge badge-active"><?php echo $totalCourses; ?></span>
            </h2>
            <?php if ($courses && $courses->num_rows > 0): ?>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <?php 
                $courses->data_seek(0);
                while($row = $courses->fetch_assoc()): 
                ?>
                <div class="bg-white/5 p-4 rounded-xl border border-transparent hover:border-green-500/30 transition-all">
                    <h3 class="font-semibold text-white"><?php echo htmlspecialchars($row['title']); ?></h3>
                    <p class="text-sm text-gray-400 mt-1">By <?php echo htmlspecialchars($row['tutor_name']); ?></p>
                    <div class="mt-3">
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-400">Progress</span>
                            <span class="text-white"><?php echo $row['progress']; ?>%</span>
                        </div>
                        <div class="progress-bar mt-1">
                            <div class="progress-fill bg-green-400" style="width: <?php echo $row['progress']; ?>%"></div>
                        </div>
                    </div>
                    <button class="mt-3 w-full text-sm bg-green-500/20 text-green-400 py-2 rounded-lg hover:bg-green-500/30 transition-all">Continue Learning</button>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <p class="text-gray-400 text-center py-4">📚 You haven't enrolled in any courses yet</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Find Tutors Tab -->
    <div id="tab-tutors" class="tab-content">
        <div class="glass-card">
            <h2 class="text-lg font-bold text-white mb-4 flex items-center gap-2">
                <span class="material-symbols-outlined text-blue-400">explore</span>
                Find Tutors Near You
                <span class="badge badge-active"><?php echo count($nearbyTutors); ?></span>
            </h2>
            
            <?php if ($studentLocation): ?>
            <div id="map"></div>
            <?php else: ?>
            <div class="text-center p-8 bg-yellow-500/10 rounded-xl">
                <span class="material-symbols-outlined text-4xl text-yellow-400">location_off</span>
                <p class="text-yellow-400 mt-2">Please set your location to find nearby tutors</p>
                <button class="btn-primary mt-4" onclick="switchTab('location', document.querySelector('.sidebar-item:nth-child(7)'))">Set Location Now</button>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($nearbyTutors)): ?>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-4">
                <?php foreach($nearbyTutors as $tutor): ?>
                <div class="bg-white/5 p-4 rounded-xl tutor-card border border-transparent hover:border-blue-500/30">
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 rounded-full bg-blue-500/20 flex items-center justify-center">
                            <span class="material-symbols-outlined text-blue-400 text-2xl">school</span>
                        </div>
                        <div>
                            <h3 class="font-semibold text-white"><?php echo htmlspecialchars($tutor['full_name']); ?></h3>
                            <p class="text-sm text-gray-400"><?php echo htmlspecialchars($tutor['specialization'] ?? 'General Tutor'); ?></p>
                        </div>
                    </div>
                    <div class="mt-2 flex justify-between text-sm">
                        <span class="text-gray-400">📍 <?php echo number_format($tutor['distance'], 1); ?> km away</span>
                        <span class="text-yellow-400">⭐ 4.8</span>
                    </div>
                    <div class="flex gap-2 mt-2">
                        <span class="badge <?php echo $tutor['availability_status'] === 'available' ? 'badge-active' : 'badge-pending'; ?>">
                            <?php echo ucfirst($tutor['availability_status']); ?>
                        </span>
                    </div>
                    <button class="mt-3 w-full text-sm bg-blue-500/20 text-blue-400 py-2 rounded-lg hover:bg-blue-500/30 transition-all" onclick="openRequestModal(<?php echo $tutor['id']; ?>, '<?php echo addslashes($tutor['full_name']); ?>')">Request Session</button>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <p class="text-gray-400 text-center py-4">No tutors found nearby</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Sessions Tab -->
    <div id="tab-sessions" class="tab-content">
        <div class="glass-card">
            <h2 class="text-lg font-bold text-white mb-4 flex items-center gap-2">
                <span class="material-symbols-outlined text-purple-400">event</span>
                All Sessions
                <span class="badge badge-active"><?php echo $upcomingSessions; ?></span>
            </h2>
            <?php if ($allSessions && $allSessions->num_rows > 0): ?>
            <div class="space-y-3">
                <?php while($row = $allSessions->fetch_assoc()): ?>
                <div class="flex justify-between items-center p-3 bg-white/5 rounded-xl">
                    <div>
                        <p class="text-sm font-semibold text-white"><?php echo htmlspecialchars($row['title']); ?></p>
                        <p class="text-xs text-gray-400">With <?php echo htmlspecialchars($row['tutor_name']); ?></p>
                        <p class="text-xs text-gray-500"><?php echo date('M d, Y h:i A', strtotime($row['scheduled_at'])); ?></p>
                    </div>
                    <span class="badge <?php echo $row['status'] === 'scheduled' ? 'badge-active' : ($row['status'] === 'completed' ? 'badge-active' : 'badge-pending'); ?>">
                        <?php echo ucfirst($row['status']); ?>
                    </span>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <p class="text-gray-400 text-center py-4">No sessions</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- My Requests Tab -->
    <div id="tab-requests" class="tab-content">
        <div class="glass-card">
            <h2 class="text-lg font-bold text-white mb-4 flex items-center gap-2">
                <span class="material-symbols-outlined text-yellow-400">outbox</span>
                My Requests
                <span class="badge badge-pending"><?php echo $pendingRequests; ?></span>
            </h2>
            <?php if ($allRequests && $allRequests->num_rows > 0): ?>
            <div class="space-y-3">
                <?php while($row = $allRequests->fetch_assoc()): ?>
                <div class="bg-white/5 p-4 rounded-xl">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="font-semibold text-white">To: <?php echo htmlspecialchars($row['tutor_name']); ?></p>
                            <p class="text-sm text-gray-400">📧 <?php echo htmlspecialchars($row['tutor_email']); ?></p>
                            <p class="text-sm text-gray-400 mt-2">💬 <?php echo htmlspecialchars($row['message']); ?></p>
                        </div>
                        <span class="badge <?php echo $row['status'] === 'pending' ? 'badge-pending' : ($row['status'] === 'accepted' ? 'badge-active' : 'badge-danger'); ?>">
                            <?php echo ucfirst($row['status']); ?>
                        </span>
                    </div>
                    <p class="text-xs text-gray-500 mt-2">Requested: <?php echo date('M d, Y h:i A', strtotime($row['created_at'])); ?></p>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <p class="text-gray-400 text-center py-4">No requests sent</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Messages Tab -->
    <div id="tab-messages" class="tab-content">
        <div class="glass-card">
            <h2 class="text-lg font-bold text-white mb-4 flex items-center gap-2">
                <span class="material-symbols-outlined text-purple-400">chat</span>
                Messages
            </h2>
            <?php if ($messages && $messages->num_rows > 0): ?>
            <div class="space-y-3">
                <?php while($row = $messages->fetch_assoc()): ?>
                <div class="flex items-center gap-3 p-3 bg-white/5 rounded-xl">
                    <div class="w-10 h-10 rounded-full bg-purple-500/20 flex items-center justify-center">
                        <span class="material-symbols-outlined text-purple-400">person</span>
                    </div>
                    <div class="flex-1">
                        <p class="text-sm font-semibold text-white"><?php echo htmlspecialchars($row['sender_name']); ?></p>
                        <p class="text-sm text-gray-400"><?php echo htmlspecialchars($row['message']); ?></p>
                    </div>
                    <span class="text-xs text-gray-500"><?php echo date('M d, Y h:i A', strtotime($row['created_at'])); ?></span>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <p class="text-gray-400 text-center py-4">No messages</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Location Tab -->
    <div id="tab-location" class="tab-content">
        <div class="glass-card">
            <h2 class="text-lg font-bold text-white mb-4 flex items-center gap-2">
                <span class="material-symbols-outlined text-blue-400">location_on</span>
                Your Location
            </h2>
            <p class="text-sm text-gray-400 mb-4">Set your location to find nearby tutors</p>
            <form method="POST">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <input type="hidden" name="latitude" id="studentLat" value="<?php echo $user['latitude'] ?? ''; ?>">
                    <input type="hidden" name="longitude" id="studentLng" value="<?php echo $user['longitude'] ?? ''; ?>">
                    <div>
                        <label class="text-sm text-gray-400 block mb-1">Address</label>
                        <input type="text" name="address" id="studentAddress" class="input-field" placeholder="Your address" value="<?php echo htmlspecialchars($user['location_address'] ?? ''); ?>">
                    </div>
                </div>
                <div id="studentMap" style="height: 250px; margin-top: 16px; border-radius: 12px;"></div>
                <div class="flex gap-4 mt-4">
                    <button type="submit" name="update_location" class="btn-primary flex-1">Save Location</button>
                    <button type="button" class="btn-outline" onclick="getCurrentStudentLocation()">📍 Get Current Location</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Profile Tab -->
    <div id="tab-profile" class="tab-content">
        <div class="glass-card">
            <h2 class="text-lg font-bold text-white mb-4 flex items-center gap-2">
                <span class="material-symbols-outlined text-blue-400">account_circle</span>
                My Profile
            </h2>
            <form method="POST">
                <div class="flex items-center gap-6 mb-6">
                    <div class="profile-avatar"><?php echo strtoupper(substr($user['full_name'] ?? 'S', 0, 1)); ?></div>
                    <div>
                        <p class="text-xl font-bold text-white"><?php echo htmlspecialchars($user['full_name'] ?? 'Student'); ?></p>
                        <p class="text-gray-400"><?php echo htmlspecialchars($user['email'] ?? ''); ?></p>
                        <span class="badge badge-student">Student</span>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="text-sm text-gray-400 block mb-1">Full Name</label>
                        <input type="text" name="full_name" class="input-field" value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>">
                    </div>
                    <div>
                        <label class="text-sm text-gray-400 block mb-1">Email</label>
                        <input type="email" class="input-field" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" disabled>
                    </div>
                    <div>
                        <label class="text-sm text-gray-400 block mb-1">Phone</label>
                        <input type="text" name="phone" class="input-field" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                    </div>
                    <div>
                        <label class="text-sm text-gray-400 block mb-1">Education Level</label>
                        <select name="education_level" class="input-field">
                            <option value="">Select Education Level</option>
                            <option value="form_4" <?php echo ($user['education_level'] ?? '') === 'form_4' ? 'selected' : ''; ?>>Form 4 Leaver</option>
                            <option value="form_6" <?php echo ($user['education_level'] ?? '') === 'form_6' ? 'selected' : ''; ?>>Form 6 Leaver</option>
                            <option value="certificate" <?php echo ($user['education_level'] ?? '') === 'certificate' ? 'selected' : ''; ?>>Certificate</option>
                            <option value="diploma" <?php echo ($user['education_level'] ?? '') === 'diploma' ? 'selected' : ''; ?>>Diploma</option>
                            <option value="degree" <?php echo ($user['education_level'] ?? '') === 'degree' ? 'selected' : ''; ?>>Bachelor's Degree</option>
                            <option value="masters" <?php echo ($user['education_level'] ?? '') === 'masters' ? 'selected' : ''; ?>>Master's Degree</option>
                            <option value="phd" <?php echo ($user['education_level'] ?? '') === 'phd' ? 'selected' : ''; ?>>PhD</option>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="text-sm text-gray-400 block mb-1">Institution</label>
                        <input type="text" name="institution" class="input-field" value="<?php echo htmlspecialchars($user['institution'] ?? ''); ?>" placeholder="Your school/university">
                    </div>
                </div>
                <button type="submit" name="update_profile" class="btn-primary mt-4">Update Profile</button>
            </form>
        </div>
    </div>

    <!-- Discover Tab -->
    <div id="tab-discover" class="tab-content">
        <div class="glass-card">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-lg font-bold text-white flex items-center gap-2">
                    <span class="material-symbols-outlined text-blue-400">explore</span>
                    Discover Courses
                </h2>
            </div>
            <?php if ($allAvailableCourses && $allAvailableCourses->num_rows > 0): ?>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <?php while($row = $allAvailableCourses->fetch_assoc()): ?>
                <div class="bg-white/5 p-4 rounded-xl border border-transparent hover:border-blue-500/30 transition-all">
                    <h3 class="font-semibold text-white"><?php echo htmlspecialchars($row['title']); ?></h3>
                    <p class="text-sm text-gray-400 mt-1">By <?php echo htmlspecialchars($row['tutor_name']); ?></p>
                    <p class="text-sm text-gray-500 mt-2"><?php echo htmlspecialchars(substr($row['description'], 0, 60)); if (strlen($row['description']) > 60) echo '...'; ?></p>
                    <div class="flex justify-between mt-3 text-sm">
                        <span class="text-green-400">$<?php echo number_format($row['price'], 2); ?></span>
                        <span class="text-gray-400"><?php echo ucfirst($row['level'] ?? 'beginner'); ?></span>
                    </div>
                    <button class="mt-3 w-full text-sm bg-blue-500/20 text-blue-400 py-2 rounded-lg hover:bg-blue-500/30 transition-all">Enroll Now</button>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <p class="text-gray-400 text-center py-4">No courses available</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Settings Tab -->
    <div id="tab-settings" class="tab-content">
        <div class="glass-card">
            <h2 class="text-lg font-bold text-white mb-4 flex items-center gap-2">
                <span class="material-symbols-outlined text-gray-400">settings</span>
                Student Settings
            </h2>
            <div class="space-y-4">
                <div class="flex justify-between items-center p-3 bg-white/5 rounded-xl">
                    <div>
                        <p class="text-white">Email Notifications</p>
                        <p class="text-sm text-gray-400">Receive email updates about courses</p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" class="sr-only peer" checked>
                        <div class="w-11 h-6 bg-gray-700 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                    </label>
                </div>
                <div class="flex justify-between items-center p-3 bg-white/5 rounded-xl">
                    <div>
                        <p class="text-white">SMS Notifications</p>
                        <p class="text-sm text-gray-400">Receive SMS updates about sessions</p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" class="sr-only peer">
                        <div class="w-11 h-6 bg-gray-700 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                    </label>
                </div>
                <div class="flex justify-between items-center p-3 bg-white/5 rounded-xl">
                    <div>
                        <p class="text-white">Dark Mode</p>
                        <p class="text-sm text-gray-400">Switch to dark theme</p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" class="sr-only peer" checked>
                        <div class="w-11 h-6 bg-gray-700 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                    </label>
                </div>
                <div class="flex justify-between items-center p-3 bg-white/5 rounded-xl">
                    <div>
                        <p class="text-white">Show on Map</p>
                        <p class="text-sm text-gray-400">Display your location to tutors</p>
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

<!-- Request Tutor Modal -->
<div id="requestModal" class="modal">
    <div class="modal-content glass-card">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-xl font-bold text-white">Request Tutor</h3>
            <button onclick="closeModal('requestModal')" class="text-gray-400 hover:text-white text-2xl">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="tutor_id" id="requestTutorId">
            <div class="space-y-4">
                <p class="text-gray-400">Sending request to: <span id="requestTutorName" class="text-white font-semibold"></span></p>
                <div>
                    <label class="text-sm text-gray-400 block mb-1">Message *</label>
                    <textarea name="message" rows="4" class="input-field" placeholder="Why do you want to learn from this tutor?" required></textarea>
                </div>
                <div>
                    <label class="text-sm text-gray-400 block mb-1">Subject (optional)</label>
                    <input type="text" name="subject" class="input-field" placeholder="e.g., Mathematics">
                </div>
                <button type="submit" name="send_request" class="btn-primary w-full">Send Request</button>
            </div>
        </form>
    </div>
</div>

<script>
// Tab Navigation
function switchTab(tabName, element) {
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.remove('active');
    });
    const targetTab = document.getElementById('tab-' + tabName);
    if (targetTab) {
        targetTab.classList.add('active');
    }
    document.querySelectorAll('.sidebar-item').forEach(item => {
        item.classList.remove('active');
    });
    if (element) {
        element.classList.add('active');
    } else {
        document.querySelectorAll('.sidebar-item').forEach(item => {
            if (item.textContent.trim().toLowerCase().includes(tabName)) {
                item.classList.add('active');
            }
        });
    }
    if (tabName === 'location') {
        setTimeout(initStudentMap, 100);
    }
    if (tabName === 'tutors' && document.getElementById('map')) {
        setTimeout(function() {
            if (window.mainMap) {
                window.mainMap.invalidateSize();
            }
        }, 200);
    }
}

// Modal Functions
function openRequestModal(tutorId, tutorName) {
    document.getElementById('requestTutorId').value = tutorId;
    document.getElementById('requestTutorName').textContent = tutorName;
    document.getElementById('requestModal').classList.add('active');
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

// Map Functions
let studentMap, studentMarker;

function initStudentMap(lat = -6.7924, lng = 39.2083) {
    if (document.getElementById('studentMap')) {
        if (studentMap) {
            studentMap.invalidateSize();
            return;
        }
        
        studentMap = L.map('studentMap').setView([lat, lng], 15);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors'
        }).addTo(studentMap);
        
        studentMarker = L.marker([lat, lng], { draggable: true }).addTo(studentMap);
        
        document.getElementById('studentLat').value = lat;
        document.getElementById('studentLng').value = lng;
        
        studentMarker.on('dragend', function(e) {
            const pos = studentMarker.getLatLng();
            document.getElementById('studentLat').value = pos.lat;
            document.getElementById('studentLng').value = pos.lng;
            reverseGeocodeStudent(pos.lat, pos.lng);
        });
    }
}

function reverseGeocodeStudent(lat, lng) {
    fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}`)
        .then(res => res.json())
        .then(data => {
            if (data.display_name) {
                document.getElementById('studentAddress').value = data.display_name;
            }
        })
        .catch(() => {});
}

function getCurrentStudentLocation() {
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
            function(pos) {
                const lat = pos.coords.latitude;
                const lng = pos.coords.longitude;
                if (studentMap) {
                    studentMap.setView([lat, lng], 15);
                    studentMarker.setLatLng([lat, lng]);
                    document.getElementById('studentLat').value = lat;
                    document.getElementById('studentLng').value = lng;
                    reverseGeocodeStudent(lat, lng);
                }
            },
            function() {
                alert('Unable to get location. Please drag the marker to your location.');
            }
        );
    } else {
        alert('Geolocation not supported. Please drag the marker to your location.');
    }
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    switchTab('dashboard', document.querySelector('.sidebar-item.active'));
    
    <?php if ($user['latitude'] && $user['longitude']): ?>
    setTimeout(function() {
        initStudentMap(<?php echo $user['latitude']; ?>, <?php echo $user['longitude']; ?>);
    }, 500);
    <?php endif; ?>
    
    <?php if ($studentLocation && !empty($nearbyTutors)): ?>
    setTimeout(function() {
        if (document.getElementById('map')) {
            window.mainMap = L.map('map').setView([<?php echo $user['latitude']; ?>, <?php echo $user['longitude']; ?>], 12);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors'
            }).addTo(window.mainMap);
            
            L.marker([<?php echo $user['latitude']; ?>, <?php echo $user['longitude']; ?>], {
                icon: L.divIcon({ className: 'custom-icon', html: '📍', iconSize: [30, 30] })
            }).addTo(window.mainMap).bindPopup('You are here');
            
            <?php foreach($nearbyTutors as $tutor): ?>
            L.marker([<?php echo $tutor['latitude']; ?>, <?php echo $tutor['longitude']; ?>])
                .addTo(window.mainMap)
                .bindPopup(`
                    <div style="color: #0a0f1e; padding: 8px;">
                        <strong><?php echo addslashes($tutor['full_name']); ?></strong><br>
                        <?php echo addslashes($tutor['specialization'] ?? 'General Tutor'); ?><br>
                        📍 <?php echo number_format($tutor['distance'], 1); ?> km away
                    </div>
                `);
            <?php endforeach; ?>
        }
    }, 500);
    <?php endif; ?>
});
</script>
</body>
</html>