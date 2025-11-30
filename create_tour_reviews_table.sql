-- Tour Reviews Table for Easy Travel
-- Run this SQL in phpMyAdmin or MySQL CLI

USE easy_travel;

-- Create tour_reviews table
CREATE TABLE IF NOT EXISTS tour_reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    
    -- Who wrote the review
    user_id INT NOT NULL,
    
    -- Which tour package
    tour_package_id INT NOT NULL,
    
    -- Which booking (optional - to verify they actually traveled)
    booking_id INT NULL,
    
    -- Rating (1-5 stars)
    rating TINYINT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    
    -- Review title and content
    review_title VARCHAR(255) NULL,
    review_text TEXT NOT NULL,
    
    -- Review status (for moderation)
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    
    -- Admin response (optional)
    admin_response TEXT NULL,
    admin_response_at TIMESTAMP NULL,
    
    -- Helpful votes
    helpful_count INT DEFAULT 0,
    
    -- Was this a verified purchase?
    is_verified_booking BOOLEAN DEFAULT FALSE,
    
    -- Meta timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Foreign keys
    CONSTRAINT fk_review_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
        
    CONSTRAINT fk_review_tour
        FOREIGN KEY (tour_package_id) REFERENCES tour_packages(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
        
    CONSTRAINT fk_review_booking
        FOREIGN KEY (booking_id) REFERENCES tour_bookings(id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    
    -- Indexes for better performance
    INDEX idx_tour_package_id (tour_package_id),
    INDEX idx_user_id (user_id),
    INDEX idx_status (status),
    INDEX idx_rating (rating),
    INDEX idx_created_at (created_at),
    
    -- Prevent duplicate reviews from same user for same tour
    UNIQUE KEY uq_user_tour_review (user_id, tour_package_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add some sample reviews (optional - comment out if not needed)
-- Make sure you have users with IDs 1, 2, 3 and tour_packages with IDs 1, 2

/*
INSERT INTO tour_reviews (user_id, tour_package_id, rating, review_title, review_text, status, is_verified_booking) VALUES
(1, 1, 5, 'Amazing Experience!', 'This tour was absolutely incredible. The guides were knowledgeable and friendly. Every detail was taken care of. Highly recommend!', 'approved', TRUE),
(2, 1, 4, 'Great Trip', 'Had a wonderful time. The itinerary was well planned. Only giving 4 stars because the hotel could have been better.', 'approved', TRUE),
(3, 1, 5, 'Best vacation ever', 'From start to finish, everything was perfect. The scenery was breathtaking and the food was delicious!', 'approved', FALSE);
*/

-- View to get average ratings and review counts per tour
CREATE OR REPLACE VIEW tour_ratings_summary AS
SELECT 
    tp.id as tour_package_id,
    tp.title as tour_title,
    COUNT(tr.id) as review_count,
    COALESCE(ROUND(AVG(tr.rating), 1), 0) as avg_rating,
    SUM(CASE WHEN tr.rating = 5 THEN 1 ELSE 0 END) as five_star_count,
    SUM(CASE WHEN tr.rating = 4 THEN 1 ELSE 0 END) as four_star_count,
    SUM(CASE WHEN tr.rating = 3 THEN 1 ELSE 0 END) as three_star_count,
    SUM(CASE WHEN tr.rating = 2 THEN 1 ELSE 0 END) as two_star_count,
    SUM(CASE WHEN tr.rating = 1 THEN 1 ELSE 0 END) as one_star_count
FROM tour_packages tp
LEFT JOIN tour_reviews tr ON tp.id = tr.tour_package_id AND tr.status = 'approved'
GROUP BY tp.id, tp.title;

SELECT 'Tour reviews table created successfully!' as message;
