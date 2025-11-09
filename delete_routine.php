<?php
session_start();
require_once 'config/db.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$routine_id = $_GET['id'] ?? null;

if ($routine_id) {
    // Delete linked products first
    $stmt1 = $mysqli->prepare("DELETE FROM routine_products WHERE routine_id = ?");
    $stmt1->bind_param("i", $routine_id);
    $stmt1->execute();

    // Delete routine
    $stmt2 = $mysqli->prepare("DELETE FROM routines WHERE routine_id = ? AND user_id = ?");
    $stmt2->bind_param("ii", $routine_id, $user_id);
    $stmt2->execute();
}

header("Location: routine_list.php?deleted=1");
exit();
?>