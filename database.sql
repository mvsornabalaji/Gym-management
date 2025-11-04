-- Gym Management System Database Schema

-- Create database
CREATE DATABASE IF NOT EXISTS gym_management;
USE gym_management;

-- Categories table
CREATE TABLE categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Package types table
CREATE TABLE package_types (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Packages table
CREATE TABLE packages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    category_id INT,
    package_type_id INT,
    price DECIMAL(10,2) NOT NULL,
    duration VARCHAR(50) NOT NULL, -- or use duration_in_days INT
    description TEXT,
    features TEXT, -- or normalize into package_features table
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_category_id (category_id),
    INDEX idx_package_type_id (package_type_id),
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    FOREIGN KEY (package_type_id) REFERENCES package_types(id) ON DELETE SET NULL
);



-- Users table
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'member') DEFAULT 'member',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE admin_login (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin') DEFAULT 'admin',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Workout schedules table
CREATE TABLE workout_schedules (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(100) NOT NULL,
    day_of_week VARCHAR(20) NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    workout_type VARCHAR(50) NOT NULL,
    trainer VARCHAR(100),
    description TEXT,
    max_participants INT DEFAULT NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Bookings table
CREATE TABLE bookings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    package_id INT,
    total_price DECIMAL(10,2) NOT NULL,
    payment_status ENUM('pending', 'partial', 'full') DEFAULT 'pending',
    booking_date DATE NOT NULL,
    status ENUM('active', 'cancelled', 'completed') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (package_id) REFERENCES packages(id) ON DELETE CASCADE
);

-- Payment methods table
CREATE TABLE payment_methods (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    icon VARCHAR(50) DEFAULT 'fas fa-credit-card',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Payments table
CREATE TABLE payments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    booking_id INT,
    amount DECIMAL(10,2) NOT NULL,
    payment_type ENUM('partial', 'full') NOT NULL,
    payment_method_id INT,
    transaction_id VARCHAR(255),
    payment_status ENUM('pending', 'completed', 'failed') DEFAULT 'completed',
    payment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    notes TEXT,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    FOREIGN KEY (payment_method_id) REFERENCES payment_methods(id) ON DELETE SET NULL
);

-- Insert sample data
INSERT INTO categories (name, description) VALUES
('Fitness', 'General fitness and wellness programs'),
('Strength Training', 'Muscle building and strength programs'),
('Cardio', 'Cardiovascular fitness programs'),
('Yoga', 'Flexibility and mindfulness programs');

INSERT INTO package_types (name, description) VALUES
('Basic', 'Essential fitness programs'),
('Premium', 'Advanced fitness programs with personal training'),
('VIP', 'Exclusive programs with dedicated trainers'),
('Group', 'Group fitness sessions');

-- Insert sample payment methods
INSERT INTO payment_methods (name, description, icon) VALUES
('Cash', 'Cash payment at the gym counter', 'fas fa-money-bill-wave'),
('Credit Card', 'Payment via credit card', 'fas fa-credit-card'),
('Debit Card', 'Payment via debit card', 'fas fa-credit-card'),
('UPI', 'Unified Payments Interface (Google Pay, PhonePe, etc.)', 'fas fa-mobile-alt'),
('Net Banking', 'Online banking transfer', 'fas fa-university'),
('Digital Wallet', 'PayTM, Amazon Pay, etc.', 'fas fa-wallet'),
('Bank Transfer', 'Direct bank account transfer', 'fas fa-exchange-alt'),
('Cheque', 'Payment by cheque', 'fas fa-file-invoice');

INSERT INTO packages (name, category_id, package_type_id, price, duration, description, features) VALUES
('Basic Fitness', 1, 1, 999, '1 Month', 'Basic fitness program for beginners', 'Gym access, Basic equipment, Group classes'),
('Premium Fitness', 1, 2, 1599, '6 Month', 'Premium fitness program with personal training', 'Gym access, Personal trainer, All equipment, Nutrition plan'),
('Strength Pro', 2, 2, 2000, '3 Month', 'Advanced strength training program', 'Gym access, Personal trainer, Strength equipment, Progress tracking'),
('Cardio Blast', 3, 1, 1299, '6 Month', 'High-intensity cardio program', 'Gym access, Cardio equipment, Group classes, Heart rate monitoring'),
('Yoga Zen', 4, 3, 6599, '3 Month', 'Premium yoga program', 'Yoga studio access, Personal instructor, Meditation sessions, Wellness consultation'),
('Basic Fitness With Trainer', 1, 1,15999 , '3 Month', 'Basic fitness program for beginners', 'Gym access, Basic equipment, Group classes'),
('Premium Fitness With Trainer', 1, 2, 10000, '3 Month', 'Premium fitness program with personal training', 'Gym access, Personal trainer, All equipment, Nutrition plan'),
('Strength Pro With Trainer', 2, 2, 5999, '2 Month', 'Advanced strength training program', 'Gym access, Personal trainer, Strength equipment, Progress tracking'),
('Cardio Blast With Trainer', 3, 1, 6000, '3 Month', 'High-intensity cardio program', 'Gym access, Cardio equipment, Group classes, Heart rate monitoring'),
('Yoga Zen With Trainer', 4, 3, 5999, '3 Month', 'Premium yoga program', 'Yoga studio access, Personal instructor, Meditation sessions, Wellness consultation');



SELECT * from packages;
DELETE FROM packages;;
-- Insert admin user (password: admin123)
INSERT INTO admin_login (name, email, phone, address, password, role) VALUES
('Admin User', 'balaji9585@gmail.com', '1234567890', 'Admin Address', '12022003', 'admin');
INSERT INTO users (name, email, phone, address, password, role) VALUES
('Balaji', 'balaji@gmail.com', '+1234567890', '123 Main St, New York, USA', '9585740928', 'member');
SELECT* FROM users;
SELECT * FROM admin_login;
DELETE*FROM users;


-- Insert sample workout schedules
INSERT INTO workout_schedules (title, day_of_week, start_time, end_time, workout_type, trainer, description) VALUES
('Morning Cardio', 'Monday', '06:00:00', '07:00:00', 'Cardio', 'Balaji', 'High-intensity cardio workout to start your week'),
('Strength Training', 'Monday', '18:00:00', '19:30:00', 'Strength Training', 'Ajay', 'Full body strength training session'),
('Yoga Flow', 'Tuesday', '07:00:00', '08:00:00', 'Yoga', 'Nirmal', 'Gentle yoga flow for flexibility and relaxation'),
('HIIT Workout', 'Wednesday', '06:30:00', '07:30:00', 'HIIT', 'Sam', 'High-intensity interval training'),
('Pilates Core', 'Thursday', '17:00:00', '18:00:00', 'Pilates', 'David', 'Core strengthening and stability training'),
('Zumba Dance', 'Friday', '19:00:00', '20:00:00', 'Devak', '', 'Fun dance fitness workout'),
('Weekend Yoga', 'Saturday', '09:00:00', '10:00:00', 'Yoga', 'Kevin', 'Weekend relaxation yoga session'),
('Sunday Stretch', 'Sunday', '10:00:00', '11:00:00', 'Yoga', 'DK', 'Gentle stretching and recovery session');
DELETE from workout_schedules;
-- Payment methods table
CREATE TABLE IF NOT EXISTS payment_methods (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    is_active BOOLEAN DEFAULT 1,
    processing_fee DECIMAL(5,2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert default payment methods
INSERT INTO payment_methods (name, description, is_active, processing_fee)
VALUES
('Cash', 'Cash payment at gym counter', 1, 0.00),
('Credit Card', 'Credit card payment', 1, 2.50),
('Debit Card', 'Debit card payment', 1, 1.50),
('UPI', 'UPI payment (PhonePe, GPay, Paytm)', 1, 0.50),
('Net Banking', 'Online banking transfer', 1, 1.00),
('Digital Wallet', 'Digital wallet payment', 1, 1.00);

-- User feedback table
CREATE TABLE user_feedback (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    feedback_type ENUM('general', 'service', 'facility', 'trainer', 'package', 'complaint', 'suggestion') DEFAULT 'general',
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    rating INT CHECK (rating >= 1 AND rating <= 5),
    status ENUM('pending', 'reviewed', 'resolved', 'closed') DEFAULT 'pending',
    admin_response TEXT,
    responded_by INT,
    responded_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (responded_by) REFERENCES admin_login(id) ON DELETE SET NULL,
    INDEX idx_user_id (user_id),
    INDEX idx_status (status),
    INDEX idx_feedback_type (feedback_type)
);

-- Feedback categories for better organization
CREATE TABLE feedback_categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert default feedback categories
INSERT INTO feedback_categories (name, description) VALUES
('General Feedback', 'General comments and suggestions'),
('Service Quality', 'Feedback about gym services'),
('Facility & Equipment', 'Comments about gym facilities and equipment'),
('Trainer Performance', 'Feedback about personal trainers'),
('Package & Pricing', 'Comments about gym packages and pricing'),
('Complaints', 'Issues and complaints'),
('Suggestions', 'Improvement suggestions');

-- Feedback attachments (optional - for images/documents)
CREATE TABLE feedback_attachments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    feedback_id INT NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_type VARCHAR(50),
    file_size INT,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (feedback_id) REFERENCES user_feedback(id) ON DELETE CASCADE
);
-- Feedback System Tables for Gym Management System

-- User feedback table

-- Feedback categories for better organization


-- Insert default feedback categories


-- Feedback attachments (optional - for images/documents)

-- Feedback System Tables for Gym Management System
-- Run this SQL in phpMyAdmin or MySQL command line

USE gym_management;

-- User feedback table
CREATE TABLE IF NOT EXISTS user_feedback (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    feedback_type ENUM('general', 'service', 'facility', 'trainer', 'package', 'complaint', 'suggestion') DEFAULT 'general',
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    rating INT CHECK (rating >= 1 AND rating <= 5),
    status ENUM('pending', 'reviewed', 'resolved', 'closed') DEFAULT 'pending',
    admin_response TEXT,
    responded_by INT,
    responded_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    INDEX idx_status (status),
    INDEX idx_feedback_type (feedback_type)
);

-- Add foreign key constraints if tables exist
-- Note: Run these only if users and admin_login tables exist
-- ALTER TABLE user_feedback ADD FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE;
-- ALTER TABLE user_feedback ADD FOREIGN KEY (responded_by) REFERENCES admin_login(id) ON DELETE SET NULL;

-- Feedback categories for better organization
CREATE TABLE IF NOT EXISTS feedback_categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert default feedback categories
INSERT IGNORE INTO feedback_categories (name, description) VALUES
('General Feedback', 'General comments and suggestions'),
('Service Quality', 'Feedback about gym services'),
('Facility & Equipment', 'Comments about gym facilities and equipment'),
('Trainer Performance', 'Feedback about personal trainers'),
('Package & Pricing', 'Comments about gym packages and pricing'),
('Complaints', 'Issues and complaints'),
('Suggestions', 'Improvement suggestions');

-- Feedback attachments (optional - for images/documents)
CREATE TABLE IF NOT EXISTS feedback_attachments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    feedback_id INT NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_type VARCHAR(50),
    file_size INT,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (feedback_id) REFERENCES user_feedback(id) ON DELETE CASCADE
);

-- Insert some sample feedback for testing (optional)
-- Note: This assumes user with id=1 exists
INSERT IGNORE INTO user_feedback (user_id, feedback_type, subject, message, rating) VALUES
(1, 'general', 'Great gym experience!', 'I love the facilities and the staff is very helpful.', 5),
(1, 'facility', 'Equipment maintenance', 'Some of the treadmills need maintenance.', 3),
(1, 'suggestion', 'Extended hours', 'It would be great if the gym could stay open until 11 PM.', 4);

-- Verify tables were created
SHOW TABLES LIKE '%feedback%';