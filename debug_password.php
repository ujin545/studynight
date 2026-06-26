<?php
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'studynight_db';

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$email = 'ujinkenny74@gmail.com';
$result = $conn->query("SELECT * FROM users WHERE email = '$email'");

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    echo "<h2>User Found</h2>";
    echo "<pre>";
    print_r($row);
    echo "</pre>";
    
    // Check password
    $password = 'StudyNight2024!';
    if (password_verify($password, $row['password_hash'])) {
        echo "<p style='color:green;'>✅ Password is CORRECT!</p>";
    } else {
        echo "<p style='color:red;'>❌ Password is WRONG!</p>";
        echo "<p>Current hash: " . $row['password_hash'] . "</p>";
        echo "<p>Resetting password...</p>";
        
        $newHash = password_hash('StudyNight2024!', PASSWORD_DEFAULT);
        $conn->query("UPDATE users SET password_hash = '$newHash' WHERE email = '$email'");
        echo "<p style='color:green;'>✅ Password reset! Try again.</p>";
    }
} else {
    echo "<p style='color:red;'>❌ User not found</p>";
}

$conn->close();
echo "<br><a href='login.php'>Go to Login</a>";
?>