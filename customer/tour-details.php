<?php
/**
 * Tour Details Page
 * Displays tour package details with reviews
 * Part of MVC Architecture
 */

session_start();
if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'customer') {
    header('Location: ../login.html');
    exit;
}

// Check for flash messages
$flashMessage = null;
if (isset($_SESSION['flash_message'])) {
    $flashMessage = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);
}

// Security: Decode the tour ID (supports both encoded and plain ID for backwards compatibility)
$tourIdentifier = $_GET['tour'] ?? $_GET['id'] ?? null;

if (!$tourIdentifier) {
    header('Location: destinations.php');
    exit;
}

// URL-decode the identifier first (handles %3D etc.)
$tourIdentifier = rawurldecode($tourIdentifier);

// Helper function for URL-safe base64 decode
function base64url_decode($data) {
    return base64_decode(strtr($data, '-_', '+/') . str_repeat('=', 3 - (3 + strlen($data)) % 4));
}

// Try to decode if it's base64 encoded, otherwise use as plain ID
$tourId = null;

// First try URL-safe base64 (no = padding, uses - and _ instead of + and /)
if (preg_match('/^[a-zA-Z0-9_-]+$/', $tourIdentifier) && strlen($tourIdentifier) > 5) {
    $decoded = base64url_decode($tourIdentifier);
    if ($decoded !== false && preg_match('/^tour_(\d+)_et$/', $decoded, $matches)) {
        $tourId = intval($matches[1]);
    }
}

// Then try standard base64 (with = padding)
if ($tourId === null && preg_match('/^[a-zA-Z0-9+\/=]+$/', $tourIdentifier) && strlen($tourIdentifier) > 5) {
    $decoded = base64_decode($tourIdentifier, true);
    if ($decoded !== false && preg_match('/^tour_(\d+)_et$/', $decoded, $matches)) {
        $tourId = intval($matches[1]);
    }
}

// Fallback to plain ID (for backwards compatibility)
if ($tourId === null) {
    $tourId = intval($tourIdentifier);
}

if ($tourId <= 0) {
    header('Location: destinations.php');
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
    
    // Get tour details
    $stmt = $pdo->prepare("SELECT * FROM tour_packages WHERE id = ? AND status = 'active'");
    $stmt->execute([$tourId]);
    $tour = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$tour) {
        header('Location: destinations.php');
        exit;
    }
    
    // Helper function for URL-safe base64 encode
    function base64url_encode($data) {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
    
    // Generate encoded ID for secure URLs (URL-safe)
    $encodedTourId = base64url_encode("tour_{$tourId}_et");
    
    // Get user info
    $userId = $_SESSION['user']['id'];
    $userName = $_SESSION['user']['name'];
    
    // Get customer profile
    $stmt = $pdo->prepare("SELECT * FROM customer_profiles WHERE user_id = ?");
    $stmt->execute([$userId]);
    $customer = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get reviews with user info (top 2 for preview, all for modal)
    $stmt = $pdo->prepare(
        "SELECT r.*, u.name as user_name 
         FROM tour_reviews r 
         JOIN users u ON r.user_id = u.id 
         WHERE r.tour_package_id = ? AND r.status = 'approved' 
         ORDER BY r.created_at DESC"
    );
    $stmt->execute([$tourId]);
    $allReviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $topReviews = array_slice($allReviews, 0, 2);
    $totalReviews = count($allReviews);
    
    // Calculate average rating
    $avgRating = 0;
    if ($totalReviews > 0) {
        $totalRating = array_sum(array_column($allReviews, 'rating'));
        $avgRating = round($totalRating / $totalReviews, 1);
    }
    
    // Check if current user has already reviewed
    $stmt = $pdo->prepare("SELECT * FROM tour_reviews WHERE user_id = ? AND tour_package_id = ?");
    $stmt->execute([$userId, $tourId]);
    $userReview = $stmt->fetch(PDO::FETCH_ASSOC);
    $hasReviewed = $userReview !== false;
    
} catch(PDOException $e) {
    die("Database error");
}

// Helper function to generate encoded tour URL
function getEncodedTourUrl($id) {
    return 'tour-details.php?tour=' . base64_encode("tour_{$id}_et");
}

// Helper function to time ago
function timeAgo($datetime) {
    $now = new DateTime();
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);
    
    if ($diff->y > 0) return $diff->y . ' year' . ($diff->y > 1 ? 's' : '') . ' ago';
    if ($diff->m > 0) return $diff->m . ' month' . ($diff->m > 1 ? 's' : '') . ' ago';
    if ($diff->d > 0) return $diff->d . ' day' . ($diff->d > 1 ? 's' : '') . ' ago';
    if ($diff->h > 0) return $diff->h . ' hour' . ($diff->h > 1 ? 's' : '') . ' ago';
    if ($diff->i > 0) return $diff->i . ' minute' . ($diff->i > 1 ? 's' : '') . ' ago';
    return 'Just now';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($tour['title']); ?> - Easy Travel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="shortcut icon" href="../images/logo photo .png" type="image/x-icon">
    <style>
        :root {
            --primary-color: #df6951;
            --secondary-color: #181e4b;
            --accent-color: #667eea;
            --text-color: #5e6282;
            --bg-color: #f8f9fa;
            --card-bg: #ffffff;
            --success-color: #28a745;
            --warning-color: #ffc107;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Poppins', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--bg-color);
            color: var(--text-color);
            min-height: 100vh;
        }

        /* Header */
        header {
            background: var(--card-bg);
            box-shadow: 0 2px 20px rgba(0,0,0,0.06);
            padding: 0 5%;
            position: sticky;
            top: 0;
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 70px;
        }
        
        header img {
            height: 45px;
            width: auto;
        }
        
        .navbar ul {
            display: flex;
            align-items: center;
            list-style: none;
            gap: 5px;
            margin: 0;
            padding: 0;
        }
        
        .navbar li a {
            color: var(--text-color);
            font-weight: 500;
            font-size: 14px;
            padding: 10px 18px;
            border-radius: 8px;
            transition: all 0.2s ease;
            text-decoration: none;
        }
        
        .navbar li a:hover {
            color: var(--primary-color);
            background: rgba(223, 105, 81, 0.08);
        }

        .user-menu {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--accent-color));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            text-decoration: none;
        }

        /* Hero Section */
        .tour-hero {
            position: relative;
            height: 450px;
            overflow: hidden;
        }

        .hero-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .hero-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(to bottom, rgba(0,0,0,0.2) 0%, rgba(0,0,0,0.7) 100%);
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            padding: 40px 5%;
        }

        .hero-content {
            max-width: 1200px;
            margin: 0 auto;
            width: 100%;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: white;
            text-decoration: none;
            margin-bottom: 20px;
            font-weight: 500;
            opacity: 0.9;
            transition: opacity 0.2s;
        }

        .back-link:hover {
            opacity: 1;
        }

        .hero-title {
            font-size: 42px;
            color: white;
            margin-bottom: 15px;
            font-weight: 700;
        }

        .hero-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 25px;
            color: white;
        }

        .meta-badge {
            display: flex;
            align-items: center;
            gap: 8px;
            background: rgba(255,255,255,0.2);
            padding: 8px 16px;
            border-radius: 25px;
            backdrop-filter: blur(10px);
            font-size: 14px;
        }

        .featured-badge {
            background: var(--warning-color);
            color: #333;
        }

        /* Main Content */
        .main-container {
            max-width: 1200px;
            margin: -60px auto 40px;
            padding: 0 20px;
            position: relative;
            z-index: 10;
        }

        .content-grid {
            display: grid;
            grid-template-columns: 1fr 380px;
            gap: 30px;
        }

        /* Left Column - Details */
        .tour-details-card {
            background: var(--card-bg);
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .card-section {
            padding: 30px;
            border-bottom: 1px solid #f0f0f0;
        }

        .card-section:last-child {
            border-bottom: none;
        }

        .section-title {
            font-size: 20px;
            color: var(--secondary-color);
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-title i {
            color: var(--accent-color);
        }

        .description-text {
            color: var(--text-color);
            line-height: 1.8;
            font-size: 15px;
        }

        /* Image Gallery */
        .image-gallery {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            padding: 20px;
            background: #f8f9fa;
        }

        .gallery-thumb {
            aspect-ratio: 1;
            border-radius: 12px;
            overflow: hidden;
            cursor: pointer;
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .gallery-thumb:hover {
            transform: scale(1.05);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .gallery-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* Highlights & Inclusions */
        .highlight-list, .inclusion-list, .exclusion-list {
            list-style: none;
            display: grid;
            gap: 12px;
        }

        .highlight-list li, .inclusion-list li {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 12px 15px;
            background: #f8f9fa;
            border-radius: 10px;
            font-size: 14px;
        }

        .highlight-list li i {
            color: var(--accent-color);
            margin-top: 2px;
        }

        .inclusion-list li i {
            color: var(--success-color);
            margin-top: 2px;
        }

        .exclusion-list li {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 12px 15px;
            background: #fff5f5;
            border-radius: 10px;
            font-size: 14px;
            color: #c0392b;
        }

        .exclusion-list li i {
            color: #e74c3c;
            margin-top: 2px;
        }

        /* Reviews Section - Facebook Style */
        .reviews-section {
            padding: 30px;
        }

        .reviews-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .reviews-summary {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .avg-rating {
            font-size: 36px;
            font-weight: 700;
            color: var(--secondary-color);
        }

        .rating-details {
            display: flex;
            flex-direction: column;
        }

        .stars {
            color: var(--warning-color);
            font-size: 16px;
        }

        .review-count {
            font-size: 13px;
            color: var(--text-color);
        }

        .view-all-btn {
            background: none;
            border: none;
            color: var(--accent-color);
            font-weight: 600;
            cursor: pointer;
            font-size: 14px;
            padding: 8px 16px;
            border-radius: 8px;
            transition: background 0.2s;
        }

        .view-all-btn:hover {
            background: rgba(102, 126, 234, 0.1);
        }

        /* Review Card - Facebook Comment Style */
        .review-card {
            display: flex;
            gap: 15px;
            padding: 20px 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .review-card:last-child {
            border-bottom: none;
        }

        .reviewer-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--accent-color), var(--primary-color));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 16px;
            flex-shrink: 0;
        }

        .review-content {
            flex: 1;
        }

        .review-bubble {
            background: #f0f2f5;
            padding: 15px 18px;
            border-radius: 18px;
            border-top-left-radius: 4px;
        }

        .reviewer-name {
            font-weight: 600;
            color: var(--secondary-color);
            font-size: 14px;
            margin-bottom: 3px;
        }

        .review-rating {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 8px;
        }

        .review-rating .stars {
            font-size: 12px;
        }

        .verified-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            background: #e8f5e9;
            color: #2e7d32;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 10px;
            font-weight: 600;
        }

        .review-title {
            font-weight: 600;
            color: var(--secondary-color);
            margin-bottom: 5px;
            font-size: 14px;
        }

        .review-text {
            color: var(--text-color);
            font-size: 14px;
            line-height: 1.6;
        }

        .review-meta {
            display: flex;
            gap: 15px;
            margin-top: 8px;
            padding-left: 5px;
        }

        .review-time {
            font-size: 12px;
            color: #999;
        }

        .review-action {
            font-size: 12px;
            color: var(--text-color);
            font-weight: 600;
            cursor: pointer;
            transition: color 0.2s;
        }

        .review-action:hover {
            color: var(--accent-color);
        }

        /* Write Review Box */
        .write-review-box {
            display: flex;
            gap: 12px;
            padding-top: 20px;
            border-top: 1px solid #f0f0f0;
            margin-top: 10px;
        }

        .review-input-wrapper {
            flex: 1;
            background: #f0f2f5;
            border-radius: 20px;
            padding: 12px 18px;
            cursor: pointer;
            transition: background 0.2s;
        }

        .review-input-wrapper:hover {
            background: #e4e6e9;
        }

        .review-placeholder {
            color: #999;
            font-size: 14px;
        }

        .no-reviews {
            text-align: center;
            padding: 40px 20px;
            color: var(--text-color);
        }

        .no-reviews i {
            font-size: 48px;
            color: #ddd;
            margin-bottom: 15px;
        }

        /* Right Column - Booking Card */
        .booking-card {
            background: var(--card-bg);
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            padding: 30px;
            position: sticky;
            top: 90px;
            height: fit-content;
        }

        .price-display {
            text-align: center;
            padding-bottom: 25px;
            border-bottom: 1px solid #f0f0f0;
            margin-bottom: 25px;
        }

        .price-label {
            font-size: 14px;
            color: var(--text-color);
            margin-bottom: 5px;
        }

        .price-amount {
            font-size: 38px;
            font-weight: 700;
            color: var(--primary-color);
        }

        .price-per {
            font-size: 14px;
            color: var(--text-color);
        }

        .book-btn {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, var(--primary-color), #c85a47);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-bottom: 20px;
        }

        .book-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(223, 105, 81, 0.4);
        }

        .tour-info-grid {
            display: grid;
            gap: 15px;
        }

        .info-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .info-item:last-child {
            border-bottom: none;
        }

        .info-icon {
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--text-color);
            font-size: 14px;
        }

        .info-icon i {
            color: var(--accent-color);
            width: 20px;
        }

        .info-value {
            font-weight: 600;
            color: var(--secondary-color);
            font-size: 14px;
        }

        .share-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #f0f0f0;
        }

        .share-btn {
            flex: 1;
            padding: 12px;
            border: 2px solid #e0e0e0;
            background: white;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
            transition: all 0.2s;
            font-size: 13px;
            color: var(--text-color);
        }

        .share-btn:hover {
            border-color: var(--accent-color);
            color: var(--accent-color);
        }

        /* Review Modal */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.6);
            z-index: 2000;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .modal-overlay.active {
            display: flex;
        }

        .modal {
            background: white;
            border-radius: 20px;
            max-width: 600px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
            animation: modalSlide 0.3s ease;
        }

        @keyframes modalSlide {
            from { opacity: 0; transform: translateY(-30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .modal-header {
            padding: 25px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h2 {
            color: var(--secondary-color);
            font-size: 20px;
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 24px;
            color: var(--text-color);
            cursor: pointer;
            padding: 5px;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.2s;
        }

        .modal-close:hover {
            background: #f0f0f0;
        }

        .modal-body {
            padding: 25px;
        }

        .review-form .form-group {
            margin-bottom: 20px;
        }

        .review-form label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--secondary-color);
            font-size: 14px;
        }

        .star-rating-input {
            display: flex;
            gap: 8px;
            flex-direction: row-reverse;
            justify-content: flex-end;
        }

        .star-rating-input input {
            display: none;
        }

        .star-rating-input label {
            font-size: 32px;
            color: #ddd;
            cursor: pointer;
            transition: color 0.2s;
        }

        .star-rating-input label:hover,
        .star-rating-input label:hover ~ label,
        .star-rating-input input:checked ~ label {
            color: var(--warning-color);
        }

        .review-form input[type="text"],
        .review-form textarea {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            font-size: 14px;
            font-family: inherit;
            transition: border-color 0.3s;
        }

        .review-form input[type="text"]:focus,
        .review-form textarea:focus {
            outline: none;
            border-color: var(--accent-color);
        }

        .review-form textarea {
            min-height: 120px;
            resize: vertical;
        }

        .submit-review-btn {
            width: 100%;
            padding: 15px;
            background: var(--accent-color);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .submit-review-btn:hover {
            background: #5568d3;
        }

        .submit-review-btn:disabled {
            background: #ccc;
            cursor: not-allowed;
        }

        .already-reviewed {
            background: #f0f2f5;
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            color: var(--text-color);
        }

        .already-reviewed i {
            font-size: 32px;
            color: var(--success-color);
            margin-bottom: 10px;
        }

        /* All Reviews Modal */
        .all-reviews-modal {
            max-width: 700px;
        }

        .all-reviews-list {
            max-height: 60vh;
            overflow-y: auto;
        }

        /* Footer */
        footer {
            background: var(--secondary-color);
            color: white;
            padding: 30px 5%;
            text-align: center;
            margin-top: 60px;
        }

        footer a {
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            margin: 0 15px;
        }

        footer a:hover {
            color: white;
        }

        /* Responsive */
        @media (max-width: 968px) {
            .content-grid {
                grid-template-columns: 1fr;
            }

            .booking-card {
                position: relative;
                top: 0;
            }

            .hero-title {
                font-size: 28px;
            }

            .image-gallery {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 576px) {
            .tour-hero {
                height: 350px;
            }

            .hero-meta {
                gap: 10px;
            }

            .meta-badge {
                font-size: 12px;
                padding: 6px 12px;
            }
        }

        /* Mobile Toggle Button */
        .mobile-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 24px;
            color: var(--secondary-color);
            cursor: pointer;
            padding: 10px;
            z-index: 1001;
        }

        /* Comprehensive Mobile Responsive Styles */
        @media (max-width: 768px) {
            .mobile-toggle {
                display: block;
            }

            header {
                padding: 0 15px;
                height: 60px;
            }

            header img {
                height: 35px;
            }

            .navbar {
                position: fixed;
                top: 60px;
                left: 0;
                right: 0;
                background: var(--card-bg);
                padding: 20px;
                box-shadow: 0 4px 20px rgba(0,0,0,0.15);
                display: none;
                z-index: 999;
            }

            .navbar.active {
                display: block;
            }

            .navbar ul {
                flex-direction: column;
                gap: 0;
            }

            .navbar li {
                width: 100%;
            }

            .navbar li a {
                display: block;
                padding: 15px 20px;
                border-bottom: 1px solid #eee;
                font-size: 16px;
            }

            .navbar li:last-child a {
                border-bottom: none;
            }

            .user-menu {
                gap: 10px;
            }

            .user-avatar {
                width: 35px;
                height: 35px;
                font-size: 14px;
            }

            .tour-hero {
                height: 300px;
            }

            .hero-overlay {
                padding: 20px 15px;
            }

            .hero-title {
                font-size: 22px;
                line-height: 1.3;
            }

            .back-link {
                font-size: 13px;
                margin-bottom: 10px;
            }

            .hero-meta {
                flex-wrap: wrap;
                gap: 8px;
            }

            .meta-badge {
                font-size: 11px;
                padding: 5px 10px;
            }

            .container {
                padding: 15px;
            }

            .content-grid {
                gap: 20px;
            }

            .main-content {
                padding: 20px 15px;
            }

            .section-title {
                font-size: 18px;
            }

            .booking-card {
                padding: 20px 15px;
            }

            .price-amount {
                font-size: 28px;
            }

            .book-now-btn {
                padding: 14px 20px;
                font-size: 15px;
            }

            .action-buttons {
                flex-direction: column;
                gap: 10px;
            }

            .action-btn {
                width: 100%;
                justify-content: center;
            }

            .image-gallery {
                grid-template-columns: 1fr;
                gap: 10px;
            }

            .gallery-item {
                height: 200px;
            }

            .reviews-grid {
                grid-template-columns: 1fr;
            }

            .review-card {
                padding: 15px;
            }

            .review-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }

            .modal-content {
                width: 95%;
                margin: 10px;
                padding: 20px 15px;
                max-height: 90vh;
            }

            .star-rating {
                gap: 8px;
            }

            .star-rating label {
                font-size: 28px;
            }

            footer {
                padding: 20px 15px;
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }

            footer a {
                display: block;
                margin: 5px 0;
            }
        }

        @media (max-width: 480px) {
            .hero-title {
                font-size: 18px;
            }

            .tour-hero {
                height: 250px;
            }

            .price-amount {
                font-size: 24px;
            }

            .feature-list li {
                font-size: 13px;
                padding: 8px 0;
            }

            .modal-content {
                padding: 15px 10px;
            }

            textarea {
                font-size: 16px; /* Prevent iOS zoom */
            }

            input, select {
                font-size: 16px; /* Prevent iOS zoom */
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <a href="home.php">
            <img src="../images/logo photo .png" alt="Easy Travel">
        </a>
        <button class="mobile-toggle" onclick="toggleMobileMenu()">
            <i class="fas fa-bars"></i>
        </button>
        <nav class="navbar">
            <ul>
                <li><a href="home.php">Dashboard</a></li>
                <li><a href="destinations.php">Destinations</a></li>
                <li><a href="my-bookings.php">My Bookings</a></li>
                <li><a href="profile.php">Profile</a></li>
            </ul>
        </nav>
        <div class="user-menu">
            <a href="profile.php" class="user-avatar">
                <?php echo strtoupper(substr($userName, 0, 1)); ?>
            </a>
            <a href="logout.php" style="color: var(--text-color); text-decoration: none; font-size: 14px;">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="tour-hero">
        <img src="<?php echo htmlspecialchars($tour['image_url_1'] ?? '../images/default-tour.jpg'); ?>" 
             alt="<?php echo htmlspecialchars($tour['title']); ?>" 
             class="hero-image"
             onerror="this.src='../images/default-tour.jpg'">
        <div class="hero-overlay">
            <div class="hero-content">
                <a href="destinations.php" class="back-link">
                    <i class="fas fa-arrow-left"></i> Back to Destinations
                </a>
                <h1 class="hero-title"><?php echo htmlspecialchars($tour['title']); ?></h1>
                <div class="hero-meta">
                    <span class="meta-badge">
                        <i class="fas fa-clock"></i>
                        <?php echo $tour['duration_days']; ?> Days
                    </span>
                    <span class="meta-badge">
                        <i class="fas fa-users"></i>
                        <?php echo $tour['min_travellers']; ?>-<?php echo $tour['max_travellers'] ?? '∞'; ?> People
                    </span>
                    <span class="meta-badge">
                        <i class="fas fa-star"></i>
                        <?php echo $avgRating > 0 ? $avgRating : 'New'; ?> (<?php echo $totalReviews; ?> reviews)
                    </span>
                    <?php if ($tour['is_featured']): ?>
                    <span class="meta-badge featured-badge">
                        <i class="fas fa-award"></i> Featured
                    </span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Flash Message -->
    <?php if ($flashMessage): ?>
    <div class="flash-message flash-<?php echo $flashMessage['type']; ?>" id="flashMessage">
        <i class="fas fa-<?php echo $flashMessage['type'] === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
        <span><?php echo htmlspecialchars($flashMessage['message']); ?></span>
        <button onclick="this.parentElement.style.display='none'">&times;</button>
    </div>
    <style>
        .flash-message {
            position: fixed;
            top: 90px;
            left: 50%;
            transform: translateX(-50%);
            padding: 15px 25px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            gap: 12px;
            z-index: 9999;
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
            animation: slideDown 0.3s ease;
            max-width: 90%;
        }
        .flash-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #10b981;
        }
        .flash-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #ef4444;
        }
        .flash-message button {
            background: none;
            border: none;
            font-size: 20px;
            cursor: pointer;
            opacity: 0.7;
            margin-left: 10px;
        }
        @keyframes slideDown {
            from { transform: translateX(-50%) translateY(-20px); opacity: 0; }
            to { transform: translateX(-50%) translateY(0); opacity: 1; }
        }
    </style>
    <script>
        // Auto-hide flash message after 5 seconds
        setTimeout(() => {
            const flash = document.getElementById('flashMessage');
            if (flash) flash.style.display = 'none';
        }, 5000);
    </script>
    <?php endif; ?>

    <!-- Main Content -->
    <main class="main-container">
        <div class="content-grid">
            <!-- Left Column -->
            <div class="tour-details-card">
                <!-- Image Gallery -->
                <?php 
                $images = array_filter([
                    $tour['image_url_1'],
                    $tour['image_url_2'],
                    $tour['image_url_3'],
                    $tour['image_url_4'],
                    $tour['image_url_5']
                ]);
                if (count($images) > 1): 
                ?>
                <div class="image-gallery">
                    <?php foreach ($images as $img): ?>
                    <div class="gallery-thumb">
                        <img src="<?php echo htmlspecialchars($img); ?>" alt="Tour Image" onerror="this.parentElement.style.display='none'">
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <!-- Description -->
                <div class="card-section">
                    <h2 class="section-title"><i class="fas fa-info-circle"></i> About This Tour</h2>
                    <p class="description-text">
                        <?php echo nl2br(htmlspecialchars($tour['full_description'] ?? $tour['short_description'])); ?>
                    </p>
                </div>

                <!-- Highlights -->
                <?php if (!empty($tour['highlights'])): ?>
                <div class="card-section">
                    <h2 class="section-title"><i class="fas fa-star"></i> Tour Highlights</h2>
                    <ul class="highlight-list">
                        <?php foreach (explode("\n", $tour['highlights']) as $highlight): 
                            if (trim($highlight)): ?>
                        <li><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars(trim($highlight)); ?></li>
                        <?php endif; endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>

                <!-- Itinerary -->
                <?php if (!empty($tour['itinerary_summary'])): ?>
                <div class="card-section">
                    <h2 class="section-title"><i class="fas fa-route"></i> Itinerary</h2>
                    <p class="description-text" style="white-space: pre-line;">
                        <?php echo htmlspecialchars($tour['itinerary_summary']); ?>
                    </p>
                </div>
                <?php endif; ?>

                <!-- What's Included -->
                <?php if (!empty($tour['inclusions'])): ?>
                <div class="card-section">
                    <h2 class="section-title"><i class="fas fa-check"></i> What's Included</h2>
                    <ul class="inclusion-list">
                        <?php foreach (explode("\n", $tour['inclusions']) as $item): 
                            if (trim($item)): ?>
                        <li><i class="fas fa-check"></i> <?php echo htmlspecialchars(trim($item)); ?></li>
                        <?php endif; endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>

                <!-- What's Not Included -->
                <?php if (!empty($tour['exclusions'])): ?>
                <div class="card-section">
                    <h2 class="section-title"><i class="fas fa-times"></i> What's Not Included</h2>
                    <ul class="exclusion-list">
                        <?php foreach (explode("\n", $tour['exclusions']) as $item): 
                            if (trim($item)): ?>
                        <li><i class="fas fa-times"></i> <?php echo htmlspecialchars(trim($item)); ?></li>
                        <?php endif; endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>

                <!-- Reviews Section - Facebook Style -->
                <div class="reviews-section">
                    <div class="reviews-header">
                        <div class="reviews-summary">
                            <?php if ($avgRating > 0): ?>
                            <span class="avg-rating"><?php echo $avgRating; ?></span>
                            <div class="rating-details">
                                <div class="stars">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <?php if ($i <= $avgRating): ?>
                                            <i class="fas fa-star"></i>
                                        <?php elseif ($i - 0.5 <= $avgRating): ?>
                                            <i class="fas fa-star-half-alt"></i>
                                        <?php else: ?>
                                            <i class="far fa-star"></i>
                                        <?php endif; ?>
                                    <?php endfor; ?>
                                </div>
                                <span class="review-count"><?php echo $totalReviews; ?> review<?php echo $totalReviews !== 1 ? 's' : ''; ?></span>
                            </div>
                            <?php else: ?>
                            <div class="rating-details">
                                <span class="review-count">No reviews yet</span>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php if ($totalReviews > 2): ?>
                        <button class="view-all-btn" onclick="openAllReviewsModal()">
                            View all <?php echo $totalReviews; ?> reviews
                        </button>
                        <?php endif; ?>
                    </div>

                    <!-- Top 2 Reviews - Facebook Comment Style -->
                    <?php if (!empty($topReviews)): ?>
                        <?php foreach ($topReviews as $review): ?>
                        <div class="review-card">
                            <div class="reviewer-avatar">
                                <?php echo strtoupper(substr($review['user_name'], 0, 1)); ?>
                            </div>
                            <div class="review-content">
                                <div class="review-bubble">
                                    <div class="reviewer-name"><?php echo htmlspecialchars($review['user_name']); ?></div>
                                    <div class="review-rating">
                                        <span class="stars">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <i class="fa<?php echo $i <= $review['rating'] ? 's' : 'r'; ?> fa-star"></i>
                                            <?php endfor; ?>
                                        </span>
                                        <?php if ($review['is_verified_booking']): ?>
                                        <span class="verified-badge"><i class="fas fa-check"></i> Verified</span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($review['review_title'])): ?>
                                    <div class="review-title"><?php echo htmlspecialchars($review['review_title']); ?></div>
                                    <?php endif; ?>
                                    <div class="review-text"><?php echo htmlspecialchars($review['review_text']); ?></div>
                                </div>
                                <div class="review-meta">
                                    <span class="review-time"><?php echo timeAgo($review['created_at']); ?></span>
                                    <span class="review-action"><i class="far fa-thumbs-up"></i> Helpful</span>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="no-reviews">
                            <i class="far fa-comment-dots"></i>
                            <p>No reviews yet. Be the first to share your experience!</p>
                        </div>
                    <?php endif; ?>

                    <!-- Write Review Box -->
                    <div class="write-review-box">
                        <div class="reviewer-avatar">
                            <?php echo strtoupper(substr($userName, 0, 1)); ?>
                        </div>
                        <div class="review-input-wrapper" onclick="openReviewModal()">
                            <span class="review-placeholder">
                                <?php echo $hasReviewed ? 'You have already reviewed this tour' : 'Write a review...'; ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column - Booking Card -->
            <div class="booking-card">
                <div class="price-display">
                    <div class="price-label">Starting from</div>
                    <div class="price-amount"><?php echo $tour['currency'] ?? 'BDT'; ?> <?php echo number_format($tour['base_price_per_person']); ?></div>
                    <div class="price-per">per person</div>
                </div>

                <button class="book-btn" onclick="bookTour()">
                    <i class="fas fa-calendar-check"></i> Book Now
                </button>

                <div class="tour-info-grid">
                    <div class="info-item">
                        <span class="info-icon"><i class="fas fa-clock"></i> Duration</span>
                        <span class="info-value"><?php echo $tour['duration_days']; ?> Days</span>
                    </div>
                    <div class="info-item">
                        <span class="info-icon"><i class="fas fa-users"></i> Group Size</span>
                        <span class="info-value"><?php echo $tour['min_travellers']; ?>-<?php echo $tour['max_travellers'] ?? '∞'; ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-icon"><i class="fas fa-money-bill"></i> Currency</span>
                        <span class="info-value"><?php echo $tour['currency'] ?? 'BDT'; ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-icon"><i class="fas fa-star"></i> Rating</span>
                        <span class="info-value"><?php echo $avgRating > 0 ? $avgRating . '/5' : 'New'; ?></span>
                    </div>
                </div>

                <div class="share-actions">
                    <button class="share-btn" onclick="shareTour()">
                        <i class="fas fa-share-alt"></i> Share
                    </button>
                    <button class="share-btn" onclick="saveTour()">
                        <i class="far fa-heart"></i> Save
                    </button>
                </div>
            </div>
        </div>
    </main>

    <!-- Write Review Modal -->
    <div class="modal-overlay" id="reviewModal">
        <div class="modal">
            <div class="modal-header">
                <h2><i class="fas fa-edit"></i> Write a Review</h2>
                <button class="modal-close" onclick="closeReviewModal()">&times;</button>
            </div>
            <div class="modal-body">
                <?php if ($hasReviewed): ?>
                <div class="already-reviewed">
                    <i class="fas fa-check-circle"></i>
                    <h3>You've already reviewed this tour</h3>
                    <p>Thank you for sharing your experience!</p>
                </div>
                <?php else: ?>
                <form class="review-form" id="reviewForm" action="../submit-review.php" method="POST">
                    <input type="hidden" name="tour_id" value="<?php echo $tourId; ?>">
                    
                    <div class="form-group">
                        <label>Your Rating *</label>
                        <div class="star-rating-input">
                            <input type="radio" name="rating" value="5" id="star5" required>
                            <label for="star5"><i class="fas fa-star"></i></label>
                            <input type="radio" name="rating" value="4" id="star4">
                            <label for="star4"><i class="fas fa-star"></i></label>
                            <input type="radio" name="rating" value="3" id="star3">
                            <label for="star3"><i class="fas fa-star"></i></label>
                            <input type="radio" name="rating" value="2" id="star2">
                            <label for="star2"><i class="fas fa-star"></i></label>
                            <input type="radio" name="rating" value="1" id="star1">
                            <label for="star1"><i class="fas fa-star"></i></label>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="reviewTitle">Review Title (Optional)</label>
                        <input type="text" name="title" id="reviewTitle" placeholder="Summarize your experience...">
                    </div>

                    <div class="form-group">
                        <label for="reviewText">Your Review *</label>
                        <textarea name="review" id="reviewText" placeholder="Share your experience with others..." required minlength="10" maxlength="2000"></textarea>
                    </div>

                    <button type="submit" class="submit-review-btn">
                        <i class="fas fa-paper-plane"></i> Submit Review
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- All Reviews Modal -->
    <div class="modal-overlay" id="allReviewsModal">
        <div class="modal all-reviews-modal">
            <div class="modal-header">
                <h2><i class="fas fa-comments"></i> All Reviews (<?php echo $totalReviews; ?>)</h2>
                <button class="modal-close" onclick="closeAllReviewsModal()">&times;</button>
            </div>
            <div class="modal-body">
                <div class="all-reviews-list">
                    <?php foreach ($allReviews as $review): ?>
                    <div class="review-card">
                        <div class="reviewer-avatar">
                            <?php echo strtoupper(substr($review['user_name'], 0, 1)); ?>
                        </div>
                        <div class="review-content">
                            <div class="review-bubble">
                                <div class="reviewer-name"><?php echo htmlspecialchars($review['user_name']); ?></div>
                                <div class="review-rating">
                                    <span class="stars">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="fa<?php echo $i <= $review['rating'] ? 's' : 'r'; ?> fa-star"></i>
                                        <?php endfor; ?>
                                    </span>
                                    <?php if ($review['is_verified_booking']): ?>
                                    <span class="verified-badge"><i class="fas fa-check"></i> Verified</span>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($review['review_title'])): ?>
                                <div class="review-title"><?php echo htmlspecialchars($review['review_title']); ?></div>
                                <?php endif; ?>
                                <div class="review-text"><?php echo htmlspecialchars($review['review_text']); ?></div>
                            </div>
                            <div class="review-meta">
                                <span class="review-time"><?php echo timeAgo($review['created_at']); ?></span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer>
        <p>&copy; <?php echo date('Y'); ?> Easy Travel. All rights reserved.</p>
        <p style="margin-top: 10px;">
            <a href="../faq.html">FAQ</a>
            <a href="../contact.html">Contact</a>
            <a href="../tips.html">Travel Tips</a>
        </p>
    </footer>

    <script>
        // Mobile Menu Toggle
        function toggleMobileMenu() {
            const navbar = document.querySelector('.navbar');
            const toggle = document.querySelector('.mobile-toggle i');
            navbar.classList.toggle('active');
            toggle.classList.toggle('fa-bars');
            toggle.classList.toggle('fa-times');
        }

        // Close mobile menu when clicking on a link
        document.querySelectorAll('.navbar a').forEach(link => {
            link.addEventListener('click', function() {
                const navbar = document.querySelector('.navbar');
                const toggle = document.querySelector('.mobile-toggle i');
                if (navbar.classList.contains('active')) {
                    navbar.classList.remove('active');
                    toggle.classList.add('fa-bars');
                    toggle.classList.remove('fa-times');
                }
            });
        });

        // Book tour with encoded ID
        function bookTour() {
            window.location.href = 'book-tour.php?tour=<?php echo $encodedTourId; ?>';
        }

        // Review Modal
        function openReviewModal() {
            <?php if (!$hasReviewed): ?>
            document.getElementById('reviewModal').classList.add('active');
            document.body.style.overflow = 'hidden';
            <?php else: ?>
            alert('You have already reviewed this tour!');
            <?php endif; ?>
        }

        function closeReviewModal() {
            document.getElementById('reviewModal').classList.remove('active');
            document.body.style.overflow = '';
        }

        // All Reviews Modal
        function openAllReviewsModal() {
            document.getElementById('allReviewsModal').classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeAllReviewsModal() {
            document.getElementById('allReviewsModal').classList.remove('active');
            document.body.style.overflow = '';
        }

        // Close modals on overlay click
        document.querySelectorAll('.modal-overlay').forEach(overlay => {
            overlay.addEventListener('click', function(e) {
                if (e.target === this) {
                    this.classList.remove('active');
                    document.body.style.overflow = '';
                }
            });
        });

        // Close modals on Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('.modal-overlay.active').forEach(modal => {
                    modal.classList.remove('active');
                });
                document.body.style.overflow = '';
            }
        });

        // Share tour
        function shareTour() {
            if (navigator.share) {
                navigator.share({
                    title: '<?php echo addslashes($tour['title']); ?>',
                    text: 'Check out this amazing tour!',
                    url: window.location.href
                });
            } else {
                // Fallback: copy to clipboard
                navigator.clipboard.writeText(window.location.href).then(() => {
                    alert('Link copied to clipboard!');
                });
            }
        }

        // Save tour (placeholder)
        function saveTour() {
            alert('Tour saved to your favorites!');
        }

        // Form validation only (form submits normally via POST)
        document.getElementById('reviewForm')?.addEventListener('submit', function(e) {
            const rating = document.querySelector('input[name="rating"]:checked');
            const review = document.getElementById('reviewText').value.trim();

            if (!rating) {
                e.preventDefault();
                alert('Please select a rating');
                return;
            }

            if (review.length < 10) {
                e.preventDefault();
                alert('Please write a review with at least 10 characters');
                return;
            }

            // Show loading state (form will submit normally)
            const submitBtn = this.querySelector('.submit-review-btn');
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';
            submitBtn.disabled = true;
        });
    </script>
    
    <?php include 'chatbot-widget.php'; ?>
</body>
</html>
