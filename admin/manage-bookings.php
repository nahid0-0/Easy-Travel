<?php
/**
 * Manage Bookings - Admin Panel
 * View and manage all customer bookings
 * Part of MVC Architecture
 */

require_once __DIR__ . '/controllers/BookingController.php';

$controller = new AdminBookingController();
$admin = $controller->checkAuth();

// Handle POST actions
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $bookingId = $_POST['booking_id'] ?? null;
    $adminNotes = $_POST['admin_notes'] ?? null;
    
    if ($bookingId) {
        $result = $controller->handleAction($action, $bookingId, $adminNotes);
        if ($result['success']) {
            $message = $result['message'];
        } else {
            $error = $result['message'];
        }
    }
}

// Get filters from query string
$filters = [
    'status' => $_GET['status'] ?? 'all',
    'search' => $_GET['search'] ?? '',
    'date_from' => $_GET['date_from'] ?? '',
    'date_to' => $_GET['date_to'] ?? ''
];

// Get bookings and stats
$bookings = $controller->getAllBookings($filters);
$stats = $controller->getBookingStats();

$adminName = $_SESSION['user']['name'] ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <title>Manage Bookings - Easy Travel Admin</title>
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
        
        header img {
            height: 45px;
            width: auto;
        }
        
        .admin-nav {
            display: flex;
            gap: 10px;
        }
        
        .nav-link {
            color: var(--text-color);
            text-decoration: none;
            padding: 10px 16px;
            border-radius: 8px;
            font-weight: 500;
            font-size: 14px;
            transition: all 0.2s;
        }
        
        .nav-link:hover {
            background: rgba(102, 126, 234, 0.1);
            color: var(--accent-color);
        }
        
        .nav-link.active {
            background: var(--accent-color);
            color: white;
        }
        
        /* Main Content */
        main {
            padding: 30px 5%;
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .page-header h1 {
            color: var(--secondary-color);
            font-size: 24px;
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: var(--card-bg);
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .stat-card.pending { border-left: 4px solid var(--warning-color); }
        .stat-card.confirmed { border-left: 4px solid var(--success-color); }
        .stat-card.completed { border-left: 4px solid var(--info-color); }
        .stat-card.cancelled { border-left: 4px solid var(--danger-color); }
        .stat-card.revenue { border-left: 4px solid var(--accent-color); }
        
        .stat-card h3 {
            font-size: 28px;
            color: var(--secondary-color);
            margin-bottom: 5px;
        }
        
        .stat-card p {
            font-size: 13px;
            color: var(--text-color);
        }
        
        /* Filters */
        .filters-section {
            background: var(--card-bg);
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .filters-form {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            align-items: flex-end;
        }
        
        .filter-group {
            flex: 1;
            min-width: 150px;
        }
        
        .filter-group label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 5px;
            color: var(--secondary-color);
        }
        
        .filter-group input,
        .filter-group select {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            font-family: inherit;
        }
        
        .filter-group input:focus,
        .filter-group select:focus {
            outline: none;
            border-color: var(--accent-color);
        }
        
        .filter-btn {
            padding: 10px 20px;
            background: var(--accent-color);
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .filter-btn:hover {
            opacity: 0.9;
        }
        
        .clear-btn {
            background: transparent;
            color: var(--text-color);
            border: 1px solid #e0e0e0;
        }
        
        /* Alert Messages */
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .alert-success {
            background: #d1fae5;
            color: #065f46;
        }
        
        .alert-error {
            background: #fee2e2;
            color: #991b1b;
        }
        
        /* Bookings Table */
        .bookings-table-container {
            background: var(--card-bg);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .bookings-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .bookings-table th,
        .bookings-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .bookings-table th {
            background: #f8f9fa;
            font-weight: 600;
            font-size: 13px;
            color: var(--secondary-color);
            text-transform: uppercase;
        }
        
        .bookings-table tr:hover {
            background: #fafafa;
        }
        
        .booking-ref {
            font-weight: 600;
            color: var(--accent-color);
        }
        
        .customer-info {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }
        
        .customer-name {
            font-weight: 500;
            color: var(--secondary-color);
        }
        
        .customer-email {
            font-size: 12px;
            color: var(--text-color);
        }
        
        .tour-info {
            max-width: 200px;
        }
        
        .tour-title {
            font-weight: 500;
            color: var(--secondary-color);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .tour-date {
            font-size: 12px;
            color: var(--text-color);
        }
        
        .price {
            font-weight: 600;
            color: var(--secondary-color);
        }
        
        /* Status Badge */
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            display: inline-block;
        }
        
        .status-badge.warning {
            background: #fef3c7;
            color: #92400e;
        }
        
        .status-badge.success {
            background: #d1fae5;
            color: #065f46;
        }
        
        .status-badge.info {
            background: #dbeafe;
            color: #1e40af;
        }
        
        .status-badge.danger {
            background: #fee2e2;
            color: #991b1b;
        }
        
        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        
        .action-btn {
            padding: 6px 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.2s;
        }
        
        .action-btn.approve {
            background: var(--success-color);
            color: white;
        }
        
        .action-btn.reject {
            background: var(--danger-color);
            color: white;
        }
        
        .action-btn.view {
            background: var(--accent-color);
            color: white;
        }
        
        .action-btn.complete {
            background: var(--info-color);
            color: white;
        }
        
        .action-btn:hover {
            opacity: 0.9;
            transform: translateY(-1px);
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
        }
        
        .empty-state i {
            font-size: 48px;
            color: #ddd;
            margin-bottom: 15px;
        }
        
        .empty-state h3 {
            color: var(--secondary-color);
            margin-bottom: 10px;
        }
        
        /* Modal */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 2000;
            align-items: center;
            justify-content: center;
        }
        
        .modal-overlay.active {
            display: flex;
        }
        
        .modal {
            background: white;
            border-radius: 16px;
            width: 90%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .modal-header {
            padding: 20px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-header h3 {
            color: var(--secondary-color);
        }
        
        .modal-close {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: var(--text-color);
        }
        
        .modal-body {
            padding: 20px;
        }
        
        .modal-body .form-group {
            margin-bottom: 15px;
        }
        
        .modal-body label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: var(--secondary-color);
        }
        
        .modal-body textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            font-family: inherit;
            resize: vertical;
            min-height: 100px;
        }
        
        .modal-body textarea:focus {
            outline: none;
            border-color: var(--accent-color);
        }
        
        .modal-footer {
            padding: 20px;
            border-top: 1px solid #eee;
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }
        
        .modal-btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
        }
        
        .modal-btn.primary {
            background: var(--success-color);
            color: white;
        }
        
        .modal-btn.danger {
            background: var(--danger-color);
            color: white;
        }
        
        .modal-btn.secondary {
            background: #e0e0e0;
            color: var(--text-color);
        }
        
        /* Booking Details Modal */
        .booking-details {
            display: grid;
            gap: 15px;
        }
        
        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .detail-row:last-child {
            border-bottom: none;
        }
        
        .detail-label {
            color: var(--text-color);
            font-size: 14px;
        }
        
        .detail-value {
            font-weight: 500;
            color: var(--secondary-color);
        }
        
        /* Responsive */
        @media (max-width: 1024px) {
            .bookings-table-container {
                overflow-x: auto;
            }
            
            .bookings-table {
                min-width: 900px;
            }
        }
        
        @media (max-width: 768px) {
            .filters-form {
                flex-direction: column;
            }
            
            .filter-group {
                width: 100%;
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

            .admin-nav {
                position: fixed;
                top: 60px;
                left: 0;
                right: 0;
                background: #fff;
                padding: 20px;
                box-shadow: 0 4px 20px rgba(0,0,0,0.15);
                display: none;
                flex-direction: column;
                gap: 0;
                z-index: 999;
            }

            .admin-nav.active {
                display: flex;
            }

            .admin-nav .nav-link {
                padding: 15px 20px;
                border-bottom: 1px solid #eee;
                font-size: 16px;
            }

            .admin-nav .nav-link:last-child {
                border-bottom: none;
            }

            main {
                padding: 20px 15px;
            }

            .page-header h1 {
                font-size: 20px;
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
            .stats-grid {
                grid-template-columns: 1fr 1fr;
            }

            input, select {
                font-size: 16px; /* Prevent iOS zoom */
            }
        }
    </style>
</head>
<body>
    <header>
        <a href="home.php">
            <img src="../images/logo photo .png" alt="Easy Travel">
        </a>
        <button class="mobile-toggle" onclick="toggleMobileMenu()">
            <i class="fas fa-bars"></i>
        </button>
        <nav class="admin-nav">
            <a href="home.php" class="nav-link">
                <i class="fas fa-home"></i> Dashboard
            </a>
            <a href="manage-tours.php" class="nav-link">
                <i class="fas fa-globe"></i> Tours
            </a>
            <a href="manage-bookings.php" class="nav-link active">
                <i class="fas fa-calendar-check"></i> Bookings
            </a>
            <a href="profile.php" class="nav-link">
                <i class="fas fa-user"></i> Profile
            </a>
            <a href="logout.php" class="nav-link">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </nav>
    </header>
    
    <main>
        <div class="page-header">
            <h1><i class="fas fa-calendar-check"></i> Manage Bookings</h1>
        </div>
        
        <?php if ($message): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card pending">
                <h3><?php echo $stats['pending']; ?></h3>
                <p><i class="fas fa-clock"></i> Pending Approval</p>
            </div>
            <div class="stat-card confirmed">
                <h3><?php echo $stats['confirmed']; ?></h3>
                <p><i class="fas fa-check"></i> Confirmed</p>
            </div>
            <div class="stat-card completed">
                <h3><?php echo $stats['completed']; ?></h3>
                <p><i class="fas fa-flag-checkered"></i> Completed</p>
            </div>
            <div class="stat-card cancelled">
                <h3><?php echo $stats['cancelled']; ?></h3>
                <p><i class="fas fa-times"></i> Cancelled/Rejected</p>
            </div>
            <div class="stat-card revenue">
                <h3>৳<?php echo number_format($stats['revenue']); ?></h3>
                <p><i class="fas fa-coins"></i> Total Revenue</p>
            </div>
        </div>
        
        <!-- Filters -->
        <div class="filters-section">
            <form class="filters-form" method="GET">
                <div class="filter-group">
                    <label>Search</label>
                    <input type="text" name="search" placeholder="Reference, name, email..." 
                           value="<?php echo htmlspecialchars($filters['search']); ?>">
                </div>
                <div class="filter-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="all" <?php echo $filters['status'] === 'all' ? 'selected' : ''; ?>>All Status</option>
                        <option value="PENDING_CONFIRMATION" <?php echo $filters['status'] === 'PENDING_CONFIRMATION' ? 'selected' : ''; ?>>Pending</option>
                        <option value="CONFIRMED" <?php echo $filters['status'] === 'CONFIRMED' ? 'selected' : ''; ?>>Confirmed</option>
                        <option value="COMPLETED" <?php echo $filters['status'] === 'COMPLETED' ? 'selected' : ''; ?>>Completed</option>
                        <option value="CANCELLED" <?php echo $filters['status'] === 'CANCELLED' ? 'selected' : ''; ?>>Cancelled</option>
                        <option value="REJECTED" <?php echo $filters['status'] === 'REJECTED' ? 'selected' : ''; ?>>Rejected</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label>From Date</label>
                    <input type="date" name="date_from" value="<?php echo htmlspecialchars($filters['date_from']); ?>">
                </div>
                <div class="filter-group">
                    <label>To Date</label>
                    <input type="date" name="date_to" value="<?php echo htmlspecialchars($filters['date_to']); ?>">
                </div>
                <button type="submit" class="filter-btn">
                    <i class="fas fa-search"></i> Filter
                </button>
                <a href="manage-bookings.php" class="filter-btn clear-btn">
                    <i class="fas fa-times"></i> Clear
                </a>
            </form>
        </div>
        
        <!-- Bookings Table -->
        <div class="bookings-table-container">
            <?php if (empty($bookings)): ?>
                <div class="empty-state">
                    <i class="fas fa-calendar-times"></i>
                    <h3>No bookings found</h3>
                    <p>No bookings match your current filters.</p>
                </div>
            <?php else: ?>
                <table class="bookings-table">
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Customer</th>
                            <th>Tour</th>
                            <th>Travel Date</th>
                            <th>Travellers</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings as $booking): 
                            $statusInfo = $controller->formatStatus($booking['status']);
                        ?>
                            <tr>
                                <td>
                                    <span class="booking-ref"><?php echo htmlspecialchars($booking['booking_reference']); ?></span>
                                    <br>
                                    <small style="color: #999;"><?php echo date('M d, Y', strtotime($booking['created_at'])); ?></small>
                                </td>
                                <td>
                                    <div class="customer-info">
                                        <span class="customer-name"><?php echo htmlspecialchars($booking['customer_name'] ?? 'N/A'); ?></span>
                                        <span class="customer-email"><?php echo htmlspecialchars($booking['customer_email'] ?? ''); ?></span>
                                        <?php if (!empty($booking['customer_phone'])): ?>
                                            <span class="customer-email"><i class="fas fa-phone"></i> <?php echo htmlspecialchars($booking['customer_phone']); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="tour-info">
                                        <div class="tour-title"><?php echo htmlspecialchars($booking['tour_title'] ?? 'N/A'); ?></div>
                                        <div class="tour-date"><?php echo $booking['duration_days'] ?? '0'; ?> days</div>
                                    </div>
                                </td>
                                <td>
                                    <div class="tour-date">
                                        <?php echo date('M d, Y', strtotime($booking['start_date'])); ?>
                                        <br>
                                        <small>to <?php echo date('M d, Y', strtotime($booking['end_date'])); ?></small>
                                    </div>
                                </td>
                                <td>
                                    <?php 
                                        $adults = $booking['travellers_adults'] ?? 0;
                                        $children = $booking['travellers_children'] ?? 0;
                                        $infants = $booking['travellers_infants'] ?? 0;
                                        echo $adults . 'A';
                                        if ($children > 0) echo ' + ' . $children . 'C';
                                        if ($infants > 0) echo ' + ' . $infants . 'I';
                                    ?>
                                </td>
                                <td>
                                    <span class="price"><?php echo $controller->formatPrice($booking['total_price'], $booking['currency'] ?? 'BDT'); ?></span>
                                </td>
                                <td>
                                    <span class="status-badge <?php echo $statusInfo['class']; ?>">
                                        <?php echo $statusInfo['label']; ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="action-btn view" onclick="viewBooking(<?php echo $booking['id']; ?>)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        
                                        <?php if ($booking['status'] === 'PENDING_CONFIRMATION'): ?>
                                            <button class="action-btn approve" onclick="showActionModal('approve', <?php echo $booking['id']; ?>, '<?php echo htmlspecialchars($booking['booking_reference']); ?>')">
                                                <i class="fas fa-check"></i>
                                            </button>
                                            <button class="action-btn reject" onclick="showActionModal('reject', <?php echo $booking['id']; ?>, '<?php echo htmlspecialchars($booking['booking_reference']); ?>')">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        <?php elseif ($booking['status'] === 'CONFIRMED'): ?>
                                            <button class="action-btn complete" onclick="showActionModal('complete', <?php echo $booking['id']; ?>, '<?php echo htmlspecialchars($booking['booking_reference']); ?>')">
                                                <i class="fas fa-flag-checkered"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </main>
    
    <!-- Action Modal -->
    <div class="modal-overlay" id="actionModal">
        <div class="modal">
            <div class="modal-header">
                <h3 id="modalTitle">Confirm Action</h3>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <form method="POST" id="actionForm">
                <div class="modal-body">
                    <input type="hidden" name="action" id="actionInput">
                    <input type="hidden" name="booking_id" id="bookingIdInput">
                    <p id="modalMessage" style="margin-bottom: 15px;"></p>
                    <div class="form-group">
                        <label>Admin Notes (Optional)</label>
                        <textarea name="admin_notes" placeholder="Add any notes about this action..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="modal-btn secondary" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="modal-btn primary" id="confirmBtn">Confirm</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- View Booking Modal -->
    <div class="modal-overlay" id="viewModal">
        <div class="modal" style="max-width: 600px;">
            <div class="modal-header">
                <h3>Booking Details</h3>
                <button class="modal-close" onclick="closeViewModal()">&times;</button>
            </div>
            <div class="modal-body">
                <div id="bookingDetailsContent">
                    <div style="text-align: center; padding: 40px;">
                        <i class="fas fa-spinner fa-spin" style="font-size: 24px; color: var(--accent-color);"></i>
                        <p>Loading...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function showActionModal(action, bookingId, reference) {
            const modal = document.getElementById('actionModal');
            const titleEl = document.getElementById('modalTitle');
            const messageEl = document.getElementById('modalMessage');
            const actionInput = document.getElementById('actionInput');
            const bookingIdInput = document.getElementById('bookingIdInput');
            const confirmBtn = document.getElementById('confirmBtn');
            
            actionInput.value = action;
            bookingIdInput.value = bookingId;
            
            const actionConfig = {
                approve: {
                    title: 'Approve Booking',
                    message: `Are you sure you want to approve booking <strong>${reference}</strong>? The customer will be notified.`,
                    btnClass: 'primary',
                    btnText: 'Approve'
                },
                reject: {
                    title: 'Reject Booking',
                    message: `Are you sure you want to reject booking <strong>${reference}</strong>? This action cannot be undone.`,
                    btnClass: 'danger',
                    btnText: 'Reject'
                },
                complete: {
                    title: 'Mark as Completed',
                    message: `Mark booking <strong>${reference}</strong> as completed?`,
                    btnClass: 'primary',
                    btnText: 'Complete'
                },
                cancel: {
                    title: 'Cancel Booking',
                    message: `Are you sure you want to cancel booking <strong>${reference}</strong>?`,
                    btnClass: 'danger',
                    btnText: 'Cancel Booking'
                }
            };
            
            const config = actionConfig[action];
            titleEl.textContent = config.title;
            messageEl.innerHTML = config.message;
            confirmBtn.className = `modal-btn ${config.btnClass}`;
            confirmBtn.textContent = config.btnText;
            
            modal.classList.add('active');
        }
        
        function closeModal() {
            document.getElementById('actionModal').classList.remove('active');
        }
        
        function viewBooking(bookingId) {
            const modal = document.getElementById('viewModal');
            const content = document.getElementById('bookingDetailsContent');
            
            modal.classList.add('active');
            
            // Fetch booking details
            fetch(`get-booking-details.php?id=${bookingId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const b = data.booking;
                        content.innerHTML = `
                            <div class="booking-details">
                                <div class="detail-row">
                                    <span class="detail-label">Booking Reference</span>
                                    <span class="detail-value">${b.booking_reference}</span>
                                </div>
                                <div class="detail-row">
                                    <span class="detail-label">Status</span>
                                    <span class="status-badge ${b.status_class}">${b.status_label}</span>
                                </div>
                                <div class="detail-row">
                                    <span class="detail-label">Customer</span>
                                    <span class="detail-value">${b.customer_name || 'N/A'}</span>
                                </div>
                                <div class="detail-row">
                                    <span class="detail-label">Email</span>
                                    <span class="detail-value">${b.customer_email || 'N/A'}</span>
                                </div>
                                <div class="detail-row">
                                    <span class="detail-label">Phone</span>
                                    <span class="detail-value">${b.customer_phone || 'N/A'}</span>
                                </div>
                                <div class="detail-row">
                                    <span class="detail-label">Tour</span>
                                    <span class="detail-value">${b.tour_title}</span>
                                </div>
                                <div class="detail-row">
                                    <span class="detail-label">Travel Dates</span>
                                    <span class="detail-value">${b.start_date} - ${b.end_date}</span>
                                </div>
                                <div class="detail-row">
                                    <span class="detail-label">Travellers</span>
                                    <span class="detail-value">${b.travellers_adults} Adults, ${b.travellers_children} Children, ${b.travellers_infants} Infants</span>
                                </div>
                                <div class="detail-row">
                                    <span class="detail-label">Total Amount</span>
                                    <span class="detail-value" style="font-size: 18px; color: var(--accent-color);">${b.currency} ${Number(b.total_price).toLocaleString()}</span>
                                </div>
                                ${b.special_requests ? `
                                <div class="detail-row">
                                    <span class="detail-label">Special Requests</span>
                                    <span class="detail-value">${b.special_requests}</span>
                                </div>
                                ` : ''}
                                ${b.admin_notes ? `
                                <div class="detail-row">
                                    <span class="detail-label">Admin Notes</span>
                                    <span class="detail-value">${b.admin_notes}</span>
                                </div>
                                ` : ''}
                                <div class="detail-row">
                                    <span class="detail-label">Booked On</span>
                                    <span class="detail-value">${b.created_at}</span>
                                </div>
                            </div>
                        `;
                    } else {
                        content.innerHTML = '<p style="color: red;">Error loading booking details.</p>';
                    }
                })
                .catch(() => {
                    content.innerHTML = '<p style="color: red;">Error loading booking details.</p>';
                });
        }
        
        function closeViewModal() {
            document.getElementById('viewModal').classList.remove('active');
        }
        
        // Close modals when clicking outside
        document.getElementById('actionModal').addEventListener('click', function(e) {
            if (e.target === this) closeModal();
        });
        
        document.getElementById('viewModal').addEventListener('click', function(e) {
            if (e.target === this) closeViewModal();
        });
        
        // Auto-hide alerts
        document.querySelectorAll('.alert').forEach(function(alert) {
            setTimeout(function() {
                alert.style.opacity = '0';
                alert.style.transition = 'opacity 0.3s';
                setTimeout(function() {
                    alert.remove();
                }, 300);
            }, 5000);
        });

        // Mobile Menu Toggle
        function toggleMobileMenu() {
            const nav = document.querySelector('.admin-nav');
            const toggle = document.querySelector('.mobile-toggle i');
            nav.classList.toggle('active');
            toggle.classList.toggle('fa-bars');
            toggle.classList.toggle('fa-times');
        }

        // Close mobile menu when clicking on a link
        document.querySelectorAll('.admin-nav a').forEach(link => {
            link.addEventListener('click', function() {
                const nav = document.querySelector('.admin-nav');
                const toggle = document.querySelector('.mobile-toggle i');
                if (nav.classList.contains('active')) {
                    nav.classList.remove('active');
                    toggle.classList.add('fa-bars');
                    toggle.classList.remove('fa-times');
                }
            });
        });
    </script>
</body>
</html>
