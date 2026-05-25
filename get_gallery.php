<?php
header('Content-Type: application/json');
include 'db_connect.php';

$sql = "SELECT * FROM gallery_images ORDER BY uploaded_at DESC";
$result = $conn->query($sql);

$images = [];
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $images[] = $row;
    }
}

echo json_encode($images);
$conn->close();
?>
