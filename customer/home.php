<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'customer') {
    header('Location: ../login.html');
    exit;
}

// Load configuration
require_once __DIR__ . '/../config.local.php';

// Database configuration from config file
$host = DB_HOST;
$dbname = DB_NAME;
$username = DB_USER;
$password = DB_PASS;

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Handle search
    $searchQuery = '';
    $whereClause = "status = 'active'";
    if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
        $searchQuery = trim($_GET['search']);
        $whereClause .= " AND (title LIKE ? OR short_description LIKE ? OR full_description LIKE ?)";
    }
    
    // Get featured tours
    $stmt = $pdo->prepare("SELECT * FROM tour_packages WHERE status = 'active' AND is_featured = 1 LIMIT 3");
    $stmt->execute();
    $featuredTours = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get all active tours with optional search filter
    if ($searchQuery) {
        $searchParam = '%' . $searchQuery . '%';
        $stmt = $pdo->prepare("SELECT * FROM tour_packages WHERE " . $whereClause . " ORDER BY created_at DESC");
        $stmt->execute([$searchParam, $searchParam, $searchParam]);
    } else {
        $stmt = $pdo->prepare("SELECT * FROM tour_packages WHERE " . $whereClause . " ORDER BY created_at DESC LIMIT 6");
        $stmt->execute();
    }
    $allTours = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get customer profile
    $userId = $_SESSION['user']['id'];
    $stmt = $pdo->prepare("SELECT * FROM customer_profiles WHERE user_id = ?");
    $stmt->execute([$userId]);
    $customerProfile = $stmt->fetch(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>My Dashboard - Easy Travel</title>
    <link rel="stylesheet" href="../style.css?v=<?php echo time(); ?>">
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
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background-image: none !important;
            background-color: var(--bg-color) !important;
            color: var(--text-color);
            font-family: 'Poppins', -apple-system, BlinkMacSystemFont, sans-serif;
        }

        /* Modern Header */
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
        
        .navbar li a:hover {
            color: var(--primary-color);
            background: rgba(223, 105, 81, 0.08);
        }

        /* User Menu */
        .user-menu {
            position: relative;
            display: flex;
            align-items: center;
            gap: 10px;
            margin-left: 15px;
            padding-left: 15px;
            border-left: 1px solid #eee;
        }
        
        .user-avatar {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: linear-gradient(135deg, var(--primary-color), var(--accent-color));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        
        .user-avatar:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 12px rgba(223, 105, 81, 0.3);
        }

        .loyalty-badge {
            background: linear-gradient(135deg, #ffecd2, #fcb69f);
            color: #333;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .dropdown-menu {
            display: none;
            position: absolute;
            right: 0;
            top: 55px;
            background: white;
            min-width: 200px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.12);
            border-radius: 12px;
            overflow: hidden;
            z-index: 1000;
            border: 1px solid #f0f0f0;
        }
        
        .dropdown-menu.show {
            display: block;
            animation: slideDown 0.2s ease;
        }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .dropdown-menu a {
            display: flex;
            align-items: center;
            padding: 12px 18px;
            color: #444;
            text-decoration: none;
            font-size: 14px;
            transition: background 0.2s;
        }
        .dropdown-menu a:hover {
            background: #f8f9fa;
        }
        .dropdown-menu a i {
            margin-right: 12px;
            width: 16px;
            color: #999;
        }

        /* Welcome Banner */
        .welcome-banner {
            background: linear-gradient(135deg, var(--secondary-color) 0%, #2d3561 100%);
            color: white;
            padding: 40px 50px;
            border-radius: 20px;
            margin: 25px auto;
            max-width: 1200px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: relative;
            overflow: hidden;
        }
        
        .welcome-banner::before {
            content: '';
            position: absolute;
            right: -100px;
            top: -100px;
            width: 300px;
            height: 300px;
            background: rgba(255,255,255,0.03);
            border-radius: 50%;
        }
        
        .welcome-banner::after {
            content: '';
            position: absolute;
            right: 50px;
            bottom: -80px;
            width: 200px;
            height: 200px;
            background: rgba(223, 105, 81, 0.15);
            border-radius: 50%;
        }

        .welcome-text h2 {
            color: white;
            font-size: 28px;
            margin-bottom: 8px;
            font-weight: 600;
        }
        
        .welcome-text p {
            margin: 0;
            opacity: 0.8;
            font-size: 15px;
        }
        
        .welcome-icon {
            font-size: 80px;
            opacity: 0.15;
            position: relative;
            z-index: 1;
        }

        /* Tour Cards */
        .tours-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 25px;
            padding: 10px 0;
            align-items: stretch;
        }

        .tour-card {
            background: var(--card-bg);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0,0,0,0.06);
            transition: all 0.3s ease;
            border: 1px solid rgba(0,0,0,0.04);
            position: relative;
            display: flex;
            flex-direction: column;
            height: 100%;
        }

        .tour-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 40px rgba(0,0,0,0.12);
        }

        .tour-card-image {
            height: 180px;
            position: relative;
            background: linear-gradient(135deg, var(--accent-color), var(--primary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            flex-shrink: 0;
        }
        
        .tour-card-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.4s ease;
        }
        
        .tour-card:hover .tour-card-image img {
            transform: scale(1.08);
        }
        
        .tour-card-image i {
            font-size: 48px;
            color: white;
            opacity: 0.4;
        }

        .tour-card-content {
            padding: 20px;
            display: flex;
            flex-direction: column;
            flex: 1;
        }

        .tour-card-title {
            font-size: 16px;
            font-weight: 600;
            color: var(--secondary-color);
            margin-bottom: 8px;
            line-height: 1.4;
            height: 44px;
            overflow: hidden;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
        }
        
        .tour-card-description {
            font-size: 13px;
            color: #888;
            margin-bottom: 16px;
            line-height: 1.5;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            height: 40px;
            flex-shrink: 0;
        }

        .tour-card-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 14px;
            border-top: 1px solid #f0f0f0;
            margin-top: auto;
        }
        
        .tour-duration {
            display: flex;
            align-items: center;
            gap: 6px;
            color: #888;
            font-size: 13px;
        }
        
        .tour-duration i {
            color: var(--accent-color);
        }

        .tour-price {
            color: var(--primary-color);
            font-size: 20px;
            font-weight: 700;
        }
        
        .tour-price span {
            font-size: 12px;
            font-weight: 400;
            color: #999;
        }

        .book-btn {
            width: 100%;
            background: linear-gradient(135deg, var(--primary-color), #e07c5f);
            color: white;
            padding: 14px;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            font-size: 14px;
            margin-top: 16px;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .book-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(223, 105, 81, 0.35);
        }

        /* Quick Action Cards */
        .quick-action-card {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 20px;
            border-radius: 16px;
            color: white;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .quick-action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.2);
        }

        .quick-action-icon {
            width: 50px;
            height: 50px;
            background: rgba(255,255,255,0.2);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            flex-shrink: 0;
        }

        .quick-action-content {
            flex: 1;
        }

        .quick-action-content h4 {
            margin: 0 0 4px 0;
            font-size: 16px;
            font-weight: 600;
        }

        .quick-action-content p {
            margin: 0;
            font-size: 12px;
            opacity: 0.9;
        }

        .quick-action-arrow {
            opacity: 0.7;
            transition: all 0.3s;
        }

        .quick-action-card:hover .quick-action-arrow {
            opacity: 1;
            transform: translateX(5px);
        }

        /* Why Choose Us Cards */
        .why-card {
            text-align: center;
            padding: 25px 20px;
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
        }

        .why-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .why-icon {
            width: 60px;
            height: 60px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            color: white;
            font-size: 24px;
        }

        .why-card h4 {
            margin: 0 0 8px 0;
            color: var(--secondary-color);
            font-size: 16px;
        }

        .why-card p {
            margin: 0;
            color: #888;
            font-size: 13px;
            line-height: 1.5;
        }
        
        .featured-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            background: linear-gradient(135deg, #ffd700, #ffb347);
            color: #333;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            z-index: 2;
            display: flex;
            align-items: center;
            gap: 4px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.15);
        }

        /* Search Bar */
        .search-container {
            background: white;
            padding: 8px;
            border-radius: 14px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.06);
            display: flex;
            max-width: 550px;
            margin: 0 auto 35px;
            border: 1px solid #eee;
        }
        
        .search-input {
            border: none;
            padding: 14px 20px;
            flex: 1;
            font-size: 14px;
            outline: none;
            background: transparent;
        }
        
        .search-btn {
            background: var(--primary-color);
            color: white;
            border: none;
            padding: 14px 28px;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .search-btn:hover {
            background: #c5563f;
        }
        
        /* Section Title */
        .section-title {
            text-align: center;
            margin: 45px 0 30px;
        }
        .section-title h2 {
            font-size: 26px;
            color: var(--secondary-color);
            margin-bottom: 8px;
            font-weight: 600;
        }
        .section-title p {
            color: #888;
            font-size: 14px;
        }
        
        /* Services Cards */
        .services-card {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
        }
        
        .card {
            background: white;
            padding: 30px 20px;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.04);
            text-align: center;
            transition: all 0.3s;
            border: 1px solid #f0f0f0;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
        }
        
        .card img {
            width: 60px;
            height: 60px;
            margin-bottom: 15px;
        }
        
        .card h4 {
            color: var(--secondary-color);
            margin-bottom: 10px;
            font-size: 16px;
        }
        
        .card p {
            color: #888;
            font-size: 13px;
            line-height: 1.6;
        }
        
        /* Destination Cards */
        .destination-card {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0,0,0,0.04);
            transition: all 0.3s;
            border: 1px solid #f0f0f0;
        }
        
        .destination-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
        }
        
        .destination-card img {
            width: 100%;
            height: 180px;
            object-fit: cover;
        }
        
        .destination-card h4 {
            padding: 15px 20px 5px;
            color: var(--secondary-color);
            font-size: 16px;
        }
        
        .destination-card h4 span {
            color: var(--primary-color);
            font-weight: 700;
        }
        
        .destination-card p {
            padding: 0 20px 20px;
            color: #888;
            font-size: 13px;
            line-height: 1.5;
        }
        
        .category-title {
            text-align: center;
            margin-bottom: 35px;
        }
        
        .category-title h5 {
            color: var(--text-color);
            font-weight: 600;
            margin-bottom: 8px;
            font-size: 14px;
        }
        
        .category-title h3 {
            color: var(--secondary-color);
            font-size: 28px;
            font-weight: 600;
            margin: 0;
        }
        
        /* Footer */
        footer {
            background: white;
            padding: 25px 0;
            margin-top: 60px;
            border-top: 1px solid #eee;
        }
        
        footer p {
            text-align: center;
            color: #888;
            font-size: 13px;
        }
        
        footer a {
            color: var(--accent-color);
            text-decoration: none;
        }
        
        /* Mobile Menu Toggle */
        .mobile-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--text-color);
            cursor: pointer;
            padding: 5px;
        }
        
        /* Responsive Styles */
        @media (max-width: 992px) {
            .welcome-banner {
                flex-direction: column;
                text-align: center;
                padding: 30px 25px;
            }
            
            .welcome-icon {
                display: none;
            }
            
            .tours-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 768px) {
            header {
                padding: 0 15px;
                height: 60px;
            }
            
            header img {
                height: 35px;
            }
            
            .navbar {
                display: none;
                position: fixed;
                top: 60px;
                left: 0;
                right: 0;
                background: white;
                padding: 20px;
                box-shadow: 0 10px 30px rgba(0,0,0,0.1);
                z-index: 999;
            }
            
            .navbar.active {
                display: block;
            }
            
            .navbar ul {
                flex-direction: column;
                gap: 5px;
            }
            
            .navbar li a {
                display: block;
                padding: 12px 15px;
                border-radius: 8px;
            }
            
            .navbar li.user-menu {
                margin-top: 10px;
                padding-top: 15px;
                border-top: 1px solid #eee;
                border-left: none;
                padding-left: 0;
                margin-left: 0;
            }
            
            .mobile-toggle {
                display: block;
            }
            
            .welcome-banner {
                margin: 15px;
                padding: 25px 20px;
                border-radius: 16px;
            }
            
            .welcome-text h2 {
                font-size: 22px;
            }
            
            .tours-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            
            .search-container {
                margin: 0 15px 25px;
            }
            
            .section-title {
                margin: 30px 0 20px;
            }
            
            .section-title h2 {
                font-size: 20px;
            }
            
            .services-card {
                grid-template-columns: 1fr;
            }
            
            .user-menu {
                flex-direction: row;
                align-items: center;
            }
            
            .dropdown-menu {
                position: static;
                display: none;
                box-shadow: none;
                border: 1px solid #eee;
                margin-top: 10px;
            }
            
            .dropdown-menu.show {
                display: block;
            }
        }
        
        @media (max-width: 480px) {
            .hero-buttons {
                flex-direction: column;
            }
            
            .welcome-text h2 {
                font-size: 20px;
            }
            
            .tour-card-content {
                padding: 15px;
            }
        }
    </style>
</head>

<body>
    <!-- Header -->
    <header>
        <img src="../images/logo photo .png" alt="Easy Travel Logo">
        <nav class="navbar" id="navbar">
            <ul>
                <li><a href="home.php">Home</a></li>
                <li><a href="#tours">Tours</a></li>
                <li><a href="destinations.php">Destinations</a></li>
                <li><a href="my-bookings.php">My Bookings</a></li>
                <li class="user-menu">
                    <div class="user-avatar" onclick="toggleDropdown()">
                        <?php echo strtoupper(substr($_SESSION['user']['name'], 0, 1)); ?>
                    </div>
                    <span class="loyalty-badge">
                        <i class="fas fa-star"></i> <?php echo number_format($customerProfile['loyalty_points'] ?? 0); ?> pts
                    </span>
                    <div class="dropdown-menu" id="userDropdown">
                        <a href="profile.php"><i class="fas fa-user"></i> My Profile</a>
                        <a href="my-bookings.php"><i class="fas fa-ticket-alt"></i> My Bookings</a>
                        <a href="profile.php"><i class="fas fa-cog"></i> Settings</a>
                        <a href="#" onclick="logout()" style="color: #df6951;"><i class="fas fa-sign-out-alt"></i> Logout</a>
                    </div>
                </li>
            </ul>
        </nav>
        <button class="mobile-toggle" id="mobileToggle">
            <i class="fas fa-bars"></i>
        </button>
    </header>

    <!-- Featured Tours Section -->
    <section class="title-style" id="tours" style="max-width: 1200px; margin: 0 auto; padding: 20px;">
        <div class="section-title">
            <h2>⭐ Featured Tour Packages</h2>
            <p>Handpicked destinations for an unforgettable experience</p>
        </div>
        
        <div class="tour-grid">
            <?php if (!empty($featuredTours)): ?>
                <?php foreach ($featuredTours as $tour): ?>
                    <div class="tour-card">
                        <span class="featured-badge"><i class="fas fa-star"></i> Featured</span>
                        <div class="tour-card-image">
                            <?php if (!empty($tour['image_url_1'])): ?>
                                <img src="<?php echo htmlspecialchars($tour['image_url_1']); ?>" alt="<?php echo htmlspecialchars($tour['title']); ?>">
                            <?php else: ?>
                            <i class="fas fa-<?php 
                                if (strpos($tour['title'], 'Beach') !== false) echo 'umbrella-beach';
                                elseif (strpos($tour['title'], 'Hill') !== false || strpos($tour['title'], 'Mountain') !== false) echo 'mountain';
                                elseif (strpos($tour['title'], 'Island') !== false) echo 'water';
                                elseif (strpos($tour['title'], 'City') !== false) echo 'city';
                                elseif (strpos($tour['title'], 'Forest') !== false || strpos($tour['title'], 'Mangrove') !== false) echo 'tree';
                                else echo 'map-marked-alt';
                            ?>"></i>
                            <?php endif; ?>
                        </div>
                        <div class="tour-card-content">
                            <div class="tour-card-title"><?php echo htmlspecialchars($tour['title']); ?></div>
                            <div class="tour-card-description"><?php echo htmlspecialchars($tour['short_description']); ?></div>
                            <div class="tour-card-meta">
                                <div class="tour-duration">
                                    <i class="fas fa-clock"></i>
                                    <?php echo $tour['duration_days']; ?> Days
                                </div>
                                <div class="tour-price">
                                    <?php echo $tour['currency']; ?> <?php echo number_format($tour['base_price_per_person']); ?><span>/person</span>
                                </div>
                            </div>
                            <button class="book-btn" onclick="viewTourDetails(<?php echo $tour['id']; ?>)">
                                <i class="fas fa-arrow-right"></i> View Details
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="text-align: center; grid-column: 1/-1; color: #666;">No featured tours available at the moment.</p>
            <?php endif; ?>
        </div>
        
        <!-- View All Tours Button -->
        <div style="text-align: center; margin-top: 30px;">
            <a href="destinations.php" style="display: inline-flex; align-items: center; gap: 10px; background: linear-gradient(135deg, var(--secondary-color), #2a3580); color: white; padding: 14px 35px; border-radius: 30px; text-decoration: none; font-weight: 600; font-size: 15px; transition: all 0.3s; box-shadow: 0 4px 15px rgba(24, 30, 75, 0.3);">
                <i class="fas fa-globe-asia"></i> Explore All Destinations
                <i class="fas fa-arrow-right" style="font-size: 12px;"></i>
            </a>
        </div>
    </section>

    <!-- Quick Actions Section -->
    <section style="max-width: 1200px; margin: 50px auto; padding: 20px;">
        <div class="section-title">
            <h2>⚡ Quick Actions</h2>
            <p>Everything you need at your fingertips</p>
        </div>
        
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
            <!-- My Bookings -->
            <a href="my-bookings.php" class="quick-action-card" style="background: linear-gradient(135deg, #667eea, #764ba2); text-decoration: none;">
                <div class="quick-action-icon">
                    <i class="fas fa-ticket-alt"></i>
                </div>
                <div class="quick-action-content">
                    <h4>My Bookings</h4>
                    <p>View and manage your reservations</p>
                </div>
                <i class="fas fa-chevron-right quick-action-arrow"></i>
            </a>
            
            <!-- Browse Tours -->
            <a href="destinations.php" class="quick-action-card" style="background: linear-gradient(135deg, #f093fb, #f5576c); text-decoration: none;">
                <div class="quick-action-icon">
                    <i class="fas fa-map-marked-alt"></i>
                </div>
                <div class="quick-action-content">
                    <h4>Browse Tours</h4>
                    <p>Discover amazing destinations</p>
                </div>
                <i class="fas fa-chevron-right quick-action-arrow"></i>
            </a>
            
            <!-- My Profile -->
            <a href="profile.php" class="quick-action-card" style="background: linear-gradient(135deg, #4facfe, #00f2fe); text-decoration: none;">
                <div class="quick-action-icon">
                    <i class="fas fa-user-circle"></i>
                </div>
                <div class="quick-action-content">
                    <h4>My Profile</h4>
                    <p>Update your account settings</p>
                </div>
                <i class="fas fa-chevron-right quick-action-arrow"></i>
            </a>
            
            <!-- Get Support -->
            <a href="../contact.html" class="quick-action-card" style="background: linear-gradient(135deg, #fa709a, #fee140); text-decoration: none;">
                <div class="quick-action-icon">
                    <i class="fas fa-headset"></i>
                </div>
                <div class="quick-action-content">
                    <h4>Get Support</h4>
                    <p>24/7 customer assistance</p>
                </div>
                <i class="fas fa-chevron-right quick-action-arrow"></i>
            </a>
        </div>
    </section>

    <!-- Why Choose Us Section -->
    <section style="max-width: 1200px; margin: 50px auto; padding: 40px; background: linear-gradient(135deg, #f8f9ff, #fff5f5); border-radius: 24px;">
        <div class="section-title">
            <h2>✨ Why Travel With Us</h2>
            <p>We make your journey unforgettable</p>
        </div>
        
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 30px; margin-top: 30px;">
            <div class="why-card">
                <div class="why-icon" style="background: linear-gradient(135deg, #667eea, #764ba2);">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <h4>Safe & Secure</h4>
                <p>Your safety is our top priority with trusted partners</p>
            </div>
            
            <div class="why-card">
                <div class="why-icon" style="background: linear-gradient(135deg, #f093fb, #f5576c);">
                    <i class="fas fa-hand-holding-usd"></i>
                </div>
                <h4>Best Prices</h4>
                <p>Guaranteed lowest prices with no hidden charges</p>
            </div>
            
            <div class="why-card">
                <div class="why-icon" style="background: linear-gradient(135deg, #4facfe, #00f2fe);">
                    <i class="fas fa-clock"></i>
                </div>
                <h4>24/7 Support</h4>
                <p>Round-the-clock assistance for all your needs</p>
            </div>
            
            <div class="why-card">
                <div class="why-icon" style="background: linear-gradient(135deg, #fa709a, #fee140);">
                    <i class="fas fa-star"></i>
                </div>
                <h4>Top Rated</h4>
                <p>Trusted by thousands of happy travelers</p>
            </div>
        </div>
    </section>

    <!-- Services Section (Kept for reference) -->
    <section class="title-style" style="max-width: 1200px; margin: 50px auto; padding: 20px;">
        <div class="section-title">
            <h2>📋 Our Services</h2>
            <p>Everything you need for a perfect trip</p>
        </div>
        <div class="services-card">
            <div class="card">
                <img src="../images/calculated weather.png" alt="Calculated Weather Icon">
                <a href="../calculated-weather.html"><h4>Weather Forecast</h4></a>
                <p>Get accurate weather forecasts for your travel destinations.</p>
            </div>
            <div class="card">
                <img src="../images/flights.png" alt="Best Flights Icon">
                <a href="../flights.html"><h4>Flight Booking</h4></a>
                <p>Find the best flight deals for your next adventure.</p>
            </div>
            <div class="card">
                <img src="../images/local event.png" alt="Local Events Icon">
                <a href="../localevents.html"><h4>Local Events</h4></a>
                <p>Discover exciting local events at your destination.</p>
            </div>
            <div class="card">
                <img src="../images/customization.png" alt="Customization Icon">
                <a href="../customization.html"><h4>Custom Packages</h4></a>
                <p>Customize your travel experience to match your preferences.</p>
            </div>
        </div>
    </section>

    <!-- Top Destinations Section -->
    <section class="title-style" style="max-width: 1200px; margin: 50px auto 100px; padding: 20px;">
        <div class="category-title">
            <h5>Top Selling</h5>
            <h3>Top Destinations</h3>
        </div>
        <div class="services-card">
            <div class="destination-card">
                <a href="../Rome,italy.html"><img src="../images/dest1.jpeg" alt="Rome, Italy"></a>
                <h4>Rome, Italy <span>$5,420</span></h4>
                <p>Explore ancient history and stunning architecture in the Eternal City.</p>
            </div>
            <div class="destination-card">
                <a href="../London,UK.html"><img src="../images/dest2.jpg" alt="London, UK"></a>
                <h4>London, UK <span>$4,200</span></h4>
                <p>Experience the perfect blend of history and modern culture.</p>
            </div>
            <div class="destination-card">
                <a href="../Europe.html"><img src="../images/dest3.jpeg" alt="Europe Tour"></a>
                <h4>Full Europe <span>$15,300</span></h4>
                <p>Discover multiple European destinations in one amazing journey.</p>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer style="background: #f8f9fa; padding: 30px 0; margin-top: 50px; border-top: 1px solid #e0e0e0;">
        <div style="max-width: 1200px; margin: 0 auto; text-align: center;">
            <p style="color: #666; margin: 0; font-size: 14px;">
                &copy; 2025 Easy Travel. All rights reserved. | 
                <a href="../about.html" style="color: #667eea; text-decoration: none; margin: 0 10px;">About</a> | 
                <a href="../contact.html" style="color: #667eea; text-decoration: none; margin: 0 10px;">Contact</a> | 
                <a href="../faq.html" style="color: #667eea; text-decoration: none; margin: 0 10px;">Help</a>
            </p>
        </div>
    </footer>

    <script src="controllers/customerController.js"></script>
    <script>
        // Mobile menu toggle
        const mobileToggle = document.getElementById('mobileToggle');
        const navbar = document.getElementById('navbar');
        
        if (mobileToggle) {
            mobileToggle.addEventListener('click', function() {
                navbar.classList.toggle('active');
                const icon = this.querySelector('i');
                if (navbar.classList.contains('active')) {
                    icon.classList.remove('fa-bars');
                    icon.classList.add('fa-times');
                } else {
                    icon.classList.remove('fa-times');
                    icon.classList.add('fa-bars');
                }
            });
        }
        
        function toggleDropdown() {
            const dropdown = document.getElementById('userDropdown');
            dropdown.classList.toggle('show');
        }

        // Close dropdown when clicking outside
        window.onclick = function(event) {
            if (!event.target.matches('.user-avatar')) {
                const dropdown = document.getElementById('userDropdown');
                if (dropdown.classList.contains('show')) {
                    dropdown.classList.remove('show');
                }
            }
        }

        function logout() {
            if (confirm('Are you sure you want to logout?')) {
                localStorage.removeItem('user');
                localStorage.removeItem('token');
                localStorage.removeItem('role');
                window.location.href = '../index.html';
            }
        }

        function viewTourDetails(tourId) {
            // Navigate to tour details page
            window.location.href = 'tour-details.php?id=' + tourId;
        }

        // Smooth scroll for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
    </script>

    <?php include 'chatbot-widget.php'; ?>
</body>
</html>
