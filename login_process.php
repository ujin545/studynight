<?php
session_start();
require_once 'db.php';

// HARDCODED ADMIN CREDENTIALS - Update with your email
define('ADMIN_EMAIL', 'ujinkenny74@gmail.com');  // ← CHANGE THIS
define('ADMIN_PASSWORD', 'StudyNight2024!');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    
    if (empty($email) || empty($password)) {
        $_SESSION['login_error'] = 'Please fill in all fields';
        header('Location: login.php');
        exit();
    }
    
    // CHECK HARDCODED ADMIN FIRST
    if ($email === ADMIN_EMAIL && $password === ADMIN_PASSWORD) {
        $_SESSION['user_id'] = 999;
        $_SESSION['full_name'] = 'System Administrator';
        $_SESSION['email'] = ADMIN_EMAIL;
        $_SESSION['role'] = 'admin';
        $_SESSION['logged_in'] = true;
        $_SESSION['is_hardcoded_admin'] = true;
        
        header('Location: dashboard_admin.php');
        exit();
    }
    
    // Regular user login (for students and tutors)
    $auth = new Auth($conn);
    $result = $auth->login($email, $password, $remember);
    
    if ($result['success']) {
        $user = $result['user'];
        $role = $user['role'];
        
        if ($role === 'admin' && $email !== ADMIN_EMAIL) {
            $_SESSION['login_error'] = 'Invalid credentials';
            header('Location: login.php');
            exit();
        }
        
        if (isset($_SESSION['need_location']) && $_SESSION['need_location'] === true) {
            header('Location: set_location.php');
            exit();
        } else {
            switch($role) {
                case 'admin':
                    header('Location: dashboard_admin.php');
                    break;
                case 'tutor':
                    header('Location: dashboard_tutor.php');
                    break;
                default:
                    header('Location: dashboard_student.php');
                    break;
            }
            exit();
        }
    } else {
        $_SESSION['login_error'] = $result['message'];
        header('Location: login.php');
        exit();
    }
} else {
    header('Location: login.php');
    exit();
}
?>