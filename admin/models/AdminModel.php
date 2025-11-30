<?php
// Admin Model
// Handles admin data operations

class AdminModel {
    private $admin;
    
    public function __construct() {
        $this->admin = null;
        $this->initSession();
    }
    
    // Initialize session
    private function initSession() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    // Get admin data from session
    public function getAdminData() {
        if (isset($_SESSION['user'])) {
            $this->admin = $_SESSION['user'];
            return $this->admin;
        }
        return null;
    }
    
    // Save admin data to session
    public function saveAdminData($data) {
        $_SESSION['user'] = $data;
        $_SESSION['role'] = 'admin';
        $this->admin = $data;
    }
    
    // Clear admin data
    public function clearAdminData() {
        unset($_SESSION['user']);
        unset($_SESSION['token']);
        unset($_SESSION['role']);
        $this->admin = null;
    }
    
    // Check if admin is logged in
    public function isLoggedIn() {
        return isset($_SESSION['user']) && isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
    }
    
    // Check admin permissions
    public function hasPermission($permission) {
        // Placeholder for permission checking
        return true;
    }
    
    // Get all users (placeholder)
    public function getAllUsers() {
        // Placeholder for getting all users
        return [];
    }
    
    // Get all bookings (placeholder)
    public function getAllBookings() {
        // Placeholder for getting all bookings
        return [];
    }
    
    // Get statistics (placeholder)
    public function getStatistics() {
        // Placeholder for getting statistics
        return [
            'total_users' => 0,
            'total_bookings' => 0,
            'total_revenue' => 0
        ];
    }
}
?>
