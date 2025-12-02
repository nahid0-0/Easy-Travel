<?php
/**
 * Tour Card Partial
 * Reusable tour card component
 * Expects $tour variable to be set
 */

if (!isset($tour)) {
    return;
}

// Helper function for URL-safe base64 encode (if not already defined)
if (!function_exists('base64url_encode')) {
    function base64url_encode($data) {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
?>
<div class="tour-card">
    <div class="tour-image">
        <img src="<?php echo htmlspecialchars($tour['image_url_1'] ?? '../images/default-tour.jpg'); ?>" 
             alt="<?php echo htmlspecialchars($tour['title']); ?>"
             onerror="this.src='../images/default-tour.jpg'">
        <?php if ($tour['is_featured']): ?>
            <span class="tour-badge">Featured</span>
        <?php endif; ?>
        <div class="tour-rating">
            <i class="fas fa-star"></i>
            <span>4.5</span>
        </div>
    </div>
    <div class="tour-content">
        <h3 class="tour-title"><?php echo htmlspecialchars($tour['title']); ?></h3>
        <p class="tour-description">
            <?php echo htmlspecialchars($tour['short_description'] ?? 'Experience an amazing adventure with this tour package.'); ?>
        </p>
        <div class="tour-meta">
            <span class="tour-meta-item">
                <i class="fas fa-clock"></i>
                <?php echo $tour['duration_days']; ?> Days
            </span>
            <span class="tour-meta-item">
                <i class="fas fa-users"></i>
                <?php echo $tour['min_travellers']; ?>-<?php echo $tour['max_travellers'] ?? '∞'; ?> People
            </span>
        </div>
        <div class="tour-footer">
            <div class="tour-price">
                <?php echo $tour['currency'] ?? 'BDT'; ?> <?php echo number_format($tour['base_price_per_person']); ?>
                <span>/person</span>
            </div>
            <div class="tour-actions">
                <a href="tour-details.php?tour=<?php echo base64url_encode('tour_' . $tour['id'] . '_et'); ?>" class="btn-view">
                    <i class="fas fa-eye"></i> View
                </a>
                <a href="book-tour.php?tour=<?php echo base64url_encode('tour_' . $tour['id'] . '_et'); ?>" class="btn-book">
                    <i class="fas fa-bookmark"></i> Book
                </a>
                <button type="button" class="btn-review" onclick="openReviewModal(<?php echo $tour['id']; ?>, '<?php echo htmlspecialchars(addslashes($tour['title'])); ?>')">
                    <i class="fas fa-pen"></i>
                </button>
            </div>
        </div>
    </div>
</div>
