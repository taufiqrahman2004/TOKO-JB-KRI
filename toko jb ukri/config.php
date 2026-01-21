<?php
// ✅ Session dimulai di sini jika diperlukan
if (session_status() === PHP_SESSION_NONE && !defined('NO_SESSION')) {
    session_start();
}

$host = 'localhost';
$dbname = 'toko_jb_ukri';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
    // 🔒 Set karakter set untuk mencegah encoding issues
    $pdo->exec("SET NAMES utf8mb4");
    $pdo->exec("SET CHARACTER SET utf8mb4");
} catch(PDOException $e) {
    // ❌ JANGAN tampilkan error detail di production
    error_log("Koneksi database gagal: " . $e->getMessage());
    die("Koneksi database gagal. Silakan coba lagi nanti.");
}

// =============================================
// 🔐 MIDTRANS CONFIGURATION
// =============================================

// Mode: 'sandbox' untuk testing, 'production' untuk live
define('MIDTRANS_ENVIRONMENT', 'sandbox'); // Ganti ke 'production' jika sudah live

// API Keys (Ganti dengan milik Anda)
// Dapatkan dari: https://dashboard.midtrans.com/settings/config_info
if (MIDTRANS_ENVIRONMENT === 'production') {
    // Production Keys
    define('MIDTRANS_SERVER_KEY', 'SB-Mid-server-your-production-key-here');
    define('MIDTRANS_CLIENT_KEY', 'SB-Mid-client-your-production-key-here');
    define('MIDTRANS_API_URL', 'https://app.midtrans.com/snap/v1/transactions');
    define('MIDTRANS_STATUS_URL', 'https://api.midtrans.com/v2');
} else {
    // Sandbox Keys (Testing)
    define('MIDTRANS_SERVER_KEY', 'SB-Mid-server-UtB6QzQlH1x4YUynJ9PpQjUa');
    define('MIDTRANS_CLIENT_KEY', 'SB-Mid-client-7jYOD9QSLR2PkH-l');
    define('MIDTRANS_API_URL', 'https://app.sandbox.midtrans.com/snap/v1/transactions');
    define('MIDTRANS_STATUS_URL', 'https://api.sandbox.midtrans.com/v2');
}

// =============================================
// 🔐 SITE CONFIGURATION
// =============================================
define('SITE_NAME', 'Toko JB UKRI');
define('SITE_URL', 'http://localhost/toko_jb_ukri'); // Ganti dengan domain Anda
define('ADMIN_EMAIL', 'admin@jbukri.com');
define('SITE_CURRENCY', 'IDR');
define('UPLOAD_DIR', __DIR__ . '/uploads/');

// =============================================
// 🔐 SECURITY FUNCTIONS
// =============================================

/**
 * Escape output untuk mencegah XSS
 */
function e($string) {
    if (is_null($string)) return '';
    return htmlspecialchars($string, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Validasi input dengan berbagai tipe
 */
function validate_input($data, $type = 'string') {
    if (is_null($data)) return false;
    
    $data = trim($data);
    $data = stripslashes($data);
    
    switch($type) {
        case 'email':
            $data = filter_var($data, FILTER_SANITIZE_EMAIL);
            return filter_var($data, FILTER_VALIDATE_EMAIL) ? $data : false;
            
        case 'int':
            return filter_var($data, FILTER_VALIDATE_INT) ? (int)$data : false;
            
        case 'float':
            return filter_var($data, FILTER_VALIDATE_FLOAT) ? (float)$data : false;
            
        case 'money':
            $data = preg_replace('/[^0-9]/', '', $data);
            return $data > 0 ? (int)$data : false;
            
        case 'url':
            $data = filter_var($data, FILTER_SANITIZE_URL);
            return filter_var($data, FILTER_VALIDATE_URL) ? $data : false;
            
        case 'phone':
            $data = preg_replace('/[^0-9]/', '', $data);
            return (strlen($data) >= 10 && strlen($data) <= 15) ? $data : false;
            
        case 'alphanumeric':
            return preg_match('/^[a-zA-Z0-9\s\-_]+$/', $data) ? $data : false;
            
        case 'name':
            return preg_match('/^[a-zA-Z\s\']+$/', $data) ? $data : false;
            
        default:
            return htmlspecialchars($data, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}

/**
 * Generate CSRF token
 */
function generate_csrf_token() {
    if(!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verify_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Generate unique order ID
 */
function generate_order_id($prefix = 'TRX') {
    return $prefix . '-' . date('YmdHis') . '-' . rand(1000, 9999);
}

// =============================================
// 🔐 MIDTRANS FUNCTIONS
// =============================================

/**
 * Generate Snap Token untuk Midtrans
 */
function generate_midtrans_snap_token($order_id, $amount, $customer_details, $item_details) {
    $params = [
        'transaction_details' => [
            'order_id' => $order_id,
            'gross_amount' => (int)$amount,
        ],
        'customer_details' => $customer_details,
        'item_details' => $item_details,
        'credit_card' => [
            'secure' => true
        ],
        'callbacks' => [
            'finish' => SITE_URL . '/payment_success.php',
            'error' => SITE_URL . '/payment_error.php',
            'pending' => SITE_URL . '/payment_pending.php'
        ]
    ];
    
    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL => MIDTRANS_API_URL,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS => json_encode($params),
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'Content-Type: application/json',
            'Authorization: Basic ' . base64_encode(MIDTRANS_SERVER_KEY . ':')
        ],
    ]);
    
    $response = curl_exec($curl);
    $err = curl_error($curl);
    curl_close($curl);
    
    if ($err) {
        error_log("Midtrans Error: " . $err);
        return ['error' => true, 'message' => 'Gagal menghubungkan ke Midtrans'];
    }
    
    $result = json_decode($response, true);
    
    if (isset($result['token'])) {
        return [
            'error' => false,
            'token' => $result['token'],
            'redirect_url' => $result['redirect_url']
        ];
    } else {
        error_log("Midtrans Response Error: " . json_encode($result));
        return [
            'error' => true,
            'message' => $result['error_messages'][0] ?? 'Unknown error from Midtrans'
        ];
    }
}

/**
 * Check payment status from Midtrans
 */
function check_midtrans_status($order_id) {
    $url = MIDTRANS_STATUS_URL . '/' . $order_id . '/status';
    
    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'GET',
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'Content-Type: application/json',
            'Authorization: Basic ' . base64_encode(MIDTRANS_SERVER_KEY . ':')
        ],
    ]);
    
    $response = curl_exec($curl);
    $err = curl_error($curl);
    curl_close($curl);
    
    if ($err) {
        return ['error' => true, 'message' => 'Gagal menghubungkan ke Midtrans'];
    }
    
    return json_decode($response, true);
}

/**
 * Handle Midtrans notification (Webhook)
 */
function handle_midtrans_notification() {
    $json_result = file_get_contents('php://input');
    $result = json_decode($json_result, true);
    
    if (!$result) {
        return ['error' => true, 'message' => 'Invalid notification data'];
    }
    
    // Verify signature (optional but recommended)
    $order_id = $result['order_id'];
    $status_code = $result['status_code'];
    $gross_amount = $result['gross_amount'];
    $transaction_status = $result['transaction_status'];
    $fraud_status = isset($result['fraud_status']) ? $result['fraud_status'] : '';
    
    // Proses berdasarkan status
    switch ($transaction_status) {
        case 'capture':
            if ($fraud_status == 'accept') {
                // Pembayaran berhasil
                return process_payment_success($order_id, $result);
            }
            break;
            
        case 'settlement':
            // Pembayaran berhasil
            return process_payment_success($order_id, $result);
            break;
            
        case 'pending':
            // Menunggu pembayaran
            return process_payment_pending($order_id, $result);
            break;
            
        case 'deny':
        case 'cancel':
        case 'expire':
            // Pembayaran gagal
            return process_payment_failed($order_id, $result);
            break;
            
        default:
            return ['error' => true, 'message' => 'Unknown transaction status'];
    }
    
    return ['error' => false, 'message' => 'Notification processed'];
}

/**
 * Process successful payment
 */
function process_payment_success($order_id, $payment_data) {
    global $pdo;
    
    try {
        // 1. Update purchase status
        $stmt = $pdo->prepare("
            UPDATE purchases 
            SET payment_status = 'settlement',
                settlement_time = NOW(),
                midtrans_order_id = ?,
                updated_at = NOW()
            WHERE order_id = ?
        ");
        $stmt->execute([$payment_data['transaction_id'], $order_id]);
        
        // 2. Get purchase details
        $stmt = $pdo->prepare("
            SELECT p.*, pr.user_id as seller_id, pr.judul
            FROM purchases p
            JOIN products pr ON p.product_id = pr.id
            WHERE p.order_id = ?
        ");
        $stmt->execute([$order_id]);
        $purchase = $stmt->fetch();
        
        if ($purchase) {
            // 3. Update product status to soldout
            $update_product = $pdo->prepare("
                UPDATE products 
                SET status = 'soldout' 
                WHERE id = ?
            ");
            $update_product->execute([$purchase['product_id']]);
            
            // 4. Send notifications
            // Notification for seller
            $notification_seller = $pdo->prepare("
                INSERT INTO notifications 
                (user_id, product_id, pesan, dibaca, created_at)
                VALUES (?, ?, ?, 0, NOW())
            ");
            
            $seller_message = "🎉 PRODUK TERJUAL via Midtrans!\n\n📦 {$purchase['judul']}\n💰 Rp " . number_format($purchase['amount']) . "\n📋 Order ID: {$order_id}\n💳 Status: LUNAS\n\n💬 Hubungi pembeli via WhatsApp!";
            
            $notification_seller->execute([
                $purchase['seller_id'],
                $purchase['product_id'],
                $seller_message
            ]);
            
            // Notification for buyer
            $notification_buyer = $pdo->prepare("
                INSERT INTO notifications 
                (user_id, product_id, pesan, dibaca, created_at)
                VALUES (?, ?, ?, 0, NOW())
            ");
            
            $buyer_message = "✅ PEMBELIAN BERHASIL via Midtrans!\n\n📦 {$purchase['judul']}\n💰 Rp " . number_format($purchase['amount']) . "\n📋 Order ID: {$order_id}\n💳 Status: LUNAS\n\n💬 Hubungi penjual untuk pengiriman!";
            
            $notification_buyer->execute([
                $purchase['buyer_id'],
                $purchase['product_id'],
                $buyer_message
            ]);
        }
        
        return ['error' => false, 'message' => 'Payment processed successfully'];
        
    } catch (Exception $e) {
        error_log("Error processing payment: " . $e->getMessage());
        return ['error' => true, 'message' => 'Error processing payment'];
    }
}

// =============================================
// 🔐 HELPER FUNCTIONS
// =============================================

/**
 * Format currency
 */
function format_currency($amount) {
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

/**
 * Get user IP address
 */
function get_user_ip() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        return $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        return $_SERVER['REMOTE_ADDR'];
    }
}

/**
 * Upload file dengan validasi
 */
function upload_file($file, $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'pdf'], $max_size = 5242880) {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['error' => true, 'message' => 'Upload error: ' . $file['error']];
    }
    
    // Check file size
    if ($file['size'] > $max_size) {
        return ['error' => true, 'message' => 'File terlalu besar. Maksimal ' . ($max_size / 1024 / 1024) . 'MB'];
    }
    
    // Check file type
    $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($file_ext, $allowed_types)) {
        return ['error' => true, 'message' => 'Tipe file tidak diizinkan. Hanya: ' . implode(', ', $allowed_types)];
    }
    
    // Generate unique filename
    $filename = uniqid() . '_' . time() . '.' . $file_ext;
    
    // Create upload directory if not exists
    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0777, true);
    }
    
    // Move uploaded file
    $target_path = UPLOAD_DIR . $filename;
    if (move_uploaded_file($file['tmp_name'], $target_path)) {
        return [
            'error' => false,
            'filename' => $filename,
            'path' => $target_path,
            'url' => str_replace($_SERVER['DOCUMENT_ROOT'], '', $target_path)
        ];
    } else {
        return ['error' => true, 'message' => 'Gagal menyimpan file'];
    }
}

/**
 * Redirect dengan message
 */
function redirect_with_message($url, $type, $message) {
    $_SESSION['flash_message'] = [
        'type' => $type, // 'success', 'error', 'warning'
        'message' => $message
    ];
    header('Location: ' . $url);
    exit;
}

/**
 * Display flash message
 */
function display_flash_message() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        
        $type_class = '';
        switch ($message['type']) {
            case 'success': $type_class = 'alert-success'; break;
            case 'error': $type_class = 'alert-danger'; break;
            case 'warning': $type_class = 'alert-warning'; break;
            default: $type_class = 'alert-info';
        }
        
        return '<div class="alert ' . $type_class . '">' . e($message['message']) . '</div>';
    }
    return '';
}

/**
 * Log activity
 */
function log_activity($user_id, $action, $details = '') {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO activity_logs 
            (user_id, action, details, ip_address, created_at)
            VALUES (?, ?, ?, ?, NOW())
        ");
        
        $stmt->execute([
            $user_id,
            $action,
            $details,
            get_user_ip()
        ]);
    } catch (Exception $e) {
        error_log("Failed to log activity: " . $e->getMessage());
    }
}

// =============================================
// 🔐 INITIALIZE SESSION VARIABLES IF NEEDED
// =============================================

if (session_status() === PHP_SESSION_ACTIVE) {
    // Initialize CSRF token if not exists
    if (!isset($_SESSION['csrf_token'])) {
        generate_csrf_token();
    }
    
    // Initialize cart if not exists
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
}
?>