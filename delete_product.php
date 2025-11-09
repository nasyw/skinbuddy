<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];

if (!isset($_GET['id'])) {
    header("Location: product_list.php");
    exit();
}

$product_id = (int) $_GET['id'];

// Delete product
$stmt = $mysqli->prepare("DELETE FROM products WHERE product_id = ? AND user_id = ?");
$stmt->bind_param("ii", $product_id, $user_id);
$stmt->execute();
$stmt->close();

header("Location: product_list.php");
exit();