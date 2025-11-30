<?php
// Customer Model
// Handles customer data operations

class CustomerModel {
    private $customer;
    
    public function __construct() {
        $this->customer = null;
        $this->initSession();
    }
    
    // Initialize session
    private function initSession() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    // Get customer data from session
    public function getCustomerData() {
        if (isset($_SESSION['user'])) {
            $this->customer = $_SESSION['user'];
            return $this->customer;
        }
        return null;
    }
    
    // Save customer data to session
    public function saveCustomerData($data) {
        $_SESSION['user'] = $data;
        $_SESSION['role'] = 'customer';
        $this->customer = $data;
    }
    
    // Clear customer data
    public function clearCustomerData() {
        unset($_SESSION['user']);
        unset($_SESSION['token']);
        unset($_SESSION['role']);
        $this->customer = null;
    }
    
    // Check if customer is logged in
    public function isLoggedIn() {
        return isset($_SESSION['user']) && isset($_SESSION['role']) && $_SESSION['role'] === 'customer';
    }
    
    // Get customer bookings (placeholder)
    public function getBookings() {
        // Placeholder for getting customer bookings
        return [];
    }
    
    // Create new booking (placeholder)
    public function createBooking($bookingData) {
        // Placeholder for creating booking
        return true;
    }
}
?>
