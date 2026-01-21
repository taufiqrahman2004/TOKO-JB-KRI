<?php
session_start();
require 'config.php';

header('Content-Type: application/json');

if(!isset($_SESSION['user_id'])) {
    echo json_encode(['unread_count' => 0]);
    exit;
}

try {
    // Count unread notifications
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND dibaca = 0");
    $stmt->execute([$_SESSION['user_id']]);
    $result = $stmt->fetch();
    $unread_count = $result['count'] ?? 0;
    
    // Get latest notification message
    $latest_message = '';
    if($unread_count > 0) {
        $stmt = $pdo->prepare("SELECT pesan FROM notifications WHERE user_id = ? AND dibaca = 0 ORDER BY created_at DESC LIMIT 1");
        $stmt->execute([$_SESSION['user_id']]);
        $notification = $stmt->fetch();
        if($notification) {
            $latest_message = substr($notification['pesan'], 0, 100) . '...';
        }
    }
    
    echo json_encode([
        'unread_count' => $unread_count,
        'latest_notification' => $latest_message
    ]);
} catch(Exception $e) {
    echo json_encode(['unread_count' => 0]);
}
?>