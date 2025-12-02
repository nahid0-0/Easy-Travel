<?php
/**
 * Book Tour View
 * Displays booking form and handles form submission
 * Part of MVC Architecture
 */

require_once __DIR__ . '/controllers/BookingController.php';

$controller = new BookingController();
$user = $controller->checkAuth();

// Handle form submission
$error = null;
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = $controller->processBooking($_POST);
    
    if ($result['success']) {
        // Redirect to confirmation page
        header('Location: booking-confirmation.php?ref=' . $result['booking_reference']);
        exit;
    } else {
        $error = $result['error'];
    }
}

// Security: Decode the tour ID (supports both encoded and plain ID for backwards compatibility)
$tourIdentifier = $_GET['tour'] ?? $_GET['id'] ?? null;

if (!$tourIdentifier) {
    header('Location: destinations.php');
    exit;
}

// URL-decode the identifier first (handles %3D etc.)
$tourIdentifier = rawurldecode($tourIdentifier);

// Helper function for URL-safe base64 decode
function base64url_decode($data) {
    return base64_decode(strtr($data, '-_', '+/') . str_repeat('=', 3 - (3 + strlen($data)) % 4));
}

// Try to decode if it's base64 encoded, otherwise use as plain ID
$tourId = null;

// First try URL-safe base64 (no = padding, uses - and _ instead of + and /)
if (preg_match('/^[a-zA-Z0-9_-]+$/', $tourIdentifier) && strlen($tourIdentifier) > 5) {
    $decoded = base64url_decode($tourIdentifier);
    if ($decoded !== false && preg_match('/^tour_(\d+)_et$/', $decoded, $matches)) {
        $tourId = intval($matches[1]);
    }
}

// Then try standard base64 (with = padding)
if ($tourId === null && preg_match('/^[a-zA-Z0-9+\/=]+$/', $tourIdentifier) && strlen($tourIdentifier) > 5) {
    $decoded = base64_decode($tourIdentifier, true);
    if ($decoded !== false && preg_match('/^tour_(\d+)_et$/', $decoded, $matches)) {
        $tourId = intval($matches[1]);
    }
}

// Fallback to plain ID (for backwards compatibility)
if ($tourId === null) {
    $tourId = intval($tourIdentifier);
}

if ($tourId <= 0) {
    header('Location: destinations.php');
    exit;
}

$tour = $controller->getTour($tourId);
if (!$tour) {
    header('Location: destinations.php');
    exit;
}

// Helper function for URL-safe base64 encode
function base64url_encode($data) {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

// Generate encoded ID for secure URLs (URL-safe)
$encodedTourId = base64url_encode("tour_{$tourId}_et");

// Calculate minimum date (tomorrow)
$minDate = date('Y-m-d', strtotime('+1 day'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book <?php echo htmlspecialchars($tour['title']); ?> - Easy Travel</title>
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
        
        .back-btn {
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
        
        .back-btn:hover {
            background: rgba(102, 126, 234, 0.1);
        }
        
        /* Main Container */
        .booking-container {
            max-width: 1100px;
            margin: 40px auto;
            padding: 0 20px;
            display: grid;
            grid-template-columns: 1.5fr 1fr;
            gap: 30px;
        }
        
        /* Form Section */
        .booking-form-section {
            background: var(--card-bg);
            border-radius: 16px;
            padding: 35px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.06);
        }
        
        .section-title {
            font-size: 22px;
            color: var(--secondary-color);
            margin-bottom: 25px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .section-title i {
            color: var(--primary-color);
        }
        
        .form-group {
            margin-bottom: 22px;
        }
        
        .form-label {
            display: block;
            font-weight: 600;
            color: var(--secondary-color);
            margin-bottom: 8px;
            font-size: 14px;
        }
        
        .form-input {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #e8ecef;
            border-radius: 10px;
            font-size: 15px;
            transition: all 0.2s;
            font-family: inherit;
        }
        
        .form-input:focus {
            outline: none;
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
        }
        
        .traveller-input {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #f8f9fa;
            border-radius: 10px;
            padding: 12px 16px;
        }
        
        .traveller-label {
            font-size: 14px;
            color: var(--secondary-color);
        }
        
        .traveller-label small {
            display: block;
            color: #999;
            font-size: 11px;
        }
        
        .counter {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .counter-btn {
            width: 32px;
            height: 32px;
            border: none;
            background: white;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            color: var(--secondary-color);
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            transition: all 0.2s;
        }
        
        .counter-btn:hover {
            background: var(--accent-color);
            color: white;
        }
        
        .counter-btn:disabled {
            opacity: 0.4;
            cursor: not-allowed;
        }
        
        .counter-value {
            font-weight: 600;
            font-size: 16px;
            min-width: 24px;
            text-align: center;
        }
        
        textarea.form-input {
            min-height: 100px;
            resize: vertical;
        }
        
        .error-message {
            background: #fff5f5;
            color: #c53030;
            padding: 14px 18px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
            border: 1px solid #feb2b2;
        }
        
        .submit-btn {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, var(--primary-color), #e07c5f);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 10px;
        }
        
        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(223, 105, 81, 0.35);
        }
        
        /* Summary Section */
        .booking-summary {
            background: var(--card-bg);
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.06);
            height: fit-content;
            position: sticky;
            top: 100px;
        }
        
        .tour-preview {
            margin-bottom: 25px;
        }
        
        .tour-preview-image {
            width: 100%;
            height: 160px;
            border-radius: 12px;
            object-fit: cover;
            background: linear-gradient(135deg, var(--accent-color), var(--primary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 15px;
        }
        
        .tour-preview-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 12px;
        }
        
        .tour-preview-image i {
            font-size: 48px;
            color: white;
            opacity: 0.5;
        }
        
        .tour-preview h3 {
            font-size: 18px;
            color: var(--secondary-color);
            margin-bottom: 8px;
        }
        
        .tour-preview p {
            font-size: 13px;
            color: #888;
            line-height: 1.5;
        }
        
        .tour-meta {
            display: flex;
            gap: 15px;
            margin-top: 12px;
        }
        
        .tour-meta span {
            font-size: 13px;
            color: var(--accent-color);
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .price-breakdown {
            border-top: 1px solid #eee;
            padding-top: 20px;
            margin-top: 20px;
        }
        
        .price-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 12px;
            font-size: 14px;
        }
        
        .price-row.total {
            border-top: 2px solid #eee;
            padding-top: 15px;
            margin-top: 15px;
            font-size: 18px;
            font-weight: 700;
            color: var(--secondary-color);
        }
        
        .price-row.total .price-value {
            color: var(--primary-color);
        }
        
        .info-note {
            background: #f0f7ff;
            padding: 14px;
            border-radius: 10px;
            margin-top: 20px;
            font-size: 12px;
            color: #2b6cb0;
            display: flex;
            align-items: flex-start;
            gap: 10px;
            line-height: 1.5;
        }
        
        .info-note i {
            margin-top: 2px;
        }
        
        /* Responsive */
        @media (max-width: 900px) {
            .booking-container {
                grid-template-columns: 1fr;
            }
            
            .booking-summary {
                position: relative;
                top: 0;
            }
            
            .form-row {
                grid-template-columns: 1fr;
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

            .back-btn {
                font-size: 14px;
                padding: 8px 12px;
            }

            .booking-container {
                padding: 15px;
                gap: 20px;
            }

            .booking-form-section {
                padding: 20px 15px;
            }

            .section-title {
                font-size: 18px;
            }

            .traveller-input {
                flex-direction: column;
                gap: 10px;
            }

            .booking-summary {
                padding: 20px 15px;
            }

            .tour-title {
                font-size: 16px;
            }

            .price-amount {
                font-size: 24px;
            }

            .confirm-btn {
                padding: 14px 20px;
                font-size: 15px;
            }

            .payment-methods {
                flex-wrap: wrap;
            }
        }

        @media (max-width: 480px) {
            .form-input, .form-select, textarea {
                font-size: 16px; /* Prevent iOS zoom */
                padding: 12px;
            }

            .counter-btn {
                width: 35px;
                height: 35px;
            }

            .counter-value {
                font-size: 16px;
            }
        }
    </style>
</head>
<body>
    <header>
        <img src="../images/logo photo .png" alt="Easy Travel Logo">
        <a href="tour-details.php?tour=<?php echo $encodedTourId; ?>" class="back-btn">
            <i class="fas fa-arrow-left"></i> Back to Tour
        </a>
    </header>
    
    <div class="booking-container">
        <div class="booking-form-section">
            <h2 class="section-title">
                <i class="fas fa-calendar-check"></i> Complete Your Booking
            </h2>
            
            <?php if ($error): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" id="bookingForm">
                <input type="hidden" name="tour_id" value="<?php echo $tour['id']; ?>">
                
                <div class="form-group">
                    <label class="form-label">Travel Start Date</label>
                    <input type="date" name="start_date" class="form-input" 
                           min="<?php echo $minDate; ?>" required
                           id="startDate">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Number of Travellers</label>
                    <div class="form-row">
                        <div class="traveller-input">
                            <div class="traveller-label">
                                Adults
                                <small>Age 12+</small>
                            </div>
                            <div class="counter">
                                <button type="button" class="counter-btn" onclick="updateCount('adults', -1)">−</button>
                                <span class="counter-value" id="adultsValue"><?php echo $tour['min_travellers']; ?></span>
                                <button type="button" class="counter-btn" onclick="updateCount('adults', 1)">+</button>
                            </div>
                            <input type="hidden" name="adults" id="adultsInput" value="<?php echo $tour['min_travellers']; ?>">
                        </div>
                        
                        <div class="traveller-input">
                            <div class="traveller-label">
                                Children
                                <small>Age 2-11</small>
                            </div>
                            <div class="counter">
                                <button type="button" class="counter-btn" onclick="updateCount('children', -1)">−</button>
                                <span class="counter-value" id="childrenValue">0</span>
                                <button type="button" class="counter-btn" onclick="updateCount('children', 1)">+</button>
                            </div>
                            <input type="hidden" name="children" id="childrenInput" value="0">
                        </div>
                        
                        <div class="traveller-input">
                            <div class="traveller-label">
                                Infants
                                <small>Under 2</small>
                            </div>
                            <div class="counter">
                                <button type="button" class="counter-btn" onclick="updateCount('infants', -1)">−</button>
                                <span class="counter-value" id="infantsValue">0</span>
                                <button type="button" class="counter-btn" onclick="updateCount('infants', 1)">+</button>
                            </div>
                            <input type="hidden" name="infants" id="infantsInput" value="0">
                        </div>
                    </div>
                    <small style="color: #888; font-size: 12px; margin-top: 8px; display: block;">
                        Minimum <?php echo $tour['min_travellers']; ?> travellers required
                        <?php if ($tour['max_travellers']): ?>
                            (Maximum <?php echo $tour['max_travellers']; ?>)
                        <?php endif; ?>
                    </small>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Special Requests (Optional)</label>
                    <textarea name="special_requests" class="form-input" 
                              placeholder="Any dietary requirements, accessibility needs, or special occasions..."></textarea>
                </div>
                
                <button type="submit" class="submit-btn">
                    <i class="fas fa-lock"></i> Confirm Booking
                </button>
            </form>
        </div>
        
        <div class="booking-summary">
            <div class="tour-preview">
                <div class="tour-preview-image">
                    <?php if (!empty($tour['image_url_1'])): ?>
                        <img src="<?php echo htmlspecialchars($tour['image_url_1']); ?>" alt="<?php echo htmlspecialchars($tour['title']); ?>">
                    <?php else: ?>
                        <i class="fas fa-map-marked-alt"></i>
                    <?php endif; ?>
                </div>
                <h3><?php echo htmlspecialchars($tour['title']); ?></h3>
                <p><?php echo htmlspecialchars($tour['short_description']); ?></p>
                <div class="tour-meta">
                    <span><i class="fas fa-clock"></i> <?php echo $tour['duration_days']; ?> Days</span>
                    <span><i class="fas fa-users"></i> <?php echo $tour['min_travellers']; ?>-<?php echo $tour['max_travellers'] ?: '∞'; ?> People</span>
                </div>
            </div>
            
            <div class="price-breakdown">
                <h4 style="font-size: 16px; color: var(--secondary-color); margin-bottom: 15px;">Price Summary</h4>
                
                <div class="price-row">
                    <span>Price per person</span>
                    <span><?php echo $tour['currency']; ?> <?php echo number_format($tour['base_price_per_person']); ?></span>
                </div>
                <div class="price-row">
                    <span>Adults × <span id="summaryAdults"><?php echo $tour['min_travellers']; ?></span></span>
                    <span id="adultsTotal"><?php echo $tour['currency']; ?> <?php echo number_format($tour['base_price_per_person'] * $tour['min_travellers']); ?></span>
                </div>
                <div class="price-row" id="childrenRow" style="display: none;">
                    <span>Children × <span id="summaryChildren">0</span></span>
                    <span id="childrenTotal"><?php echo $tour['currency']; ?> 0</span>
                </div>
                
                <div class="price-row total">
                    <span>Total</span>
                    <span class="price-value" id="totalPrice"><?php echo $tour['currency']; ?> <?php echo number_format($tour['base_price_per_person'] * $tour['min_travellers']); ?></span>
                </div>
            </div>
            
            <div class="info-note">
                <i class="fas fa-info-circle"></i>
                <span>No payment required now. Pay at the travel agency office before your trip begins. Booking confirmation will be sent to your email.</span>
            </div>
        </div>
    </div>
    
    <script>
        const pricePerPerson = <?php echo $tour['base_price_per_person']; ?>;
        const currency = '<?php echo $tour['currency']; ?>';
        const minTravellers = <?php echo $tour['min_travellers']; ?>;
        const maxTravellers = <?php echo $tour['max_travellers'] ?: 999; ?>;
        
        let counts = {
            adults: minTravellers,
            children: 0,
            infants: 0
        };
        
        function updateCount(type, delta) {
            const newValue = counts[type] + delta;
            
            // Validation
            if (newValue < 0) return;
            if (type === 'adults' && newValue < 1) return;
            
            const totalPaying = (type === 'adults' ? newValue : counts.adults) + 
                               (type === 'children' ? newValue : counts.children);
            
            if (totalPaying < minTravellers && delta < 0) return;
            if (totalPaying > maxTravellers && delta > 0) return;
            
            counts[type] = newValue;
            
            // Update display
            document.getElementById(type + 'Value').textContent = newValue;
            document.getElementById(type + 'Input').value = newValue;
            
            updatePriceSummary();
        }
        
        function updatePriceSummary() {
            const adultsTotal = counts.adults * pricePerPerson;
            const childrenTotal = counts.children * pricePerPerson;
            const total = adultsTotal + childrenTotal;
            
            document.getElementById('summaryAdults').textContent = counts.adults;
            document.getElementById('adultsTotal').textContent = currency + ' ' + adultsTotal.toLocaleString();
            
            const childrenRow = document.getElementById('childrenRow');
            if (counts.children > 0) {
                childrenRow.style.display = 'flex';
                document.getElementById('summaryChildren').textContent = counts.children;
                document.getElementById('childrenTotal').textContent = currency + ' ' + childrenTotal.toLocaleString();
            } else {
                childrenRow.style.display = 'none';
            }
            
            document.getElementById('totalPrice').textContent = currency + ' ' + total.toLocaleString();
        }
        
        // Form validation
        document.getElementById('bookingForm').addEventListener('submit', function(e) {
            const startDate = document.getElementById('startDate').value;
            if (!startDate) {
                e.preventDefault();
                alert('Please select a travel start date');
                return;
            }
            
            const totalPaying = counts.adults + counts.children;
            if (totalPaying < minTravellers) {
                e.preventDefault();
                alert('Minimum ' + minTravellers + ' travellers required');
                return;
            }
        });
    </script>
    
    <?php include 'chatbot-widget.php'; ?>
</body>
</html>
