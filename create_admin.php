<?php
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'studynight_db';

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$password = password_hash('StudyNight2024!', PASSWORD_DEFAULT);

// Check if admin exists
$check = $conn->query("SELECT id FROM users WHERE email = 'admin@studynight.edu'");

if ($check->num_rows > 0) {
    echo "✅ Admin already exists!<br>";
} else {
    $sql = "INSERT INTO users (full_name, email, phone, role, specialization, password_hash, status, is_verified, created_at) 
            VALUES (
                'System Administrator',
                'admin@studynight.edu',
                '+255712345678',
                'admin',
                'System Management',
                '$password',
                'active',
                1,
                NOW()
            )";
    
    if ($conn->query($sql)) {
        echo "✅ Admin user created successfully!<br>";
    } else {
        echo "❌ Error: " . $conn->error . "<br>";
    }
}

// Show all users
$result = $conn->query("SELECT id, full_name, email, role, status FROM users");
echo "<h2>All Users:</h2>";
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th></tr>";
while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . $row['id'] . "</td>";
    echo "<td>" . $row['full_name'] . "</td>";
    echo "<td>" . $row['email'] . "</td>";
    echo "<td>" . $row['role'] . "</td>";
    echo "<td>" . $row['status'] . "</td>";
    echo "</tr>";
}
echo "</table>";

echo "<br><strong>🔐 Login with:</strong><br>";
echo "Email: admin@studynight.edu<br>";
echo "Password: StudyNight2024!<br>";
echo "<br><a href='login.php'>Go to Login</a>";

$conn->close();
?>