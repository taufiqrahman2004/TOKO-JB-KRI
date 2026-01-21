<?php
session_start();

$host = 'localhost';
$dbname = 'toko_jb_ukri';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Check if admin exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute(['admin@jbukri.com']);
    
    if($stmt->fetch()) {
        echo "✅ Admin user already exists<br>";
    } else {
        // Create admin user
        $hashed_password = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (nama, email, password, nomor_wa, is_admin) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute(['Administrator', 'admin@jbukri.com', $hashed_password, '081234567890', 1]);
        echo "✅ Admin user created successfully!<br>";
        echo "Email: admin@jbukri.com<br>";
        echo "Password: admin123<br>";
    }
    
    echo "<br><a href='index.php'>Go to Login</a>";
    
} catch(PDOException $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>