-- Create database if not exists
CREATE DATABASE IF NOT EXISTS easy_travel;

-- Use the database
USE easy_travel;

-- Create users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('customer','admin') NOT NULL DEFAULT 'customer',
    status ENUM('active','inactive','suspended') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_email (email),
    INDEX idx_role (role),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create tour_packages table
CREATE TABLE IF NOT EXISTS tour_packages (
    -- Primary identification
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    slug VARCHAR(255) NOT NULL UNIQUE,
    destination_id INT,
    
    -- Duration and pricing
    duration_days INT NOT NULL,
    base_price_per_person DECIMAL(10, 2) NOT NULL,
    currency VARCHAR(10) DEFAULT 'BDT',
    
    -- Content & details
    short_description TEXT,
    full_description TEXT,
    itinerary_summary TEXT,
    inclusions TEXT,
    exclusions TEXT,
    highlights TEXT,
    
    -- Image URLs
    image_url_1 VARCHAR(500),
    image_url_2 VARCHAR(500),
    image_url_3 VARCHAR(500),
    image_url_4 VARCHAR(500),
    image_url_5 VARCHAR(500),
    
    -- Booking & rules
    min_travellers INT DEFAULT 1,
    max_travellers INT,
    is_featured BOOLEAN DEFAULT FALSE,
    status ENUM('active', 'inactive', 'draft') DEFAULT 'draft',
    
    -- Meta timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Indexes for better performance
    INDEX idx_slug (slug),
    INDEX idx_destination (destination_id),
    INDEX idx_status (status),
    INDEX idx_featured (is_featured)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create hotel_bookings table
CREATE TABLE IF NOT EXISTS hotel_bookings (
    id                      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    -- User who booked (optional)
    user_id                 INT UNSIGNED NULL,

    -- Hotel info (denormalized)
    hotel_name              VARCHAR(255) NOT NULL,
    hotel_address           VARCHAR(255) NULL,
    hotel_city              VARCHAR(100) NULL,
    hotel_country           VARCHAR(100) NULL,
    hotel_star_rating       TINYINT UNSIGNED NULL,

    -- Room info (denormalized)
    room_type_name          VARCHAR(150) NOT NULL,
    room_bed_type           VARCHAR(50) NULL,
    room_max_occupancy      TINYINT UNSIGNED NULL,
    rooms_count             TINYINT UNSIGNED NOT NULL DEFAULT 1,

    -- Guest & contact info
    primary_guest_name      VARCHAR(150) NOT NULL,
    primary_guest_phone     VARCHAR(50) NOT NULL,
    primary_guest_email     VARCHAR(150) NOT NULL,
    guests_adults           TINYINT UNSIGNED NOT NULL DEFAULT 1,
    guests_children         TINYINT UNSIGNED NOT NULL DEFAULT 0,
    guest_details_json      JSON NULL,

    -- Stay details
    check_in_date           DATE NOT NULL,
    check_out_date          DATE NOT NULL,
    total_nights            SMALLINT UNSIGNED NOT NULL,

    -- Pricing snapshot (no online payment)
    rate_per_night          DECIMAL(10,2) NOT NULL,
    currency                VARCHAR(10) NOT NULL DEFAULT 'BDT',
    total_amount            DECIMAL(10,2) NOT NULL,
    price_breakdown_json    JSON NULL,

    -- Booking meta & status
    booking_reference       VARCHAR(50) NOT NULL UNIQUE,
    status                  ENUM('PENDING_CONFIRMATION','CONFIRMED','CANCELLED','ON_HOLD')
                            NOT NULL DEFAULT 'PENDING_CONFIRMATION',
    channel                 ENUM('web','agent','phone') NOT NULL DEFAULT 'web',
    special_requests        TEXT NULL,

    created_at              DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at              DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Indexes for better performance
    INDEX idx_user_id (user_id),
    INDEX idx_booking_reference (booking_reference),
    INDEX idx_status (status),
    INDEX idx_check_in (check_in_date),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create admin_profiles table
CREATE TABLE IF NOT EXISTS admin_profiles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    
    -- Link to users table
    user_id INT NOT NULL,
    
    -- Basic info
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL,
    phone VARCHAR(50) NOT NULL,
    
    -- Role & responsibilities
    role_title VARCHAR(100) NOT NULL,      -- e.g., "Super Admin", "Sales Agent"
    department VARCHAR(100) NULL,          -- e.g., "Operations", "Sales"
    is_super_admin BOOLEAN DEFAULT FALSE,
    
    -- Branch / office (optional)
    office_location VARCHAR(150) NULL,
    
    -- Permissions (you can also handle this purely in app logic)
    permissions_json JSON NULL,            -- e.g., modules they can access
    
    admin_status ENUM('active','inactive') DEFAULT 'active',
    
    -- Meta
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Constraints & indexes
    CONSTRAINT fk_admin_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    
    UNIQUE KEY uq_admin_user (user_id),
    INDEX idx_admin_email (email),
    INDEX idx_admin_status (admin_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create customer_profiles table
CREATE TABLE IF NOT EXISTS customer_profiles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    
    -- Link to users table
    user_id INT NOT NULL,
    
    -- Basic info
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    phone VARCHAR(50) NOT NULL,
    alt_phone VARCHAR(50) NULL,
    
    -- Contact & address
    email VARCHAR(150) NOT NULL,
    address_line1 VARCHAR(255) NULL,
    address_line2 VARCHAR(255) NULL,
    city VARCHAR(100) NULL,
    state VARCHAR(100) NULL,
    postal_code VARCHAR(20) NULL,
    country VARCHAR(100) NULL,
    
    -- Optional travel-related info
    date_of_birth DATE NULL,
    gender ENUM('male','female','other') NULL,
    passport_no VARCHAR(50) NULL,
    passport_expiry DATE NULL,
    
    -- Preferences
    preferred_language VARCHAR(20) DEFAULT 'en',
    preferred_currency VARCHAR(10) DEFAULT 'BDT',
    
    -- Loyalty / status (optional)
    loyalty_points INT DEFAULT 0,
    customer_status ENUM('active','inactive','banned') DEFAULT 'active',
    
    -- Meta
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Constraints & indexes
    CONSTRAINT fk_customer_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    
    UNIQUE KEY uq_customer_user (user_id),
    INDEX idx_customer_email (email),
    INDEX idx_customer_status (customer_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create tour_bookings table
CREATE TABLE IF NOT EXISTS tour_bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    
    -- Who booked (can be NULL if you allow guest checkout)
    user_id INT NULL,
    
    -- Which tour package
    tour_package_id INT NOT NULL,
    
    -- Booking info
    booking_reference VARCHAR(50) NOT NULL UNIQUE,
    travellers_adults INT NOT NULL DEFAULT 1,
    travellers_children INT NOT NULL DEFAULT 0,
    travellers_infants INT NOT NULL DEFAULT 0,
    
    start_date DATE NOT NULL,
    end_date DATE NULL,  -- optional; you can calculate from duration_days if you want
    
    -- Price snapshot (even if payment is offline)
    price_per_person DECIMAL(10,2) NOT NULL,
    currency VARCHAR(10) NOT NULL DEFAULT 'BDT',
    total_price DECIMAL(10,2) NOT NULL,
    
    status ENUM('PENDING_CONFIRMATION','CONFIRMED','CANCELLED','ON_HOLD','REJECTED','COMPLETED')
           NOT NULL DEFAULT 'PENDING_CONFIRMATION',
    special_requests TEXT NULL,
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Foreign keys
    CONSTRAINT fk_tour_booking_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE SET NULL ON UPDATE CASCADE,
        
    CONSTRAINT fk_tour_booking_package
        FOREIGN KEY (tour_package_id) REFERENCES tour_packages(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    
    -- Indexes
    INDEX idx_user_id (user_id),
    INDEX idx_tour_package_id (tour_package_id),
    INDEX idx_status (status),
    INDEX idx_start_date (start_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
