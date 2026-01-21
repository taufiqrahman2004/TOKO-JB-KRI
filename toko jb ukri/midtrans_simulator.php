<?php
ob_start();
session_start();
require 'config.php';

// HARUS LOGIN
if(!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

// Ambil data produk dari URL
$product_id = $_GET['product_id'] ?? '';
$product_name = $_GET['product_name'] ?? 'Produk';
$price = $_GET['price'] ?? 0;
$seller = $_GET['seller'] ?? 'Penjual';

// Validasi input
if(empty($product_id) || empty($product_name) || $price <= 0) {
    die('❌ Data produk tidak valid!');
}

// Cek apakah produk masih tersedia
$stmt = $pdo->prepare("SELECT id, user_id, status FROM products WHERE id = ?");
$stmt->execute([$product_id]);
$product = $stmt->fetch();

if(!$product) {
    die('❌ Produk tidak ditemukan!');
}

if($product['status'] != 'approved') {
    die('❌ Produk tidak tersedia untuk dijual!');
}

// Cek apakah produk sudah dibeli orang lain
$check_stmt = $pdo->prepare("SELECT id FROM purchases WHERE product_id = ? AND status = 'completed' LIMIT 1");
$check_stmt->execute([$product_id]);

if($check_stmt->fetch()) {
    die('❌ Produk ini sudah terjual!');
}

// Cek apakah user adalah penjual produk ini
if($product['user_id'] == $_SESSION['user_id']) {
    die('❌ Anda tidak bisa membeli produk sendiri!');
}

// Generate order ID
$order_id = 'TRX-' . date('YmdHis') . '-' . rand(1000, 9999);

// Simpan ke session untuk tracking
$_SESSION['current_payment'] = [
    'order_id' => $order_id,
    'product_id' => $product_id,
    'product_name' => $product_name,
    'price' => $price,
    'seller_id' => $product['user_id'],
    'seller_name' => $seller,
    'buyer_id' => $_SESSION['user_id'],
    'timestamp' => date('Y-m-d H:i:s')
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>💳 Midtrans Payment Simulator</title>
    <style>
        :root {
            --midtrans-blue: #3498db;
            --midtrans-green: #2ecc71;
            --midtrans-red: #e74c3c;
            --midtrans-yellow: #f39c12;
            --midtrans-purple: #9b59b6;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 20px;
        }
        
        .payment-container {
            background: white;
            border-radius: 24px;
            padding: 40px;
            width: 100%;
            max-width: 900px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.3);
            margin-bottom: 30px;
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .midtrans-logo {
            font-size: 2.5rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--midtrans-blue), var(--midtrans-purple));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 10px;
        }
        
        .badge {
            display: inline-block;
            background: var(--midtrans-yellow);
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
        }
        
        .order-info {
            background: #f8f9fa;
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 30px;
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #e9ecef;
        }
        
        .info-row:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        
        .info-label {
            color: #6c757d;
            font-weight: 500;
        }
        
        .info-value {
            font-weight: 600;
            color: #2c3e50;
        }
        
        .info-value.total {
            color: var(--midtrans-green);
            font-size: 1.3rem;
        }
        
        /* Payment Methods */
        .payment-methods {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin: 30px 0;
        }
        
        .payment-method {
            background: white;
            border: 2px solid #e0e0e0;
            border-radius: 16px;
            padding: 25px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            user-select: none;
        }
        
        .payment-method:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
            border-color: var(--midtrans-blue);
        }
        
        .payment-method.active {
            border-color: var(--midtrans-green);
            background: rgba(46, 204, 113, 0.05);
            transform: translateY(-5px);
        }
        
        .method-icon {
            font-size: 2.5rem;
            margin-bottom: 15px;
        }
        
        .method-name {
            font-size: 1.2rem;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 8px;
        }
        
        /* Payment Form */
        .payment-form {
            margin-top: 30px;
            display: none;
        }
        
        .payment-form.active {
            display: block;
            animation: fadeIn 0.5s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* Bank Transfer */
        .bank-options {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }
        
        .bank-option {
            background: #f8f9fa;
            border: 2px solid #e9ecef;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            user-select: none;
        }
        
        .bank-option:hover {
            border-color: var(--midtrans-blue);
            background: white;
        }
        
        .bank-option.active {
            border-color: var(--midtrans-green);
            background: rgba(46, 204, 113, 0.05);
        }
        
        .bank-logo {
            font-size: 2rem;
            margin-bottom: 10px;
        }
        
        .bank-details {
            background: #f8f9fa;
            border-radius: 16px;
            padding: 25px;
            margin-top: 20px;
            text-align: center;
            display: none;
        }
        
        .bank-details.active {
            display: block;
        }
        
        .bank-info {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin: 15px 0;
            border: 2px solid #e9ecef;
        }
        
        .account-number {
            font-size: 1.8rem;
            font-weight: 700;
            color: #2c3e50;
            margin: 10px 0;
            letter-spacing: 2px;
        }
        
        .account-name {
            font-size: 1.3rem;
            color: #2c3e50;
            font-weight: 600;
            margin: 10px 0;
        }
        
        /* Buttons */
        .btn-pay {
            width: 100%;
            padding: 18px;
            background: var(--midtrans-green);
            color: white;
            border: none;
            border-radius: 16px;
            font-size: 1.2rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 20px;
        }
        
        .btn-pay:hover {
            background: #27ae60;
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(46, 204, 113, 0.3);
        }
        
        .btn-pay:disabled {
            background: #bdc3c7;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }
        
        .btn-action {
            display: inline-block;
            padding: 12px 24px;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            margin: 5px;
        }
        
        .btn-copy {
            background: var(--midtrans-blue);
            color: white;
        }
        
        .btn-simulate {
            background: var(--midtrans-green);
            color: white;
        }
        
        /* E-Wallet */
        .ewallet-section {
            text-align: center;
            margin: 30px 0;
        }
        
        .qr-code {
            width: 200px;
            height: 200px;
            margin: 0 auto;
            background: #f8f9fa;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            color: #2c3e50;
            border: 2px solid #e9ecef;
        }
        
        /* Status Messages */
        .status-message {
            padding: 20px;
            border-radius: 16px;
            text-align: center;
            margin-top: 25px;
            font-weight: 600;
            display: none;
        }
        
        .status-success {
            background: rgba(46, 204, 113, 0.1);
            color: var(--midtrans-green);
            border: 2px solid rgba(46, 204, 113, 0.3);
            display: block;
        }
        
        .test-info {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 12px;
            padding: 20px;
            margin-top: 25px;
            color: #856404;
        }
        
        .test-title {
            font-weight: 700;
            margin-bottom: 10px;
            color: #856404;
        }
        
        /* Loading */
        .loading {
            display: none;
            text-align: center;
            padding: 40px;
        }
        
        .loading.active {
            display: block;
        }
        
        .spinner {
            width: 50px;
            height: 50px;
            border: 5px solid #f3f3f3;
            border-top: 5px solid var(--midtrans-blue);
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 0 auto 20px;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .payment-container {
                padding: 25px;
            }
            
            .payment-methods {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .bank-options {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body>
    <div class="payment-container">
        <div class="header">
            <div class="midtrans-logo">Midtrans</div>
            <div class="badge">Sandbox Simulator</div>
        </div>
        
        <div class="order-info">
            <div class="info-row">
                <div class="info-label">Order ID:</div>
                <div class="info-value"><?= $order_id ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Produk:</div>
                <div class="info-value"><?= htmlspecialchars($product_name) ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Penjual:</div>
                <div class="info-value"><?= htmlspecialchars($seller) ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Jumlah Pembayaran:</div>
                <div class="info-value total">Rp <?= number_format($price) ?></div>
            </div>
        </div>
        
        <h2 style="text-align: center; margin-bottom: 20px; color: #2c3e50;">Pilih Metode Pembayaran</h2>
        
        <div class="payment-methods">
            <div class="payment-method active" onclick="selectMethod('virtual-account')">
                <div class="method-icon">💳</div>
                <div class="method-name">Virtual Account</div>
                <div style="font-size: 0.9rem; color: #7f8c8d;">BCA, BNI, Mandiri, BRI</div>
            </div>
            
            <div class="payment-method" onclick="selectMethod('bank-transfer')">
                <div class="method-icon">🏦</div>
                <div class="method-name">Transfer Bank</div>
                <div style="font-size: 0.9rem; color: #7f8c8d;">Manual ke Midtrans</div>
            </div>
            
            <div class="payment-method" onclick="selectMethod('gopay')">
                <div class="method-icon">💰</div>
                <div class="method-name">GoPay</div>
                <div style="font-size: 0.9rem; color: #7f8c8d;">E-Wallet</div>
            </div>
            
            <div class="payment-method" onclick="selectMethod('shopeepay')">
                <div class="method-icon">🛍️</div>
                <div class="method-name">ShopeePay</div>
                <div style="font-size: 0.9rem; color: #7f8c8d;">Shopee E-Wallet</div>
            </div>
        </div>
        
        <!-- Virtual Account Form (DEFAULT) -->
        <div id="virtualAccountForm" class="payment-form active">
            <h3 style="margin-bottom: 20px; text-align: center;">💳 Virtual Account</h3>
            
            <p style="text-align: center; color: #6c757d; margin-bottom: 20px;">
                Pilih bank untuk pembayaran Virtual Account
            </p>
            
            <div class="bank-options">
                <div class="bank-option active" onclick="selectVABank('bca')">
                    <div class="bank-logo">🏦</div>
                    <div class="bank-name">BCA</div>
                    <div style="font-size: 0.8rem; color: #666;">Virtual Account</div>
                </div>
                
                <div class="bank-option" onclick="selectVABank('bni')">
                    <div class="bank-logo">🏦</div>
                    <div class="bank-name">BNI</div>
                    <div style="font-size: 0.8rem; color: #666;">Virtual Account</div>
                </div>
                
                <div class="bank-option" onclick="selectVABank('mandiri')">
                    <div class="bank-logo">🏦</div>
                    <div class="bank-name">Mandiri</div>
                    <div style="font-size: 0.8rem; color: #666;">Virtual Account</div>
                </div>
                
                <div class="bank-option" onclick="selectVABank('bri')">
                    <div class="bank-logo">🏦</div>
                    <div class="bank-name">BRI</div>
                    <div style="font-size: 0.8rem; color: #666;">Virtual Account</div>
                </div>
            </div>
            
            <div class="bank-details active">
                <div class="bank-info">
                    <div style="font-size: 1.1rem; color: #6c757d; margin-bottom: 10px;">
                        <strong>Bank:</strong> <span id="vaBankName">BCA Virtual Account</span>
                    </div>
                    <div class="account-number" id="vaNumber"><?= substr($order_id, 4, 4) ?> <?= substr($order_id, 8, 4) ?> <?= substr($order_id, 12, 4) ?></div>
                    <div class="account-name" id="vaAccountName">PT MIDTRANS</div>
                    <div style="color: #6c757d; margin: 10px 0;">
                        <strong>Jumlah Pembayaran:</strong> Rp <?= number_format($price) ?>
                    </div>
                </div>
                
                <p style="color: #6c757d; margin: 15px 0;">
                    <strong>📋 Cara Bayar Virtual Account:</strong><br>
                    1. Buka m-banking/ATM bank <span id="currentBank">BCA</span><br>
                    2. Pilih menu "Transfer" → "Virtual Account"<br>
                    3. Masukkan kode VA di atas<br>
                    4. Bayar tepat <strong>Rp <?= number_format($price) ?></strong><br>
                    5. Pembayaran otomatis terverifikasi
                </p>
                
                <div style="margin-top: 20px;">
                    <button class="btn-action btn-copy" onclick="copyVANumber()">
                        📋 Copy VA Number
                    </button>
                    <button class="btn-pay" onclick="completePayment()">
                        ✅ Simulasi Pembayaran VA Selesai
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Bank Transfer Form -->
        <div id="bankTransferForm" class="payment-form">
            <h3 style="margin-bottom: 20px; text-align: center;">🏦 Transfer Bank Manual</h3>
            
            <p style="text-align: center; color: #6c757d; margin-bottom: 20px;">
                Pilih bank untuk transfer manual ke rekening Midtrans
            </p>
            
            <div class="bank-options">
                <div class="bank-option active" onclick="selectManualBank('bca')">
                    <div class="bank-logo">🏦</div>
                    <div class="bank-name">BCA</div>
                    <div style="font-size: 0.8rem; color: #666;">Manual Transfer</div>
                </div>
                
                <div class="bank-option" onclick="selectManualBank('bni')">
                    <div class="bank-logo">🏦</div>
                    <div class="bank-name">BNI</div>
                    <div style="font-size: 0.8rem; color: #666;">Manual Transfer</div>
                </div>
                
                <div class="bank-option" onclick="selectManualBank('mandiri')">
                    <div class="bank-logo">🏦</div>
                    <div class="bank-name">Mandiri</div>
                    <div style="font-size: 0.8rem; color: #666;">Manual Transfer</div>
                </div>
                
                <div class="bank-option" onclick="selectManualBank('bri')">
                    <div class="bank-logo">🏦</div>
                    <div class="bank-name">BRI</div>
                    <div style="font-size: 0.8rem; color: #666;">Manual Transfer</div>
                </div>
            </div>
            
            <div class="bank-details active">
                <div class="bank-info">
                    <div style="font-size: 1.1rem; color: #6c757d; margin-bottom: 10px;">
                        <strong>Bank:</strong> <span id="manualBankName">BCA</span>
                    </div>
                    <div class="account-number" id="manualAccountNumber">123-456-7890</div>
                    <div class="account-name" id="manualAccountName">PT MIDTRANS</div>
                    <div style="color: #6c757d; margin: 10px 0;">
                        <strong>Jumlah Transfer:</strong> Rp <?= number_format($price) ?>
                    </div>
                </div>
                
                <p style="color: #6c757d; margin: 15px 0;">
                    <strong>📋 Instruksi Transfer Manual:</strong><br>
                    1. Transfer ke rekening Midtrans di atas<br>
                    2. Jumlah tepat <strong>Rp <?= number_format($price) ?></strong><br>
                    3. Tambahkan keterangan: <strong><?= $order_id ?></strong><br>
                    4. Sistem akan verifikasi pembayaran
                </p>
                
                <div style="margin-top: 20px;">
                    <button class="btn-action btn-copy" onclick="copyManualAccount()">
                        📋 Copy Rekening
                    </button>
                    <button class="btn-pay" onclick="completePayment()">
                        ✅ Simulasi Transfer Selesai
                    </button>
                </div>
            </div>
        </div>
        
        <!-- GoPay Form -->
        <div id="gopayForm" class="payment-form">
            <div class="ewallet-section">
                <h3 style="margin-bottom: 20px;">💰 GoPay</h3>
                <div class="qr-code">
                    <div style="text-align: center;">
                        <div style="font-size: 3rem;">💰</div>
                        <div style="font-size: 0.9rem; color: #666;">SCAN QR</div>
                    </div>
                </div>
                <p style="color: #6c757d; margin-top: 20px;">
                    <strong>Cara Bayar:</strong><br>
                    1. Buka aplikasi GoPay<br>
                    2. Pilih "Scan QR"<br>
                    3. Arahkan kamera ke QR di atas<br>
                    4. Konfirmasi pembayaran <strong>Rp <?= number_format($price) ?></strong>
                </p>
                <button class="btn-pay" onclick="completePayment()">
                    ✅ Simulasi Bayar Selesai
                </button>
            </div>
        </div>
        
        <!-- ShopeePay Form -->
        <div id="shopeepayForm" class="payment-form">
            <div class="ewallet-section">
                <h3 style="margin-bottom: 20px;">🛍️ ShopeePay</h3>
                <div class="qr-code">
                    <div style="text-align: center;">
                        <div style="font-size: 3rem;">🛍️</div>
                        <div style="font-size: 0.9rem; color: #666;">SCAN QR</div>
                    </div>
                </div>
                <p style="color: #6c757d; margin-top: 20px;">
                    <strong>Cara Bayar:</strong><br>
                    1. Buka aplikasi Shopee<br>
                    2. Pilih "ShopeePay"<br>
                    3. Scan QR code di atas<br>
                    4. Konfirmasi pembayaran <strong>Rp <?= number_format($price) ?></strong>
                </p>
                <button class="btn-pay" onclick="completePayment()">
                    ✅ Simulasi Bayar Selesai
                </button>
            </div>
        </div>
        
        <!-- Test Info -->
        <div class="test-info">
            <div class="test-title">🛠️ Simulator Midtrans:</div>
            <div style="font-size: 0.9rem;">
                <div><strong>Semua pembayaran ke:</strong> PT MIDTRANS</div>
                <div><strong>Virtual Account:</strong> Otomatis terverifikasi</div>
                <div><strong>Transfer Manual:</strong> Ke rekening Midtrans</div>
                <div><strong>E-Wallet:</strong> QR code Midtrans</div>
                <div><strong>Untuk testing:</strong> Klik "Simulasi Selesai"</div>
            </div>
        </div>
        
        <!-- Loading -->
        <div class="loading" id="loading">
            <div class="spinner"></div>
            <p>Memproses pembayaran...</p>
        </div>
        
        <!-- Status Messages -->
        <div class="status-message" id="statusSuccess">
            ✅ Pembayaran Berhasil! Menyimpan data pembelian...
        </div>
    </div>
    
    <a href="marketplace.php" class="back-link">← Kembali ke Marketplace</a>

    <script>
    // Data untuk Midtrans
    const midtransBanks = {
        'bca': {
            name: 'BCA',
            vaName: 'BCA Virtual Account',
            manualAccount: '123-456-7890',
            holder: 'PT MIDTRANS'
        },
        'bni': {
            name: 'BNI',
            vaName: 'BNI Virtual Account',
            manualAccount: '987-654-3210',
            holder: 'PT MIDTRANS'
        },
        'mandiri': {
            name: 'Mandiri',
            vaName: 'Mandiri Virtual Account',
            manualAccount: '555-888-9999',
            holder: 'PT MIDTRANS'
        },
        'bri': {
            name: 'BRI',
            vaName: 'BRI Virtual Account',
            manualAccount: '111-222-3333',
            holder: 'PT MIDTRANS'
        }
    };
    
    let currentMethod = 'virtual-account';
    let currentVABank = 'bca';
    let currentManualBank = 'bca';
    
    // Pilih metode pembayaran
    function selectMethod(method) {
        console.log('Memilih metode:', method);
        currentMethod = method;
        
        // Update tampilan metode
        document.querySelectorAll('.payment-method').forEach(el => {
            el.classList.remove('active');
        });
        event.currentTarget.classList.add('active');
        
        // Sembunyikan semua form
        document.querySelectorAll('.payment-form').forEach(el => {
            el.classList.remove('active');
        });
        
        // Tampilkan form yang dipilih
        document.getElementById(method + 'Form').classList.add('active');
        
        // Reset pilihan bank
        if (method === 'virtual-account') {
            selectVABank('bca');
        } else if (method === 'bank-transfer') {
            selectManualBank('bca');
        }
    }
    
    // Pilih bank untuk Virtual Account
    function selectVABank(bankCode) {
        console.log('Memilih VA bank:', bankCode);
        currentVABank = bankCode;
        
        // Update tampilan bank
        document.querySelectorAll('#virtualAccountForm .bank-option').forEach(el => {
            el.classList.remove('active');
        });
        event.currentTarget.classList.add('active');
        
        // Update informasi VA
        const bank = midtransBanks[bankCode];
        if (bank) {
            document.getElementById('vaBankName').textContent = bank.vaName;
            document.getElementById('currentBank').textContent = bank.name;
            
            // Generate VA number berdasarkan order ID dan bank
            const orderId = '<?= $order_id ?>';
            const vaPrefix = {
                'bca': '8123',
                'bni': '9923',
                'mandiri': '8923',
                'bri': '8823'
            };
            const prefix = vaPrefix[bankCode] || '8123';
            const vaNumber = prefix + orderId.replace(/[^0-9]/g, '').substring(0, 12);
            
            // Format dengan spasi
            const formattedVA = vaNumber.replace(/(.{4})/g, '$1 ').trim();
            document.getElementById('vaNumber').textContent = formattedVA;
        }
    }
    
    // Pilih bank untuk transfer manual
    function selectManualBank(bankCode) {
        console.log('Memilih manual bank:', bankCode);
        currentManualBank = bankCode;
        
        // Update tampilan bank
        document.querySelectorAll('#bankTransferForm .bank-option').forEach(el => {
            el.classList.remove('active');
        });
        event.currentTarget.classList.add('active');
        
        // Update informasi rekening manual
        const bank = midtransBanks[bankCode];
        if (bank) {
            document.getElementById('manualBankName').textContent = bank.name;
            document.getElementById('manualAccountNumber').textContent = bank.manualAccount;
            document.getElementById('manualAccountName').textContent = bank.holder;
        }
    }
    
    // Copy VA number
    function copyVANumber() {
        const vaNumber = document.getElementById('vaNumber').textContent.replace(/\s/g, '');
        navigator.clipboard.writeText(vaNumber).then(() => {
            alert('✅ Nomor VA berhasil disalin!');
        }).catch(err => {
            console.error('Gagal menyalin:', err);
            alert('❌ Gagal menyalin ke clipboard');
        });
    }
    
    // Copy rekening manual
    function copyManualAccount() {
        const accountNumber = document.getElementById('manualAccountNumber').textContent.replace(/-/g, '');
        navigator.clipboard.writeText(accountNumber).then(() => {
            alert('✅ Nomor rekening Midtrans berhasil disalin!');
        }).catch(err => {
            console.error('Gagal menyalin:', err);
            alert('❌ Gagal menyalin ke clipboard');
        });
    }
    
    // Proses pembayaran selesai
    function completePayment() {
        // Tampilkan loading
        document.getElementById('loading').classList.add('active');
        
        // Sembunyikan tombol
        document.querySelectorAll('.btn-pay, .btn-simulate').forEach(btn => {
            btn.style.display = 'none';
        });
        
        // Simulasi proses
        setTimeout(() => {
            // Sembunyikan loading
            document.getElementById('loading').classList.remove('active');
            
            // Tampilkan status sukses
            document.getElementById('statusSuccess').style.display = 'block';
            
            // Simpan ke database
            savePurchase();
        }, 1500);
    }
    
    // Simpan pembelian ke database
    function savePurchase() {
        const data = {
            product_id: '<?= $product_id ?>',
            order_id: '<?= $order_id ?>',
            price: '<?= $price ?>',
            seller_id: '<?= $product["user_id"] ?? 0 ?>',
            payment_method: currentMethod,
            bank: currentMethod === 'virtual-account' ? currentVABank : 
                  currentMethod === 'bank-transfer' ? currentManualBank : currentMethod
        };
        
        // Kirim data ke server
        fetch('save_purchase.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams(data)
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                // Redirect ke halaman sukses
                setTimeout(() => {
                    window.location.href = 'payment_success.php?order_id=<?= $order_id ?>&product=<?= urlencode($product_name) ?>&price=<?= $price ?>&seller=<?= urlencode($seller) ?>&product_id=<?= $product_id ?>';
                }, 1500);
            } else {
                alert('❌ Gagal menyimpan pembelian: ' + result.message);
                document.getElementById('loading').classList.remove('active');
                document.querySelectorAll('.btn-pay, .btn-simulate').forEach(btn => {
                    btn.style.display = 'block';
                });
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('❌ Terjadi kesalahan jaringan');
            document.getElementById('loading').classList.remove('active');
            document.querySelectorAll('.btn-pay, .btn-simulate').forEach(btn => {
                btn.style.display = 'block';
            });
        });
    }
    
    // Inisialisasi saat halaman dimuat
    window.onload = function() {
        console.log('Halaman Midtrans dimuat');
        
        // Default: Virtual Account dengan BCA
        selectVABank('bca');
        selectManualBank('bca');
    };
    </script>
</body>
</html>
<?php ob_end_flush(); ?>