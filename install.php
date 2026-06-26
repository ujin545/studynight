<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'studynight_db');

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<!DOCTYPE html>
<html>
<head>
    <title>StudyNight - Database Installation</title>
    <style>
        body { font-family: Arial, sans-serif; background: #0b1326; color: #dae2fd; padding: 40px; }
        .container { max-width: 800px; margin: 0 auto; background: rgba(30, 41, 59, 0.7); padding: 30px; border-radius: 12px; }
        h1 { color: #adc7ff; }
        .success { color: #34d399; }
        .error { color: #f87171; }
        .info { color: #60a5fa; }
        .box { background: rgba(0,0,0,0.3); padding: 15px; border-radius: 8px; margin: 10px 0; }
        pre { color: #c8d6e5; }
        .btn { background: #1a73e8; color: white; padding: 12px 30px; border: none; border-radius: 8px; cursor: pointer; text-decoration: none; display: inline-block; margin-top: 20px; }
        .btn:hover { background: #1557b0; }
    </style>
</head>
<body>
<div class='container'>
    <h1>🚀 StudyNight - Database Installation</h1>";

// Connect to MySQL (without database first)
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS);

if ($conn->connect_error) {
    die("<p class='error'>❌ Connection failed: " . $conn->connect_error . "</p>");
}

echo "<p class='success'>✅ Connected to MySQL successfully!</p>";

// Create database if not exists
$sql = "CREATE DATABASE IF NOT EXISTS " . DB_NAME;
if ($conn->query($sql) === TRUE) {
    echo "<p class='success'>✅ Database '" . DB_NAME . "' created or already exists!</p>";
} else {
    echo "<p class='error'>❌ Error creating database: " . $conn->error . "</p>";
}

// Select the database
$conn->select_db(DB_NAME);

// Disable foreign key checks
$conn->query("SET FOREIGN_KEY_CHECKS = 0");

// Array of tables to create
$tables = [
    'users' => "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password_hash VARCHAR(255) NOT NULL,
        full_name VARCHAR(100),
        role ENUM('student', 'tutor', 'admin') DEFAULT 'student',
        bio TEXT,
        profile_image VARCHAR(255),
        expertise VARCHAR(255),
        education VARCHAR(255),
        rating DECIMAL(3,2) DEFAULT 0,
        total_students INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        last_login TIMESTAMP NULL,
        is_active BOOLEAN DEFAULT TRUE,
        INDEX idx_email (email),
        INDEX idx_role (role)
    )",
    
    'user_sessions' => "CREATE TABLE IF NOT EXISTS user_sessions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        session_token VARCHAR(255) UNIQUE NOT NULL,
        expires_at TIMESTAMP NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_token (session_token)
    )",
    
    'courses' => "CREATE TABLE IF NOT EXISTS courses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        tutor_id INT NOT NULL,
        title VARCHAR(255) NOT NULL,
        description TEXT,
        category VARCHAR(100),
        price DECIMAL(10,2) DEFAULT 0,
        duration VARCHAR(50),
        level ENUM('beginner', 'intermediate', 'advanced') DEFAULT 'beginner',
        image_url VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        is_active BOOLEAN DEFAULT TRUE,
        FOREIGN KEY (tutor_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_tutor (tutor_id)
    )",
    
    'enrollments' => "CREATE TABLE IF NOT EXISTS enrollments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        course_id INT NOT NULL,
        enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        progress INT DEFAULT 0,
        status ENUM('active', 'completed', 'dropped') DEFAULT 'active',
        FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
        UNIQUE KEY unique_enrollment (student_id, course_id)
    )",
    
    'sessions' => "CREATE TABLE IF NOT EXISTS sessions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        tutor_id INT NOT NULL,
        student_id INT NULL,
        course_id INT NOT NULL,
        title VARCHAR(255) NOT NULL,
        description TEXT,
        scheduled_at DATETIME NOT NULL,
        duration INT DEFAULT 60,
        status ENUM('scheduled', 'ongoing', 'completed', 'cancelled') DEFAULT 'scheduled',
        meeting_link VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (tutor_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE SET NULL,
        FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
    )",
    
    'messages' => "CREATE TABLE IF NOT EXISTS messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        sender_id INT NOT NULL,
        receiver_id INT NOT NULL,
        message TEXT NOT NULL,
        is_read BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_sender (sender_id),
        INDEX idx_receiver (receiver_id)
    )"
];

// Create each table
echo "<h2>📋 Creating Tables...</h2>";
foreach ($tables as $table_name => $sql) {
    if ($conn->query($sql) === TRUE) {
        echo "<p class='success'>✅ Table '$table_name' created successfully!</p>";
    } else {
        echo "<p class='error'>❌ Error creating table '$table_name': " . $conn->error . "</p>";
    }
}

// Re-enable foreign key checks
$conn->query("SET FOREIGN_KEY_CHECKS = 1");

// Insert demo data
echo "<h2>📝 Inserting Demo Data...</h2>";

// Check if users exist
$check = $conn->query("SELECT COUNT(*) as count FROM users");
$userCount = $check->fetch_assoc()['count'];

if ($userCount == 0) {
    // Insert admin
    $adminPassword = password_hash('StudyNight2024!', PASSWORD_DEFAULT);
    $conn->query("INSERT INTO users (username, email, password_hash, full_name, role, bio, expertise) VALUES 
        ('admin', 'admin@studynight.edu', '$adminPassword', 'System Admin', 'admin', 'Platform Administrator', 'System Management')");
    echo "<p class='success'>✅ Admin user created!</p>";
    
    // Insert tutor
    $conn->query("INSERT INTO users (username, email, password_hash, full_name, role, bio, expertise) VALUES 
        ('tutor1', 'tutor@studynight.edu', '$adminPassword', 'Prof. John Smith', 'tutor', 'Expert in Mathematics and Physics', 'Mathematics, Physics')");
    echo "<p class='success'>✅ Tutor user created!</p>";
    
    // Insert student
    $conn->query("INSERT INTO users (username, email, password_hash, full_name, role, bio, expertise) VALUES 
        ('student1', 'student@studynight.edu', '$adminPassword', 'Jane Doe', 'student', 'Computer Science student', 'Programming, Web Development')");
    echo "<p class='success'>✅ Student user created!</p>";
    
    // Get tutor id
    $tutorId = $conn->insert_id - 1;
    
    // Insert courses
    $conn->query("INSERT INTO courses (tutor_id, title, description, category, price, duration, level) VALUES
        (2, 'Advanced Mathematics', 'Master advanced mathematics concepts including calculus', 'Mathematics', 49.99, '8 weeks', 'advanced'),
        (2, 'Physics 101', 'Introduction to Physics - Mechanics, Thermodynamics, and Waves', 'Physics', 39.99, '6 weeks', 'beginner'),
        (2, 'Data Science Fundamentals', 'Learn data science from scratch with Python', 'Data Science', 59.99, '10 weeks', 'intermediate')");
    echo "<p class='success'>✅ Courses created!</p>";
    
    // Insert enrollments
    $conn->query("INSERT INTO enrollments (student_id, course_id, progress) VALUES
        (3, 1, 75),
        (3, 2, 40)");
    echo "<p class='success'>✅ Enrollments created!</p>";
    
    // Insert sessions
    $conn->query("INSERT INTO sessions (tutor_id, student_id, course_id, title, scheduled_at, duration) VALUES
        (2, 3, 1, 'Advanced Math - Integration Techniques', DATE_ADD(NOW(), INTERVAL 2 DAY), 60),
        (2, 3, 2, 'Physics Lab - Wave Mechanics', DATE_ADD(NOW(), INTERVAL 4 DAY), 90)");
    echo "<p class='success'>✅ Sessions created!</p>";
    
    // Insert messages
    $conn->query("INSERT INTO messages (sender_id, receiver_id, message) VALUES
        (3, 2, 'Hi Professor! I have a question about the calculus assignment.'),
        (2, 3, 'Sure! What specific topic are you struggling with?'),
        (3, 2, 'I''m having trouble with integration by parts.')");
    echo "<p class='success'>✅ Messages created!</p>";
    
} else {
    echo "<p class='info'>ℹ️ Demo data already exists. Skipping...</p>";
}

// Show summary
echo "<h2>📊 Installation Summary</h2>";
echo "<div class='box'>";
$tables = $conn->query("SHOW TABLES");
echo "<p><strong>Tables created:</strong></p><ul>";
while ($row = $tables->fetch_array()) {
    echo "<li>✅ " . $row[0] . "</li>";
}
echo "</ul>";

$users = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$courses = $conn->query("SELECT COUNT(*) as count FROM courses")->fetch_assoc()['count'];
$enrollments = $conn->query("SELECT COUNT(*) as count FROM enrollments")->fetch_assoc()['count'];

echo "<p><strong>📈 Statistics:</strong></p>";
echo "<ul>";
echo "<li>👤 Users: $users</li>";
echo "<li>📚 Courses: $courses</li>";
echo "<li>📝 Enrollments: $enrollments</li>";
echo "</ul>";
echo "</div>";

$conn->close();

echo "
    <h2>🎉 Installation Complete!</h2>
    <p>You can now use the system with the following demo accounts:</p>
    <div class='box'>
        <p><strong>Admin:</strong> admin@studynight.edu / StudyNight2024!</p>
        <p><strong>Tutor:</strong> tutor@studynight.edu / StudyNight2024!</p>
        <p><strong>Student:</strong> student@studynight.edu / StudyNight2024!</p>
    </div>
    <a href='index.php' class='btn'>🚀 Go to Homepage</a>
    <a href='login.php' class='btn' style='background: #34d399; margin-left: 10px;'>🔐 Go to Login</a>
</div>
</body>
</html>";
?>