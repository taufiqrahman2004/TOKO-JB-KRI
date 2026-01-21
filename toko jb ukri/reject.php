<?php
require 'config.php';
if(!isAdmin()) die('Admin only');
$id = $_GET['id'];
$pdo->query("UPDATE products SET status='rejected', alasan_reject='Tidak sesuai' WHERE id=$id");
header('Location: admin.php');
?>
