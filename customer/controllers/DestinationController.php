<?php
/**
 * DestinationController - Handles destination/tour packages business logic
 * Connects DestinationModel with Views
 * Part of MVC Architecture
 */

require_once __DIR__ . '/../models/DestinationModel.php';

class DestinationController {
    private $model;
    
    public function __construct() {
        $this->model = new DestinationModel();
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
     * Get current user
     */
    public function getCurrentUser() {
        return $_SESSION['user'] ?? null;
    }
    
    /**
     * Get current user ID
     */
    public function getUserId() {
        return $_SESSION['user']['id'] ?? null;
    }
    
    /**
     * Get all tour packages with optional filters
     */
    public function getAllTours($filters = []) {
        return $this->model->getAllTours($filters);
    }
    
    /**
     * Get featured tours
     */
    public function getFeaturedTours($limit = 3) {
        return $this->model->getFeaturedTours($limit);
    }
    
    /**
     * Get tour details by ID
     */
    public function getTour($tourId) {
        return $this->model->getTourById($tourId);
    }
    
    /**
     * Get reviews for a tour
     */
    public function getTourReviews($tourId) {
        return $this->model->getTourReviews($tourId);
    }
    
    /**
     * Get average rating for a tour
     */
    public function getTourRating($tourId) {
        return $this->model->getTourAverageRating($tourId);
    }
    
    /**
     * Submit a review
     */
    public function submitReview($postData) {
        $user = $this->checkAuth();
        
        // Validate required fields
        if (empty($postData['tour_id']) || empty($postData['rating']) || empty($postData['review'])) {
            return ['success' => false, 'error' => 'Missing required fields'];
        }
        
        // Validate rating
        $rating = intval($postData['rating']);
        if ($rating < 1 || $rating > 5) {
            return ['success' => false, 'error' => 'Rating must be between 1 and 5'];
        }
        
        // Validate review length
        $review = trim($postData['review']);
        if (strlen($review) < 10) {
            return ['success' => false, 'error' => 'Review must be at least 10 characters'];
        }
        if (strlen($review) > 2000) {
            return ['success' => false, 'error' => 'Review must not exceed 2000 characters'];
        }
        
        $title = isset($postData['title']) ? trim($postData['title']) : '';
        $title = substr($title, 0, 255);
        
        return $this->model->submitReview(
            $user['id'],
            $postData['tour_id'],
            $rating,
            $title,
            $review
        );
    }
    
    /**
     * Check if user has already reviewed a tour
     */
    public function hasUserReviewed($tourId) {
        $userId = $this->getUserId();
        if (!$userId) {
            return false;
        }
        return $this->model->hasUserReviewed($userId, $tourId);
    }
    
    /**
     * Get user's review for a tour
     */
    public function getUserReview($tourId) {
        $userId = $this->getUserId();
        if (!$userId) {
            return null;
        }
        return $this->model->getUserReview($userId, $tourId);
    }
    
    /**
     * Get all reviews by current user
     */
    public function getMyReviews() {
        $userId = $this->getUserId();
        if (!$userId) {
            return [];
        }
        return $this->model->getUserReviews($userId);
    }
    
    /**
     * Get filter options
     */
    public function getFilterOptions() {
        return [
            'durations' => $this->model->getUniqueDurations(),
            'price_range' => $this->model->getPriceRange()
        ];
    }
    
    /**
     * Build filters from request
     */
    public function buildFiltersFromRequest() {
        $filters = [];
        
        if (!empty($_GET['search'])) {
            $filters['search'] = trim($_GET['search']);
        }
        if (!empty($_GET['min_price'])) {
            $filters['min_price'] = floatval($_GET['min_price']);
        }
        if (!empty($_GET['max_price'])) {
            $filters['max_price'] = floatval($_GET['max_price']);
        }
        if (!empty($_GET['duration'])) {
            $filters['duration'] = intval($_GET['duration']);
        }
        if (!empty($_GET['sort'])) {
            $filters['sort'] = $_GET['sort'];
        }
        
        return $filters;
    }
}
?>
