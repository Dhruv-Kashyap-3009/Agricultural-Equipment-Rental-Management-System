CREATE DATABASE IF NOT EXISTS agri_rental_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE agri_rental_db;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    profile_photo VARCHAR(255) DEFAULT NULL,
    role ENUM('farmer', 'dealer', 'admin') DEFAULT 'farmer',
    is_verified TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL UNIQUE,
    icon VARCHAR(50),
    description TEXT
);

CREATE TABLE IF NOT EXISTS equipment (
    id INT AUTO_INCREMENT PRIMARY KEY,
    owner_id INT NOT NULL,
    category_id INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    brand VARCHAR(80),
    model VARCHAR(80),
    year_manufactured YEAR,
    condition_rating ENUM('excellent','good','fair','needs_repair') DEFAULT 'good',
    daily_rate DECIMAL(10,2) NOT NULL,
    weekly_rate DECIMAL(10,2),
    monthly_rate DECIMAL(10,2),
    deposit_amount DECIMAL(10,2) DEFAULT 0.00,
    location VARCHAR(150),
    latitude DECIMAL(10,8),
    longitude DECIMAL(11,8),
    images JSON,
    is_available TINYINT(1) DEFAULT 1,
    is_approved TINYINT(1) DEFAULT 0,
    total_rentals INT DEFAULT 0,
    avg_rating DECIMAL(3,2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id)
);

CREATE TABLE IF NOT EXISTS rentals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    renter_id INT NOT NULL,
    equipment_id INT NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    total_days INT NOT NULL,
    rate_type ENUM('daily','weekly','monthly') DEFAULT 'daily',
    total_amount DECIMAL(10,2) NOT NULL,
    deposit_paid DECIMAL(10,2) DEFAULT 0.00,
    status ENUM('pending','confirmed','active','completed','cancelled','disputed') DEFAULT 'pending',
    payment_status ENUM('unpaid','partial','paid','refunded') DEFAULT 'unpaid',
    pickup_location VARCHAR(200),
    return_notes TEXT,
    renter_rating TINYINT,
    renter_review TEXT,
    owner_rating TINYINT,
    owner_review TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (renter_id) REFERENCES users(id),
    FOREIGN KEY (equipment_id) REFERENCES equipment(id)
);

CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type VARCHAR(50) NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

INSERT INTO categories (name, icon, description) VALUES
('Tractors', '🚜', 'Wheeled and tracked tractors for field work'),
('Harvesters', '🌾', 'Combine harvesters and specialty crop harvesters'),
('Irrigation', '💧', 'Irrigation systems, pumps and sprinklers'),
('Tillers & Ploughs', '⚙️', 'Soil preparation equipment'),
('Seeders & Planters', '🌱', 'Precision planting and seeding machines'),
('Sprayers', '🧴', 'Crop protection spraying equipment'),
('Transport', '🚛', 'Farm trailers and transport vehicles'),
('Tools & Implements', '🔧', 'Hand tools and small implements')
ON DUPLICATE KEY UPDATE name=name;

-- Seed demo admin user (password: Admin@1234)
INSERT INTO users (username, email, password_hash, full_name, phone, role, is_verified) VALUES
('admin', 'admin@agrirental.com', '$2y$12$LQv3c1yqBWVHxkd0LHAkCOYz6TtxMaBTzS0I/3K5b1x0K5b1x0Kaa', 'Admin', '+91-1234567890', 'admin', 1)
ON DUPLICATE KEY UPDATE username=username;
