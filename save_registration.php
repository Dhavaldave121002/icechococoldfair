<?php
// save_registration.php
include 'db_connect.php';

// 1. Get POST data
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data) {
    echo json_encode(['status' => 'error', 'message' => 'No data received']);
    exit;
}

// 2. Prepare Variables
$id = $data['id'] ?? null;
$type = $data['type'] ?? 'Visitor';
$name = $data['name'] ?? '';
$company = $data['company'] ?? '';
$email = $data['email'] ?? '';
$phone = $data['phone'] ?? '';
$category = $data['category'] ?? '';
$status = $data['status'] ?? 'Pending';
$qr_status = 'Sent'; // Default as per logic

if ($id) {
    // 3a. Update existing record
    $stmt = $conn->prepare("UPDATE registrations SET type=?, name=?, company=?, email=?, phone=?, status=? WHERE id=?");
    $stmt->bind_param("ssssssi", $type, $name, $company, $email, $phone, $status, $id);
} else {
    // 3b. Insert into MySQL
    $stmt = $conn->prepare("INSERT INTO registrations (type, name, company, email, phone, category, status, qr_status, submitted_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
    $stmt->bind_param("ssssssss", $type, $name, $company, $email, $phone, $category, $status, $qr_status);
}

if ($stmt->execute()) {
    $action = $id ? 'Updated' : 'Saved';
    echo json_encode(['status' => 'success', 'message' => "Successfully $action"]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Database Error: ' . $stmt->error]);
}

$stmt->close();
$conn->close();
?>
