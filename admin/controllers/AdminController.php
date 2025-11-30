<?php
// Admin Controller
// Handles business logic and connects Model with View

require_once 'models/AdminModel.php';

class AdminController {
    private $model;
    
    public function __construct() {
        $this->model = new AdminModel();
    }
    
    // Check if user has admin access
    public function checkAuth() {
        if (!$this->model->isLoggedIn()) {
            header('Location: ../role-selection-login.html');
            exit();
        }
    }
    
    // Load admin profile
    public function loadProfile() {
        return $this->model->getAdminData();
    }
    
    // Handle logout
    public function logout() {
        $this->model->clearAdminData();
        header('Location: ../index.html');
        exit();
    }
    
    // Update admin profile
    public function updateProfile($data) {
        $this->model->saveAdminData($data);
        return true;
    }
    
    // Manage users
    public function getAllUsers() {
        return $this->model->getAllUsers();
    }
    
    // View all bookings
    public function getAllBookings() {
        return $this->model->getAllBookings();
    }
    
    // Get dashboard statistics
    public function getDashboardStats() {
        return $this->model->getStatistics();
    }
    
    // Check permission
    public function hasPermission($permission) {
        return $this->model->hasPermission($permission);
    }
}
?>
