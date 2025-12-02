<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.html');
    exit;
}

if (!isset($_GET['id'])) {
    header('Location: manage-tours.php');
    exit;
}

// Load configuration
require_once __DIR__ . '/../config.local.php';

// Database configuration from config file
$host = DB_HOST;
$dbname = DB_NAME;
$username = DB_USER;
$password = DB_PASS;

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $tourId = intval($_GET['id']);
    
    // Delete the tour
    $stmt = $pdo->prepare("DELETE FROM tour_packages WHERE id = ?");
    $stmt->execute([$tourId]);
    
    header('Location: manage-tours.php?success=deleted');
    exit;
    
} catch(PDOException $e) {
    header('Location: manage-tours.php?error=' . urlencode($e->getMessage()));
    exit;
}
?>
