<?php
session_start();
require_once '../../db.php'; 

// --- 1. AUTHENTICATION CHECK ---
// Ensure only logged-in donors can access this script
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'donor') {
    header("Location: ../login.php");
    exit();
}

// --- 2. HANDLE REQUEST ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];

    try {
        // SQL query to flip the 'is_active' status (0 becomes 1, 1 becomes 0)
        // 'NOT is_active' works perfectly in MySQL/MariaDB for boolean toggling
        $sql = "UPDATE donors SET is_active = NOT is_active WHERE user_id = ?";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$user_id]);

    } catch (PDOException $e) {
        // In a production app, you might log this error
        // For now, we just redirect so the user isn't stuck on a blank screen
    }
}

// --- 3. REDIRECT BACK ---
// Send the user back to the dashboard to see the change
header("Location: donor-dashboard.php");
exit();
?>