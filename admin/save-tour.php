<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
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
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $duration_days = intval($_POST['duration_days'] ?? 0);
    $base_price_per_person = floatval($_POST['base_price_per_person'] ?? 0);
    $short_description = trim($_POST['short_description'] ?? '');
    $full_description = trim($_POST['full_description'] ?? '');
    $itinerary_summary = trim($_POST['itinerary_summary'] ?? '');
    $inclusions = trim($_POST['inclusions'] ?? '');
    $exclusions = trim($_POST['exclusions'] ?? '');
    $highlights = trim($_POST['highlights'] ?? '');
    $min_travellers = intval($_POST['min_travellers'] ?? 1);
    $max_travellers = !empty($_POST['max_travellers']) ? intval($_POST['max_travellers']) : null;
    $status = $_POST['status'] ?? 'draft';
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    $image_url_1 = trim($_POST['image_url_1'] ?? '');
    $image_url_2 = trim($_POST['image_url_2'] ?? '');
    $image_url_3 = trim($_POST['image_url_3'] ?? '');
    $image_url_4 = trim($_POST['image_url_4'] ?? '');
    $image_url_5 = trim($_POST['image_url_5'] ?? '');
    
    // Generate slug from title
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title), '-'));
    
    // Validation
    if (empty($title) || $duration_days <= 0 || $base_price_per_person <= 0) {
        echo json_encode(['success' => false, 'message' => 'Please fill all required fields']);
        exit;
    }
    
    try {
        // Check if slug already exists
        $stmt = $pdo->prepare("SELECT id FROM tour_packages WHERE slug = ?");
        $stmt->execute([$slug]);
        if ($stmt->fetch()) {
            $slug .= '-' . time();
        }
        
        // Insert tour package
        $stmt = $pdo->prepare("
            INSERT INTO tour_packages 
            (title, slug, duration_days, base_price_per_person, currency, short_description, 
             full_description, itinerary_summary, inclusions, exclusions, highlights, 
             image_url_1, image_url_2, image_url_3, image_url_4, image_url_5,
             min_travellers, max_travellers, is_featured, status) 
            VALUES (?, ?, ?, ?, 'BDT', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $title, $slug, $duration_days, $base_price_per_person, $short_description,
            $full_description, $itinerary_summary, $inclusions, $exclusions, $highlights,
            $image_url_1, $image_url_2, $image_url_3, $image_url_4, $image_url_5,
            $min_travellers, $max_travellers, $is_featured, $status
        ]);
        
        header('Location: manage-tours.php?success=1');
        exit;
        
    } catch(PDOException $e) {
        header('Location: add-tour.php?error=' . urlencode($e->getMessage()));
        exit;
    }
} else {
    header('Location: add-tour.php');
    exit;
}
?>
