-- Add admin_notes and updated_at columns to tour_bookings table
-- Run this SQL if these columns don't exist

ALTER TABLE tour_bookings 
ADD COLUMN IF NOT EXISTS admin_notes TEXT DEFAULT NULL AFTER special_requests;

-- If your updated_at column doesn't exist, add it:
-- ALTER TABLE tour_bookings 
-- ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP AFTER created_at;

-- Update status ENUM to include REJECTED and COMPLETED
ALTER TABLE tour_bookings 
MODIFY COLUMN status ENUM('PENDING_CONFIRMATION','CONFIRMED','CANCELLED','ON_HOLD','REJECTED','COMPLETED') 
NOT NULL DEFAULT 'PENDING_CONFIRMATION';

-- Possible status values:
-- PENDING_CONFIRMATION - Booking made, waiting for customer to call and confirm
-- CONFIRMED - Admin approved after customer called
-- REJECTED - Admin rejected the booking
-- CANCELLED - Customer cancelled the booking
-- COMPLETED - Tour completed successfully
-- ON_HOLD - Booking is on hold
