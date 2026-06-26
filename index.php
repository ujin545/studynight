<?php
require_once 'db.php';

$auth = new Auth($conn);
$user = $auth->checkAuth();

if ($user) {
    if (isset($_SESSION['need_location']) && $_SESSION['need_location'] === true) {
        redirect('set_location.php');
    } else {
        redirect(getRoleBasedDashboard($user['role']));
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>StudyNight 2026 | Home</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #0a0f1e; color: #f1f5f9; min-height: 100vh; }
        .glass-card { background: rgba(255, 255, 255, 0.03); backdrop-filter: blur(20px); border: 1px solid rgba(255, 255, 255, 0.06); border-radius: 16px; }
        .btn-primary { background: linear-gradient(135deg, #1a73e8, #7c3aed); transition: 0.3s; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 30px rgba(26, 115, 232, 0.3); }
        .gradient-text { background: linear-gradient(135deg, #60a5fa, #a78bfa); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .feature-card { transition: 0.3s; }
        .feature-card:hover { transform: translateY(-4px); border-color: rgba(26, 115, 232, 0.3); }
    </style>
</head>
<body>
<header class="fixed top-0 w-full z-50 glass-card border-b border-gray-800/30 px-4 md:px-8" style="background: rgba(10, 15, 30, 0.8); backdrop-filter: blur(20px);">
    <div class="max-w-7xl mx-auto h-20 flex items-center justify-between">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-gradient-to-r from-blue-500 to-purple-500 rounded-xl flex items-center justify-center">
                <span class="material-symbols-outlined text-white">auto_stories</span>
            </div>
            <span class="text-xl font-bold text-white">StudyNight <span class="text-gray-500 text-sm font-normal">2026</span></span>
        </div>
        <div class="flex items-center gap-4">
            <a href="login.php" class="text-gray-300 hover:text-white px-4 py-2 rounded-lg transition-all">Login</a>
            <a href="register.php" class="btn-primary text-white px-6 py-2 rounded-lg font-semibold">Get Started</a>
        </div>
    </div>
</header>

<main class="pt-32 pb-20 px-4 min-h-screen" style="background-image: radial-gradient(ellipse at 10% 20%, rgba(26, 115, 232, 0.05) 0%, transparent 50%), radial-gradient(ellipse at 90% 80%, rgba(167, 139, 250, 0.05) 0%, transparent 50%);">
    <div class="max-w-6xl mx-auto">
        <div class="text-center">
            <span class="inline-block px-4 py-1 bg-blue-500/20 text-blue-400 rounded-full text-sm font-semibold mb-6 border border-blue-500/30">
                🚀 Connecting Students & Tutors
            </span>
            <h1 class="text-4xl md:text-6xl font-bold text-white mb-6">
                Learn, Teach, and<br>
                <span class="gradient-text">Grow Together</span>
            </h1>
            <p class="text-lg text-gray-400 max-w-2xl mx-auto mb-8">
                StudyNight is the bridge between passionate students and expert tutors.
                Join our community and accelerate your learning journey.
            </p>
            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                <a href="register.php" class="btn-primary text-white px-8 py-4 rounded-xl font-bold flex items-center justify-center gap-2">
                    Start Learning Today
                    <span class="material-symbols-outlined">arrow_forward</span>
                </a>
                <a href="#features" class="glass-card text-white px-8 py-4 rounded-xl font-bold flex items-center justify-center gap-2 border border-transparent hover:border-white/10">
                    <span class="material-symbols-outlined">play_circle</span>
                    Explore Features
                </a>
            </div>
        </div>

        <div id="features" class="mt-24 grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="glass-card p-8 feature-card border border-transparent">
                <div class="w-14 h-14 bg-blue-500/20 rounded-xl flex items-center justify-center mb-4">
                    <span class="material-symbols-outlined text-blue-400 text-3xl">person</span>
                </div>
                <h3 class="text-xl font-bold text-white mb-2">For Students</h3>
                <p class="text-gray-400">Find expert tutors near you, enroll in courses, and track your progress.</p>
                <div class="mt-4 flex gap-2 flex-wrap">
                    <span class="text-xs px-2 py-1 bg-green-500/20 text-green-400 rounded-full">📍 Find Tutors</span>
                    <span class="text-xs px-2 py-1 bg-green-500/20 text-green-400 rounded-full">📚 Learn</span>
                </div>
            </div>
            
            <div class="glass-card p-8 feature-card border border-transparent">
                <div class="w-14 h-14 bg-purple-500/20 rounded-xl flex items-center justify-center mb-4">
                    <span class="material-symbols-outlined text-purple-400 text-3xl">school</span>
                </div>
                <h3 class="text-xl font-bold text-white mb-2">For Tutors</h3>
                <p class="text-gray-400">Share your expertise, get student requests, and grow your teaching business.</p>
                <div class="mt-4 flex gap-2 flex-wrap">
                    <span class="text-xs px-2 py-1 bg-blue-500/20 text-blue-400 rounded-full">📍 Set Location</span>
                    <span class="text-xs px-2 py-1 bg-blue-500/20 text-blue-400 rounded-full">📋 Get Requests</span>
                </div>
            </div>
            
            <div class="glass-card p-8 feature-card border border-transparent">
                <div class="w-14 h-14 bg-green-500/20 rounded-xl flex items-center justify-center mb-4">
                    <span class="material-symbols-outlined text-green-400 text-3xl">admin_panel_settings</span>
                </div>
                <h3 class="text-xl font-bold text-white mb-2">For Admins</h3>
                <p class="text-gray-400">Verify users, manage platform activity, and ensure quality education.</p>
                <div class="mt-4 flex gap-2 flex-wrap">
                    <span class="text-xs px-2 py-1 bg-yellow-500/20 text-yellow-400 rounded-full">✅ Verify</span>
                    <span class="text-xs px-2 py-1 bg-yellow-500/20 text-yellow-400 rounded-full">📊 Manage</span>
                </div>
            </div>
        </div>

        <div class="mt-16 glass-card p-8 max-w-2xl mx-auto">
            <h3 class="text-lg font-bold text-white text-center mb-4">🎯 How It Works</h3>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 text-center">
                <div>
                    <div class="w-12 h-12 bg-blue-500/20 rounded-full flex items-center justify-center mx-auto mb-2">
                        <span class="text-blue-400 font-bold">1</span>
                    </div>
                    <p class="text-sm text-gray-400">Register & Upload</p>
                </div>
                <div>
                    <div class="w-12 h-12 bg-yellow-500/20 rounded-full flex items-center justify-center mx-auto mb-2">
                        <span class="text-yellow-400 font-bold">2</span>
                    </div>
                    <p class="text-sm text-gray-400">Get Verified</p>
                </div>
                <div>
                    <div class="w-12 h-12 bg-purple-500/20 rounded-full flex items-center justify-center mx-auto mb-2">
                        <span class="text-purple-400 font-bold">3</span>
                    </div>
                    <p class="text-sm text-gray-400">📍 Set Location</p>
                </div>
                <div>
                    <div class="w-12 h-12 bg-green-500/20 rounded-full flex items-center justify-center mx-auto mb-2">
                        <span class="text-green-400 font-bold">4</span>
                    </div>
                    <p class="text-sm text-gray-400">Connect & Learn</p>
                </div>
            </div>
        </div>

        <div class="mt-16 text-center text-xs text-gray-600">© 2026 StudyNight. All rights reserved.</div>
    </div>
</main>
</body>
</html>