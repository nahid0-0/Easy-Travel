<?php
/**
 * Booking Confirmation View
 * Displays booking confirmation details after successful booking
 * Part of MVC Architecture
 */

require_once __DIR__ . '/controllers/BookingController.php';

$controller = new BookingController();
$user = $controller->checkAuth();

// Get booking reference from URL
if (!isset($_GET['ref'])) {
    header('Location: home.php');
    exit;
}

$booking = $controller->getBookingByReference($_GET['ref']);

if (!$booking || $booking['user_id'] != $user['id']) {
    header('Location: home.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Confirmed - Easy Travel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="shortcut icon" href="../images/logo photo .png" type="image/x-icon">
    <style>
        :root {
            --primary-color: #df6951;
            --secondary-color: #181e4b;
            --accent-color: #667eea;
            --success-color: #38a169;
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
        
        .header-nav {
            display: flex;
            gap: 20px;
        }
        
        .nav-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--accent-color);
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            padding: 10px 20px;
            border-radius: 8px;
            transition: all 0.2s;
        }
        
        .nav-btn:hover {
            background: rgba(102, 126, 234, 0.1);
        }
        
        /* Confirmation Container */
        .confirmation-container {
            max-width: 700px;
            margin: 50px auto;
            padding: 0 20px;
        }
        
        /* Success Animation */
        .success-header {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .success-icon {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, var(--success-color), #48bb78);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
            animation: scaleIn 0.5s ease-out;
        }
        
        @keyframes scaleIn {
            0% { transform: scale(0); opacity: 0; }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); opacity: 1; }
        }
        
        .success-icon i {
            font-size: 48px;
            color: white;
        }
        
        .success-header h1 {
            font-size: 28px;
            color: var(--secondary-color);
            margin-bottom: 10px;
        }
        
        .success-header p {
            color: #888;
            font-size: 16px;
        }
        
        /* Booking Card */
        .booking-card {
            background: var(--card-bg);
            border-radius: 16px;
            box-shadow: 0 4px 25px rgba(0,0,0,0.08);
            overflow: hidden;
        }
        
        .booking-reference {
            background: linear-gradient(135deg, var(--accent-color), #764ba2);
            color: white;
            padding: 25px 30px;
            text-align: center;
        }
        
        .booking-reference span {
            display: block;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 2px;
            opacity: 0.9;
            margin-bottom: 8px;
        }
        
        .booking-reference h2 {
            font-size: 28px;
            letter-spacing: 4px;
            font-weight: 700;
        }
        
        .booking-details {
            padding: 30px;
        }
        
        .detail-section {
            margin-bottom: 25px;
            padding-bottom: 25px;
            border-bottom: 1px solid #eee;
        }
        
        .detail-section:last-child {
            margin-bottom: 0;
            padding-bottom: 0;
            border-bottom: none;
        }
        
        .detail-section h3 {
            font-size: 14px;
            color: #999;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .detail-section h3 i {
            color: var(--primary-color);
        }
        
        .tour-info {
            display: flex;
            gap: 20px;
            align-items: center;
        }
        
        .tour-image {
            width: 100px;
            height: 80px;
            border-radius: 10px;
            background: linear-gradient(135deg, var(--accent-color), var(--primary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        
        .tour-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 10px;
        }
        
        .tour-image i {
            font-size: 28px;
            color: white;
            opacity: 0.5;
        }
        
        .tour-meta h4 {
            font-size: 18px;
            color: var(--secondary-color);
            margin-bottom: 8px;
        }
        
        .tour-meta p {
            font-size: 14px;
            color: #888;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        
        .detail-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }
        
        .detail-item {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
        }
        
        .detail-item label {
            display: block;
            font-size: 12px;
            color: #999;
            margin-bottom: 5px;
        }
        
        .detail-item span {
            font-size: 16px;
            font-weight: 600;
            color: var(--secondary-color);
        }
        
        .price-summary {
            background: #fffbf0;
            padding: 20px;
            border-radius: 12px;
            border: 1px solid #ffeaa7;
        }
        
        .price-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 14px;
        }
        
        .price-row.total {
            border-top: 2px dashed #ffd93d;
            padding-top: 15px;
            margin-top: 15px;
            font-size: 18px;
            font-weight: 700;
            color: var(--secondary-color);
        }
        
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
        }
        
        .status-pending {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-confirmed {
            background: #d4edda;
            color: #155724;
        }
        
        /* Actions */
        .confirmation-actions {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }
        
        .action-btn {
            flex: 1;
            padding: 14px 20px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.2s;
        }
        
        .action-btn.primary {
            background: linear-gradient(135deg, var(--primary-color), #e07c5f);
            color: white;
        }
        
        .action-btn.primary:hover {
            box-shadow: 0 6px 20px rgba(223, 105, 81, 0.35);
            transform: translateY(-2px);
        }
        
        .action-btn.secondary {
            background: #f0f0f0;
            color: var(--secondary-color);
        }
        
        .action-btn.secondary:hover {
            background: #e5e5e5;
        }
        
        /* Info Box */
        .info-box {
            background: #f0f7ff;
            padding: 20px;
            border-radius: 12px;
            margin-top: 25px;
            display: flex;
            gap: 15px;
        }
        
        .info-box i {
            font-size: 24px;
            color: var(--accent-color);
        }
        
        .info-box-content h4 {
            font-size: 15px;
            color: var(--secondary-color);
            margin-bottom: 5px;
        }
        
        .info-box-content p {
            font-size: 13px;
            color: #666;
            line-height: 1.6;
        }
        
        @media (max-width: 600px) {
            .detail-grid {
                grid-template-columns: 1fr;
            }
            
            .tour-info {
                flex-direction: column;
                text-align: center;
            }
            
            .confirmation-actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <header>
        <img src="../images/logo photo .png" alt="Easy Travel Logo">
        <div class="header-nav">
            <a href="my-bookings.php" class="nav-btn">
                <i class="fas fa-list"></i> My Bookings
            </a>
            <a href="home.php" class="nav-btn">
                <i class="fas fa-home"></i> Home
            </a>
        </div>
    </header>
    
    <div class="confirmation-container">
        <div class="success-header">
            <div class="success-icon">
                <i class="fas fa-check"></i>
            </div>
            <h1>Booking Confirmed!</h1>
            <p>Your adventure is officially booked. We're excited for your journey!</p>
        </div>
        
        <div class="booking-card">
            <div class="booking-reference">
                <span>Booking Reference</span>
                <h2><?php echo htmlspecialchars($booking['booking_reference']); ?></h2>
            </div>
            
            <div class="booking-details">
                <div class="detail-section">
                    <h3><i class="fas fa-map-marker-alt"></i> Tour Details</h3>
                    <div class="tour-info">
                        <div class="tour-image">
                            <?php if (!empty($booking['tour_image'])): ?>
                                <img src="<?php echo htmlspecialchars($booking['tour_image']); ?>" alt="Tour">
                            <?php else: ?>
                                <i class="fas fa-mountain"></i>
                            <?php endif; ?>
                        </div>
                        <div class="tour-meta">
                            <h4><?php echo htmlspecialchars($booking['tour_title']); ?></h4>
                            <p>
                                <i class="fas fa-clock"></i>
                                <?php echo $booking['tour_duration']; ?> Days Tour
                            </p>
                        </div>
                    </div>
                </div>
                
                <div class="detail-section">
                    <h3><i class="fas fa-calendar"></i> Travel Information</h3>
                    <div class="detail-grid">
                        <div class="detail-item">
                            <label>Start Date</label>
                            <span><?php echo date('M d, Y', strtotime($booking['travel_start_date'])); ?></span>
                        </div>
                        <div class="detail-item">
                            <label>End Date</label>
                            <span><?php echo date('M d, Y', strtotime($booking['travel_end_date'])); ?></span>
                        </div>
                        <div class="detail-item">
                            <label>Travellers</label>
                            <span>
                                <?php echo $booking['num_adults']; ?> Adult<?php echo $booking['num_adults'] > 1 ? 's' : ''; ?>
                                <?php if ($booking['num_children'] > 0): ?>
                                    , <?php echo $booking['num_children']; ?> Child<?php echo $booking['num_children'] > 1 ? 'ren' : ''; ?>
                                <?php endif; ?>
                                <?php if ($booking['num_infants'] > 0): ?>
                                    , <?php echo $booking['num_infants']; ?> Infant<?php echo $booking['num_infants'] > 1 ? 's' : ''; ?>
                                <?php endif; ?>
                            </span>
                        </div>
                        <div class="detail-item">
                            <label>Status</label>
                            <span class="status-badge status-<?php echo $booking['status']; ?>">
                                <i class="fas fa-<?php echo $booking['status'] === 'confirmed' ? 'check-circle' : 'clock'; ?>"></i>
                                <?php echo ucfirst($booking['status']); ?>
                            </span>
                        </div>
                    </div>
                </div>
                
                <div class="detail-section">
                    <h3><i class="fas fa-receipt"></i> Price Summary</h3>
                    <div class="price-summary">
                        <div class="price-row">
                            <span>Adults (<?php echo $booking['num_adults']; ?> × <?php echo $booking['currency']; ?> <?php echo number_format($booking['price_per_person']); ?>)</span>
                            <span><?php echo $booking['currency']; ?> <?php echo number_format($booking['num_adults'] * $booking['price_per_person']); ?></span>
                        </div>
                        <?php if ($booking['num_children'] > 0): ?>
                        <div class="price-row">
                            <span>Children (<?php echo $booking['num_children']; ?> × <?php echo $booking['currency']; ?> <?php echo number_format($booking['price_per_person']); ?>)</span>
                            <span><?php echo $booking['currency']; ?> <?php echo number_format($booking['num_children'] * $booking['price_per_person']); ?></span>
                        </div>
                        <?php endif; ?>
                        <div class="price-row total">
                            <span>Total Amount</span>
                            <span><?php echo $booking['currency']; ?> <?php echo number_format($booking['total_price']); ?></span>
                        </div>
                    </div>
                </div>
                
                <?php if (!empty($booking['special_requests'])): ?>
                <div class="detail-section">
                    <h3><i class="fas fa-comment-alt"></i> Special Requests</h3>
                    <p style="background: #f8f9fa; padding: 15px; border-radius: 10px; font-size: 14px;">
                        <?php echo nl2br(htmlspecialchars($booking['special_requests'])); ?>
                    </p>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="info-box" style="background: #fff3cd; border: 1px solid #ffc107;">
            <i class="fas fa-phone-alt" style="color: #856404;"></i>
            <div class="info-box-content">
                <h4 style="color: #856404;">📞 Call to Confirm Your Booking</h4>
                <p style="color: #856404;">
                    Your booking is pending confirmation. Please call us at 
                    <a href="tel:01312142199" style="color: #856404; font-weight: 700; font-size: 16px; text-decoration: underline;">
                        01312142199
                    </a> 
                    to confirm your booking and arrange payment. Our team is available from 9 AM to 9 PM.
                </p>
            </div>
        </div>
        
        <div class="info-box">
            <i class="fas fa-info-circle"></i>
            <div class="info-box-content">
                <h4>Payment Information</h4>
                <p>Payment can be made via bank transfer, bKash, or at our travel agency office before your trip. Please bring your booking reference and a valid ID when visiting our office.</p>
            </div>
        </div>
        
        <div class="confirmation-actions">
            <a href="my-bookings.php" class="action-btn secondary">
                <i class="fas fa-list"></i> View All Bookings
            </a>
            <a href="home.php" class="action-btn primary">
                <i class="fas fa-search"></i> Explore More Tours
            </a>
        </div>
    </div>
    
    <?php include 'chatbot-widget.php'; ?>
</body>
</html>
