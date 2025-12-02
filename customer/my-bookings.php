<?php
/**
 * My Bookings Page - Enhanced Design
 * Displays all bookings for the logged-in customer with filtering
 */

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/controllers/BookingController.php';

try {
    $controller = new BookingController();
    $user = $controller->checkAuth();
    $bookings = $controller->getUserBookings();
} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}

// Handle cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_booking'])) {
    $result = $controller->cancelBooking($_POST['booking_id']);
    if ($result['success']) {
        header('Location: my-bookings.php?cancelled=1');
        exit;
    }
}

// Calculate stats
$stats = [
    'all' => count($bookings),
    'upcoming' => 0,
    'completed' => 0,
    'cancelled' => 0
];

foreach ($bookings as $booking) {
    if ($booking['status'] === 'CANCELLED') {
        $stats['cancelled']++;
    } elseif ($booking['status'] === 'COMPLETED') {
        $stats['completed']++;
    } else {
        $stats['upcoming']++;
    }
}

// Current filter
$filter = $_GET['filter'] ?? 'all';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings - Easy Travel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="shortcut icon" href="../images/logo photo .png" type="image/x-icon">
    <style>
        :root {
            --primary: #df6951;
            --primary-dark: #c5563f;
            --secondary: #181e4b;
            --accent: #667eea;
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
        
        body {
            font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.6;
            min-height: 100vh;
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
        
        /* Main Container */
        .main-container {
            max-width: 1100px;
            margin: 90px auto 40px;
            padding: 0 20px;
        }
        
        /* Page Header */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }
        
        .page-title {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .page-title h1 {
            font-size: 28px;
            color: var(--secondary);
            font-weight: 700;
        }
        
        .page-title i {
            font-size: 24px;
            color: var(--primary);
        }
        
        .booking-count {
            background: var(--accent);
            color: white;
            padding: 4px 14px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
        }
        
        .explore-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: linear-gradient(135deg, var(--primary), #e07c5f);
            color: white;
            padding: 12px 24px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.2s;
        }
        
        .explore-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(223, 105, 81, 0.3);
        }
        
        /* Filter Tabs */
        .filter-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 25px;
            padding: 6px;
            background: var(--card);
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }
        
        .filter-tab {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 14px 20px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            color: var(--text-light);
            text-decoration: none;
            transition: all 0.2s;
        }
        
        .filter-tab:hover { background: var(--bg); }
        
        .filter-tab.active {
            background: var(--accent);
            color: white;
        }
        
        .filter-tab .count {
            background: rgba(255,255,255,0.2);
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 12px;
        }
        
        .filter-tab:not(.active) .count {
            background: var(--bg);
            color: var(--text);
        }
        
        /* Alert */
        .alert {
            padding: 16px 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 14px;
            animation: slideIn 0.3s ease-out;
        }
        
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }
        
        /* Stats Cards */
        .stats-row {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-bottom: 25px;
        }
        
        .stat-card {
            background: var(--card);
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }
        
        .stat-card .value {
            font-size: 28px;
            font-weight: 700;
            color: var(--secondary);
        }
        
        .stat-card .label {
            font-size: 13px;
            color: var(--text-light);
            margin-top: 4px;
        }
        
        .stat-card.upcoming { border-top: 3px solid var(--accent); }
        .stat-card.completed { border-top: 3px solid var(--success); }
        .stat-card.cancelled { border-top: 3px solid var(--danger); }
        .stat-card.total { border-top: 3px solid var(--warning); }
        
        /* Bookings List */
        .bookings-list {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }
        
        .booking-card {
            background: var(--card);
            border-radius: 16px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.06);
            overflow: hidden;
            display: grid;
            grid-template-columns: 200px 1fr auto;
            transition: all 0.3s;
        }
        
        .booking-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        
        .booking-image {
            width: 200px;
            height: 180px;
            background: linear-gradient(135deg, var(--accent), #a855f7);
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }
        
        .booking-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .booking-image i {
            font-size: 48px;
            color: white;
            opacity: 0.4;
        }
        
        .booking-content {
            padding: 24px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        
        .booking-ref {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            color: var(--accent);
            font-weight: 600;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }
        
        .booking-ref i { font-size: 10px; }
        
        .booking-title {
            font-size: 20px;
            color: var(--secondary);
            font-weight: 600;
            margin-bottom: 14px;
        }
        
        .booking-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
        }
        
        .meta-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            color: var(--text-light);
        }
        
        .meta-item i {
            color: var(--primary);
            width: 16px;
        }
        
        .booking-sidebar {
            padding: 24px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: flex-end;
            gap: 16px;
            border-left: 1px solid var(--border);
            min-width: 200px;
            background: #fafafa;
        }
        
        .status-badge {
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .status-pending { background: #fef3c7; color: #92400e; }
        .status-confirmed { background: #d1fae5; color: #065f46; }
        .status-cancelled { background: #fee2e2; color: #991b1b; }
        .status-completed { background: #e0e7ff; color: #3730a3; }
        
        .booking-price {
            text-align: right;
        }
        
        .booking-price .amount {
            font-size: 22px;
            font-weight: 700;
            color: var(--secondary);
        }
        
        .booking-price .label {
            font-size: 12px;
            color: var(--text-light);
        }
        
        .action-btns {
            display: flex;
            gap: 10px;
        }
        
        .action-btn {
            padding: 10px 18px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s;
        }
        
        .action-btn.view {
            background: var(--accent);
            color: white;
        }
        
        .action-btn.view:hover {
            background: #5558e3;
            transform: translateY(-1px);
        }
        
        .action-btn.cancel {
            background: #fee2e2;
            color: var(--danger);
        }
        
        .action-btn.cancel:hover { background: #fecaca; }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 80px 40px;
            background: var(--card);
            border-radius: 20px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.06);
        }
        
        .empty-icon {
            width: 120px;
            height: 120px;
            background: linear-gradient(135deg, #f3f4f6, #e5e7eb);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 30px;
        }
        
        .empty-icon i {
            font-size: 50px;
            color: #9ca3af;
        }
        
        .empty-state h2 {
            font-size: 24px;
            color: var(--secondary);
            margin-bottom: 12px;
        }
        
        .empty-state p {
            color: var(--text-light);
            font-size: 16px;
            max-width: 400px;
            margin: 0 auto 30px;
        }
        
        .browse-btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: linear-gradient(135deg, var(--primary), #e07c5f);
            color: white;
            padding: 16px 32px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            font-size: 16px;
            transition: all 0.3s;
        }
        
        .browse-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(223, 105, 81, 0.35);
        }
        
        /* Responsive */
        @media (max-width: 900px) {
            .booking-card {
                grid-template-columns: 1fr;
            }
            
            .booking-image {
                width: 100%;
                height: 160px;
            }
            
            .booking-sidebar {
                border-left: none;
                border-top: 1px solid var(--border);
                flex-direction: row;
                justify-content: space-between;
                align-items: center;
                min-width: unset;
            }
            
            .stats-row {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .filter-tabs {
                overflow-x: auto;
                gap: 6px;
            }
            
            .filter-tab {
                flex: none;
                white-space: nowrap;
                padding: 12px 16px;
            }
        }
        
        @media (max-width: 600px) {
            .header { padding: 0 15px; }
            .nav-link { padding: 8px 12px; }
            .nav-link span { display: none; }
            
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
            
            .page-header {
                flex-direction: column;
                gap: 16px;
                align-items: flex-start;
            }
            
            .stats-row { grid-template-columns: 1fr 1fr; }
            
            .booking-sidebar {
                flex-direction: column;
                align-items: stretch;
            }
            
            .action-btns {
                justify-content: center;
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
            .page-title h1 {
                font-size: 20px;
            }

            .booking-content h3 {
                font-size: 16px;
            }

            .filter-tab {
                font-size: 13px;
                padding: 10px 14px;
            }

            input, select {
                font-size: 16px; /* Prevent iOS zoom */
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
            <a href="my-bookings.php" class="nav-link active"><i class="fas fa-ticket-alt"></i> <span>Bookings</span></a>
            <a href="profile.php" class="nav-link"><i class="fas fa-user"></i> <span>Profile</span></a>
            <a href="logout.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a>
        </nav>
    </header>
    
    <main class="main-container">
        <div class="page-header">
            <div class="page-title">
                <i class="fas fa-ticket-alt"></i>
                <h1>My Bookings</h1>
                <?php if ($stats['all'] > 0): ?>
                    <span class="booking-count"><?php echo $stats['all']; ?></span>
                <?php endif; ?>
            </div>
            <a href="destinations.php" class="explore-btn">
                <i class="fas fa-compass"></i> Explore Tours
            </a>
        </div>
        
        <?php if (isset($_GET['cancelled'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                Your booking has been successfully cancelled.
            </div>
        <?php endif; ?>
        
        <?php if ($stats['all'] > 0): ?>
            <!-- Stats Row -->
            <div class="stats-row">
                <div class="stat-card total">
                    <div class="value"><?php echo $stats['all']; ?></div>
                    <div class="label">Total Bookings</div>
                </div>
                <div class="stat-card upcoming">
                    <div class="value"><?php echo $stats['upcoming']; ?></div>
                    <div class="label">Upcoming</div>
                </div>
                <div class="stat-card completed">
                    <div class="value"><?php echo $stats['completed']; ?></div>
                    <div class="label">Completed</div>
                </div>
                <div class="stat-card cancelled">
                    <div class="value"><?php echo $stats['cancelled']; ?></div>
                    <div class="label">Cancelled</div>
                </div>
            </div>
            
            <?php 
            // Check if there are any pending bookings
            $hasPending = false;
            foreach ($bookings as $b) {
                if ($b['status'] === 'PENDING_CONFIRMATION') {
                    $hasPending = true;
                    break;
                }
            }
            if ($hasPending): 
            ?>
            <!-- Call to Confirm Banner -->
            <div style="background: linear-gradient(135deg, #fef3c7, #fde68a); border: 2px solid #f59e0b; border-radius: 16px; padding: 20px 25px; margin-bottom: 25px; display: flex; align-items: center; gap: 20px; flex-wrap: wrap;">
                <div style="background: #f59e0b; width: 50px; height: 50px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <i class="fas fa-phone-alt" style="color: white; font-size: 20px;"></i>
                </div>
                <div style="flex: 1; min-width: 200px;">
                    <h4 style="color: #92400e; margin: 0 0 5px 0; font-size: 16px;">📞 Have Pending Bookings?</h4>
                    <p style="color: #78350f; margin: 0; font-size: 14px;">
                        Call us at <a href="tel:01312142199" style="color: #92400e; font-weight: 700; font-size: 18px; text-decoration: underline;">01312142199</a> 
                        to confirm your booking. Available 9 AM - 9 PM daily.
                    </p>
                </div>
                <a href="tel:01312142199" style="background: #f59e0b; color: white; padding: 12px 24px; border-radius: 10px; text-decoration: none; font-weight: 600; display: flex; align-items: center; gap: 8px; white-space: nowrap;">
                    <i class="fas fa-phone"></i> Call Now
                </a>
            </div>
            <?php endif; ?>
            
            <!-- Filter Tabs -->
            <div class="filter-tabs">
                <a href="?filter=all" class="filter-tab <?php echo $filter === 'all' ? 'active' : ''; ?>">
                    <i class="fas fa-list"></i> All
                    <span class="count"><?php echo $stats['all']; ?></span>
                </a>
                <a href="?filter=upcoming" class="filter-tab <?php echo $filter === 'upcoming' ? 'active' : ''; ?>">
                    <i class="fas fa-clock"></i> Upcoming
                    <span class="count"><?php echo $stats['upcoming']; ?></span>
                </a>
                <a href="?filter=completed" class="filter-tab <?php echo $filter === 'completed' ? 'active' : ''; ?>">
                    <i class="fas fa-check-circle"></i> Completed
                    <span class="count"><?php echo $stats['completed']; ?></span>
                </a>
                <a href="?filter=cancelled" class="filter-tab <?php echo $filter === 'cancelled' ? 'active' : ''; ?>">
                    <i class="fas fa-times-circle"></i> Cancelled
                    <span class="count"><?php echo $stats['cancelled']; ?></span>
                </a>
            </div>
        <?php endif; ?>
        
        <?php if (empty($bookings)): ?>
            <div class="empty-state">
                <div class="empty-icon">
                    <i class="fas fa-suitcase-rolling"></i>
                </div>
                <h2>No Trips Booked Yet</h2>
                <p>Your travel adventure starts here! Browse our amazing destinations and book your dream vacation.</p>
                <a href="destinations.php" class="browse-btn">
                    <i class="fas fa-search"></i> Discover Destinations
                </a>
            </div>
        <?php else: ?>
            <div class="bookings-list">
                <?php foreach ($bookings as $booking): 
                    // Apply filter
                    $status = $booking['status'];
                    $isUpcoming = !in_array($status, ['CANCELLED', 'COMPLETED']);
                    $isCompleted = $status === 'COMPLETED';
                    $isCancelled = $status === 'CANCELLED';
                    
                    if ($filter === 'upcoming' && !$isUpcoming) continue;
                    if ($filter === 'completed' && !$isCompleted) continue;
                    if ($filter === 'cancelled' && !$isCancelled) continue;
                ?>
                    <div class="booking-card">
                        <div class="booking-image">
                            <?php if (!empty($booking['image_url_1'])): ?>
                                <img src="<?php echo htmlspecialchars($booking['image_url_1']); ?>" 
                                     alt="<?php echo htmlspecialchars($booking['title']); ?>">
                            <?php else: ?>
                                <i class="fas fa-mountain"></i>
                            <?php endif; ?>
                        </div>
                        
                        <div class="booking-content">
                            <div class="booking-ref">
                                <i class="fas fa-hashtag"></i> <?php echo htmlspecialchars($booking['booking_reference']); ?>
                            </div>
                            <h3 class="booking-title"><?php echo htmlspecialchars($booking['title']); ?></h3>
                            <div class="booking-meta">
                                <div class="meta-item">
                                    <i class="fas fa-calendar-alt"></i>
                                    <?php echo date('M d', strtotime($booking['start_date'])); ?> - <?php echo date('M d, Y', strtotime($booking['end_date'])); ?>
                                </div>
                                <div class="meta-item">
                                    <i class="fas fa-users"></i>
                                    <?php 
                                        $travellers = $booking['travellers_adults'] . ' Adult' . ($booking['travellers_adults'] > 1 ? 's' : '');
                                        if ($booking['travellers_children'] > 0) {
                                            $travellers .= ', ' . $booking['travellers_children'] . ' Child' . ($booking['travellers_children'] > 1 ? 'ren' : '');
                                        }
                                        echo $travellers;
                                    ?>
                                </div>
                                <div class="meta-item">
                                    <i class="fas fa-clock"></i>
                                    <?php echo $booking['duration_days']; ?> Days
                                </div>
                            </div>
                        </div>
                        
                        <div class="booking-sidebar">
                            <?php 
                                $statusClass = match($booking['status']) {
                                    'PENDING_CONFIRMATION' => 'pending',
                                    'CONFIRMED' => 'confirmed',
                                    'COMPLETED' => 'completed',
                                    'CANCELLED' => 'cancelled',
                                    default => 'pending'
                                };
                                $statusLabel = match($booking['status']) {
                                    'PENDING_CONFIRMATION' => 'Pending',
                                    'CONFIRMED' => 'Confirmed',
                                    'COMPLETED' => 'Completed',
                                    'CANCELLED' => 'Cancelled',
                                    default => $booking['status']
                                };
                            ?>
                            <span class="status-badge status-<?php echo $statusClass; ?>">
                                <?php echo $statusLabel; ?>
                            </span>
                            
                            <div class="booking-price">
                                <div class="amount"><?php echo $booking['currency']; ?> <?php echo number_format($booking['total_price']); ?></div>
                                <div class="label">Total Price</div>
                            </div>
                            
                            <div class="action-btns">
                                <a href="booking-confirmation.php?ref=<?php echo urlencode($booking['booking_reference']); ?>" 
                                   class="action-btn view">
                                    <i class="fas fa-eye"></i> View
                                </a>
                                <?php if ($booking['status'] === 'PENDING_CONFIRMATION'): ?>
                                    <form method="POST" style="display: inline;" 
                                          onsubmit="return confirm('Are you sure you want to cancel this booking?');">
                                        <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                        <button type="submit" name="cancel_booking" class="action-btn cancel">
                                            <i class="fas fa-times"></i> Cancel
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
    
    <script>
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
