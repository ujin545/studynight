<?php
session_start();
require_once 'db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $role = $_POST['role'] ?? 'student';
    $specialization = trim($_POST['specialization'] ?? '');
    
    // Prevent admin registration
    if ($role === 'admin') {
        $error = 'Admin accounts can only be created by the system administrator.';
    } elseif (empty($fullName) || empty($email) || empty($phone) || empty($password) || empty($confirmPassword)) {
        $error = 'Please fill in all required fields';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email address';
    } else {
        $auth = new Auth($conn);
        $result = $auth->register($fullName, $email, $phone, $password, $role, $specialization);
        
        if ($result['success']) {
            $success = $result['message'];
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Register | StudyNight 2026</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #0a0f1e; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
        .container { width: 100%; max-width: 550px; }
        .glass-card { background: rgba(255, 255, 255, 0.03); backdrop-filter: blur(20px); border: 1px solid rgba(255, 255, 255, 0.06); border-radius: 32px; padding: 40px; }
        .logo { display: flex; align-items: center; justify-content: center; gap: 12px; margin-bottom: 24px; }
        .logo-icon { width: 48px; height: 48px; background: linear-gradient(135deg, #1a73e8, #7c3aed); border-radius: 16px; display: flex; align-items: center; justify-content: center; }
        .logo-icon span { font-size: 28px; color: white; }
        .logo-text { font-size: 28px; font-weight: 800; background: linear-gradient(135deg, #60a5fa, #a78bfa); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .input-group { position: relative; margin-bottom: 16px; }
        .input-group .icon { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: #64748b; font-size: 20px; }
        .input-group input, .input-group select { width: 100%; padding: 14px 16px 14px 52px; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 16px; color: #f1f5f9; font-size: 15px; font-family: 'Inter', sans-serif; transition: 0.3s; outline: none; appearance: none; }
        .input-group select option { background: #1a1a2e; color: white; }
        .input-group input:focus, .input-group select:focus { border-color: #1a73e8; background: rgba(255, 255, 255, 0.08); box-shadow: 0 0 0 4px rgba(26, 115, 232, 0.1); }
        .btn-primary { width: 100%; padding: 16px; background: linear-gradient(135deg, #1a73e8, #7c3aed); border: none; border-radius: 16px; color: white; font-size: 16px; font-weight: 700; font-family: 'Inter', sans-serif; cursor: pointer; transition: 0.3s; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 30px rgba(26, 115, 232, 0.3); }
        .file-upload { border: 2px dashed rgba(255, 255, 255, 0.1); border-radius: 16px; padding: 30px 20px; text-align: center; transition: 0.3s; cursor: pointer; position: relative; }
        .file-upload:hover { border-color: #1a73e8; }
        .file-upload input[type="file"] { position: absolute; inset: 0; opacity: 0; cursor: pointer; }
        .file-upload .file-name { color: #94a3b8; font-size: 14px; margin-top: 8px; }
        .role-option { padding: 16px; border: 2px solid rgba(255, 255, 255, 0.06); border-radius: 16px; text-align: center; cursor: pointer; transition: 0.3s; }
        .role-option:hover { border-color: rgba(26, 115, 232, 0.3); }
        .role-option.selected { border-color: #1a73e8; background: rgba(26, 115, 232, 0.1); }
        .role-option .material-symbols-outlined { font-size: 32px; }
        .text-error { color: #ef4444; }
        .text-success { color: #10b981; }
        .text-gray { color: #94a3b8; }
        .text-white { color: #f1f5f9; }
        .text-center { text-align: center; }
        .mt-4 { margin-top: 16px; }
        .mt-6 { margin-top: 24px; }
        .mb-4 { margin-bottom: 16px; }
        .mb-6 { margin-bottom: 24px; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .hidden { display: none; }
        .role-option.disabled { opacity: 0.5; cursor: not-allowed; border-color: rgba(255,0,0,0.2); }
    </style>
</head>
<body>
<div class="container">
    <div class="glass-card">
        <div class="logo">
            <div class="logo-icon"><span class="material-symbols-outlined">auto_stories</span></div>
            <span class="logo-text">StudyNight 2026</span>
        </div>

        <?php if ($error): ?>
            <div class="text-error text-center mb-4 p-4 bg-red-500/10 border border-red-500/20 rounded-xl"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="text-success text-center mb-4 p-4 bg-green-500/10 border border-green-500/20 rounded-xl"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <h2 class="text-white text-xl font-bold mb-2">Create Account</h2>
            <p class="text-gray text-sm mb-6">Fill in your details to get started</p>

            <div class="input-group">
                <span class="icon material-symbols-outlined">person</span>
                <input type="text" name="full_name" placeholder="Full Name" required>
            </div>

            <div class="input-group">
                <span class="icon material-symbols-outlined">mail</span>
                <input type="email" name="email" placeholder="Email Address" required>
            </div>

            <div class="input-group">
                <span class="icon material-symbols-outlined">phone</span>
                <input type="tel" name="phone" placeholder="Phone Number" required>
            </div>

            <div class="grid-2">
                <div class="input-group">
                    <span class="icon material-symbols-outlined">lock</span>
                    <input type="password" name="password" placeholder="Password" required>
                </div>
                <div class="input-group">
                    <span class="icon material-symbols-outlined">lock</span>
                    <input type="password" name="confirm_password" placeholder="Confirm Password" required>
                </div>
            </div>

            <p class="text-gray text-sm mb-2">I want to join as</p>
            <div class="grid-2 mb-4">
                <div class="role-option selected" data-role="student" onclick="selectRole(this)">
                    <span class="material-symbols-outlined text-green-400">person</span>
                    <p class="text-white text-sm">Student</p>
                    <p class="text-xs text-gray-500 mt-1">No documents needed</p>
                </div>
                <div class="role-option" data-role="tutor" onclick="selectRole(this)">
                    <span class="material-symbols-outlined text-blue-400">school</span>
                    <p class="text-white text-sm">Tutor</p>
                    <p class="text-xs text-gray-500 mt-1">Certificate + CV required</p>
                </div>
            </div>
            <p class="text-gray text-xs text-center mb-4">⚠️ Admin accounts can only be created by the system administrator</p>
            <input type="hidden" name="role" id="selectedRole" value="student">

            <div id="tutorFields" class="hidden">
                <div class="input-group">
                    <span class="icon material-symbols-outlined">psychology</span>
                    <input type="text" name="specialization" placeholder="Specialization (e.g., Mathematics, Physics)">
                </div>
                
                <div class="file-upload mb-4">
                    <span class="material-symbols-outlined" style="font-size: 40px; color: #60a5fa;">description</span>
                    <p class="text-white text-sm">Upload Teaching Certificate</p>
                    <p class="text-gray text-xs">PDF, JPG, PNG (Max 5MB)</p>
                    <input type="file" name="certificate" accept=".pdf,.jpg,.jpeg,.png">
                    <div class="file-name" id="certFileName">No file selected</div>
                </div>

                <div class="file-upload mb-4">
                    <span class="material-symbols-outlined" style="font-size: 40px; color: #a78bfa;">article</span>
                    <p class="text-white text-sm">Upload CV/Resume</p>
                    <p class="text-gray text-xs">PDF, DOC, DOCX (Max 5MB)</p>
                    <input type="file" name="cv" accept=".pdf,.doc,.docx">
                    <div class="file-name" id="cvFileName">No file selected</div>
                </div>
            </div>

            <div id="studentFields">
                <p class="text-gray text-sm mb-4">✅ Students can register without uploading certificates</p>
            </div>

            <p class="text-gray text-xs text-center mb-4">📍 After registration, you'll be asked to set your location</p>

            <button type="submit" name="register" class="btn-primary">
                Create Account
                <span class="material-symbols-outlined" style="vertical-align: middle;">arrow_forward</span>
            </button>

            <p class="text-center text-gray text-sm mt-4">
                Already have an account? <a href="login.php" style="color: #60a5fa; text-decoration: none; font-weight: 600;">Sign In</a>
            </p>
        </form>
    </div>
</div>

<script>
function selectRole(el) {
    // Prevent admin selection
    if (el.dataset.role === 'admin') {
        return;
    }
    
    document.querySelectorAll('.role-option').forEach(r => r.classList.remove('selected'));
    el.classList.add('selected');
    document.getElementById('selectedRole').value = el.dataset.role;
    
    if (el.dataset.role === 'tutor') {
        document.getElementById('tutorFields').classList.remove('hidden');
        document.getElementById('studentFields').classList.add('hidden');
    } else {
        document.getElementById('tutorFields').classList.add('hidden');
        document.getElementById('studentFields').classList.remove('hidden');
    }
}

document.querySelectorAll('input[type="file"]').forEach(input => {
    input.addEventListener('change', function() {
        const nameDisplay = this.parentElement.querySelector('.file-name');
        if (this.files.length > 0) {
            nameDisplay.textContent = this.files[0].name;
            nameDisplay.style.color = '#60a5fa';
        } else {
            nameDisplay.textContent = 'No file selected';
            nameDisplay.style.color = '#94a3b8';
        }
    });
});
</script>
</body>
</html>