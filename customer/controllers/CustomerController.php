<?php
// Customer Controller
// Handles business logic and connects Model with View

require_once 'models/CustomerModel.php';

class CustomerController {
    private $model;
    
    public function __construct() {
        $this->model = new CustomerModel();
    }
    
    // Load customer profile
    public function loadProfile() {
        return $this->model->getCustomerData();
    }
    
    // Handle logout
    public function logout() {
        $this->model->clearCustomerData();
        header('Location: ../index.html');
        exit();
    }
    
    // Update customer profile
    public function updateProfile($data) {
        $this->model->saveCustomerData($data);
        return true;
    }
    
    // Check if customer is logged in
    public function checkAuth() {
        if (!$this->model->isLoggedIn()) {
            header('Location: ../role-selection-login.html');
            exit();
        }
    }
    
    // Get customer bookings
    public function getBookings() {
        return $this->model->getBookings();
    }
    
    // Create booking
    public function createBooking($bookingData) {
        return $this->model->createBooking($bookingData);
    }
}
?>
