<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.html');
    exit;
}

if (!isset($_GET['id'])) {
    header('Location: manage-tours.php');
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
    
    $tourId = intval($_GET['id']);
    $stmt = $pdo->prepare("SELECT * FROM tour_packages WHERE id = ?");
    $stmt->execute([$tourId]);
    $tour = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$tour) {
        header('Location: manage-tours.php');
        exit;
    }
    
} catch(PDOException $e) {
    die("Database error");
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $duration_days = intval($_POST['duration_days'] ?? 0);
    $base_price_per_person = floatval($_POST['base_price_per_person'] ?? 0);
    $short_description = trim($_POST['short_description'] ?? '');
    $full_description = trim($_POST['full_description'] ?? '');
    $itinerary_summary = trim($_POST['itinerary_summary'] ?? '');
    $inclusions = trim($_POST['inclusions'] ?? '');
    $exclusions = trim($_POST['exclusions'] ?? '');
    $highlights = trim($_POST['highlights'] ?? '');
    $min_travellers = intval($_POST['min_travellers'] ?? 1);
    $max_travellers = !empty($_POST['max_travellers']) ? intval($_POST['max_travellers']) : null;
    $status = $_POST['status'] ?? 'draft';
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    $image_url_1 = trim($_POST['image_url_1'] ?? '');
    $image_url_2 = trim($_POST['image_url_2'] ?? '');
    $image_url_3 = trim($_POST['image_url_3'] ?? '');
    $image_url_4 = trim($_POST['image_url_4'] ?? '');
    $image_url_5 = trim($_POST['image_url_5'] ?? '');
    
    // Generate new slug if title changed
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title), '-'));
    
    try {
        // Check if slug already exists (excluding current tour)
        $stmt = $pdo->prepare("SELECT id FROM tour_packages WHERE slug = ? AND id != ?");
        $stmt->execute([$slug, $tourId]);
        if ($stmt->fetch()) {
            $slug .= '-' . time();
        }
        
        // Update tour package
        $stmt = $pdo->prepare("
            UPDATE tour_packages SET
                title = ?, slug = ?, duration_days = ?, base_price_per_person = ?,
                short_description = ?, full_description = ?, itinerary_summary = ?,
                inclusions = ?, exclusions = ?, highlights = ?,
                image_url_1 = ?, image_url_2 = ?, image_url_3 = ?, image_url_4 = ?, image_url_5 = ?,
                min_travellers = ?, max_travellers = ?, is_featured = ?, status = ?
            WHERE id = ?
        ");
        
        $stmt->execute([
            $title, $slug, $duration_days, $base_price_per_person, $short_description,
            $full_description, $itinerary_summary, $inclusions, $exclusions, $highlights,
            $image_url_1, $image_url_2, $image_url_3, $image_url_4, $image_url_5,
            $min_travellers, $max_travellers, $is_featured, $status, $tourId
        ]);
        
        header('Location: manage-tours.php?success=1');
        exit;
        
    } catch(PDOException $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Tour Package - Easy Travel</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .form-container {
            max-width: 900px;
            margin: 100px auto 50px;
            padding: 30px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .form-container h1 {
            margin-bottom: 30px;
            color: #333;
        }
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }
        .form-group-full {
            grid-column: 1 / -1;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 600;
        }
        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }
        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }
        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-primary {
            background: #667eea;
            color: white;
        }
        .btn-primary:hover {
            background: #5568d3;
        }
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        .btn-secondary:hover {
            background: #5a6268;
        }
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .checkbox-group input[type="checkbox"] {
            width: auto;
        }
        .image-upload-section {
            display: flex;
            align-items: flex-start;
            gap: 15px;
        }
        .image-preview {
            width: 100px;
            height: 100px;
            border: 2px dashed #ddd;
            border-radius: 5px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            background: #f8f9fa;
        }
        .image-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .image-preview i {
            font-size: 32px;
            color: #ccc;
        }
        .upload-btn {
            background: #667eea;
            color: white;
            padding: 8px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
        }
        .upload-btn:hover {
            background: #5568d3;
        }
        .remove-btn {
            background: #f5576c;
            color: white;
            padding: 6px 12px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 12px;
            margin-left: 10px;
        }
        .remove-btn:hover {
            background: #e04455;
        }
        .upload-progress {
            display: none;
            color: #667eea;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <img src="../images/logo photo .png" alt="Easy Travel Logo">
        <nav class="navbar">
            <ul>
                <li><a href="home.php">Dashboard</a></li>
                <li><a href="manage-tours.php">Manage Tours</a></li>
                <li><a href="profile.php">Profile</a></li>
                <li><a href="#" onclick="logout()">Logout</a></li>
            </ul>
        </nav>
    </header>

    <div class="form-container">
        <h1><i class="fas fa-edit"></i> Edit Tour Package</h1>

        <?php if (isset($error)): ?>
            <div class="alert-error">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-grid">
                <div class="form-group-full">
                    <label for="title">Tour Title *</label>
                    <input type="text" id="title" name="title" required value="<?php echo htmlspecialchars($tour['title']); ?>">
                </div>

                <div class="form-group">
                    <label for="duration_days">Duration (Days) *</label>
                    <input type="number" id="duration_days" name="duration_days" required min="1" value="<?php echo $tour['duration_days']; ?>">
                </div>

                <div class="form-group">
                    <label for="base_price_per_person">Price per Person (BDT) *</label>
                    <input type="number" id="base_price_per_person" name="base_price_per_person" required min="0" step="0.01" value="<?php echo $tour['base_price_per_person']; ?>">
                </div>

                <div class="form-group">
                    <label for="min_travellers">Minimum Travellers</label>
                    <input type="number" id="min_travellers" name="min_travellers" value="<?php echo $tour['min_travellers']; ?>" min="1">
                </div>

                <div class="form-group">
                    <label for="max_travellers">Maximum Travellers</label>
                    <input type="number" id="max_travellers" name="max_travellers" min="1" value="<?php echo $tour['max_travellers']; ?>">
                </div>

                <div class="form-group-full">
                    <label for="short_description">Short Description *</label>
                    <textarea id="short_description" name="short_description" required><?php echo htmlspecialchars($tour['short_description']); ?></textarea>
                </div>

                <div class="form-group-full">
                    <label for="full_description">Full Description *</label>
                    <textarea id="full_description" name="full_description" required><?php echo htmlspecialchars($tour['full_description']); ?></textarea>
                </div>

                <div class="form-group-full">
                    <label for="itinerary_summary">Itinerary Summary</label>
                    <textarea id="itinerary_summary" name="itinerary_summary"><?php echo htmlspecialchars($tour['itinerary_summary']); ?></textarea>
                </div>

                <div class="form-group-full">
                    <label for="inclusions">What's Included</label>
                    <textarea id="inclusions" name="inclusions"><?php echo htmlspecialchars($tour['inclusions']); ?></textarea>
                </div>

                <div class="form-group-full">
                    <label for="exclusions">What's Not Included</label>
                    <textarea id="exclusions" name="exclusions"><?php echo htmlspecialchars($tour['exclusions']); ?></textarea>
                </div>

                <div class="form-group-full">
                    <label for="highlights">Tour Highlights</label>
                    <textarea id="highlights" name="highlights"><?php echo htmlspecialchars($tour['highlights']); ?></textarea>
                </div>

                <div class="form-group-full">
                    <h3 style="margin-top: 20px; margin-bottom: 15px; color: #333;">Tour Images</h3>
                    <p style="color: #666; font-size: 14px; margin-bottom: 15px;">Upload new images or enter URLs. Maximum 5 images, 5MB each.</p>
                </div>

                <div class="form-group-full">
                    <label for="image_url_1">Image 1 (Main)</label>
                    <div class="image-upload-section">
                        <div class="image-preview" id="preview-1">
                            <?php if (!empty($tour['image_url_1'])): ?>
                                <?php 
                                $imgSrc = (strpos($tour['image_url_1'], 'http') === 0) 
                                    ? htmlspecialchars($tour['image_url_1']) 
                                    : '../' . htmlspecialchars($tour['image_url_1']);
                                ?>
                                <img src="<?php echo $imgSrc; ?>" alt="Preview">
                            <?php else: ?>
                                <i class="fas fa-image"></i>
                            <?php endif; ?>
                        </div>
                        <div style="flex: 1;">
                            <input type="file" id="file_1" accept="image/*" style="display: none;" onchange="handleFileUpload(1)">
                            <button type="button" class="upload-btn" onclick="document.getElementById('file_1').click()">
                                <i class="fas fa-upload"></i> Upload New
                            </button>
                            <?php if (!empty($tour['image_url_1'])): ?>
                            <button type="button" class="remove-btn" onclick="removeImage(1)">
                                <i class="fas fa-times"></i> Remove
                            </button>
                            <?php endif; ?>
                            <span class="upload-progress" id="progress-1">Uploading...</span>
                            <div style="margin-top: 10px;">
                                <input type="url" id="image_url_1" name="image_url_1" value="<?php echo htmlspecialchars($tour['image_url_1']); ?>" placeholder="Or enter image URL" style="width: 100%;">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="form-group-full">
                    <label for="image_url_2">Image 2</label>
                    <div class="image-upload-section">
                        <div class="image-preview" id="preview-2">
                            <?php if (!empty($tour['image_url_2'])): ?>
                                <?php 
                                $imgSrc = (strpos($tour['image_url_2'], 'http') === 0) 
                                    ? htmlspecialchars($tour['image_url_2']) 
                                    : '../' . htmlspecialchars($tour['image_url_2']);
                                ?>
                                <img src="<?php echo $imgSrc; ?>" alt="Preview">
                            <?php else: ?>
                                <i class="fas fa-image"></i>
                            <?php endif; ?>
                        </div>
                        <div style="flex: 1;">
                            <input type="file" id="file_2" accept="image/*" style="display: none;" onchange="handleFileUpload(2)">
                            <button type="button" class="upload-btn" onclick="document.getElementById('file_2').click()">
                                <i class="fas fa-upload"></i> Upload New
                            </button>
                            <?php if (!empty($tour['image_url_2'])): ?>
                            <button type="button" class="remove-btn" onclick="removeImage(2)">
                                <i class="fas fa-times"></i> Remove
                            </button>
                            <?php endif; ?>
                            <span class="upload-progress" id="progress-2">Uploading...</span>
                            <div style="margin-top: 10px;">
                                <input type="url" id="image_url_2" name="image_url_2" value="<?php echo htmlspecialchars($tour['image_url_2']); ?>" placeholder="Or enter image URL" style="width: 100%;">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="form-group-full">
                    <label for="image_url_3">Image 3</label>
                    <div class="image-upload-section">
                        <div class="image-preview" id="preview-3">
                            <?php if (!empty($tour['image_url_3'])): ?>
                                <?php 
                                $imgSrc = (strpos($tour['image_url_3'], 'http') === 0) 
                                    ? htmlspecialchars($tour['image_url_3']) 
                                    : '../' . htmlspecialchars($tour['image_url_3']);
                                ?>
                                <img src="<?php echo $imgSrc; ?>" alt="Preview">
                            <?php else: ?>
                                <i class="fas fa-image"></i>
                            <?php endif; ?>
                        </div>
                        <div style="flex: 1;">
                            <input type="file" id="file_3" accept="image/*" style="display: none;" onchange="handleFileUpload(3)">
                            <button type="button" class="upload-btn" onclick="document.getElementById('file_3').click()">
                                <i class="fas fa-upload"></i> Upload New
                            </button>
                            <?php if (!empty($tour['image_url_3'])): ?>
                            <button type="button" class="remove-btn" onclick="removeImage(3)">
                                <i class="fas fa-times"></i> Remove
                            </button>
                            <?php endif; ?>
                            <span class="upload-progress" id="progress-3">Uploading...</span>
                            <div style="margin-top: 10px;">
                                <input type="url" id="image_url_3" name="image_url_3" value="<?php echo htmlspecialchars($tour['image_url_3']); ?>" placeholder="Or enter image URL" style="width: 100%;">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="form-group-full">
                    <label for="image_url_4">Image 4</label>
                    <div class="image-upload-section">
                        <div class="image-preview" id="preview-4">
                            <?php if (!empty($tour['image_url_4'])): ?>
                                <?php 
                                $imgSrc = (strpos($tour['image_url_4'], 'http') === 0) 
                                    ? htmlspecialchars($tour['image_url_4']) 
                                    : '../' . htmlspecialchars($tour['image_url_4']);
                                ?>
                                <img src="<?php echo $imgSrc; ?>" alt="Preview">
                            <?php else: ?>
                                <i class="fas fa-image"></i>
                            <?php endif; ?>
                        </div>
                        <div style="flex: 1;">
                            <input type="file" id="file_4" accept="image/*" style="display: none;" onchange="handleFileUpload(4)">
                            <button type="button" class="upload-btn" onclick="document.getElementById('file_4').click()">
                                <i class="fas fa-upload"></i> Upload New
                            </button>
                            <?php if (!empty($tour['image_url_4'])): ?>
                            <button type="button" class="remove-btn" onclick="removeImage(4)">
                                <i class="fas fa-times"></i> Remove
                            </button>
                            <?php endif; ?>
                            <span class="upload-progress" id="progress-4">Uploading...</span>
                            <div style="margin-top: 10px;">
                                <input type="url" id="image_url_4" name="image_url_4" value="<?php echo htmlspecialchars($tour['image_url_4']); ?>" placeholder="Or enter image URL" style="width: 100%;">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="form-group-full">
                    <label for="image_url_5">Image 5</label>
                    <div class="image-upload-section">
                        <div class="image-preview" id="preview-5">
                            <?php if (!empty($tour['image_url_5'])): ?>
                                <?php 
                                $imgSrc = (strpos($tour['image_url_5'], 'http') === 0) 
                                    ? htmlspecialchars($tour['image_url_5']) 
                                    : '../' . htmlspecialchars($tour['image_url_5']);
                                ?>
                                <img src="<?php echo $imgSrc; ?>" alt="Preview">
                            <?php else: ?>
                                <i class="fas fa-image"></i>
                            <?php endif; ?>
                        </div>
                        <div style="flex: 1;">
                            <input type="file" id="file_5" accept="image/*" style="display: none;" onchange="handleFileUpload(5)">
                            <button type="button" class="upload-btn" onclick="document.getElementById('file_5').click()">
                                <i class="fas fa-upload"></i> Upload New
                            </button>
                            <?php if (!empty($tour['image_url_5'])): ?>
                            <button type="button" class="remove-btn" onclick="removeImage(5)">
                                <i class="fas fa-times"></i> Remove
                            </button>
                            <?php endif; ?>
                            <span class="upload-progress" id="progress-5">Uploading...</span>
                            <div style="margin-top: 10px;">
                                <input type="url" id="image_url_5" name="image_url_5" value="<?php echo htmlspecialchars($tour['image_url_5']); ?>" placeholder="Or enter image URL" style="width: 100%;">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="status">Status *</label>
                    <select id="status" name="status" required>
                        <option value="draft" <?php echo $tour['status'] === 'draft' ? 'selected' : ''; ?>>Draft</option>
                        <option value="active" <?php echo $tour['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo $tour['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="checkbox-group">
                        <input type="checkbox" id="is_featured" name="is_featured" value="1" <?php echo $tour['is_featured'] ? 'checked' : ''; ?>>
                        <span>Mark as Featured</span>
                    </label>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Update Tour Package
                </button>
                <button type="button" class="btn btn-secondary" onclick="window.location.href='manage-tours.php'">
                    <i class="fas fa-times"></i> Cancel
                </button>
            </div>
        </form>
    </div>

    <script>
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
            document.getElementById('progress-' + imageNumber).style.display = 'inline';
            
            // Upload file
            const formData = new FormData();
            formData.append('image', file);
            
            fetch('upload-image.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                document.getElementById('progress-' + imageNumber).style.display = 'none';
                
                if (data.success) {
                    // Update preview
                    const preview = document.getElementById('preview-' + imageNumber);
                    preview.innerHTML = '<img src="' + data.url + '" alt="Preview">';
                    
                    // Update URL input
                    document.getElementById('image_url_' + imageNumber).value = data.path;
                    
                    // Update remove button visibility
                    location.reload();
                } else {
                    alert('Upload failed: ' + data.message);
                }
            })
            .catch(error => {
                document.getElementById('progress-' + imageNumber).style.display = 'none';
                alert('Upload error: ' + error);
            });
        }

        function removeImage(imageNumber) {
            if (confirm('Are you sure you want to remove this image?')) {
                document.getElementById('image_url_' + imageNumber).value = '';
                const preview = document.getElementById('preview-' + imageNumber);
                preview.innerHTML = '<i class="fas fa-image"></i>';
            }
        }

        // Preview existing URL images when URL changes
        for (let i = 1; i <= 5; i++) {
            document.getElementById('image_url_' + i).addEventListener('blur', function() {
                const url = this.value;
                if (url) {
                    const preview = document.getElementById('preview-' + i);
                    preview.innerHTML = '<img src="' + url + '" alt="Preview">';
                }
            });
        }
    </script>
</body>
</html>
