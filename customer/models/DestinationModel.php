<?php
/**
 * DestinationModel - Handles tour packages and reviews data operations
 * Part of MVC Architecture
 */

// Load configuration
require_once __DIR__ . '/../../config.local.php';

class DestinationModel {
    private $pdo;
    private $host;
    private $dbname;
    private $username;
    private $password;
    
    public function __construct() {
        $this->host = DB_HOST;
        $this->dbname = DB_NAME;
        $this->username = DB_USER;
        $this->password = DB_PASS;
        $this->connect();
    }
    
    /**
     * Establish database connection
     */
    private function connect() {
        try {
            $this->pdo = new PDO(
                "mysql:host={$this->host};dbname={$this->dbname};charset=utf8mb4",
                $this->username,
                $this->password
            );
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (PDOException $e) {
            throw new Exception("Database connection failed");
        }
    }
    
    /**
     * Get all active tour packages with optional filters
     */
    public function getAllTours($filters = []) {
        $whereClause = "status = 'active'";
        $params = [];
        
        // Search filter
        if (!empty($filters['search'])) {
            $whereClause .= " AND (title LIKE ? OR short_description LIKE ? OR full_description LIKE ?)";
            $searchParam = '%' . $filters['search'] . '%';
            $params[] = $searchParam;
            $params[] = $searchParam;
            $params[] = $searchParam;
        }
        
        // Price range filter
        if (!empty($filters['min_price'])) {
            $whereClause .= " AND base_price_per_person >= ?";
            $params[] = $filters['min_price'];
        }
        if (!empty($filters['max_price'])) {
            $whereClause .= " AND base_price_per_person <= ?";
            $params[] = $filters['max_price'];
        }
        
        // Duration filter
        if (!empty($filters['duration'])) {
            $whereClause .= " AND duration_days = ?";
            $params[] = $filters['duration'];
        }
        
        // Sorting
        $orderBy = "created_at DESC";
        if (!empty($filters['sort'])) {
            switch ($filters['sort']) {
                case 'price_low':
                    $orderBy = "base_price_per_person ASC";
                    break;
                case 'price_high':
                    $orderBy = "base_price_per_person DESC";
                    break;
                case 'duration':
                    $orderBy = "duration_days ASC";
                    break;
                case 'rating':
                    $orderBy = "created_at DESC"; // Will be replaced with actual rating
                    break;
            }
        }
        
        $sql = "SELECT * FROM tour_packages WHERE {$whereClause} ORDER BY {$orderBy}";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get featured tours
     */
    public function getFeaturedTours($limit = 3) {
        $limit = intval($limit);
        $stmt = $this->pdo->prepare(
            "SELECT * FROM tour_packages WHERE status = 'active' AND is_featured = 1 LIMIT " . $limit
        );
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get tour by ID
     */
    public function getTourById($tourId) {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM tour_packages WHERE id = ? AND status = 'active'"
        );
        $stmt->execute([$tourId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get reviews for a tour
     */
    public function getTourReviews($tourId, $status = 'approved') {
        $stmt = $this->pdo->prepare(
            "SELECT r.*, u.name as user_name 
             FROM tour_reviews r 
             JOIN users u ON r.user_id = u.id 
             WHERE r.tour_package_id = ? AND r.status = ? 
             ORDER BY r.created_at DESC"
        );
        $stmt->execute([$tourId, $status]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get average rating for a tour
     */
    public function getTourAverageRating($tourId) {
        $stmt = $this->pdo->prepare(
            "SELECT AVG(rating) as avg_rating, COUNT(*) as review_count 
             FROM tour_reviews 
             WHERE tour_package_id = ? AND status = 'approved'"
        );
        $stmt->execute([$tourId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Submit a new review
     */
    public function submitReview($userId, $tourId, $rating, $title, $reviewText) {
        // Check if user already reviewed this tour
        $stmt = $this->pdo->prepare(
            "SELECT id FROM tour_reviews WHERE user_id = ? AND tour_package_id = ?"
        );
        $stmt->execute([$userId, $tourId]);
        if ($stmt->fetch()) {
            return ['success' => false, 'error' => 'You have already reviewed this tour'];
        }
        
        // Check if user has booked this tour
        $bookingStmt = $this->pdo->prepare(
            "SELECT id FROM tour_bookings WHERE user_id = ? AND tour_package_id = ? AND status != 'CANCELLED'"
        );
        $bookingStmt->execute([$userId, $tourId]);
        $booking = $bookingStmt->fetch();
        $isVerified = $booking ? true : false;
        
        $stmt = $this->pdo->prepare(
            "INSERT INTO tour_reviews (user_id, tour_package_id, rating, review_title, review_text, is_verified_booking, status) 
             VALUES (?, ?, ?, ?, ?, ?, 'pending')"
        );
        $stmt->execute([$userId, $tourId, $rating, $title, $reviewText, $isVerified ? 1 : 0]);
        
        return ['success' => true, 'review_id' => $this->pdo->lastInsertId()];
    }
    
    /**
     * Check if user has reviewed a tour
     */
    public function hasUserReviewed($userId, $tourId) {
        $stmt = $this->pdo->prepare(
            "SELECT id FROM tour_reviews WHERE user_id = ? AND tour_package_id = ?"
        );
        $stmt->execute([$userId, $tourId]);
        return $stmt->fetch() !== false;
    }
    
    /**
     * Get user's review for a tour
     */
    public function getUserReview($userId, $tourId) {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM tour_reviews WHERE user_id = ? AND tour_package_id = ?"
        );
        $stmt->execute([$userId, $tourId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get all reviews by a user
     */
    public function getUserReviews($userId) {
        $stmt = $this->pdo->prepare(
            "SELECT r.*, t.title as tour_title, t.image_url_1 
             FROM tour_reviews r 
             JOIN tour_packages t ON r.tour_package_id = t.id 
             WHERE r.user_id = ? 
             ORDER BY r.created_at DESC"
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get unique durations for filter
     */
    public function getUniqueDurations() {
        $stmt = $this->pdo->query(
            "SELECT DISTINCT duration_days FROM tour_packages WHERE status = 'active' ORDER BY duration_days"
        );
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
    
    /**
     * Get price range for filter
     */
    public function getPriceRange() {
        $stmt = $this->pdo->query(
            "SELECT MIN(base_price_per_person) as min_price, MAX(base_price_per_person) as max_price 
             FROM tour_packages WHERE status = 'active'"
        );
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>
