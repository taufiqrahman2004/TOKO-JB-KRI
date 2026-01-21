<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $purchase_id = $_POST['purchase_id'] ?? 0;
    $product_id = $_POST['product_id'] ?? 0;
    
    // Validasi kepemilikan pembelian
    $stmt = $pdo->prepare("SELECT id FROM purchases WHERE id = ? AND buyer_id = ?");
    $stmt->execute([$purchase_id, $_SESSION['user_id']]);
    
    if ($stmt->fetch()) {
        $target_dir = "uploads/proofs/{$product_id}/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        $filename = uniqid() . '_' . basename($_FILES["proof_file"]["name"]);
        $target_file = $target_dir . $filename;
        
        if (move_uploaded_file($_FILES["proof_file"]["tmp_name"], $target_file)) {
            // Update database
            $update_stmt = $pdo->prepare("UPDATE purchases SET proof_file = ? WHERE id = ?");
            $update_stmt->execute([$filename, $purchase_id]);
            
            // Buat notifikasi untuk penjual
            $stmt_purchase = $pdo->prepare("
                SELECT p.product_id, pr.user_id as seller_id, pr.judul
                FROM purchases p
                JOIN products pr ON p.product_id = pr.id
                WHERE p.id = ?
            ");
            $stmt_purchase->execute([$purchase_id]);
            $purchase_data = $stmt_purchase->fetch();
            
            if ($purchase_data) {
                $notification = $pdo->prepare("
                    INSERT INTO notifications 
                    (user_id, product_id, pesan, dibaca, created_at)
                    VALUES (?, ?, ?, 0, NOW())
                ");
                
                $message = "📸 BUKTI PEMBAYARAN DIUPLOAD!\n\n📦 {$purchase_data['judul']}\n👤 Pembeli telah mengupload bukti pembayaran\n\n✅ Cek di dashboard Anda!";
                
                $notification->execute([$purchase_data['seller_id'], $purchase_data['product_id'], $message]);
            }
            
            echo json_encode(['success' => true, 'message' => 'Bukti pembayaran berhasil diupload']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal mengupload file']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Pembelian tidak ditemukan']);
    }
}
?>