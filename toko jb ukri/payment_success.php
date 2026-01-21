<?php
ob_start();
session_start();
require 'config.php';

// Ambil data dari session atau URL
$order_id = $_GET['order_id'] ?? ($_SESSION['last_order_id'] ?? '');
$product_name = $_GET['product'] ?? 'Produk';
$price = $_GET['price'] ?? 0;
$seller = $_GET['seller'] ?? 'Penjual';
$product_id = $_GET['product_id'] ?? 0;

// Jika ada order_id, ambil data lengkap dari database
if ($order_id) {
    try {
        $stmt = $pdo->prepare("
            SELECT p.*, u.nama as seller_name, u.nomor_wa as seller_phone,
                   pr.judul as product_name, pr.harga_dp
            FROM purchases p
            JOIN users u ON p.seller_id = u.id
            JOIN products pr ON p.product_id = pr.id
            WHERE p.order_id = ? AND p.buyer_id = ?
            LIMIT 1
        ");
        $stmt->execute([$order_id, $_SESSION['user_id'] ?? 0]);
        $purchase = $stmt->fetch();
        
        if ($purchase) {
            $product_name = $purchase['product_name'];
            $price = $purchase['amount'];
            $seller = $purchase['seller_name'];
            $seller_phone = $purchase['seller_phone'];
            $payment_method = $purchase['payment_method'];
            $bank_name = $purchase['bank_name'];
            $product_id = $purchase['product_id'];
        }
    } catch (Exception $e) {
        error_log("Error fetching purchase: " . $e->getMessage());
    }
}

// Clear session order data
unset($_SESSION['last_order_id']);
unset($_SESSION['current_payment']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>✅ Pembayaran Berhasil - <?= SITE_NAME ?></title>
    <style>
        :root {
            --success: #10b981;
            --primary: #3b82f6;
            --warning: #f59e0b;
            --info: #06b6d4;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, var(--success) 0%, #059669 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .success-container {
            background: white;
            border-radius: 30px;
            padding: 60px 40px;
            max-width: 800px;
            width: 100%;
            text-align: center;
            box-shadow: 0 30px 60px rgba(0, 0, 0, 0.3);
            animation: fadeIn 0.5s ease;
            position: relative;
            overflow: hidden;
        }
        
        .success-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 6px;
            background: linear-gradient(90deg, var(--success), var(--primary));
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .success-icon {
            font-size: 8rem;
            margin-bottom: 30px;
            animation: bounce 1s ease infinite;
            background: linear-gradient(135deg, var(--success), var(--primary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }
        
        h1 {
            color: var(--success);
            margin-bottom: 20px;
            font-size: 2.5rem;
            background: linear-gradient(135deg, var(--success), var(--primary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .order-details {
            background: #f8f9fa;
            border-radius: 20px;
            padding: 25px;
            margin: 30px 0;
            text-align: left;
        }
        
        .detail-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .detail-item {
            background: white;
            border-radius: 12px;
            padding: 15px;
            border: 1px solid #e9ecef;
        }
        
        .detail-label {
            font-size: 0.85rem;
            color: #6c757d;
            margin-bottom: 5px;
        }
        
        .detail-value {
            font-weight: 700;
            color: #1f2937;
            font-size: 1.1rem;
        }
        
        .whatsapp-contact {
            background: linear-gradient(135deg, #25d366, #128c7e);
            color: white;
            padding: 20px;
            border-radius: 16px;
            margin: 20px 0;
            text-align: center;
        }
        
        .whatsapp-contact h4 {
            margin-bottom: 15px;
            font-size: 1.3rem;
        }
        
        .btn-whatsapp {
            display: inline-block;
            background: white;
            color: #25d366;
            text-decoration: none;
            padding: 12px 30px;
            border-radius: 50px;
            font-weight: 700;
            font-size: 1rem;
            margin-top: 10px;
            transition: all 0.3s;
        }
        
        .btn-whatsapp:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(37, 211, 102, 0.3);
        }
        
        .btn-back {
            display: inline-block;
            background: var(--primary);
            color: white;
            text-decoration: none;
            padding: 18px 40px;
            border-radius: 50px;
            font-weight: 700;
            font-size: 1.1rem;
            margin-top: 20px;
            transition: all 0.3s;
        }
        
        .btn-back:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 35px rgba(52, 152, 219, 0.4);
        }
        
        .btn-dashboard {
            display: inline-block;
            background: var(--success);
            color: white;
            text-decoration: none;
            padding: 18px 40px;
            border-radius: 50px;
            font-weight: 700;
            font-size: 1.1rem;
            margin-top: 20px;
            margin-left: 15px;
            transition: all 0.3s;
        }
        
        .btn-dashboard:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 35px rgba(16, 185, 129, 0.4);
        }
        
        .payment-steps {
            background: #e3f2fd;
            border: 1px solid #bbdefb;
            border-radius: 12px;
            padding: 20px;
            margin: 20px 0;
            text-align: left;
        }
        
        .payment-steps h4 {
            color: #1565c0;
            margin-bottom: 15px;
        }
        
        .payment-steps ol {
            margin-left: 20px;
        }
        
        .payment-steps li {
            margin-bottom: 10px;
            line-height: 1.5;
        }
        
        .test-info {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 12px;
            padding: 20px;
            margin-top: 25px;
            color: #856404;
        }
        
        @media (max-width: 768px) {
            .success-container {
                padding: 40px 25px;
            }
            
            .detail-grid {
                grid-template-columns: 1fr;
            }
            
            .btn-back, .btn-dashboard {
                display: block;
                margin: 10px 0;
                width: 100%;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <div class="success-container">
        <div class="success-icon">✅</div>
        
        <h1>PEMBAYARAN BERHASIL!</h1>
        <p style="font-size: 1.2rem; color: #666; margin-bottom: 30px;">
            Terima kasih telah berbelanja di <?= SITE_NAME ?>
        </p>
        
        <div class="order-details">
            <div class="detail-grid">
                <div class="detail-item">
                    <div class="detail-label">Order ID</div>
                    <div class="detail-value"><?= e($order_id) ?></div>
                </div>
                
                <div class="detail-item">
                    <div class="detail-label">Produk</div>
                    <div class="detail-value"><?= e($product_name) ?></div>
                </div>
                
                <div class="detail-item">
                    <div class="detail-label">Penjual</div>
                    <div class="detail-value"><?= e($seller) ?></div>
                </div>
                
                <div class="detail-item">
                    <div class="detail-label">Total Pembayaran</div>
                    <div class="detail-value" style="color: var(--success);"><?= format_currency($price) ?></div>
                </div>
                
                <?php if(isset($payment_method)): ?>
                <div class="detail-item">
                    <div class="detail-label">Metode Pembayaran</div>
                    <div class="detail-value"><?= e(strtoupper($payment_method)) ?></div>
                </div>
                <?php endif; ?>
                
                <div class="detail-item">
                    <div class="detail-label">Status</div>
                    <div class="detail-value" style="color: var(--success);">✅ LUNAS</div>
                </div>
            </div>
            
            <?php if(isset($seller_phone)): ?>
            <div class="whatsapp-contact">
                <h4>💬 Hubungi Penjual</h4>
                <p style="margin-bottom: 15px;">Segera hubungi penjual via WhatsApp untuk konfirmasi pengiriman:</p>
                <a href="https://wa.me/<?= e($seller_phone) ?>?text=Halo%20saya%20pembeli%20produk%20<?= urlencode($product_name) ?>%20(Order%20ID:%20<?= $order_id ?>)" 
                   target="_blank" 
                   class="btn-whatsapp">
                    📱 Chat via WhatsApp
                </a>
            </div>
            <?php endif; ?>
        </div>
        
        <div class="payment-steps">
            <h4>📦 Langkah Selanjutnya:</h4>
            <ol>
                <li><strong>Hubungi Penjual:</strong> Konfirmasi pembelian via WhatsApp</li>
                <li><strong>Konfirmasi Pengiriman:</strong> Diskusikan alamat dan metode pengiriman</li>
                <li><strong>Tracking Produk:</strong> Minta nomor resi pengiriman dari penjual</li>
                <li><strong>Simpan Bukti:</strong> Simpan screenshot halaman ini sebagai bukti</li>
                <li><strong>Review Produk:</strong> Berikan ulasan setelah produk diterima</li>
            </ol>
        </div>
        
        <div style="margin-top: 40px;">
            <a href="marketplace.php" class="btn-back">🛒 LANJUT BELANJA</a>
            <a href="dashboard.php" class="btn-dashboard">🏠 DASHBOARD SAYA</a>
        </div>
        
        <?php if(MIDTRANS_ENVIRONMENT === 'sandbox'): ?>
        <div class="test-info">
            <p><strong>⚠️ INI ADALAH SIMULASI:</strong> Pembayaran menggunakan Midtrans Sandbox</p>
            <p style="margin-top: 10px; font-size: 0.95rem;">
                Semua transaksi di sini adalah simulasi untuk testing.
                Tidak ada uang nyata yang berpindah.
            </p>
        </div>
        <?php endif; ?>
        
        <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #e9ecef;">
            <p style="color: #666; font-size: 0.9rem;">
                Butuh bantuan? Hubungi admin: 
                <a href="mailto:<?= ADMIN_EMAIL ?>" style="color: var(--primary);"><?= ADMIN_EMAIL ?></a>
                atau WhatsApp: <a href="https://wa.me/6281234567890" style="color: #25d366;">+62 812-3456-7890</a>
            </p>
        </div>
    </div>
    
    <script>
    // Simpan ke localStorage untuk tracking
    const paymentData = {
        order_id: '<?= $order_id ?>',
        product: '<?= $product_name ?>',
        price: <?= $price ?>,
        seller: '<?= $seller ?>',
        product_id: <?= $product_id ?>,
        date: new Date().toISOString(),
        status: 'completed'
    };
    
    localStorage.setItem('last_payment', JSON.stringify(paymentData));
    localStorage.setItem('last_order_id', '<?= $order_id ?>');
    
    // Auto scroll to top
    window.scrollTo(0, 0);
    
    // Send analytics event (optional)
    if (typeof gtag !== 'undefined') {
        gtag('event', 'purchase', {
            transaction_id: '<?= $order_id ?>',
            value: <?= $price ?>,
            currency: 'IDR',
            items: [{
                item_id: '<?= $product_id ?>',
                item_name: '<?= $product_name ?>'
            }]
        });
    }
    </script>
</body>
</html>
<?php ob_end_flush(); ?>