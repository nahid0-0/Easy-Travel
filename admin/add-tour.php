<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.html');
    exit;
}

$adminName = $_SESSION['user']['name'] ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <title>Add New Tour - Easy Travel Admin</title>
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
        
        .logo img { height: 42px; width: auto; }
        .logo span { font-size: 20px; font-weight: 700; color: var(--secondary-color); }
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
        
        .navbar li a:hover { background: #f0f0f0; color: var(--secondary-color); }
        .navbar li a.active {
            background: linear-gradient(135deg, var(--primary-color), #e07c5f);
            color: white;
        }
        
        .user-menu { position: relative; }
        .user-trigger {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            padding: 6px 12px;
            border-radius: 30px;
            background: #f8f9fa;
            transition: all 0.2s;
        }
        .user-trigger:hover { background: #eee; }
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
            max-width: 1000px;
            margin: 0 auto;
            padding: 30px 20px;
        }

        /* Breadcrumb */
        .breadcrumb {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 25px;
            font-size: 14px;
        }
        .breadcrumb a {
            color: var(--accent-color);
            text-decoration: none;
        }
        .breadcrumb a:hover { text-decoration: underline; }
        .breadcrumb span { color: #888; }

        /* Page Header */
        .page-header {
            margin-bottom: 30px;
        }
        .page-header h1 {
            font-size: 28px;
            font-weight: 700;
            color: var(--secondary-color);
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .page-header h1 i {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--accent-color), #764ba2);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 22px;
        }
        .page-header p { color: #888; font-size: 14px; }

        /* Form Card */
        .form-card {
            background: var(--card-bg);
            border-radius: 20px;
            box-shadow: 0 4px 25px rgba(0,0,0,0.05);
            overflow: hidden;
        }

        /* Section */
        .form-section {
            padding: 30px;
            border-bottom: 1px solid #f0f0f0;
        }
        .form-section:last-child { border-bottom: none; }
        
        .section-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 25px;
        }
        .section-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 16px;
        }
        .section-icon.basic { background: linear-gradient(135deg, #667eea, #764ba2); }
        .section-icon.details { background: linear-gradient(135deg, #f093fb, #f5576c); }
        .section-icon.images { background: linear-gradient(135deg, #4facfe, #00f2fe); }
        .section-icon.settings { background: linear-gradient(135deg, #43e97b, #38f9d7); }
        
        .section-header h2 {
            font-size: 18px;
            font-weight: 600;
            color: var(--secondary-color);
        }
        .section-header p {
            font-size: 13px;
            color: #888;
        }

        /* Form Grid */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }
        .form-grid.single { grid-template-columns: 1fr; }
        
        @media (max-width: 768px) {
            .form-grid { grid-template-columns: 1fr; }
        }

        /* Form Group */
        .form-group { margin-bottom: 0; }
        .form-group.full { grid-column: 1 / -1; }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
            font-weight: 500;
            color: var(--secondary-color);
        }
        .form-group label .required {
            color: var(--danger-color);
        }
        .form-group label .optional {
            color: #888;
            font-weight: 400;
            font-size: 12px;
        }
        
        .form-control {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #eee;
            border-radius: 12px;
            font-size: 14px;
            font-family: inherit;
            transition: all 0.2s;
            background: white;
        }
        .form-control:focus {
            outline: none;
            border-color: var(--accent-color);
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
        }
        .form-control::placeholder { color: #aaa; }
        
        textarea.form-control {
            resize: vertical;
            min-height: 120px;
        }
        
        select.form-control {
            cursor: pointer;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%23888' d='M6 8L1 3h10z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 16px center;
        }

        /* Input with icon */
        .input-icon {
            position: relative;
        }
        .input-icon i {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #888;
        }
        .input-icon .form-control {
            padding-left: 45px;
        }

        /* Checkbox */
        .checkbox-wrapper {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 16px;
            background: #f8f9fa;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.2s;
        }
        .checkbox-wrapper:hover { background: #f0f0f0; }
        
        .checkbox-wrapper input[type="checkbox"] {
            width: 22px;
            height: 22px;
            accent-color: var(--accent-color);
            cursor: pointer;
        }
        .checkbox-wrapper span {
            font-size: 14px;
            color: var(--secondary-color);
            font-weight: 500;
        }
        .checkbox-wrapper small {
            display: block;
            font-size: 12px;
            color: #888;
            margin-top: 2px;
        }

        /* Image Upload */
        .images-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 20px;
        }
        
        .image-upload-card {
            border: 2px dashed #ddd;
            border-radius: 16px;
            padding: 20px;
            text-align: center;
            transition: all 0.2s;
            background: #fafafa;
        }
        .image-upload-card:hover {
            border-color: var(--accent-color);
            background: #f5f7ff;
        }
        .image-upload-card.has-image {
            border-style: solid;
            border-color: var(--success-color);
            background: white;
        }
        
        .image-preview {
            width: 100%;
            height: 120px;
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 15px;
            background: #eee;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .image-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .image-preview i {
            font-size: 36px;
            color: #ccc;
        }
        
        .image-label {
            font-size: 13px;
            font-weight: 600;
            color: var(--secondary-color);
            margin-bottom: 10px;
        }
        .image-label .main-badge {
            background: var(--accent-color);
            color: white;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 10px;
            margin-left: 5px;
        }
        
        .upload-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: var(--accent-color);
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
            margin-bottom: 10px;
        }
        .upload-btn:hover { background: #5568d3; }
        
        .url-input {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 12px;
            margin-top: 8px;
        }
        .url-input:focus {
            outline: none;
            border-color: var(--accent-color);
        }
        
        .upload-progress {
            display: none;
            font-size: 12px;
            color: var(--accent-color);
            margin-top: 8px;
        }
        .upload-progress.show { display: block; }

        /* Form Actions */
        .form-actions {
            padding: 25px 30px;
            background: #f8f9fa;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 14px 28px;
            border: none;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            font-family: inherit;
            text-decoration: none;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--accent-color), #764ba2);
            color: white;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
        }
        
        .btn-secondary {
            background: white;
            color: var(--text-color);
            border: 2px solid #e0e0e0;
        }
        .btn-secondary:hover {
            background: #f8f9fa;
            border-color: #ccc;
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
        }
        .alert-error {
            background: linear-gradient(135deg, #fef2f2, #fee2e2);
            color: #991b1b;
        }

        /* Footer */
        footer {
            background: #f8f9fa;
            padding: 25px 0;
            margin-top: 50px;
            border-top: 1px solid #e0e0e0;
            text-align: center;
        }
        footer p { color: #888; font-size: 13px; }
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
        
        <nav class="navbar">
            <ul>
                <li><a href="home.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="manage-tours.php" class="active"><i class="fas fa-map-marked-alt"></i> Tours</a></li>
                <li><a href="#customers"><i class="fas fa-users"></i> Customers</a></li>
                <li><a href="#bookings"><i class="fas fa-ticket-alt"></i> Bookings</a></li>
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
        <!-- Breadcrumb -->
        <div class="breadcrumb">
            <a href="home.php">Dashboard</a>
            <span>/</span>
            <a href="manage-tours.php">Tours</a>
            <span>/</span>
            <span>Add New</span>
        </div>

        <!-- Page Header -->
        <div class="page-header">
            <h1>
                <i class="fas fa-plus"></i>
                Add New Tour
            </h1>
            <p>Fill in the details below to create a new tour package</p>
        </div>

        <!-- Form -->
        <form id="tourForm" method="POST" action="save-tour.php">
            <div class="form-card">
                <!-- Basic Information -->
                <div class="form-section">
                    <div class="section-header">
                        <div class="section-icon basic">
                            <i class="fas fa-info"></i>
                        </div>
                        <div>
                            <h2>Basic Information</h2>
                            <p>Essential details about the tour package</p>
                        </div>
                    </div>
                    
                    <div class="form-grid single">
                        <div class="form-group full">
                            <label for="title">Tour Title <span class="required">*</span></label>
                            <input type="text" id="title" name="title" class="form-control" required
                                   placeholder="e.g., Cox's Bazar Beach Escape - 3 Days">
                        </div>
                    </div>
                    
                    <div class="form-grid" style="margin-top: 20px;">
                        <div class="form-group">
                            <label for="duration_days">Duration (Days) <span class="required">*</span></label>
                            <div class="input-icon">
                                <i class="fas fa-clock"></i>
                                <input type="number" id="duration_days" name="duration_days" class="form-control" 
                                       required min="1" value="3">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="base_price_per_person">Price per Person (BDT) <span class="required">*</span></label>
                            <div class="input-icon">
                                <i class="fas fa-bangladeshi-taka-sign"></i>
                                <input type="number" id="base_price_per_person" name="base_price_per_person" 
                                       class="form-control" required min="0" step="0.01" placeholder="15000">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="min_travellers">Min. Travellers <span class="optional">(optional)</span></label>
                            <div class="input-icon">
                                <i class="fas fa-user"></i>
                                <input type="number" id="min_travellers" name="min_travellers" 
                                       class="form-control" value="1" min="1">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="max_travellers">Max. Travellers <span class="optional">(optional)</span></label>
                            <div class="input-icon">
                                <i class="fas fa-users"></i>
                                <input type="number" id="max_travellers" name="max_travellers" 
                                       class="form-control" min="1" placeholder="20">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tour Details -->
                <div class="form-section">
                    <div class="section-header">
                        <div class="section-icon details">
                            <i class="fas fa-align-left"></i>
                        </div>
                        <div>
                            <h2>Tour Details</h2>
                            <p>Describe what makes this tour special</p>
                        </div>
                    </div>
                    
                    <div class="form-grid single">
                        <div class="form-group">
                            <label for="short_description">Short Description <span class="required">*</span></label>
                            <textarea id="short_description" name="short_description" class="form-control" required
                                      placeholder="A brief one-line description for card previews" style="min-height: 80px;"></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="full_description">Full Description <span class="required">*</span></label>
                            <textarea id="full_description" name="full_description" class="form-control" required
                                      placeholder="Detailed description of the tour experience"></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="highlights">Tour Highlights <span class="optional">(one per line)</span></label>
                            <textarea id="highlights" name="highlights" class="form-control"
                                      placeholder="Beautiful sunset views&#10;Local cuisine experience&#10;Professional tour guide"></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="itinerary_summary">Itinerary Summary <span class="optional">(day by day)</span></label>
                            <textarea id="itinerary_summary" name="itinerary_summary" class="form-control"
                                      placeholder="Day 1: Arrival and hotel check-in&#10;Day 2: Beach activities&#10;Day 3: Departure"></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="inclusions">What's Included <span class="optional">(one per line)</span></label>
                            <textarea id="inclusions" name="inclusions" class="form-control"
                                      placeholder="Hotel accommodation&#10;Breakfast&#10;Transport&#10;Tour guide"></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="exclusions">What's Not Included <span class="optional">(one per line)</span></label>
                            <textarea id="exclusions" name="exclusions" class="form-control"
                                      placeholder="Lunch and dinner&#10;Personal expenses&#10;Travel insurance"></textarea>
                        </div>
                    </div>
                </div>

                <!-- Tour Images -->
                <div class="form-section">
                    <div class="section-header">
                        <div class="section-icon images">
                            <i class="fas fa-images"></i>
                        </div>
                        <div>
                            <h2>Tour Images</h2>
                            <p>Upload images or enter URLs. Max 5MB per image.</p>
                        </div>
                    </div>
                    
                    <div class="images-grid">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                        <div class="image-upload-card" id="card-<?php echo $i; ?>">
                            <div class="image-preview" id="preview-<?php echo $i; ?>">
                                <i class="fas fa-image"></i>
                            </div>
                            <div class="image-label">
                                Image <?php echo $i; ?>
                                <?php if ($i === 1): ?><span class="main-badge">Main</span><?php endif; ?>
                            </div>
                            <input type="file" id="file_<?php echo $i; ?>" accept="image/*" style="display: none;" 
                                   onchange="handleFileUpload(<?php echo $i; ?>)">
                            <button type="button" class="upload-btn" onclick="document.getElementById('file_<?php echo $i; ?>').click()">
                                <i class="fas fa-upload"></i> Upload
                            </button>
                            <div class="upload-progress" id="progress-<?php echo $i; ?>">
                                <i class="fas fa-spinner fa-spin"></i> Uploading...
                            </div>
                            <input type="url" id="image_url_<?php echo $i; ?>" name="image_url_<?php echo $i; ?>" 
                                   class="url-input" placeholder="Or paste image URL">
                        </div>
                        <?php endfor; ?>
                    </div>
                </div>

                <!-- Settings -->
                <div class="form-section">
                    <div class="section-header">
                        <div class="section-icon settings">
                            <i class="fas fa-cog"></i>
                        </div>
                        <div>
                            <h2>Settings</h2>
                            <p>Configure visibility and featured status</p>
                        </div>
                    </div>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="status">Status <span class="required">*</span></label>
                            <select id="status" name="status" class="form-control" required>
                                <option value="active" selected>✅ Active - Visible and bookable</option>
                                <option value="draft">📝 Draft - Not visible to customers</option>
                                <option value="inactive">⏸️ Inactive - Hidden from listing</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label style="margin-bottom: 12px;">Featured Tour</label>
                            <label class="checkbox-wrapper">
                                <input type="checkbox" id="is_featured" name="is_featured" value="1">
                                <div>
                                    <span>⭐ Mark as Featured</span>
                                    <small>Featured tours appear at the top of listings</small>
                                </div>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Form Actions -->
                <div class="form-actions">
                    <a href="manage-tours.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Cancel
                    </a>
                    <div style="display: flex; gap: 12px;">
                        <button type="submit" name="save_draft" class="btn btn-secondary">
                            <i class="fas fa-save"></i> Save as Draft
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-check"></i> Create Tour
                        </button>
                    </div>
                </div>
            </div>
        </form>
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

        function handleFileUpload(imageNumber) {
            const fileInput = document.getElementById('file_' + imageNumber);
            const file = fileInput.files[0];
            
            if (!file) return;
            
            // Validate file type
            const validTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
            if (!validTypes.includes(file.type)) {
                alert('Please upload a valid image file (JPG, PNG, or WebP)');
                fileInput.value = '';
                return;
            }
            
            // Validate file size (5MB)
            if (file.size > 5 * 1024 * 1024) {
                alert('File size must be less than 5MB');
                fileInput.value = '';
                return;
            }
            
            // Show progress
            document.getElementById('progress-' + imageNumber).classList.add('show');
            
            // Upload file
            const formData = new FormData();
            formData.append('image', file);
            
            fetch('upload-image.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                document.getElementById('progress-' + imageNumber).classList.remove('show');
                
                if (data.success) {
                    // Update preview
                    const preview = document.getElementById('preview-' + imageNumber);
                    preview.innerHTML = '<img src="' + data.url + '" alt="Preview">';
                    
                    // Update URL input
                    document.getElementById('image_url_' + imageNumber).value = data.path;
                    
                    // Mark card as has-image
                    document.getElementById('card-' + imageNumber).classList.add('has-image');
                } else {
                    alert('Upload failed: ' + data.message);
                }
            })
            .catch(error => {
                document.getElementById('progress-' + imageNumber).classList.remove('show');
                alert('Upload error: ' + error);
            });
        }

        // Preview URL images on blur
        for (let i = 1; i <= 5; i++) {
            document.getElementById('image_url_' + i).addEventListener('blur', function() {
                const url = this.value;
                if (url) {
                    const preview = document.getElementById('preview-' + i);
                    const img = new Image();
                    img.onload = function() {
                        preview.innerHTML = '<img src="' + url + '" alt="Preview">';
                        document.getElementById('card-' + i).classList.add('has-image');
                    };
                    img.onerror = function() {
                        preview.innerHTML = '<i class="fas fa-exclamation-triangle" style="color: #e74c3c;"></i>';
                    };
                    img.src = url;
                }
            });
        }

        // Auto-resize textareas
        document.querySelectorAll('textarea').forEach(textarea => {
            textarea.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = Math.max(this.scrollHeight, 120) + 'px';
            });
        });
    </script>
</body>
</html>
