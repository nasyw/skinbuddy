<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || !isset($_POST['routine_id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid request']);
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$routine_id = (int) $_POST['routine_id'];
$today = date('Y-m-d');

// Check if entry exists
$stmt = $mysqli->prepare("SELECT checklist_id, is_done FROM routine_checklist WHERE user_id = ? AND routine_id = ? AND date = ?");
$stmt->bind_param("iis", $user_id, $routine_id, $today);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    // Toggle done
    $new_status = $row['is_done'] ? 0 : 1;
    $stmt_update = $mysqli->prepare("UPDATE routine_checklist SET is_done = ? WHERE checklist_id = ?");
    $stmt_update->bind_param("ii", $new_status, $row['checklist_id']);
    $stmt_update->execute();
    $stmt_update->close();
} else {
    // Insert new
    $stmt_insert = $mysqli->prepare("INSERT INTO routine_checklist (user_id, routine_id, date, is_done) VALUES (?, ?, ?, 1)");
    $stmt_insert->bind_param("iis", $user_id, $routine_id, $today);
    $stmt_insert->execute();
    $stmt_insert->close();
}

$stmt->close();

echo json_encode(['success' => true]);
?>