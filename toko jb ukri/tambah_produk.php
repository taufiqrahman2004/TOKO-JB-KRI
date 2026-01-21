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

// HARUS LOGIN + USER (bukan admin)
if(!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id=? LIMIT 1");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if(!$user || (isset($user['is_admin']) && $user['is_admin'] == 1)) {
        header('Location: dashboard.php');
        exit;
    }
} catch(Exception $e) {
    header('Location: index.php');
    exit;
}

$success = $error = '';

// ✅ UPLOAD PRODUK (FIX Harga Jutaan) dengan validasi
if(isset($_POST['upload_produk'])) {
    // 🔒 Validasi CSRF
    if(!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        die('❌ Invalid CSRF token');
    }
    
    $judul = validate_input($_POST['judul']);
    $deskripsi = validate_input($_POST['deskripsi']);
    $harga_dp = (int)str_replace(['Rp', '.', ' ', ','], '', $_POST['harga_dp']);
    $harga_total = (int)str_replace(['Rp', '.', ' ', ','], '', $_POST['harga_total']);
    
    // 🔒 Validasi input
    if(empty($judul) || strlen($judul) > 100) {
        $error = "❌ Judul wajib diisi (max 100 karakter)!";
    } elseif($harga_dp <= 0 || $harga_dp > 999999999) {
        $error = "❌ DP harus antara 1 - 999.999.999!";
    } elseif($harga_total <= 0 || $harga_total > 999999999) {
        $error = "❌ Total harga harus antara 1 - 999.999.999!";
    } elseif($_FILES['images']['name'][0] == '') {
        $error = "❌ Minimal 1 foto produk!";
    } elseif($harga_dp >= $harga_total) {
        $error = "❌ DP harus < Total Harga!";
    } elseif(!isset($_FILES['images']) || count($_FILES['images']['name']) > 5) {
        $error = "❌ Maksimal 5 gambar!";
    } else {
        try {
            // 🔒 Prepared statement untuk insert produk
            $stmt = $pdo->prepare("INSERT INTO products (user_id, judul, deskripsi, harga_dp, harga_total, status) VALUES (?, ?, ?, ?, ?, 'pending')");
            $stmt->execute([$_SESSION['user_id'], $judul, $deskripsi, $harga_dp, $harga_total]);
            $product_id = $pdo->lastInsertId();
            
            $upload_dir = "uploads/";
            if(!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true); // 🔒 Permission lebih ketat
            }
            
            $allowed_types = ['image/jpeg', 'image/jpg', 'image/png'];
            $allowed_extensions = ['jpg', 'jpeg', 'png'];
            $max_file_size = 5 * 1024 * 1024; // 5MB
            $upload_count = 0;
            
            for($i = 0; $i < count($_FILES['images']['name']); $i++) {
                // 🔒 Validasi file
                if($_FILES['images']['error'][$i] !== UPLOAD_ERR_OK) {
                    continue;
                }
                
                // 🔒 Validasi tipe file
                $file_type = $_FILES['images']['type'][$i];
                $file_size = $_FILES['images']['size'][$i];
                $file_name = $_FILES['images']['name'][$i];
                $file_tmp = $_FILES['images']['tmp_name'][$i];
                
                // 🔒 Validasi ekstensi file
                $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                
                if(!in_array($file_type, $allowed_types) || !in_array($file_ext, $allowed_extensions)) {
                    $error = "❌ File harus berupa JPG, JPEG, atau PNG!";
                    continue;
                }
                
                if($file_size > $max_file_size) {
                    $error = "❌ File terlalu besar (max 5MB)!";
                    continue;
                }
                
                // 🔒 Validasi apakah file benar-benar gambar
                $image_info = getimagesize($file_tmp);
                if($image_info === false) {
                    $error = "❌ File bukan gambar yang valid!";
                    continue;
                }
                
                // 🔒 Generate nama file yang aman
                $new_filename = uniqid('img_', true) . '.' . $file_ext;
                $upload_path = $upload_dir . '/' . $new_filename;
                
                // 🔒 Pindahkan file dengan validasi
                if(move_uploaded_file($file_tmp, $upload_path)) {
                    // 🔒 Set permission file
                    chmod($upload_path, 0644);
                    
                    $stmt = $pdo->prepare("INSERT INTO product_images (product_id, nama_file) VALUES (?, ?)");
                    $stmt->execute([$product_id, $new_filename]);
                    $upload_count++;
                }
            }
            
            if($upload_count > 0) {
                $success = "✅ Produk '$judul' berhasil diupload! Menunggu approve admin.";
            } else {
                $error = "❌ Gagal upload gambar!";
                // 🔒 Hapus produk jika tidak ada gambar yang berhasil diupload
                $stmt = $pdo->prepare("DELETE FROM products WHERE id=?");
                $stmt->execute([$product_id]);
                if(is_dir($upload_dir)) {
                    rmdir($upload_dir);
                }
            }
        } catch(Exception $e) {
            $error = "❌ Error: " . htmlspecialchars($e->getMessage());
        }
    }
}

// 🔒 Generate CSRF token
$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>➕ Tambah Produk - Toko JB UKRI</title>
    <style>
    :root {
        --primary: #10b981;
        --secondary: #f59e0b;
        --danger: #ef4444;
        --success: #059669;
        --bg-light: linear-gradient(135deg, #fef3c7 0%, #fed7aa 100%);
        --card-bg: rgba(255,255,255,0.95);
        --shadow: 0 16px 48px rgba(0,0,0,0.08);
    }
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { 
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; 
        background: var(--bg-light);
        min-height: 100vh; 
        color: #1f2937;
    }
    .topbar { 
        background: white; 
        box-shadow: var(--shadow); 
        padding: 20px 0; 
        position: sticky; 
        top: 0; 
        z-index: 1000; 
    }
    .topbar-content { 
        max-width: 1000px; 
        margin: 0 auto; 
        display: flex; 
        justify-content: space-between; 
        align-items: center; 
        padding: 0 24px; 
    }
    .logo h3 { 
        color: var(--primary); 
        margin: 0; 
        font-size: 1.8rem; 
        font-weight: 800;
    }
    .logo span { 
        display: block; 
        font-size: 0.95rem; 
        color: #6b7280; 
        font-weight: 500; 
    }
    .user-avatar { 
        width: 48px; 
        height: 48px; 
        border-radius: 50%; 
        background: var(--primary); 
        color: white; 
        display: flex; 
        align-items: center; 
        justify-content: center; 
        font-weight: 700; 
        font-size: 1.1rem; 
        box-shadow: 0 4px 12px rgba(16,185,129,0.3);
    }
    .nav-link { 
        color: var(--primary); 
        text-decoration: none; 
        padding: 12px 24px; 
        border-radius: 25px; 
        font-weight: 600; 
        border: 2px solid var(--primary); 
        background: white; 
        transition: all 0.3s; 
        margin-left: 12px;
    }
    .nav-link:hover { 
        background: var(--primary); 
        color: white; 
        transform: translateY(-2px); 
        box-shadow: 0 8px 24px rgba(16,185,129,0.3);
    }

    .container { 
        max-width: 1000px; 
        margin: 0 auto; 
        padding: 40px 24px; 
    }
    .page-title { 
        font-size: 2.8rem; 
        color: var(--primary); 
        text-align: center; 
        margin-bottom: 48px; 
        font-weight: 800;
        display: flex; 
        align-items: center; 
        justify-content: center; 
        gap: 16px; 
    }

    .form-section { 
        background: var(--card-bg); 
        backdrop-filter: blur(20px); 
        border-radius: 28px; 
        padding: 48px; 
        box-shadow: var(--shadow); 
        border: 1px solid rgba(255,255,255,0.4);
    }
    .form-group { margin-bottom: 32px; }
    .form-label { 
        display: block; 
        font-weight: 600; 
        color: #374151; 
        margin-bottom: 12px; 
        font-size: 1.1rem; 
    }
    .form-input, .form-textarea, .form-price { 
        width: 100%; 
        padding: 20px 24px; 
        border: 2px solid #e5e7eb; 
        border-radius: 20px; 
        font-size: 1.1rem; 
        transition: all 0.3s; 
        background: white; 
        font-family: inherit;
    }
    .form-input:focus, .form-textarea:focus, .form-price:focus { 
        outline: none; 
        border-color: var(--primary); 
        box-shadow: 0 0 0 4px rgba(16,185,129,0.1); 
        transform: translateY(-2px);
    }
    .form-textarea { min-height: 140px; resize: vertical; }

    .price-row { 
        display: grid; 
        grid-template-columns: 1fr 1fr; 
        gap: 24px; 
    }
    .form-price { 
        font-family: 'Courier New', monospace; 
        font-weight: 700; 
        font-size: 1.2rem;
        letter-spacing: 1px;
    }
    .price-label { 
        font-size: 0.95rem; 
        color: #6b7280; 
        margin-bottom: 8px; 
        font-weight: 500;
    }

    /* PREMIUM IMAGE UPLOAD */
    .image-upload { 
        border: 3px dashed #d1d5db; 
        border-radius: 24px; 
        padding: 56px 32px; 
        text-align: center; 
        background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%); 
        transition: all 0.4s cubic-bezier(0.25,0.1,0.25,1); 
        cursor: pointer; 
        position: relative;
        overflow: hidden;
    }
    .image-upload::before {
        content: ''; 
        position: absolute; 
        top: 0; left: -100%; 
        width: 100%; height: 100%; 
        background: linear-gradient(90deg, transparent, rgba(16,185,129,0.1), transparent); 
        animation: shimmer 3s infinite;
    }
    @keyframes shimmer {
        0% { left: -100%; }
        100% { left: 100%; }
    }
    .image-upload:hover { 
        border-color: var(--primary); 
        background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%); 
        transform: translateY(-6px) scale(1.02);
        box-shadow: 0 24px 60px rgba(16,185,129,0.25);
    }
    .image-upload.dragover { 
        border: 4px solid var(--primary); 
        background: linear-gradient(135deg, #dcfce7 0%, #a7f3d0 100%); 
        transform: scale(1.03);
        box-shadow: 0 32px 80px rgba(16,185,129,0.35);
    }
    .upload-icon { 
        font-size: 5rem; 
        background: linear-gradient(135deg, var(--primary), #059669); 
        -webkit-background-clip: text; 
        -webkit-text-fill-color: transparent; 
        margin-bottom: 24px; 
        filter: drop-shadow(0 8px 16px rgba(16,185,129,0.4));
        transition: all 0.4s;
    }
    .image-upload:hover .upload-icon { 
        transform: scale(1.1) rotate(8deg); 
    }
    .upload-text { 
        font-size: 1.6rem; 
        color: #1f2937; 
        font-weight: 700; 
        margin-bottom: 12px; 
    }
    .upload-info { 
        font-size: 1rem; 
        color: #6b7280; 
        background: rgba(255,255,255,0.9); 
        padding: 16px 28px; 
        border-radius: 20px; 
        display: inline-block;
        box-shadow: 0 4px 20px rgba(0,0,0,0.1);
    }

    #imagePreview { 
        display: grid; 
        grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); 
        gap: 24px; 
        margin-top: 32px; 
        padding: 24px 0;
    }
    .preview-container {
        position: relative; 
        aspect-ratio: 1; 
        border-radius: 20px; 
        overflow: hidden; 
        background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
        box-shadow: 0 12px 40px rgba(0,0,0,0.12);
        transition: all 0.4s cubic-bezier(0.25,0.1,0.25,1);
        border: 3px solid transparent;
    }
    .preview-container:hover {
        transform: translateY(-12px) scale(1.08);
        box-shadow: 0 32px 80px rgba(16,185,129,0.3);
        border-color: var(--primary);
    }
    .preview-img { 
        width: 100%; 
        height: 100%; 
        object-fit: cover; 
        border-radius: 16px;
        transition: all 0.4s cubic-bezier(0.25,0.1,0.25,1);
    }
    .preview-container:hover .preview-img { transform: scale(1.12); }
    .preview-remove {
        position: absolute; 
        top: 12px; right: 12px; 
        width: 36px; height: 36px; 
        border-radius: 50%; 
        background: var(--danger); 
        color: white; 
        display: flex; 
        align-items: center; 
        justify-content: center; 
        font-size: 1.3rem; 
        font-weight: 800; 
        cursor: pointer; 
        opacity: 0; 
        transition: all 0.3s;
        border: 3px solid rgba(255,255,255,0.9);
        box-shadow: 0 6px 20px rgba(239,68,68,0.4);
    }
    .preview-container:hover .preview-remove { opacity: 1; }
    .preview-remove:hover { 
        background: #dc2626; 
        transform: scale(1.15);
    }

    .btn-upload { 
        width: 100%; 
        padding: 28px; 
        border: none; 
        border-radius: 28px; 
        font-size: 1.4rem; 
        font-weight: 800; 
        cursor: pointer; 
        transition: all 0.4s cubic-bezier(0.25,0.1,0.25,1); 
        background: linear-gradient(135deg, var(--primary), #059669); 
        color: white; 
        text-shadow: 0 2px 8px rgba(0,0,0,0.2);
        box-shadow: 0 16px 48px rgba(16,185,129,0.3);
        position: relative;
        overflow: hidden;
        margin-top: 24px;
    }
    .btn-upload::before {
        content: ''; 
        position: absolute; 
        top: 0; left: -100%; 
        width: 100%; height: 100%; 
        background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent); 
        transition: left 0.6s;
    }
    .btn-upload:hover::before { left: 100%; }
    .btn-upload:hover { 
        transform: translateY(-6px) scale(1.02); 
        box-shadow: 0 28px 64px rgba(16,185,129,0.4); 
    }

    .alert { 
        padding: 28px; 
        border-radius: 24px; 
        margin-bottom: 40px; 
        text-align: center; 
        font-weight: 700; 
        font-size: 1.2rem; 
    }
    .alert-success { 
        background: linear-gradient(135deg, #d1fae5, #a7f3d0); 
        color: var(--success); 
        border: 2px solid #a7f3d0; 
        box-shadow: 0 12px 40px rgba(5,150,105,0.2);
    }
    .alert-danger { 
        background: linear-gradient(135deg, #fee2e2, #fecaca); 
        color: var(--danger); 
        border: 2px solid #fecaca; 
        box-shadow: 0 12px 40px rgba(239,68,68,0.2);
    }

    @media (max-width: 768px) { 
        .price-row { grid-template-columns: 1fr; gap: 16px; }
        .container { padding: 24px 16px; }
        #imagePreview { 
            grid-template-columns: repeat(auto-fill, minmax(130px, 1fr)); 
            gap: 16px; 
        }
        .image-upload { padding: 40px 24px; }
        .form-section { padding: 32px 24px; }
        .page-title { font-size: 2.2rem; flex-direction: column; gap: 12px; }
    }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="topbar-content">
            <div class="logo">
                <h3>➕ Tambah Produk</h3>
                <span>Upload barang jualan Anda</span>
            </div>
            <div style="display: flex; align-items: center; gap: 16px;">
                <div class="user-avatar"><?= e(strtoupper(substr($user['nama'], 0, 2))) ?></div>
                <a href="dashboard.php" class="nav-link">🏠 Dashboard</a>
                <a href="marketplace.php" class="nav-link">🛒 Marketplace</a>
            </div>
        </div>
    </header>

    <div class="container">
        <?php if($success): ?>
            <div class="alert alert-success"><?= e($success) ?></div>
        <?php endif; ?>
        <?php if($error): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" id="uploadForm">
            <input type="hidden" name="csrf_token" value="<?= e($csrf_token) ?>">
            
            <div class="form-section">
                <div class="form-group">
                    <label class="form-label">📦 Judul Produk <span style="color: var(--danger);">*</span></label>
                    <input type="text" name="judul" class="form-input" required 
                           placeholder="Contoh: Baju Kaos Oversize Cotton Combed 30s" 
                           maxlength="100" 
                           pattern=".{3,100}" 
                           title="Judul harus 3-100 karakter"
                           value="<?= e($_POST['judul'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">📝 Deskripsi</label>
                    <textarea name="deskripsi" class="form-textarea" 
                              placeholder="Detail produk, ukuran, warna, kondisi, dll..."
                              maxlength="1000"><?= e($_POST['deskripsi'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">💰 Harga</label>
                    <div class="price-row">
                        <div>
                            <div class="price-label">DP (minimal 50%)</div>
                            <input type="text" name="harga_dp" class="form-price" required 
                                   placeholder="Rp 50.000" oninput="formatRupiah(this)"
                                   value="<?= e($_POST['harga_dp'] ?? '') ?>">
                        </div>
                        <div>
                            <div class="price-label">Total Harga</div>
                            <input type="text" name="harga_total" class="form-price" required 
                                   placeholder="Rp 100.000" oninput="formatRupiah(this)"
                                   value="<?= e($_POST['harga_total'] ?? '') ?>">
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">🖼️ Foto Produk (1-5 gambar) <span style="color: var(--danger);">*</span></label>
                    <label for="images" class="image-upload" id="dropZone">
                        <div class="upload-icon">📸</div>
                        <div class="upload-text">Klik atau drag gambar ke sini</div>
                        <div class="upload-info">Max 5 gambar (JPG/PNG, max 5MB per gambar)</div>
                        <input type="file" id="images" name="images[]" multiple 
                               accept="image/jpeg,image/jpg,image/png" 
                               required style="display: none;">
                    </label>
                    <div id="imagePreview"></div>
                </div>

                <button type="submit" name="upload_produk" class="btn-upload">🚀 UPLOAD PRODUK</button>
            </div>
        </form>
    </div>

    <script>
    // ✅ PERFECT FORMAT RUPIAH (Jutaan OK!) dengan validasi
    function formatRupiah(input) {
        let value = input.value.replace(/[^0-9]/g, '');
        if(value) {
            const numValue = parseInt(value);
            if(numValue > 999999999) {
                input.value = 'Rp 999.999.999';
            } else {
                input.value = 'Rp ' + numValue.toLocaleString('id-ID');
            }
        }
    }

    // Premium Image Upload dengan validasi
    document.addEventListener('DOMContentLoaded', function() {
        const dropZone = document.getElementById('dropZone');
        const fileInput = document.getElementById('images');
        const preview = document.getElementById('imagePreview');

        fileInput.addEventListener('change', handleFiles);
        dropZone.addEventListener('click', () => fileInput.click());
        
        dropZone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropZone.classList.add('dragover');
        });
        dropZone.addEventListener('dragleave', () => dropZone.classList.remove('dragover'));
        dropZone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropZone.classList.remove('dragover');
            const files = Array.from(e.dataTransfer.files);
            const dataTransfer = new DataTransfer();
            
            files.forEach(file => {
                // 🔒 Validasi file sebelum ditambahkan
                if(file.type.startsWith('image/') && file.size < 5*1024*1024) {
                    dataTransfer.items.add(file);
                }
            });
            
            if(dataTransfer.files.length > 5) {
                alert('❌ Maksimal 5 gambar!');
                return;
            }
            fileInput.files = dataTransfer.files;
            handleFiles({target: fileInput});
        });

        function handleFiles(event) {
            const files = Array.from(event.target.files);
            if(files.length > 5) {
                alert('❌ Maksimal 5 gambar!');
                fileInput.value = '';
                return;
            }
            
            preview.innerHTML = '';
            files.forEach((file) => {
                if(file.type.startsWith('image/') && file.size < 5*1024*1024) {
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        const container = document.createElement('div');
                        container.className = 'preview-container';
                        // 🔒 Sanitasi output
                        const safeSrc = e.target.result.replace(/[<>]/g, '');
                        container.innerHTML = `
                            <img src="${safeSrc}" class="preview-img" alt="Preview">
                            <div class="preview-remove" onclick="this.parentElement.style.opacity='0'; setTimeout(() => this.parentElement.remove(), 300);">×</div>
                        `;
                        preview.appendChild(container);
                    };
                    reader.readAsDataURL(file);
                } else {
                    alert('❌ File harus gambar dan max 5MB!');
                }
            });
        }

        // Form validation dengan sanitasi
        document.getElementById('uploadForm').addEventListener('submit', function(e) {
            const dp = document.querySelector('input[name="harga_dp"]').value.replace(/[^0-9]/g, '');
            const total = document.querySelector('input[name="harga_total"]').value.replace(/[^0-9]/g, '');
            const judul = document.querySelector('input[name="judul"]').value.trim();
            
            if(!judul || judul.length < 3) {
                e.preventDefault();
                alert('❌ Judul minimal 3 karakter!');
                return false;
            }
            
            if(!dp || !total || parseInt(dp) >= parseInt(total)) {
                e.preventDefault();
                alert('❌ DP harus lebih kecil dari Total Harga!');
                return false;
            }
            
            if(preview.children.length === 0) {
                e.preventDefault();
                alert('❌ Minimal 1 foto produk!');
                return false;
            }
            
            // 🔒 Validasi file size client-side
            const files = fileInput.files;
            for(let i = 0; i < files.length; i++) {
                if(files[i].size > 5*1024*1024) {
                    e.preventDefault();
                    alert(`❌ File ${files[i].name} terlalu besar (max 5MB)!`);
                    return false;
                }
            }
        });

        // Smooth loading
        document.body.style.opacity = '0';
        setTimeout(() => {
            document.body.style.transition = 'opacity 0.5s';
            document.body.style.opacity = '1';
        }, 100);
    });
    </script>
</body>
</html>
<?php ob_end_flush(); ?>