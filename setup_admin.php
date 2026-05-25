<?php
include 'db_connect.php';

// Create admin_users table
$sql = "CREATE TABLE IF NOT EXISTS admin_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    last_login DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql) === TRUE) {
    echo "Table 'admin_users' created or already exists.<br>";
} else {
    die("Error creating table: " . $conn->error);
}

// Insert default user if not exists
$username = 'admin';
$password = 'admin123';
$hashed_password = password_hash($password, PASSWORD_BCRYPT);

$stmt = $conn->prepare("INSERT IGNORE INTO admin_users (username, password) VALUES (?, ?)");
$stmt->bind_param("ss", $username, $hashed_password);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        echo "Default admin user created successfully!<br>";
        echo "Username: <b>admin</b><br>";
        echo "Password: <b>admin123</b><br>";
    } else {
        echo "Admin user 'admin' already exists.<br>";
    }
} else {
    echo "Error inserting user: " . $stmt->error;
}

$stmt->close();
$conn->close();

echo "<br><a href='admin_login.php'>Go to Login</a>";
?>
