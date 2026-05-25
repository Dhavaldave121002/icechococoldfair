<?php
header('Content-Type: application/json');
include 'db_connect.php';

$data = json_decode(file_get_contents('php://input'), true);

if (isset($data['qr_content'])) {
    $qr_content = $data['qr_content'];
    
    // Check if the QR content matches an email in the database
    // The QR might be in format: "Type: Name | Company | Email"
    $search_term = trim($qr_content);
    
    if (strpos($qr_content, '|') !== false) {
        $parts = explode('|', $qr_content);
        $search_term = trim(end($parts));
    }

    // Using prepared statement for security
    $stmt = $conn->prepare("SELECT * FROM registrations WHERE email = ? LIMIT 1");
    $stmt->bind_param("s", $search_term);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        echo json_encode([
            'status' => 'success',
            'message' => 'Verified Successfully',
            'data' => [
                'name' => $user['name'],
                'type' => $user['type'],
                'company' => $user['company'] ?? 'N/A',
                'status' => $user['status']
            ]
        ]);
    } else {
        echo json_encode([
            'status' => 'error',
            'message' => 'Not Registered'
        ]);
    }
    $stmt->close();
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid ID']);
}

$conn->close();
?>
