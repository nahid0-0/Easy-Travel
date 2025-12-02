<?php
/**
 * Destinations View Template
 * Displays tour packages with filtering, reviews, and booking options
 * Part of MVC Architecture
 */

// This file should be included by destinations.php with $viewData set
if (!isset($viewData)) {
    die('Direct access not permitted');
}

// Helper function for URL-safe base64 encode
function base64url_encode($data) {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

$user = $viewData['user'];
$tours = $viewData['tours'];
$featuredTours = $viewData['featuredTours'];
$filterOptions = $viewData['filterOptions'];
$currentFilters = $viewData['currentFilters'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <title>Destinations - Easy Travel</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="shortcut icon" href="../images/logo photo .png" type="image/x-icon">
    <style>
        :root {
            --primary-color: #df6951;
            --secondary-color: #181e4b;
            --accent-color: #667eea;
            --text-color: #5e6282;
            --bg-color: #f8f9fa;
            --card-bg: #ffffff;
            --success-color: #28a745;
            --warning-color: #ffc107;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Poppins', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--bg-color);
            color: var(--text-color);
            min-height: 100vh;
        }

        /* Header */
        header {
            background: var(--card-bg);
            box-shadow: 0 2px 20px rgba(0,0,0,0.06);
            padding: 0 5%;
            position: sticky;
            top: 0;
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 70px;
        }
        
        header img {
            height: 45px;
            width: auto;
        }
        
        .navbar {
            display: flex;
            align-items: center;
        }
        
        .navbar ul {
            display: flex;
            align-items: center;
            list-style: none;
            gap: 5px;
            margin: 0;
            padding: 0;
        }
        
        .navbar li a {
            color: var(--text-color);
            font-weight: 500;
            font-size: 14px;
            padding: 10px 18px;
            border-radius: 8px;
            transition: all 0.2s ease;
            text-decoration: none;
        }
        
        .navbar li a:hover,
        .navbar li a.active {
            color: var(--primary-color);
            background: rgba(223, 105, 81, 0.08);
        }

        .user-menu {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--accent-color));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            text-decoration: none;
        }

        /* Page Header */
        .page-header {
            background: linear-gradient(135deg, var(--accent-color) 0%, var(--primary-color) 100%);
            color: white;
            padding: 60px 5%;
            text-align: center;
        }

        .page-header h1 {
            font-size: 42px;
            margin-bottom: 15px;
        }

        .page-header p {
            font-size: 18px;
            opacity: 0.9;
            max-width: 600px;
            margin: 0 auto;
        }

        /* Main Content */
        .main-content {
            max-width: 1400px;
            margin: 0 auto;
            padding: 40px 20px;
        }

        /* Filters Section */
        .filters-section {
            background: var(--card-bg);
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }

        .filters-form {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            align-items: flex-end;
        }

        .filter-group {
            flex: 1;
            min-width: 200px;
        }

        .filter-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--secondary-color);
            font-size: 14px;
        }

        .filter-group input,
        .filter-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .filter-group input:focus,
        .filter-group select:focus {
            outline: none;
            border-color: var(--accent-color);
        }

        .filter-btn {
            padding: 12px 30px;
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .filter-btn:hover {
            background: #c85a47;
            transform: translateY(-2px);
        }

        .clear-filters {
            padding: 12px 20px;
            background: transparent;
            color: var(--text-color);
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .clear-filters:hover {
            border-color: var(--primary-color);
            color: var(--primary-color);
        }

        /* Tours Grid */
        .section-title {
            font-size: 28px;
            color: var(--secondary-color);
            margin-bottom: 25px;
        }

        .tours-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 30px;
            margin-bottom: 50px;
        }

        .tour-card {
            background: var(--card-bg);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
        }

        .tour-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 50px rgba(0,0,0,0.15);
        }

        .tour-image {
            position: relative;
            height: 220px;
            overflow: hidden;
        }

        .tour-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .tour-card:hover .tour-image img {
            transform: scale(1.1);
        }

        .tour-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            background: var(--primary-color);
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .tour-rating {
            position: absolute;
            top: 15px;
            right: 15px;
            background: rgba(255,255,255,0.95);
            padding: 5px 12px;
            border-radius: 20px;
            display: flex;
            align-items: center;
            gap: 5px;
            font-weight: 600;
            font-size: 14px;
        }

        .tour-rating i {
            color: #ffc107;
        }

        .tour-content {
            padding: 25px;
        }

        .tour-title {
            font-size: 20px;
            color: var(--secondary-color);
            margin-bottom: 10px;
            line-height: 1.3;
        }

        .tour-description {
            color: var(--text-color);
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 15px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .tour-meta {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }

        .tour-meta-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            color: var(--text-color);
        }

        .tour-meta-item i {
            color: var(--accent-color);
        }

        .tour-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .tour-price {
            font-size: 24px;
            color: var(--primary-color);
            font-weight: 700;
        }

        .tour-price span {
            font-size: 14px;
            color: var(--text-color);
            font-weight: 400;
        }

        .tour-actions {
            display: flex;
            gap: 10px;
        }

        .btn-view,
        .btn-book,
        .btn-review {
            padding: 10px 20px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 13px;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s ease;
            border: none;
        }

        .btn-view {
            background: transparent;
            color: var(--accent-color);
            border: 2px solid var(--accent-color);
        }

        .btn-view:hover {
            background: var(--accent-color);
            color: white;
        }

        .btn-book {
            background: var(--primary-color);
            color: white;
        }

        .btn-book:hover {
            background: #c85a47;
        }

        .btn-review {
            background: var(--success-color);
            color: white;
            padding: 8px 15px;
        }

        .btn-review:hover {
            background: #218838;
        }

        /* No Results */
        .no-results {
            text-align: center;
            padding: 60px 20px;
            background: var(--card-bg);
            border-radius: 20px;
        }

        .no-results i {
            font-size: 60px;
            color: #ddd;
            margin-bottom: 20px;
        }

        .no-results h3 {
            color: var(--secondary-color);
            margin-bottom: 10px;
        }

        /* Review Modal */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.6);
            z-index: 2000;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .modal-overlay.active {
            display: flex;
        }

        .modal {
            background: white;
            border-radius: 20px;
            max-width: 600px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
            animation: modalSlide 0.3s ease;
        }

        @keyframes modalSlide {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .modal-header {
            padding: 25px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h2 {
            color: var(--secondary-color);
            font-size: 22px;
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 24px;
            color: var(--text-color);
            cursor: pointer;
            padding: 5px;
        }

        .modal-body {
            padding: 25px;
        }

        .review-form .form-group {
            margin-bottom: 20px;
        }

        .review-form label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--secondary-color);
        }

        .star-rating {
            display: flex;
            gap: 10px;
            flex-direction: row-reverse;
            justify-content: flex-end;
        }

        .star-rating input {
            display: none;
        }

        .star-rating label {
            font-size: 30px;
            color: #ddd;
            cursor: pointer;
            transition: color 0.2s;
        }

        .star-rating label:hover,
        .star-rating label:hover ~ label,
        .star-rating input:checked ~ label {
            color: #ffc107;
        }

        .review-form input[type="text"],
        .review-form textarea {
            width: 100%;
            padding: 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 14px;
            font-family: inherit;
            transition: border-color 0.3s;
        }

        .review-form input[type="text"]:focus,
        .review-form textarea:focus {
            outline: none;
            border-color: var(--accent-color);
        }

        .review-form textarea {
            min-height: 150px;
            resize: vertical;
        }

        .submit-review-btn {
            width: 100%;
            padding: 15px;
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .submit-review-btn:hover {
            background: #c85a47;
        }

        .submit-review-btn:disabled {
            background: #ccc;
            cursor: not-allowed;
        }

        /* Tour Detail Modal */
        .detail-modal {
            max-width: 900px;
        }

        .tour-detail-image {
            width: 100%;
            height: 300px;
            object-fit: cover;
        }

        .tour-detail-content {
            padding: 30px;
        }

        .tour-detail-title {
            font-size: 28px;
            color: var(--secondary-color);
            margin-bottom: 15px;
        }

        .tour-detail-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 25px;
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 1px solid #eee;
        }

        .tour-detail-section {
            margin-bottom: 25px;
        }

        .tour-detail-section h3 {
            color: var(--secondary-color);
            font-size: 18px;
            margin-bottom: 12px;
        }

        .tour-detail-section p,
        .tour-detail-section ul {
            color: var(--text-color);
            line-height: 1.8;
        }

        .tour-detail-section ul {
            padding-left: 20px;
        }

        .tour-detail-section li {
            margin-bottom: 8px;
        }

        /* Reviews Section in Detail */
        .reviews-section {
            margin-top: 30px;
            padding-top: 25px;
            border-top: 1px solid #eee;
        }

        .review-item {
            padding: 20px;
            background: #f9f9f9;
            border-radius: 12px;
            margin-bottom: 15px;
        }

        .review-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .review-author {
            font-weight: 600;
            color: var(--secondary-color);
        }

        .review-stars {
            color: #ffc107;
        }

        .review-date {
            font-size: 12px;
            color: #999;
        }

        .review-text {
            color: var(--text-color);
            line-height: 1.6;
        }

        .verified-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: #e8f5e9;
            color: #2e7d32;
            padding: 3px 10px;
            border-radius: 15px;
            font-size: 11px;
            font-weight: 600;
        }

        /* Footer */
        footer {
            background: var(--secondary-color);
            color: white;
            padding: 40px 5%;
            text-align: center;
            margin-top: 60px;
        }

        /* Alert Messages */
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .page-header h1 {
                font-size: 28px;
            }

            .filters-form {
                flex-direction: column;
            }

            .filter-group {
                min-width: 100%;
            }

            .tours-grid {
                grid-template-columns: 1fr;
            }

            .tour-footer {
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
            }

            .mobile-toggle {
                display: block;
            }

            header {
                padding: 0 15px;
                height: 60px;
            }

            header img {
                height: 35px;
            }

            .navbar {
                position: fixed;
                top: 60px;
                left: 0;
                right: 0;
                background: var(--card-bg);
                padding: 20px;
                box-shadow: 0 4px 20px rgba(0,0,0,0.15);
                display: none;
                z-index: 999;
            }

            .navbar.active {
                display: block;
            }

            .navbar ul {
                flex-direction: column;
                gap: 0;
            }

            .navbar li {
                width: 100%;
            }

            .navbar li a {
                display: block;
                padding: 15px 20px;
                border-bottom: 1px solid #eee;
                font-size: 16px;
            }

            .navbar li:last-child a {
                border-bottom: none;
            }

            .user-menu {
                gap: 10px;
            }

            .user-avatar {
                width: 35px;
                height: 35px;
                font-size: 14px;
            }

            .page-header {
                padding: 40px 15px;
            }

            .page-header p {
                font-size: 14px;
            }

            .main-content {
                padding: 20px 15px;
            }

            .filters-section {
                margin-bottom: 20px;
            }

            .tour-card {
                margin-bottom: 15px;
            }

            .alert {
                margin-bottom: 15px;
                font-size: 14px;
            }
        }

        /* Mobile Toggle Button */
        .mobile-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 24px;
            color: var(--secondary-color);
            cursor: pointer;
            padding: 10px;
            z-index: 1001;
        }

        @media (max-width: 480px) {
            .page-header h1 {
                font-size: 22px;
            }

            .tour-content h3 {
                font-size: 16px;
            }

            input, select {
                font-size: 16px; /* Prevent iOS zoom */
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <a href="home.php">
            <img src="../images/logo photo .png" alt="Easy Travel">
        </a>
        <button class="mobile-toggle" onclick="toggleMobileMenu()">
            <i class="fas fa-bars"></i>
        </button>
        <nav class="navbar">
            <ul>
                <li><a href="home.php">Dashboard</a></li>
                <li><a href="destinations.php" class="active">Destinations</a></li>
                <li><a href="my-bookings.php">My Bookings</a></li>
                <li><a href="profile.php">Profile</a></li>
            </ul>
        </nav>
        <div class="user-menu">
            <a href="profile.php" class="user-avatar">
                <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
            </a>
            <a href="logout.php" style="color: var(--text-color); text-decoration: none; font-size: 14px;">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </header>

    <!-- Page Header -->
    <div class="page-header">
        <h1><i class="fas fa-globe-americas"></i> Explore Destinations</h1>
        <p>Discover amazing tour packages, read reviews from fellow travelers, and book your next adventure</p>
    </div>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Success/Error Messages -->
        <?php if (isset($_GET['review_success'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                Your review has been submitted successfully! It will be visible after approval.
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['review_error'])): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo htmlspecialchars($_GET['review_error']); ?>
            </div>
        <?php endif; ?>

        <!-- Filters Section -->
        <section class="filters-section">
            <form method="GET" class="filters-form">
                <div class="filter-group">
                    <label><i class="fas fa-search"></i> Search</label>
                    <input type="text" name="search" placeholder="Search destinations..." 
                           value="<?php echo htmlspecialchars($currentFilters['search'] ?? ''); ?>">
                </div>
                <div class="filter-group">
                    <label><i class="fas fa-calendar-alt"></i> Duration</label>
                    <select name="duration">
                        <option value="">All Durations</option>
                        <?php foreach ($filterOptions['durations'] as $duration): ?>
                            <option value="<?php echo $duration; ?>" 
                                    <?php echo ($currentFilters['duration'] ?? '') == $duration ? 'selected' : ''; ?>>
                                <?php echo $duration; ?> Days
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label><i class="fas fa-dollar-sign"></i> Min Price</label>
                    <input type="number" name="min_price" placeholder="Min Price" 
                           value="<?php echo htmlspecialchars($currentFilters['min_price'] ?? ''); ?>">
                </div>
                <div class="filter-group">
                    <label><i class="fas fa-dollar-sign"></i> Max Price</label>
                    <input type="number" name="max_price" placeholder="Max Price"
                           value="<?php echo htmlspecialchars($currentFilters['max_price'] ?? ''); ?>">
                </div>
                <div class="filter-group">
                    <label><i class="fas fa-sort"></i> Sort By</label>
                    <select name="sort">
                        <option value="">Latest</option>
                        <option value="price_low" <?php echo ($currentFilters['sort'] ?? '') == 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                        <option value="price_high" <?php echo ($currentFilters['sort'] ?? '') == 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                        <option value="duration" <?php echo ($currentFilters['sort'] ?? '') == 'duration' ? 'selected' : ''; ?>>Duration</option>
                    </select>
                </div>
                <button type="submit" class="filter-btn">
                    <i class="fas fa-filter"></i> Apply Filters
                </button>
                <a href="destinations.php" class="clear-filters">Clear</a>
            </form>
        </section>

        <!-- Featured Tours (only show if no filters applied) -->
        <?php if (empty($currentFilters) && !empty($featuredTours)): ?>
        <section class="featured-section">
            <h2 class="section-title"><i class="fas fa-star"></i> Featured Destinations</h2>
            <div class="tours-grid">
                <?php foreach ($featuredTours as $tour): ?>
                    <?php include __DIR__ . '/partials/tour-card.php'; ?>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <!-- All Tours -->
        <section class="all-tours-section">
            <h2 class="section-title">
                <?php if (!empty($currentFilters)): ?>
                    <i class="fas fa-search"></i> Search Results (<?php echo count($tours); ?>)
                <?php else: ?>
                    <i class="fas fa-compass"></i> All Tour Packages
                <?php endif; ?>
            </h2>

            <?php if (empty($tours)): ?>
                <div class="no-results">
                    <i class="fas fa-search"></i>
                    <h3>No tours found</h3>
                    <p>Try adjusting your filters or search criteria</p>
                    <a href="destinations.php" class="filter-btn" style="display: inline-block; margin-top: 20px;">
                        View All Tours
                    </a>
                </div>
            <?php else: ?>
                <div class="tours-grid">
                    <?php foreach ($tours as $tour): ?>
                        <div class="tour-card">
                            <div class="tour-image">
                                <img src="<?php echo htmlspecialchars($tour['image_url_1'] ?? '../images/default-tour.jpg'); ?>" 
                                     alt="<?php echo htmlspecialchars($tour['title']); ?>"
                                     onerror="this.src='../images/default-tour.jpg'">
                                <?php if ($tour['is_featured']): ?>
                                    <span class="tour-badge">Featured</span>
                                <?php endif; ?>
                                <div class="tour-rating">
                                    <i class="fas fa-star"></i>
                                    <span>4.5</span>
                                </div>
                            </div>
                            <div class="tour-content">
                                <h3 class="tour-title"><?php echo htmlspecialchars($tour['title']); ?></h3>
                                <p class="tour-description">
                                    <?php echo htmlspecialchars($tour['short_description'] ?? 'Experience an amazing adventure with this tour package.'); ?>
                                </p>
                                <div class="tour-meta">
                                    <span class="tour-meta-item">
                                        <i class="fas fa-clock"></i>
                                        <?php echo $tour['duration_days']; ?> Days
                                    </span>
                                    <span class="tour-meta-item">
                                        <i class="fas fa-users"></i>
                                        <?php echo $tour['min_travellers']; ?>-<?php echo $tour['max_travellers'] ?? '∞'; ?> People
                                    </span>
                                </div>
                                <div class="tour-footer">
                                    <div class="tour-price">
                                        <?php echo $tour['currency'] ?? 'BDT'; ?> <?php echo number_format($tour['base_price_per_person']); ?>
                                        <span>/person</span>
                                    </div>
                                    <div class="tour-actions">
                                        <a href="tour-details.php?tour=<?php echo base64url_encode('tour_' . $tour['id'] . '_et'); ?>" class="btn-view">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                        <a href="book-tour.php?tour=<?php echo base64url_encode('tour_' . $tour['id'] . '_et'); ?>" class="btn-book">
                                            <i class="fas fa-bookmark"></i> Book
                                        </a>
                                        <button type="button" class="btn-review" onclick="openReviewModal(<?php echo $tour['id']; ?>, '<?php echo htmlspecialchars(addslashes($tour['title'])); ?>')">
                                            <i class="fas fa-pen"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <!-- Review Modal -->
    <div class="modal-overlay" id="reviewModal">
        <div class="modal">
            <div class="modal-header">
                <h2><i class="fas fa-star"></i> Write a Review</h2>
                <button class="modal-close" onclick="closeReviewModal()">&times;</button>
            </div>
            <div class="modal-body">
                <p id="reviewTourTitle" style="color: var(--accent-color); font-weight: 600; margin-bottom: 20px;"></p>
                <form class="review-form" id="reviewForm" method="POST" action="destinations.php">
                    <input type="hidden" name="action" value="submit_review">
                    <input type="hidden" name="tour_id" id="reviewTourId">
                    
                    <div class="form-group">
                        <label>Your Rating *</label>
                        <div class="star-rating">
                            <input type="radio" name="rating" value="5" id="star5" required>
                            <label for="star5"><i class="fas fa-star"></i></label>
                            <input type="radio" name="rating" value="4" id="star4">
                            <label for="star4"><i class="fas fa-star"></i></label>
                            <input type="radio" name="rating" value="3" id="star3">
                            <label for="star3"><i class="fas fa-star"></i></label>
                            <input type="radio" name="rating" value="2" id="star2">
                            <label for="star2"><i class="fas fa-star"></i></label>
                            <input type="radio" name="rating" value="1" id="star1">
                            <label for="star1"><i class="fas fa-star"></i></label>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="reviewTitle">Review Title (Optional)</label>
                        <input type="text" name="title" id="reviewTitle" placeholder="Summarize your experience">
                    </div>

                    <div class="form-group">
                        <label for="reviewText">Your Review *</label>
                        <textarea name="review" id="reviewText" placeholder="Share your experience with this tour..." required minlength="10" maxlength="2000"></textarea>
                        <small style="color: #999;">Minimum 10 characters</small>
                    </div>

                    <button type="submit" class="submit-review-btn">
                        <i class="fas fa-paper-plane"></i> Submit Review
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer>
        <p>&copy; <?php echo date('Y'); ?> Easy Travel. All rights reserved.</p>
    </footer>

    <script>
        // Review Modal Functions
        function openReviewModal(tourId, tourTitle) {
            document.getElementById('reviewTourId').value = tourId;
            document.getElementById('reviewTourTitle').textContent = 'Reviewing: ' + tourTitle;
            document.getElementById('reviewModal').classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeReviewModal() {
            document.getElementById('reviewModal').classList.remove('active');
            document.body.style.overflow = '';
            // Reset form
            document.getElementById('reviewForm').reset();
        }

        // Close modal on overlay click
        document.getElementById('reviewModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeReviewModal();
            }
        });

        // Close modal on escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeReviewModal();
            }
        });

        // Form validation
        document.getElementById('reviewForm').addEventListener('submit', function(e) {
            const rating = document.querySelector('input[name="rating"]:checked');
            const review = document.getElementById('reviewText').value.trim();

            if (!rating) {
                e.preventDefault();
                alert('Please select a rating');
                return;
            }

            if (review.length < 10) {
                e.preventDefault();
                alert('Please write a review with at least 10 characters');
                return;
            }
        });

        // Auto-hide alerts after 5 seconds
        document.querySelectorAll('.alert').forEach(function(alert) {
            setTimeout(function() {
                alert.style.opacity = '0';
                setTimeout(function() {
                    alert.remove();
                }, 300);
            }, 5000);
        });

        // Mobile Menu Toggle
        function toggleMobileMenu() {
            const navbar = document.querySelector('.navbar');
            const toggle = document.querySelector('.mobile-toggle i');
            navbar.classList.toggle('active');
            toggle.classList.toggle('fa-bars');
            toggle.classList.toggle('fa-times');
        }

        // Close mobile menu when clicking on a link
        document.querySelectorAll('.navbar a').forEach(link => {
            link.addEventListener('click', function() {
                const navbar = document.querySelector('.navbar');
                const toggle = document.querySelector('.mobile-toggle i');
                if (navbar.classList.contains('active')) {
                    navbar.classList.remove('active');
                    toggle.classList.add('fa-bars');
                    toggle.classList.remove('fa-times');
                }
            });
        });
    </script>
    
    <?php include __DIR__ . '/../chatbot-widget.php'; ?>
</body>
</html>
