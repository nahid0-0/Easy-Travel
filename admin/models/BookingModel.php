<?php
/**
 * BookingModel for Admin
 * Handles all booking-related database operations for admin panel
 * Part of MVC Architecture
 */

// Load configuration
require_once __DIR__ . '/../../config.local.php';

class AdminBookingModel {
    private $pdo;
    
    public function __construct() {
        $this->connect();
    }
    
    /**
     * Establish database connection
     */
    private function connect() {
        $host = DB_HOST;
        $dbname = DB_NAME;
        $username = DB_USER;
        $password = DB_PASS;
        
        try {
            $this->pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch(PDOException $e) {
            throw new Exception("Database connection failed: " . $e->getMessage());
        }
    }
    
    /**
     * Get all bookings with optional filters
     */
    public function getAllBookings($filters = []) {
        $whereConditions = [];
        $params = [];
        
        // Status filter
        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            $whereConditions[] = "tb.status = ?";
            $params[] = $filters['status'];
        }
        
        // Search filter
        if (!empty($filters['search'])) {
            $whereConditions[] = "(tb.booking_reference LIKE ? OR u.name LIKE ? OR u.email LIKE ? OR tp.title LIKE ?)";
            $searchTerm = '%' . $filters['search'] . '%';
            $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
        }
        
        // Date filter
        if (!empty($filters['date_from'])) {
            $whereConditions[] = "tb.created_at >= ?";
            $params[] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $whereConditions[] = "tb.created_at <= ?";
            $params[] = $filters['date_to'] . ' 23:59:59';
        }
        
        $whereClause = !empty($whereConditions) ? ' WHERE ' . implode(' AND ', $whereConditions) : '';
        
        $sql = "SELECT tb.*, 
                       tp.title as tour_title, 
                       tp.image_url_1 as tour_image,
                       tp.duration_days,
                       u.name as customer_name, 
                       u.email as customer_email,
                       cp.phone as customer_phone
                FROM tour_bookings tb 
                LEFT JOIN tour_packages tp ON tb.tour_package_id = tp.id 
                LEFT JOIN users u ON tb.user_id = u.id 
                LEFT JOIN customer_profiles cp ON u.id = cp.user_id
                {$whereClause}
                ORDER BY tb.created_at DESC";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get booking by ID with full details
     */
    public function getBookingById($bookingId) {
        $sql = "SELECT tb.*, 
                       tp.title as tour_title, 
                       tp.image_url_1 as tour_image,
                       tp.duration_days,
                       tp.short_description as tour_description,
                       u.name as customer_name, 
                       u.email as customer_email,
                       cp.phone as customer_phone,
                       cp.address as customer_address
                FROM tour_bookings tb 
                LEFT JOIN tour_packages tp ON tb.tour_package_id = tp.id 
                LEFT JOIN users u ON tb.user_id = u.id 
                LEFT JOIN customer_profiles cp ON u.id = cp.user_id
                WHERE tb.id = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$bookingId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Update booking status
     */
    public function updateBookingStatus($bookingId, $status, $adminNotes = null) {
        $sql = "UPDATE tour_bookings SET 
                    status = ?, 
                    admin_notes = ?,
                    updated_at = NOW()
                WHERE id = ?";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([$status, $adminNotes, $bookingId]);
    }
    
    /**
     * Approve booking
     */
    public function approveBooking($bookingId, $adminNotes = null) {
        return $this->updateBookingStatus($bookingId, 'CONFIRMED', $adminNotes);
    }
    
    /**
     * Reject booking
     */
    public function rejectBooking($bookingId, $adminNotes = null) {
        return $this->updateBookingStatus($bookingId, 'REJECTED', $adminNotes);
    }
    
    /**
     * Cancel booking
     */
    public function cancelBooking($bookingId, $adminNotes = null) {
        return $this->updateBookingStatus($bookingId, 'CANCELLED', $adminNotes);
    }
    
    /**
     * Mark booking as completed
     */
    public function completeBooking($bookingId, $adminNotes = null) {
        return $this->updateBookingStatus($bookingId, 'COMPLETED', $adminNotes);
    }
    
    /**
     * Get booking statistics
     */
    public function getBookingStats() {
        $stats = [];
        
        // Total bookings
        $stmt = $this->pdo->query("SELECT COUNT(*) FROM tour_bookings");
        $stats['total'] = $stmt->fetchColumn();
        
        // Pending confirmation
        $stmt = $this->pdo->query("SELECT COUNT(*) FROM tour_bookings WHERE status = 'PENDING_CONFIRMATION'");
        $stats['pending'] = $stmt->fetchColumn();
        
        // Confirmed
        $stmt = $this->pdo->query("SELECT COUNT(*) FROM tour_bookings WHERE status = 'CONFIRMED'");
        $stats['confirmed'] = $stmt->fetchColumn();
        
        // Completed
        $stmt = $this->pdo->query("SELECT COUNT(*) FROM tour_bookings WHERE status = 'COMPLETED'");
        $stats['completed'] = $stmt->fetchColumn();
        
        // Cancelled/Rejected
        $stmt = $this->pdo->query("SELECT COUNT(*) FROM tour_bookings WHERE status IN ('CANCELLED', 'REJECTED')");
        $stats['cancelled'] = $stmt->fetchColumn();
        
        // Total revenue (confirmed + completed)
        $stmt = $this->pdo->query("SELECT COALESCE(SUM(total_price), 0) FROM tour_bookings WHERE status IN ('CONFIRMED', 'COMPLETED')");
        $stats['revenue'] = $stmt->fetchColumn();
        
        // Today's bookings
        $stmt = $this->pdo->query("SELECT COUNT(*) FROM tour_bookings WHERE DATE(created_at) = CURDATE()");
        $stats['today'] = $stmt->fetchColumn();
        
        return $stats;
    }
    
    /**
     * Get recent bookings
     */
    public function getRecentBookings($limit = 10) {
        $sql = "SELECT tb.*, 
                       tp.title as tour_title,
                       u.name as customer_name
                FROM tour_bookings tb 
                LEFT JOIN tour_packages tp ON tb.tour_package_id = tp.id 
                LEFT JOIN users u ON tb.user_id = u.id 
                ORDER BY tb.created_at DESC
                LIMIT ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
