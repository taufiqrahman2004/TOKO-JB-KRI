<?php 
ob_start();
session_start();
require 'config.php';

// 🔒 Set error reporting untuk debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 🔒 FUNGSI SIMPLE untuk path gambar
function get_product_image_path($image_filename, $user_id) {
    if (empty($image_filename)) {
        return null;
    }
    
    // Path: uploads/{user_id}/{filename}
    return 'uploads/' . htmlspecialchars($image_filename);
}

// 🔒 Cek session hijacking
if(isset($_SESSION['user_agent']) && $_SESSION['user_agent'] !== ($_SERVER['HTTP_USER_AGENT'] ?? '')) {
    session_destroy();
    header('Location: index.php');
    exit;
}

// ✅ CEK LOGIN DAN ROLE ADMIN
if(!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

// ✅ PASTIKAN HANYA ADMIN YANG BISA AKSES
if(!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header('Location: dashboard.php');
    exit;
}

// ✅ VERIFIKASI DI DATABASE (DOUBLE CHECK)
try {
    $stmt = $pdo->prepare("SELECT is_admin FROM users WHERE id=? LIMIT 1");
    $stmt->execute([$_SESSION['user_id']]);
    $db_is_admin = (int)$stmt->fetchColumn();
    
    if($db_is_admin != 1) {
        session_destroy();
        header('Location: index.php');
        exit;
    }
} catch(Exception $e) {
    session_destroy();
    header('Location: index.php');
    exit;
}

// 🔒 Fungsi untuk approve produk
if(isset($_GET['approve_product'])) {
    $product_id = (int)$_GET['approve_product'];
    if($product_id > 0) {
        try {
            // 1. Update status produk menjadi approved
            $stmt = $pdo->prepare("UPDATE products SET status = 'approved' WHERE id = ?");
            $stmt->execute([$product_id]);
            
            // 2. Dapatkan user_id pemilik produk untuk notifikasi
            $stmt = $pdo->prepare("SELECT user_id, judul FROM products WHERE id = ?");
            $stmt->execute([$product_id]);
            $product = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if($product) {
                // 3. Kirim notifikasi ke mahasiswa
                $pesan = "✅ Produk Anda '" . htmlspecialchars($product['judul']) . "' telah diapprove admin dan sudah muncul di marketplace!";
                
                $notif_stmt = $pdo->prepare("INSERT INTO notifications (user_id, pesan, dibaca, created_at) VALUES (?, ?, 0, NOW())");
                $notif_stmt->execute([$product['user_id'], $pesan]);
                
                // 4. Kirim notifikasi ke admin juga
                $admin_pesan = "✅ Anda telah menyetujui produk '" . htmlspecialchars($product['judul']) . "'";
                $notif_stmt->execute([$_SESSION['user_id'], $admin_pesan]);
            }
            
            // 5. Redirect kembali ke halaman products
            header("Location: admin.php?tab=products&msg=approved");
            exit;
            
        } catch(Exception $e) {
            $error_msg = "Gagal approve produk: " . $e->getMessage();
        }
    }
}

// 🔒 Fungsi untuk reject produk
if(isset($_GET['reject_product'])) {
    $product_id = (int)$_GET['reject_product'];
    if($product_id > 0) {
        try {
            // 1. Dapatkan data produk sebelum dihapus
            $stmt = $pdo->prepare("SELECT user_id, judul FROM products WHERE id = ?");
            $stmt->execute([$product_id]);
            $product = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if($product) {
                // 2. Kirim notifikasi ke mahasiswa
                $pesan = "❌ Produk Anda '" . htmlspecialchars($product['judul']) . "' telah ditolak oleh admin.\n\n";
                $pesan .= "Alasan: " . (isset($_GET['reason']) ? htmlspecialchars($_GET['reason']) : "Tidak memenuhi syarat");
                
                $notif_stmt = $pdo->prepare("INSERT INTO notifications (user_id, pesan, dibaca, created_at) VALUES (?, ?, 0, NOW())");
                $notif_stmt->execute([$product['user_id'], $pesan]);
                
                // 3. Kirim notifikasi ke admin juga
                $admin_pesan = "❌ Anda telah menolak produk '" . htmlspecialchars($product['judul']) . "'";
                $notif_stmt->execute([$_SESSION['user_id'], $admin_pesan]);
                
                // 4. Hapus produk dari database
                $delete_stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
                $delete_stmt->execute([$product_id]);
                
                // 5. Hapus gambar produk dari folder
                $img_stmt = $pdo->prepare("SELECT nama_file FROM product_images WHERE product_id = ?");
                $img_stmt->execute([$product_id]);
                $images = $img_stmt->fetchAll(PDO::FETCH_ASSOC);
                
                foreach($images as $image) {
                    $file_path = __DIR__ . '/uploads/' . $product['user_id'] . '/' . $image['nama_file'];
                    if(file_exists($file_path)) {
                        unlink($file_path);
                    }
                }
                
                // 6. Hapus data gambar dari database
                $pdo->prepare("DELETE FROM product_images WHERE product_id = ?")->execute([$product_id]);
            }
            
            // 7. Redirect kembali ke halaman products
            header("Location: admin.php?tab=products&msg=rejected");
            exit;
            
        } catch(Exception $e) {
            $error_msg = "Gagal reject produk: " . $e->getMessage();
        }
    }
}

// 🔒 GET STATS
$total_users = $pdo->query("SELECT COUNT(*) FROM users WHERE is_admin=0")->fetchColumn() ?: 0;
$total_products = $pdo->query("SELECT COUNT(*) FROM products WHERE status='approved'")->fetchColumn() ?: 0;
$pending_products = $pdo->query("SELECT COUNT(*) FROM products WHERE status='pending'")->fetchColumn() ?: 0;

// 🔒 Get user name
$stmt = $pdo->prepare("SELECT nama FROM users WHERE id=? LIMIT 1");
$stmt->execute([$_SESSION['user_id']]);
$user_name = $stmt->fetchColumn() ?: 'Admin';

// 🔒 Get all students for messaging
$stmt_students = $pdo->prepare("SELECT id, nama, email FROM users WHERE is_admin = 0 ORDER BY nama");
$stmt_students->execute();
$all_students = $stmt_students->fetchAll(PDO::FETCH_ASSOC) ?: [];

// 🔒 Count unread notifications
$unread_stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND dibaca = 0");
$unread_stmt->execute([$_SESSION['user_id']]);
$unread_notifications = $unread_stmt->fetchColumn() ?: 0;

// 🔒 SIMPLE: Get notifications for admin
$stmt = $pdo->prepare("
    SELECT n.*
    FROM notifications n 
    WHERE n.user_id = ? 
    ORDER BY n.created_at DESC 
    LIMIT 20
");
$stmt->execute([$_SESSION['user_id']]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

// 🔒 Count incoming messages from students
$incoming_messages = 0;
foreach($notifications as $notif) {
    if(isset($notif['pesan']) && strpos($notif['pesan'], 'Pesan dari') === 0 && isset($notif['dibaca']) && $notif['dibaca'] == 0) {
        $incoming_messages++;
    }
}

// 🔒 Helper function untuk mendapatkan nama mahasiswa
function get_student_name($student_id, $pdo) {
    $stmt = $pdo->prepare("SELECT nama FROM users WHERE id = ?");
    $stmt->execute([$student_id]);
    return $stmt->fetchColumn() ?: 'Mahasiswa';
}

// 🔒 SIMPLE: Handle reply to student message
$reply_success = false;
$reply_error = null;
if(isset($_POST['reply_to_student'])) {
    $student_id = (int)($_POST['student_id'] ?? 0);
    $message = trim($_POST['message'] ?? '');
    $notification_id = (int)($_POST['notification_id'] ?? 0);
    
    if($student_id > 0 && !empty($message)) {
        try {
            // Get admin name
            $stmt = $pdo->prepare("SELECT nama FROM users WHERE id=?");
            $stmt->execute([$_SESSION['user_id']]);
            $admin_name = $stmt->fetchColumn() ?: 'Admin';
            
            // ✅ PERBAIKAN DI SINI: Kirim balasan ke NOTIFIKASI MAHASISWA
            $reply_stmt = $pdo->prepare("INSERT INTO notifications (user_id, pesan, dibaca, created_at) VALUES (?, ?, 0, NOW())");
            
            // Format pesan untuk mahasiswa
            $pesan_untuk_mahasiswa = "📩 Balasan dari Admin $admin_name:\n\n$message";
            
            // Simpan ke notifikasi mahasiswa
            $reply_stmt->execute([$student_id, $pesan_untuk_mahasiswa]);
            
            // ✅ TAMBAHAN: Juga simpan salinan di notifikasi admin (agar admin tahu apa yang dia kirim)
            $student_name = get_student_name($student_id, $pdo);
            $pesan_admin_copy = "📤 Anda membalas ke " . htmlspecialchars($student_name) . ":\n\n$message";
            $reply_stmt->execute([$_SESSION['user_id'], $pesan_admin_copy]);
            
            // Mark original message as read
            if($notification_id > 0) {
                $update_stmt = $pdo->prepare("UPDATE notifications SET dibaca = 1 WHERE id = ?");
                $update_stmt->execute([$notification_id]);
            }
            
            $reply_success = true;
            
            // Reload notifications after reply
            $stmt->execute([$_SESSION['user_id']]);
            $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            
            // Update unread count
            $unread_stmt->execute([$_SESSION['user_id']]);
            $unread_notifications = $unread_stmt->fetchColumn() ?: 0;
            
            // Update incoming messages count
            $incoming_messages = 0;
            foreach($notifications as $notif) {
                if(isset($notif['pesan']) && strpos($notif['pesan'], 'Pesan dari') === 0 && isset($notif['dibaca']) && $notif['dibaca'] == 0) {
                    $incoming_messages++;
                }
            }
            
        } catch(Exception $e) {
            $reply_error = "Gagal mengirim balasan: " . $e->getMessage();
        }
    } else {
        $reply_error = "Data tidak valid! Pastikan mahasiswa dipilih dan pesan tidak kosong.";
    }
}

// 🔒 SIMPLE: Handle mark as read
if(isset($_GET['mark_as_read'])) {
    $notif_id = (int)($_GET['mark_as_read'] ?? 0);
    if($notif_id > 0) {
        try {
            $update_stmt = $pdo->prepare("UPDATE notifications SET dibaca = 1 WHERE id = ? AND user_id = ?");
            $update_stmt->execute([$notif_id, $_SESSION['user_id']]);
            
            // Update unread count
            $unread_stmt->execute([$_SESSION['user_id']]);
            $unread_notifications = $unread_stmt->fetchColumn() ?: 0;
            
            // Reload page to update display
            header("Location: admin.php?tab=notifications");
            exit;
        } catch(Exception $e) {
            // Silent fail
        }
    }
}

// 🔒 SIMPLE: Handle mark all as read
if(isset($_POST['mark_all_read'])) {
    try {
        $update_stmt = $pdo->prepare("UPDATE notifications SET dibaca = 1 WHERE user_id = ? AND dibaca = 0");
        $update_stmt->execute([$_SESSION['user_id']]);
        
        $unread_notifications = 0;
        
        // Reload notifications
        $stmt->execute([$_SESSION['user_id']]);
        $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        
    } catch(Exception $e) {
        // Silent fail
    }
}

// 🔒 Generate CSRF token
if (!function_exists('generate_csrf_token')) {
    function generate_csrf_token() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}
$csrf_token = generate_csrf_token();

// 🔒 Determine active tab
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'dashboard';

// 🔒 SIMPLE: Get pending products with images (TAMBAHKAN user_id)
$stmt = $pdo->prepare("
    SELECT p.*, u.nama, u.email, u.id as user_id,
           (SELECT pi.nama_file FROM product_images pi WHERE pi.product_id = p.id LIMIT 1) as image_filename
    FROM products p 
    JOIN users u ON p.user_id = u.id 
    WHERE p.status = 'pending' 
    ORDER BY p.created_at DESC 
    LIMIT 50
");
$stmt->execute();
$pending = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

// Update pending products count
$pending_products = count($pending);

// 🔒 Get product details for modal (TAMBAHKAN user_id)
$product_details = null;
if(isset($_GET['view_product']) && $active_tab == 'products') {
    $product_id = (int)($_GET['view_product'] ?? 0);
    if($product_id > 0) {
        try {
            $stmt = $pdo->prepare("
                SELECT p.*, u.nama as seller_name, u.email as seller_email, 
                       u.nomor_wa as seller_phone, u.id as user_id
                FROM products p 
                JOIN users u ON p.user_id = u.id 
                WHERE p.id = ?
            ");
            $stmt->execute([$product_id]);
            $product_details = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if($product_details) {
                // Get all images for this product
                $img_stmt = $pdo->prepare("SELECT * FROM product_images WHERE product_id = ? ORDER BY urutan");
                $img_stmt->execute([$product_id]);
                $product_details['images'] = $img_stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
                
                // Set first image as default
                if(!empty($product_details['images'])) {
                    $product_details['image_filename'] = $product_details['images'][0]['nama_file'];
                }
            }
        } catch(Exception $e) {
            // Silent fail
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>👑 Admin Panel - Toko JB UKRI</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { 
            --primary: #10b981; 
            --blue: #3b82f6; 
            --danger: #ef4444; 
            --success: #059669;
            --warning: #f59e0b;
            --purple: #8b5cf6;
        }
        * { margin:0; padding:0; box-sizing:border-box; }
        body { 
            font-family: -apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif; 
            background: linear-gradient(135deg, #1e3a8a 0%, #3730a3 100%); 
            color: white; min-height: 100vh; 
        }
        .topbar { 
            background: rgba(255,255,255,0.1); 
            backdrop-filter: blur(30px); 
            box-shadow: 0 8px 32px rgba(0,0,0,0.3); 
            padding: 20px 0; 
            position: sticky; top: 0; z-index: 100;
        }
        .topbar-content { 
            max-width: 1200px; margin: 0 auto; 
            display: flex; justify-content: space-between; align-items: center; 
            padding: 0 20px; 
        }
        .logo h3 { 
            color: #fff; margin: 0; font-size: 1.8rem; font-weight: 800;
            background: linear-gradient(135deg, #10b981, #059669);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
        }
        .logo span { 
            font-size: 0.95rem; opacity: 0.9; color: rgba(255,255,255,0.8); 
        }
        .admin-avatar {
            width: 50px; height: 50px; border-radius: 50%; 
            background: linear-gradient(135deg, #10b981, #059669);
            display: flex; align-items: center; justify-content: center; 
            font-weight: 700; font-size: 1.1rem; box-shadow: 0 4px 12px rgba(16,185,129,0.4);
        }
        .btn { 
            padding: 12px 24px; border-radius: 16px; 
            text-decoration: none; font-weight: 600; 
            display: inline-flex; align-items: center; gap: 8px;
            margin: 4px; transition: all 0.3s; 
            border: none; cursor: pointer;
        }
        .btn-primary { background: var(--primary); color: white; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 12px 32px rgba(16,185,129,0.4); }
        .btn-blue { background: var(--blue); color: white; }
        .btn-danger { background: var(--danger); color: white; }
        .btn-warning { background: var(--warning); color: white; }
        .btn-purple { background: var(--purple); color: white; }
        .btn-logout { background: rgba(255,255,255,0.2); color: white; border: 1px solid rgba(255,255,255,0.3); }
        .btn-sm { padding: 8px 16px; font-size: 0.9rem; }
        .btn-xs { padding: 6px 12px; font-size: 0.8rem; }
        
        .container { max-width: 1200px; margin: 40px auto; padding: 0 20px; }
        
        /* Tab Navigation */
        .admin-tabs {
            display: flex; gap: 10px; margin-bottom: 30px; flex-wrap: wrap;
        }
        .tab-btn {
            padding: 15px 25px; background: rgba(255,255,255,0.1); 
            border-radius: 15px; color: rgba(255,255,255,0.8);
            text-decoration: none; font-weight: 600; display: flex;
            align-items: center; gap: 10px; transition: all 0.3s;
            border: 2px solid transparent;
        }
        .tab-btn:hover {
            background: rgba(255,255,255,0.2); color: white;
        }
        .tab-btn.active {
            background: var(--primary); color: white;
            border-color: rgba(255,255,255,0.3);
            box-shadow: 0 8px 24px rgba(16,185,129,0.3);
        }
        .tab-badge {
            background: rgba(255,255,255,0.2); color: white;
            padding: 3px 10px; border-radius: 20px; font-size: 0.8rem;
            font-weight: 700;
        }
        
        /* Stats Grid */
        .stats-grid { 
            display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); 
            gap: 24px; margin-bottom: 40px; 
        }
        .stat-card { 
            background: rgba(255,255,255,0.15); 
            backdrop-filter: blur(20px);
            border-radius: 24px; padding: 32px; 
            text-align: center; box-shadow: 0 20px 60px rgba(0,0,0,0.2); 
            transition: all 0.3s; border: 1px solid rgba(255,255,255,0.2);
        }
        .stat-card:hover { transform: translateY(-8px); box-shadow: 0 32px 80px rgba(0,0,0,0.3); }
        .stat-number { 
            font-size: 3rem; font-weight: 800; 
            background: linear-gradient(135deg, #fff, #f0f9ff); 
            -webkit-background-clip: text; -webkit-text-fill-color: transparent; 
            margin-bottom: 12px; 
        }
        .stat-label { font-size: 1.1rem; color: rgba(255,255,255,0.95); font-weight: 600; }
        
        /* Section Cards */
        .section-card { 
            background: rgba(255,255,255,0.15); 
            backdrop-filter: blur(20px);
            border-radius: 24px; padding: 32px; margin-bottom: 24px; 
            box-shadow: 0 20px 60px rgba(0,0,0,0.2); border: 1px solid rgba(255,255,255,0.2);
        }
        .section-title { 
            font-size: 1.8rem; font-weight: 700; color: white; 
            margin-bottom: 24px; display: flex; align-items: center; gap: 12px; 
        }
        
        /* Notifications */
        .notifications-list {
            display: flex; flex-direction: column; gap: 15px;
        }
        .notification-item {
            background: rgba(255,255,255,0.1); padding: 20px; border-radius: 15px;
            border-left: 5px solid var(--primary); transition: all 0.3s;
        }
        .notification-item:hover {
            background: rgba(255,255,255,0.15); transform: translateX(5px);
        }
        .notification-item.unread {
            border-left-color: var(--warning);
            background: rgba(245, 158, 11, 0.1);
        }
        .notification-item.message {
            border-left-color: var(--blue);
            background: rgba(59, 130, 246, 0.1);
        }
        .notification-header {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 10px;
        }
        .notification-time {
            font-size: 0.85rem; color: rgba(255,255,255,0.6);
        }
        .notification-content {
            white-space: pre-line; line-height: 1.6;
        }
        .notification-actions {
            display: flex; gap: 10px; margin-top: 15px;
        }
        
        /* Product List */
        .products-grid {
            display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 24px;
        }
        @media (max-width: 768px) {
            .products-grid {
                grid-template-columns: 1fr;
            }
        }
        .product-card {
            background: rgba(255,255,255,0.1); border-radius: 20px; overflow: hidden;
            transition: all 0.3s; border: 1px solid rgba(255,255,255,0.2);
        }
        .product-card:hover {
            transform: translateY(-10px); box-shadow: 0 20px 40px rgba(0,0,0,0.3);
        }
        .product-image {
            width: 100%; height: 200px; overflow: hidden;
            background: linear-gradient(135deg, #1e293b, #0f172a);
            position: relative;
        }
        .product-image img {
            width: 100%; height: 100%; object-fit: cover;
            transition: transform 0.5s;
        }
        .product-image img.broken {
            display: none;
        }
        .product-image .image-fallback {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            display: none;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2rem;
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            z-index: 1;
        }
        .product-image img.broken ~ .image-fallback {
            display: flex;
        }
        .product-card:hover .product-image img:not(.broken) {
            transform: scale(1.05);
        }
        .product-content {
            padding: 20px;
        }
        .product-title {
            font-size: 1.3rem; font-weight: 700; margin-bottom: 10px;
            display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .product-meta {
            display: flex; justify-content: space-between; margin-bottom: 15px;
        }
        .product-price {
            font-size: 1.2rem; font-weight: 700; color: var(--primary);
        }
        .product-seller {
            font-size: 0.9rem; opacity: 0.8;
        }
        .product-description {
            font-size: 0.95rem; line-height: 1.5; opacity: 0.9; margin-bottom: 20px;
            display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .product-actions {
            display: flex; gap: 10px;
        }
        
        /* Modal */
        .modal-overlay {
            position: fixed; top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0,0,0,0.8); backdrop-filter: blur(10px);
            display: none; align-items: center; justify-content: center;
            z-index: 1000; padding: 20px;
        }
        .modal-overlay.active {
            display: flex;
        }
        .modal-content {
            background: linear-gradient(135deg, #1e293b, #0f172a);
            border-radius: 24px; padding: 0; max-width: 900px; width: 100%;
            max-height: 90vh; overflow: hidden; border: 1px solid rgba(255,255,255,0.1);
        }
        .modal-header {
            padding: 20px 30px; background: rgba(0,0,0,0.3);
            border-bottom: 1px solid rgba(255,255,255,0.1);
            display: flex; justify-content: space-between; align-items: center;
        }
        .modal-title {
            font-size: 1.5rem; font-weight: 700;
        }
        .modal-close {
            background: none; border: none; color: white;
            font-size: 1.5rem; cursor: pointer; padding: 5px;
        }
        .modal-body {
            padding: 30px; overflow-y: auto; max-height: calc(90vh - 120px);
        }
        
        /* Product Detail in Modal */
        .product-detail-grid {
            display: grid; grid-template-columns: 1fr 1fr; gap: 30px;
        }
        @media (max-width: 768px) {
            .product-detail-grid {
                grid-template-columns: 1fr;
            }
        }
        .product-image-gallery {
            display: flex; flex-direction: column; gap: 15px;
        }
        .main-image {
            width: 100%; height: 300px; border-radius: 15px; overflow: hidden;
            background: linear-gradient(135deg, #1e293b, #0f172a);
            position: relative;
        }
        .main-image img {
            width: 100%; height: 100%; object-fit: cover;
        }
        .main-image img.broken {
            display: none;
        }
        .main-image .image-fallback {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            display: none;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 3rem;
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
        }
        .main-image img.broken ~ .image-fallback {
            display: flex;
        }
        .thumbnail-images {
            display: flex; gap: 10px; overflow-x: auto; padding: 10px 0;
        }
        .thumbnail {
            width: 80px; height: 80px; border-radius: 10px; overflow: hidden;
            cursor: pointer; border: 2px solid transparent; opacity: 0.7;
            transition: all 0.3s; flex-shrink: 0;
            background: linear-gradient(135deg, #1e293b, #0f172a);
            position: relative;
        }
        .thumbnail:hover, .thumbnail.active {
            opacity: 1; border-color: var(--primary);
        }
        .thumbnail img {
            width: 100%; height: 100%; object-fit: cover;
        }
        .thumbnail img.broken {
            display: none;
        }
        .thumbnail .image-fallback {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            display: none;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
        }
        .thumbnail img.broken ~ .image-fallback {
            display: flex;
        }
        .product-info {
            display: flex; flex-direction: column; gap: 20px;
        }
        .product-detail-title {
            font-size: 2rem; font-weight: 800; margin-bottom: 10px;
        }
        .product-price-large {
            font-size: 2.5rem; font-weight: 900; color: var(--primary);
        }
        .product-meta-detail {
            display: grid; grid-template-columns: 1fr 1fr; gap: 15px;
        }
        .meta-item {
            background: rgba(255,255,255,0.05); padding: 15px; border-radius: 10px;
        }
        .meta-label {
            font-size: 0.9rem; opacity: 0.7; margin-bottom: 5px;
        }
        .meta-value {
            font-size: 1.1rem; font-weight: 600;
        }
        .seller-info {
            background: rgba(255,255,255,0.05); padding: 20px; border-radius: 15px;
        }
        .seller-header {
            display: flex; align-items: center; gap: 15px; margin-bottom: 15px;
        }
        .seller-avatar {
            width: 50px; height: 50px; border-radius: 50%;
            background: linear-gradient(135deg, var(--blue), var(--purple));
            display: flex; align-items: center; justify-content: center;
            font-weight: 700; font-size: 1.2rem;
        }
        .product-description-full {
            line-height: 1.7; white-space: pre-line;
        }
        
        /* Form Controls */
        .form-control {
            width: 100%; padding: 15px; border-radius: 10px;
            background: rgba(255,255,255,0.1); border: 2px solid rgba(255,255,255,0.2);
            color: white; font-size: 1rem; resize: vertical;
            font-family: inherit; margin-bottom: 15px;
        }
        .form-control:focus {
            outline: none; border-color: var(--primary);
        }
        
        /* Alert Messages */
        .alert {
            padding: 15px 20px; border-radius: 10px; margin-bottom: 20px;
            display: flex; align-items: center; gap: 10px;
        }
        .alert-success {
            background: rgba(16, 185, 129, 0.2); border: 1px solid var(--primary);
            color: #a7f3d0;
        }
        .alert-error {
            background: rgba(239, 68, 68, 0.2); border: 1px solid var(--danger);
            color: #fecaca;
        }
        .alert-info {
            background: rgba(59, 130, 246, 0.2); border: 1px solid var(--blue);
            color: #bfdbfe;
        }
        
        /* Table Styles */
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 16px; text-align: left; border-bottom: 1px solid rgba(255,255,255,0.1); }
        th { background: rgba(255,255,255,0.1); font-weight: 600; color: white; }
        
        /* Badges */
        .pending-badge {
            background: linear-gradient(135deg, #f59e0b, #d97706);
            color: white; padding: 5px 12px; border-radius: 20px;
            font-size: 0.8rem; font-weight: 700; display: inline-block;
        }
        .message-badge {
            background: linear-gradient(135deg, #3b82f6, #1d4ed8);
            color: white; padding: 5px 12px; border-radius: 20px;
            font-size: 0.8rem; font-weight: 700; display: inline-block;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center; padding: 60px 20px;
        }
        .empty-icon {
            font-size: 4rem; opacity: 0.5; margin-bottom: 20px;
        }
        
        /* Image fallback */
        .image-placeholder {
            width: 100%; height: 200px; background: linear-gradient(135deg, #4f46e5, #7c3aed);
            display: flex; align-items: center; justify-content: center;
            color: white; font-size: 3rem;
            flex-direction: column;
        }
        .image-placeholder.small {
            height: 80px; width: 80px; font-size: 1.5rem;
        }
        
        /* Debug info */
        .debug-info {
            font-size: 10px; background: rgba(0,0,0,0.7); 
            padding: 2px 5px; border-radius: 3px; margin-top: 2px;
            word-break: break-all; max-width: 100%; overflow: hidden;
        }
        
        /* Reject modal */
        .reject-form {
            background: rgba(239, 68, 68, 0.1);
            padding: 20px; border-radius: 15px; margin-top: 20px;
            border: 1px solid rgba(239, 68, 68, 0.3);
        }
        
        @media (max-width: 768px) { 
            .stats-grid { grid-template-columns: 1fr; } 
            .topbar-content { flex-direction: column; gap: 16px; }
            .admin-tabs { flex-direction: column; }
            .tab-btn { justify-content: center; }
        }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="topbar-content">
            <div class="logo">
                <h3>👑 Admin Panel</h3>
                <span>
                    <?= htmlspecialchars($user_name) ?> • 
                    <?php if($pending_products > 0): ?>
                        <span class="pending-badge"><?= $pending_products ?> Pending</span>
                    <?php endif; ?>
                    <?php if($unread_notifications > 0): ?>
                        <span class="message-badge"><?= $unread_notifications ?> Notifikasi</span>
                    <?php endif; ?>
                </span>
            </div>
            <div style="display: flex; align-items: center; gap: 16px;">
                <div class="admin-avatar"><?= strtoupper(substr($user_name, 0, 2)) ?></div>
                <a href="dashboard.php" class="btn btn-blue">🏠 Dashboard</a>
                <a href="logout.php" class="btn btn-logout">🚪 Logout</a>
            </div>
        </div>
    </header>

    <div class="container">
        <!-- Tab Navigation -->
        <div class="admin-tabs">
            <a href="?tab=dashboard" class="tab-btn <?= $active_tab == 'dashboard' ? 'active' : '' ?>">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a href="?tab=notifications" class="tab-btn <?= $active_tab == 'notifications' ? 'active' : '' ?>">
                <i class="fas fa-bell"></i> Notifikasi
                <?php if($unread_notifications > 0): ?>
                    <span class="tab-badge"><?= $unread_notifications ?></span>
                <?php endif; ?>
            </a>
            <a href="?tab=products" class="tab-btn <?= $active_tab == 'products' ? 'active' : '' ?>">
                <i class="fas fa-box"></i> Produk
                <?php if($pending_products > 0): ?>
                    <span class="tab-badge"><?= $pending_products ?></span>
                <?php endif; ?>
            </a>
            <a href="?tab=users" class="tab-btn <?= $active_tab == 'users' ? 'active' : '' ?>">
                <i class="fas fa-users"></i> Users
            </a>
        </div>

        <!-- Alert Messages -->
        <?php if(isset($_GET['msg']) && $_GET['msg'] == 'approved'): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                ✅ Produk berhasil diapprove dan notifikasi telah dikirim ke mahasiswa!
            </div>
        <?php endif; ?>
        
        <?php if(isset($_GET['msg']) && $_GET['msg'] == 'rejected'): ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i>
                ℹ️ Produk berhasil direject dan notifikasi telah dikirim ke mahasiswa!
            </div>
        <?php endif; ?>
        
        <?php if(isset($error_msg)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                ❌ <?= htmlspecialchars($error_msg) ?>
            </div>
        <?php endif; ?>

        <?php if($reply_success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                ✅ Balasan berhasil dikirim ke mahasiswa!
            </div>
        <?php endif; ?>
        
        <?php if($reply_error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                ❌ <?= htmlspecialchars($reply_error) ?>
            </div>
        <?php endif; ?>

        <!-- DASHBOARD TAB -->
        <?php if($active_tab == 'dashboard'): ?>
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?= number_format($total_users) ?></div>
                <div class="stat-label">Mahasiswa Terdaftar</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= number_format($total_products) ?></div>
                <div class="stat-label">Produk Approved</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= number_format($pending_products) ?></div>
                <div class="stat-label">Pending Approve</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= number_format($unread_notifications) ?></div>
                <div class="stat-label">Notifikasi Belum Dibaca</div>
            </div>
        </div>

        <!-- Recent Messages from Students -->
        <div class="section-card">
            <h3 class="section-title">
                <i class="fas fa-comments"></i> Pesan Terbaru dari Mahasiswa
                <?php if($incoming_messages > 0): ?>
                    <span class="message-badge"><?= $incoming_messages ?> baru</span>
                <?php endif; ?>
            </h3>
            
            <?php 
            $student_messages = array_filter($notifications, function($notif) {
                return isset($notif['pesan']) && strpos($notif['pesan'], 'Pesan dari') === 0;
            });
            $recent_messages = array_slice($student_messages, 0, 5);
            ?>
            
            <?php if(!empty($recent_messages)): ?>
                <div class="notifications-list">
                    <?php foreach($recent_messages as $msg): ?>
                        <?php 
                        $pesan = isset($msg['pesan']) ? $msg['pesan'] : '';
                        $dibaca = isset($msg['dibaca']) ? (int)$msg['dibaca'] : 0;
                        $created_at = isset($msg['created_at']) ? $msg['created_at'] : date('Y-m-d H:i:s');
                        $msg_id = isset($msg['id']) ? (int)$msg['id'] : 0;
                        
                        // Extract sender name from message
                        $sender_name = 'Mahasiswa';
                        $student_id = 0;
                        if(preg_match('/Pesan dari (.+?):/', $pesan, $matches)) {
                            $sender_name = $matches[1];
                            // Find student ID by name
                            foreach($all_students as $student) {
                                if($student['nama'] == $sender_name) {
                                    $student_id = $student['id'];
                                    break;
                                }
                            }
                        }
                        ?>
                        <div class="notification-item message <?= $dibaca == 0 ? 'unread' : '' ?>">
                            <div class="notification-header">
                                <strong>
                                    <i class="fas fa-user-graduate"></i> 
                                    <?= htmlspecialchars(explode(':', $pesan)[0]) ?>
                                </strong>
                                <span class="notification-time">
                                    <?= date('d M Y H:i', strtotime($created_at)) ?>
                                </span>
                            </div>
                            <div class="notification-content">
                                <?= htmlspecialchars(trim(substr($pesan, strpos($pesan, ':') + 1))) ?>
                            </div>
                            <div class="notification-actions">
                                <?php if($student_id > 0): ?>
                                    <button class="btn btn-sm btn-primary reply-btn" 
                                            data-notification-id="<?= $msg_id ?>"
                                            data-student-id="<?= $student_id ?>"
                                            data-student-name="<?= htmlspecialchars($sender_name) ?>">
                                        <i class="fas fa-reply"></i> Balas
                                    </button>
                                <?php else: ?>
                                    <span style="font-size: 0.9rem; opacity: 0.7;">
                                        (Pilih mahasiswa dari form di bawah untuk membalas)
                                    </span>
                                <?php endif; ?>
                                
                                <?php if($dibaca == 0): ?>
                                    <a href="?tab=dashboard&mark_as_read=<?= $msg_id ?>" 
                                       class="btn btn-sm btn-warning">
                                        <i class="fas fa-check"></i> Tandai Dibaca
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div style="text-align: center; margin-top: 20px;">
                    <a href="?tab=notifications" class="btn btn-purple">
                        <i class="fas fa-eye"></i> Lihat Semua Notifikasi
                    </a>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon">
                        <i class="fas fa-comment-slash"></i>
                    </div>
                    <h3>Tidak ada pesan dari mahasiswa</h3>
                    <p style="opacity: 0.8;">Belum ada mahasiswa yang mengirim pesan</p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Quick Reply Form -->
        <div class="section-card">
            <h3 class="section-title">
                <i class="fas fa-reply"></i> Balas Pesan ke Mahasiswa
            </h3>
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                    <div>
                        <label style="display: block; margin-bottom: 8px; font-weight: 600;">
                            <i class="fas fa-user"></i> Pilih Mahasiswa:
                        </label>
                        <select name="student_id" class="form-control" required>
                            <option value="">-- Pilih Mahasiswa --</option>
                            <?php foreach($all_students as $student): ?>
                                <option value="<?= $student['id'] ?>">
                                    <?= htmlspecialchars($student['nama']) ?> (<?= htmlspecialchars($student['email']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label style="display: block; margin-bottom: 8px; font-weight: 600;">
                            <i class="fas fa-bell"></i> Notifikasi ID (opsional):
                        </label>
                        <input type="number" name="notification_id" class="form-control" placeholder="Kosongkan jika pesan baru">
                    </div>
                </div>
                
                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600;">
                        <i class="fas fa-comment"></i> Pesan Balasan:
                    </label>
                    <textarea name="message" class="form-control" rows="4" placeholder="Tulis balasan untuk mahasiswa..." required></textarea>
                </div>
                
                <div style="display: flex; gap: 10px; justify-content: flex-end;">
                    <button type="submit" name="reply_to_student" class="btn btn-primary">
                        <i class="fas fa-paper-plane"></i> Kirim Balasan
                    </button>
                </div>
            </form>
        </div>
        <?php endif; ?>

        <!-- NOTIFICATIONS TAB -->
        <?php if($active_tab == 'notifications'): ?>
        <div class="section-card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h3 class="section-title">
                    <i class="fas fa-bell"></i> Semua Notifikasi
                    <?php if($unread_notifications > 0): ?>
                        <span class="pending-badge"><?= $unread_notifications ?> belum dibaca</span>
                    <?php endif; ?>
                </h3>
                
                <?php if($unread_notifications > 0): ?>
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                        <button type="submit" name="mark_all_read" class="btn btn-warning">
                            <i class="fas fa-check-double"></i> Tandai Semua Dibaca
                        </button>
                    </form>
                <?php endif; ?>
            </div>
            
            <?php if(!empty($notifications)): ?>
                <div class="notifications-list">
                    <?php foreach($notifications as $notif): ?>
                        <?php 
                        $pesan = isset($notif['pesan']) ? $notif['pesan'] : '';
                        $dibaca = isset($notif['dibaca']) ? (int)$notif['dibaca'] : 0;
                        $created_at = isset($notif['created_at']) ? $notif['created_at'] : date('Y-m-d H:i:s');
                        $notif_id = isset($notif['id']) ? (int)$notif['id'] : 0;
                        
                        // Find student ID for reply button
                        $sender_name = 'Mahasiswa';
                        $student_id = 0;
                        if(preg_match('/Pesan dari (.+?):/', $pesan, $matches)) {
                            $sender_name = $matches[1];
                            foreach($all_students as $student) {
                                if($student['nama'] == $sender_name) {
                                    $student_id = $student['id'];
                                    break;
                                }
                            }
                        }
                        ?>
                        <div class="notification-item 
                            <?= strpos($pesan, 'Pesan dari') === 0 ? 'message' : '' ?>
                            <?= $dibaca == 0 ? 'unread' : '' ?>">
                            <div class="notification-header">
                                <strong>
                                    <?php if(strpos($pesan, 'Pesan dari') === 0): ?>
                                        <i class="fas fa-user-graduate"></i> 
                                        <?= htmlspecialchars(explode(':', $pesan)[0]) ?>
                                    <?php elseif(strpos($pesan, '📩 Balasan dari') === 0): ?>
                                        <i class="fas fa-reply"></i> Balasan Admin
                                    <?php elseif(strpos($pesan, '📤 Anda membalas') === 0): ?>
                                        <i class="fas fa-share"></i> Pesan Terkirim
                                    <?php elseif(strpos($pesan, '✅') === 0): ?>
                                        <i class="fas fa-check-circle"></i> Sistem
                                    <?php else: ?>
                                        <i class="fas fa-info-circle"></i> Notifikasi
                                    <?php endif; ?>
                                </strong>
                                <span class="notification-time">
                                    <?= date('d M Y H:i', strtotime($created_at)) ?>
                                    <?php if($dibaca == 0): ?>
                                        <span class="pending-badge" style="margin-left: 10px;">BARU</span>
                                    <?php endif; ?>
                                </span>
                            </div>
                            <div class="notification-content">
                                <?php if(strpos($pesan, 'Pesan dari') === 0): 
                                    echo htmlspecialchars(trim(substr($pesan, strpos($pesan, ':') + 1)));
                                else:
                                    echo htmlspecialchars($pesan);
                                endif; ?>
                            </div>
                            <div class="notification-actions">
                                <?php if(strpos($pesan, 'Pesan dari') === 0): ?>
                                    <?php if($student_id > 0): ?>
                                        <button class="btn btn-sm btn-primary reply-btn" 
                                                data-notification-id="<?= $notif_id ?>"
                                                data-student-id="<?= $student_id ?>"
                                                data-student-name="<?= htmlspecialchars($sender_name) ?>">
                                            <i class="fas fa-reply"></i> Balas
                                        </button>
                                    <?php else: ?>
                                        <span style="font-size: 0.9rem; opacity: 0.7;">
                                            (Pilih mahasiswa dari form di bawah untuk membalas)
                                        </span>
                                    <?php endif; ?>
                                <?php endif; ?>
                                
                                <?php if($dibaca == 0): ?>
                                    <a href="?tab=notifications&mark_as_read=<?= $notif_id ?>" 
                                       class="btn btn-sm btn-warning">
                                        <i class="fas fa-check"></i> Tandai Dibaca
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon">
                        <i class="fas fa-bell-slash"></i>
                    </div>
                    <h3>Tidak ada notifikasi</h3>
                    <p style="opacity: 0.8;">Belum ada notifikasi yang diterima</p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Form untuk kirim pesan ke mahasiswa -->
        <div class="section-card">
            <h3 class="section-title">
                <i class="fas fa-envelope"></i> Kirim Pesan ke Mahasiswa
            </h3>
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                    <div>
                        <label style="display: block; margin-bottom: 8px; font-weight: 600;">
                            <i class="fas fa-user"></i> Pilih Mahasiswa:
                        </label>
                        <select name="student_id" class="form-control" required>
                            <option value="">-- Pilih Mahasiswa --</option>
                            <?php foreach($all_students as $student): ?>
                                <option value="<?= $student['id'] ?>">
                                    <?= htmlspecialchars($student['nama']) ?> (<?= htmlspecialchars($student['email']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label style="display: block; margin-bottom: 8px; font-weight: 600;">
                            <i class="fas fa-bell"></i> Notifikasi ID (opsional):
                        </label>
                        <input type="number" name="notification_id" class="form-control" placeholder="Kosongkan jika pesan baru">
                    </div>
                </div>
                
                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600;">
                        <i class="fas fa-comment"></i> Pesan:
                    </label>
                    <textarea name="message" class="form-control" rows="4" placeholder="Tulis pesan untuk mahasiswa..." required></textarea>
                </div>
                
                <div style="display: flex; gap: 10px; justify-content: flex-end;">
                    <button type="submit" name="reply_to_student" class="btn btn-primary">
                        <i class="fas fa-paper-plane"></i> Kirim Pesan
                    </button>
                </div>
            </form>
        </div>
        <?php endif; ?>

        <!-- PRODUCTS TAB -->
        <?php if($active_tab == 'products'): ?>
        <div class="section-card">
            <h3 class="section-title">
                <i class="fas fa-box"></i> Produk Menunggu Approve
                <?php if($pending_products > 0): ?>
                    <span class="pending-badge"><?= $pending_products ?> produk</span>
                <?php endif; ?>
            </h3>
            
            <?php if(!empty($pending)): ?>
                <div class="products-grid">
                    <?php foreach($pending as $product): ?>
                        <?php 
                        $product_id = isset($product['id']) ? (int)$product['id'] : 0;
                        $user_id = isset($product['user_id']) ? (int)$product['user_id'] : 0; // USER ID!
                        $judul = isset($product['judul']) ? $product['judul'] : 'No Title';
                        $harga_dp = isset($product['harga_dp']) ? $product['harga_dp'] : 0;
                        $harga_total = isset($product['harga_total']) ? $product['harga_total'] : 0;
                        $deskripsi = isset($product['deskripsi']) ? $product['deskripsi'] : '';
                        $kondisi = isset($product['kondisi']) ? $product['kondisi'] : 'bekas';
                        $nama = isset($product['nama']) ? $product['nama'] : 'Unknown';
                        $image_filename = isset($product['image_filename']) ? $product['image_filename'] : '';
                        
                        // Get image PATH dengan subfolder user
                        $image_path = get_product_image_path($image_filename, $user_id);
                        ?>
                        <div class="product-card">
                            <div class="product-image">
                                <?php if($image_path && !empty($image_filename)): ?>
                                    <img src="<?= $image_path ?>" 
                                         alt="<?= htmlspecialchars($judul) ?>"
                                         onerror="this.classList.add('broken')">
                                    <div class="image-fallback">
                                        <i class="fas fa-exclamation-triangle"></i>
                                    </div>
                                <?php else: ?>
                                    <div class="image-placeholder">
                                        <i class="fas fa-image"></i>
                                        <?php if(!empty($image_filename)): ?>
                                            <div class="debug-info">
                                                File: <?= htmlspecialchars($image_filename) ?><br>
                                                User ID: <?= $user_id ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="product-content">
                                <h3 class="product-title"><?= htmlspecialchars($judul) ?></h3>
                                
                                <div class="product-meta">
                                    <div class="product-price">Rp <?= number_format($harga_dp) ?></div>
                                    <div class="product-seller">
                                        <i class="fas fa-user"></i> <?= htmlspecialchars($nama) ?>
                                    </div>
                                </div>
                                
                                <?php if(!empty($deskripsi)): ?>
                                    <div class="product-description">
                                        <?= htmlspecialchars(substr($deskripsi, 0, 150)) ?>
                                        <?= strlen($deskripsi) > 150 ? '...' : '' ?>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="product-meta">
                                    <div>
                                        <small>Harga Total: <strong>Rp <?= number_format($harga_total) ?></strong></small>
                                    </div>
                                    <div>
                                        <small>Kondisi: <strong><?= htmlspecialchars($kondisi) ?></strong></small>
                                    </div>
                                </div>
                                
                                <div class="product-actions">
                                    <a href="?tab=products&view_product=<?= $product_id ?>" 
                                       class="btn btn-xs btn-blue">
                                        <i class="fas fa-eye"></i> Detail
                                    </a>
                                    <a href="?tab=products&approve_product=<?= $product_id ?>" 
                                       class="btn btn-xs btn-primary" onclick="return confirm('Approve produk ini? Produk akan muncul di marketplace dan mahasiswa akan mendapat notifikasi.')">
                                       <i class="fas fa-check"></i> Approve
                                    </a>
                                    <button class="btn btn-xs btn-danger reject-btn" 
                                            data-product-id="<?= $product_id ?>"
                                            data-product-name="<?= htmlspecialchars($judul) ?>">
                                       <i class="fas fa-times"></i> Reject
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <h3>Tidak ada produk pending</h3>
                    <p style="opacity: 0.8;">Marketplace sudah bersih dan siap!</p>
                </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- USERS TAB -->
        <?php if($active_tab == 'users'): ?>
        <div class="section-card">
            <h3 class="section-title"><i class="fas fa-users"></i> Daftar Mahasiswa</h3>
            
            <?php if(!empty($all_students)): ?>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nama</th>
                                <th>Email</th>
                                <th>Bergabung</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($all_students as $user): ?>
                            <?php 
                            $user_id = isset($user['id']) ? $user['id'] : 0;
                            $user_nama = isset($user['nama']) ? $user['nama'] : 'Unknown';
                            $user_email = isset($user['email']) ? $user['email'] : 'No Email';
                            $user_created = isset($user['created_at']) ? $user['created_at'] : date('Y-m-d H:i:s');
                            ?>
                            <tr>
                                <td>#<?= $user_id ?></td>
                                <td><strong><?= htmlspecialchars($user_nama) ?></strong></td>
                                <td><?= htmlspecialchars($user_email) ?></td>
                                <td>
                                    <?php 
                                    $date = new DateTime($user_created);
                                    echo $date->format('d M Y');
                                    ?>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-primary send-message-btn"
                                            data-student-id="<?= $user_id ?>"
                                            data-student-name="<?= htmlspecialchars($user_nama) ?>">
                                        <i class="fas fa-envelope"></i> Kirim Pesan
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon">
                        <i class="fas fa-user-slash"></i>
                    </div>
                    <h3>Tidak ada mahasiswa terdaftar</h3>
                    <p style="opacity: 0.8;">Belum ada mahasiswa yang mendaftar</p>
                </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Product Detail Modal -->
    <div class="modal-overlay <?= isset($_GET['view_product']) && $product_details ? 'active' : '' ?>" id="productModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">
                    <i class="fas fa-box"></i> Detail Produk
                </h3>
                <button class="modal-close" onclick="closeModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <?php if($product_details): ?>
                    <?php 
                    $judul = isset($product_details['judul']) ? $product_details['judul'] : 'No Title';
                    $harga_dp = isset($product_details['harga_dp']) ? $product_details['harga_dp'] : 0;
                    $harga_total = isset($product_details['harga_total']) ? $product_details['harga_total'] : 0;
                    $kondisi = isset($product_details['kondisi']) ? $product_details['kondisi'] : 'bekas';
                    $stok = isset($product_details['stok']) ? $product_details['stok'] : 0;
                    $status = isset($product_details['status']) ? $product_details['status'] : 'pending';
                    $created_at = isset($product_details['created_at']) ? $product_details['created_at'] : date('Y-m-d H:i:s');
                    $deskripsi = isset($product_details['deskripsi']) ? $product_details['deskripsi'] : '';
                    $seller_name = isset($product_details['seller_name']) ? $product_details['seller_name'] : 'Unknown';
                    $seller_email = isset($product_details['seller_email']) ? $product_details['seller_email'] : 'No Email';
                    $seller_phone = isset($product_details['seller_phone']) ? $product_details['seller_phone'] : 'Not Available';
                    $image_filename = isset($product_details['image_filename']) ? $product_details['image_filename'] : '';
                    $images = isset($product_details['images']) ? $product_details['images'] : [];
                    $product_id = isset($product_details['id']) ? $product_details['id'] : 0;
                    $user_id = isset($product_details['user_id']) ? $product_details['user_id'] : 0;
                    ?>
                    <div class="product-detail-grid">
                        <!-- Left Column - Images -->
                        <div class="product-image-gallery">
                            <div class="main-image">
                                <?php if(!empty($image_filename)): ?>
                                    <?php 
                                    $main_image_path = get_product_image_path($image_filename, $user_id);
                                    ?>
                                    <?php if($main_image_path): ?>
                                        <img src="<?= $main_image_path ?>" 
                                             alt="<?= htmlspecialchars($judul) ?>" id="mainImage"
                                             onerror="this.classList.add('broken')">
                                        <div class="image-fallback">
                                            <i class="fas fa-exclamation-triangle"></i>
                                        </div>
                                    <?php else: ?>
                                        <div class="image-placeholder" style="height: 100%;">
                                            <i class="fas fa-exclamation-triangle"></i>
                                            <div class="debug-info">
                                                File tidak ditemukan: <?= htmlspecialchars($image_filename) ?><br>
                                                Path: uploads/<?= $user_id ?>/<?= htmlspecialchars($image_filename) ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <div class="image-placeholder" style="height: 100%;">
                                        <i class="fas fa-image"></i>
                                        <div class="debug-info">
                                            Tidak ada gambar
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <?php if(!empty($images) && count($images) > 1): ?>
                                <div class="thumbnail-images">
                                    <?php foreach($images as $index => $image): ?>
                                        <?php 
                                        $nama_file = isset($image['nama_file']) ? $image['nama_file'] : '';
                                        $thumbnail_path = get_product_image_path($nama_file, $user_id);
                                        ?>
                                        <?php if(!empty($nama_file) && $thumbnail_path): ?>
                                            <div class="thumbnail <?= $index === 0 ? 'active' : '' ?>" 
                                                 onclick="changeMainImage('<?= $thumbnail_path ?>', this)">
                                                <img src="<?= $thumbnail_path ?>" 
                                                     alt="Thumbnail <?= $index + 1 ?>"
                                                     onerror="this.classList.add('broken')">
                                                <div class="image-fallback">
                                                    <i class="fas fa-exclamation"></i>
                                                </div>
                                            </div>
                                        <?php elseif(!empty($nama_file)): ?>
                                            <div class="thumbnail image-placeholder small" title="File tidak ditemukan">
                                                <i class="fas fa-exclamation"></i>
                                            </div>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Right Column - Product Info -->
                        <div class="product-info">
                            <h1 class="product-detail-title"><?= htmlspecialchars($judul) ?></h1>
                            
                            <div class="product-price-large">
                                Rp <?= number_format($harga_dp) ?>
                                <small style="font-size: 1rem; opacity: 0.8;">(DP)</small>
                            </div>
                            
                            <div class="product-price-large" style="font-size: 1.8rem; color: var(--blue);">
                                Total: Rp <?= number_format($harga_total) ?>
                            </div>
                            
                            <div class="product-meta-detail">
                                <div class="meta-item">
                                    <div class="meta-label">Kondisi</div>
                                    <div class="meta-value"><?= htmlspecialchars(ucfirst($kondisi)) ?></div>
                                </div>
                                <div class="meta-item">
                                    <div class="meta-label">Stok</div>
                                    <div class="meta-value"><?= $stok ?> unit</div>
                                </div>
                                <div class="meta-item">
                                    <div class="meta-label">Status</div>
                                    <div class="meta-value">
                                        <span class="pending-badge"><?= htmlspecialchars(ucfirst($status)) ?></span>
                                    </div>
                                </div>
                                <div class="meta-item">
                                    <div class="meta-label">Dibuat</div>
                                    <div class="meta-value"><?= date('d M Y H:i', strtotime($created_at)) ?></div>
                                </div>
                            </div>
                            
                            <?php if(!empty($deskripsi)): ?>
                                <div>
                                    <h3 style="margin-bottom: 10px; font-size: 1.2rem;">Deskripsi Produk</h3>
                                    <div class="product-description-full">
                                        <?= nl2br(htmlspecialchars($deskripsi)) ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <div class="seller-info">
                                <h3 style="margin-bottom: 15px; font-size: 1.2rem;">Informasi Penjual</h3>
                                <div class="seller-header">
                                    <div class="seller-avatar">
                                        <?= strtoupper(substr($seller_name, 0, 1)) ?>
                                    </div>
                                    <div>
                                        <h4 style="font-size: 1.1rem; margin-bottom: 5px;">
                                            <?= htmlspecialchars($seller_name) ?>
                                        </h4>
                                        <p style="font-size: 0.9rem; opacity: 0.8;">
                                            <?= htmlspecialchars($seller_email) ?>
                                        </p>
                                    </div>
                                </div>
                                <p style="margin-top: 10px;">
                                    <i class="fas fa-phone"></i> 
                                    <?= htmlspecialchars($seller_phone) ?>
                                </p>
                            </div>
                            
                            <div style="display: flex; gap: 15px; margin-top: 20px;">
                                <a href="?tab=products&approve_product=<?= $product_id ?>" 
                                   class="btn btn-primary" onclick="return confirm('Approve produk ini? Produk akan muncul di marketplace dan mahasiswa akan mendapat notifikasi.')">
                                   <i class="fas fa-check"></i> Approve Produk
                                </a>
                                <button class="btn btn-danger reject-btn"
                                        data-product-id="<?= $product_id ?>"
                                        data-product-name="<?= htmlspecialchars($judul) ?>">
                                   <i class="fas fa-times"></i> Reject Produk
                                </button>
                                <button class="btn btn-warning" onclick="closeModal()">
                                    <i class="fas fa-times"></i> Tutup
                                </button>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div style="text-align: center; padding: 40px;">
                        <div style="font-size: 4rem; opacity: 0.5; margin-bottom: 20px;">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <h3>Produk tidak ditemukan</h3>
                        <p style="opacity: 0.8;">Produk yang diminta tidak ditemukan atau telah dihapus</p>
                        <button class="btn btn-warning" onclick="closeModal()" style="margin-top: 20px;">
                            <i class="fas fa-times"></i> Tutup
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Reply Modal -->
    <div class="modal-overlay" id="replyModal">
        <div class="modal-content" style="max-width: 600px;">
            <div class="modal-header">
                <h3 class="modal-title">
                    <i class="fas fa-reply"></i> Balas Pesan
                </h3>
                <button class="modal-close" onclick="closeReplyModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <form method="POST" id="replyFormContent">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                    <div style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 8px; font-weight: 600;">
                            <i class="fas fa-user"></i> Kepada:
                        </label>
                        <div style="background: rgba(255,255,255,0.1); padding: 15px; border-radius: 10px; font-size: 1.1rem; font-weight: 600;" id="replyToNameDisplay">
                            <!-- Student name will appear here -->
                        </div>
                    </div>
                    
                    <input type="hidden" name="notification_id" id="replyNotificationId">
                    <input type="hidden" name="student_id" id="replyStudentId">
                    
                    <div style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 8px; font-weight: 600;">
                            <i class="fas fa-comment"></i> Pesan Balasan:
                        </label>
                        <textarea name="message" class="form-control" rows="6" placeholder="Tulis balasan untuk mahasiswa..." required></textarea>
                    </div>
                    
                    <div style="display: flex; gap: 10px; justify-content: flex-end;">
                        <button type="button" class="btn btn-warning" onclick="closeReplyModal()">
                            <i class="fas fa-times"></i> Batal
                        </button>
                        <button type="submit" name="reply_to_student" class="btn btn-primary">
                            <i class="fas fa-paper-plane"></i> Kirim Balasan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Reject Modal -->
    <div class="modal-overlay" id="rejectModal">
        <div class="modal-content" style="max-width: 600px;">
            <div class="modal-header">
                <h3 class="modal-title">
                    <i class="fas fa-times-circle"></i> Reject Produk
                </h3>
                <button class="modal-close" onclick="closeRejectModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <form method="GET" id="rejectFormContent">
                    <div style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 8px; font-weight: 600;">
                            <i class="fas fa-box"></i> Produk yang akan direject:
                        </label>
                        <div style="background: rgba(255,255,255,0.1); padding: 15px; border-radius: 10px; font-size: 1.1rem; font-weight: 600;" id="rejectProductNameDisplay">
                            <!-- Product name will appear here -->
                        </div>
                    </div>
                    
                    <input type="hidden" name="tab" value="products">
                    <input type="hidden" name="reject_product" id="rejectProductId">
                    
                    <div class="reject-form">
                        <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #fecaca;">
                            <i class="fas fa-exclamation-circle"></i> Alasan Reject:
                        </label>
                        <textarea name="reason" class="form-control" rows="4" placeholder="Berikan alasan kenapa produk ini ditolak (akan dikirim ke mahasiswa)..." required></textarea>
                        <p style="font-size: 0.9rem; opacity: 0.8; margin-top: 10px;">
                            <i class="fas fa-info-circle"></i> Produk akan dihapus dari sistem dan mahasiswa akan menerima notifikasi.
                        </p>
                    </div>
                    
                    <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px;">
                        <button type="button" class="btn btn-warning" onclick="closeRejectModal()">
                            <i class="fas fa-times"></i> Batal
                        </button>
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-trash"></i> Reject & Hapus Produk
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Product Modal functionality
        const productModal = document.getElementById('productModal');
        
        function closeModal() {
            productModal.classList.remove('active');
            // Remove view_product from URL
            const url = new URL(window.location);
            url.searchParams.delete('view_product');
            window.history.replaceState({}, '', url);
        }
        
        // Image gallery functionality
        function changeMainImage(src, thumbnail) {
            const mainImage = document.getElementById('mainImage');
            if(mainImage) {
                mainImage.src = src;
            }
            // Update active thumbnail
            document.querySelectorAll('.thumbnail').forEach(thumb => {
                thumb.classList.remove('active');
            });
            thumbnail.classList.add('active');
        }
        
        // Reply Modal functionality
        const replyModal = document.getElementById('replyModal');
        const replyToNameDisplay = document.getElementById('replyToNameDisplay');
        const replyNotificationId = document.getElementById('replyNotificationId');
        const replyStudentId = document.getElementById('replyStudentId');
        
        // Handle reply buttons from notifications
        document.querySelectorAll('.reply-btn').forEach(button => {
            button.addEventListener('click', function() {
                const notificationId = this.getAttribute('data-notification-id');
                const studentId = this.getAttribute('data-student-id');
                const studentName = this.getAttribute('data-student-name');
                
                replyToNameDisplay.textContent = studentName;
                replyNotificationId.value = notificationId;
                replyStudentId.value = studentId;
                
                replyModal.classList.add('active');
            });
        });
        
        // Handle send message buttons in users tab
        document.querySelectorAll('.send-message-btn').forEach(button => {
            button.addEventListener('click', function() {
                const studentId = this.getAttribute('data-student-id');
                const studentName = this.getAttribute('data-student-name');
                
                replyToNameDisplay.textContent = studentName;
                replyNotificationId.value = 0;
                replyStudentId.value = studentId;
                
                replyModal.classList.add('active');
            });
        });
        
        function closeReplyModal() {
            replyModal.classList.remove('active');
            document.getElementById('replyFormContent').reset();
        }
        
        // Reject Modal functionality
        const rejectModal = document.getElementById('rejectModal');
        const rejectProductNameDisplay = document.getElementById('rejectProductNameDisplay');
        const rejectProductId = document.getElementById('rejectProductId');
        
        // Handle reject buttons
        document.querySelectorAll('.reject-btn').forEach(button => {
            button.addEventListener('click', function() {
                const productId = this.getAttribute('data-product-id');
                const productName = this.getAttribute('data-product-name');
                
                rejectProductNameDisplay.textContent = productName;
                rejectProductId.value = productId;
                
                rejectModal.classList.add('active');
            });
        });
        
        function closeRejectModal() {
            rejectModal.classList.remove('active');
        }
        
        // Close modal on ESC key
        document.addEventListener('keydown', function(e) {
            if(e.key === 'Escape') {
                closeModal();
                closeReplyModal();
                closeRejectModal();
            }
        });
        
        // Close modal when clicking outside
        productModal.addEventListener('click', function(e) {
            if(e.target === productModal) {
                closeModal();
            }
        });
        
        replyModal.addEventListener('click', function(e) {
            if(e.target === replyModal) {
                closeReplyModal();
            }
        });
        
        rejectModal.addEventListener('click', function(e) {
            if(e.target === rejectModal) {
                closeRejectModal();
            }
        });
        
        // Auto-hide alerts after 5 seconds
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 300);
            });
        }, 5000);
        
        // Tab switching
        document.querySelectorAll('.tab-btn').forEach(tab => {
            tab.addEventListener('click', function(e) {
                if(this.getAttribute('href').startsWith('?')) {
                    e.preventDefault();
                    window.location.href = this.getAttribute('href');
                }
            });
        });
        
        // Open modal if view_product is in URL
        <?php if(isset($_GET['view_product']) && $product_details): ?>
        setTimeout(() => {
            productModal.scrollIntoView({ behavior: 'smooth' });
        }, 100);
        <?php endif; ?>
        
        // Debug info untuk images
        console.log('Using relative paths for images');
    </script>
</body>
</html>
<?php ob_end_flush(); ?>