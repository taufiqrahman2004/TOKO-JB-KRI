<?php
session_start();
require 'config.php';

header('Content-Type: application/json');

if(!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => true, 'message' => 'Not authenticated']);
    exit;
}

$product_id = $_GET['id'] ?? 0;

if(!$product_id) {
    echo json_encode(['error' => true, 'message' => 'Product ID required']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT id, judul, harga_dp, harga_total, deskripsi, status
        FROM products 
        WHERE id = ? AND user_id = ?
    ");
    $stmt->execute([$product_id, $_SESSION['user_id']]);
    $product = $stmt->fetch();
    
    if($product) {
        echo json_encode([
            'error' => false,
            'product' => $product
        ]);
    } else {
        echo json_encode([
            'error' => true,
            'message' => 'Product not found'
        ]);
    }
} catch(Exception $e) {
    echo json_encode([
        'error' => true,
        'message' => 'Database error'
    ]);
}
?>