<?php 
require 'config.php'; 

// Tambahkan session_start() jika belum ada di config.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Fungsi cek login jika belum ada di config.php
if(!function_exists('isLogin')) {
    function isLogin() {
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }
}

// Redirect jika belum login
if(!isLogin()) {
    header('Location: index.php');
    exit();
}

$admin_notif = false;
if(isset($_POST['kirim_ke_admin'])) {
    $pesan = trim($_POST['pesan']);
    
    if(!empty($pesan)) {
        try {
            // Cari admin pertama
            $admin_id = $pdo->query("SELECT id FROM users WHERE role='admin' LIMIT 1")->fetchColumn();
            
            if($admin_id) {
                $stmt = $pdo->prepare("INSERT INTO notifications (user_id, pesan) VALUES (?, ?)");
                $stmt->execute([$admin_id, "Pesan dari {$_SESSION['nama']}: $pesan"]);
                $admin_notif = true;
            } else {
                $admin_notif = false;
            }
        } catch(Exception $e) {
            // Tangani error database
            error_log("Error mengirim pesan ke admin: " . $e->getMessage());
        }
    }
}

// Ambil notifikasi pribadi user
try {
    $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
    $stmt->execute([$_SESSION['user_id']]);
    $my_notifications = $stmt->fetchAll();
} catch(Exception $e) {
    $my_notifications = [];
    error_log("Error mengambil notifikasi: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>🔔 Notifikasi & Hubungi Admin</title>
    <link rel="stylesheet" href="css/style.css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            margin: 0;
            padding: 20px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: white;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
        }
        .topbar {
            background: rgba(0, 0, 0, 0.3);
            backdrop-filter: blur(10px);
            padding: 20px;
            border-radius: 20px;
            margin-bottom: 30px;
        }
        .topbar-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .nav-link {
            color: white;
            text-decoration: none;
            background: rgba(255, 255, 255, 0.2);
            padding: 10px 20px;
            border-radius: 10px;
            transition: background 0.3s;
        }
        .nav-link:hover {
            background: rgba(255, 255, 255, 0.3);
        }
        .success-message {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            padding: 24px;
            border-radius: 20px;
            margin-bottom: 32px;
            text-align: center;
            font-weight: bold;
        }
        .contact-form {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            padding: 48px;
            border-radius: 32px;
            margin-bottom: 48px;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        .notifications-container {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            padding: 40px;
            border-radius: 24px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        .notification-item {
            background: rgba(255, 255, 255, 0.1);
            padding: 24px;
            border-radius: 20px;
            border-left: 4px solid #4facfe;
            margin-bottom: 16px;
            transition: transform 0.3s;
        }
        .notification-item:hover {
            transform: translateY(-5px);
        }
        textarea {
            width: 100%;
            height: 150px;
            padding: 24px;
            border-radius: 20px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            background: rgba(255, 255, 255, 0.1);
            color: white;
            font-size: 1.1rem;
            resize: vertical;
            font-family: inherit;
        }
        textarea::placeholder {
            color: rgba(255, 255, 255, 0.6);
        }
        button[type="submit"] {
            width: 100%;
            padding: 20px;
            background: linear-gradient(135deg, #25d366, #128c7e);
            border: none;
            border-radius: 24px;
            color: white;
            font-size: 1.2rem;
            font-weight: 700;
            margin-top: 24px;
            cursor: pointer;
            transition: transform 0.3s;
        }
        button[type="submit"]:hover {
            transform: scale(1.02);
        }
        .empty-notifications {
            text-align: center;
            padding: 60px;
            color: rgba(255, 255, 255, 0.5);
        }
        .empty-notifications .icon {
            font-size: 6rem;
            margin-bottom: 24px;
        }
        h1, h2, h3 {
            margin: 0;
        }
        @media (max-width: 768px) {
            .contact-form, .notifications-container {
                padding: 20px;
            }
            .topbar-content {
                flex-direction: column;
                gap: 15px;
            }
        }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="topbar-content">
            <h3>🔔 Notifikasi & Chat Admin</h3>
            <a href="dashboard.php" class="nav-link">← Kembali ke Marketplace</a>
        </div>
    </header>

    <div class="container">
        <?php if($admin_notif): ?>
            <div class="success-message">
                ✅ Pesan berhasil dikirim ke admin!
            </div>
        <?php endif; ?>

        <!-- FORM HUBUNGI ADMIN -->
        <div class="contact-form">
            <h2 style="text-align:center;font-size:2.2rem;margin-bottom:24px;">📞 Hubungi Admin</h2>
            <form method="POST">
                <textarea name="pesan" placeholder="Tulis pertanyaan/keluhan Anda...&#10;Contoh: 'Kapan barang saya di-approve?'&#10;Contoh: 'Saya ingin melaporkan masalah dengan pembelian'&#10;Contoh: 'Bagaimana cara mengubah data profil?'" required></textarea>
                <button type="submit" name="kirim_ke_admin">
                    📤 Kirim ke Admin UKRI
                </button>
            </form>
        </div>

        <!-- NOTIFIKASI PRIBADI -->
        <div class="notifications-container">
            <h2 style="margin-bottom:32px;">📬 Notifikasi Anda (<?= count($my_notifications) ?>)</h2>
            <?php if(empty($my_notifications)): ?>
                <div class="empty-notifications">
                    <div class="icon">📭</div>
                    <p>Tidak ada notifikasi baru</p>
                </div>
            <?php else: ?>
                <div style="display:grid;gap:24px;">
                    <?php foreach($my_notifications as $notif): ?>
                        <div class="notification-item">
                            <p style="margin-bottom:12px;font-size:1.1rem;line-height:1.5;">
                                <?= htmlspecialchars($notif['pesan']) ?>
                            </p>
                            <small style="color:rgba(255,255,255,0.6);">
                                <?= date('d M Y H:i', strtotime($notif['created_at'])) ?>
                            </small>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Auto-scroll ke form jika baru saja mengirim pesan
        <?php if($admin_notif): ?>
            setTimeout(() => {
                document.querySelector('.contact-form').scrollIntoView({ 
                    behavior: 'smooth' 
                });
            }, 500);
        <?php endif; ?>

        // Validasi form
        document.querySelector('form').addEventListener('submit', function(e) {
            const textarea = this.querySelector('textarea[name="pesan"]');
            if(textarea.value.trim().length < 5) {
                e.preventDefault();
                alert('Pesan harus minimal 5 karakter!');
                textarea.focus();
            }
        });
    </script>
</body>
</html>