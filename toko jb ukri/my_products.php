<?php 
require 'config.php'; 
if(!isLogin() || isAdmin()) header('Location: dashboard.php');

$stmt = $pdo->prepare("
    SELECT * FROM products WHERE user_id=? ORDER BY created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$my_products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head><title>Produk Saya</title><link rel="stylesheet" href="css/style.css"></head>
<body>
    <nav><a href="dashboard.php">← Kembali</a> | <a href="logout.php">Logout</a></nav>
    
    <h2>Produk Saya</h2>
    <?php foreach($my_products as $p): ?>
        <div class="product-status <?= $p['status'] ?>">
            <h3><?= htmlspecialchars($p['judul']) ?></h3>
            <p>Status: <strong><?= ucfirst($p['status']) ?></strong>
            <?php if($p['status'] == 'rejected'): ?>
                <p style="color:red;">Alasan: <?= htmlspecialchars($p['alasan_reject']) ?></p>
            <?php endif; ?>
            
            <?php if($p['status'] == 'pending'): ?>
                <div>
                    <a href="edit_barang.php?id=<?= $p['id'] ?>" class="btn-edit">Edit</a>
                    <a href="delete_barang.php?id=<?= $p['id'] ?>" class="btn-delete" onclick="return confirm('Hapus?')">Hapus</a>
                </div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</body>
</html>
