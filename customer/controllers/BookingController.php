<?php
/**
 * BookingController - Handles booking business logic
 * Connects BookingModel with Views
 * Part of MVC Architecture
 */

require_once __DIR__ . '/../models/BookingModel.php';

class BookingController {
    private $model;
    
    public function __construct() {
        $this->model = new BookingModel();
        $this->initSession();
    }
    
    /**
     * Initialize session
     */
    private function initSession() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    /**
     * Check if user is authenticated
     */
    public function checkAuth() {
        if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'customer') {
            header('Location: ../login.html');
            exit;
        }
        return $_SESSION['user'];
    }
    
    /**
     * Get current user ID
     */
    public function getUserId() {
        return $_SESSION['user']['id'] ?? null;
    }
    
    /**
     * Get tour details for booking
     */
    public function getTour($tourId) {
        return $this->model->getTourById($tourId);
    }
    
    /**
     * Process booking form submission
     */
    public function processBooking($postData) {
        $user = $this->checkAuth();
        
        // Validate required fields
        $required = ['tour_id', 'start_date', 'adults'];
        foreach ($required as $field) {
            if (empty($postData[$field])) {
                return ['success' => false, 'error' => "Missing required field: $field"];
            }
        }
        
        // Validate start date is in the future
        $startDate = new DateTime($postData['start_date']);
        $today = new DateTime();
        if ($startDate <= $today) {
            return ['success' => false, 'error' => 'Start date must be in the future'];
        }
        
        // Get tour details
        $tour = $this->model->getTourById($postData['tour_id']);
        if (!$tour) {
            return ['success' => false, 'error' => 'Tour not found'];
        }
        
        // Validate traveller count
        $totalTravellers = intval($postData['adults']) + intval($postData['children'] ?? 0);
        if ($totalTravellers < $tour['min_travellers']) {
            return ['success' => false, 'error' => "Minimum {$tour['min_travellers']} travellers required"];
        }
        if ($tour['max_travellers'] && $totalTravellers > $tour['max_travellers']) {
            return ['success' => false, 'error' => "Maximum {$tour['max_travellers']} travellers allowed"];
        }
        
        // Prepare booking data
        $bookingData = [
            'user_id' => $user['id'],
            'tour_package_id' => $postData['tour_id'],
            'travellers_adults' => intval($postData['adults']),
            'travellers_children' => intval($postData['children'] ?? 0),
            'travellers_infants' => intval($postData['infants'] ?? 0),
            'start_date' => $postData['start_date'],
            'price_per_person' => $tour['base_price_per_person'],
            'currency' => $tour['currency'],
            'special_requests' => $postData['special_requests'] ?? null
        ];
        
        // Create booking
        return $this->model->createBooking($bookingData);
    }
    
    /**
     * Get user's bookings
     */
    public function getUserBookings() {
        $userId = $this->getUserId();
        if (!$userId) {
            return [];
        }
        return $this->model->getUserBookings($userId);
    }
    
    /**
     * Get booking details
     */
    public function getBooking($bookingId) {
        return $this->model->getBookingById($bookingId);
    }
    
    /**
     * Get booking by reference
     */
    public function getBookingByReference($reference) {
        return $this->model->getBookingByReference($reference);
    }
    
    /**
     * Cancel booking
     */
    public function cancelBooking($bookingId) {
        $userId = $this->getUserId();
        if (!$userId) {
            return ['success' => false, 'error' => 'Not authenticated'];
        }
        
        $result = $this->model->cancelBooking($bookingId, $userId);
        return ['success' => $result];
    }
    
    /**
     * Calculate total price
     */
    public function calculatePrice($tourId, $adults, $children = 0) {
        $tour = $this->model->getTourById($tourId);
        if (!$tour) {
            return null;
        }
        
        $total = ($adults + $children) * $tour['base_price_per_person'];
        return [
            'price_per_person' => $tour['base_price_per_person'],
            'adults' => $adults,
            'children' => $children,
            'total' => $total,
            'currency' => $tour['currency']
        ];
    }
}
?>
