<?php
// update_status.php
include 'db_connect.php';

// Get JSON Input
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data) {
    echo json_encode(['status' => 'error', 'message' => 'No data']);
    exit;
}

$action = $data['action'] ?? '';
$id = $data['id'] ?? 0;
$new_status = $data['status'] ?? '';

if ($action === 'update_status' && $id && $new_status) {
    $stmt = $conn->prepare("UPDATE registrations SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $new_status, $id);
    if ($stmt->execute()) {
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error', 'message' => $conn->error]);
    }
    $stmt->close();

} elseif ($action === 'delete' && $id) {
    $stmt = $conn->prepare("DELETE FROM registrations WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error', 'message' => $conn->error]);
    }
    $stmt->close();

} elseif ($action === 'delete_gallery' && $id) {
    // 1. Get path
    $params = [$id];
    $res = $conn->execute_query("SELECT image_path FROM gallery_images WHERE id = ?", $params);
    if($res->num_rows > 0) {
        $row = $res->fetch_assoc();
        $path = $row['image_path'];
        if(file_exists($path)) { unlink($path); }
    }

    // 2. Delete DB
    $stmt = $conn->prepare("DELETE FROM gallery_images WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error', 'message' => $conn->error]);
    }
    $stmt->close();

} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid Request']);
}

$conn->close();
?>
