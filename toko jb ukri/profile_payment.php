<?php 
ob_start();
session_start();
require 'config.php';

// HARUS LOGIN
if(!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

// GET USER INFO dengan semua kolom rekening
try {
    $stmt = $pdo->prepare("
        SELECT id, nama, email, nomor_wa, 
               nomor_rekening, nama_bank,
               dana_number, gopay_number, ovo_number
        FROM users 
        WHERE id=? LIMIT 1
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if(!$user) {
        session_destroy();
        header('Location: index.php');
        exit;
    }
    
} catch(Exception $e) {
    // Jika error, coba query tanpa kolom baru
    try {
        $stmt = $pdo->prepare("
            SELECT id, nama, email, nomor_wa, 
                   nomor_rekening, nama_bank
            FROM users 
            WHERE id=? LIMIT 1
        ");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Tambahkan kolom yang mungkin tidak ada
        $user['dana_number'] = '';
        $user['gopay_number'] = '';
        $user['ovo_number'] = '';
        
    } catch(Exception $e2) {
        session_destroy();
        header('Location: index.php');
        exit;
    }
}

// SAVE REKENING
$success = $error = '';
if(isset($_POST['update_rekening'])) {
    $nomor_rekening = trim($_POST['nomor_rekening'] ?? '');
    $nama_bank = trim($_POST['nama_bank'] ?? '');
    $dana_number = trim($_POST['dana_number'] ?? '');
    $gopay_number = trim($_POST['gopay_number'] ?? '');
    $ovo_number = trim($_POST['ovo_number'] ?? '');
    
    try {
        // Cek apakah kolom e-wallet sudah ada
        $check_columns = $pdo->query("SHOW COLUMNS FROM users LIKE 'dana_number'")->fetch();
        
        if(!$check_columns) {
            // Tambah kolom jika belum ada
            $pdo->exec("ALTER TABLE users 
                ADD COLUMN dana_number VARCHAR(20) NULL,
                ADD COLUMN gopay_number VARCHAR(20) NULL,
                ADD COLUMN ovo_number VARCHAR(20) NULL");
        }
        
        // Update data
        $stmt = $pdo->prepare("
            UPDATE users SET 
                nomor_rekening = ?, 
                nama_bank = ?, 
                dana_number = ?, 
                gopay_number = ?, 
                ovo_number = ? 
            WHERE id = ?
        ");
        
        if($stmt->execute([$nomor_rekening, $nama_bank, $dana_number, $gopay_number, $ovo_number, $_SESSION['user_id']])) {
            $success = "✅ Rekening berhasil disimpan!";
            // Refresh data
            header("Location: profile_payment.php?success=1");
            exit;
        } else {
            $error = "❌ Gagal menyimpan data.";
        }
        
    } catch(Exception $e) {
        $error = "❌ Error: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>💳 Rekening Saya - Toko JB UKRI</title>
    <style>
        :root {
            --primary: #10b981;
            --secondary: #f59e0b;
            --danger: #ef4444;
            --success: #059669;
            --bg-light: linear-gradient(135deg, #fef3c7 0%, #fed7aa 100%);
            --card-bg: rgba(255,255,255,0.95);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; 
            background: var(--bg-light);
            min-height: 100vh; 
            color: #1f2937;
        }
        .topbar { background: white; box-shadow: 0 8px 32px rgba(16,185,129,0.15); padding: 20px 0; }
        .topbar-content { max-width: 1200px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; padding: 0 20px; }
        .logo h3 { color: var(--primary); margin: 0; font-size: 1.8rem; }
        .logo span { display: block; font-size: 0.95rem; color: #6b7280; font-weight: 500; }
        .user-info { display: flex; align-items: center; gap: 16px; }
        .user-avatar { width: 48px; height: 48px; border-radius: 50%; background: var(--primary); color: white; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 1.1rem; box-shadow: 0 4px 12px rgba(16,185,129,0.3); }
        .nav-link { color: var(--primary); text-decoration: none; padding: 12px 24px; margin: 0 4px; border-radius: 25px; transition: all 0.3s; font-weight: 600; border: 2px solid var(--primary); background: white; }
        .nav-link:hover { background: var(--primary); color: white; transform: translateY(-2px); box-shadow: 0 8px 24px rgba(16,185,129,0.3); }
        .container { max-width: 800px; margin: 0 auto; padding: 40px 20px; }
        
        .page-header { text-align: center; margin-bottom: 40px; }
        .page-title { font-size: 2.5rem; color: var(--primary); margin-bottom: 12px; display: flex; align-items: center; justify-content: center; gap: 16px; }
        
        .profile-card { background: var(--card-bg); backdrop-filter: blur(20px); border-radius: 28px; padding: 40px; margin-bottom: 40px; box-shadow: 0 16px 48px rgba(0,0,0,0.08); border: 1px solid rgba(255,255,255,0.4); }
        .profile-header { text-align: center; margin-bottom: 32px; }
        .profile-avatar { width: 120px; height: 120px; border-radius: 50%; background: var(--primary); color: white; font-size: 3rem; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; box-shadow: 0 12px 40px rgba(16,185,129,0.3); }
        .profile-name { font-size: 2rem; font-weight: 700; color: #1f2937; margin-bottom: 8px; }
        .profile-info { color: #6b7280; font-size: 1.1rem; }
        
        .payment-methods { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 24px; margin-bottom: 40px; }
        .method-card { background: white; border-radius: 20px; padding: 28px; box-shadow: 0 8px 32px rgba(0,0,0,0.08); border: 2px solid #f1f5f9; transition: all 0.3s; }
        .method-card:hover { border-color: var(--primary); transform: translateY(-4px); box-shadow: 0 16px 48px rgba(16,185,129,0.15); }
        .method-card.complete { border-color: var(--success); background: linear-gradient(135deg, #d1fae5, #a7f3d0); }
        .method-icon { font-size: 3rem; margin-bottom: 16px; }
        .method-title { font-size: 1.3rem; font-weight: 700; color: #1f2937; margin-bottom: 12px; }
        .method-number { font-size: 1.4rem; font-weight: 700; color: var(--primary); word-break: break-all; background: #f8fafc; padding: 12px 16px; border-radius: 12px; margin-bottom: 16px; }
        .method-empty { color: #9ca3af; font-style: italic; }
        
        .form-section { background: var(--card-bg); backdrop-filter: blur(20px); border-radius: 28px; padding: 40px; box-shadow: 0 16px 48px rgba(0,0,0,0.08); border: 1px solid rgba(255,255,255,0.4); }
        .form-group { margin-bottom: 24px; }
        .form-label { display: block; font-weight: 600; color: #374151; margin-bottom: 8px; font-size: 1rem; }
        .form-input { width: 100%; padding: 16px 20px; border: 2px solid #e5e7eb; border-radius: 16px; font-size: 1.1rem; transition: all 0.3s; background: white; }
        .form-input:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 4px rgba(16,185,129,0.1); }
        .btn-save { width: 100%; padding: 20px; border: none; border-radius: 20px; font-size: 1.2rem; font-weight: 700; cursor: pointer; transition: all 0.3s; background: linear-gradient(135deg, var(--primary), #059669); color: white; }
        .btn-save:hover { transform: translateY(-2px); box-shadow: 0 12px 32px rgba(16,185,129,0.4); }
        
        .alert { padding: 24px; border-radius: 20px; margin-bottom: 32px; text-align: center; font-weight: 600; font-size: 1.1rem; }
        .alert-success { background: linear-gradient(135deg, #d1fae5, #a7f3d0); color: var(--success); border: 2px solid #a7f3d0; }
        .alert-danger { background: linear-gradient(135deg, #fee2e2, #fecaca); color: var(--danger); border: 2px solid #fecaca; }
        
        @media (max-width: 768px) { .payment-methods { grid-template-columns: 1fr; } .container { padding: 20px 16px; } }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="topbar-content">
            <div class="logo">
                <h3>💳 Rekening Saya</h3>
                <span>Atur metode pembayaran untuk pembeli</span>
            </div>
            <div class="user-info">
                <div class="user-avatar"><?= htmlspecialchars(strtoupper(substr($user['nama'], 0, 2))) ?></div>
                <a href="dashboard.php" class="nav-link">🏠 Dashboard</a>
                <a href="marketplace.php" class="nav-link">🛒 Marketplace</a>
                <a href="logout.php" class="nav-link">🚪 Keluar</a>
            </div>
        </div>
    </header>

    <div class="container">
        <?php if($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
        <?php if($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        
        <?php if(isset($_GET['success'])): ?>
            <div class="alert alert-success">✅ Rekening berhasil disimpan!</div>
        <?php endif; ?>

        <div class="profile-card">
            <div class="profile-header">
                <div class="profile-avatar"><?= htmlspecialchars(strtoupper(substr($user['nama'], 0, 2))) ?></div>
                <div class="profile-name"><?= htmlspecialchars($user['nama']) ?></div>
                <div class="profile-info"><?= htmlspecialchars($user['email']) ?></div>
                <div class="profile-info">📱 <?= htmlspecialchars($user['nomor_wa']) ?></div>
            </div>
            
            <div class="payment-methods">
                <!-- BANK TRANSFER -->
                <div class="method-card <?= !empty($user['nomor_rekening']) ? 'complete' : '' ?>">
                    <div class="method-icon">🏦</div>
                    <div class="method-title">Rekening Bank</div>
                    <div class="method-number">
                        <?php if(!empty($user['nomor_rekening'])): ?>
                            <?= htmlspecialchars($user['nomor_rekening']) ?>
                        <?php else: ?>
                            <span class="method-empty">Belum diisi</span>
                        <?php endif; ?>
                    </div>
                    <div style="font-size: 0.9rem; color: #6b7280;">
                        <?= !empty($user['nama_bank']) ? htmlspecialchars($user['nama_bank']) : 'Bank belum diisi' ?>
                    </div>
                </div>
                
                <!-- DANA -->
                <div class="method-card <?= !empty($user['dana_number']) ? 'complete' : '' ?>">
                    <div class="method-icon">💳</div>
                    <div class="method-title">DANA</div>
                    <div class="method-number">
                        <?php if(!empty($user['dana_number'])): ?>
                            <?= htmlspecialchars($user['dana_number']) ?>
                        <?php else: ?>
                            <span class="method-empty">Belum diisi</span>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- GOPAY -->
                <div class="method-card <?= !empty($user['gopay_number']) ? 'complete' : '' ?>">
                    <div class="method-icon">💰</div>
                    <div class="method-title">GoPay</div>
                    <div class="method-number">
                        <?php if(!empty($user['gopay_number'])): ?>
                            <?= htmlspecialchars($user['gopay_number']) ?>
                        <?php else: ?>
                            <span class="method-empty">Belum diisi</span>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- OVO -->
                <div class="method-card <?= !empty($user['ovo_number']) ? 'complete' : '' ?>">
                    <div class="method-icon">📱</div>
                    <div class="method-title">OVO</div>
                    <div class="method-number">
                        <?php if(!empty($user['ovo_number'])): ?>
                            <?= htmlspecialchars($user['ovo_number']) ?>
                        <?php else: ?>
                            <span class="method-empty">Belum diisi</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="form-section">
            <h3 style="font-size: 1.5rem; font-weight: 700; color: #1f2937; margin-bottom: 24px; text-align: center;">✏️ Edit Rekening</h3>
            <form method="POST">
                <!-- BANK DETAILS -->
                <div class="form-group">
                    <label class="form-label">🏦 Nomor Rekening Bank</label>
                    <input type="text" name="nomor_rekening" class="form-input" 
                           value="<?= htmlspecialchars($user['nomor_rekening'] ?? '') ?>" 
                           placeholder="Contoh: 1234567890"
                           pattern="[0-9]{8,20}"
                           maxlength="20">
                </div>
                
                <div class="form-group">
                    <label class="form-label">🏦 Nama Bank</label>
                    <input type="text" name="nama_bank" class="form-input" 
                           value="<?= htmlspecialchars($user['nama_bank'] ?? '') ?>" 
                           placeholder="Contoh: BCA, BNI, Mandiri, BRI"
                           maxlength="30">
                </div>
                
                <!-- E-WALLET DETAILS -->
                <div class="form-group">
                    <label class="form-label">💳 Nomor DANA</label>
                    <input type="text" name="dana_number" class="form-input" 
                           value="<?= htmlspecialchars($user['dana_number'] ?? '') ?>" 
                           placeholder="Contoh: 081234567890"
                           pattern="[0-9]{10,13}"
                           maxlength="13">
                </div>
                
                <div class="form-group">
                    <label class="form-label">💰 Nomor GoPay</label>
                    <input type="text" name="gopay_number" class="form-input" 
                           value="<?= htmlspecialchars($user['gopay_number'] ?? '') ?>" 
                           placeholder="Contoh: 081234567890"
                           pattern="[0-9]{10,13}"
                           maxlength="13">
                </div>
                
                <div class="form-group">
                    <label class="form-label">📱 Nomor OVO</label>
                    <input type="text" name="ovo_number" class="form-input" 
                           value="<?= htmlspecialchars($user['ovo_number'] ?? '') ?>" 
                           placeholder="Contoh: 081234567890"
                           pattern="[0-9]{10,13}"
                           maxlength="13">
                </div>
                
                <button type="submit" name="update_rekening" class="btn-save">💾 SIMPAN REKENING</button>
            </form>
            
            <div style="margin-top: 24px; padding: 16px; background: #f8fafc; border-radius: 12px; font-size: 0.9rem; color: #6b7280;">
                <p><strong>💡 Info:</strong></p>
                <p>1. Isi minimal <strong>Rekening Bank</strong> agar pembeli bisa transfer</p>
                <p>2. Nomor e-wallet (DANA/GoPay/OVO) opsional</p>
                <p>3. Data akan muncul di dashboard produk Anda</p>
            </div>
        </div>
    </div>

    <script>
    // Format input angka saja
    document.querySelectorAll('input[name$="number"], input[name="nomor_rekening"]').forEach(input => {
        input.addEventListener('input', function() {
            this.value = this.value.replace(/[^0-9]/g, '');
        });
    });
    
    // Auto capitalize nama bank
    document.querySelector('input[name="nama_bank"]').addEventListener('blur', function() {
        this.value = this.value.toUpperCase();
    }); 
    
    // Validasi sebelum submit
    document.querySelector('form').addEventListener('submit', function(e) {
        const nomorRekening = document.querySelector('input[name="nomor_rekening"]').value;
        const namaBank = document.querySelector('input[name="nama_bank"]').value;
        
        if(nomorRekening && !namaBank) {
            e.preventDefault();
            alert('⚠️ Silakan isi Nama Bank jika mengisi Nomor Rekening');
            document.querySelector('input[name="nama_bank"]').focus();
        }
    });
    </script>
</body>
</html>
<?php ob_end_flush(); ?>