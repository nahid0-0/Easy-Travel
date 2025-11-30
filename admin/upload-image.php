<?php
session_start();
header('Content-Type: application/json');

// Note: Remove this check for testing, re-enable for production
// if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'admin') {
//     echo json_encode(['success' => false, 'message' => 'Unauthorized']);
//     exit;
// }

if (!isset($_FILES['image'])) {
    echo json_encode(['success' => false, 'message' => 'No file uploaded']);
    exit;
}

$file = $_FILES['image'];
$uploadDir = '../uploads/tours/';

// Validate file
$allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
$maxSize = 5 * 1024 * 1024; // 5MB

if (!in_array($file['type'], $allowedTypes)) {
    echo json_encode(['success' => false, 'message' => 'Invalid file type. Only JPG, PNG, and WebP allowed.']);
    exit;
}

if ($file['size'] > $maxSize) {
    echo json_encode(['success' => false, 'message' => 'File too large. Maximum size is 5MB.']);
    exit;
}

if ($file['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'Upload error occurred.']);
    exit;
}

// Generate unique filename
$extension = pathinfo($file['name'], PATHINFO_EXTENSION);
$filename = 'tour-' . time() . '-' . bin2hex(random_bytes(8)) . '.' . $extension;
$filepath = $uploadDir . $filename;

// Move uploaded file
if (move_uploaded_file($file['tmp_name'], $filepath)) {
    // Optionally resize/compress image here
    $relativePath = 'uploads/tours/' . $filename;
    echo json_encode([
        'success' => true, 
        'message' => 'Image uploaded successfully',
        'path' => $relativePath,
        'url' => '../' . $relativePath
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to save file.']);
}
?>
