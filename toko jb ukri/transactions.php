<?php 
require 'config.php'; 
if(!isLogin()) header('Location: index.php');

if(isset($_POST['process_payment'])) {
    $product_id = $_POST['product_id'];
    $payment_method = $_POST['payment_method'];
    $user_id = $_SESSION['user_id'];
    
    // Simpan transaksi
    $stmt = $pdo->prepare("INSERT INTO transactions (product_id, buyer_id, seller_id, payment_method, status, amount_dp, amount_total, created_at) VALUES (?, ?, (SELECT user_id FROM products WHERE id=?), ?, 'pending', ?, ?, NOW())");
    $stmt->execute([$product_id, $user_id, $product_id, $payment_method, $_POST['amount_dp'], $_POST['amount_total']]);
    
    $transaction_id = $pdo->lastInsertId();
    
    // Kirim notif ke seller
    $seller_id = $pdo->query("SELECT user_id FROM products WHERE id=$product_id")->fetchColumn();
    $stmt_notif = $pdo->prepare("INSERT INTO notifications (user_id, pesan, dari_user_id) VALUES (?, ?, ?)");
    $stmt_notif->execute([$seller_id, "🎉 Ada pembeli baru untuk barangmu! Cek transaksi ID: $transaction_id", $user_id]);
    
    header("Location: transaction_success.php?id=$transaction_id");
    exit;
}
?>
