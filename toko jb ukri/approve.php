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

// ✅ CEK LOGIN DAN ROLE ADMIN
if(!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

// ✅ PASTIKAN HANYA ADMIN YANG BISA APPROVE
if(!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    // Jika bukan admin, redirect ke dashboard
    header('Location: dashboard.php');
    exit;
}

// ✅ VERIFIKASI DI DATABASE (DOUBLE CHECK)
try {
    $stmt = $pdo->prepare("SELECT is_admin FROM users WHERE id=? LIMIT 1");
    $stmt->execute([$_SESSION['user_id']]);
    $db_is_admin = (int)$stmt->fetchColumn();
    
    if($db_is_admin != 1) {
        // Jika database menunjukkan bukan admin, logout
        session_destroy();
        header('Location: index.php');
        exit;
    }
} catch(Exception $e) {
    session_destroy();
    header('Location: index.php');
    exit;
}

// ✅ PROSES APPROVE/REJECT dengan validasi
if(isset($_GET['id']) && isset($_GET['action']) && isset($_GET['csrf_token'])) {
    // 🔒 Validasi CSRF token
    if(!verify_csrf_token($_GET['csrf_token'])) {
        die('❌ Invalid CSRF token');
    }
    
    $id = validate_input($_GET['id'], 'int');
    $action = validate_input($_GET['action']);
    
    // 🔒 Validasi action yang diizinkan
    $allowed_actions = ['approve', 'reject'];
    if(!in_array($action, $allowed_actions)) {
        die('❌ Invalid action');
    }
    
    if($id && $action) {
        if($action == 'approve') {
            $stmt = $pdo->prepare("UPDATE products SET status='approved' WHERE id=?");
            $stmt->execute([$id]);
            
            // ✅ OPTIONAL: Tambahkan notifikasi ke user
            $stmt_user = $pdo->prepare("SELECT user_id FROM products WHERE id=?");
            $stmt_user->execute([$id]);
            $seller_id = $stmt_user->fetchColumn();
            
            if($seller_id) {
                $stmt_notif = $pdo->prepare("INSERT INTO notifications (user_id, pesan) VALUES (?, ?)");
                $stmt_notif->execute([$seller_id, "✅ Produk Anda telah diapprove admin dan sudah muncul di marketplace!"]);
            }
            
        } elseif($action == 'reject') {
            $stmt = $pdo->prepare("UPDATE products SET status='rejected' WHERE id=?");
            $stmt->execute([$id]);
            
            // ✅ OPTIONAL: Tambahkan notifikasi ke user
            $stmt_user = $pdo->prepare("SELECT user_id FROM products WHERE id=?");
            $stmt_user->execute([$id]);
            $seller_id = $stmt_user->fetchColumn();
            
            if($seller_id) {
                $stmt_notif = $pdo->prepare("INSERT INTO notifications (user_id, pesan) VALUES (?, ?)");
                $stmt_notif->execute([$seller_id, "❌ Produk Anda ditolak admin. Silakan periksa kembali atau hubungi admin."]);
            }
        }
    }
}

// ✅ Redirect kembali ke admin.php
header('Location: admin.php');
exit;
?>