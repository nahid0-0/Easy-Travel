<?php
/**
 * BookingModel - Handles all booking-related database operations
 * Part of MVC Architecture
 */

// Load configuration
require_once __DIR__ . '/../../config.local.php';

class BookingModel {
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
     * Get tour package by ID
     */
    public function getTourById($tourId) {
        $stmt = $this->pdo->prepare("SELECT * FROM tour_packages WHERE id = ? AND status = 'active'");
        $stmt->execute([$tourId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Generate unique booking reference
     */
    public function generateBookingReference() {
        $prefix = 'ET';
        $timestamp = date('ymd');
        $random = strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 6));
        return $prefix . $timestamp . $random;
    }
    
    /**
     * Create a new tour booking
     */
    public function createBooking($data) {
        $bookingRef = $this->generateBookingReference();
        
        // Calculate end date based on tour duration
        $tour = $this->getTourById($data['tour_package_id']);
        $startDate = new DateTime($data['start_date']);
        $endDate = clone $startDate;
        $endDate->modify('+' . ($tour['duration_days'] - 1) . ' days');
        
        // Calculate total price
        $totalTravellers = $data['travellers_adults'] + $data['travellers_children'];
        $totalPrice = $data['price_per_person'] * $totalTravellers;
        
        $sql = "INSERT INTO tour_bookings (
            user_id, 
            tour_package_id, 
            booking_reference,
            travellers_adults, 
            travellers_children, 
            travellers_infants,
            start_date, 
            end_date,
            price_per_person, 
            currency, 
            total_price,
            status, 
            special_requests
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'PENDING_CONFIRMATION', ?)";
        
        $stmt = $this->pdo->prepare($sql);
        $result = $stmt->execute([
            $data['user_id'],
            $data['tour_package_id'],
            $bookingRef,
            $data['travellers_adults'],
            $data['travellers_children'],
            $data['travellers_infants'] ?? 0,
            $data['start_date'],
            $endDate->format('Y-m-d'),
            $data['price_per_person'],
            $data['currency'],
            $totalPrice,
            $data['special_requests'] ?? null
        ]);
        
        if ($result) {
            return [
                'success' => true,
                'booking_id' => $this->pdo->lastInsertId(),
                'booking_reference' => $bookingRef,
                'total_price' => $totalPrice
            ];
        }
        
        return ['success' => false, 'error' => 'Failed to create booking'];
    }
    
    /**
     * Get all bookings for a user
     */
    public function getUserBookings($userId) {
        $sql = "SELECT tb.*, tp.title, tp.image_url_1, tp.duration_days 
                FROM tour_bookings tb 
                JOIN tour_packages tp ON tb.tour_package_id = tp.id 
                WHERE tb.user_id = ? 
                ORDER BY tb.created_at DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get booking by ID
     */
    public function getBookingById($bookingId) {
        $sql = "SELECT tb.*, tp.title, tp.image_url_1, tp.duration_days, tp.short_description
                FROM tour_bookings tb 
                JOIN tour_packages tp ON tb.tour_package_id = tp.id 
                WHERE tb.id = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$bookingId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get booking by reference
     */
    public function getBookingByReference($reference) {
        $sql = "SELECT tb.*, 
                       tp.title as tour_title, 
                       tp.image_url_1 as tour_image, 
                       tp.duration_days as tour_duration, 
                       tp.short_description,
                       tb.travellers_adults as num_adults,
                       tb.travellers_children as num_children,
                       tb.travellers_infants as num_infants,
                       tb.start_date as travel_start_date,
                       tb.end_date as travel_end_date
                FROM tour_bookings tb 
                JOIN tour_packages tp ON tb.tour_package_id = tp.id 
                WHERE tb.booking_reference = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$reference]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Cancel a booking
     */
    public function cancelBooking($bookingId, $userId) {
        $sql = "UPDATE tour_bookings SET status = 'CANCELLED' WHERE id = ? AND user_id = ?";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([$bookingId, $userId]);
    }
    
    /**
     * Check if date is available for booking
     */
    public function isDateAvailable($tourId, $startDate, $maxTravellers) {
        // Get count of existing bookings for this date
        $sql = "SELECT SUM(travellers_adults + travellers_children) as total_booked
                FROM tour_bookings 
                WHERE tour_package_id = ? 
                AND start_date = ? 
                AND status != 'CANCELLED'";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$tourId, $startDate]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $totalBooked = $result['total_booked'] ?? 0;
        return $totalBooked < $maxTravellers;
    }
}
?>
