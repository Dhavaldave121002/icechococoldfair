<?php
include 'db_connect.php';

$sql = "CREATE TABLE IF NOT EXISTS gallery_images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    image_path VARCHAR(255) NOT NULL,
    title VARCHAR(100) DEFAULT '',
    description TEXT,
    uploaded_at DATETIME DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql) === TRUE) {
    echo "Gallery table created successfully.";
} else {
    echo "Error creating table: " . $conn->error;
}

$conn->close();
?>
