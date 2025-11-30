<?php
/**
 * BookingController for Admin
 * Handles booking management business logic
 * Part of MVC Architecture
 */

require_once __DIR__ . '/../models/BookingModel.php';

class AdminBookingController {
    private $model;
    
    public function __construct() {
        $this->model = new AdminBookingModel();
    }
    
    /**
     * Check if admin is authenticated
     */
    public function checkAuth() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'admin') {
            header('Location: ../login.html');
            exit;
        }
        
        return $_SESSION['user'];
    }
    
    /**
     * Get all bookings with filters
     */
    public function getAllBookings($filters = []) {
        return $this->model->getAllBookings($filters);
    }
    
    /**
     * Get single booking details
     */
    public function getBookingById($bookingId) {
        return $this->model->getBookingById($bookingId);
    }
    
    /**
     * Approve a booking
     */
    public function approveBooking($bookingId, $adminNotes = null) {
        $result = $this->model->approveBooking($bookingId, $adminNotes);
        if ($result) {
            return ['success' => true, 'message' => 'Booking approved successfully'];
        }
        return ['success' => false, 'message' => 'Failed to approve booking'];
    }
    
    /**
     * Reject a booking
     */
    public function rejectBooking($bookingId, $adminNotes = null) {
        $result = $this->model->rejectBooking($bookingId, $adminNotes);
        if ($result) {
            return ['success' => true, 'message' => 'Booking rejected'];
        }
        return ['success' => false, 'message' => 'Failed to reject booking'];
    }
    
    /**
     * Cancel a booking
     */
    public function cancelBooking($bookingId, $adminNotes = null) {
        $result = $this->model->cancelBooking($bookingId, $adminNotes);
        if ($result) {
            return ['success' => true, 'message' => 'Booking cancelled'];
        }
        return ['success' => false, 'message' => 'Failed to cancel booking'];
    }
    
    /**
     * Mark booking as completed
     */
    public function completeBooking($bookingId, $adminNotes = null) {
        $result = $this->model->completeBooking($bookingId, $adminNotes);
        if ($result) {
            return ['success' => true, 'message' => 'Booking marked as completed'];
        }
        return ['success' => false, 'message' => 'Failed to complete booking'];
    }
    
    /**
     * Get booking statistics
     */
    public function getBookingStats() {
        return $this->model->getBookingStats();
    }
    
    /**
     * Get recent bookings
     */
    public function getRecentBookings($limit = 10) {
        return $this->model->getRecentBookings($limit);
    }
    
    /**
     * Handle booking action from POST request
     */
    public function handleAction($action, $bookingId, $adminNotes = null) {
        switch ($action) {
            case 'approve':
                return $this->approveBooking($bookingId, $adminNotes);
            case 'reject':
                return $this->rejectBooking($bookingId, $adminNotes);
            case 'cancel':
                return $this->cancelBooking($bookingId, $adminNotes);
            case 'complete':
                return $this->completeBooking($bookingId, $adminNotes);
            default:
                return ['success' => false, 'message' => 'Invalid action'];
        }
    }
    
    /**
     * Format booking status for display
     */
    public function formatStatus($status) {
        $statusMap = [
            'PENDING_CONFIRMATION' => ['label' => 'Pending', 'class' => 'warning'],
            'CONFIRMED' => ['label' => 'Confirmed', 'class' => 'success'],
            'COMPLETED' => ['label' => 'Completed', 'class' => 'info'],
            'CANCELLED' => ['label' => 'Cancelled', 'class' => 'danger'],
            'REJECTED' => ['label' => 'Rejected', 'class' => 'danger']
        ];
        
        return $statusMap[$status] ?? ['label' => $status, 'class' => 'secondary'];
    }
    
    /**
     * Format currency
     */
    public function formatPrice($price, $currency = 'BDT') {
        return $currency . ' ' . number_format($price, 0);
    }
}
?>
