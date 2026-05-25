<?php
// get_event_data.php
header('Content-Type: application/json');
require_once 'db_connect.php';

$response = [
    'settings' => [],
    'schedule' => []
];

// Fetch Settings
$settings_res = $conn->query("SELECT * FROM event_settings");
if ($settings_res) {
    while ($row = $settings_res->fetch_assoc()) {
        $response['settings'][$row['setting_key']] = $row['setting_value'];
    }
}

// Fetch Schedule
$schedule_res = $conn->query("SELECT * FROM event_schedule ORDER BY event_date ASC, created_at ASC");
if ($schedule_res) {
    while ($row = $schedule_res->fetch_assoc()) {
        $response['schedule'][] = $row;
    }
}

echo json_encode($response);
?>
