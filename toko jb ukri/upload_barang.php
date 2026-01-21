<?php
require 'config.php';
if(!isLogin() || isAdmin()) die('Akses ditolak');

$judul = $_POST['judul'];
$deskripsi = $_POST['deskripsi'];
$harga_dp = $_POST['harga_dp'];
$harga_total = $_POST['harga_total'];

$stmt = $pdo->prepare("INSERT INTO products (user_id, judul, deskripsi, harga_dp, harga_total) VALUES (?, ?, ?, ?, ?)");
$stmt->execute([$_SESSION['user_id'], $judul, $deskripsi, $harga_dp, $harga_total]);
$product_id = $pdo->lastInsertId();

$upload_dir = "uploads/$product_id/";
if(!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);

foreach($_FILES['images']['name'] as $key => $name) {
    if($_FILES['images']['error'][$key] == 0) {
        $file_ext = pathinfo($name, PATHINFO_EXTENSION);
        $new_name = uniqid() . '.' . $file_ext;
        move_uploaded_file($_FILES['images']['tmp_name'][$key], $upload_dir . $new_name);
        $stmt = $pdo->prepare("INSERT INTO product_images (product_id, nama_file) VALUES (?, ?)");
        $stmt->execute([$product_id, $new_name]);
    }
}
header('Location: dashboard.php?success=1');
?>
