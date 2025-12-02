<?php
/**
 * Customer Profile Page - Redesigned
 * Modern, clean profile management interface
 */

session_start();
if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'customer') {
    header('Location: ../login.html');
    exit;
}

// Load configuration
require_once __DIR__ . '/../config.local.php';

// Database connection from config file
$host = DB_HOST;
$dbname = DB_NAME;
$username = DB_USER;
$password = DB_PASS;

$success = null;
$error = null;

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $userId = $_SESSION['user']['id'];
    
    // Handle profile update
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
        // Update users table - use 'name' column (combine first and last name)
        $fullName = trim($_POST['first_name'] . ' ' . $_POST['last_name']);
        try {
            $userSql = "UPDATE users SET name = ? WHERE id = ?";
            $pdo->prepare($userSql)->execute([$fullName, $userId]);
        } catch (PDOException $e) {
            // Ignore if column doesn't exist
        }
        
        // Check if customer_profiles exists
        $checkStmt = $pdo->prepare("SELECT id FROM customer_profiles WHERE user_id = ?");
        $checkStmt->execute([$userId]);
        
        if ($checkStmt->fetch()) {
            // Update existing profile
            $profileSql = "UPDATE customer_profiles SET 
                date_of_birth = ?, gender = ?, 
                address_line1 = ?, address_line2 = ?, city = ?, state = ?, postal_code = ?, country = ?,
                passport_no = ?, passport_expiry = ?,
                preferred_language = ?, preferred_currency = ?
                WHERE user_id = ?";
        } else {
            // Insert new profile
            $profileSql = "INSERT INTO customer_profiles 
                (date_of_birth, gender, address_line1, address_line2, city, state, postal_code, country, passport_no, passport_expiry, preferred_language, preferred_currency, user_id)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        }
        
        $pdo->prepare($profileSql)->execute([
            $_POST['date_of_birth'] ?: null,
            $_POST['gender'] ?: null,
            $_POST['address_line1'] ?: null,
            $_POST['address_line2'] ?: null,
            $_POST['city'] ?: null,
            $_POST['state'] ?: null,
            $_POST['postal_code'] ?: null,
            $_POST['country'] ?: null,
            $_POST['passport_no'] ?: null,
            $_POST['passport_expiry'] ?: null,
            $_POST['preferred_language'] ?: 'en',
            $_POST['preferred_currency'] ?: 'BDT',
            $userId
        ]);
        
        // Update session
        $_SESSION['user']['name'] = $fullName;
        
        $success = "Profile updated successfully!";
    }
    
    // Get customer profile
    $stmt = $pdo->prepare("
        SELECT u.*, cp.* 
        FROM users u 
        LEFT JOIN customer_profiles cp ON u.id = cp.user_id 
        WHERE u.id = ?
    ");
    $stmt->execute([$userId]);
    $profile = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get booking stats
    $bookingStats = $pdo->prepare("
        SELECT 
            COUNT(*) as total_bookings,
            SUM(CASE WHEN status = 'COMPLETED' THEN 1 ELSE 0 END) as completed,
            SUM(CASE WHEN status = 'PENDING_CONFIRMATION' THEN 1 ELSE 0 END) as pending,
            COALESCE(SUM(total_price), 0) as total_spent
        FROM tour_bookings WHERE user_id = ?
    ");
    $bookingStats->execute([$userId]);
    $stats = $bookingStats->fetch(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}

// Generate initials from name
$nameParts = explode(' ', $profile['name'] ?? 'User');
$initials = strtoupper(substr($nameParts[0] ?? 'U', 0, 1) . substr($nameParts[1] ?? '', 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Easy Travel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="shortcut icon" href="../images/logo photo .png" type="image/x-icon">
    <style>
        :root {
            --primary: #df6951;
            --primary-dark: #c5563f;
            --secondary: #181e4b;
            --accent: #667eea;
            --accent-light: #818cf8;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --text: #374151;
            --text-light: #6b7280;
            --bg: #f3f4f6;
            --card: #ffffff;
            --border: #e5e7eb;
        }
        
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        html, body {
            overflow-x: hidden;
            width: 100%;
        }
        
        body {
            font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.6;
        }
        
        /* Header */
        .header {
            background: var(--card);
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            padding: 0 5%;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 65px;
        }
        
        .header img { height: 40px; }
        
        .nav-links {
            display: flex;
            gap: 8px;
        }
        
        .nav-link {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 10px 18px;
            color: var(--text-light);
            text-decoration: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s;
        }
        
        .nav-link:hover { background: var(--bg); color: var(--accent); }
        .nav-link.active { background: var(--accent); color: white; }
        
        /* Main Layout */
        .main-container {
            max-width: 1200px;
            margin: 90px auto 40px;
            padding: 0 20px;
            display: grid;
            grid-template-columns: 320px 1fr;
            gap: 25px;
        }
        
        /* Sidebar */
        .sidebar {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        
        .profile-card {
            background: var(--card);
            border-radius: 16px;
            padding: 30px;
            text-align: center;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
        }
        
        .avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--accent), #a855f7);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 36px;
            font-weight: 600;
            margin: 0 auto 16px;
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.3);
        }
        
        .profile-card h2 {
            font-size: 20px;
            color: var(--secondary);
            margin-bottom: 4px;
        }
        
        .profile-card .email {
            color: var(--text-light);
            font-size: 14px;
            margin-bottom: 16px;
        }
        
        .member-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: linear-gradient(135deg, #fbbf24, #f59e0b);
            color: #78350f;
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
        }
        
        .stats-card {
            background: var(--card);
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
        }
        
        .stats-card h3 {
            font-size: 14px;
            color: var(--text-light);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 16px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }
        
        .stat-item {
            text-align: center;
            padding: 16px;
            background: var(--bg);
            border-radius: 12px;
        }
        
        .stat-value {
            font-size: 24px;
            font-weight: 700;
            color: var(--secondary);
        }
        
        .stat-value.small {
            font-size: 16px;
        }
        
        .stat-label {
            font-size: 12px;
            color: var(--text-light);
            margin-top: 4px;
        }
        
        .quick-links {
            background: var(--card);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
        }
        
        .quick-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 16px 20px;
            color: var(--text);
            text-decoration: none;
            border-bottom: 1px solid var(--border);
            transition: all 0.2s;
        }
        
        .quick-link:last-child { border-bottom: none; }
        .quick-link:hover { background: var(--bg); padding-left: 24px; }
        
        .quick-link i {
            width: 20px;
            color: var(--accent);
        }
        
        /* Main Content */
        .main-content {
            display: flex;
            flex-direction: column;
            gap: 25px;
        }
        
        .content-card {
            background: var(--card);
            border-radius: 16px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .card-header {
            padding: 20px 25px;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .card-header h3 {
            font-size: 18px;
            color: var(--secondary);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .card-header h3 i { color: var(--primary); }
        
        .card-body { padding: 25px; }
        
        /* Alerts */
        .alert {
            padding: 14px 18px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 14px;
        }
        
        .alert-success { background: #d1fae5; color: #065f46; }
        .alert-error { background: #fee2e2; color: #991b1b; }
        
        /* Form Styles */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        
        .form-group.full { grid-column: span 2; }
        
        .form-label {
            font-size: 13px;
            font-weight: 600;
            color: var(--text);
        }
        
        .form-input {
            padding: 12px 16px;
            border: 2px solid var(--border);
            border-radius: 10px;
            font-size: 15px;
            transition: all 0.2s;
            font-family: inherit;
        }
        
        .form-input:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .form-input:disabled {
            background: var(--bg);
            cursor: not-allowed;
        }
        
        select.form-input {
            cursor: pointer;
        }
        
        /* Tabs */
        .tabs {
            display: flex;
            gap: 8px;
            padding: 0 25px;
            background: var(--bg);
            border-bottom: 1px solid var(--border);
        }
        
        .tab {
            padding: 16px 20px;
            font-size: 14px;
            font-weight: 500;
            color: var(--text-light);
            cursor: pointer;
            border-bottom: 2px solid transparent;
            margin-bottom: -1px;
            transition: all 0.2s;
        }
        
        .tab:hover { color: var(--accent); }
        .tab.active { 
            color: var(--accent); 
            border-bottom-color: var(--accent);
            background: var(--card);
        }
        
        .tab-content { display: none; }
        .tab-content.active { display: block; }
        
        /* Buttons */
        .btn {
            padding: 12px 24px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary), #e07c5f);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(223, 105, 81, 0.3);
        }
        
        .btn-secondary {
            background: var(--bg);
            color: var(--text);
        }
        
        .btn-secondary:hover { background: var(--border); }
        
        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            margin-top: 25px;
            padding-top: 25px;
            border-top: 1px solid var(--border);
        }
        
        /* Security Section */
        .security-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 0;
            border-bottom: 1px solid var(--border);
        }
        
        .security-item:last-child { border-bottom: none; }
        
        .security-info h4 {
            font-size: 15px;
            color: var(--secondary);
            margin-bottom: 4px;
        }
        
        .security-info p {
            font-size: 13px;
            color: var(--text-light);
        }
        
        .btn-outline {
            background: transparent;
            border: 2px solid var(--border);
            color: var(--text);
            padding: 10px 20px;
        }
        
        .btn-outline:hover {
            border-color: var(--accent);
            color: var(--accent);
        }
        
        /* Responsive */
        @media (max-width: 900px) {
            .main-container {
                grid-template-columns: 1fr;
                margin-top: 80px;
            }
            
            .form-grid { grid-template-columns: 1fr; }
            .form-group.full { grid-column: span 1; }
            
            .sidebar { order: -1; }
        }
        
        @media (max-width: 600px) {
            .header { padding: 0 15px; }
            .nav-links { gap: 4px; }
            .nav-link { padding: 8px 12px; font-size: 13px; }
            .nav-link span { display: none; }
            .tabs { overflow-x: auto; -webkit-overflow-scrolling: touch; }
            .tab { white-space: nowrap; padding: 14px 16px; font-size: 13px; }

            .mobile-toggle {
                display: block;
            }

            .nav-links {
                position: fixed;
                top: 65px;
                left: 0;
                right: 0;
                background: var(--card);
                padding: 20px;
                box-shadow: 0 4px 20px rgba(0,0,0,0.15);
                display: none;
                flex-direction: column;
                z-index: 999;
            }

            .nav-links.active {
                display: flex;
            }

            .nav-link {
                padding: 15px 20px;
                border-bottom: 1px solid var(--border);
                font-size: 16px;
            }

            .nav-link span {
                display: inline;
            }

            .nav-link:last-child {
                border-bottom: none;
            }
            
            .main-container {
                margin-top: 80px;
                padding: 0 15px;
            }
            
            .content {
                padding: 20px 15px;
            }
            
            .sidebar {
                gap: 15px;
            }
            
            .stats-card {
                padding: 15px;
            }
            
            .stats-card h3 {
                font-size: 14px;
            }
        }

        /* Mobile Toggle Button */
        .mobile-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 24px;
            color: var(--secondary);
            cursor: pointer;
            padding: 10px;
            z-index: 1001;
        }

        @media (max-width: 480px) {
            .avatar {
                width: 70px;
                height: 70px;
                font-size: 24px;
            }

            .profile-card h2 {
                font-size: 18px;
            }

            input, select, textarea {
                font-size: 16px; /* Prevent iOS zoom */
            }
            
            .main-container {
                padding: 0 10px;
                margin-top: 75px;
            }
            
            .content {
                padding: 15px;
            }
            
            .tabs {
                padding: 0;
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
            
            .tab {
                padding: 12px 14px;
                font-size: 12px;
            }
            
            .tab i {
                display: none;
            }
            
            .form-grid {
                gap: 12px;
            }
            
            .form-group input,
            .form-group select,
            .form-group textarea {
                padding: 12px;
            }
            
            .profile-card {
                padding: 20px 15px;
            }
            
            .stats-grid {
                grid-template-columns: 1fr 1fr;
                gap: 10px;
            }
            
            .stat-item {
                padding: 12px;
            }
            
            .stat-value {
                font-size: 20px;
            }
            
            .stat-value.small {
                font-size: 14px;
            }
            
            .quick-links a {
                padding: 12px 15px;
                font-size: 13px;
            }
            
            .btn {
                padding: 12px 18px;
                font-size: 13px;
            }
            
            .btn-group {
                flex-direction: column;
            }
            
            .btn-group .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <img src="../images/logo photo .png" alt="Easy Travel">
        <button class="mobile-toggle" onclick="toggleMobileMenu()">
            <i class="fas fa-bars"></i>
        </button>
        <nav class="nav-links">
            <a href="home.php" class="nav-link"><i class="fas fa-home"></i> <span>Home</span></a>
            <a href="my-bookings.php" class="nav-link"><i class="fas fa-ticket-alt"></i> <span>Bookings</span></a>
            <a href="profile.php" class="nav-link active"><i class="fas fa-user"></i> <span>Profile</span></a>
            <a href="logout.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a>
        </nav>
    </header>
    
    <main class="main-container">
        <aside class="sidebar">
            <div class="profile-card">
                <div class="avatar"><?php echo $initials; ?></div>
                <h2><?php echo htmlspecialchars($profile['name'] ?? 'User'); ?></h2>
                <p class="email"><?php echo htmlspecialchars($profile['email'] ?? ''); ?></p>
                <div class="member-badge">
                    <i class="fas fa-crown"></i>
                    <?php echo number_format($profile['loyalty_points'] ?? 0); ?> Points
                </div>
            </div>
            
            <div class="stats-card">
                <h3>Travel Statistics</h3>
                <div class="stats-grid">
                    <div class="stat-item">
                        <div class="stat-value"><?php echo $stats['total_bookings'] ?? 0; ?></div>
                        <div class="stat-label">Total Trips</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value"><?php echo $stats['completed'] ?? 0; ?></div>
                        <div class="stat-label">Completed</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value"><?php echo $stats['pending'] ?? 0; ?></div>
                        <div class="stat-label">Upcoming</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value small">৳<?php echo number_format($stats['total_spent'] ?? 0); ?></div>
                        <div class="stat-label">Total Spent</div>
                    </div>
                </div>
            </div>
            
            <div class="quick-links">
                <a href="my-bookings.php" class="quick-link">
                    <i class="fas fa-calendar-check"></i>
                    <span>My Bookings</span>
                </a>
                <a href="destinations.php" class="quick-link">
                    <i class="fas fa-compass"></i>
                    <span>Explore Destinations</span>
                </a>
                <a href="../contact.html" class="quick-link">
                    <i class="fas fa-headset"></i>
                    <span>Help & Support</span>
                </a>
            </div>
        </aside>
        
        <section class="main-content">
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <div class="content-card">
                <div class="tabs">
                    <div class="tab active" data-tab="personal">Personal Info</div>
                    <div class="tab" data-tab="address">Address</div>
                    <div class="tab" data-tab="travel">Travel Docs</div>
                    <div class="tab" data-tab="security">Security</div>
                </div>
                
                <form method="POST">
                    <!-- Personal Info Tab -->
                    <div class="tab-content active" id="tab-personal">
                        <div class="card-body">
                            <div class="form-grid">
                                <?php 
                                $nameParts = explode(' ', $profile['name'] ?? '', 2);
                                $firstName = $nameParts[0] ?? '';
                                $lastName = $nameParts[1] ?? '';
                                ?>
                                <div class="form-group">
                                    <label class="form-label">First Name</label>
                                    <input type="text" name="first_name" class="form-input" 
                                           value="<?php echo htmlspecialchars($firstName); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Last Name</label>
                                    <input type="text" name="last_name" class="form-input" 
                                           value="<?php echo htmlspecialchars($lastName); ?>">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Email Address</label>
                                    <input type="email" class="form-input" 
                                           value="<?php echo htmlspecialchars($profile['email'] ?? ''); ?>" disabled>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Phone Number</label>
                                    <input type="tel" name="phone" class="form-input" 
                                           value="<?php echo htmlspecialchars($profile['phone'] ?? ''); ?>"
                                           placeholder="+880 1XXX-XXXXXX">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Date of Birth</label>
                                    <input type="date" name="date_of_birth" class="form-input" 
                                           value="<?php echo htmlspecialchars($profile['date_of_birth'] ?? ''); ?>">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Gender</label>
                                    <select name="gender" class="form-input">
                                        <option value="">Select Gender</option>
                                        <option value="male" <?php echo ($profile['gender'] ?? '') === 'male' ? 'selected' : ''; ?>>Male</option>
                                        <option value="female" <?php echo ($profile['gender'] ?? '') === 'female' ? 'selected' : ''; ?>>Female</option>
                                        <option value="other" <?php echo ($profile['gender'] ?? '') === 'other' ? 'selected' : ''; ?>>Other</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Preferred Language</label>
                                    <select name="preferred_language" class="form-input">
                                        <option value="en" <?php echo ($profile['preferred_language'] ?? 'en') === 'en' ? 'selected' : ''; ?>>English</option>
                                        <option value="bn" <?php echo ($profile['preferred_language'] ?? '') === 'bn' ? 'selected' : ''; ?>>বাংলা (Bengali)</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Preferred Currency</label>
                                    <select name="preferred_currency" class="form-input">
                                        <option value="BDT" <?php echo ($profile['preferred_currency'] ?? 'BDT') === 'BDT' ? 'selected' : ''; ?>>BDT (৳)</option>
                                        <option value="USD" <?php echo ($profile['preferred_currency'] ?? '') === 'USD' ? 'selected' : ''; ?>>USD ($)</option>
                                        <option value="EUR" <?php echo ($profile['preferred_currency'] ?? '') === 'EUR' ? 'selected' : ''; ?>>EUR (€)</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Address Tab -->
                    <div class="tab-content" id="tab-address">
                        <div class="card-body">
                            <div class="form-grid">
                                <div class="form-group full">
                                    <label class="form-label">Address Line 1</label>
                                    <input type="text" name="address_line1" class="form-input" 
                                           value="<?php echo htmlspecialchars($profile['address_line1'] ?? ''); ?>"
                                           placeholder="Street address, P.O. box">
                                </div>
                                <div class="form-group full">
                                    <label class="form-label">Address Line 2</label>
                                    <input type="text" name="address_line2" class="form-input" 
                                           value="<?php echo htmlspecialchars($profile['address_line2'] ?? ''); ?>"
                                           placeholder="Apartment, suite, unit, building, floor, etc.">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">City</label>
                                    <input type="text" name="city" class="form-input" 
                                           value="<?php echo htmlspecialchars($profile['city'] ?? ''); ?>">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">State / Division</label>
                                    <input type="text" name="state" class="form-input" 
                                           value="<?php echo htmlspecialchars($profile['state'] ?? ''); ?>">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Postal Code</label>
                                    <input type="text" name="postal_code" class="form-input" 
                                           value="<?php echo htmlspecialchars($profile['postal_code'] ?? ''); ?>">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Country</label>
                                    <input type="text" name="country" class="form-input" 
                                           value="<?php echo htmlspecialchars($profile['country'] ?? 'Bangladesh'); ?>">
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Travel Documents Tab -->
                    <div class="tab-content" id="tab-travel">
                        <div class="card-body">
                            <div class="form-grid">
                                <div class="form-group">
                                    <label class="form-label">Passport Number</label>
                                    <input type="text" name="passport_no" class="form-input" 
                                           value="<?php echo htmlspecialchars($profile['passport_no'] ?? ''); ?>"
                                           placeholder="e.g., AB1234567">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Passport Expiry Date</label>
                                    <input type="date" name="passport_expiry" class="form-input" 
                                           value="<?php echo htmlspecialchars($profile['passport_expiry'] ?? ''); ?>">
                                </div>
                            </div>
                            <div style="margin-top: 20px; padding: 16px; background: #fef3c7; border-radius: 10px; font-size: 13px; color: #92400e;">
                                <i class="fas fa-info-circle"></i> 
                                Keep your passport details updated for hassle-free international bookings.
                            </div>
                        </div>
                    </div>
                    
                    <!-- Security Tab -->
                    <div class="tab-content" id="tab-security">
                        <div class="card-body">
                            <div class="security-item">
                                <div class="security-info">
                                    <h4>Password</h4>
                                    <p>Last changed: Never</p>
                                </div>
                                <button type="button" class="btn btn-outline" onclick="alert('Password change coming soon!')">
                                    Change Password
                                </button>
                            </div>
                            <div class="security-item">
                                <div class="security-info">
                                    <h4>Two-Factor Authentication</h4>
                                    <p>Add an extra layer of security to your account</p>
                                </div>
                                <button type="button" class="btn btn-outline" onclick="alert('2FA coming soon!')">
                                    Enable 2FA
                                </button>
                            </div>
                            <div class="security-item">
                                <div class="security-info">
                                    <h4>Account Created</h4>
                                    <p><?php echo date('F d, Y', strtotime($profile['created_at'] ?? 'now')); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card-body">
                        <div class="form-actions">
                            <button type="button" class="btn btn-secondary" onclick="location.reload()">
                                <i class="fas fa-undo"></i> Reset
                            </button>
                            <button type="submit" name="update_profile" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Changes
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </section>
    </main>
    
    <script>
        // Tab switching
        document.querySelectorAll('.tab').forEach(tab => {
            tab.addEventListener('click', () => {
                document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
                document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
                
                tab.classList.add('active');
                document.getElementById('tab-' + tab.dataset.tab).classList.add('active');
            });
        });

        // Mobile Menu Toggle
        function toggleMobileMenu() {
            const nav = document.querySelector('.nav-links');
            const toggle = document.querySelector('.mobile-toggle i');
            nav.classList.toggle('active');
            toggle.classList.toggle('fa-bars');
            toggle.classList.toggle('fa-times');
        }

        // Close mobile menu when clicking on a link
        document.querySelectorAll('.nav-link').forEach(link => {
            link.addEventListener('click', function() {
                const nav = document.querySelector('.nav-links');
                const toggle = document.querySelector('.mobile-toggle i');
                if (nav.classList.contains('active')) {
                    nav.classList.remove('active');
                    toggle.classList.add('fa-bars');
                    toggle.classList.remove('fa-times');
                }
            });
        });
    </script>
    
    <?php include 'chatbot-widget.php'; ?>
</body>
</html>
