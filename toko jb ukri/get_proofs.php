<?php
session_start();
require 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$product_id = $_GET['product_id'] ?? 0;

try {
    // 1. Cek apakah user adalah penjual produk ini
    $stmt = $pdo->prepare("SELECT user_id FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
    
    if (!$product || $product['user_id'] != $_SESSION['user_id']) {
        echo json_encode(['success' => false, 'message' => 'Akses ditolak']);
        exit;
    }
    
    // 2. Ambil data pembelian
    $stmt_purchase = $pdo->prepare("
        SELECT p.*, u.nama as buyer_name, u.nomor_wa as buyer_phone
        FROM purchases p
        JOIN users u ON p.buyer_id = u.id
        WHERE p.product_id = ? AND p.status = 'completed'
        ORDER BY p.created_at DESC 
        LIMIT 1
    ");
    $stmt_purchase->execute([$product_id]);
    $purchase = $stmt_purchase->fetch();
    
    if (!$purchase) {
        echo json_encode(['success' => false, 'has_proof' => false, 'message' => 'Belum ada pembelian']);
        exit;
    }
    
    // 3. Cek file bukti pembayaran
    $proof_dir = "uploads/proofs/{$product_id}";
    $proof_files = [];
    $has_proof = false;
    
    if (is_dir($proof_dir)) {
        $files = glob($proof_dir . '/*.{jpg,jpeg,png,gif,pdf}', GLOB_BRACE);
        foreach ($files as $file) {
            $proof_files[] = [
                'url' => $file,
                'name' => basename($file),
                'type' => pathinfo($file, PATHINFO_EXTENSION)
            ];
        }
        $has_proof = count($proof_files) > 0;
    }
    
    // 4. Siapkan response
    $response = [
        'success' => true,
        'has_proof' => $has_proof,
        'buyer_info' => [
            'name' => $purchase['buyer_name'],
            'phone' => $purchase['buyer_phone'],
            'amount' => $purchase['amount'],
            'payment_method' => $purchase['payment_method'],
            'bank_name' => $purchase['bank_name'],
            'order_id' => $purchase['order_id'],
            'date' => date('d/m/Y H:i', strtotime($purchase['created_at']))
        ],
        'proof_files' => $proof_files,
        'purchase_details' => [
            'status' => $purchase['status'],
            'payment_status' => $purchase['payment_status'],
            'transaction_time' => $purchase['transaction_time']
        ]
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>