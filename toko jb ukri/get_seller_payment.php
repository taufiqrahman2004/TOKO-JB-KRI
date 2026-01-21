<?php
require 'config.php';
header('Content-Type: application/json');

if(!isLogin()) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$product_id = $_GET['id'] ?? 0;
if(!$product_id) {
    echo json_encode(['error' => 'No product ID']);
    exit;
}

$stmt = $pdo->prepare("
    SELECT u.dana_number, u.gopay_number, u.ovo_number, 
           u.bank_name, u.bank_account, u.bank_owner, u.nama
    FROM products p 
    JOIN users u ON p.user_id = u.id 
    WHERE p.id = ?
");
$stmt->execute([$product_id]);
$seller = $stmt->fetch(PDO::FETCH_ASSOC);

if($seller) {
    echo json_encode($seller);
} else {
    echo json_encode(['error' => 'Seller not found']);
}
?>
