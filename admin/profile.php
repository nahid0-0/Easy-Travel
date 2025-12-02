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

$successMessage = '';
$errorMessage = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Handle profile update
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
        if ($_POST['action'] === 'update_profile') {
            $name = trim($_POST['name'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            
            if (!empty($name)) {
                try {
                    // Try with phone first
                    $stmt = $pdo->prepare("UPDATE users SET name = ?, phone = ? WHERE id = ?");
                    $stmt->execute([$name, $phone, $_SESSION['user']['id']]);
                } catch (PDOException $e) {
                    // If phone column doesn't exist, update without it
                    if (strpos($e->getMessage(), 'phone') !== false) {
                        $stmt = $pdo->prepare("UPDATE users SET name = ? WHERE id = ?");
                        $stmt->execute([$name, $_SESSION['user']['id']]);
                    } else {
                        throw $e;
                    }
                }
                $_SESSION['user']['name'] = $name;
                $successMessage = 'Profile updated successfully!';
            }
        } elseif ($_POST['action'] === 'change_password') {
            $currentPassword = $_POST['current_password'] ?? '';
            $newPassword = $_POST['new_password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';
            
            // Verify current password
            $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['user']['id']]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!password_verify($currentPassword, $user['password'])) {
                $errorMessage = 'Current password is incorrect';
            } elseif ($newPassword !== $confirmPassword) {
                $errorMessage = 'New passwords do not match';
            } elseif (strlen($newPassword) < 6) {
                $errorMessage = 'Password must be at least 6 characters';
            } else {
                $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([$hashedPassword, $_SESSION['user']['id']]);
                $successMessage = 'Password changed successfully!';
            }
        }
    }
    
    // Get admin profile
    $userId = $_SESSION['user']['id'];
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $profile = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get admin statistics
    $stats = [];
    
    // Total tours managed
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM tour_packages");
    $stats['total_tours'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Total bookings
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM tour_bookings");
    $stats['total_bookings'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Pending approvals
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM tour_bookings WHERE status = 'PENDING_CONFIRMATION'");
    $stats['pending_approvals'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Total revenue
    $stmt = $pdo->query("SELECT COALESCE(SUM(total_price), 0) as total FROM tour_bookings WHERE status = 'CONFIRMED'");
    $stats['total_revenue'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
} catch(PDOException $e) {
    $errorMessage = "Database error: " . $e->getMessage();
}

$adminName = $_SESSION['user']['name'] ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <title>My Profile - Easy Travel Admin</title>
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
        
        html, body {
            overflow-x: hidden;
            width: 100%;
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
            justify-content: space-between;
            align-items: center;
            height: 70px;
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
        }
        
        .logo img {
            height: 45px;
            width: auto;
        }
        
        .logo span {
            font-size: 22px;
            font-weight: 700;
            color: var(--secondary-color);
        }
        
        .logo .admin-badge {
            background: var(--primary-color);
            color: white;
            font-size: 10px;
            padding: 3px 8px;
            border-radius: 4px;
            font-weight: 600;
        }
        
        .navbar ul {
            display: flex;
            list-style: none;
            gap: 8px;
        }
        
        .navbar ul li a {
            text-decoration: none;
            color: var(--text-color);
            font-weight: 500;
            font-size: 14px;
            padding: 10px 18px;
            border-radius: 8px;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .navbar ul li a:hover {
            background: #f0f0f0;
            color: var(--secondary-color);
        }
        
        .navbar ul li a.active {
            background: var(--secondary-color);
            color: white;
        }

        .user-menu {
            position: relative;
        }
        
        .user-trigger {
            display: flex;
            align-items: center;
            gap: 12px;
            cursor: pointer;
            padding: 8px 12px;
            border-radius: 12px;
            transition: all 0.2s;
        }
        
        .user-trigger:hover {
            background: #f5f5f5;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--accent-color), var(--primary-color));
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
        
        .dropdown-menu a.logout {
            color: var(--danger-color);
            border-top: 1px solid #eee;
        }

        /* Main Content */
        .main-content {
            max-width: 1200px;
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

        /* Alert Messages */
        .alert {
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 14px;
            font-weight: 500;
        }
        
        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }
        
        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        /* Profile Grid */
        .profile-grid {
            display: grid;
            grid-template-columns: 350px 1fr;
            gap: 25px;
            max-width: 100%;
        }

        @media (max-width: 968px) {
            .profile-grid {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 480px) {
            .profile-grid {
                gap: 15px;
            }
        }

        /* Profile Card */
        .profile-card {
            background: var(--card-bg);
            border-radius: 20px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.06);
            overflow: hidden;
        }

        .profile-cover {
            height: 120px;
            background: linear-gradient(135deg, var(--accent-color) 0%, var(--primary-color) 100%);
            position: relative;
        }

        .profile-avatar-wrapper {
            position: absolute;
            bottom: -50px;
            left: 50%;
            transform: translateX(-50%);
        }

        .profile-avatar-large {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--secondary-color), var(--accent-color));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 40px;
            font-weight: 700;
            border: 4px solid white;
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
        }

        .profile-body {
            padding: 60px 25px 25px;
            text-align: center;
        }

        .profile-name {
            font-size: 22px;
            font-weight: 700;
            color: var(--secondary-color);
            margin-bottom: 5px;
        }

        .profile-role {
            color: #888;
            font-size: 14px;
            margin-bottom: 15px;
        }

        .profile-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            background: #d1fae5;
            color: #065f46;
        }

        .profile-badge i {
            font-size: 10px;
        }

        .profile-stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-top: 25px;
            padding-top: 25px;
            border-top: 1px solid #eee;
        }

        .profile-stat {
            text-align: center;
        }

        .profile-stat-value {
            font-size: 24px;
            font-weight: 700;
            color: var(--secondary-color);
        }

        .profile-stat-label {
            font-size: 12px;
            color: #888;
            margin-top: 3px;
        }

        .profile-contact {
            margin-top: 25px;
            padding-top: 25px;
            border-top: 1px solid #eee;
        }

        .contact-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 0;
            color: var(--text-color);
            font-size: 14px;
        }

        .contact-item i {
            width: 35px;
            height: 35px;
            background: #f0f0f0;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--accent-color);
        }

        /* Settings Panel */
        .settings-panel {
            background: var(--card-bg);
            border-radius: 20px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.06);
            overflow: hidden;
            max-width: 100%;
        }

        .settings-tabs {
            display: flex;
            border-bottom: 1px solid #eee;
            padding: 0 25px;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        .settings-tab {
            padding: 18px 25px;
            font-size: 14px;
            font-weight: 600;
            color: #888;
            cursor: pointer;
            border-bottom: 3px solid transparent;
            margin-bottom: -1px;
            transition: all 0.2s;
            white-space: nowrap;
        }

        .settings-tab:hover {
            color: var(--secondary-color);
        }

        .settings-tab.active {
            color: var(--accent-color);
            border-bottom-color: var(--accent-color);
        }

        .settings-content {
            padding: 30px 25px;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        .form-section {
            margin-bottom: 30px;
        }

        .form-section:last-child {
            margin-bottom: 0;
        }

        .form-section-title {
            font-size: 16px;
            font-weight: 600;
            color: var(--secondary-color);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-section-title i {
            color: var(--accent-color);
        }

        .form-row {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 20px;
        }

        @media (max-width: 600px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: var(--secondary-color);
            margin-bottom: 8px;
        }

        .form-group input {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #eee;
            border-radius: 12px;
            font-size: 14px;
            font-family: inherit;
            transition: all 0.2s;
            background: #fafafa;
        }

        .form-group input:focus {
            outline: none;
            border-color: var(--accent-color);
            background: white;
        }

        .form-group input:disabled {
            background: #f0f0f0;
            color: #888;
            cursor: not-allowed;
        }

        .form-help {
            font-size: 12px;
            color: #888;
            margin-top: 6px;
        }

        .btn {
            padding: 14px 28px;
            border: none;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            font-family: inherit;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--accent-color), var(--primary-color));
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.35);
        }

        .btn-secondary {
            background: #f0f0f0;
            color: var(--text-color);
        }

        .btn-secondary:hover {
            background: #e0e0e0;
        }

        .btn-danger {
            background: var(--danger-color);
            color: white;
        }

        .btn-danger:hover {
            background: #dc2626;
        }

        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            padding-top: 25px;
            border-top: 1px solid #eee;
            flex-wrap: wrap;
        }
        
        @media (max-width: 480px) {
            .form-actions {
                flex-direction: column;
            }
            
            .form-actions .btn {
                width: 100%;
                justify-content: center;
            }
        }

        /* Activity Section */
        .activity-section {
            margin-top: 25px;
        }

        .activity-item {
            display: flex;
            gap: 15px;
            padding: 15px 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .activity-icon.green {
            background: #d1fae5;
            color: var(--success-color);
        }

        .activity-icon.blue {
            background: #dbeafe;
            color: var(--info-color);
        }

        .activity-icon.orange {
            background: #fef3c7;
            color: var(--warning-color);
        }

        .activity-content {
            flex: 1;
        }

        .activity-title {
            font-size: 14px;
            font-weight: 500;
            color: var(--secondary-color);
            margin-bottom: 3px;
        }

        .activity-time {
            font-size: 12px;
            color: #888;
        }

        /* Quick Stats Cards */
        .quick-stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-top: 25px;
        }

        @media (max-width: 768px) {
            .quick-stats {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        .quick-stat-card {
            background: linear-gradient(135deg, #f8f9fa, #fff);
            border-radius: 12px;
            padding: 18px;
            text-align: center;
            border: 1px solid #eee;
        }

        .quick-stat-card i {
            font-size: 24px;
            margin-bottom: 10px;
        }

        .quick-stat-card.tours i { color: var(--accent-color); }
        .quick-stat-card.bookings i { color: var(--success-color); }
        .quick-stat-card.pending i { color: var(--warning-color); }
        .quick-stat-card.revenue i { color: var(--primary-color); }

        .quick-stat-value {
            font-size: 20px;
            font-weight: 700;
            color: var(--secondary-color);
        }

        .quick-stat-label {
            font-size: 11px;
            color: #888;
            margin-top: 3px;
        }

        /* Footer */
        footer {
            background: var(--card-bg);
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
            header {
                padding: 0 15px;
            }

            .mobile-toggle {
                display: block;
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
            
            .page-header h1 {
                font-size: 22px;
            }

            .main-content {
                padding: 20px 15px;
            }
            
            .profile-grid {
                grid-template-columns: 1fr;
            }
            
            .profile-cover {
                height: 100px;
            }
            
            .settings-tabs {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .user-menu {
                display: none;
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
            .profile-card .avatar {
                width: 80px;
                height: 80px;
                font-size: 28px;
            }

            input, select {
                font-size: 16px; /* Prevent iOS zoom */
            }
            
            .main-content {
                padding: 15px 10px;
            }
            
            .page-header h1 {
                font-size: 20px;
            }
            
            .page-header p {
                font-size: 13px;
            }
            
            .settings-tabs {
                padding: 0 10px;
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
            
            .settings-tab {
                padding: 14px 15px;
                font-size: 12px;
                white-space: nowrap;
            }
            
            .settings-content {
                padding: 20px 15px;
            }
            
            .form-section-title {
                font-size: 14px;
            }
            
            .form-group input {
                padding: 12px 14px;
            }
            
            .quick-stats {
                grid-template-columns: 1fr 1fr;
                gap: 10px;
            }
            
            .quick-stat-card {
                padding: 12px;
            }
            
            .quick-stat-value {
                font-size: 16px;
            }
            
            .quick-stat-label {
                font-size: 10px;
            }
            
            .profile-stats {
                flex-direction: column;
                gap: 15px;
            }
            
            .profile-name {
                font-size: 18px;
            }
            
            .profile-body {
                padding: 15px;
            }
            
            .btn {
                padding: 12px 18px;
                font-size: 13px;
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
                <li><a href="manage-tours.php"><i class="fas fa-map-marked-alt"></i> Tours</a></li>
                <li><a href="#customers"><i class="fas fa-users"></i> Customers</a></li>
                <li><a href="manage-bookings.php"><i class="fas fa-ticket-alt"></i> Bookings</a></li>
            </ul>
        </nav>
        
        <div class="user-menu">
            <div class="user-trigger" onclick="toggleDropdown()">
                <div class="user-avatar"><?php echo strtoupper(substr($adminName, 0, 1)); ?></div>
            </div>
            <div class="dropdown-menu" id="userDropdown">
                <a href="profile.php" class="active"><i class="fas fa-user-circle"></i> My Profile</a>
                <a href="#settings"><i class="fas fa-cog"></i> Settings</a>
                <a href="logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Page Header -->
        <div class="page-header">
            <h1>👤 My Profile</h1>
            <p>Manage your account settings and preferences</p>
        </div>

        <!-- Alert Messages -->
        <?php if ($successMessage): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo $successMessage; ?>
            </div>
        <?php endif; ?>

        <?php if ($errorMessage): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $errorMessage; ?>
            </div>
        <?php endif; ?>

        <!-- Profile Grid -->
        <div class="profile-grid">
            <!-- Left Column - Profile Card -->
            <div>
                <div class="profile-card">
                    <div class="profile-cover"></div>
                    <div class="profile-avatar-wrapper">
                        <div class="profile-avatar-large">
                            <?php echo strtoupper(substr($profile['name'] ?? 'A', 0, 1)); ?>
                        </div>
                    </div>
                    <div class="profile-body">
                        <h2 class="profile-name"><?php echo htmlspecialchars($profile['name'] ?? 'Admin'); ?></h2>
                        <p class="profile-role">System Administrator</p>
                        <span class="profile-badge">
                            <i class="fas fa-circle"></i> Active
                        </span>

                        <div class="profile-stats">
                            <div class="profile-stat">
                                <div class="profile-stat-value"><?php echo number_format($stats['total_tours'] ?? 0); ?></div>
                                <div class="profile-stat-label">Tours Managed</div>
                            </div>
                            <div class="profile-stat">
                                <div class="profile-stat-value"><?php echo number_format($stats['total_bookings'] ?? 0); ?></div>
                                <div class="profile-stat-label">Bookings</div>
                            </div>
                        </div>

                        <div class="profile-contact">
                            <div class="contact-item">
                                <i class="fas fa-envelope"></i>
                                <span><?php echo htmlspecialchars($profile['email'] ?? 'admin@easytravel.com'); ?></span>
                            </div>
                            <div class="contact-item">
                                <i class="fas fa-phone"></i>
                                <span><?php echo htmlspecialchars($profile['phone'] ?? 'Not provided'); ?></span>
                            </div>
                            <div class="contact-item">
                                <i class="fas fa-calendar"></i>
                                <span>Joined <?php echo isset($profile['created_at']) ? date('M d, Y', strtotime($profile['created_at'])) : 'N/A'; ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Stats -->
                <div class="quick-stats">
                    <div class="quick-stat-card tours">
                        <i class="fas fa-map-marked-alt"></i>
                        <div class="quick-stat-value"><?php echo number_format($stats['total_tours'] ?? 0); ?></div>
                        <div class="quick-stat-label">Tours</div>
                    </div>
                    <div class="quick-stat-card bookings">
                        <i class="fas fa-ticket-alt"></i>
                        <div class="quick-stat-value"><?php echo number_format($stats['total_bookings'] ?? 0); ?></div>
                        <div class="quick-stat-label">Bookings</div>
                    </div>
                    <div class="quick-stat-card pending">
                        <i class="fas fa-clock"></i>
                        <div class="quick-stat-value"><?php echo number_format($stats['pending_approvals'] ?? 0); ?></div>
                        <div class="quick-stat-label">Pending</div>
                    </div>
                    <div class="quick-stat-card revenue">
                        <i class="fas fa-bangladeshi-taka-sign"></i>
                        <div class="quick-stat-value"><?php echo number_format($stats['total_revenue'] ?? 0); ?></div>
                        <div class="quick-stat-label">Revenue</div>
                    </div>
                </div>
            </div>

            <!-- Right Column - Settings Panel -->
            <div class="settings-panel">
                <div class="settings-tabs">
                    <div class="settings-tab active" onclick="switchTab('profile')">
                        <i class="fas fa-user"></i> Edit Profile
                    </div>
                    <div class="settings-tab" onclick="switchTab('security')">
                        <i class="fas fa-lock"></i> Security
                    </div>
                    <div class="settings-tab" onclick="switchTab('activity')">
                        <i class="fas fa-history"></i> Activity
                    </div>
                </div>

                <div class="settings-content">
                    <!-- Edit Profile Tab -->
                    <div id="profile-tab" class="tab-content active">
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="update_profile">
                            
                            <div class="form-section">
                                <h3 class="form-section-title">
                                    <i class="fas fa-user-circle"></i> Personal Information
                                </h3>
                                
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="name">Full Name</label>
                                        <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($profile['name'] ?? ''); ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="email">Email Address</label>
                                        <input type="email" id="email" value="<?php echo htmlspecialchars($profile['email'] ?? ''); ?>" disabled>
                                        <p class="form-help">Email cannot be changed</p>
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="phone">Phone Number</label>
                                        <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($profile['phone'] ?? ''); ?>" placeholder="+880 1XXX-XXXXXX">
                                    </div>
                                    <div class="form-group">
                                        <label for="role">Role</label>
                                        <input type="text" id="role" value="Administrator" disabled>
                                    </div>
                                </div>
                            </div>

                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Save Changes
                                </button>
                                <button type="reset" class="btn btn-secondary">
                                    <i class="fas fa-undo"></i> Reset
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Security Tab -->
                    <div id="security-tab" class="tab-content">
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="change_password">
                            
                            <div class="form-section">
                                <h3 class="form-section-title">
                                    <i class="fas fa-key"></i> Change Password
                                </h3>
                                
                                <div class="form-group">
                                    <label for="current_password">Current Password</label>
                                    <input type="password" id="current_password" name="current_password" required>
                                </div>

                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="new_password">New Password</label>
                                        <input type="password" id="new_password" name="new_password" required minlength="6">
                                        <p class="form-help">Minimum 6 characters</p>
                                    </div>
                                    <div class="form-group">
                                        <label for="confirm_password">Confirm New Password</label>
                                        <input type="password" id="confirm_password" name="confirm_password" required>
                                    </div>
                                </div>
                            </div>

                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-lock"></i> Update Password
                                </button>
                            </div>
                        </form>

                        <div class="form-section" style="margin-top: 40px;">
                            <h3 class="form-section-title">
                                <i class="fas fa-shield-alt"></i> Account Security
                            </h3>
                            
                            <div class="activity-item">
                                <div class="activity-icon green">
                                    <i class="fas fa-check"></i>
                                </div>
                                <div class="activity-content">
                                    <div class="activity-title">Password last changed</div>
                                    <div class="activity-time">More than 30 days ago</div>
                                </div>
                            </div>
                            <div class="activity-item">
                                <div class="activity-icon blue">
                                    <i class="fas fa-globe"></i>
                                </div>
                                <div class="activity-content">
                                    <div class="activity-title">Last login location</div>
                                    <div class="activity-time">Dhaka, Bangladesh</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Activity Tab -->
                    <div id="activity-tab" class="tab-content">
                        <div class="form-section">
                            <h3 class="form-section-title">
                                <i class="fas fa-clock"></i> Recent Activity
                            </h3>
                            
                            <div class="activity-section">
                                <div class="activity-item">
                                    <div class="activity-icon green">
                                        <i class="fas fa-sign-in-alt"></i>
                                    </div>
                                    <div class="activity-content">
                                        <div class="activity-title">Logged in to dashboard</div>
                                        <div class="activity-time">Just now</div>
                                    </div>
                                </div>
                                <div class="activity-item">
                                    <div class="activity-icon blue">
                                        <i class="fas fa-check-circle"></i>
                                    </div>
                                    <div class="activity-content">
                                        <div class="activity-title">Approved booking #ET241130ABC</div>
                                        <div class="activity-time">2 hours ago</div>
                                    </div>
                                </div>
                                <div class="activity-item">
                                    <div class="activity-icon orange">
                                        <i class="fas fa-plus"></i>
                                    </div>
                                    <div class="activity-content">
                                        <div class="activity-title">Created new tour package</div>
                                        <div class="activity-time">Yesterday at 3:45 PM</div>
                                    </div>
                                </div>
                                <div class="activity-item">
                                    <div class="activity-icon green">
                                        <i class="fas fa-edit"></i>
                                    </div>
                                    <div class="activity-content">
                                        <div class="activity-title">Updated profile information</div>
                                        <div class="activity-time">2 days ago</div>
                                    </div>
                                </div>
                                <div class="activity-item">
                                    <div class="activity-icon blue">
                                        <i class="fas fa-user-plus"></i>
                                    </div>
                                    <div class="activity-content">
                                        <div class="activity-title">Account created</div>
                                        <div class="activity-time"><?php echo isset($profile['created_at']) ? date('M d, Y', strtotime($profile['created_at'])) : 'N/A'; ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer>
        <p>&copy; <?php echo date('Y'); ?> Easy Travel. Admin Panel v2.0</p>
    </footer>

    <script>
        function toggleDropdown() {
            document.getElementById('userDropdown').classList.toggle('show');
        }

        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.user-menu')) {
                document.getElementById('userDropdown').classList.remove('show');
            }
        });

        function switchTab(tabName) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            document.querySelectorAll('.settings-tab').forEach(tab => {
                tab.classList.remove('active');
            });

            // Show selected tab
            document.getElementById(tabName + '-tab').classList.add('active');
            event.target.closest('.settings-tab').classList.add('active');
        }

        // Auto-hide alerts after 5 seconds
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                alert.style.opacity = '0';
                alert.style.transition = 'opacity 0.5s';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);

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
