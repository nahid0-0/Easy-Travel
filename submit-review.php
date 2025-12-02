<?php
/**
 * Submit Review Handler
 * Works with traditional form POST (better for InfinityFree)
 */

// Start session with proper cookie settings
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => isset($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

// Check if user is logged in
$userId = null;
$userName = null;

if (isset($_SESSION['user']['id'])) {
    $userId = $_SESSION['user']['id'];
    $userName = $_SESSION['user']['name'] ?? 'User';
} elseif (isset($_SESSION['user_id'])) {
    $userId = $_SESSION['user_id'];
    $userName = $_SESSION['user_name'] ?? 'User';
}

// Get tour ID for redirect
$tourId = isset($_POST['tour_id']) ? intval($_POST['tour_id']) : 0;
$redirectUrl = $tourId ? "customer/tour-details.php?id=$tourId" : "customer/home.php";

// Function to redirect with message
function redirectWithMessage($url, $type, $message) {
    $_SESSION['flash_message'] = ['type' => $type, 'message' => $message];
    header("Location: $url");
    exit;
}

// Check if logged in
if (!$userId) {
    // Redirect to login with return URL
    $_SESSION['redirect_after_login'] = $_SERVER['HTTP_REFERER'] ?? $redirectUrl;
    header("Location: login.html?error=Please log in to submit a review");
    exit;
}

// Check request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectWithMessage($redirectUrl, 'error', 'Invalid request method.');
}

// Get and validate form data
$rating = isset($_POST['rating']) ? intval($_POST['rating']) : 0;
$title = isset($_POST['title']) ? trim($_POST['title']) : '';
$review = isset($_POST['review']) ? trim($_POST['review']) : '';

// Validate tour ID
if ($tourId <= 0) {
    redirectWithMessage($redirectUrl, 'error', 'Invalid tour selected.');
}

// Validate rating
if ($rating < 1 || $rating > 5) {
    redirectWithMessage($redirectUrl, 'error', 'Please select a rating between 1 and 5 stars.');
}

// Validate review text
if (strlen($review) < 10) {
    redirectWithMessage($redirectUrl, 'error', 'Please write a review with at least 10 characters.');
}

if (strlen($review) > 2000) {
    redirectWithMessage($redirectUrl, 'error', 'Review is too long. Maximum 2000 characters allowed.');
}

// Sanitize title
$title = substr($title, 0, 255);

// Load configuration
require_once __DIR__ . '/config.local.php';

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    
    // Check if tour exists and is active
    $tourCheck = $pdo->prepare("SELECT id FROM tour_packages WHERE id = ? AND status = 'active'");
    $tourCheck->execute([$tourId]);
    if (!$tourCheck->fetch()) {
        redirectWithMessage($redirectUrl, 'error', 'Tour package not found or not available.');
    }
    
    // Check if user already reviewed this tour
    $existingReview = $pdo->prepare("SELECT id FROM tour_reviews WHERE user_id = ? AND tour_package_id = ?");
    $existingReview->execute([$userId, $tourId]);
    if ($existingReview->fetch()) {
        redirectWithMessage($redirectUrl, 'error', 'You have already reviewed this tour.');
    }
    
    // Check if user has a confirmed booking (for verified badge)
    $bookingCheck = $pdo->prepare("
        SELECT id FROM tour_bookings 
        WHERE user_id = ? AND tour_package_id = ? AND status IN ('CONFIRMED', 'COMPLETED')
    ");
    $bookingCheck->execute([$userId, $tourId]);
    $hasBooking = $bookingCheck->fetch();
    $isVerified = $hasBooking ? 1 : 0;
    $bookingId = $hasBooking ? $hasBooking['id'] : null;
    
    // Insert the review
    $insertReview = $pdo->prepare("
        INSERT INTO tour_reviews (
            user_id, 
            tour_package_id, 
            booking_id,
            rating, 
            review_title, 
            review_text, 
            is_verified_booking,
            status,
            created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, 'approved', NOW())
    ");
    
    $insertReview->execute([
        $userId,
        $tourId,
        $bookingId,
        $rating,
        $title ?: null,
        $review,
        $isVerified
    ]);
    
    $successMsg = 'Thank you! Your review has been submitted successfully.';
    if ($isVerified) {
        $successMsg .= ' (Verified Purchase)';
    }
    
    redirectWithMessage($redirectUrl, 'success', $successMsg);
    
} catch (PDOException $e) {
    error_log("Review submission error: " . $e->getMessage());
    
    if ($e->getCode() == 23000) {
        redirectWithMessage($redirectUrl, 'error', 'You have already reviewed this tour.');
    } else {
        redirectWithMessage($redirectUrl, 'error', 'An error occurred. Please try again.');
    }
}
