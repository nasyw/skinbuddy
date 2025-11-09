<?php
session_start();

// If the user is already logged in, go to dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

// Otherwise, go to login page
header("Location: login.php");
exit();
?>