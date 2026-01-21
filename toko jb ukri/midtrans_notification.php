<?php
require_once 'config.php';

// Log incoming notification
file_put_contents('midtrans_notifications.log', date('Y-m-d H:i:s') . ' - ' . file_get_contents('php://input') . "\n", FILE_APPEND);

// Handle notification
$result = handle_midtrans_notification();

if ($result['error']) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => $result['message']]);
} else {
    http_response_code(200);
    echo json_encode(['status' => 'success', 'message' => 'Notification processed']);
}
?>