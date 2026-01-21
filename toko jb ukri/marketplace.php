<?php 
ob_start();
session_start();
require 'config.php';

$stmt = $pdo->prepare("
    SELECT p.*, u.nama as seller_name, u.nomor_wa as seller_wa,
           u.nomor_rekening, u.nama_bank, u.email as seller_email,
           (SELECT nama_file FROM product_images WHERE product_id = p.id ORDER BY id ASC LIMIT 1) as first_image
    FROM products p 
    JOIN users u ON p.user_id = u.id 
    WHERE p.status = 'approved' 
    ORDER BY p.created_at DESC
");
$stmt->execute();
$products = $stmt->fetchAll();

$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
if($search_query) {
    $stmt = $pdo->prepare("
        SELECT p.*, u.nama as seller_name, u.nomor_wa as seller_wa,
               u.nomor_rekening, u.nama_bank, u.email as seller_email,
               (SELECT nama_file FROM product_images WHERE product_id = p.id ORDER BY id ASC LIMIT 1) as first_image
        FROM products p 
        JOIN users u ON p.user_id = u.id 
        WHERE p.status = 'approved' 
        AND (p.judul LIKE ? OR p.deskripsi LIKE ?)
        ORDER BY p.created_at DESC
    ");
    $stmt->execute(["%$search_query%", "%$search_query%"]);
    $products = $stmt->fetchAll();
}

$user = null;
$user_id = null;
if(isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id=?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device=device-width, initial-scale=1.0">
    <title>🛒 Marketplace - Toko JB UKRI</title>
    <style>
        :root {
            --primary: #10b981;
            --secondary: #f59e0b;
            --danger: #ef4444;
            --success: #059669;
            --soldout: #6b7280;
            --bg-light: #f8fafc;
            --card-bg: white;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; 
            background: var(--bg-light);
            color: #1f2937;
        }
        
        .topbar { 
            background: white; 
            box-shadow: 0 4px 20px rgba(0,0,0,0.08); 
            padding: 16px 0; 
            position: sticky; 
            top: 0; 
            z-index: 100; 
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
        .user-section { display: flex; align-items: center; gap: 16px; }
        .user-avatar { 
            width: 44px; height: 44px; 
            border-radius: 50%; 
            background: var(--primary); 
            color: white; 
            display: flex; align-items: center; 
            justify-content: center; 
            font-weight: 700; 
            font-size: 1rem; 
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
        .login-btn { 
            background: linear-gradient(135deg, var(--primary), #059669); 
            color: white !important; 
            border-color: var(--primary); 
        }
        
        .container { max-width: 1200px; margin: 0 auto; padding: 40px 20px; }
        .header { text-align: center; margin-bottom: 40px; }
        .header h1 { font-size: 3rem; color: var(--primary); margin-bottom: 12px; }
        .header p { font-size: 1.3rem; color: #6b7280; }
        
        .search-section { 
            background: var(--card-bg); 
            padding: 32px; 
            border-radius: 24px; 
            margin-bottom: 40px; 
            box-shadow: 0 8px 32px rgba(0,0,0,0.08); 
        }
        .search-box { 
            position: relative; 
            max-width: 600px; 
            margin: 0 auto; 
        }
        .search-input { 
            width: 100%; 
            padding: 20px 60px 20px 24px; 
            border: 2px solid #e2e8f0; 
            border-radius: 50px; 
            font-size: 1.1rem; 
            background: #f8fafc; 
            transition: all 0.3s; 
        }
        .search-input:focus { 
            outline: none; 
            border-color: var(--primary); 
            box-shadow: 0 0 0 4px rgba(16,185,129,0.1); 
            background: white; 
        }
        .search-btn { 
            position: absolute; 
            right: 12px; 
            top: 50%; 
            transform: translateY(-50%); 
            background: var(--primary); 
            color: white; 
            border: none; 
            width: 48px; 
            height: 48px; 
            border-radius: 50%; 
            cursor: pointer; 
            font-size: 1.2rem; 
        }
        
        .products-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); 
            gap: 28px; 
        }
        .product-card { 
            background: var(--card-bg); 
            border-radius: 24px; 
            padding: 24px; 
            box-shadow: 0 12px 40px rgba(0,0,0,0.08); 
            transition: all 0.4s; 
            border: 2px solid #f1f5f9; 
            overflow: hidden; 
            position: relative;
        }
        .product-card:hover { 
            transform: translateY(-12px); 
            box-shadow: 0 32px 64px rgba(16,185,129,0.15); 
            border-color: var(--primary); 
        }
        .product-card.sold-out {
            opacity: 0.7;
            border-color: var(--soldout);
        }
        .product-card.sold-out:hover {
            transform: none;
            box-shadow: 0 12px 40px rgba(0,0,0,0.08);
            border-color: var(--soldout);
        }
        .sold-out-badge {
            position: absolute;
            top: 20px;
            right: 20px;
            background: var(--danger);
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.9rem;
            z-index: 2;
        }
        .owned-badge {
            position: absolute;
            top: 20px;
            left: 20px;
            background: var(--success);
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.9rem;
            z-index: 2;
        }
        .product-image { 
            width: 100%; 
            height: 220px; 
            border-radius: 20px; 
            object-fit: cover; 
            margin-bottom: 20px; 
            box-shadow: 0 8px 24px rgba(0,0,0,0.1); 
        }
        .product-title { 
            font-size: 1.4rem; 
            font-weight: 700; 
            color: #1f2937; 
            margin-bottom: 12px; 
            line-height: 1.3; 
            height: 3.6rem; 
            overflow: hidden; 
            display: -webkit-box; 
            -webkit-line-clamp: 2; 
            -webkit-box-orient: vertical; 
        }
        .seller-info { 
            display: flex; 
            align-items: center; 
            gap: 8px; 
            margin-bottom: 16px; 
            font-size: 0.9rem; 
            color: #6b7280; 
        }
        .seller-avatar { 
            width: 32px; 
            height: 32px; 
            border-radius: 50%; 
            background: var(--primary); 
            color: white; 
            font-size: 0.8rem; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
        }
        .product-price { 
            font-size: 1.8rem; 
            font-weight: 800; 
            color: var(--primary); 
            margin-bottom: 20px; 
        }
        .product-actions { display: flex; gap: 12px; }
        .btn-buy { 
            flex: 1; 
            padding: 16px; 
            border: none; 
            border-radius: 16px; 
            font-weight: 700; 
            cursor: pointer; 
            transition: all 0.3s; 
            font-size: 1rem; 
            background: linear-gradient(135deg, var(--primary), #059669); 
            color: white; 
        }
        .btn-buy:hover { transform: scale(1.05); box-shadow: 0 12px 32px rgba(16,185,129,0.4); }
        .btn-buy.sold-out { 
            background: var(--soldout);
            cursor: not-allowed;
        }
        .btn-buy.owned {
            background: var(--success);
        }
        .btn-chat { 
            padding: 16px; 
            border: 2px solid var(--secondary); 
            border-radius: 16px; 
            background: white; 
            color: var(--secondary); 
            font-weight: 700; 
            cursor: pointer; 
            transition: all 0.3s; 
            font-size: 1rem; 
            text-decoration: none; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            width: 60px; 
        }
        .btn-chat:hover { background: var(--secondary); color: white; transform: scale(1.05); }
        .btn-chat.disabled {
            border-color: #d1d5db;
            color: #d1d5db;
            cursor: not-allowed;
        }
        .btn-chat.disabled:hover {
            background: white;
            color: #d1d5db;
            transform: none;
        }
        
        .empty-state { 
            text-align: center; 
            padding: 120px 40px; 
            color: #6b7280; 
        }
        .empty-icon { font-size: 6rem; margin-bottom: 24px; opacity: 0.5; }
        
        @media (max-width: 768px) {
            .products-grid { grid-template-columns: 1fr; }
            .product-actions { flex-direction: column; }
            .btn-chat { width: 100%; }
        }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="topbar-content">
            <div class="logo">
                <h2>🛒 JB UKRI Marketplace</h2>
            </div>
            <div class="user-section">
                <?php if($user): ?>
                    <div class="user-avatar"><?= strtoupper(substr($user['nama'], 0, 2)) ?></div>
                    <a href="dashboard.php" class="nav-link">🏠 Dashboard</a>
                    <a href="my_purchases.php" class="nav-link">📦 Pembelian Saya</a>
                    <a href="logout.php" class="nav-link">🚪 Keluar</a>
                <?php else: ?>
                    <a href="index.php" class="nav-link login-btn">🔐 Login</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <div class="container">
        <div class="header">
            <h1>🛍️ Belanja Seru!</h1>
            <p>Temukan produk terbaik dari sesama mahasiswa JB UKRI</p>
        </div>

        <div class="search-section">
            <form method="GET" class="search-box">
                <input type="text" name="search" class="search-input" 
                       placeholder="🔍 Cari produk, baju, sepatu, tas..." 
                       value="<?= htmlspecialchars($search_query) ?>">
                <button type="submit" class="search-btn">🔍</button>
            </form>
        </div>

        <?php if(empty($products)): ?>
            <div class="empty-state">
                <div class="empty-icon">🛒</div>
                <h3 style="font-size: 2rem; color: #1f2937; margin-bottom: 12px;">Belum ada produk</h3>
                <p style="font-size: 1.1rem;">Penjual masih menunggu approve admin. Cek lagi nanti!</p>
            </div>
        <?php else: ?>
            <div class="products-grid">
                <?php 
                foreach($products as $product): 
                    // Cek apakah produk sudah dibeli
                    $is_sold = false;
                    $is_bought_by_me = false;
                    
                    if($user_id) {
                        // Cek di tabel purchases
                        $check_stmt = $pdo->prepare("SELECT id FROM purchases WHERE product_id = ? AND buyer_id = ? AND status = 'completed' LIMIT 1");
                        $check_stmt->execute([$product['id'], $user_id]);
                        $is_bought_by_me = $check_stmt->fetch() ? true : false;
                        
                        // Cek apakah produk sudah terjual ke siapapun
                        $sold_stmt = $pdo->prepare("SELECT id FROM purchases WHERE product_id = ? AND status = 'completed' LIMIT 1");
                        $sold_stmt->execute([$product['id']]);
                        $is_sold = $sold_stmt->fetch() ? true : false;
                    }
                    
                    // Cek apakah user adalah penjual produk ini
                    $is_seller = ($user_id && $user_id == $product['user_id']);
                    
                    // Tentukan status produk
                    $card_class = $is_sold ? 'sold-out' : '';
                    $buy_button_class = $is_sold ? 'sold-out' : ($is_bought_by_me ? 'owned' : '');
                    $buy_button_text = $is_sold ? '🔴 SOLD OUT' : ($is_bought_by_me ? '✅ SUDAH DIBELI' : '💳 BELI SEKARANG');
                    $chat_button_class = (!$user_id || (!$is_seller && !$is_bought_by_me && !$is_sold)) ? 'disabled' : '';
                    
                    // Tentukan pesan chat
                    $chat_message = '';
                    if(!$user_id) {
                        $chat_message = "Login dulu untuk chat";
                    } elseif($is_seller) {
                        $chat_message = "Chat Pembeli";
                    } elseif($is_bought_by_me) {
                        $chat_message = "Chat Penjual";
                    } elseif($is_sold) {
                        $chat_message = "Produk Terjual";
                    } else {
                        $chat_message = "Hanya Pembeli Bisa Chat";
                    }
                ?>
                    <div class="product-card <?= $card_class ?>">
                        <?php if($is_sold): ?>
                            <div class="sold-out-badge">🔴 SOLD OUT</div>
                        <?php endif; ?>
                        
                        <?php if($is_bought_by_me): ?>
                            <div class="owned-badge">✅ MILIK ANDA</div>
                        <?php endif; ?>
                        
                        <img src="<?= $product['first_image'] ? 'uploads/'.htmlspecialchars($product['first_image']) : 'https://via.placeholder.com/320x220/f8fafc/6b7280?text=📦+No+Image' ?>" 
                             alt="<?= htmlspecialchars($product['judul']) ?>" class="product-image">
                        
                        <div class="product-title"><?= htmlspecialchars($product['judul']) ?></div>
                        
                        <div class="seller-info">
                            <div class="seller-avatar"><?= strtoupper(substr($product['seller_name'], 0, 2)) ?></div>
                            <span>Dijual oleh <?= htmlspecialchars($product['seller_name']) ?></span>
                        </div>
                        
                        <div class="product-price">
                            Rp <?= number_format($product['harga_dp']) ?> 
                            <span style="font-size: 0.8em; color: #9ca3af;">DP</span>
                        </div>
                        
                        <div class="product-actions">
                            <?php if($is_sold): ?>
                                <button class="btn-buy sold-out" disabled>
                                    <?= $buy_button_text ?>
                                </button>
                            <?php elseif($is_bought_by_me): ?>
                                <button class="btn-buy owned" disabled>
                                    <?= $buy_button_text ?>
                                </button>
                            <?php else: ?>
                                <button class="btn-buy" onclick="buyProduct(
                                    '<?= $product['id'] ?>',
                                    '<?= htmlspecialchars($product['judul']) ?>', 
                                    <?= $product['harga_dp'] ?>, 
                                    '<?= htmlspecialchars($product['seller_name']) ?>',
                                    '<?= $product['seller_wa'] ?>'
                                )">
                                    <?= $buy_button_text ?>
                                </button>
                            <?php endif; ?>
                            
                            <button class="btn-chat <?= $chat_button_class ?>" 
                                    onclick="chatProduct(
                                        '<?= $product['id'] ?>',
                                        '<?= htmlspecialchars($product['judul']) ?>', 
                                        '<?= htmlspecialchars($product['seller_name']) ?>',
                                        '<?= $product['seller_wa'] ?>',
                                        '<?= $is_seller ?>',
                                        '<?= $is_bought_by_me ?>',
                                        '<?= $is_sold ?>',
                                        '<?= $user_id ?>'
                                    )"
                                    title="<?= $chat_message ?>">
                                💬
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Modal Pembelian -->
    <div id="buyModal" class="modal" style="display:none;">
        <div class="modal-content">
            <!-- Konten akan diisi oleh JavaScript -->
        </div>
    </div>

    <script>
    // Data untuk pembelian
    let currentProduct = null;
    
    function buyProduct(productId, productName, price, sellerName, sellerWA) {
        currentProduct = {
            id: productId,
            name: productName,
            price: price,
            seller: sellerName,
            sellerWA: sellerWA
        };
        
        // Tampilkan modal pembelian
        const modalContent = `
            <div style="padding: 30px; max-width: 500px; margin: 0 auto;">
                <h2 style="text-align:center;margin-bottom:20px;color:#10b981;">Konfirmasi Pembelian</h2>
                
                <div style="background:#f8f9fa;border-radius:16px;padding:20px;margin-bottom:25px;">
                    <div style="display:flex;justify-content:space-between;margin-bottom:10px;">
                        <span>Produk:</span>
                        <strong>${productName}</strong>
                    </div>
                    <div style="display:flex;justify-content:space-between;margin-bottom:10px;">
                        <span>Penjual:</span>
                        <strong>${sellerName}</strong>
                    </div>
                    <div style="display:flex;justify-content:space-between;">
                        <span>Harga DP:</span>
                        <strong style="color:#10b981;">Rp ${price.toLocaleString()}</strong>
                    </div>
                </div>
                
                <p style="color:#666;margin-bottom:25px;text-align:center;">
                    Anda akan diarahkan ke simulator pembayaran Midtrans.<br>
                    Setelah pembayaran berhasil, produk akan menjadi milik Anda.
                </p>
                
                <div style="display:flex;gap:15px;justify-content:center;">
                    <button onclick="closeBuyModal()" style="
                        background: #6b7280;
                        color: white;
                        border: none;
                        padding: 15px 30px;
                        border-radius: 12px;
                        font-weight: 600;
                        cursor: pointer;
                    ">
                        Batal
                    </button>
                    
                    <button onclick="proceedToPayment()" style="
                        background: #10b981;
                        color: white;
                        border: none;
                        padding: 15px 30px;
                        border-radius: 12px;
                        font-weight: 600;
                        cursor: pointer;
                    ">
                        🚀 LANJUT KE PEMBAYARAN
                    </button>
                </div>
            </div>
        `;
        
        document.querySelector('.modal-content').innerHTML = modalContent;
        document.getElementById('buyModal').style.display = 'flex';
    }
    
    function closeBuyModal() {
        document.getElementById('buyModal').style.display = 'none';
        currentProduct = null;
    }
    
    function proceedToPayment() {
        if (!currentProduct) return;
        
        // Redirect ke simulator pembayaran
        window.location.href = `midtrans_simulator.php?product_id=${currentProduct.id}&product_name=${encodeURIComponent(currentProduct.name)}&price=${currentProduct.price}&seller=${encodeURIComponent(currentProduct.seller)}`;
    }
    
    function chatProduct(productId, productName, sellerName, sellerWA, isSeller, isBoughtByMe, isSold, userId) {
        if (!userId || userId === '') {
            alert('⚠️ Silakan login terlebih dahulu untuk mengirim pesan!');
            window.location.href = 'index.php';
            return;
        }
        
        if (isSold === '1' && isBoughtByMe === '0') {
            alert('❌ Produk ini sudah terjual. Hanya pembeli yang bisa chat penjual.');
            return;
        }
        
        if (isBoughtByMe === '0' && isSeller === '0') {
            alert('🔒 Hanya pembeli yang sudah membeli produk ini yang bisa chat penjual.');
            return;
        }
        
        // Buka chat WhatsApp
        let message = '';
        
        if (isSeller === '1') {
            // Penjual chat pembeli
            message = `Halo! Saya penjual produk *${productName}*. Ada yang bisa saya bantu?`;
        } else if (isBoughtByMe === '1') {
            // Pembeli chat penjual
            message = `Halo ${sellerName}! Saya sudah membeli produk *${productName}* dari Anda.`;
        }
        
        const cleanWA = sellerWA.replace('+62', '0').replace(/[^0-9]/g, '');
        window.open(`https://wa.me/${cleanWA}?text=${encodeURIComponent(message)}`, '_blank');
    }
    
    // Tambahkan modal styling ke DOM
    document.addEventListener('DOMContentLoaded', function() {
        const modalStyle = document.createElement('style');
        modalStyle.innerHTML = `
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
                border-radius: 24px;
                padding: 0;
                max-width: 600px;
                width: 100%;
                max-height: 90vh;
                overflow-y: auto;
                box-shadow: 0 30px 60px rgba(0,0,0,0.4);
                animation: modalSlide 0.3s ease;
            }
            
            @keyframes modalSlide {
                from { transform: translateY(-30px); opacity: 0; }
                to { transform: translateY(0); opacity: 1; }
            }
        `;
        document.head.appendChild(modalStyle);
        
        // Tutup modal saat klik di luar
        document.addEventListener('click', function(event) {
            const modal = document.getElementById('buyModal');
            if (event.target === modal) {
                closeBuyModal();
            }
        });
        
        // Tutup modal dengan ESC
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeBuyModal();
            }
        });
    });
    </script>
</body>
</html>
<?php ob_end_flush(); ?>