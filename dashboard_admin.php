<?php
session_start();
require_once 'db.php';

$auth = new Auth($conn);
$user = $auth->checkAuth();

if (!$user || $user['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$conn = getDBConnection();

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Approve/Reject User
    if (isset($_POST['action']) && isset($_POST['user_id'])) {
        $userId = intval($_POST['user_id']);
        $action = $_POST['action'];
        
        if ($action === 'approve') {
            $conn->query("UPDATE users SET status = 'active', is_verified = 1 WHERE id = $userId");
            $conn->query("UPDATE tutor_documents SET verified = 1 WHERE user_id = $userId");
            $conn->query("UPDATE student_certificates SET verified = 1 WHERE user_id = $userId");
            $_SESSION['admin_message'] = 'User approved successfully!';
        } elseif ($action === 'reject') {
            $conn->query("UPDATE users SET status = 'suspended', is_verified = 0 WHERE id = $userId");
            $_SESSION['admin_message'] = 'User rejected!';
        }
        header('Location: dashboard_admin.php');
        exit();
    }
    
    // Delete User
    if (isset($_POST['delete_user'])) {
        $userId = intval($_POST['delete_user']);
        if ($userId != $user['id']) {
            $conn->query("DELETE FROM users WHERE id = $userId");
            $_SESSION['admin_message'] = 'User deleted successfully!';
        } else {
            $_SESSION['admin_message'] = 'You cannot delete yourself!';
        }
        header('Location: dashboard_admin.php');
        exit();
    }
    
    // Add User
    if (isset($_POST['add_user'])) {
        $fullName = $conn->real_escape_string($_POST['full_name']);
        $email = $conn->real_escape_string($_POST['email']);
        $role = $conn->real_escape_string($_POST['role']);
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        
        $conn->query("INSERT INTO users (full_name, email, role, password_hash, status, is_verified, created_at) 
                      VALUES ('$fullName', '$email', '$role', '$password', 'active', 1, NOW())");
        $_SESSION['admin_message'] = 'User added successfully!';
        header('Location: dashboard_admin.php');
        exit();
    }
    
    // Add Course
    if (isset($_POST['add_course'])) {
        $title = $conn->real_escape_string($_POST['title']);
        $description = $conn->real_escape_string($_POST['description']);
        $tutor_id = intval($_POST['tutor_id']);
        $price = floatval($_POST['price']);
        $level = $conn->real_escape_string($_POST['level']);
        
        $conn->query("INSERT INTO courses (tutor_id, title, description, price, level, created_at) 
                      VALUES ($tutor_id, '$title', '$description', $price, '$level', NOW())");
        $_SESSION['admin_message'] = 'Course added successfully!';
        header('Location: dashboard_admin.php');
        exit();
    }
    
    // Settings update
    if (isset($_POST['update_settings'])) {
        // You can add settings update logic here
        $_SESSION['admin_message'] = 'Settings updated successfully!';
        header('Location: dashboard_admin.php');
        exit();
    }
    
    // Respond to tutor request
    if (isset($_POST['request_action']) && isset($_POST['request_id'])) {
        $requestId = intval($_POST['request_id']);
        $status = $_POST['request_action'] === 'accept' ? 'accepted' : 'rejected';
        $conn->query("UPDATE tutor_requests SET status = '$status' WHERE id = $requestId");
        $_SESSION['admin_message'] = 'Request ' . $status . '!';
        header('Location: dashboard_admin.php');
        exit();
    }
}

// Get all data from database
$totalUsers = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'] ?? 0;
$totalTutors = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'tutor'")->fetch_assoc()['count'] ?? 0;
$totalStudents = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'student'")->fetch_assoc()['count'] ?? 0;
$pendingVerifications = $conn->query("SELECT COUNT(*) as count FROM users WHERE status = 'pending'")->fetch_assoc()['count'] ?? 0;
$totalCourses = $conn->query("SELECT COUNT(*) as count FROM courses")->fetch_assoc()['count'] ?? 0;
$totalRequests = $conn->query("SELECT COUNT(*) as count FROM tutor_requests WHERE status = 'pending'")->fetch_assoc()['count'] ?? 0;
$totalMessages = $conn->query("SELECT COUNT(*) as count FROM messages WHERE is_read = 0")->fetch_assoc()['count'] ?? 0;

// Get data for tables
$pendingUsers = $conn->query("SELECT id, full_name, email, role, created_at FROM users WHERE status = 'pending' ORDER BY created_at DESC");
$allUsers = $conn->query("SELECT id, full_name, email, role, status, created_at FROM users ORDER BY created_at DESC");
$tutorsList = $conn->query("SELECT id, full_name, email, specialization, status, is_verified FROM users WHERE role = 'tutor' ORDER BY created_at DESC");
$studentsList = $conn->query("SELECT id, full_name, email, education_level, status FROM users WHERE role = 'student' ORDER BY created_at DESC");
$coursesList = $conn->query("SELECT c.*, u.full_name as tutor_name FROM courses c LEFT JOIN users u ON c.tutor_id = u.id ORDER BY c.created_at DESC");
$tutorRequests = $conn->query("SELECT tr.*, u.full_name as student_name, u.email as student_email FROM tutor_requests tr JOIN users u ON tr.student_id = u.id WHERE tr.status = 'pending' ORDER BY tr.created_at DESC");
$recentMessages = $conn->query("SELECT m.*, u.full_name as sender_name FROM messages m JOIN users u ON m.sender_id = u.id ORDER BY m.created_at DESC LIMIT 5");
$recentUsers = $conn->query("SELECT id, full_name, email, role, status, created_at FROM users ORDER BY created_at DESC LIMIT 5");
$recentCourses = $conn->query("SELECT c.*, u.full_name as tutor_name FROM courses c LEFT JOIN users u ON c.tutor_id = u.id ORDER BY c.created_at DESC LIMIT 5");

// Get tutor options for course dropdown
$tutorOptions = $conn->query("SELECT id, full_name FROM users WHERE role = 'tutor' AND status = 'active'");

// Get admin message
$adminMessage = $_SESSION['admin_message'] ?? '';
unset($_SESSION['admin_message']);

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Admin Dashboard | StudyNight 2026</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #0a0f1e; color: #f1f5f9; min-height: 100vh; }
        .glass-card { background: rgba(255, 255, 255, 0.03); backdrop-filter: blur(20px); border: 1px solid rgba(255, 255, 255, 0.06); border-radius: 16px; padding: 24px; }
        .stat-card { transition: 0.3s; cursor: pointer; }
        .stat-card:hover { transform: translateY(-4px); border-color: rgba(26, 115, 232, 0.3); }
        .sidebar { width: 260px; min-height: 100vh; background: rgba(255, 255, 255, 0.02); border-right: 1px solid rgba(255, 255, 255, 0.06); padding: 24px; position: fixed; top: 0; left: 0; overflow-y: auto; }
        .sidebar-item { padding: 12px 16px; border-radius: 12px; transition: 0.3s; cursor: pointer; display: flex; align-items: center; gap: 12px; color: #94a3b8; text-decoration: none; }
        .sidebar-item:hover { background: rgba(255, 255, 255, 0.05); color: #f1f5f9; }
        .sidebar-item.active { background: rgba(26, 115, 232, 0.1); color: #60a5fa; }
        .sidebar-item .badge { margin-left: auto; }
        .main-content { margin-left: 260px; padding: 24px; }
        .badge { padding: 4px 12px; border-radius: 9999px; font-size: 12px; font-weight: 600; }
        .badge-active { background: rgba(16, 185, 129, 0.15); color: #10b981; }
        .badge-pending { background: rgba(251, 191, 36, 0.15); color: #fbbf24; }
        .badge-admin { background: rgba(167, 139, 250, 0.2); color: #a78bfa; }
        .badge-danger { background: rgba(239, 68, 68, 0.15); color: #ef4444; }
        .badge-tutor { background: rgba(96, 165, 250, 0.2); color: #60a5fa; }
        .badge-student { background: rgba(52, 211, 153, 0.2); color: #34d399; }
        .btn-verify { padding: 6px 16px; border-radius: 8px; border: none; font-weight: 600; cursor: pointer; transition: 0.3s; font-family: 'Inter', sans-serif; }
        .btn-verify-yes { background: #10b981; color: white; }
        .btn-verify-yes:hover { background: #059669; transform: scale(1.05); }
        .btn-verify-no { background: #ef4444; color: white; }
        .btn-verify-no:hover { background: #dc2626; transform: scale(1.05); }
        .btn-delete { background: #dc2626; color: white; padding: 4px 12px; border: none; border-radius: 6px; cursor: pointer; font-size: 12px; transition: 0.3s; }
        .btn-delete:hover { background: #b91c1c; transform: scale(1.05); }
        .btn-primary { background: linear-gradient(135deg, #1a73e8, #7c3aed); transition: 0.3s; padding: 10px 20px; border: none; border-radius: 10px; color: white; font-weight: 600; cursor: pointer; font-family: 'Inter', sans-serif; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 30px rgba(26, 115, 232, 0.3); }
        .btn-outline { background: transparent; border: 1px solid rgba(255,255,255,0.1); padding: 8px 16px; border-radius: 8px; color: #f1f5f9; font-weight: 600; cursor: pointer; transition: 0.3s; font-family: 'Inter', sans-serif; }
        .btn-outline:hover { background: rgba(255,255,255,0.05); }
        .message-success { background: rgba(16, 185, 129, 0.15); border: 1px solid rgba(16, 185, 129, 0.3); color: #10b981; padding: 12px 16px; border-radius: 12px; margin-bottom: 16px; }
        .message-error { background: rgba(239, 68, 68, 0.15); border: 1px solid rgba(239, 68, 68, 0.3); color: #ef4444; padding: 12px 16px; border-radius: 12px; margin-bottom: 16px; }
        .search-input { background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.06); border-radius: 12px; padding: 10px 16px; color: #f1f5f9; width: 100%; outline: none; transition: 0.3s; }
        .search-input:focus { border-color: #1a73e8; box-shadow: 0 0 0 3px rgba(26,115,232,0.1); }
        .search-input::placeholder { color: #64748b; }
        .tab-content { display: none; }
        .tab-content.active { display: block; }
        .table-row { border-bottom: 1px solid rgba(255,255,255,0.05); }
        .table-row:hover { background: rgba(255,255,255,0.02); }
        .modal { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.7); backdrop-filter: blur(10px); z-index: 1000; align-items: center; justify-content: center; }
        .modal.active { display: flex; }
        .modal-content { max-width: 500px; width: 90%; }
        .input-field { width: 100%; padding: 12px 16px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.08); border-radius: 12px; color: #f1f5f9; font-size: 15px; font-family: 'Inter', sans-serif; outline: none; transition: 0.3s; }
        .input-field:focus { border-color: #1a73e8; box-shadow: 0 0 0 3px rgba(26,115,232,0.1); }
        .input-field::placeholder { color: #64748b; }
        select.input-field { appearance: none; }
        select.input-field option { background: #1a1a2e; color: white; }
        textarea.input-field { resize: vertical; min-height: 80px; }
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
        <a href="#" class="sidebar-item active" onclick="showTab('dashboard', this)">
            <span class="material-symbols-outlined">dashboard</span> Dashboard
        </a>
        <a href="#" class="sidebar-item" onclick="showTab('verifications', this)">
            <span class="material-symbols-outlined">verified</span> Verifications
            <span class="badge badge-pending"><?php echo $pendingVerifications; ?></span>
        </a>
        <a href="#" class="sidebar-item" onclick="showTab('users', this)">
            <span class="material-symbols-outlined">people</span> Users
            <span class="badge badge-active"><?php echo $totalUsers; ?></span>
        </a>
        <a href="#" class="sidebar-item" onclick="showTab('tutors', this)">
            <span class="material-symbols-outlined">school</span> Tutors
            <span class="badge badge-active"><?php echo $totalTutors; ?></span>
        </a>
        <a href="#" class="sidebar-item" onclick="showTab('students', this)">
            <span class="material-symbols-outlined">person</span> Students
            <span class="badge badge-active"><?php echo $totalStudents; ?></span>
        </a>
        <a href="#" class="sidebar-item" onclick="showTab('courses', this)">
            <span class="material-symbols-outlined">menu_book</span> Courses
            <span class="badge badge-active"><?php echo $totalCourses; ?></span>
        </a>
        <a href="#" class="sidebar-item" onclick="showTab('requests', this)">
            <span class="material-symbols-outlined">inbox</span> Requests
            <span class="badge badge-pending"><?php echo $totalRequests; ?></span>
        </a>
        <a href="#" class="sidebar-item" onclick="showTab('messages', this)">
            <span class="material-symbols-outlined">chat</span> Messages
            <span class="badge badge-pending"><?php echo $totalMessages; ?></span>
        </a>
        <a href="#" class="sidebar-item" onclick="showTab('settings', this)">
            <span class="material-symbols-outlined">settings</span> Settings
        </a>
    </div>

    <div style="margin-top: auto; padding-top: 24px; border-top: 1px solid rgba(255,255,255,0.06);">
        <div class="flex items-center gap-3 p-3 rounded-xl bg-white/5">
            <div class="w-10 h-10 rounded-full bg-purple-500/20 flex items-center justify-center">
                <span class="material-symbols-outlined text-purple-400">admin_panel_settings</span>
            </div>
            <div>
                <p class="text-sm font-semibold text-white"><?php echo htmlspecialchars($user['full_name'] ?? 'Admin'); ?></p>
                <p class="text-xs text-gray-400">Administrator</p>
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
            <h1 class="text-3xl font-bold text-white">Admin Dashboard</h1>
            <p class="text-gray-400 mt-1">Welcome back, <?php echo htmlspecialchars($user['full_name'] ?? 'Admin'); ?>!</p>
        </div>
        <span class="badge badge-admin">Admin</span>
    </div>

    <?php if ($adminMessage): ?>
    <div class="message-success"><?php echo htmlspecialchars($adminMessage); ?></div>
    <?php endif; ?>

    <!-- Search Bar -->
    <div class="mb-8">
        <div class="flex gap-4">
            <div class="flex-1">
                <input type="text" class="search-input" id="searchInput" placeholder="🔍 Search users, courses, tutors..." onkeyup="searchTable()">
            </div>
            <button class="btn-primary" onclick="searchTable()">Search</button>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4 mb-8">
        <div class="glass-card stat-card text-center p-6" onclick="showTab('users', document.querySelector('.sidebar-item:nth-child(3)'))">
            <p class="text-2xl font-bold text-white"><?php echo $totalUsers; ?></p>
            <p class="text-sm text-gray-400">Total Users</p>
        </div>
        <div class="glass-card stat-card text-center p-6" onclick="showTab('tutors', document.querySelector('.sidebar-item:nth-child(4)'))">
            <p class="text-2xl font-bold text-white"><?php echo $totalTutors; ?></p>
            <p class="text-sm text-gray-400">Tutors</p>
        </div>
        <div class="glass-card stat-card text-center p-6" onclick="showTab('students', document.querySelector('.sidebar-item:nth-child(5)'))">
            <p class="text-2xl font-bold text-white"><?php echo $totalStudents; ?></p>
            <p class="text-sm text-gray-400">Students</p>
        </div>
        <div class="glass-card stat-card text-center p-6 border-yellow-500/20" onclick="showTab('verifications', document.querySelector('.sidebar-item:nth-child(2)'))">
            <p class="text-2xl font-bold text-yellow-400"><?php echo $pendingVerifications; ?></p>
            <p class="text-sm text-gray-400">Pending Verifications</p>
        </div>
        <div class="glass-card stat-card text-center p-6" onclick="showTab('courses', document.querySelector('.sidebar-item:nth-child(6)'))">
            <p class="text-2xl font-bold text-white"><?php echo $totalCourses; ?></p>
            <p class="text-sm text-gray-400">Courses</p>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8">
        <button class="glass-card p-4 text-center hover:border-purple-500/30 transition-all" onclick="showTab('verifications', document.querySelector('.sidebar-item:nth-child(2)'))">
            <span class="material-symbols-outlined text-yellow-400 text-3xl">verified</span>
            <p class="text-sm text-white mt-2">Verify Users</p>
            <?php if ($pendingVerifications > 0): ?>
            <span class="badge badge-pending mt-1"><?php echo $pendingVerifications; ?> pending</span>
            <?php endif; ?>
        </button>
        <button class="glass-card p-4 text-center hover:border-purple-500/30 transition-all" onclick="openModal('addUserModal')">
            <span class="material-symbols-outlined text-blue-400 text-3xl">person_add</span>
            <p class="text-sm text-white mt-2">Add User</p>
        </button>
        <button class="glass-card p-4 text-center hover:border-purple-500/30 transition-all" onclick="openModal('addCourseModal')">
            <span class="material-symbols-outlined text-green-400 text-3xl">add</span>
            <p class="text-sm text-white mt-2">Create Course</p>
        </button>
        <button class="glass-card p-4 text-center hover:border-purple-500/30 transition-all" onclick="showTab('requests', document.querySelector('.sidebar-item:nth-child(7)'))">
            <span class="material-symbols-outlined text-purple-400 text-3xl">inbox</span>
            <p class="text-sm text-white mt-2">View Requests</p>
            <?php if ($totalRequests > 0): ?>
            <span class="badge badge-pending mt-1"><?php echo $totalRequests; ?> new</span>
            <?php endif; ?>
        </button>
    </div>

    <!-- Dashboard Tab -->
    <div id="tab-dashboard" class="tab-content active">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Recent Users -->
            <div class="glass-card">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-lg font-bold text-white flex items-center gap-2">
                        <span class="material-symbols-outlined text-blue-400">people</span>
                        Recent Users
                    </h2>
                    <button class="btn-outline text-sm" onclick="showTab('users', document.querySelector('.sidebar-item:nth-child(3)'))">View All</button>
                </div>
                <div class="space-y-3">
                    <?php if ($recentUsers && $recentUsers->num_rows > 0): ?>
                        <?php while($row = $recentUsers->fetch_assoc()): ?>
                        <div class="flex items-center gap-3 p-3 bg-white/5 rounded-xl">
                            <div class="w-10 h-10 rounded-full <?php echo $row['role'] === 'admin' ? 'bg-purple-500/20' : ($row['role'] === 'tutor' ? 'bg-blue-500/20' : 'bg-green-500/20'); ?> flex items-center justify-center">
                                <span class="material-symbols-outlined <?php echo $row['role'] === 'admin' ? 'text-purple-400' : ($row['role'] === 'tutor' ? 'text-blue-400' : 'text-green-400'); ?>">person</span>
                            </div>
                            <div class="flex-1">
                                <p class="text-sm font-semibold text-white"><?php echo htmlspecialchars($row['full_name']); ?></p>
                                <p class="text-xs text-gray-400"><?php echo htmlspecialchars($row['email']); ?></p>
                            </div>
                            <span class="badge <?php echo $row['status'] === 'active' ? 'badge-active' : 'badge-pending'; ?>"><?php echo ucfirst($row['status']); ?></span>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="text-gray-400 text-center py-4">No users registered yet</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recent Courses -->
            <div class="glass-card">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-lg font-bold text-white flex items-center gap-2">
                        <span class="material-symbols-outlined text-yellow-400">menu_book</span>
                        Recent Courses
                    </h2>
                    <button class="btn-outline text-sm" onclick="showTab('courses', document.querySelector('.sidebar-item:nth-child(6)'))">View All</button>
                </div>
                <div class="space-y-3">
                    <?php if ($recentCourses && $recentCourses->num_rows > 0): ?>
                        <?php while($row = $recentCourses->fetch_assoc()): ?>
                        <div class="flex items-center justify-between p-3 bg-white/5 rounded-xl">
                            <div>
                                <p class="text-sm font-semibold text-white"><?php echo htmlspecialchars($row['title'] ?? 'Untitled'); ?></p>
                                <p class="text-xs text-gray-400">By <?php echo htmlspecialchars($row['tutor_name'] ?? 'Unknown'); ?></p>
                            </div>
                            <span class="text-sm text-green-400">$<?php echo number_format($row['price'] ?? 0, 2); ?></span>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="text-gray-400 text-center py-4">No courses available</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Verifications Tab -->
    <div id="tab-verifications" class="tab-content">
        <div class="glass-card">
            <h2 class="text-lg font-bold text-white mb-4 flex items-center gap-2">
                <span class="material-symbols-outlined text-yellow-400">verified</span>
                Pending Verifications
                <span class="badge badge-pending"><?php echo $pendingVerifications; ?></span>
            </h2>
            <?php if ($pendingVerifications > 0): ?>
                <?php while($row = $pendingUsers->fetch_assoc()): ?>
                <div class="flex justify-between items-center p-4 bg-white/5 rounded-xl mb-3">
                    <div>
                        <p class="font-semibold text-white"><?php echo htmlspecialchars($row['full_name']); ?></p>
                        <p class="text-sm text-gray-400"><?php echo htmlspecialchars($row['email']); ?></p>
                        <p class="text-xs text-gray-500">Role: <?php echo ucfirst($row['role']); ?> • Joined: <?php echo date('M d, Y', strtotime($row['created_at'])); ?></p>
                    </div>
                    <div class="flex gap-2">
                        <form method="POST">
                            <input type="hidden" name="user_id" value="<?php echo $row['id']; ?>">
                            <input type="hidden" name="action" value="approve">
                            <button type="submit" class="btn-verify btn-verify-yes">✅ Approve</button>
                        </form>
                        <form method="POST">
                            <input type="hidden" name="user_id" value="<?php echo $row['id']; ?>">
                            <input type="hidden" name="action" value="reject">
                            <button type="submit" class="btn-verify btn-verify-no">❌ Reject</button>
                        </form>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p class="text-gray-400 text-center py-4">✅ No pending verifications</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Users Tab -->
    <div id="tab-users" class="tab-content">
        <div class="glass-card">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-lg font-bold text-white flex items-center gap-2">
                    <span class="material-symbols-outlined text-blue-400">people</span>
                    All Users
                    <span class="badge badge-active"><?php echo $totalUsers; ?></span>
                </h2>
                <button class="btn-primary text-sm" onclick="openModal('addUserModal')">+ Add User</button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left" id="userTable">
                    <thead>
                        <tr class="text-gray-400 border-b border-gray-800">
                            <th class="pb-3">Name</th>
                            <th class="pb-3">Email</th>
                            <th class="pb-3">Role</th>
                            <th class="pb-3">Status</th>
                            <th class="pb-3">Joined</th>
                            <th class="pb-3">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($allUsers && $allUsers->num_rows > 0): ?>
                        <?php while($row = $allUsers->fetch_assoc()): ?>
                        <tr class="border-b border-gray-800/50 table-row">
                            <td class="py-3 text-white"><?php echo htmlspecialchars($row['full_name']); ?></td>
                            <td class="py-3 text-gray-400"><?php echo htmlspecialchars($row['email']); ?></td>
                            <td class="py-3">
                                <span class="badge <?php echo $row['role'] === 'admin' ? 'badge-admin' : ($row['role'] === 'tutor' ? 'badge-tutor' : 'badge-student'); ?>">
                                    <?php echo ucfirst($row['role']); ?>
                                </span>
                            </td>
                            <td class="py-3">
                                <span class="badge <?php echo $row['status'] === 'active' ? 'badge-active' : ($row['status'] === 'pending' ? 'badge-pending' : 'badge-danger'); ?>">
                                    <?php echo ucfirst($row['status']); ?>
                                </span>
                            </td>
                            <td class="py-3 text-gray-400"><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
                            <td class="py-3">
                                <?php if ($row['id'] != $user['id']): ?>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this user?')">
                                    <input type="hidden" name="delete_user" value="<?php echo $row['id']; ?>">
                                    <button type="submit" class="btn-delete">Delete</button>
                                </form>
                                <?php else: ?>
                                <span class="text-xs text-gray-500">You</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        <?php else: ?>
                        <tr><td colspan="6" class="text-center py-4 text-gray-400">No users found</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Tutors Tab -->
    <div id="tab-tutors" class="tab-content">
        <div class="glass-card">
            <h2 class="text-lg font-bold text-white mb-4 flex items-center gap-2">
                <span class="material-symbols-outlined text-blue-400">school</span>
                All Tutors
                <span class="badge badge-active"><?php echo $totalTutors; ?></span>
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <?php if ($tutorsList && $tutorsList->num_rows > 0): ?>
                <?php while($row = $tutorsList->fetch_assoc()): ?>
                <div class="bg-white/5 p-4 rounded-xl">
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 rounded-full bg-blue-500/20 flex items-center justify-center">
                            <span class="material-symbols-outlined text-blue-400">school</span>
                        </div>
                        <div>
                            <h3 class="font-semibold text-white"><?php echo htmlspecialchars($row['full_name']); ?></h3>
                            <p class="text-sm text-gray-400"><?php echo htmlspecialchars($row['specialization'] ?? 'General Tutor'); ?></p>
                            <span class="badge <?php echo $row['status'] === 'active' ? 'badge-active' : 'badge-pending'; ?>">
                                <?php echo ucfirst($row['status']); ?>
                            </span>
                            <?php if ($row['is_verified']): ?>
                            <span class="badge badge-active">✅ Verified</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="mt-3 flex justify-between text-sm">
                        <span class="text-gray-400"><?php echo htmlspecialchars($row['email']); ?></span>
                    </div>
                </div>
                <?php endwhile; ?>
                <?php else: ?>
                <p class="text-gray-400 text-center py-4 col-span-3">No tutors registered</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Students Tab -->
    <div id="tab-students" class="tab-content">
        <div class="glass-card">
            <h2 class="text-lg font-bold text-white mb-4 flex items-center gap-2">
                <span class="material-symbols-outlined text-green-400">person</span>
                All Students
                <span class="badge badge-active"><?php echo $totalStudents; ?></span>
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <?php if ($studentsList && $studentsList->num_rows > 0): ?>
                <?php while($row = $studentsList->fetch_assoc()): ?>
                <div class="bg-white/5 p-4 rounded-xl">
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 rounded-full bg-green-500/20 flex items-center justify-center">
                            <span class="material-symbols-outlined text-green-400">person</span>
                        </div>
                        <div>
                            <h3 class="font-semibold text-white"><?php echo htmlspecialchars($row['full_name']); ?></h3>
                            <p class="text-sm text-gray-400"><?php echo htmlspecialchars($row['education_level'] ?? 'Student'); ?></p>
                            <span class="badge <?php echo $row['status'] === 'active' ? 'badge-active' : 'badge-pending'; ?>">
                                <?php echo ucfirst($row['status']); ?>
                            </span>
                        </div>
                    </div>
                    <div class="mt-3 flex justify-between text-sm">
                        <span class="text-gray-400"><?php echo htmlspecialchars($row['email']); ?></span>
                    </div>
                </div>
                <?php endwhile; ?>
                <?php else: ?>
                <p class="text-gray-400 text-center py-4 col-span-3">No students registered</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Courses Tab -->
    <div id="tab-courses" class="tab-content">
        <div class="glass-card">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-lg font-bold text-white flex items-center gap-2">
                    <span class="material-symbols-outlined text-yellow-400">menu_book</span>
                    All Courses
                    <span class="badge badge-active"><?php echo $totalCourses; ?></span>
                </h2>
                <button class="btn-primary text-sm" onclick="openModal('addCourseModal')">+ Add Course</button>
            </div>
            <?php if ($totalCourses > 0): ?>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <?php while($row = $coursesList->fetch_assoc()): ?>
                <div class="bg-white/5 p-4 rounded-xl">
                    <h3 class="font-semibold text-white"><?php echo htmlspecialchars($row['title'] ?? 'Untitled'); ?></h3>
                    <p class="text-sm text-gray-400 mt-1">By <?php echo htmlspecialchars($row['tutor_name'] ?? 'Unknown'); ?></p>
                    <div class="flex justify-between mt-3 text-sm">
                        <span class="text-green-400">$<?php echo number_format($row['price'] ?? 0, 2); ?></span>
                        <span class="text-gray-400"><?php echo ucfirst($row['level'] ?? 'beginner'); ?></span>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <p class="text-gray-400 text-center py-4">📚 No courses available</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Requests Tab -->
    <div id="tab-requests" class="tab-content">
        <div class="glass-card">
            <h2 class="text-lg font-bold text-white mb-4 flex items-center gap-2">
                <span class="material-symbols-outlined text-purple-400">inbox</span>
                Tutor Requests
                <span class="badge badge-pending"><?php echo $totalRequests; ?></span>
            </h2>
            <?php if ($totalRequests > 0): ?>
                <?php while($row = $tutorRequests->fetch_assoc()): ?>
                <div class="flex justify-between items-center p-4 bg-white/5 rounded-xl mb-3">
                    <div>
                        <p class="font-semibold text-white"><?php echo htmlspecialchars($row['student_name']); ?></p>
                        <p class="text-sm text-gray-400">📧 <?php echo htmlspecialchars($row['student_email']); ?></p>
                        <p class="text-sm text-gray-400 mt-2">💬 <?php echo htmlspecialchars($row['message']); ?></p>
                        <p class="text-xs text-gray-500">Requested: <?php echo date('M d, Y h:i A', strtotime($row['created_at'])); ?></p>
                    </div>
                    <div class="flex gap-2">
                        <form method="POST">
                            <input type="hidden" name="request_id" value="<?php echo $row['id']; ?>">
                            <input type="hidden" name="request_action" value="accept">
                            <button type="submit" class="btn-verify btn-verify-yes">✅ Accept</button>
                        </form>
                        <form method="POST">
                            <input type="hidden" name="request_id" value="<?php echo $row['id']; ?>">
                            <input type="hidden" name="request_action" value="reject">
                            <button type="submit" class="btn-verify btn-verify-no">❌ Reject</button>
                        </form>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
            <p class="text-gray-400 text-center py-4">📭 No pending requests</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Messages Tab -->
    <div id="tab-messages" class="tab-content">
        <div class="glass-card">
            <h2 class="text-lg font-bold text-white mb-4 flex items-center gap-2">
                <span class="material-symbols-outlined text-purple-400">chat</span>
                Recent Messages
                <span class="badge badge-pending"><?php echo $totalMessages; ?></span>
            </h2>
            <?php if ($recentMessages && $recentMessages->num_rows > 0): ?>
            <div class="space-y-3">
                <?php while($row = $recentMessages->fetch_assoc()): ?>
                <div class="flex items-center gap-3 p-3 bg-white/5 rounded-xl">
                    <div class="w-10 h-10 rounded-full bg-purple-500/20 flex items-center justify-center">
                        <span class="material-symbols-outlined text-purple-400">person</span>
                    </div>
                    <div class="flex-1">
                        <p class="text-sm font-semibold text-white"><?php echo htmlspecialchars($row['sender_name']); ?></p>
                        <p class="text-sm text-gray-400"><?php echo htmlspecialchars(substr($row['message'], 0, 60)); if (strlen($row['message']) > 60) echo '...'; ?></p>
                    </div>
                    <span class="text-xs text-gray-500"><?php echo date('M d', strtotime($row['created_at'])); ?></span>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <p class="text-gray-400 text-center py-4">💬 No messages</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Settings Tab -->
    <div id="tab-settings" class="tab-content">
        <div class="glass-card">
            <h2 class="text-lg font-bold text-white mb-4 flex items-center gap-2">
                <span class="material-symbols-outlined text-gray-400">settings</span>
                Admin Settings
            </h2>
            <form method="POST">
                <div class="space-y-4">
                    <div class="flex justify-between items-center p-3 bg-white/5 rounded-xl">
                        <div>
                            <p class="text-white">Allow New Registrations</p>
                            <p class="text-sm text-gray-400">Allow students and tutors to register</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" class="sr-only peer" name="allow_registration" checked>
                            <div class="w-11 h-6 bg-gray-700 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                        </label>
                    </div>
                    <div class="flex justify-between items-center p-3 bg-white/5 rounded-xl">
                        <div>
                            <p class="text-white">Tutor Verification Required</p>
                            <p class="text-sm text-gray-400">Require tutors to upload documents</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" class="sr-only peer" name="tutor_verification" checked>
                            <div class="w-11 h-6 bg-gray-700 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                        </label>
                    </div>
                    <div class="flex justify-between items-center p-3 bg-white/5 rounded-xl">
                        <div>
                            <p class="text-white">Maintenance Mode</p>
                            <p class="text-sm text-gray-400">Put the platform in maintenance mode</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" class="sr-only peer" name="maintenance_mode">
                            <div class="w-11 h-6 bg-gray-700 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                        </label>
                    </div>
                    <button type="submit" name="update_settings" class="btn-primary w-full">Save Settings</button>
                </div>
            </form>
        </div>
    </div>

    <div class="text-center text-xs text-gray-600 mt-8">© 2026 StudyNight. All rights reserved.</div>
</div>

<!-- Add User Modal -->
<div id="addUserModal" class="modal">
    <div class="modal-content glass-card">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-xl font-bold text-white">Add New User</h3>
            <button onclick="closeModal('addUserModal')" class="text-gray-400 hover:text-white text-2xl">&times;</button>
        </div>
        <form method="POST">
            <div class="space-y-4">
                <div>
                    <label class="text-sm text-gray-400 block mb-1">Full Name *</label>
                    <input type="text" name="full_name" class="input-field" placeholder="John Doe" required>
                </div>
                <div>
                    <label class="text-sm text-gray-400 block mb-1">Email *</label>
                    <input type="email" name="email" class="input-field" placeholder="john@example.com" required>
                </div>
                <div>
                    <label class="text-sm text-gray-400 block mb-1">Role *</label>
                    <select name="role" class="input-field" required>
                        <option value="student">Student</option>
                        <option value="tutor">Tutor</option>
                    </select>
                </div>
                <div>
                    <label class="text-sm text-gray-400 block mb-1">Password *</label>
                    <input type="password" name="password" class="input-field" placeholder="Enter password" required>
                </div>
                <button type="submit" name="add_user" class="btn-primary w-full">Add User</button>
            </div>
        </form>
    </div>
</div>

<!-- Add Course Modal -->
<div id="addCourseModal" class="modal">
    <div class="modal-content glass-card">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-xl font-bold text-white">Create New Course</h3>
            <button onclick="closeModal('addCourseModal')" class="text-gray-400 hover:text-white text-2xl">&times;</button>
        </div>
        <form method="POST">
            <div class="space-y-4">
                <div>
                    <label class="text-sm text-gray-400 block mb-1">Course Title *</label>
                    <input type="text" name="title" class="input-field" placeholder="Course title" required>
                </div>
                <div>
                    <label class="text-sm text-gray-400 block mb-1">Description</label>
                    <textarea name="description" rows="3" class="input-field" placeholder="Course description"></textarea>
                </div>
                <div>
                    <label class="text-sm text-gray-400 block mb-1">Tutor *</label>
                    <select name="tutor_id" class="input-field" required>
                        <?php if ($tutorOptions && $tutorOptions->num_rows > 0): ?>
                        <?php while($tutor = $tutorOptions->fetch_assoc()): ?>
                        <option value="<?php echo $tutor['id']; ?>"><?php echo htmlspecialchars($tutor['full_name']); ?></option>
                        <?php endwhile; ?>
                        <?php else: ?>
                        <option value="">No tutors available</option>
                        <?php endif; ?>
                    </select>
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

<script>
// Tab Navigation
function showTab(tabName, element) {
    // Hide all tabs
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.remove('active');
    });
    
    // Show selected tab
    const targetTab = document.getElementById('tab-' + tabName);
    if (targetTab) {
        targetTab.classList.add('active');
    }
    
    // Update sidebar
    document.querySelectorAll('.sidebar-item').forEach(item => {
        item.classList.remove('active');
    });
    if (element) {
        element.classList.add('active');
    }
}

// Modal Functions
function openModal(modalId) {
    document.getElementById(modalId).classList.add('active');
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.remove('active');
}

// Close modal on click outside
window.onclick = function(event) {
    document.querySelectorAll('.modal').forEach(modal => {
        if (event.target === modal) {
            modal.classList.remove('active');
        }
    });
}

// Search Function
function searchTable() {
    var input = document.getElementById('searchInput');
    var filter = input.value.toUpperCase();
    var table = document.getElementById('userTable');
    if (!table) return;
    var rows = table.getElementsByTagName('tr');
    
    for (var i = 1; i < rows.length; i++) {
        var cells = rows[i].getElementsByTagName('td');
        var found = false;
        for (var j = 0; j < cells.length - 1; j++) {
            var text = cells[j].textContent || cells[j].innerText;
            if (text.toUpperCase().indexOf(filter) > -1) {
                found = true;
                break;
            }
        }
        rows[i].style.display = found ? '' : 'none';
    }
}

// Make all sidebar items clickable
document.addEventListener('DOMContentLoaded', function() {
    // Set default active tab
    showTab('dashboard', document.querySelector('.sidebar-item.active'));
});
</script>
</body>
</html>