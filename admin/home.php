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
    
    // Get statistics
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'customer'");
    $totalCustomers = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM tour_packages WHERE status = 'active'");
    $totalTours = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM tour_bookings");
    $totalBookings = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
    
    // Calculate total revenue
    $stmt = $pdo->query("SELECT SUM(total_price) as revenue FROM tour_bookings WHERE status != 'CANCELLED'");
    $totalRevenue = $stmt->fetch(PDO::FETCH_ASSOC)['revenue'] ?? 0;
    
    // Get recent tours
    $stmt = $pdo->prepare("SELECT * FROM tour_packages ORDER BY created_at DESC LIMIT 5");
    $stmt->execute();
    $recentTours = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get recent bookings
    $stmt = $pdo->prepare("SELECT tb.*, tp.title as tour_title, u.name as customer_name 
                           FROM tour_bookings tb 
                           LEFT JOIN tour_packages tp ON tb.tour_package_id = tp.id 
                           LEFT JOIN users u ON tb.user_id = u.id 
                           ORDER BY tb.created_at DESC LIMIT 5");
    $stmt->execute();
    $recentBookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    $error = "Database error: " . $e->getMessage();
    $totalCustomers = 0;
    $totalTours = 0;
    $totalBookings = 0;
    $totalRevenue = 0;
    $recentTours = [];
    $recentBookings = [];
}

$adminName = $_SESSION['user']['name'] ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <title>Admin Dashboard - Easy Travel</title>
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
        
        .user-info {
            display: flex;
            flex-direction: column;
        }
        
        .user-info .name {
            font-size: 13px;
            font-weight: 600;
            color: var(--secondary-color);
        }
        
        .user-info .role {
            font-size: 11px;
            color: #888;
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
        
        .dropdown-menu.show {
            display: block;
        }
        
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
        
        .dropdown-menu a:hover {
            background: #f8f9fa;
        }
        
        .dropdown-menu a i {
            width: 18px;
            color: #888;
        }
        
        .dropdown-menu a.logout {
            color: var(--danger-color);
            border-top: 1px solid #eee;
        }
        
        .dropdown-menu a.logout i {
            color: var(--danger-color);
        }

        /* Main Content */
        .main-content {
            max-width: 1400px;
            margin: 0 auto;
            padding: 30px 20px;
        }

        /* Page Header */
        .page-header {
            margin-bottom: 30px;
        }
        
        .page-header h1 {
            font-size: 28px;
            font-weight: 700;
            color: var(--secondary-color);
            margin-bottom: 5px;
        }
        
        .page-header p {
            color: #888;
            font-size: 14px;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: var(--card-bg);
            border-radius: 16px;
            padding: 24px;
            display: flex;
            align-items: center;
            gap: 20px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.04);
            transition: all 0.3s ease;
            border: 1px solid rgba(0,0,0,0.04);
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
            flex-shrink: 0;
        }
        
        .stat-icon.customers { background: linear-gradient(135deg, #667eea, #764ba2); }
        .stat-icon.tours { background: linear-gradient(135deg, #f093fb, #f5576c); }
        .stat-icon.bookings { background: linear-gradient(135deg, #4facfe, #00f2fe); }
        .stat-icon.revenue { background: linear-gradient(135deg, #43e97b, #38f9d7); }
        
        .stat-info h3 {
            font-size: 28px;
            font-weight: 700;
            color: var(--secondary-color);
            margin-bottom: 4px;
        }
        
        .stat-info p {
            font-size: 13px;
            color: #888;
            font-weight: 500;
        }

        /* Section */
        .section-title {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
        }
        
        .section-title h2 {
            font-size: 20px;
            font-weight: 600;
            color: var(--secondary-color);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .section-title h2 i {
            color: var(--accent-color);
        }
        
        .btn-view-all {
            font-size: 13px;
            color: var(--accent-color);
            text-decoration: none;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 5px;
            transition: all 0.2s;
        }
        
        .btn-view-all:hover {
            color: var(--primary-color);
        }

        /* Content Grid */
        .content-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
            margin-bottom: 30px;
        }
        
        @media (max-width: 992px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
        }
        
        .content-card {
            background: var(--card-bg);
            border-radius: 16px;
            padding: 25px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.04);
            border: 1px solid rgba(0,0,0,0.04);
        }

        /* Tour List */
        .tour-list {
            list-style: none;
        }
        
        .tour-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .tour-item:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }
        
        .tour-item:first-child {
            padding-top: 0;
        }
        
        .tour-thumb {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            background: linear-gradient(135deg, var(--accent-color), var(--primary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 18px;
            flex-shrink: 0;
            overflow: hidden;
        }
        
        .tour-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .tour-details {
            flex: 1;
            min-width: 0;
        }
        
        .tour-details h4 {
            font-size: 14px;
            font-weight: 600;
            color: var(--secondary-color);
            margin-bottom: 4px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .tour-details p {
            font-size: 12px;
            color: #888;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .tour-details p i {
            color: var(--accent-color);
        }
        
        .tour-status {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }
        
        .tour-status.active {
            background: #dcfce7;
            color: #166534;
        }
        
        .tour-status.inactive {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .tour-actions {
            display: flex;
            gap: 8px;
        }
        
        .btn-icon {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s;
        }
        
        .btn-icon.edit {
            background: #eff6ff;
            color: var(--info-color);
        }
        
        .btn-icon.edit:hover {
            background: var(--info-color);
            color: white;
        }
        
        .btn-icon.delete {
            background: #fef2f2;
            color: var(--danger-color);
        }
        
        .btn-icon.delete:hover {
            background: var(--danger-color);
            color: white;
        }

        /* Booking List */
        .booking-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .booking-item:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }
        
        .booking-item:first-child {
            padding-top: 0;
        }
        
        .booking-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: linear-gradient(135deg, #f093fb, #f5576c);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 16px;
            flex-shrink: 0;
        }
        
        .booking-details {
            flex: 1;
        }
        
        .booking-details h4 {
            font-size: 14px;
            font-weight: 600;
            color: var(--secondary-color);
            margin-bottom: 4px;
        }
        
        .booking-details p {
            font-size: 12px;
            color: #888;
        }
        
        .booking-amount {
            font-size: 14px;
            font-weight: 600;
            color: var(--success-color);
        }

        /* Quick Actions */
        .quick-actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .quick-action-card {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 20px;
            border-radius: 16px;
            color: white;
            text-decoration: none;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .quick-action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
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
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 4px;
        }
        
        .quick-action-content p {
            font-size: 12px;
            opacity: 0.9;
            margin: 0;
        }
        
        .quick-action-arrow {
            opacity: 0.7;
            transition: transform 0.3s;
        }
        
        .quick-action-card:hover .quick-action-arrow {
            transform: translateX(5px);
            opacity: 1;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #888;
        }
        
        .empty-state i {
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.3;
        }
        
        .empty-state p {
            font-size: 14px;
        }
        
        .empty-state a {
            color: var(--accent-color);
            text-decoration: none;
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
        
        footer a {
            color: var(--accent-color);
            text-decoration: none;
            margin: 0 10px;
        }
        
        footer a:hover {
            color: var(--primary-color);
        }
        
        /* Mobile Toggle */
        .mobile-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--text-color);
            cursor: pointer;
            padding: 5px;
        }

        /* Responsive */
        @media (max-width: 992px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 768px) {
            header {
                padding: 0 15px;
                height: 60px;
            }
            
            .logo img {
                height: 35px;
            }
            
            .logo span:not(.admin-badge) {
                display: none;
            }
            
            .navbar {
                display: none;
                position: fixed;
                top: 60px;
                left: 0;
                right: 0;
                background: white;
                padding: 15px;
                box-shadow: 0 10px 30px rgba(0,0,0,0.1);
                z-index: 999;
            }
            
            .navbar.active {
                display: block;
            }
            
            .navbar ul {
                display: flex;
                flex-direction: column;
                gap: 5px;
            }
            
            .navbar li a {
                display: flex;
                padding: 12px 15px;
                border-radius: 8px;
            }
            
            .mobile-toggle {
                display: block;
            }
            
            .user-menu {
                display: none;
            }
            
            .user-info {
                display: none;
            }
            
            .page-header h1 {
                font-size: 20px;
            }
            
            .stat-card {
                padding: 18px;
            }
            
            .stat-info h3 {
                font-size: 22px;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .main-content {
                padding: 20px 15px;
            }
            
            .content-grid {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 480px) {
            .stat-card {
                padding: 15px;
                gap: 12px;
            }
            
            .stat-icon {
                width: 50px;
                height: 50px;
                font-size: 20px;
            }
            
            .stat-info h3 {
                font-size: 20px;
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
        
        <nav class="navbar" id="navbar">
            <ul>
                <li><a href="home.php" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="manage-tours.php"><i class="fas fa-map-marked-alt"></i> Tours</a></li>
                <li><a href="#customers"><i class="fas fa-users"></i> Customers</a></li>
                <li><a href="manage-bookings.php"><i class="fas fa-ticket-alt"></i> Bookings</a></li>
            </ul>
        </nav>
        
        <button class="mobile-toggle" id="mobileToggle">
            <i class="fas fa-bars"></i>
        </button>
        
        <div class="user-menu">
            <div class="user-trigger" onclick="toggleDropdown()">
                <div class="user-avatar"><?php echo strtoupper(substr($adminName, 0, 1)); ?></div>
                <div class="user-info">
                    <span class="name"><?php echo htmlspecialchars($adminName); ?></span>
                    <span class="role">Administrator</span>
                </div>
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
            <h1>👋 Welcome back, <?php echo htmlspecialchars(explode(' ', $adminName)[0]); ?>!</h1>
            <p>Here's what's happening with your business today.</p>
        </div>

        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon customers">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo number_format($totalCustomers); ?></h3>
                    <p>Total Customers</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon tours">
                    <i class="fas fa-map-marked-alt"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo number_format($totalTours); ?></h3>
                    <p>Active Tours</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon bookings">
                    <i class="fas fa-ticket-alt"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo number_format($totalBookings); ?></h3>
                    <p>Total Bookings</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon revenue">
                    <i class="fas fa-bangladeshi-taka-sign"></i>
                </div>
                <div class="stat-info">
                    <h3>৳<?php echo number_format($totalRevenue); ?></h3>
                    <p>Total Revenue</p>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="section-title">
            <h2><i class="fas fa-bolt"></i> Quick Actions</h2>
        </div>
        
        <div class="quick-actions-grid">
            <a href="add-tour.php" class="quick-action-card" style="background: linear-gradient(135deg, #667eea, #764ba2);">
                <div class="quick-action-icon">
                    <i class="fas fa-plus"></i>
                </div>
                <div class="quick-action-content">
                    <h4>Add New Tour</h4>
                    <p>Create a new tour package</p>
                </div>
                <i class="fas fa-chevron-right quick-action-arrow"></i>
            </a>
            
            <a href="manage-tours.php" class="quick-action-card" style="background: linear-gradient(135deg, #f093fb, #f5576c);">
                <div class="quick-action-icon">
                    <i class="fas fa-edit"></i>
                </div>
                <div class="quick-action-content">
                    <h4>Manage Tours</h4>
                    <p>Edit or delete tour packages</p>
                </div>
                <i class="fas fa-chevron-right quick-action-arrow"></i>
            </a>
            
            <a href="#bookings" class="quick-action-card" style="background: linear-gradient(135deg, #4facfe, #00f2fe);">
                <div class="quick-action-icon">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="quick-action-content">
                    <h4>View Bookings</h4>
                    <p>Manage all bookings</p>
                </div>
                <i class="fas fa-chevron-right quick-action-arrow"></i>
            </a>
            
            <a href="#reports" class="quick-action-card" style="background: linear-gradient(135deg, #43e97b, #38f9d7);">
                <div class="quick-action-icon">
                    <i class="fas fa-chart-bar"></i>
                </div>
                <div class="quick-action-content">
                    <h4>View Reports</h4>
                    <p>Analytics & insights</p>
                </div>
                <i class="fas fa-chevron-right quick-action-arrow"></i>
            </a>
        </div>

        <!-- Content Grid -->
        <div class="content-grid">
            <!-- Recent Tours -->
            <div class="content-card">
                <div class="section-title">
                    <h2><i class="fas fa-route"></i> Recent Tours</h2>
                    <a href="manage-tours.php" class="btn-view-all">View All <i class="fas fa-arrow-right"></i></a>
                </div>
                
                <?php if (!empty($recentTours)): ?>
                    <ul class="tour-list">
                        <?php foreach ($recentTours as $tour): ?>
                            <li class="tour-item">
                                <div class="tour-thumb">
                                    <?php if (!empty($tour['image_url_1'])): ?>
                                        <img src="<?php echo htmlspecialchars($tour['image_url_1']); ?>" alt="">
                                    <?php else: ?>
                                        <i class="fas fa-mountain"></i>
                                    <?php endif; ?>
                                </div>
                                <div class="tour-details">
                                    <h4><?php echo htmlspecialchars($tour['title']); ?></h4>
                                    <p>
                                        <span><i class="fas fa-clock"></i> <?php echo $tour['duration_days']; ?> Days</span>
                                        <span><i class="fas fa-tag"></i> <?php echo $tour['currency'] . ' ' . number_format($tour['base_price_per_person']); ?></span>
                                    </p>
                                </div>
                                <span class="tour-status <?php echo $tour['status']; ?>"><?php echo ucfirst($tour['status']); ?></span>
                                <div class="tour-actions">
                                    <button class="btn-icon edit" onclick="editTour(<?php echo $tour['id']; ?>)" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn-icon delete" onclick="deleteTour(<?php echo $tour['id']; ?>)" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-map-marked-alt"></i>
                        <p>No tours available yet.<br><a href="add-tour.php">Add your first tour</a></p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Recent Bookings -->
            <div class="content-card">
                <div class="section-title">
                    <h2><i class="fas fa-ticket-alt"></i> Recent Bookings</h2>
                    <a href="#bookings" class="btn-view-all">View All <i class="fas fa-arrow-right"></i></a>
                </div>
                
                <?php if (!empty($recentBookings)): ?>
                    <div class="booking-list">
                        <?php foreach ($recentBookings as $booking): ?>
                            <div class="booking-item">
                                <div class="booking-avatar">
                                    <?php echo strtoupper(substr($booking['customer_name'] ?? 'G', 0, 1)); ?>
                                </div>
                                <div class="booking-details">
                                    <h4><?php echo htmlspecialchars($booking['customer_name'] ?? 'Guest'); ?></h4>
                                    <p><?php echo htmlspecialchars($booking['tour_title'] ?? 'Tour'); ?></p>
                                </div>
                                <span class="booking-amount">৳<?php echo number_format($booking['total_price'] ?? 0); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-ticket-alt"></i>
                        <p>No bookings yet.<br>Bookings will appear here.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer>
        <p>
            &copy; 2025 Easy Travel Admin Panel. All rights reserved.
            <a href="../about.html">About</a> |
            <a href="../contact.html">Support</a>
        </p>
    </footer>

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

        function deleteTour(tourId) {
            if (confirm('Are you sure you want to delete this tour? This action cannot be undone.')) {
                window.location.href = 'delete-tour.php?id=' + tourId;
            }
        }
    </script>
</body>
</html>
