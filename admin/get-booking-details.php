<?php
/**
 * Get Booking Details API
 * Returns booking details as JSON for AJAX requests
 */

require_once __DIR__ . '/controllers/BookingController.php';

header('Content-Type: application/json');

$controller = new AdminBookingController();

// Check auth
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

// Get booking ID
$bookingId = $_GET['id'] ?? null;

if (!$bookingId) {
    echo json_encode(['success' => false, 'error' => 'Booking ID required']);
    exit;
}

$booking = $controller->getBookingById($bookingId);

if (!$booking) {
    echo json_encode(['success' => false, 'error' => 'Booking not found']);
    exit;
}

// Format status
$statusInfo = $controller->formatStatus($booking['status']);

// Prepare response
$response = [
    'success' => true,
    'booking' => [
        'id' => $booking['id'],
        'booking_reference' => $booking['booking_reference'],
        'status' => $booking['status'],
        'status_label' => $statusInfo['label'],
        'status_class' => $statusInfo['class'],
        'customer_name' => $booking['customer_name'],
        'customer_email' => $booking['customer_email'],
        'customer_phone' => $booking['customer_phone'],
        'customer_address' => $booking['customer_address'],
        'tour_title' => $booking['tour_title'],
        'tour_description' => $booking['tour_description'],
        'tour_image' => $booking['tour_image'],
        'duration_days' => $booking['duration_days'],
        'start_date' => date('M d, Y', strtotime($booking['start_date'])),
        'end_date' => date('M d, Y', strtotime($booking['end_date'])),
        'travellers_adults' => $booking['travellers_adults'],
        'travellers_children' => $booking['travellers_children'],
        'travellers_infants' => $booking['travellers_infants'],
        'price_per_person' => $booking['price_per_person'],
        'total_price' => $booking['total_price'],
        'currency' => $booking['currency'] ?? 'BDT',
        'special_requests' => $booking['special_requests'],
        'admin_notes' => $booking['admin_notes'] ?? null,
        'created_at' => date('M d, Y \a\t h:i A', strtotime($booking['created_at'])),
        'updated_at' => $booking['updated_at'] ? date('M d, Y \a\t h:i A', strtotime($booking['updated_at'])) : null
    ]
];

echo json_encode($response);
?>
