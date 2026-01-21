<?php 
require 'config.php'; 
if(!isLogin()) header('Location: index.php');

$user_id = $_SESSION['user_id'];
$success = $error = '';

if(isset($_POST['upload_product'])) {
    $judul = trim($_POST['judul']);
    $harga_dp = (int)$_POST['harga_dp'];
    $harga_total = (int)$_POST['harga_total'];
    $deskripsi = trim($_POST['deskripsi']);
    
    if(empty($judul) || $harga_dp <= 0 || $harga_total <= 0 || empty($deskripsi)) {
        $error = '⚠️ Semua field wajib diisi dan harga harus lebih dari 0!';
    } else {
        $product_id = time() . '_' . rand(1000,9999);
        $upload_dir = "uploads/$product_id/";
        if(!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);
        
        $stmt = $pdo->prepare("INSERT INTO products (user_id, judul, harga_dp, harga_total, deskripsi, status, created_at) VALUES (?, ?, ?, ?, ?, 'pending', NOW())");
        $stmt->execute([$user_id, $judul, $harga_dp, $harga_total, $deskripsi]);
        
        $real_product_id = $pdo->lastInsertId();
        rename("uploads/$product_id", "uploads/$real_product_id");
        
        $total_images = 0;
        foreach($_FILES['images']['name'] as $key => $name) {
            if($_FILES['images']['error'][$key] == 0) {
                $file_ext = pathinfo($name, PATHINFO_EXTENSION);
                $new_name = $real_product_id . '_' . time() . '_' . $total_images . '.' . $file_ext;
                move_uploaded_file($_FILES['images']['tmp_name'][$key], "uploads/$real_product_id/$new_name");
                
                $stmt_img = $pdo->prepare("INSERT INTO product_images (product_id, nama_file) VALUES (?, ?)");
                $stmt_img->execute([$real_product_id, $new_name]);
                $total_images++;
            }
        }
        
        if($total_images > 0) {
            $success = "✅ Produk '$judul' berhasil di-upload! Menunggu approval admin.";
        } else {
            $error = '❌ Upload minimal 1 gambar!';
            $pdo->query("DELETE FROM products WHERE id=$real_product_id");
            rmdir("uploads/$real_product_id");
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>📤 Jual Barang - Toko JB UKRI</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <!-- NAVBAR -->
    <header class="topbar">
        <div class="topbar-content">
            <div class="logo">
                <h3>📤 Jual Barang Baru</h3>
                <span style="font-size:0.9rem;opacity:0.8;">Upload produkmu untuk dijual</span>
            </div>
            <nav>
                <a href="dashboard.php" class="nav-link">🛒 Marketplace</a>
                <a href="upload.php" class="nav-link" style="background:var(--success-gradient);">📤 Jual Barang</a>
                <a href="profile_payment.php" class="nav-link">💳 Rekening Saya</a>
                <a href="my_products.php" class="nav-link">📋 Barang Saya</a>
                <a href="my_transactions.php" class="nav-link">💰 Transaksi</a>
                <a href="logout.php" class="nav-link" style="background:linear-gradient(135deg,#ef4444,#dc2626);">🚪 Logout</a>
            </nav>
        </div>
    </header>

    <div class="container">
        <div class="upload-section">
            <?php if($success): ?>
                <div style="background:linear-gradient(135deg,#10b981,#059669);color:white;padding:32px;border-radius:24px;text-align:center;margin-bottom:40px;">
                    <div style="font-size:4rem;margin-bottom:20px;">✅</div>
                    <h2><?= $success ?></h2>
                    <a href="upload.php" class="nav-link" style="background:var(--success-gradient);padding:20px 40px;font-size:1.2rem;">🚀 Upload Lagi</a>
                </div>
            <?php endif; ?>

            <?php if($error): ?>
                <div style="background:linear-gradient(135deg,#ef4444,#dc2626);color:white;padding:24px;border-radius:20px;margin-bottom:32px;">
                    <?= $error ?>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" class="upload-form">
                <div class="form-row">
                    <div>
                        <input type="text" name="judul" placeholder="📦 Judul Produk (contoh: iPhone 13 128GB Bagus)" value="<?= htmlspecialchars($_POST['judul'] ?? '') ?>" required>
                        <textarea name="deskripsi" rows="6" placeholder="📝 Deskripsi lengkap kondisi barang, kelengkapan, alasan jual, dll..." required><?= htmlspecialchars($_POST['deskripsi'] ?? '') ?></textarea>
                    </div>
                    <div>
                        <div style="display:flex;gap:16px;margin-bottom:24px;">
                            <input type="number" name="harga_dp" placeholder="💰 DP (min 10.000)" value="<?= htmlspecialchars($_POST['harga_dp'] ?? '') ?>" required min="10000">
                            <input type="number" name="harga_total" placeholder="💰 Total (min 50.000)" value="<?= htmlspecialchars($_POST['harga_total'] ?? '') ?>" required min="50000">
                        </div>
                        <div style="background:rgba(255,255,255,0.1);border:3px dashed rgba(255,255,255,0.4);border-radius:20px;padding:40px;text-align:center;cursor:pointer;">
                            <input type="file" name="images[]" multiple accept="image/*" required style="position:absolute;opacity:0;width:100%;height:100%;cursor:pointer;">
                            <div style="pointer-events:none;">
                                <div style="font-size:3rem;margin-bottom:20px;">📸</div>
                                <h3 style="font-size:1.4rem;margin-bottom:12px;">Klik untuk upload foto</h3>
                                <p style="color:rgba(255,255,255,0.7);">Max 10 foto • JPG/PNG • Min 1 foto wajib</p>
                            </div>
                        </div>
                    </div>
                </div>
                <button type="submit" name="upload_product" class="btn-upload">🚀 PUBLISH PRODUK</button>
            </form>
        </div>
    </div>
</body>
</html>
