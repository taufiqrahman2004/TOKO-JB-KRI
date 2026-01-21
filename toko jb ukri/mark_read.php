<?php
require 'config.php';
if(!isAdmin()) die('Admin only');
$id = $_GET['id'];
$pdo->query("UPDATE notifications SET dibaca=1 WHERE id=$id");
header('Location: admin.php');
?>
