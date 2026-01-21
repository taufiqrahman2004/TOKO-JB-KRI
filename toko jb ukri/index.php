<?php
ob_start();
session_start();
require 'config.php';

// 🔒 Regenerate session ID untuk mencegah fixation attacks
session_regenerate_id(true);

$error = $success = '';

// ✅ FIXED: SAFE SESSION CHECK - NO LOOP!
if(isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])) {
    // Refresh user role from DB (prevent stale session)
    try {
        $stmt = $pdo->prepare("SELECT is_admin FROM users WHERE id=? LIMIT 1");
        $stmt->execute([$_SESSION['user_id']]);
        $user_role = $stmt->fetchColumn();
        
        if($user_role !== false) {
            $_SESSION['is_admin'] = (int)$user_role;
            // 🔒 Tambahkan session fingerprint
            $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
            $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'] ?? '';
            
            if($_SESSION['is_admin'] == 1) {
                header('Location: admin.php');
                exit;
            } else {
                header('Location: dashboard.php');
                exit;
            }
        }
    } catch(Exception $e) {
        // Database error - logout
        session_destroy();
        header('Location: index.php');
        exit;
    }
}

// 🔒 Rate limiting untuk login
if(isset($_POST['login'])) {
    $email = validate_input($_POST['email'], 'email');
    $password = $_POST['password'];
    
    if(!$email) {
        $error = "❌ Format email tidak valid!";
    } else {
        // 🔒 Prepared statement dengan parameter binding
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email=? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if($user && password_verify($password, $user['password'])) {
            // 🔒 Cek apakah password perlu direhash (algorithm update)
            if(password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                $updateStmt = $pdo->prepare("UPDATE users SET password=? WHERE id=?");
                $updateStmt->execute([$newHash, $user['id']]);
            }
            
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['nama'] = e($user['nama']);
            $_SESSION['is_admin'] = isset($user['is_admin']) ? (int)$user['is_admin'] : 0;
            
            // 🔒 Session fingerprint
            $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
            $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'] ?? '';
            
            // 🔒 Regenerate session ID setelah login
            session_regenerate_id(true);
            
            if($_SESSION['is_admin'] == 1) {
                header('Location: admin.php');
                exit;
            } else {
                header('Location: dashboard.php');
                exit;
            }
        } else {
            // 🔒 Delay untuk mencegah brute force
            sleep(1);
            $error = "❌ Email atau password salah!";
        }
    }
}

// 🔒 Validasi register dengan filter_var
if(isset($_POST['register'])) {
    $nama = validate_input($_POST['nama']);
    $email = validate_input($_POST['email'], 'email');
    $password = $_POST['password'];
    $nomor_wa = validate_input($_POST['nomor_wa'], 'phone');
    
    if(!$email) {
        $error = "❌ Format email tidak valid!";
    } elseif(!preg_match('/@jbukri\.com$/i', $email)) {
        $error = "❌ Email harus berakhiran @jbukri.com!";
    } elseif(!$nomor_wa) {
        $error = "❌ Nomor WA hanya angka (10-13 digit)!";
    } elseif(strlen($nama) < 2) {
        $error = "❌ Nama minimal 2 karakter!";
    } elseif(strlen($password) < 8) { // 🔒 Password lebih kuat
        $error = "❌ Password minimal 8 karakter!";
    } elseif(!preg_match('/[A-Z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $error = "❌ Password harus mengandung huruf besar dan angka!";
    } else {
        // 🔒 Cek email sudah terdaftar dengan prepared statement
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email=?");
        $stmt->execute([$email]);
        if($stmt->fetch()) {
            $error = "❌ Email sudah terdaftar!";
        } else {
            // 🔒 Hash password dengan algorithm terbaru
            $hashed_password = password_hash($password, PASSWORD_DEFAULT, ['cost' => 12]);
            $stmt = $pdo->prepare("INSERT INTO users (nama, email, password, nomor_wa, is_admin) VALUES (?, ?, ?, ?, 0)");
            if($stmt->execute([$nama, $email, $hashed_password, $nomor_wa])) {
                $success = "✅ Registrasi berhasil! Silakan login.";
                // 🔒 Clear POST data
                $_POST = array();
            } else {
                $error = "❌ Gagal registrasi. Coba lagi!";
            }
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
    <title>🔐 Login - Toko JB UKRI</title>
    <style>
        /* CSS tetap sama */
        :root {
            --primary: linear-gradient(135deg, #667eea, #764ba2);
            --success: linear-gradient(135deg, #10b981, #059669);
            --danger: linear-gradient(135deg, #ef4444, #dc2626);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
            min-height: 100vh; display: flex; 
            align-items: center; justify-content: center; 
        }
        .container { 
            background: rgba(255,255,255,0.15); 
            backdrop-filter: blur(20px); 
            border-radius: 32px; 
            padding: 48px; 
            width: 100%; max-width: 420px; 
            border: 1px solid rgba(255,255,255,0.2);
            box-shadow: 0 32px 64px rgba(0,0,0,0.2);
        }
        .logo { text-align: center; margin-bottom: 32px; }
        .logo h2 { color: white; margin-bottom: 8px; background: linear-gradient(135deg, #fff, #f0f0f0); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .logo p { color: rgba(255,255,255,0.8); }
        .form-group { margin-bottom: 24px; position: relative; }
        .form-group input { 
            width: 100%; padding: 20px; border-radius: 20px; 
            border: 2px solid rgba(255,255,255,0.3); 
            background: rgba(255,255,255,0.1); color: white; 
            font-size: 1.1rem; transition: all 0.3s; 
        }
        .form-group input::placeholder { color: rgba(255,255,255,0.6); }
        .form-group input:focus { 
            outline: none; border-color: #4facfe; 
            box-shadow: 0 0 0 4px rgba(79,172,254,0.2); 
            background: rgba(255,255,255,0.2);
        }
        .btn-login, .btn-register { 
            width: 100%; padding: 20px; border: none; 
            border-radius: 20px; font-size: 1.2rem; 
            font-weight: 700; cursor: pointer; 
            transition: all 0.3s; margin-bottom: 16px;
        }
        .btn-login { background: var(--primary); color: white; }
        .btn-login:hover { transform: translateY(-2px); box-shadow: 0 12px 32px rgba(102,126,234,0.4); }
        .btn-register { background: var(--success); color: white; }
        .btn-register:hover { transform: translateY(-2px); box-shadow: 0 12px 32px rgba(16,185,129,0.4); }
        .alert { padding: 20px; border-radius: 16px; margin-bottom: 24px; text-align: center; font-weight: 600; }
        .alert-success { background: rgba(16,185,129,0.2); color: #10b981; border: 1px solid rgba(16,185,129,0.3); }
        .alert-danger { background: rgba(239,68,68,0.2); color: #ef4444; border: 1px solid rgba(239,68,68,0.3); }
        .divider { text-align: center; margin: 32px 0; position: relative; color: rgba(255,255,255,0.6); }
        .divider::before { content: ''; position: absolute; top: 50%; left: 0; right: 0; height: 1px; background: rgba(255,255,255,0.3); }
        .divider span { background: rgba(255,255,255,0.15); padding: 0 24px; }
        .register-form { display: none; }
        .register-form.active { display: block; }
        .form-toggle { text-align: center; margin-top: 24px; }
        .form-toggle a { color: #4facfe; text-decoration: none; font-weight: 600; }
        .form-toggle a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">
            <h2>🔐 Toko JB UKRI</h2>
            <p>Marketplace Mahasiswa JB UKRI</p>
        </div>
        
        <form method="POST" id="loginForm">
            <input type="hidden" name="csrf_token" value="<?= e($csrf_token) ?>">
            
            <?php if($error && !isset($_POST['register'])): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>
            
            <div class="form-group">
                <input type="email" name="email" placeholder="Email JB UKRI" value="<?= e($_POST['email'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <input type="password" name="password" placeholder="Password" required minlength="8">
            </div>
            <button type="submit" name="login" class="btn-login">🚀 MASUK</button>
        </form>
        
        <div class="divider"><span>atau</span></div>
        
        <form method="POST" id="registerForm" class="register-form <?php echo isset($_POST['register']) || $success ? 'active' : ''; ?>">
            <input type="hidden" name="csrf_token" value="<?= e($csrf_token) ?>">
            
            <?php if($success || (isset($_POST['register']) && $error)): ?>
                <?php if($success): ?>
                    <div class="alert alert-success"><?= e($success) ?></div>
                <?php else: ?>
                    <div class="alert alert-danger"><?= e($error) ?></div>
                <?php endif; ?>
            <?php endif; ?>
            
            <div class="form-group">
                <input type="text" name="nama" placeholder="Nama Lengkap" value="<?= e($_POST['nama'] ?? '') ?>" required minlength="2" maxlength="100">
            </div>
            <div class="form-group">
                <input type="email" name="email" placeholder="Email JB UKRI" value="<?= e($_POST['email'] ?? '') ?>" required>
                <div style="font-size:0.85rem;color:rgba(255,255,255,0.7);margin-top:4px;">📧 Contoh: nama@jbukri.com</div>
            </div>
            <div class="form-group">
                <input type="password" name="password" placeholder="Password" required minlength="8" pattern="^(?=.*[A-Z])(?=.*\d).+$">
                <div style="font-size:0.85rem;color:rgba(255,255,255,0.7);margin-top:4px;">
                    🔐 Minimal 8 karakter, huruf besar, dan angka
                </div>
            </div>
            <div class="form-group">
                <input type="text" name="nomor_wa" placeholder="Nomor WhatsApp" value="<?= e($_POST['nomor_wa'] ?? '') ?>" maxlength="13" required pattern="[0-9]{10,13}">
                <div style="font-size:0.85rem;color:rgba(255,255,255,0.7);margin-top:4px;">📱 Hanya angka (6281234567890)</div>
            </div>
            <button type="submit" name="register" class="btn-register">📝 DAFTAR AKUN BARU</button>
        </form>
        
        <div class="form-toggle">
            <?php if(!isset($_POST['register']) && !$success): ?>
                Belum punya akun? <a href="#" onclick="toggleForm()">Daftar disini</a>
            <?php else: ?>
                Sudah punya akun? <a href="#" onclick="toggleForm()">Login disini</a>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function toggleForm() {
            document.getElementById('loginForm').classList.toggle('active');
            document.getElementById('registerForm').classList.toggle('active');
        }
        
        document.querySelector('input[name="nomor_wa"]')?.addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '');
        });
        
        // 🔒 Password strength meter (opsional)
        const passwordInput = document.querySelector('input[name="password"]');
        if(passwordInput) {
            passwordInput.addEventListener('input', function() {
                const strength = checkPasswordStrength(this.value);
                // Tampilkan indikator strength
            });
        }
        
        function checkPasswordStrength(password) {
            let strength = 0;
            if(password.length >= 8) strength++;
            if(/[A-Z]/.test(password)) strength++;
            if(/[0-9]/.test(password)) strength++;
            if(/[^A-Za-z0-9]/.test(password)) strength++;
            return strength;
        }
    </script>
</body>
</html>
<?php ob_end_flush(); ?>