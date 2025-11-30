<?php
/**
 * Destinations Page
 * Main entry point for viewing tour packages, writing reviews, and booking
 * Part of MVC Architecture
 * 
 * Features:
 * - View all tour packages
 * - Filter and search tours
 * - Write reviews for tours
 * - Book tours
 * - View tour details
 */

require_once __DIR__ . '/controllers/DestinationController.php';

// Initialize controller
$controller = new DestinationController();

// Check authentication
$user = $controller->checkAuth();

// Handle form submissions
$message = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'submit_review':
            $result = $controller->submitReview($_POST);
            if ($result['success']) {
                header('Location: destinations.php?review_success=1');
                exit;
            } else {
                header('Location: destinations.php?review_error=' . urlencode($result['error']));
                exit;
            }
            break;
    }
}

// Build filters from request
$filters = $controller->buildFiltersFromRequest();

// Get data for view
$tours = $controller->getAllTours($filters);
$featuredTours = $controller->getFeaturedTours();
$filterOptions = $controller->getFilterOptions();

// Prepare view data
$viewData = [
    'user' => $user,
    'tours' => $tours,
    'featuredTours' => $featuredTours,
    'filterOptions' => $filterOptions,
    'currentFilters' => $filters,
    'message' => $message,
    'error' => $error
];

// Load view
require_once __DIR__ . '/views/destinations-view.php';
?>
