<?php
session_start();

if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['path'])) {
    $path = $_POST['path'];
    
    // Security: Ensure path is within uploads directory
    if (strpos($path, 'uploads/tours/') !== 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid path']);
        exit;
    }
    
    $fullPath = '../' . $path;
    
    if (file_exists($fullPath)) {
        if (unlink($fullPath)) {
            echo json_encode(['success' => true, 'message' => 'Image deleted']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to delete file']);
        }
    } else {
        echo json_encode(['success' => true, 'message' => 'File not found (already deleted)']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
?>
