<?php
require 'config.php';

// Tambahkan session_start() jika belum ada di config.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Fungsi cek login jika belum ada di config.php
if (!function_exists('isLogin')) {
    function isLogin() {
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }
}

// Redirect jika belum login
if (!isLogin()) {
    header('Location: index.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$search_query = '';
$filter_status = '';

// Handle pencarian dan filter
if (isset($_GET['search'])) {
    $search_query = trim($_GET['search']);
}

if (isset($_GET['status']) && !empty($_GET['status'])) {
    $filter_status = $_GET['status'];
}

// Query untuk mengambil riwayat pembelian - DIPERBAIKI untuk tabel purchases
try {
    // Query dasar dengan INNER JOIN ke tabel products dan users
    $sql = "SELECT 
                p.id,
                p.order_id,
                p.product_id,
                pr.judul AS product_name,
                pr.harga_total,
                p.amount,
                p.status,
                p.payment_method,
                p.created_at,
                p.updated_at,
                s.nama AS seller_name,
                s.email AS seller_email,
                s.nomor_wa AS seller_phone,
                b.nama AS buyer_name
            FROM purchases p
            INNER JOIN products pr ON p.product_id = pr.id
            INNER JOIN users s ON p.seller_id = s.id
            INNER JOIN users b ON p.buyer_id = b.id
            WHERE p.buyer_id = ?";
    
    $params = [$user_id];
    
    // Tambahkan filter pencarian
    if (!empty($search_query)) {
        $sql .= " AND (pr.judul LIKE ? OR s.nama LIKE ?)";
        $search_term = "%$search_query%";
        $params[] = $search_term;
        $params[] = $search_term;
    }
    
    // Tambahkan filter status
    if (!empty($filter_status) && $filter_status != 'all') {
        $sql .= " AND p.status = ?";
        $params[] = $filter_status;
    }
    
    // Order by terbaru
    $sql .= " ORDER BY p.created_at DESC";
    
    // Eksekusi query
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $purchases = $stmt->fetchAll();
    
    // Hitung statistik
    $total_purchases = count($purchases);
    $total_spent = 0;
    $completed_purchases = 0;
    $pending_purchases = 0;
    $cancelled_purchases = 0;
    
    foreach ($purchases as $purchase) {
        $total_spent += $purchase['amount'];
        if ($purchase['status'] == 'completed') {
            $completed_purchases++;
        } elseif ($purchase['status'] == 'pending') {
            $pending_purchases++;
        } elseif ($purchase['status'] == 'cancelled') {
            $cancelled_purchases++;
        }
    }
    
} catch (Exception $e) {
    $purchases = [];
    $total_purchases = 0;
    $total_spent = 0;
    $completed_purchases = 0;
    $pending_purchases = 0;
    $cancelled_purchases = 0;
    error_log("Error mengambil riwayat pembelian: " . $e->getMessage());
}

// Format mata uang - gunakan fungsi dari config.php jika ada
if (!function_exists('formatRupiah')) {
    function formatRupiah($angka) {
        return 'Rp ' . number_format($angka, 0, ',', '.');
    }
}

// Get status color
function getStatusColor($status) {
    switch ($status) {
        case 'pending':
            return '#f59e0b'; // Orange
        case 'processing':
            return '#3b82f6'; // Blue
        case 'completed':
            return '#10b981'; // Green
        case 'cancelled':
            return '#ef4444'; // Red
        case 'shipped':
            return '#8b5cf6'; // Purple
        default:
            return '#6b7280'; // Gray
    }
}

// Get status text
function getStatusText($status) {
    $statuses = [
        'pending' => 'Menunggu',
        'processing' => 'Diproses',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
        'shipped' => 'Dikirim'
    ];
    return $statuses[$status] ?? ucfirst($status);
}

// Get payment method icon
function getPaymentMethodIcon($method) {
    if (empty($method)) return 'fa-money-bill-wave';
    
    $icons = [
        'transfer' => 'fa-university',
        'bank' => 'fa-university',
        'gopay' => 'fa-mobile-alt',
        'dana' => 'fa-wallet',
        'ovo' => 'fa-credit-card',
        'cash' => 'fa-money-bill-wave',
        'midtrans' => 'fa-credit-card'
    ];
    
    return $icons[strtolower($method)] ?? 'fa-money-bill-wave';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>📋 Riwayat Pembelian - Toko JB UKRI</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: #333;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        .topbar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 20px;
            border-radius: 20px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .topbar-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }

        .nav-links {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #4f46e5;
            text-decoration: none;
            background: rgba(79, 70, 229, 0.1);
            padding: 10px 20px;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .nav-link:hover {
            background: rgba(79, 70, 229, 0.2);
            transform: translateY(-2px);
        }

        .page-title {
            color: #4f46e5;
            font-size: 28px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            padding: 25px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            display: flex;
            align-items: center;
            gap: 20px;
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
        }

        .stat-info h3 {
            font-size: 14px;
            color: #6b7280;
            margin-bottom: 5px;
        }

        .stat-value {
            font-size: 28px;
            font-weight: 700;
            color: #1f2937;
        }

        .search-filter {
            background: rgba(255, 255, 255, 0.95);
            padding: 25px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
        }

        .search-filter form {
            display: grid;
            grid-template-columns: 1fr auto auto;
            gap: 15px;
            align-items: end;
        }

        @media (max-width: 768px) {
            .search-filter form {
                grid-template-columns: 1fr;
            }
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-group label {
            font-weight: 600;
            color: #4b5563;
        }

        .form-control {
            padding: 12px 20px;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            font-size: 16px;
            transition: border-color 0.3s;
        }

        .form-control:focus {
            outline: none;
            border-color: #4f46e5;
        }

        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(79, 70, 229, 0.3);
        }

        .btn-secondary {
            background: #e5e7eb;
            color: #4b5563;
        }

        .btn-secondary:hover {
            background: #d1d5db;
        }

        .purchases-list {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .purchase-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            transition: transform 0.3s;
        }

        .purchase-card:hover {
            transform: translateY(-5px);
        }

        .purchase-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px;
            background: rgba(79, 70, 229, 0.05);
            border-bottom: 2px solid #e5e7eb;
        }

        .purchase-id {
            font-size: 14px;
            color: #6b7280;
        }

        .purchase-date {
            font-size: 14px;
            color: #6b7280;
        }

        .purchase-body {
            padding: 20px;
            display: grid;
            grid-template-columns: auto 1fr auto;
            gap: 20px;
            align-items: center;
        }

        @media (max-width: 768px) {
            .purchase-body {
                grid-template-columns: 1fr;
            }
        }

        .product-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .product-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
        }

        .product-details h3 {
            font-size: 18px;
            margin-bottom: 5px;
            color: #1f2937;
        }

        .product-details p {
            color: #6b7280;
            font-size: 14px;
        }

        .purchase-details {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
        }

        @media (max-width: 768px) {
            .purchase-details {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        .detail-item {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .detail-label {
            font-size: 12px;
            color: #6b7280;
        }

        .detail-value {
            font-size: 16px;
            font-weight: 600;
            color: #1f2937;
        }

        .status-badge {
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
            text-align: center;
            color: white;
        }

        .purchase-footer {
            padding: 20px;
            background: rgba(79, 70, 229, 0.05);
            border-top: 2px solid #e5e7eb;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        @media (max-width: 768px) {
            .purchase-footer {
                flex-direction: column;
                align-items: stretch;
            }
        }

        .seller-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .seller-avatar {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #10b981, #059669);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
        }

        .seller-details h4 {
            font-size: 14px;
            margin-bottom: 2px;
        }

        .seller-details p {
            font-size: 12px;
            color: #6b7280;
        }

        .actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn-sm {
            padding: 8px 16px;
            font-size: 14px;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .empty-icon {
            font-size: 80px;
            color: #9ca3af;
            margin-bottom: 20px;
        }

        .empty-state h3 {
            font-size: 24px;
            color: #4b5563;
            margin-bottom: 10px;
        }

        .empty-state p {
            color: #6b7280;
            margin-bottom: 30px;
        }

        .whatsapp-btn {
            background: linear-gradient(135deg, #25d366, #128c7e);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
        }

        .whatsapp-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(37, 211, 102, 0.3);
        }

        .pagination {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 30px;
        }

        .page-link {
            padding: 10px 16px;
            background: white;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            color: #4b5563;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
        }

        .page-link:hover,
        .page-link.active {
            background: #4f46e5;
            border-color: #4f46e5;
            color: white;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <header class="topbar">
            <div class="topbar-content">
                <h1 class="page-title">
                    <i class="fas fa-history"></i>
                    Riwayat Pembelian
                </h1>
                <div class="nav-links">
                    <a href="dashboard.php" class="nav-link">
                        <i class="fas fa-home"></i>
                        Dashboard
                    </a>
                    <a href="notifications.php" class="nav-link">
                        <i class="fas fa-bell"></i>
                        Notifikasi
                    </a>
                    <a href="profile.php" class="nav-link">
                        <i class="fas fa-user"></i>
                        Profil
                    </a>
                </div>
            </div>
        </header>

        <!-- Statistik -->
        <div class="stats-cards">
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #4f46e5, #7c3aed);">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <div class="stat-info">
                    <h3>Total Pembelian</h3>
                    <div class="stat-value"><?= $total_purchases ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #10b981, #059669);">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-info">
                    <h3>Selesai</h3>
                    <div class="stat-value"><?= $completed_purchases ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #f59e0b, #d97706);">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-info">
                    <h3>Menunggu</h3>
                    <div class="stat-value"><?= $pending_purchases ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #ef4444, #dc2626);">
                    <i class="fas fa-times-circle"></i>
                </div>
                <div class="stat-info">
                    <h3>Dibatalkan</h3>
                    <div class="stat-value"><?= $cancelled_purchases ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #8b5cf6, #7c3aed);">
                    <i class="fas fa-coins"></i>
                </div>
                <div class="stat-info">
                    <h3>Total Pengeluaran</h3>
                    <div class="stat-value"><?= formatRupiah($total_spent) ?></div>
                </div>
            </div>
        </div>

        <!-- Pencarian dan Filter -->
        <div class="search-filter">
            <form method="GET" action="">
                <div class="form-group">
                    <label for="search">
                        <i class="fas fa-search"></i>
                        Cari Produk/Penjual
                    </label>
                    <input type="text" 
                           id="search" 
                           name="search" 
                           class="form-control" 
                           placeholder="Cari berdasarkan nama produk atau penjual..."
                           value="<?= htmlspecialchars($search_query) ?>">
                </div>
                <div class="form-group">
                    <label for="status">
                        <i class="fas fa-filter"></i>
                        Filter Status
                    </label>
                    <select id="status" name="status" class="form-control">
                        <option value="all" <?= $filter_status == 'all' ? 'selected' : '' ?>>Semua Status</option>
                        <option value="pending" <?= $filter_status == 'pending' ? 'selected' : '' ?>>Menunggu</option>
                        <option value="completed" <?= $filter_status == 'completed' ? 'selected' : '' ?>>Selesai</option>
                        <option value="cancelled" <?= $filter_status == 'cancelled' ? 'selected' : '' ?>>Dibatalkan</option>
                    </select>
                </div>
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter"></i>
                        Terapkan Filter
                    </button>
                    <a href="purchase_history.php" class="btn btn-secondary">
                        <i class="fas fa-redo"></i>
                        Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- Daftar Riwayat Pembelian -->
        <?php if (empty($purchases)): ?>
            <div class="empty-state">
                <div class="empty-icon">
                    <i class="fas fa-shopping-bag"></i>
                </div>
                <h3>Belum Ada Riwayat Pembelian</h3>
                <p>Anda belum melakukan pembelian apapun.</p>
                <a href="dashboard.php" class="btn btn-primary">
                    <i class="fas fa-shopping-cart"></i>
                    Mulai Berbelanja
                </a>
            </div>
        <?php else: ?>
            <div class="purchases-list">
                <?php foreach ($purchases as $purchase): ?>
                    <div class="purchase-card">
                        <!-- Header -->
                        <div class="purchase-header">
                            <div class="purchase-id">
                                <strong>Order ID:</strong> <?= htmlspecialchars($purchase['order_id']) ?>
                            </div>
                            <div class="purchase-date">
                                <i class="far fa-calendar"></i>
                                <?= date('d M Y, H:i', strtotime($purchase['created_at'])) ?>
                            </div>
                        </div>

                        <!-- Body -->
                        <div class="purchase-body">
                            <!-- Info Produk -->
                            <div class="product-info">
                                <div class="product-icon">
                                    <i class="fas fa-box"></i>
                                </div>
                                <div class="product-details">
                                    <h3><?= htmlspecialchars($purchase['product_name']) ?></h3>
                                    <p>ID Produk: <?= $purchase['product_id'] ?></p>
                                </div>
                            </div>

                            <!-- Detail Pembelian -->
                            <div class="purchase-details">
                                <div class="detail-item">
                                    <span class="detail-label">Harga Total</span>
                                    <span class="detail-value"><?= formatRupiah($purchase['harga_total']) ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">Harga DP Dibayar</span>
                                    <span class="detail-value" style="color: #059669; font-size: 18px;">
                                        <?= formatRupiah($purchase['amount']) ?>
                                    </span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">Metode Pembayaran</span>
                                    <span class="detail-value">
                                        <i class="fas <?= getPaymentMethodIcon($purchase['payment_method']) ?>"></i>
                                        <?= !empty($purchase['payment_method']) ? ucfirst($purchase['payment_method']) : 'Transfer Manual' ?>
                                    </span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">Status</span>
                                    <span class="status-badge" style="background-color: <?= getStatusColor($purchase['status']) ?>;">
                                        <?= getStatusText($purchase['status']) ?>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Footer -->
                        <div class="purchase-footer">
                            <!-- Info Penjual -->
                            <div class="seller-info">
                                <div class="seller-avatar">
                                    <?= strtoupper(substr($purchase['seller_name'], 0, 1)) ?>
                                </div>
                                <div class="seller-details">
                                    <h4><?= htmlspecialchars($purchase['seller_name']) ?></h4>
                                    <p>Penjual</p>
                                </div>
                            </div>

                            <!-- Aksi -->
                            <div class="actions">
                                <!-- WhatsApp Button -->
                                <?php if (!empty($purchase['seller_phone'])): 
                                    $whatsapp_message = urlencode("Halo " . $purchase['seller_name'] . ", saya pembeli dari produk " . $purchase['product_name'] . " (Order ID: " . $purchase['order_id'] . "). Bisa kita bicara tentang pengiriman barang?");
                                    $whatsapp_url = "https://wa.me/" . preg_replace('/[^0-9]/', '', $purchase['seller_phone']) . "?text=" . $whatsapp_message;
                                ?>
                                    <a href="<?= $whatsapp_url ?>" target="_blank" class="whatsapp-btn">
                                        <i class="fab fa-whatsapp"></i>
                                        Chat Penjual
                                    </a>
                                <?php endif; ?>
                                
                                <?php if ($purchase['status'] == 'pending'): ?>
                                    <button class="btn btn-sm btn-secondary" onclick="cancelPurchase(<?= $purchase['id'] ?>)">
                                        <i class="fas fa-times"></i>
                                        Batalkan
                                    </button>
                                <?php endif; ?>
                                
                                <button class="btn btn-sm btn-secondary" onclick="viewDetails(<?= $purchase['id'] ?>)">
                                    <i class="fas fa-eye"></i>
                                    Detail
                                </button>
                                
                                <button class="btn btn-sm btn-secondary" onclick="addReview(<?= $purchase['product_id'] ?>, '<?= htmlspecialchars($purchase['product_name']) ?>')">
                                    <i class="fas fa-star"></i>
                                    Beri Ulasan
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Info -->
        <div style="background: rgba(255, 255, 255, 0.95); padding: 20px; border-radius: 15px; margin-top: 30px;">
            <h3 style="color: #4f46e5; margin-bottom: 15px;">
                <i class="fas fa-info-circle"></i>
                Informasi Penting
            </h3>
            <ul style="color: #6b7280; line-height: 1.8;">
                <li>Status <span style="background-color: #f59e0b; color: white; padding: 2px 8px; border-radius: 4px;">Menunggu</span> berarti pembayaran DP telah dikonfirmasi dan menunggu pengiriman</li>
                <li>Status <span style="background-color: #10b981; color: white; padding: 2px 8px; border-radius: 4px;">Selesai</span> berarti transaksi telah selesai dan barang telah diterima</li>
                <li>Gunakan tombol <strong>Chat Penjual</strong> untuk berkomunikasi mengenai pengiriman barang</li>
                <li>Setelah menerima barang, berikan ulasan untuk membantu penjual dan pembeli lainnya</li>
            </ul>
        </div>
    </div>

    <!-- JavaScript -->
    <script>
        // Fungsi untuk membatalkan pembelian
        function cancelPurchase(purchaseId) {
            if (confirm('Apakah Anda yakin ingin membatalkan pembelian ini?')) {
                fetch('api/cancel_purchase.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ purchase_id: purchaseId })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Pembelian berhasil dibatalkan!');
                        location.reload();
                    } else {
                        alert('Gagal membatalkan pembelian: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Terjadi kesalahan, silakan coba lagi.');
                });
            }
        }

        // Fungsi untuk melihat detail
        function viewDetails(purchaseId) {
            // Bisa diarahkan ke halaman detail atau modal
            alert('Fitur detail pembelian akan datang! Untuk saat ini, gunakan WhatsApp untuk informasi lebih lanjut.');
        }

        // Fungsi untuk menambah ulasan
        function addReview(productId, productName) {
            const rating = prompt(`Beri rating untuk produk "${productName}" (1-5):`);
            if (rating && rating >= 1 && rating <= 5) {
                const review = prompt('Tulis ulasan Anda (opsional):');
                
                fetch('api/add_review.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        product_id: productId,
                        rating: rating,
                        review: review || ''
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Ulasan berhasil ditambahkan!');
                        location.reload();
                    } else {
                        alert('Gagal menambahkan ulasan: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Terjadi kesalahan, silakan coba lagi.');
                });
            } else if (rating !== null) {
                alert('Rating harus antara 1-5!');
            }
        }

        // Format angka ke Rupiah (client-side)
        function formatRupiahClient(num) {
            return 'Rp ' + num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }

        // Auto-refresh untuk update status
        setInterval(() => {
            const pendingItems = document.querySelectorAll('.status-badge[style*="#f59e0b"]');
            if (pendingItems.length > 0) {
                fetch('api/check_status_updates.php')
                    .then(response => response.json())
                    .then(data => {
                        if (data.updated) {
                            location.reload();
                        }
                    });
            }
        }, 60000); // Cek setiap 1 menit
    </script>
</body>
</html>