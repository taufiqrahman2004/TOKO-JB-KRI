<?php
ob_start();
session_start();
require 'config.php';

// Cek login
if(!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

// Ambil data pembelian user
$stmt = $pdo->prepare("
    SELECT p.*, pr.judul as product_name, pr.harga_dp, 
           u.nama as seller_name, u.nomor_wa as seller_wa,
           (SELECT nama_file FROM product_images WHERE product_id = pr.id ORDER BY id ASC LIMIT 1) as product_image
    FROM purchases p
    JOIN products pr ON p.product_id = pr.id
    JOIN users u ON p.seller_id = u.id
    WHERE p.buyer_id = ?
    ORDER BY p.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$purchases = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>📦 Pembelian Saya - Toko JB UKRI</title>
    <style>
        :root {
            --primary: #10b981;
            --success: #059669;
            --bg-light: #f8fafc;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }
        
        body {
            background: var(--bg-light);
            color: #1f2937;
            min-height: 100vh;
        }
        
        .topbar {
            background: white;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            padding: 16px 0;
        }
        
        .topbar-content {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 20px;
        }
        
        .logo h2 {
            color: var(--primary);
            margin: 0;
            font-size: 1.8rem;
        }
        
        .nav-link {
            color: var(--primary);
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 20px;
            font-weight: 600;
            border: 2px solid var(--primary);
            background: white;
            transition: all 0.3s;
        }
        
        .nav-link:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-2px);
        }
        
        .container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 20px;
        }
        
        .page-header {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .page-header h1 {
            font-size: 2.5rem;
            color: var(--primary);
            margin-bottom: 10px;
        }
        
        .purchases-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
        }
        
        .purchase-card {
            background: white;
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            border: 2px solid #f1f5f9;
        }
        
        .purchase-image {
            width: 100%;
            height: 200px;
            border-radius: 15px;
            object-fit: cover;
            margin-bottom: 20px;
        }
        
        .purchase-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 10px;
        }
        
        .purchase-info {
            color: #6b7280;
            font-size: 0.9rem;
            margin-bottom: 15px;
        }
        
        .purchase-price {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--success);
            margin-bottom: 20px;
        }
        
        .btn-chat-seller {
            width: 100%;
            padding: 15px;
            background: #25d366;
            color: white;
            border: none;
            border-radius: 12px;
            font-weight: 700;
            cursor: pointer;
            margin-top: 10px;
        }
        
        .btn-chat-seller:hover {
            background: #128c7e;
            transform: translateY(-2px);
        }
        
        .empty-state {
            text-align: center;
            padding: 80px 20px;
            color: #6b7280;
        }
        
        .empty-icon {
            font-size: 5rem;
            margin-bottom: 20px;
            opacity: 0.5;
        }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="topbar-content">
            <div class="logo">
                <h2>📦 Pembelian Saya</h2>
            </div>
            <div>
                <a href="marketplace.php" class="nav-link">🛒 Marketplace</a>
                <a href="dashboard.php" class="nav-link">🏠 Dashboard</a>
                <a href="logout.php" class="nav-link">🚪 Keluar</a>
            </div>
        </div>
    </header>
    
    <div class="container">
        <div class="page-header">
            <h1>Produk yang Sudah Anda Beli</h1>
            <p style="color: #6b7280;">Hubungi penjual untuk pengiriman</p>
        </div>
        
        <?php if(empty($purchases)): ?>
            <div class="empty-state">
                <div class="empty-icon">📦</div>
                <h3 style="font-size: 1.8rem; color: #1f2937; margin-bottom: 15px;">Belum ada pembelian</h3>
                <p style="font-size: 1.1rem;">Belanja dulu yuk di marketplace!</p>
                <a href="marketplace.php" style="
                    display: inline-block;
                    background: var(--primary);
                    color: white;
                    text-decoration: none;
                    padding: 15px 40px;
                    border-radius: 12px;
                    font-weight: 600;
                    margin-top: 20px;
                ">🛒 Belanja Sekarang</a>
            </div>
        <?php else: ?>
            <div class="purchases-grid">
                <?php foreach($purchases as $purchase): ?>
                    <div class="purchase-card">
                        <img src="<?= $purchase['product_image'] ? 'uploads/'.$purchase['product_id'].'/'.htmlspecialchars($purchase['product_image']) : 'https://via.placeholder.com/350x200/f8fafc/6b7280?text=📦' ?>" 
                             alt="<?= htmlspecialchars($purchase['product_name']) ?>" class="purchase-image">
                        
                        <div class="purchase-title"><?= htmlspecialchars($purchase['product_name']) ?></div>
                        
                        <div class="purchase-info">
                            <div>Penjual: <?= htmlspecialchars($purchase['seller_name']) ?></div>
                            <div>Order ID: <?= htmlspecialchars($purchase['order_id']) ?></div>
                            <div>Tanggal: <?= date('d/m/Y', strtotime($purchase['created_at'])) ?></div>
                        </div>
                        
                        <div class="purchase-price">
                            Rp <?= number_format($purchase['amount']) ?>
                        </div>
                        
                        <button class="btn-chat-seller" onclick="chatSeller(
                            '<?= htmlspecialchars($purchase['seller_name']) ?>',
                            '<?= $purchase['seller_wa'] ?>',
                            '<?= htmlspecialchars($purchase['product_name']) ?>',
                            '<?= $purchase['order_id'] ?>'
                        )">
                            💬 Chat Penjual untuk Pengiriman
                        </button>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    
<script>
function chatSeller(sellerName, sellerWA, productName, orderId) {
    const message = `Halo ${sellerName}! Saya sudah membeli produk *${productName}* (Order ID: ${orderId}). Mohon konfirmasi pengiriman.`;
    
    // Bersihkan nomor dari semua karakter non-angka
    let cleanWA = sellerWA.replace(/[^0-9]/g, '');
    
    // Jika diawali 0, ganti dengan 62 (kode negara Indonesia)
    if (cleanWA.startsWith('0')) {
        cleanWA = '62' + cleanWA.substring(1);
    }
    // Jika diawali +62, sudah dibersihkan di regex, pastikan tanpa 0 setelah 62
    else if (cleanWA.startsWith('62')) {
        // Sudah benar
    }
    // Jika nomor kurang dari 10 digit, mungkin salah format
    if (cleanWA.length < 10) {
        alert('Nomor WhatsApp tidak valid!');
        return;
    }
    
    // Encode pesan untuk URL
    const encodedMessage = encodeURIComponent(message);
    
    // Buka WhatsApp
    window.open(`https://wa.me/${cleanWA}?text=${encodedMessage}`, '_blank');
}
</script>
</body>
</html>
<?php ob_end_flush(); ?>