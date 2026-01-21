<?php 
ob_start();
session_start();
require 'config.php';

// 🔒 Cek session hijacking
if(isset($_SESSION['user_agent']) && $_SESSION['user_agent'] !== ($_SERVER['HTTP_USER_AGENT'] ?? '')) {
    session_destroy();
    header('Location: index.php');
    exit;
}

if(!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

// ✅ FIXED: ADMIN BLOCK - Redirect admin ke admin.php
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id=? LIMIT 1");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    
    if(!$user) {
        session_destroy();
        header('Location: index.php');
        exit;
    }
    
    // ✅ PERIKSA APAKAH USER ADALAH ADMIN
    if(isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1) {
        header('Location: admin.php');
        exit;
    }
    
    // ✅ DOUBLE CHECK DI DATABASE
    if(isset($user['is_admin']) && $user['is_admin'] == 1) {
        header('Location: admin.php');
        exit;
    }
    
    // Simpan nama user ke session jika belum ada
    if(!isset($_SESSION['user_nama'])) {
        $_SESSION['user_nama'] = $user['nama'];
    }
    
} catch(Exception $e) {
    session_destroy();
    header('Location: index.php');
    exit;
}

$success = $error = '';

// 🔒 Validasi CSRF untuk semua POST actions
if($_SERVER['REQUEST_METHOD'] === 'POST') {
    if(!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        die('❌ Invalid CSRF token');
    }
}

// 🔒 HANDLE SOLD OUT dengan validasi
if(isset($_POST['mark_soldout'])) {
    $product_id = validate_input($_POST['product_id'], 'int');
    
    if($product_id) {
        // 🔒 Pastikan product milik user yang bersangkutan
        $stmt = $pdo->prepare("UPDATE products SET status='soldout' WHERE id=? AND user_id=?");
        if($stmt->execute([$product_id, $_SESSION['user_id']])) {
            $success = "✅ Produk ditandai SOLD OUT!";
            
            // Log activity
            log_activity($_SESSION['user_id'], 'mark_soldout', "Product ID: {$product_id}");
        } else {
            $error = "❌ Gagal update produk";
        }
    }
}

// 🔒 HANDLE DELETE dengan validasi
if(isset($_POST['delete_product'])) {
    $product_id = validate_input($_POST['product_id'], 'int');
    
    if($product_id) {
        // 🔒 Verifikasi kepemilikan sebelum delete
        $stmt = $pdo->prepare("SELECT id, judul FROM products WHERE id=? AND user_id=?");
        $stmt->execute([$product_id, $_SESSION['user_id']]);
        $product = $stmt->fetch();
        
        if($product) {
            // Hapus gambar produk
            $upload_dir = "uploads/{$product_id}";
            if(is_dir($upload_dir)) {
                $files = glob($upload_dir . '/*');
                foreach($files as $file) {
                    if(is_file($file)) unlink($file);
                }
                rmdir($upload_dir);
            }
            
            // Hapus gambar bukti pembayaran jika ada
            $proof_dir = "uploads/proofs/{$product_id}";
            if(is_dir($proof_dir)) {
                $proof_files = glob($proof_dir . '/*');
                foreach($proof_files as $file) {
                    if(is_file($file)) unlink($file);
                }
                rmdir($proof_dir);
            }
            
            // Hapus dari database
            $pdo->beginTransaction();
            try {
                // Hapus notifikasi terkait produk
                $stmt = $pdo->prepare("DELETE FROM notifications WHERE product_id=?");
                $stmt->execute([$product_id]);
                
                // Hapus gambar produk
                $stmt = $pdo->prepare("DELETE FROM product_images WHERE product_id=?");
                $stmt->execute([$product_id]);
                
                // Hapus reviews
                $stmt = $pdo->prepare("DELETE FROM product_reviews WHERE product_id=?");
                $stmt->execute([$product_id]);
                
                // Hapus purchases
                $stmt = $pdo->prepare("DELETE FROM purchases WHERE product_id=?");
                $stmt->execute([$product_id]);
                
                // Hapus produk
                $stmt = $pdo->prepare("DELETE FROM products WHERE id=? AND user_id=?");
                $stmt->execute([$product_id, $_SESSION['user_id']]);
                
                $pdo->commit();
                
                // Log activity
                log_activity($_SESSION['user_id'], 'delete_product', "Product: {$product['judul']} (ID: {$product_id})");
                
                $success = "✅ Produk dihapus permanen!";
            } catch(Exception $e) {
                $pdo->rollBack();
                $error = "❌ Gagal menghapus produk: " . $e->getMessage();
            }
        } else {
            $error = "❌ Produk tidak ditemukan atau tidak ada akses!";
        }
    }
}

// 🔒 GET USER PRODUCTS dengan data lengkap
$stmt = $pdo->prepare("
    SELECT 
        p.*,
        u.nama as buyer_name,
        u.nomor_wa as buyer_wa,
        pur.order_id as purchase_order_id,
        pur.amount as purchase_amount,
        pur.payment_method,
        pur.bank_name,
        pur.payment_status,
        pur.created_at as purchase_date,
        pur.settlement_time,
        pur.proof_file,
        COUNT(DISTINCT pur.id) as total_sales
    FROM products p
    LEFT JOIN purchases pur ON p.id = pur.product_id AND pur.status = 'completed'
    LEFT JOIN users u ON pur.buyer_id = u.id
    WHERE p.user_id = ?
    GROUP BY p.id
    ORDER BY 
        CASE p.status 
            WHEN 'approved' THEN 1
            WHEN 'pending' THEN 2
            WHEN 'soldout' THEN 3
            ELSE 4
        END,
        p.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$user_products = $stmt->fetchAll();

// 🔒 Ambil data rekening user dengan benar
$stmt = $pdo->prepare("
    SELECT 
        nomor_rekening, 
        nama_bank, 
        dana_number, 
        gopay_number, 
        ovo_number,
        nama,
        nomor_wa
    FROM users 
    WHERE id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$rekening_data = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

// Cek apakah ada minimal satu rekening yang terisi
$has_rekening = false;
$payment_methods = [];
if($rekening_data) {
    if(!empty($rekening_data['nomor_rekening'])) {
        $has_rekening = true;
        $payment_methods[] = [
            'type' => 'bank',
            'name' => $rekening_data['nama_bank'] ?? 'Bank',
            'number' => $rekening_data['nomor_rekening'],
            'holder' => $rekening_data['nama']
        ];
    }
    if(!empty($rekening_data['dana_number'])) {
        $has_rekening = true;
        $payment_methods[] = [
            'type' => 'dana',
            'name' => 'DANA',
            'number' => $rekening_data['dana_number'],
            'holder' => $rekening_data['nama']
        ];
    }
    if(!empty($rekening_data['gopay_number'])) {
        $has_rekening = true;
        $payment_methods[] = [
            'type' => 'gopay',
            'name' => 'GoPay',
            'number' => $rekening_data['gopay_number'],
            'holder' => $rekening_data['nama']
        ];
    }
    if(!empty($rekening_data['ovo_number'])) {
        $has_rekening = true;
        $payment_methods[] = [
            'type' => 'ovo',
            'name' => 'OVO',
            'number' => $rekening_data['ovo_number'],
            'holder' => $rekening_data['nama']
        ];
    }
}

// COUNT STATS
$approved_count = $pending_count = $soldout_count = $total_sales = 0;
$total_revenue = 0;

foreach($user_products as $p) {
    if($p['status'] == 'approved') $approved_count++;
    elseif($p['status'] == 'pending') $pending_count++;
    elseif($p['status'] == 'soldout') $soldout_count++;
    
    if($p['total_sales'] > 0) {
        $total_sales += $p['total_sales'];
        $total_revenue += ($p['purchase_amount'] * $p['total_sales']);
    }
}

// Ambil data notifikasi belum dibaca
$unread_notifications = 0;
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND dibaca = 0");
    $stmt->execute([$_SESSION['user_id']]);
    $result = $stmt->fetch();
    $unread_notifications = $result['count'] ?? 0;
} catch(Exception $e) {
    error_log("Error counting notifications: " . $e->getMessage());
}

// Ambil 5 pembelian terbaru untuk history
$stmt = $pdo->prepare("
    SELECT 
        pur.*,
        p.judul as product_name,
        p.user_id as seller_id,
        u.nama as seller_name,
        u.nomor_wa as seller_phone
    FROM purchases pur
    JOIN products p ON pur.product_id = p.id
    JOIN users u ON pur.seller_id = u.id
    WHERE pur.buyer_id = ?
    ORDER BY pur.created_at DESC
    LIMIT 5
");
$stmt->execute([$_SESSION['user_id']]);
$purchase_history = $stmt->fetchAll();

// 🔒 Generate CSRF token baru
$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🏠 Dashboard Saya - <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #10b981;
            --secondary: #f59e0b;
            --danger: #ef4444;
            --success: #059669;
            --warning: #d97706;
            --info: #3b82f6;
            --purple: #8b5cf6;
            --pink: #ec4899;
            --payment-blue: linear-gradient(135deg, #3B82F6, #1D4ED8);
            --proof-orange: linear-gradient(135deg, #F59E0B, #D97706);
            --bg-light: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            --card-bg: rgba(255, 255, 255, 0.95);
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.12);
            --shadow-md: 0 4px 6px rgba(0,0,0,0.1);
            --shadow-lg: 0 10px 25px rgba(0,0,0,0.15);
            --shadow-xl: 0 20px 40px rgba(0,0,0,0.2);
        }
        
        * { 
            margin: 0; 
            padding: 0; 
            box-sizing: border-box; 
        }
        
        body { 
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif; 
            background: var(--bg-light);
            min-height: 100vh; 
            color: #1f2937;
            line-height: 1.6;
        }
        
        .topbar { 
            background: white; 
            box-shadow: var(--shadow-lg); 
            padding: 15px 0; 
            position: sticky;
            top: 0;
            z-index: 1000;
            border-bottom: 3px solid var(--primary);
        }
        
        .topbar-content { 
            max-width: 1400px; 
            margin: 0 auto; 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            padding: 0 20px; 
        }
        
        .logo { 
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .logo-icon {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--primary), var(--info));
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 1.2rem;
        }
        
        .logo-text h3 { 
            color: var(--primary); 
            margin: 0; 
            font-size: 1.6rem; 
            font-weight: 800;
            line-height: 1.2;
        }
        
        .logo-text span { 
            display: block; 
            font-size: 0.85rem; 
            color: #6b7280; 
            font-weight: 500; 
        }
        
        .user-info { 
            display: flex; 
            align-items: center; 
            gap: 20px; 
        }
        
        .user-avatar { 
            width: 50px; 
            height: 50px; 
            border-radius: 50%; 
            background: linear-gradient(135deg, var(--primary), var(--info)); 
            color: white; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            font-weight: 700; 
            font-size: 1.2rem; 
            box-shadow: var(--shadow-md);
            border: 3px solid white;
        }
        
        .nav-links {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .nav-link { 
            color: var(--primary); 
            text-decoration: none; 
            padding: 10px 20px; 
            border-radius: 25px; 
            transition: all 0.3s; 
            font-weight: 600; 
            border: 2px solid var(--primary); 
            background: white; 
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.9rem;
        }
        
        .nav-link:hover { 
            background: var(--primary); 
            color: white; 
            transform: translateY(-2px); 
            box-shadow: var(--shadow-md); 
        }
        
        .notification-badge {
            position: relative;
        }
        
        .notification-count {
            position: absolute;
            top: -8px;
            right: -8px;
            background: var(--danger);
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            font-weight: 700;
        }
        
        .container { 
            max-width: 1400px; 
            margin: 0 auto; 
            padding: 30px 20px; 
        }
        
        /* Stats Grid */
        .stats-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); 
            gap: 25px; 
            margin-bottom: 40px; 
        }
        
        .stat-card { 
            background: var(--card-bg); 
            backdrop-filter: blur(10px); 
            border-radius: 20px; 
            padding: 25px; 
            text-align: center; 
            border: 2px solid rgba(16,185,129,0.1); 
            box-shadow: var(--shadow-md); 
            transition: all 0.3s; 
            position: relative;
            overflow: hidden;
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary), var(--info));
        }
        
        .stat-card:hover { 
            transform: translateY(-5px); 
            border-color: var(--primary); 
            box-shadow: var(--shadow-lg); 
        }
        
        .stat-icon {
            font-size: 2.5rem;
            margin-bottom: 15px;
            opacity: 0.8;
        }
        
        .stat-number { 
            font-size: 2.5rem; 
            font-weight: 800; 
            background: linear-gradient(135deg, var(--primary), var(--info)); 
            -webkit-background-clip: text; 
            -webkit-text-fill-color: transparent; 
            margin-bottom: 8px; 
            line-height: 1;
        }
        
        .stat-label { 
            font-size: 1rem; 
            color: #4b5563; 
            font-weight: 600; 
        }
        
        .stat-subtext {
            font-size: 0.85rem;
            color: #9ca3af;
            margin-top: 8px;
        }
        
        /* Sections */
        .section { 
            background: var(--card-bg); 
            backdrop-filter: blur(10px); 
            border-radius: 20px; 
            padding: 30px; 
            margin-bottom: 30px; 
            box-shadow: var(--shadow-md); 
            border: 1px solid rgba(255,255,255,0.4); 
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .section h2 { 
            color: #1f2937; 
            margin: 0; 
            font-size: 1.8rem; 
            display: flex; 
            align-items: center; 
            gap: 12px; 
            background: linear-gradient(135deg, var(--primary), var(--info)); 
            -webkit-background-clip: text; 
            -webkit-text-fill-color: transparent; 
            font-weight: 700;
        }
        
        .section-title-icon {
            font-size: 1.5rem;
        }
        
        /* Product Grid */
        .product-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); 
            gap: 25px; 
        }
        
        .product-card { 
            background: white; 
            border-radius: 20px; 
            padding: 25px; 
            box-shadow: var(--shadow-md); 
            transition: all 0.4s; 
            border: 2px solid #f3f4f6; 
            position: relative; 
            overflow: hidden; 
            height: 100%;
            display: flex;
            flex-direction: column;
        }
        
        .product-card::before { 
            content: ''; 
            position: absolute; 
            top: 0; 
            left: 0; 
            right: 0; 
            height: 4px; 
            background: linear-gradient(90deg, var(--primary), var(--secondary)); 
        }
        
        .product-card:hover { 
            transform: translateY(-8px); 
            box-shadow: var(--shadow-lg); 
            border-color: var(--primary); 
        }
        
        .product-card.soldout { 
            opacity: 0.9; 
            border-color: #d1d5db; 
        }
        
        .product-card.soldout::before {
            background: linear-gradient(90deg, var(--danger), #9ca3af);
        }
        
        .product-card.soldout::after { 
            content: '🔴 SOLD OUT'; 
            position: absolute; 
            top: 15px; 
            right: 15px; 
            background: var(--danger); 
            color: white; 
            padding: 8px 15px; 
            border-radius: 20px; 
            font-weight: 700; 
            font-size: 0.8rem; 
            z-index: 10; 
            box-shadow: var(--shadow-sm);
        }
        
        .product-image-container {
            width: 100%;
            height: 200px;
            border-radius: 15px;
            overflow: hidden;
            margin-bottom: 20px;
            position: relative;
            background: #f3f4f6;
        }
        
        .product-image { 
            width: 100%; 
            height: 100%; 
            object-fit: cover; 
            transition: transform 0.5s;
        }
        
        .product-card:hover .product-image {
            transform: scale(1.05);
        }
        
        .no-image {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, #f3f4f6, #e5e7eb);
            color: #9ca3af;
            font-size: 3rem;
        }
        
        .product-title { 
            font-size: 1.3rem; 
            font-weight: 700; 
            color: #1f2937; 
            margin-bottom: 10px; 
            line-height: 1.3; 
        }
        
        .product-price { 
            font-size: 1.5rem; 
            font-weight: 800; 
            color: var(--primary); 
            margin-bottom: 15px; 
        }
        
        .product-price-dp {
            font-size: 1rem;
            color: #6b7280;
            font-weight: 500;
        }
        
        .product-meta {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
            font-size: 0.85rem;
            color: #6b7280;
        }
        
        .product-status { 
            padding: 8px 16px; 
            border-radius: 20px; 
            font-size: 0.85rem; 
            font-weight: 700; 
            margin-bottom: 20px; 
            display: inline-block; 
            text-align: center;
            min-width: 120px;
        }
        
        .status-pending { 
            background: linear-gradient(135deg, #fef3c7, #fde68a); 
            color: var(--warning); 
            border: 1px solid #fde68a;
        }
        
        .status-approved { 
            background: linear-gradient(135deg, #d1fae5, #a7f3d0); 
            color: var(--success); 
            border: 1px solid #a7f3d0;
        }
        
        .status-soldout { 
            background: linear-gradient(135deg, #f3f4f6, #e5e7eb); 
            color: #6b7280; 
            border: 1px solid #e5e7eb;
        }
        
        /* Buyer Info Box */
        .buyer-info-box {
            background: linear-gradient(135deg, #f0f9ff, #e0f2fe);
            border: 2px solid #bae6fd;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            position: relative;
        }
        
        .buyer-info-box::before {
            content: '👤 Pembeli';
            position: absolute;
            top: -10px;
            left: 20px;
            background: white;
            padding: 0 10px;
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--info);
        }
        
        .buyer-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .buyer-detail-item {
            background: white;
            border-radius: 10px;
            padding: 12px;
            border: 1px solid #e5e7eb;
        }
        
        .buyer-detail-label {
            font-size: 0.75rem;
            color: #6b7280;
            margin-bottom: 5px;
            font-weight: 600;
        }
        
        .buyer-detail-value {
            font-weight: 700;
            color: #1f2937;
            font-size: 0.95rem;
        }
        
        .buyer-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 15px;
        }
        
        /* Payment Buttons */
        .payment-buttons { 
            display: flex; 
            gap: 10px; 
            flex-wrap: wrap; 
            margin-bottom: 15px; 
        }
        
        .btn-payment { 
            flex: 1; 
            padding: 12px 20px; 
            border: none; 
            border-radius: 15px; 
            font-weight: 700; 
            cursor: pointer; 
            transition: all 0.3s; 
            font-size: 0.9rem; 
            background: var(--payment-blue); 
            color: white; 
            box-shadow: var(--shadow-sm); 
            min-width: 140px; 
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .btn-proof { 
            flex: 1; 
            padding: 12px 20px; 
            border: none; 
            border-radius: 15px; 
            font-weight: 700; 
            cursor: pointer; 
            transition: all 0.3s; 
            font-size: 0.9rem; 
            background: var(--proof-orange); 
            color: white; 
            box-shadow: var(--shadow-sm); 
            min-width: 140px; 
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .btn-proof.disabled { 
            background: #9ca3af; 
            cursor: not-allowed; 
            opacity: 0.7; 
        }
        
        .btn-payment:hover, 
        .btn-proof:hover:not(.disabled) { 
            transform: translateY(-2px); 
            box-shadow: var(--shadow-md); 
        }
        
        /* Action Buttons */
        .action-buttons { 
            display: flex; 
            gap: 10px; 
            flex-wrap: wrap; 
            margin-top: auto;
            padding-top: 20px;
            border-top: 1px solid #f3f4f6;
        }
        
        .btn-action { 
            flex: 1; 
            padding: 12px 20px; 
            border: none; 
            border-radius: 12px; 
            font-weight: 700; 
            cursor: pointer; 
            transition: all 0.3s; 
            min-width: 110px; 
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-size: 0.9rem;
        }
        
        .btn-soldout { 
            background: linear-gradient(135deg, var(--warning), #b45309); 
            color: white; 
        }
        
        .btn-delete { 
            background: linear-gradient(135deg, var(--danger), #b91c1c); 
            color: white; 
        }
        
        .btn-action:hover { 
            transform: translateY(-2px); 
            box-shadow: var(--shadow-sm); 
        }
        
        .btn-action:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none !important;
        }
        
        /* Alerts */
        .alert { 
            padding: 20px; 
            border-radius: 15px; 
            margin-bottom: 25px; 
            text-align: center; 
            font-weight: 600; 
            font-size: 1rem; 
            background: linear-gradient(135deg, #d1fae5, #a7f3d0); 
            color: var(--success); 
            border: 2px solid #a7f3d0; 
            box-shadow: var(--shadow-sm);
        }
        
        .alert-error {
            background: linear-gradient(135deg, #fee2e2, #fecaca);
            color: var(--danger);
            border-color: #fecaca;
        }
        
        /* Add Product Button */
        .add-product-btn { 
            position: fixed; 
            bottom: 30px; 
            right: 30px; 
            width: 70px; 
            height: 70px; 
            border-radius: 50%; 
            background: linear-gradient(135deg, var(--primary), var(--success)); 
            color: white; 
            border: 4px solid white; 
            font-size: 1.8rem; 
            font-weight: 700; 
            box-shadow: var(--shadow-xl); 
            cursor: pointer; 
            transition: all 0.4s; 
            text-decoration: none; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            z-index: 1000; 
        }
        
        .add-product-btn:hover { 
            transform: scale(1.15) rotate(10deg); 
            box-shadow: var(--shadow-xl), 0 0 30px rgba(16,185,129,0.5); 
        }
        
        /* Purchase History */
        .purchase-history {
            margin-top: 30px;
        }
        
        .history-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: var(--shadow-sm);
        }
        
        .history-table th {
            background: linear-gradient(135deg, var(--primary), var(--info));
            color: white;
            padding: 15px;
            text-align: left;
            font-weight: 600;
        }
        
        .history-table td {
            padding: 15px;
            border-bottom: 1px solid #f3f4f6;
        }
        
        .history-table tr:hover {
            background: #f8fafc;
        }
        
        .history-table tr:last-child td {
            border-bottom: none;
        }
        
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 700;
            display: inline-block;
        }
        
        .status-completed {
            background: #d1fae5;
            color: var(--success);
        }
        
        .status-pending {
            background: #fef3c7;
            color: var(--warning);
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #6b7280;
        }
        
        .empty-state-icon {
            font-size: 4rem;
            margin-bottom: 20px;
            opacity: 0.5;
        }
        
        .empty-state h3 {
            font-size: 1.5rem;
            color: #4b5563;
            margin-bottom: 10px;
        }
        
        /* Modal Styles */
        .modal { 
            display: none; 
            position: fixed; 
            top: 0; 
            left: 0; 
            width: 100%; 
            height: 100%; 
            background: rgba(0,0,0,0.8); 
            z-index: 10000; 
            align-items: center; 
            justify-content: center; 
            padding: 20px; 
        }
        
        .modal-content { 
            background: white; 
            border-radius: 20px; 
            padding: 30px; 
            max-width: 800px; 
            width: 100%; 
            max-height: 90vh; 
            overflow-y: auto; 
            box-shadow: var(--shadow-xl); 
            position: relative; 
            animation: modalSlideIn 0.3s ease;
        }
        
        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(-50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .close-modal { 
            position: absolute; 
            top: 20px; 
            right: 25px; 
            font-size: 2rem; 
            cursor: pointer; 
            color: #9ca3af; 
            font-weight: 700; 
            transition: color 0.3s;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
        }
        
        .close-modal:hover { 
            color: var(--danger);
            background: #fef2f2;
        }
        
        .proof-image { 
            width: 100%; 
            max-height: 300px; 
            object-fit: contain; 
            border-radius: 12px; 
            margin-bottom: 16px; 
            border: 2px solid #e5e7eb; 
            box-shadow: var(--shadow-sm);
        }
        
        .no-proof { 
            text-align: center; 
            padding: 40px; 
            color: #6b7280; 
        }
        
        /* Payment Methods Modal */
        .payment-methods-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }
        
        .payment-method-card {
            background: #f8fafc;
            border: 2px solid #e5e7eb;
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .payment-method-card:hover,
        .payment-method-card.active {
            border-color: var(--primary);
            background: white;
            transform: translateY(-5px);
            box-shadow: var(--shadow-md);
        }
        
        .payment-method-icon {
            font-size: 2rem;
            margin-bottom: 10px;
            color: var(--primary);
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .topbar-content {
                flex-direction: column;
                gap: 15px;
            }
            
            .nav-links {
                width: 100%;
                justify-content: center;
            }
            
            .product-grid { 
                grid-template-columns: 1fr; 
            }
            
            .payment-buttons, 
            .action-buttons { 
                flex-direction: column; 
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .buyer-details {
                grid-template-columns: 1fr;
            }
            
            .modal-content {
                padding: 20px;
            }
            
            .history-table {
                display: block;
                overflow-x: auto;
            }
        }
        
        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .nav-link {
                padding: 8px 15px;
                font-size: 0.85rem;
            }
            
            .section {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <!-- Top Navigation -->
    <header class="topbar">
        <div class="topbar-content">
            <div class="logo">
                <div class="logo-icon">🏠</div>
                <div class="logo-text">
                    <h3>Dashboard Saya</h3>
                    <span>Halo, <?= e($user['nama']) ?> 👋</span>
                </div>
            </div>
            <div class="user-info">
                <div class="nav-links">
                    <a href="marketplace.php" class="nav-link">
                        <i class="fas fa-store"></i> Marketplace
                    </a>
                    
                    <a href="profile_payment.php" class="nav-link">
                        <i class="fas fa-credit-card"></i> Rekening
                    </a>
                    
                    <a href="notifications.php" class="nav-link notification-badge">
                        <i class="fas fa-bell"></i> Notifikasi
                        <?php if($unread_notifications > 0): ?>
                            <span class="notification-count"><?= e($unread_notifications) ?></span>
                        <?php endif; ?>
                    </a>
                    
                    <a href="purchase_history.php" class="nav-link">
                        <i class="fas fa-history"></i> Riwayat
                    </a>
                    
                    <a href="logout.php" class="nav-link" onclick="return confirm('Yakin ingin keluar?')">
                        <i class="fas fa-sign-out-alt"></i> Keluar
                    </a>
                </div>
                <div class="user-avatar" title="<?= e($user['nama']) ?>">
                    <?= e(strtoupper(substr($user['nama'], 0, 2))) ?>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <div class="container">
        <?php 
        // Display flash messages
        echo display_flash_message();
        
        if($success): ?>
            <div class="alert"><?= e($success) ?></div>
        <?php endif; ?>
        
        <?php if($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <!-- Stats Overview -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">📦</div>
                <div class="stat-number"><?= e($approved_count) ?></div>
                <div class="stat-label">Produk Aktif</div>
                <div class="stat-subtext">Sedang dijual di marketplace</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">⏳</div>
                <div class="stat-number"><?= e($pending_count) ?></div>
                <div class="stat-label">Menunggu Approve</div>
                <div class="stat-subtext">Dalam proses review admin</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">💰</div>
                <div class="stat-number"><?= e($soldout_count) ?></div>
                <div class="stat-label">Terjual</div>
                <div class="stat-subtext">Produk yang sudah laku</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">💵</div>
                <div class="stat-number"><?= format_currency($total_revenue) ?></div>
                <div class="stat-label">Total Pendapatan</div>
                <div class="stat-subtext">Dari <?= e($total_sales) ?> penjualan</div>
            </div>
        </div>

        <!-- My Products Section -->
        <div class="section">
            <div class="section-header">
                <h2><span class="section-title-icon">📦</span> Produk Saya</h2>
                <div style="font-size: 0.9rem; color: #6b7280;">
                    Total: <?= e(count($user_products)) ?> produk
                </div>
            </div>
            
            <?php if(empty($user_products)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">📦</div>
                    <h3>Belum ada produk</h3>
                    <p style="margin-bottom: 20px;">Tambahkan produk jualan pertama Anda!</p>
                    <a href="tambah_produk.php" class="btn-payment" style="max-width: 200px; margin: 0 auto;">
                        <i class="fas fa-plus"></i> Tambah Produk
                    </a>
                </div>
            <?php else: ?>
                <div class="product-grid">
                    <?php foreach($user_products as $product): 
                        // Ambil gambar pertama produk
                        $img_stmt = $pdo->prepare("SELECT nama_file FROM product_images WHERE product_id=? ORDER BY id ASC LIMIT 1");
                        $img_stmt->execute([$product['id']]);
                        $first_image = $img_stmt->fetch();
                        
                        // Tentukan status class
                        $status_class = 'status-pending';
                        $status_text = '⏳ Pending';
                        if($product['status'] == 'approved') {
                            $status_class = 'status-approved';
                            $status_text = '✅ Aktif';
                        } elseif($product['status'] == 'soldout') {
                            $status_class = 'status-soldout';
                            $status_text = '🔴 Sold Out';
                        }
                        
                        // Cek apakah ada pembelian
                        $has_purchase = !empty($product['purchase_order_id']);
                        $has_proof = !empty($product['proof_file']);
                        
                        // Tombol proof: aktif hanya jika ada pembelian
                        $proof_disabled = !$has_purchase;
                        $proof_class = $proof_disabled ? 'btn-proof disabled' : 'btn-proof';
                        $proof_onclick = $proof_disabled ? '' : "openProofModal({$product['id']})";
                    ?>
                        <div class="product-card <?= e($product['status'] == 'soldout' ? 'soldout' : '') ?>">
                            <!-- Product Image -->
                            <div class="product-image-container">
                                <?php if($first_image && !empty($first_image['nama_file'])): ?>
                                    <img src="uploads/<?= e($first_image['nama_file']) ?>" 
                                         alt="<?= e($product['judul']) ?>" 
                                         class="product-image"
                                         onerror="this.src='https://via.placeholder.com/350x200/f3f4f6/6b7280?text=📦+No+Image'">
                                <?php else: ?>
                                    <div class="no-image">📦</div>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Product Info -->
                            <div class="product-title"><?= e($product['judul']) ?></div>
                            
                            <div class="product-meta">
                                <span title="Tanggal upload">
                                    <i class="far fa-calendar"></i> <?= date('d/m/Y', strtotime($product['created_at'])) ?>
                                </span>
                                <span title="Kondisi">
                                    <i class="fas fa-tag"></i> <?= e($product['kondisi']) ?>
                                </span>
                            </div>
                            
                            <div class="product-price">
                                Rp <?= e(number_format($product['harga_dp'])) ?> 
                                <span class="product-price-dp">DP</span>
                            </div>
                            
                            <div class="product-status <?= e($status_class) ?>">
                                <?= e($status_text) ?>
                            </div>
                            
                            <!-- Info Pembeli jika produk terjual -->
                            <?php if($has_purchase && $product['buyer_name']): ?>
                                <div class="buyer-info-box">
                                    <div class="buyer-details">
                                        <div class="buyer-detail-item">
                                            <div class="buyer-detail-label">Nama Pembeli</div>
                                            <div class="buyer-detail-value"><?= e($product['buyer_name']) ?></div>
                                        </div>
                                        <div class="buyer-detail-item">
                                            <div class="buyer-detail-label">WhatsApp</div>
                                            <div class="buyer-detail-value">
                                                <a href="https://wa.me/<?= e($product['buyer_wa']) ?>" 
                                                   target="_blank"
                                                   style="color: var(--primary); text-decoration: none;">
                                                    <?= e($product['buyer_wa']) ?>
                                                </a>
                                            </div>
                                        </div>
                                        <div class="buyer-detail-item">
                                            <div class="buyer-detail-label">Tanggal Beli</div>
                                            <div class="buyer-detail-value"><?= date('d/m/Y H:i', strtotime($product['purchase_date'])) ?></div>
                                        </div>
                                        <div class="buyer-detail-item">
                                            <div class="buyer-detail-label">Total Bayar</div>
                                            <div class="buyer-detail-value" style="color: var(--success);">
                                                Rp <?= number_format($product['purchase_amount']) ?>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="buyer-actions">
                                        <button class="btn-payment" onclick="openProofModal(<?= e($product['id']) ?>)">
                                            <i class="fas fa-receipt"></i> Detail Pembelian
                                        </button>
                                        
                                        <a href="https://wa.me/<?= e($product['buyer_wa']) ?>?text=Halo%20<?= urlencode($product['buyer_name']) ?>%2C%20saya%20penjual%20produk%20<?= urlencode($product['judul']) ?>%20(Order%20ID%3A%20<?= $product['purchase_order_id'] ?>).%20Terima%20kasih%20telah%20membeli!" 
                                           target="_blank"
                                           class="btn-proof">
                                            <i class="fab fa-whatsapp"></i> Hubungi
                                        </a>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Action Buttons berdasarkan status -->
                            <?php if($product['status'] == 'approved'): ?>
                                <div class="payment-buttons">
                                    <?php if($has_rekening): ?>
                                        <button class="btn-payment" onclick="openPaymentModal(<?= e($product['id']) ?>)">
                                            <i class="fas fa-wallet"></i> Info Rekening
                                        </button>
                                    <?php else: ?>
                                        <button class="btn-payment" disabled title="Lengkapi rekening terlebih dahulu">
                                            <i class="fas fa-wallet"></i> Set Rekening
                                        </button>
                                    <?php endif; ?>
                                    
                                    <button class="<?= $proof_class ?>" 
                                            <?= $proof_disabled ? 'disabled' : 'onclick="' . $proof_onclick . '"' ?>
                                            title="<?= $proof_disabled ? 'Belum ada pembelian' : 'Lihat bukti pembayaran' ?>">
                                        <i class="fas fa-file-invoice"></i> 
                                        <?= $has_purchase ? 'Bukti Bayar' : 'Belum Terjual' ?>
                                    </button>
                                </div>
                                
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrf_token) ?>">
                                    <input type="hidden" name="product_id" value="<?= e($product['id']) ?>">
                                    <div class="action-buttons">
                                        <button type="submit" name="mark_soldout" class="btn-action btn-soldout" 
                                                onclick="return confirm('Tandai produk sebagai SOLD OUT?\\nProduk tidak akan muncul di marketplace lagi.')">
                                            <i class="fas fa-tag"></i> Sold Out
                                        </button>
                                        <button type="submit" name="delete_product" class="btn-action btn-delete" 
                                                onclick="return confirm('HAPUS PERMANEN?\\nSemua data produk termasuk gambar dan transaksi akan dihapus selamanya!')">
                                            <i class="fas fa-trash"></i> Hapus
                                        </button>
                                    </div>
                                </form>
                            <?php elseif($product['status'] == 'pending'): ?>
                                <div class="action-buttons">
                                    <button class="btn-action" style="background: linear-gradient(135deg, #6b7280, #4b5563);" disabled>
                                        <i class="fas fa-clock"></i> Menunggu Approve Admin
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Purchase History (if any) -->
        <?php if(!empty($purchase_history)): ?>
        <div class="section">
            <div class="section-header">
                <h2><span class="section-title-icon">🛒</span> Riwayat Pembelian</h2>
                <a href="purchase_history.php" class="nav-link" style="padding: 8px 15px; font-size: 0.9rem;">
                    Lihat Semua <i class="fas fa-arrow-right"></i>
                </a>
            </div>
            
            <div class="purchase-history">
                <table class="history-table">
                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th>Penjual</th>
                            <th>Jumlah</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($purchase_history as $purchase): ?>
                        <tr>
                            <td>
                                <div style="font-weight: 600;"><?= e($purchase['product_name']) ?></div>
                                <div style="font-size: 0.8rem; color: #6b7280;">ID: <?= e($purchase['order_id']) ?></div>
                            </td>
                            <td>
                                <div><?= e($purchase['seller_name']) ?></div>
                                <div style="font-size: 0.8rem; color: #6b7280;">
                                    <a href="https://wa.me/<?= e($purchase['seller_phone']) ?>" 
                                       target="_blank"
                                       style="color: var(--primary); text-decoration: none;">
                                        <i class="fab fa-whatsapp"></i> Chat
                                    </a>
                                </div>
                            </td>
                            <td style="font-weight: 700; color: var(--success);">
                                Rp <?= number_format($purchase['amount']) ?>
                            </td>
                            <td>
                                <?= date('d/m/Y H:i', strtotime($purchase['created_at'])) ?>
                            </td>
                            <td>
                                <?php if($purchase['payment_status'] == 'settlement'): ?>
                                    <span class="status-badge status-completed">LUNAS</span>
                                <?php else: ?>
                                    <span class="status-badge status-pending">PENDING</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Floating Add Product Button -->
    <a href="tambah_produk.php" class="add-product-btn" title="Tambah Produk Baru">
        <i class="fas fa-plus"></i>
    </a>

    <!-- 💳 PAYMENT METHODS MODAL -->
    <div id="paymentModal" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeModal('paymentModal')">&times;</span>
            <div id="modalProductTitle" style="font-size:1.5rem;font-weight:700;color:#1f2937;margin-bottom:20px;text-align:center;"></div>
            
            <div style="background:linear-gradient(135deg, var(--info), #1D4ED8);color:white;padding:25px;border-radius:20px;margin-bottom:25px;text-align:center;">
                <h4 style="margin-bottom:20px;font-size:1.3rem;display:flex;align-items:center;justify-content:center;gap:10px;">
                    <i class="fas fa-wallet"></i> Rekening Pembayaran Saya
                </h4>
                
                <div id="paymentMethodsList" class="payment-methods-grid">
                    <!-- Payment methods will be populated by JavaScript -->
                </div>
                
                <div style="margin-top:20px;padding-top:20px;border-top:1px solid rgba(255,255,255,0.2);">
                    <p style="font-size:0.9rem;opacity:0.9;">
                        <i class="fas fa-info-circle"></i> Berikan informasi ini kepada pembeli untuk transfer
                    </p>
                </div>
            </div>
            
            <div style="text-align:center;margin-top:24px;">
                <button onclick="closeModal('paymentModal')" class="btn-action" style="background:#6b7280;color:white;border:none;padding:12px 30px;border-radius:15px;font-weight:700;cursor:pointer;font-size:1rem;">
                    <i class="fas fa-times"></i> Tutup
                </button>
            </div>
        </div>
    </div>

    <!-- 📸 PROOF OF PAYMENT MODAL -->
    <div id="proofModal" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeModal('proofModal')">&times;</span>
            <div id="proofModalTitle" style="font-size:1.5rem;font-weight:700;color:#1f2937;margin-bottom:20px;text-align:center;display:flex;align-items:center;justify-content:center;gap:10px;">
                <i class="fas fa-file-invoice"></i> Detail Pembelian
            </div>
            
            <div id="proofModalContent">
                <!-- Content akan diisi oleh JavaScript -->
            </div>
            
            <div style="text-align:center;margin-top:24px;">
                <button onclick="closeModal('proofModal')" class="btn-action" style="background:#6b7280;color:white;border:none;padding:12px 30px;border-radius:15px;font-weight:700;cursor:pointer;font-size:1rem;">
                    <i class="fas fa-times"></i> Tutup
                </button>
            </div>
        </div>
    </div>

    <script>
    // Data payment methods dari PHP
    const paymentMethods = <?= json_encode($payment_methods) ?>;
    const userData = <?= json_encode($rekening_data) ?>;

    // Fungsi untuk modal rekening
    function openPaymentModal(productId) {
        // Ambil data produk
        fetch(`get_product_info.php?id=${productId}`)
            .then(response => response.json())
            .then(product => {
                const modalTitle = document.getElementById('modalProductTitle');
                modalTitle.innerHTML = `
                    <strong>${escapeHtml(product.judul)}</strong><br>
                    <span style="font-size:1.1rem;color:var(--primary);">
                        Rp ${parseInt(product.harga_dp).toLocaleString()} (DP)
                    </span>
                `;
                
                // Tampilkan metode pembayaran
                const methodsList = document.getElementById('paymentMethodsList');
                let html = '';
                
                if (paymentMethods.length > 0) {
                    paymentMethods.forEach((method, index) => {
                        let icon = '🏦';
                        let color = '#3B82F6';
                        
                        switch(method.type) {
                            case 'dana':
                                icon = '💰';
                                color = '#00A3FF';
                                break;
                            case 'gopay':
                                icon = '💰';
                                color = '#00AA13';
                                break;
                            case 'ovo':
                                icon = '💜';
                                color = '#4C2A86';
                                break;
                        }
                        
                        html += `
                            <div class="payment-method-card ${index === 0 ? 'active' : ''}" 
                                 onclick="selectPaymentMethod(${index})"
                                 id="paymentMethod${index}">
                                <div class="payment-method-icon">${icon}</div>
                                <div style="font-weight:700;margin-bottom:5px;">${method.name}</div>
                                <div style="font-size:1.2rem;font-weight:800;margin:10px 0;letter-spacing:1px;">${method.number}</div>
                                <div style="font-size:0.9rem;color:#6b7280;">a.n ${method.holder}</div>
                                <button onclick="copyToClipboard('${method.number}', '${method.name}')" 
                                        style="margin-top:10px;background:${color};color:white;border:none;padding:8px 15px;border-radius:10px;cursor:pointer;font-size:0.85rem;font-weight:600;">
                                    📋 Copy
                                </button>
                            </div>
                        `;
                    });
                } else {
                    html = `
                        <div style="text-align:center;padding:40px;color:#6b7280;">
                            <div style="font-size:3rem;margin-bottom:15px;">🏦</div>
                            <h4 style="color:#4b5563;margin-bottom:10px;">Belum ada rekening</h4>
                            <p>Lengkapi informasi rekening di halaman Profile Payment terlebih dahulu.</p>
                            <a href="profile_payment.php" style="display:inline-block;margin-top:15px;padding:10px 20px;background:var(--primary);color:white;border-radius:10px;text-decoration:none;font-weight:600;">
                                💳 Ke Profile Payment
                            </a>
                        </div>
                    `;
                }
                
                methodsList.innerHTML = html;
                document.getElementById('paymentModal').style.display = 'flex';
            })
            .catch(error => {
                console.error('Error:', error);
                const modalTitle = document.getElementById('modalProductTitle');
                modalTitle.innerHTML = `<strong>Info Rekening</strong>`;
                
                // Tampilkan metode pembayaran default
                const methodsList = document.getElementById('paymentMethodsList');
                let html = '';
                
                if (paymentMethods.length > 0) {
                    paymentMethods.forEach((method, index) => {
                        html += `
                            <div class="payment-method-card ${index === 0 ? 'active' : ''}">
                                <div style="font-weight:700;margin-bottom:5px;">${method.name}</div>
                                <div style="font-size:1.2rem;font-weight:800;margin:10px 0;">${method.number}</div>
                                <div style="font-size:0.9rem;color:#6b7280;">a.n ${method.holder}</div>
                                <button onclick="copyToClipboard('${method.number}', '${method.name}')" 
                                        style="margin-top:10px;background:var(--primary);color:white;border:none;padding:8px 15px;border-radius:10px;cursor:pointer;">
                                    📋 Copy
                                </button>
                            </div>
                        `;
                    });
                }
                
                methodsList.innerHTML = html;
                document.getElementById('paymentModal').style.display = 'flex';
            });
    }

    // Fungsi untuk modal bukti pembayaran
    function openProofModal(productId) {
        fetch(`get_proofs.php?product_id=${productId}`)
            .then(response => response.json())
            .then(data => {
                const modalContent = document.getElementById('proofModalContent');
                
                if (data.success && data.purchase_details) {
                    let html = '';
                    
                    // Informasi Pembeli
                    if (data.buyer_info) {
                        html += `
                            <div class="buyer-info-box" style="margin-bottom: 25px;">
                                <div class="buyer-details">
                                    <div class="buyer-detail-item">
                                        <div class="buyer-detail-label">Nama Pembeli</div>
                                        <div class="buyer-detail-value">${escapeHtml(data.buyer_info.name)}</div>
                                    </div>
                                    <div class="buyer-detail-item">
                                        <div class="buyer-detail-label">WhatsApp</div>
                                        <div class="buyer-detail-value">
                                            <a href="https://wa.me/${data.buyer_info.phone}" 
                                               target="_blank"
                                               style="color: var(--primary); text-decoration: none;">
                                                ${data.buyer_info.phone}
                                            </a>
                                        </div>
                                    </div>
                                    <div class="buyer-detail-item">
                                        <div class="buyer-detail-label">Order ID</div>
                                        <div class="buyer-detail-value" style="font-family: monospace;">${data.buyer_info.order_id}</div>
                                    </div>
                                    <div class="buyer-detail-item">
                                        <div class="buyer-detail-label">Tanggal</div>
                                        <div class="buyer-detail-value">${data.buyer_info.date}</div>
                                    </div>
                                </div>
                                
                                <div style="background: white; border-radius: 12px; padding: 15px; margin-top: 15px; border: 2px solid #e5e7eb;">
                                    <div style="display: flex; justify-content: space-between; align-items: center;">
                                        <div>
                                            <div style="font-size: 0.85rem; color: #6b7280;">Jumlah Pembayaran</div>
                                            <div style="font-size: 1.5rem; font-weight: 800; color: var(--success);">
                                                Rp ${parseInt(data.buyer_info.amount).toLocaleString()}
                                            </div>
                                        </div>
                                        <div style="text-align: right;">
                                            <div style="font-size: 0.85rem; color: #6b7280;">Metode</div>
                                            <div style="font-weight: 700; color: var(--info);">
                                                ${data.buyer_info.payment_method.toUpperCase()}
                                            </div>
                                            ${data.buyer_info.bank_name ? `<div style="font-size: 0.85rem; color: #6b7280;">${data.buyer_info.bank_name}</div>` : ''}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        `;
                    }
                    
                    // Status Pembayaran
                    const statusColor = data.purchase_details.payment_status === 'settlement' ? 'var(--success)' : 'var(--warning)';
                    const statusText = data.purchase_details.payment_status === 'settlement' ? '✅ LUNAS' : '⏳ MENUNGGU';
                    
                    html += `
                        <div style="background: ${statusColor}15; border: 2px solid ${statusColor}30; border-radius: 15px; padding: 20px; margin-bottom: 25px; text-align: center;">
                            <div style="font-size: 1.2rem; font-weight: 700; color: ${statusColor}; margin-bottom: 10px;">
                                ${statusText}
                            </div>
                            <div style="display: flex; justify-content: center; gap: 30px; flex-wrap: wrap; margin-top: 15px;">
                                <div>
                                    <div style="font-size: 0.85rem; color: #6b7280;">Status Transaksi</div>
                                    <div style="font-weight: 700; color: #1f2937;">
                                        ${data.purchase_details.status.toUpperCase()}
                                    </div>
                                </div>
                                <div>
                                    <div style="font-size: 0.85rem; color: #6b7280;">Status Midtrans</div>
                                    <div style="font-weight: 700; color: #1f2937;">
                                        ${data.purchase_details.payment_status.toUpperCase()}
                                    </div>
                                </div>
                                ${data.purchase_details.settlement_time ? `
                                <div>
                                    <div style="font-size: 0.85rem; color: #6b7280;">Waktu Settle</div>
                                    <div style="font-weight: 700; color: #1f2937;">
                                        ${new Date(data.purchase_details.settlement_time).toLocaleDateString('id-ID')}
                                    </div>
                                </div>
                                ` : ''}
                            </div>
                        </div>
                    `;
                    
                    // Bukti Transfer
                    if (data.has_proof && data.proof_files.length > 0) {
                        html += '<div style="margin-bottom: 25px;">';
                        html += '<h4 style="margin-bottom: 15px; color: #4b5563; display: flex; align-items: center; gap: 10px;">';
                        html += '<i class="fas fa-file-invoice-dollar"></i> Bukti Transfer';
                        html += '</h4>';
                        
                        data.proof_files.forEach((file, index) => {
                            const fileExt = file.name.split('.').pop().toLowerCase();
                            const isImage = ['jpg', 'jpeg', 'png', 'gif'].includes(fileExt);
                            const isPDF = fileExt === 'pdf';
                            
                            html += '<div style="margin-bottom: 20px; border: 2px solid #e5e7eb; border-radius: 12px; padding: 15px; background: #f8fafc;">';
                            html += `<div style="font-weight: 700; margin-bottom: 10px; color: #4b5563;">Bukti Transfer #${index + 1}</div>`;
                            
                            if (isImage) {
                                html += `
                                    <img src="${file.url}" 
                                         class="proof-image" 
                                         onclick="window.open('${file.url}', '_blank')"
                                         alt="Bukti Transfer ${index + 1}"
                                         style="cursor: pointer;">
                                    <div style="text-align: center; margin-top: 10px;">
                                        <button onclick="window.open('${file.url}', '_blank')" 
                                                style="background: var(--primary); color: white; border: none; padding: 8px 15px; border-radius: 8px; cursor: pointer; font-weight: 600;">
                                            <i class="fas fa-external-link-alt"></i> Buka Gambar
                                        </button>
                                    </div>
                                `;
                            } else if (isPDF) {
                                html += `
                                    <div style="padding: 20px; background: white; border-radius: 8px; text-align: center; border: 1px solid #e5e7eb;">
                                        <div style="font-size: 3rem; margin-bottom: 12px; color: var(--danger);">📄</div>
                                        <div style="font-weight: 700; margin-bottom: 8px; color: #4b5563;">${file.name}</div>
                                        <button onclick="window.open('${file.url}', '_blank')" 
                                                style="background: var(--primary); color: white; border: none; padding: 8px 15px; border-radius: 8px; cursor: pointer; font-weight: 600;">
                                            <i class="fas fa-download"></i> Download PDF
                                        </button>
                                    </div>
                                `;
                            }
                            
                            html += '</div>';
                        });
                        
                        html += '</div>';
                    } else {
                        html += `
                            <div style="background: #fef3c7; border: 2px solid #fde68a; border-radius: 15px; padding: 30px; text-align: center; margin-bottom: 25px;">
                                <div style="font-size: 3rem; margin-bottom: 15px; color: #d97706;">📭</div>
                                <h4 style="color: #d97706; margin-bottom: 10px;">Belum ada bukti transfer</h4>
                                <p style="color: #92400e;">Pembeli belum mengupload bukti transfer via Midtrans.</p>
                                <div style="margin-top: 15px; padding: 12px; background: white; border-radius: 10px; border: 1px solid #fde68a;">
                                    <div style="font-size: 0.9rem; color: #92400e; font-weight: 600;">
                                        <i class="fas fa-info-circle"></i> Status: ${data.purchase_details.payment_status === 'settlement' ? 'Sudah dibayar via Midtrans' : 'Menunggu pembayaran via Midtrans'}
                                    </div>
                                </div>
                            </div>
                        `;
                    }
                    
                    // Tombol WhatsApp
                    if (data.buyer_info && data.buyer_info.phone) {
                        const message = `Halo ${encodeURIComponent(data.buyer_info.name)}, saya penjual produk ini (Order ID: ${data.buyer_info.order_id}).`;
                        
                        html += `
                            <div style="text-align: center; margin-top: 30px;">
                                <a href="https://wa.me/${data.buyer_info.phone}?text=${message}" 
                                   target="_blank"
                                   style="display: inline-flex; align-items: center; gap: 10px; background: #25d366; color: white; text-decoration: none; padding: 15px 30px; border-radius: 25px; font-weight: 700; font-size: 1rem; box-shadow: 0 4px 15px rgba(37, 211, 102, 0.3);">
                                    <i class="fab fa-whatsapp"></i> Hubungi Pembeli via WhatsApp
                                </a>
                            </div>
                        `;
                    }
                    
                    modalContent.innerHTML = html;
                } else {
                    modalContent.innerHTML = `
                        <div style="text-align: center; padding: 60px 20px;">
                            <div style="font-size: 4rem; margin-bottom: 20px; color: #9ca3af;">🛒</div>
                            <h4 style="color: #6b7280; margin-bottom: 10px;">Belum ada pembelian</h4>
                            <p>Produk ini belum dibeli oleh siapa pun.</p>
                        </div>
                    `;
                }
                
                document.getElementById('proofModal').style.display = 'flex';
            })
            .catch(error => {
                console.error('Error:', error);
                const modalContent = document.getElementById('proofModalContent');
                modalContent.innerHTML = `
                    <div style="text-align: center; padding: 60px 20px;">
                        <div style="font-size: 4rem; margin-bottom: 20px; color: #ef4444;">⚠️</div>
                        <h4 style="color: #dc2626; margin-bottom: 10px;">Terjadi kesalahan</h4>
                        <p style="color: #6b7280;">Gagal memuat data pembelian. Silakan coba lagi.</p>
                        <button onclick="openProofModal(${productId})" 
                                style="margin-top: 20px; background: var(--primary); color: white; border: none; padding: 10px 20px; border-radius: 10px; cursor: pointer; font-weight: 600;">
                            <i class="fas fa-redo"></i> Coba Lagi
                        </button>
                    </div>
                `;
                document.getElementById('proofModal').style.display = 'flex';
            });
    }

    // Fungsi bantuan
    function selectPaymentMethod(index) {
        // Remove active class from all
        document.querySelectorAll('.payment-method-card').forEach(card => {
            card.classList.remove('active');
        });
        
        // Add active class to selected
        const selectedCard = document.getElementById(`paymentMethod${index}`);
        if (selectedCard) {
            selectedCard.classList.add('active');
        }
    }

    function copyToClipboard(text, methodName) {
        navigator.clipboard.writeText(text).then(() => {
            // Show success message
            const originalText = event.target.textContent;
            event.target.innerHTML = '✅ Disalin!';
            event.target.style.background = 'var(--success)';
            
            setTimeout(() => {
                event.target.innerHTML = originalText;
                event.target.style.background = '';
            }, 2000);
            
            // Optional: Show notification
            showToast(`Nomor ${methodName} berhasil disalin!`, 'success');
        }).catch(err => {
            console.error('Failed to copy: ', err);
            showToast('Gagal menyalin ke clipboard', 'error');
        });
    }

    function showToast(message, type = 'info') {
        // Create toast element
        const toast = document.createElement('div');
        toast.style.cssText = `
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: ${type === 'success' ? '#10b981' : type === 'error' ? '#ef4444' : '#3b82f6'};
            color: white;
            padding: 15px 25px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            z-index: 10001;
            font-weight: 600;
            animation: slideIn 0.3s ease;
            display: flex;
            align-items: center;
            gap: 10px;
        `;
        
        const icon = type === 'success' ? '✅' : type === 'error' ? '❌' : 'ℹ️';
        toast.innerHTML = `${icon} ${message}`;
        
        document.body.appendChild(toast);
        
        // Remove toast after 3 seconds
        setTimeout(() => {
            toast.style.animation = 'slideOut 0.3s ease';
            setTimeout(() => {
                document.body.removeChild(toast);
            }, 300);
        }, 3000);
        
        // Add CSS for animations
        if (!document.querySelector('#toast-styles')) {
            const style = document.createElement('style');
            style.id = 'toast-styles';
            style.textContent = `
                @keyframes slideIn {
                    from { transform: translateX(100%); opacity: 0; }
                    to { transform: translateX(0); opacity: 1; }
                }
                @keyframes slideOut {
                    from { transform: translateX(0); opacity: 1; }
                    to { transform: translateX(100%); opacity: 0; }
                }
            `;
            document.head.appendChild(style);
        }
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function closeModal(modalId) {
        document.getElementById(modalId).style.display = 'none';
    }

    // Tutup modal jika klik di luar konten
    window.onclick = function(event) {
        const paymentModal = document.getElementById('paymentModal');
        const proofModal = document.getElementById('proofModal');
        
        if (event.target === paymentModal) {
            paymentModal.style.display = 'none';
        }
        if (event.target === proofModal) {
            proofModal.style.display = 'none';
        }
    }

    // Auto refresh notifications every 30 seconds
    setInterval(() => {
        fetch('check_notifications.php')
            .then(response => response.json())
            .then(data => {
                if (data.unread_count > 0) {
                    // Update notification badge
                    const badge = document.querySelector('.notification-count');
                    if (badge) {
                        badge.textContent = data.unread_count;
                    } else {
                        // Create badge if it doesn't exist
                        const notificationLink = document.querySelector('.notification-badge');
                        if (notificationLink) {
                            const newBadge = document.createElement('span');
                            newBadge.className = 'notification-count';
                            newBadge.textContent = data.unread_count;
                            notificationLink.appendChild(newBadge);
                        }
                    }
                    
                    // Show notification alert
                    if (data.latest_notification) {
                        showToast(`📢 ${data.latest_notification}`, 'info');
                    }
                }
            })
            .catch(error => console.error('Error checking notifications:', error));
    }, 30000); // 30 seconds

    // Initialize tooltips
    document.addEventListener('DOMContentLoaded', function() {
        // Add tooltip to all buttons with title
        const buttons = document.querySelectorAll('button[title], a[title]');
        buttons.forEach(button => {
            button.addEventListener('mouseenter', function(e) {
                // You can add custom tooltip implementation here
            });
        });
    });
    </script>
</body>
</html>
<?php 
ob_end_flush();
?>