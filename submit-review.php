<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in (check both session formats)
$userId = isset($_SESSION['user']['id']) ? $_SESSION['user']['id'] : (isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null);

if (!$userId) {
    echo json_encode([
        'success' => false,
        'message' => 'Please log in to submit a review.'
    ]);
    exit;
}

// Check if it's a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method.'
    ]);
    exit;
}

// Get and validate form data
$tourId = isset($_POST['tour_id']) ? intval($_POST['tour_id']) : 0;
$rating = isset($_POST['rating']) ? intval($_POST['rating']) : 0;
$title = isset($_POST['title']) ? trim($_POST['title']) : '';
$review = isset($_POST['review']) ? trim($_POST['review']) : '';

// Validate tour ID
if ($tourId <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid tour selected.'
    ]);
    exit;
}

// Validate rating
if ($rating < 1 || $rating > 5) {
    echo json_encode([
        'success' => false,
        'message' => 'Please select a rating between 1 and 5 stars.'
    ]);
    exit;
}

// Validate review text
if (strlen($review) < 10) {
    echo json_encode([
        'success' => false,
        'message' => 'Please write a review with at least 10 characters.'
    ]);
    exit;
}

if (strlen($review) > 2000) {
    echo json_encode([
        'success' => false,
        'message' => 'Review is too long. Maximum 2000 characters allowed.'
    ]);
    exit;
}

// Sanitize title
$title = substr($title, 0, 255);

// Database connection
$host = 'localhost';
$dbname = 'easy_travel';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Check if tour exists and is active
    $tourCheck = $pdo->prepare("SELECT id FROM tour_packages WHERE id = ? AND status = 'active'");
    $tourCheck->execute([$tourId]);
    if (!$tourCheck->fetch()) {
        echo json_encode([
            'success' => false,
            'message' => 'Tour package not found or not available.'
        ]);
        exit;
    }
    
    // Check if user already reviewed this tour
    $existingReview = $pdo->prepare("SELECT id FROM tour_reviews WHERE user_id = ? AND tour_package_id = ?");
    $existingReview->execute([$userId, $tourId]);
    if ($existingReview->fetch()) {
        echo json_encode([
            'success' => false,
            'message' => 'You have already reviewed this tour. You can only submit one review per tour.'
        ]);
        exit;
    }
    
    // Check if user has a confirmed booking for this tour (for verified badge)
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
    
    echo json_encode([
        'success' => true,
        'message' => 'Thank you! Your review has been submitted successfully.' . 
                    ($isVerified ? ' (Verified Purchase)' : '')
    ]);
    
} catch (PDOException $e) {
    // Log error for debugging
    error_log("Review submission error: " . $e->getMessage());
    
    // Check for duplicate entry
    if ($e->getCode() == 23000) {
        echo json_encode([
            'success' => false,
            'message' => 'You have already reviewed this tour.'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'An error occurred while submitting your review. Please try again.'
        ]);
    }
}
