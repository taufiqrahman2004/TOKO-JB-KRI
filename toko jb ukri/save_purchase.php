<?php
session_start();
require 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

try {
    $product_id = $_POST['product_id'] ?? '';
    $order_id = $_POST['order_id'] ?? '';
    $price = $_POST['price'] ?? 0;
    $seller_id = $_POST['seller_id'] ?? 0;
    $payment_method = $_POST['payment_method'] ?? '';
    $bank = $_POST['bank'] ?? '';
    $buyer_id = $_SESSION['user_id'];
    
    // 1. Cek apakah produk masih tersedia
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND status = 'approved'");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
    
    if (!$product) {
        echo json_encode(['success' => false, 'message' => 'Produk tidak tersedia']);
        exit;
    }
    
    // 2. Cek apakah sudah ada pembelian untuk produk ini
    $check_stmt = $pdo->prepare("SELECT id FROM purchases WHERE product_id = ? AND status = 'completed'");
    $check_stmt->execute([$product_id]);
    
    if ($check_stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Produk sudah terjual']);
        exit;
    }
    
    // 3. Mulai transaksi
    $pdo->beginTransaction();
    
    // 4. Simpan data pembelian ke tabel purchases
    $insert_purchase = $pdo->prepare("
        INSERT INTO purchases 
        (order_id, product_id, seller_id, buyer_id, amount, status, payment_method, bank_name, midtrans_order_id, payment_status, transaction_time, created_at)
        VALUES (?, ?, ?, ?, ?, 'completed', ?, ?, ?, 'settlement', NOW(), NOW())
    ");
    
    $insert_purchase->execute([
        $order_id,
        $product_id,
        $seller_id,
        $buyer_id,
        $price,
        $payment_method,
        $bank,
        $order_id . '-MIDTRANS'
    ]);
    
    $purchase_id = $pdo->lastInsertId();
    
    // 5. Update status produk menjadi 'soldout'
    $update_product = $pdo->prepare("UPDATE products SET status = 'soldout' WHERE id = ?");
    $update_product->execute([$product_id]);
    
    // 6. Buat notifikasi untuk penjual
    $notification_seller = $pdo->prepare("
        INSERT INTO notifications 
        (user_id, product_id, pesan, dibaca, created_at)
        VALUES (?, ?, ?, 0, NOW())
    ");
    
    $seller_message = "🎉 PRODUK TERJUAL!\n\n📦 {$product['judul']}\n💰 Rp " . number_format($price) . "\n👤 Pembeli: {$_SESSION['user_nama']}\n📋 Order ID: {$order_id}\n💳 Metode: " . strtoupper($payment_method) . "\n\n💬 Hubungi pembeli via WhatsApp untuk pengiriman!";
    
    $notification_seller->execute([
        $seller_id,
        $product_id,
        $seller_message
    ]);
    
    // 7. Buat notifikasi untuk pembeli
    $notification_buyer = $pdo->prepare("
        INSERT INTO notifications 
        (user_id, product_id, pesan, dibaca, created_at)
        VALUES (?, ?, ?, 0, NOW())
    ");
    
    // Ambil data penjual
    $stmt_seller = $pdo->prepare("SELECT nama, nomor_wa FROM users WHERE id = ?");
    $stmt_seller->execute([$seller_id]);
    $seller = $stmt_seller->fetch();
    
    $buyer_message = "✅ PEMBELIAN BERHASIL!\n\n📦 {$product['judul']}\n💰 Rp " . number_format($price) . "\n👤 Penjual: {$seller['nama']}\n📱 WhatsApp: {$seller['nomor_wa']}\n📋 Order ID: {$order_id}\n💳 Metode: " . strtoupper($payment_method) . "\n\n💬 Hubungi penjual via WhatsApp untuk pengiriman!";
    
    $notification_buyer->execute([
        $buyer_id,
        $product_id,
        $buyer_message
    ]);
    
    // 8. Commit transaksi
    $pdo->commit();
    
    // 9. Ambil data untuk response
    $stmt_buyer = $pdo->prepare("SELECT nama, nomor_wa FROM users WHERE id = ?");
    $stmt_buyer->execute([$buyer_id]);
    $buyer = $stmt_buyer->fetch();
    
    echo json_encode([
        'success' => true,
        'message' => 'Pembelian berhasil disimpan',
        'data' => [
            'purchase_id' => $purchase_id,
            'order_id' => $order_id,
            'product_id' => $product_id,
            'buyer_name' => $buyer['nama'],
            'buyer_phone' => $buyer['nomor_wa'],
            'seller_name' => $seller['nama'],
            'seller_phone' => $seller['nomor_wa']
        ]
    ]);
    
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>