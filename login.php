<?php
session_start();
require_once 'db.php';

if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    $role = $_SESSION['role'] ?? 'student';
    if (isset($_SESSION['need_location']) && $_SESSION['need_location'] === true) {
        header('Location: set_location.php');
        exit();
    }
    switch($role) {
        case 'admin': header('Location: dashboard_admin.php'); break;
        case 'tutor': header('Location: dashboard_tutor.php'); break;
        default: header('Location: dashboard_student.php'); break;
    }
    exit();
}

$error = $_SESSION['login_error'] ?? '';
unset($_SESSION['login_error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>StudyNight 2026 | Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #0a0f1e; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; background-image: radial-gradient(ellipse at 10% 20%, rgba(26, 115, 232, 0.08) 0%, transparent 50%), radial-gradient(ellipse at 90% 80%, rgba(167, 139, 250, 0.08) 0%, transparent 50%); }
        .login-container { width: 100%; max-width: 450px; }
        .glass-card { background: rgba(255, 255, 255, 0.03); backdrop-filter: blur(20px); border: 1px solid rgba(255, 255, 255, 0.06); border-radius: 32px; padding: 48px 40px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.8); }
        .logo { display: flex; align-items: center; justify-content: center; gap: 12px; margin-bottom: 32px; }
        .logo-icon { width: 48px; height: 48px; background: linear-gradient(135deg, #1a73e8, #7c3aed); border-radius: 16px; display: flex; align-items: center; justify-content: center; }
        .logo-icon span { font-size: 28px; color: white; }
        .logo-text { font-size: 28px; font-weight: 800; background: linear-gradient(135deg, #60a5fa, #a78bfa); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .welcome-text h1 { font-size: 28px; font-weight: 700; color: #ffffff; margin-bottom: 8px; text-align: center; }
        .welcome-text p { color: #94a3b8; font-size: 15px; text-align: center; margin-bottom: 32px; }
        .input-group { position: relative; margin-bottom: 20px; }
        .input-group .icon { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: #64748b; font-size: 22px; transition: 0.3s; }
        .input-group input { width: 100%; padding: 16px 16px 16px 52px; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 16px; color: #f1f5f9; font-size: 15px; font-family: 'Inter', sans-serif; transition: 0.3s; outline: none; }
        .input-group input::placeholder { color: #64748b; }
        .input-group input:focus { border-color: #1a73e8; background: rgba(255, 255, 255, 0.08); box-shadow: 0 0 0 4px rgba(26, 115, 232, 0.1); }
        .input-group input:focus ~ .icon { color: #60a5fa; }
        .input-group .toggle-password { position: absolute; right: 16px; top: 50%; transform: translateY(-50%); background: none; border: none; color: #64748b; cursor: pointer; font-size: 22px; }
        .btn-primary { width: 100%; padding: 16px; background: linear-gradient(135deg, #1a73e8, #7c3aed); border: none; border-radius: 16px; color: white; font-size: 16px; font-weight: 700; font-family: 'Inter', sans-serif; cursor: pointer; transition: 0.3s; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 30px rgba(26, 115, 232, 0.3); }
        .text-error { color: #ef4444; }
        .text-gray { color: #94a3b8; }
        .text-center { text-align: center; }
        .mt-4 { margin-top: 16px; }
        .mt-6 { margin-top: 24px; }
        .flex { display: flex; }
        .gap-2 { gap: 8px; }
        .items-center { align-items: center; }
        .justify-between { justify-content: space-between; }
        .text-xs { font-size: 12px; }
        .text-gray-500 { color: #64748b; }
    </style>
</head>
<body>
<div class="login-container">
    <div class="glass-card">
        <div class="logo">
            <div class="logo-icon"><span class="material-symbols-outlined">auto_stories</span></div>
            <span class="logo-text">StudyNight 2026</span>
        </div>

        <div class="welcome-text">
            <h1>Welcome Back</h1>
            <p>Sign in to continue your learning journey</p>
        </div>

        <?php if ($error): ?>
            <div class="text-error text-center p-4 bg-red-500/10 border border-red-500/20 rounded-xl mb-4"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="login_process.php">
            <div class="input-group">
                <span class="icon material-symbols-outlined">mail</span>
                <input type="email" name="email" id="email" placeholder="Email Address" required>
            </div>

            <div class="input-group">
                <span class="icon material-symbols-outlined">lock</span>
                <input type="password" name="password" id="password" placeholder="Password" required>
                <button type="button" class="toggle-password material-symbols-outlined" onclick="togglePassword()">visibility</button>
            </div>

            <div class="flex items-center justify-between mb-6">
                <label style="color: #94a3b8; font-size: 14px; display: flex; align-items: center; gap: 8px;">
                    <input type="checkbox" name="remember" style="accent-color: #1a73e8;">
                    Remember me
                </label>
                <a href="#" style="color: #60a5fa; font-size: 14px; text-decoration: none;">Forgot Password?</a>
            </div>

            <button type="submit" name="login" class="btn-primary">
                Sign In
                <span class="material-symbols-outlined" style="vertical-align: middle;">arrow_forward</span>
            </button>
        </form>

        <div class="text-center mt-4">
            <span class="text-gray">Don't have an account?</span>
            <a href="register.php" style="color: #60a5fa; font-weight: 600; text-decoration: none;">Join Now</a>
        </div>

        <div style="margin-top: 24px; text-align: center; border-top: 1px solid rgba(255,255,255,0.06); padding-top: 24px;">
            <p class="text-gray-500 text-xs">📍 After login, set your location to find nearby tutors/students</p>
            <p class="text-gray-500 text-xs mt-2">© 2026 StudyNight. All rights reserved.</p>
        </div>
    </div>
</div>

<script>
function togglePassword() {
    const input = document.getElementById('password');
    const icon = document.querySelector('.toggle-password');
    if (input.type === 'password') {
        input.type = 'text';
        icon.textContent = 'visibility_off';
    } else {
        input.type = 'password';
        icon.textContent = 'visibility';
    }
}
</script>
</body>
</html>