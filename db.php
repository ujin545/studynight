<?php
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'studynight_db';

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('UPLOAD_DIR', 'uploads/');
define('CERTIFICATE_DIR', UPLOAD_DIR . 'certificates/');
define('CV_DIR', UPLOAD_DIR . 'cv/');

if (!file_exists(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0777, true);
if (!file_exists(CERTIFICATE_DIR)) mkdir(CERTIFICATE_DIR, 0777, true);
if (!file_exists(CV_DIR)) mkdir(CV_DIR, 0777, true);

// HARDCODED ADMIN CREDENTIALS
define('ADMIN_EMAIL', 'admin@studynight.edu');
define('ADMIN_PASSWORD', 'StudyNight2024!');

class Auth {
    private $conn;
    
    public function __construct($conn) {
        $this->conn = $conn;
    }
    
    public function login($email, $password, $remember = false) {
        // CHECK HARDCODED ADMIN FIRST
        if ($email === ADMIN_EMAIL && $password === ADMIN_PASSWORD) {
            $_SESSION['user_id'] = 999;
            $_SESSION['full_name'] = 'System Administrator';
            $_SESSION['email'] = ADMIN_EMAIL;
            $_SESSION['role'] = 'admin';
            $_SESSION['logged_in'] = true;
            $_SESSION['is_hardcoded_admin'] = true;
            
            return ['success' => true, 'user' => [
                'id' => 999,
                'full_name' => 'System Administrator',
                'email' => ADMIN_EMAIL,
                'role' => 'admin',
                'status' => 'active',
                'is_verified' => 1
            ]];
        }
        
        $email = $this->conn->real_escape_string($email);
        $result = $this->conn->query("SELECT id, full_name, email, role, password_hash, status, latitude, longitude, location_address, is_verified FROM users WHERE email = '$email'");
        
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password_hash'])) {
                if ($user['status'] !== 'active') {
                    return ['success' => false, 'message' => 'Your account is pending verification. Please wait for admin approval.'];
                }
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['logged_in'] = true;
                
                if (($user['role'] === 'tutor' || $user['role'] === 'student') && ($user['latitude'] === null || $user['longitude'] === null)) {
                    $_SESSION['need_location'] = true;
                } else {
                    $_SESSION['need_location'] = false;
                }
                
                return ['success' => true, 'user' => $user];
            }
        }
        
        return ['success' => false, 'message' => 'Invalid email or password'];
    }
    
    public function register($fullName, $email, $phone, $password, $role = 'student', $specialization = '') {
        // PREVENT ADMIN REGISTRATION
        if ($role === 'admin') {
            return ['success' => false, 'message' => 'Admin accounts can only be created by the system administrator.'];
        }
        
        // Prevent using admin email
        if ($email === ADMIN_EMAIL) {
            return ['success' => false, 'message' => 'This email is reserved for the system administrator.'];
        }
        
        $fullName = $this->conn->real_escape_string($fullName);
        $email = $this->conn->real_escape_string($email);
        $phone = $this->conn->real_escape_string($phone);
        $specialization = $this->conn->real_escape_string($specialization);
        
        $check = $this->conn->query("SELECT id FROM users WHERE email = '$email'");
        if ($check->num_rows > 0) {
            return ['success' => false, 'message' => 'Email already registered'];
        }
        
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        
        // STUDENTS: Active immediately, TUTORS: Pending until verified
        $status = ($role === 'student') ? 'active' : 'pending';
        
        $sql = "INSERT INTO users (full_name, email, phone, role, specialization, password_hash, status) 
                VALUES ('$fullName', '$email', '$phone', '$role', '$specialization', '$passwordHash', '$status')";
        
        if ($this->conn->query($sql)) {
            $userId = $this->conn->insert_id;
            
            // Handle tutor document upload
            if ($role === 'tutor') {
                // Check if certificate and CV are uploaded
                if (isset($_FILES['certificate']) && isset($_FILES['cv']) && 
                    $_FILES['certificate']['error'] === 0 && $_FILES['cv']['error'] === 0) {
                    $this->uploadTutorDocuments($userId, $_FILES['certificate'], $_FILES['cv']);
                }
            }
            
            return ['success' => true, 'message' => 'Registration successful!', 'user_id' => $userId];
        } else {
            return ['success' => false, 'message' => 'Registration failed: ' . $this->conn->error];
        }
    }
    
    public function uploadTutorDocuments($userId, $certificate, $cv) {
        $certificatePath = CERTIFICATE_DIR . time() . '_' . basename($certificate['name']);
        $cvPath = CV_DIR . time() . '_' . basename($cv['name']);
        
        if (move_uploaded_file($certificate['tmp_name'], $certificatePath) && 
            move_uploaded_file($cv['tmp_name'], $cvPath)) {
            
            $certName = $this->conn->real_escape_string($certificate['name']);
            $cvName = $this->conn->real_escape_string($cv['name']);
            
            $sql = "INSERT INTO tutor_documents (user_id, certificate_name, certificate_path, cv_name, cv_path) 
                    VALUES ($userId, '$certName', '$certificatePath', '$cvName', '$cvPath')";
            
            return $this->conn->query($sql);
        }
        return false;
    }
    
    public function updateLocation($userId, $latitude, $longitude, $address = '') {
        $latitude = floatval($latitude);
        $longitude = floatval($longitude);
        $address = $this->conn->real_escape_string($address);
        
        $this->conn->query("UPDATE users SET latitude = $latitude, longitude = $longitude, location_address = '$address' WHERE id = $userId");
        
        $role = $this->getUserRole($userId);
        if ($role === 'tutor') {
            $this->conn->query("INSERT INTO tutor_location (tutor_id, latitude, longitude, address) VALUES ($userId, $latitude, $longitude, '$address') 
                                ON DUPLICATE KEY UPDATE latitude = $latitude, longitude = $longitude, address = '$address', updated_at = CURRENT_TIMESTAMP");
        }
        
        $_SESSION['need_location'] = false;
        return ['success' => true];
    }
    
    public function getNearbyTutors($latitude, $longitude, $radius = 20) {
        $lat = floatval($latitude);
        $lng = floatval($longitude);
        
        $sql = "SELECT u.id, u.full_name, u.email, u.phone, u.specialization, 
                tl.latitude, tl.longitude, tl.address, tl.availability_status,
                (6371 * acos(cos(radians($lat)) * cos(radians(tl.latitude)) * 
                cos(radians(tl.longitude) - radians($lng)) + 
                sin(radians($lat)) * sin(radians(tl.latitude)))) AS distance
                FROM tutor_location tl
                JOIN users u ON tl.tutor_id = u.id
                WHERE u.status = 'active' AND u.is_verified = 1
                HAVING distance < $radius
                ORDER BY distance ASC";
        
        $result = $this->conn->query($sql);
        $tutors = [];
        while ($row = $result->fetch_assoc()) {
            $tutors[] = $row;
        }
        return $tutors;
    }
    
    public function sendTutorRequest($studentId, $tutorId, $message, $subjectId = null) {
        $studentId = intval($studentId);
        $tutorId = intval($tutorId);
        $message = $this->conn->real_escape_string($message);
        $subjectId = $subjectId ? intval($subjectId) : 'NULL';
        
        $sql = "INSERT INTO tutor_requests (student_id, tutor_id, subject_id, message) 
                VALUES ($studentId, $tutorId, $subjectId, '$message')";
        
        if ($this->conn->query($sql)) {
            $requestId = $this->conn->insert_id;
            return ['success' => true, 'request_id' => $requestId];
        }
        return ['success' => false, 'message' => 'Failed to send request'];
    }
    
    public function getTutorRequests($tutorId) {
        $tutorId = intval($tutorId);
        $sql = "SELECT tr.*, u.full_name as student_name, u.email as student_email, u.phone as student_phone,
                s.name as subject_name
                FROM tutor_requests tr
                JOIN users u ON tr.student_id = u.id
                LEFT JOIN subjects s ON tr.subject_id = s.id
                WHERE tr.tutor_id = $tutorId AND tr.status = 'pending'
                ORDER BY tr.created_at DESC";
        
        $result = $this->conn->query($sql);
        $requests = [];
        while ($row = $result->fetch_assoc()) {
            $requests[] = $row;
        }
        return $requests;
    }
    
    public function getStudentRequests($studentId) {
        $studentId = intval($studentId);
        $sql = "SELECT tr.*, u.full_name as tutor_name, u.email as tutor_email, u.phone as tutor_phone,
                s.name as subject_name
                FROM tutor_requests tr
                JOIN users u ON tr.tutor_id = u.id
                LEFT JOIN subjects s ON tr.subject_id = s.id
                WHERE tr.student_id = $studentId
                ORDER BY tr.created_at DESC";
        
        $result = $this->conn->query($sql);
        $requests = [];
        while ($row = $result->fetch_assoc()) {
            $requests[] = $row;
        }
        return $requests;
    }
    
    public function respondToRequest($requestId, $status, $tutorId) {
        $requestId = intval($requestId);
        $status = $this->conn->real_escape_string($status);
        $tutorId = intval($tutorId);
        
        $this->conn->query("UPDATE tutor_requests SET status = '$status' WHERE id = $requestId AND tutor_id = $tutorId");
        return ['success' => true];
    }
    
    public function getUserById($id) {
        if ($id == 999 && isset($_SESSION['is_hardcoded_admin']) && $_SESSION['is_hardcoded_admin'] === true) {
            return [
                'id' => 999,
                'full_name' => 'System Administrator',
                'email' => ADMIN_EMAIL,
                'role' => 'admin',
                'status' => 'active',
                'is_verified' => 1
            ];
        }
        
        $result = $this->conn->query("SELECT * FROM users WHERE id = $id");
        return $result->fetch_assoc();
    }
    
    public function getUserRole($id) {
        if ($id == 999 && isset($_SESSION['is_hardcoded_admin']) && $_SESSION['is_hardcoded_admin'] === true) {
            return 'admin';
        }
        
        $result = $this->conn->query("SELECT role FROM users WHERE id = $id");
        if ($row = $result->fetch_assoc()) {
            return $row['role'];
        }
        return null;
    }
    
    public function logout() {
        $_SESSION = array();
        session_destroy();
        return ['success' => true];
    }
    
    public function checkAuth() {
        if (isset($_SESSION['is_hardcoded_admin']) && $_SESSION['is_hardcoded_admin'] === true) {
            return [
                'id' => 999,
                'full_name' => 'System Administrator',
                'email' => ADMIN_EMAIL,
                'role' => 'admin',
                'status' => 'active',
                'is_verified' => 1
            ];
        }
        
        if (isset($_SESSION['user_id']) && isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
            return $this->getUserById($_SESSION['user_id']);
        }
        return null;
    }
    
    public function getRole() {
        return $_SESSION['role'] ?? 'student';
    }
}

$auth = new Auth($conn);

function redirect($url) {
    header("Location: $url");
    exit();
}

function getRoleBasedDashboard($role) {
    switch($role) {
        case 'admin': return 'dashboard_admin.php';
        case 'tutor': return 'dashboard_tutor.php';
        case 'student': return 'dashboard_student.php';
        default: return 'dashboard_student.php';
    }
}

function getDBConnection() {
    global $conn;
    return $conn;
}
?>