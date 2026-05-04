<?php
session_start();
require_once 'config/Database.php';

// Clear session from database
if(isset($_SESSION['user_name'])) {
    $db = new Database();
    $conn = $db->getConnection();
    $stmt = $conn->prepare("DELETE FROM user_sessions WHERE session_id = ?");
    $stmt->execute([session_id()]);
}

// Destroy session
session_destroy();

// Redirect to login
header("Location: index.php");
exit;
?>