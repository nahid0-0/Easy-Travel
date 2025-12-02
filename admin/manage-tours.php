<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'admin') {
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
    
    // Handle search and filter
    $searchQuery = '';
    $statusFilter = $_GET['status'] ?? 'all';
    $whereConditions = [];
    $params = [];
    
    if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
        $searchQuery = trim($_GET['search']);
        $whereConditions[] = "(title LIKE ? OR short_description LIKE ?)";
        $params[] = '%' . $searchQuery . '%';
        $params[] = '%' . $searchQuery . '%';
    }
    
    if ($statusFilter !== 'all') {
        $whereConditions[] = "status = ?";
        $params[] = $statusFilter;
    }
    
    $whereClause = !empty($whereConditions) ? ' WHERE ' . implode(' AND ', $whereConditions) : '';
    
    // Get tours
    $stmt = $pdo->prepare("SELECT * FROM tour_packages" . $whereClause . " ORDER BY created_at DESC");
    $stmt->execute($params);
    $tours = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get counts for filters
    $totalAll = $pdo->query("SELECT COUNT(*) FROM tour_packages")->fetchColumn();
    $totalActive = $pdo->query("SELECT COUNT(*) FROM tour_packages WHERE status = 'active'")->fetchColumn();
    $totalInactive = $pdo->query("SELECT COUNT(*) FROM tour_packages WHERE status = 'inactive'")->fetchColumn();
    $totalDraft = $pdo->query("SELECT COUNT(*) FROM tour_packages WHERE status = 'draft'")->fetchColumn();
    
} catch(PDOException $e) {
    $error = "Database error: " . $e->getMessage();
    $tours = [];
}

$adminName = $_SESSION['user']['name'] ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <title>Manage Tours - Easy Travel Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="shortcut icon" href="../images/logo photo .png" type="image/x-icon">
    <style>
        :root {
            --primary-color: #df6951;
            --secondary-color: #181e4b;
            --accent-color: #667eea;
            --text-color: #5e6282;
            --bg-color: #f8f9fa;
            --card-bg: #ffffff;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --info-color: #3b82f6;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background-color: var(--bg-color);
            color: var(--text-color);
            font-family: 'Poppins', -apple-system, BlinkMacSystemFont, sans-serif;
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
        
        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
        }
        
        .logo img {
            height: 42px;
            width: auto;
        }
        
        .logo span {
            font-size: 20px;
            font-weight: 700;
            color: var(--secondary-color);
        }
        
        .logo .admin-badge {
            background: linear-gradient(135deg, var(--primary-color), #e07c5f);
            color: white;
            font-size: 10px;
            padding: 3px 8px;
            border-radius: 20px;
            font-weight: 600;
        }
        
        .navbar ul {
            display: flex;
            align-items: center;
            list-style: none;
            gap: 5px;
        }
        
        .navbar li a {
            text-decoration: none;
            color: var(--text-color);
            font-size: 14px;
            font-weight: 500;
            padding: 10px 18px;
            border-radius: 8px;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        
        .navbar li a:hover {
            background: #f0f0f0;
            color: var(--secondary-color);
        }
        
        .navbar li a.active {
            background: linear-gradient(135deg, var(--primary-color), #e07c5f);
            color: white;
        }
        
        /* User Menu */
        .user-menu {
            position: relative;
        }
        
        .user-trigger {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            padding: 6px 12px;
            border-radius: 30px;
            transition: all 0.2s;
            background: #f8f9fa;
        }
        
        .user-trigger:hover {
            background: #eee;
        }
        
        .user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--accent-color), #764ba2);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 14px;
        }
        
        .dropdown-menu {
            display: none;
            position: absolute;
            right: 0;
            top: calc(100% + 10px);
            background: white;
            min-width: 200px;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.12);
            overflow: hidden;
            z-index: 1000;
        }
        
        .dropdown-menu.show { display: block; }
        
        .dropdown-menu a {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 18px;
            color: var(--text-color);
            text-decoration: none;
            font-size: 14px;
            transition: all 0.2s;
        }
        
        .dropdown-menu a:hover { background: #f8f9fa; }
        .dropdown-menu a i { width: 18px; color: #888; }
        .dropdown-menu a.logout { color: var(--danger-color); border-top: 1px solid #eee; }
        .dropdown-menu a.logout i { color: var(--danger-color); }

        /* Main Content */
        .main-content {
            max-width: 1400px;
            margin: 0 auto;
            padding: 30px 20px;
        }

        /* Page Header */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 20px;
        }
        
        .page-header-left h1 {
            font-size: 26px;
            font-weight: 700;
            color: var(--secondary-color);
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .page-header-left h1 i {
            color: var(--accent-color);
        }
        
        .page-header-left p {
            color: #888;
            font-size: 14px;
        }
        
        .btn-add-tour {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: linear-gradient(135deg, var(--accent-color), #764ba2);
            color: white;
            padding: 14px 28px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }
        
        .btn-add-tour:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
        }

        /* Filter Bar */
        .filter-bar {
            background: var(--card-bg);
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.04);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }
        
        .filter-tabs {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        
        .filter-tab {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 500;
            text-decoration: none;
            color: var(--text-color);
            background: #f0f0f0;
            transition: all 0.2s;
        }
        
        .filter-tab:hover {
            background: #e0e0e0;
        }
        
        .filter-tab.active {
            background: var(--secondary-color);
            color: white;
        }
        
        .filter-tab .count {
            background: rgba(0,0,0,0.1);
            padding: 2px 8px;
            border-radius: 20px;
            font-size: 11px;
        }
        
        .filter-tab.active .count {
            background: rgba(255,255,255,0.2);
        }
        
        .search-box {
            display: flex;
            gap: 10px;
        }
        
        .search-input {
            padding: 12px 18px;
            border: 2px solid #eee;
            border-radius: 10px;
            font-size: 14px;
            width: 280px;
            transition: all 0.2s;
            font-family: inherit;
        }
        
        .search-input:focus {
            outline: none;
            border-color: var(--accent-color);
        }
        
        .search-btn {
            padding: 12px 20px;
            background: var(--secondary-color);
            color: white;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.2s;
        }
        
        .search-btn:hover {
            background: #2a3580;
        }
        
        .clear-btn {
            padding: 12px 16px;
            background: #f0f0f0;
            color: #666;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            text-decoration: none;
            display: flex;
            align-items: center;
            transition: all 0.2s;
        }
        
        .clear-btn:hover {
            background: #e0e0e0;
        }

        /* Search Result Info */
        .search-info {
            background: linear-gradient(135deg, #e0e7ff, #f0e6ff);
            color: var(--secondary-color);
            padding: 14px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
        }
        
        .search-info i {
            color: var(--accent-color);
        }

        /* Success Alert */
        .alert-success {
            background: linear-gradient(135deg, #dcfce7, #d1fae5);
            color: #166534;
            padding: 16px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
            font-weight: 500;
        }

        /* Tours Grid */
        .tours-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 20px;
        }
        
        .tour-card {
            background: var(--card-bg);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0,0,0,0.04);
            transition: all 0.3s;
            border: 1px solid rgba(0,0,0,0.04);
        }
        
        .tour-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
        }
        
        .tour-card-image {
            height: 180px;
            position: relative;
            background: linear-gradient(135deg, var(--accent-color), var(--primary-color));
            overflow: hidden;
        }
        
        .tour-card-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.4s;
        }
        
        .tour-card:hover .tour-card-image img {
            transform: scale(1.05);
        }
        
        .tour-card-image .placeholder-icon {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 48px;
            color: white;
            opacity: 0.4;
        }
        
        .tour-badges {
            position: absolute;
            top: 12px;
            left: 12px;
            display: flex;
            gap: 8px;
        }
        
        .badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }
        
        .badge-active { background: var(--success-color); color: white; }
        .badge-inactive { background: var(--danger-color); color: white; }
        .badge-draft { background: var(--warning-color); color: white; }
        .badge-featured { background: linear-gradient(135deg, #ffd700, #ffaa00); color: #333; }
        
        .tour-id {
            position: absolute;
            top: 12px;
            right: 12px;
            background: rgba(0,0,0,0.5);
            color: white;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 500;
        }
        
        .tour-card-content {
            padding: 20px;
        }
        
        .tour-card-title {
            font-size: 16px;
            font-weight: 600;
            color: var(--secondary-color);
            margin-bottom: 8px;
            line-height: 1.4;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .tour-card-desc {
            font-size: 13px;
            color: #888;
            margin-bottom: 15px;
            line-height: 1.5;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .tour-card-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 15px;
            border-top: 1px solid #f0f0f0;
            margin-bottom: 15px;
        }
        
        .tour-meta-item {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 13px;
            color: #666;
        }
        
        .tour-meta-item i {
            color: var(--accent-color);
        }
        
        .tour-price {
            font-size: 18px;
            font-weight: 700;
            color: var(--primary-color);
        }
        
        .tour-price span {
            font-size: 12px;
            font-weight: 400;
            color: #888;
        }
        
        .tour-card-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn-action {
            flex: 1;
            padding: 12px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            transition: all 0.2s;
            font-family: inherit;
        }
        
        .btn-edit {
            background: #eff6ff;
            color: var(--info-color);
        }
        
        .btn-edit:hover {
            background: var(--info-color);
            color: white;
        }
        
        .btn-view {
            background: #f0fdf4;
            color: var(--success-color);
        }
        
        .btn-view:hover {
            background: var(--success-color);
            color: white;
        }
        
        .btn-delete {
            background: #fef2f2;
            color: var(--danger-color);
        }
        
        .btn-delete:hover {
            background: var(--danger-color);
            color: white;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 80px 20px;
            background: var(--card-bg);
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.04);
        }
        
        .empty-state i {
            font-size: 64px;
            color: #ddd;
            margin-bottom: 20px;
        }
        
        .empty-state h3 {
            font-size: 20px;
            color: var(--secondary-color);
            margin-bottom: 10px;
        }
        
        .empty-state p {
            color: #888;
            margin-bottom: 25px;
        }
        
        .empty-state a {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: var(--accent-color);
            color: white;
            padding: 12px 25px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.2s;
        }
        
        .empty-state a:hover {
            background: #5568d3;
        }

        /* Footer */
        footer {
            background: #f8f9fa;
            padding: 25px 0;
            margin-top: 50px;
            border-top: 1px solid #e0e0e0;
            text-align: center;
        }
        
        footer p {
            color: #888;
            font-size: 13px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .filter-bar {
                flex-direction: column;
                align-items: stretch;
            }
            
            .search-box {
                flex-direction: column;
            }
            
            .search-input {
                width: 100%;
            }
            
            .tours-grid {
                grid-template-columns: 1fr;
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

            .logo span {
                display: none;
            }

            .navbar {
                position: fixed;
                top: 60px;
                left: 0;
                right: 0;
                background: #fff;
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

            .main-content {
                padding: 20px 15px;
            }

            .btn-add-tour {
                width: 100%;
                justify-content: center;
                margin-top: 15px;
            }
        }

        /* Mobile Toggle Button */
        .mobile-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 24px;
            color: #333;
            cursor: pointer;
            padding: 10px;
            z-index: 1001;
        }

        @media (max-width: 480px) {
            .page-header h1 {
                font-size: 20px;
            }

            .tour-card-title {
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
        <a href="home.php" class="logo">
            <img src="../images/logo photo .png" alt="Easy Travel">
            <span>Easy Travel</span>
            <span class="admin-badge">ADMIN</span>
        </a>
        
        <button class="mobile-toggle" onclick="toggleMobileMenu()">
            <i class="fas fa-bars"></i>
        </button>
        
        <nav class="navbar">
            <ul>
                <li><a href="home.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="manage-tours.php" class="active"><i class="fas fa-map-marked-alt"></i> Tours</a></li>
                <li><a href="#customers"><i class="fas fa-users"></i> Customers</a></li>
                <li><a href="manage-bookings.php"><i class="fas fa-ticket-alt"></i> Bookings</a></li>
            </ul>
        </nav>
        
        <div class="user-menu">
            <div class="user-trigger" onclick="toggleDropdown()">
                <div class="user-avatar"><?php echo strtoupper(substr($adminName, 0, 1)); ?></div>
                <i class="fas fa-chevron-down" style="font-size: 12px; color: #888;"></i>
            </div>
            <div class="dropdown-menu" id="userDropdown">
                <a href="profile.php"><i class="fas fa-user-circle"></i> My Profile</a>
                <a href="#settings"><i class="fas fa-cog"></i> Settings</a>
                <a href="#" onclick="logout()" class="logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Page Header -->
        <div class="page-header">
            <div class="page-header-left">
                <h1><i class="fas fa-map-marked-alt"></i> Manage Tours</h1>
                <p>Create, edit and manage all your tour packages</p>
            </div>
            <a href="add-tour.php" class="btn-add-tour">
                <i class="fas fa-plus"></i> Add New Tour
            </a>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert-success">
                <i class="fas fa-check-circle"></i> Tour package saved successfully!
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['deleted'])): ?>
            <div class="alert-success" style="background: linear-gradient(135deg, #fef2f2, #fee2e2); color: #991b1b;">
                <i class="fas fa-trash"></i> Tour package deleted successfully!
            </div>
        <?php endif; ?>

        <!-- Filter Bar -->
        <div class="filter-bar">
            <div class="filter-tabs">
                <a href="?status=all" class="filter-tab <?php echo $statusFilter === 'all' ? 'active' : ''; ?>">
                    <i class="fas fa-layer-group"></i> All
                    <span class="count"><?php echo $totalAll; ?></span>
                </a>
                <a href="?status=active" class="filter-tab <?php echo $statusFilter === 'active' ? 'active' : ''; ?>">
                    <i class="fas fa-check-circle"></i> Active
                    <span class="count"><?php echo $totalActive; ?></span>
                </a>
                <a href="?status=inactive" class="filter-tab <?php echo $statusFilter === 'inactive' ? 'active' : ''; ?>">
                    <i class="fas fa-pause-circle"></i> Inactive
                    <span class="count"><?php echo $totalInactive; ?></span>
                </a>
                <a href="?status=draft" class="filter-tab <?php echo $statusFilter === 'draft' ? 'active' : ''; ?>">
                    <i class="fas fa-file-alt"></i> Draft
                    <span class="count"><?php echo $totalDraft; ?></span>
                </a>
            </div>
            
            <form method="GET" class="search-box">
                <input type="hidden" name="status" value="<?php echo htmlspecialchars($statusFilter); ?>">
                <input type="text" name="search" class="search-input" 
                       value="<?php echo htmlspecialchars($searchQuery); ?>" 
                       placeholder="Search tours...">
                <button type="submit" class="search-btn">
                    <i class="fas fa-search"></i>
                </button>
                <?php if (!empty($searchQuery)): ?>
                    <a href="?status=<?php echo $statusFilter; ?>" class="clear-btn">
                        <i class="fas fa-times"></i>
                    </a>
                <?php endif; ?>
            </form>
        </div>

        <?php if (!empty($searchQuery)): ?>
            <div class="search-info">
                <i class="fas fa-search"></i>
                Showing <?php echo count($tours); ?> result(s) for "<strong><?php echo htmlspecialchars($searchQuery); ?></strong>"
            </div>
        <?php endif; ?>

        <!-- Tours Grid -->
        <?php if (!empty($tours)): ?>
            <div class="tours-grid">
                <?php foreach ($tours as $tour): ?>
                    <div class="tour-card">
                        <div class="tour-card-image">
                            <?php if (!empty($tour['image_url_1'])): ?>
                                <img src="<?php echo htmlspecialchars($tour['image_url_1']); ?>" alt="<?php echo htmlspecialchars($tour['title']); ?>">
                            <?php else: ?>
                                <i class="fas fa-mountain placeholder-icon"></i>
                            <?php endif; ?>
                            
                            <div class="tour-badges">
                                <span class="badge badge-<?php echo $tour['status']; ?>">
                                    <?php echo ucfirst($tour['status']); ?>
                                </span>
                                <?php if ($tour['is_featured']): ?>
                                    <span class="badge badge-featured">
                                        <i class="fas fa-star"></i> Featured
                                    </span>
                                <?php endif; ?>
                            </div>
                            
                            <span class="tour-id">#<?php echo $tour['id']; ?></span>
                        </div>
                        
                        <div class="tour-card-content">
                            <h3 class="tour-card-title"><?php echo htmlspecialchars($tour['title']); ?></h3>
                            <p class="tour-card-desc"><?php echo htmlspecialchars($tour['short_description']); ?></p>
                            
                            <div class="tour-card-meta">
                                <div class="tour-meta-item">
                                    <i class="fas fa-clock"></i>
                                    <?php echo $tour['duration_days']; ?> Days
                                </div>
                                <div class="tour-price">
                                    <?php echo $tour['currency']; ?> <?php echo number_format($tour['base_price_per_person']); ?>
                                    <span>/person</span>
                                </div>
                            </div>
                            
                            <div class="tour-card-actions">
                                <button class="btn-action btn-edit" onclick="editTour(<?php echo $tour['id']; ?>)">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <button class="btn-action btn-view" onclick="viewTour(<?php echo $tour['id']; ?>)">
                                    <i class="fas fa-eye"></i> View
                                </button>
                                <button class="btn-action btn-delete" onclick="deleteTour(<?php echo $tour['id']; ?>, '<?php echo htmlspecialchars(addslashes($tour['title'])); ?>')">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-map-marked-alt"></i>
                <h3>No tours found</h3>
                <p>
                    <?php if (!empty($searchQuery)): ?>
                        No tours match your search criteria. Try a different search term.
                    <?php else: ?>
                        You haven't created any tour packages yet.
                    <?php endif; ?>
                </p>
                <a href="add-tour.php">
                    <i class="fas fa-plus"></i> Add Your First Tour
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <footer>
        <p>&copy; 2025 Easy Travel Admin Panel. All rights reserved.</p>
    </footer>

    <script>
        function toggleDropdown() {
            document.getElementById('userDropdown').classList.toggle('show');
        }

        window.onclick = function(event) {
            if (!event.target.closest('.user-menu')) {
                const dropdown = document.getElementById('userDropdown');
                if (dropdown.classList.contains('show')) {
                    dropdown.classList.remove('show');
                }
            }
        }

        function logout() {
            if (confirm('Are you sure you want to logout?')) {
                window.location.href = 'logout.php';
            }
        }

        function editTour(tourId) {
            window.location.href = 'edit-tour.php?id=' + tourId;
        }

        function viewTour(tourId) {
            window.open('../destination.php?tour=' + tourId, '_blank');
        }

        function deleteTour(tourId, title) {
            if (confirm('Are you sure you want to delete "' + title + '"?\n\nThis action cannot be undone.')) {
                window.location.href = 'delete-tour.php?id=' + tourId;
            }
        }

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
</body>
</html>
