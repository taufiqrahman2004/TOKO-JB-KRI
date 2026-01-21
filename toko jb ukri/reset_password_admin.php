<?php
session_start();
require 'config.php';


$message = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = (int)$_POST['user_id'];
    $new_password = $_POST['new_password'];
    
    // Hash password baru
    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
    
    // Update di database
    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
    if($stmt->execute([$hashed_password, $user_id])) {
        $message = "✅ Password berhasil direset!";
    } else {
        $message = "❌ Gagal reset password";
    }
}

// Ambil semua user
$users = $pdo->query("SELECT id, nama, email, role FROM users ORDER BY nama")->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Reset Password Admin</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        .container { max-width: 600px; margin: 0 auto; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; }
        input, select { width: 100%; padding: 8px; }
        button { background: #4CAF50; color: white; padding: 10px 20px; border: none; cursor: pointer; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔐 Reset Password User</h1>
        
        <?php if($message): ?>
            <div style="background: #d4edda; color: #155724; padding: 10px; margin: 10px 0;">
                <?= $message ?>
            </div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label>Pilih User:</label>
                <select name="user_id" required>
                    <option value="">-- Pilih User --</option>
                    <?php foreach($users as $user): ?>
                        <option value="<?= $user['id'] ?>">
                            <?= htmlspecialchars($user['nama']) ?> 
                            (<?= $user['email'] ?>) - <?= $user['role'] ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label>Password Baru:</label>
                <input type="password" name="new_password" required minlength="6">
            </div>
            
            <button type="submit">Reset Password</button>
        </form>
        
        <p><a href="admin.php">← Kembali ke Admin Panel</a></p>
    </div>
</body>
</html>