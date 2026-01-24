CREATE DATABASE IF NOT EXISTS donation;
USE donation;
-- USERS
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(120) UNIQUE NOT NULL,
    phone VARCHAR(20),
    password_hash TEXT NOT NULL,
    role ENUM('admin', 'donor', 'recipient') NOT NULL,
    status ENUM('pending', 'approved', 'blocked') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ADMINS
CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNIQUE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- DONORS
CREATE TABLE donors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNIQUE,
    blood_group VARCHAR(5) NOT NULL,
    location VARCHAR(150),
    age INT,
    weight INT,
    is_active BOOLEAN DEFAULT TRUE,
    total_donations INT DEFAULT 0,
    last_donation_date DATE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- DONOR VERIFICATIONS
CREATE TABLE donor_verifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    donor_id INT,
    id_document TEXT,
    medical_report TEXT,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    verified_by INT,
    verified_at TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (donor_id) REFERENCES donors(id),
    FOREIGN KEY (verified_by) REFERENCES admins(id)
);

-- RECIPIENTS
CREATE TABLE recipients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNIQUE,
    location VARCHAR(150),
    total_requests INT DEFAULT 0,
    active_requests INT DEFAULT 0,
    completed_requests INT DEFAULT 0,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- RECIPIENT MEDICAL VERIFICATIONS
CREATE TABLE recipient_medical_verifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    recipient_id INT,
    medical_document TEXT,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    verified_by INT,
    verified_at TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (recipient_id) REFERENCES recipients(id),
    FOREIGN KEY (verified_by) REFERENCES admins(id)
);

-- BLOOD REQUESTS
CREATE TABLE blood_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    recipient_id INT,
    patient_name VARCHAR(100),
    blood_group VARCHAR(5),
    units_required INT,
    hospital_name VARCHAR(150),
    hospital_location VARCHAR(150),
    contact_phone VARCHAR(20),
    urgency_level ENUM('low', 'medium', 'high', 'critical'),
    status ENUM('pending', 'approved', 'matched', 'completed', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (recipient_id) REFERENCES recipients(id)
);

-- DONATION REQUESTS
CREATE TABLE donation_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    blood_request_id INT,
    donor_id INT,
    status ENUM('sent', 'accepted', 'rejected', 'completed') DEFAULT 'sent',
    appointment_date DATE,
    appointment_time TIME,
    accepted_at TIMESTAMP NULL DEFAULT NULL,
    completed_at TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (blood_request_id) REFERENCES blood_requests(id),
    FOREIGN KEY (donor_id) REFERENCES donors(id)
);

-- DONATION HISTORY
CREATE TABLE donation_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    donor_id INT,
    recipient_id INT,
    blood_group VARCHAR(5),
    units INT,
    hospital_name VARCHAR(150),
    donation_date DATE,
    status ENUM('completed') DEFAULT 'completed',
    FOREIGN KEY (donor_id) REFERENCES donors(id),
    FOREIGN KEY (recipient_id) REFERENCES recipients(id)
);

-- SUSPICIOUS PROFILES
CREATE TABLE suspicious_profiles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    reason TEXT,
    risk_level ENUM('low', 'medium', 'high') DEFAULT 'high',
    status ENUM('flagged', 'blocked', 'cleared') DEFAULT 'flagged',
    flagged_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- NOTIFICATIONS
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    title VARCHAR(100),
    message TEXT,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- ADMIN ACTIONS
CREATE TABLE admin_actions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT,
    action_type VARCHAR(50),
    target_table VARCHAR(50),
    target_id INT,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admins(id)
);

Add:admin table
USE donation;
ALTER TABLE admins
ADD password VARCHAR(255) NOT NULL;

ALTER TABLE donors
ADD latitude DECIMAL(10,8) NULL,
ADD longitude DECIMAL(11,8) NULL;
ALTER TABLE blood_requests
ADD is_emergency BOOLEAN DEFAULT FALSE,
ADD admin_approved BOOLEAN DEFAULT FALSE;

-- 5. Re-enable constraints
SET FOREIGN_KEY_CHECKS = 1;


-- Create Testimonials Table
CREATE TABLE IF NOT EXISTS testimonials (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    name VARCHAR(100) NOT NULL,
    role_label VARCHAR(50) NOT NULL,
    story TEXT NOT NULL,
    rating TINYINT DEFAULT 5,
    is_featured BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

USE donation;

-- Drop existing restricted keys and add CASCADE keys
ALTER TABLE donor_verifications DROP FOREIGN KEY donor_verifications_ibfk_1;
ALTER TABLE donor_verifications ADD CONSTRAINT donor_verifications_ibfk_1 
    FOREIGN KEY (donor_id) REFERENCES donors(id) ON DELETE CASCADE;

ALTER TABLE blood_requests DROP FOREIGN KEY blood_requests_ibfk_1;
ALTER TABLE blood_requests ADD CONSTRAINT blood_requests_ibfk_1 
    FOREIGN KEY (recipient_id) REFERENCES recipients(id) ON DELETE CASCADE;

ALTER TABLE donation_requests DROP FOREIGN KEY donation_requests_ibfk_1;
ALTER TABLE donation_requests ADD CONSTRAINT donation_requests_ibfk_1 
    FOREIGN KEY (blood_request_id) REFERENCES blood_requests(id) ON DELETE CASCADE;


USE donation;



-- 1. Disable constraints to allow cleaning
SET FOREIGN_KEY_CHECKS = 0;

-- 2. Use DELETE instead of TRUNCATE to avoid #1701 error
DELETE FROM admin_actions;
DELETE FROM notifications;
DELETE FROM suspicious_profiles;
DELETE FROM donation_history;
DELETE FROM donation_requests;
DELETE FROM blood_requests;
DELETE FROM recipient_medical_verifications;
DELETE FROM recipients;
DELETE FROM donor_verifications;
DELETE FROM donors;
DELETE FROM admins;
DELETE FROM users;

-- 3. Reset Auto-Increments (Optional but keeps IDs clean)
ALTER TABLE users AUTO_INCREMENT = 1;
ALTER TABLE donors AUTO_INCREMENT = 1;
ALTER TABLE blood_requests AUTO_INCREMENT = 1;

-- 4. INSERT DATA IN HIERARCHICAL ORDER

-- Level 1: Users
INSERT INTO users (id, full_name, email, phone, password_hash, role, status) VALUES
(1, 'System Admin', 'admin@orion.com', '01711111111', 'a', 'admin', 'approved'),
(2, 'John Donor', 'john@gmail.com', '01822222222', '$2y$10$8KzV.p1Y0G6p.V6uE3uE.O5H.zG6G6G6G6G6G6G6G6G6G', 'donor', 'approved'),
(3, 'Sarah Smith', 'sarah@gmail.com', '01933333333', '$2y$10$8KzV.p1Y0G6p.V6uE3uE.O5H.zG6G6G6G6G6G6G6G6G6G', 'donor', 'approved'),
(4, 'Michael Patient', 'michael@gmail.com', '01644444444', '$2y$10$8KzV.p1Y0G6p.V6uE3uE.O5H.zG6G6G6G6G6G6G6G6G6G', 'recipient', 'approved');

-- Level 2: Roles (Links to Users)
INSERT INTO admins (id, user_id, password) VALUES (1, 1, 'a');

INSERT INTO donors (id, user_id, blood_group, location, age, weight, is_active) VALUES
(1, 2, 'A+', 'Dhaka, Bangladesh', 25, 75, 1),
(2, 3, 'O-', 'Chittagong', 28, 60, 1);

INSERT INTO recipients (id, user_id, location) VALUES
(1, 4, 'Dhaka, Bangladesh');

-- Level 3: Verifications and Requests (Links to Donors/Recipients)
INSERT INTO donor_verifications (donor_id, id_document, medical_report, status, verified_by) VALUES
(1, 'nid_john.jpg', 'med_john.pdf', 'approved', 1),
(2, 'nid_sarah.jpg', 'med_sarah.pdf', 'approved', 1);

INSERT INTO blood_requests (id, recipient_id, patient_name, blood_group, units_required, hospital_name, status) VALUES
(1, 1, 'Robert Brown', 'A+', 2, 'Dhaka Medical', 'pending');

-- Level 4: Links between Donor and Request
INSERT INTO donation_requests (blood_request_id, donor_id, status) VALUES
(1, 1, 'sent');


-- Sample testimonials data
INSERT INTO testimonials (name, role_label, story, rating, is_featured) VALUES
('Sarah M.', 'Donor since 2022', 'Donating blood through Orion made me feel like a real hero. Knowing I saved lives gives me purpose.', 5, TRUE),
('John D.', 'Recipient', 'I found a donor in under 15 minutes during an emergency. Orion saved my father\'s life. Forever grateful.', 5, TRUE),
('Dr. Emily R.', 'Hospital Partner', 'Orion has revolutionized how we connect with donors. It\'s fast, reliable, and saves countless lives daily.', 5, TRUE);


CREATE DATABASE IF NOT EXISTS donation;
USE donation;

-- 1. USERS (Core table for authentication)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(120) UNIQUE NOT NULL,
    phone VARCHAR(20),
    password_hash TEXT NOT NULL,
    role ENUM('admin', 'donor', 'recipient') NOT NULL,
    status ENUM('pending', 'approved', 'blocked') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. ADMINS
CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNIQUE,
    password VARCHAR(255) NOT NULL, -- From your ALTER update
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 3. DONORS
CREATE TABLE donors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNIQUE,
    blood_group VARCHAR(5) NOT NULL,
    location VARCHAR(150),
    latitude DECIMAL(10,8) NULL,
    longitude DECIMAL(11,8) NULL,
    age INT,
    weight INT,
    is_active BOOLEAN DEFAULT TRUE,
    total_donations INT DEFAULT 0,
    last_donation_date DATE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 4. RECIPIENTS
CREATE TABLE recipients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNIQUE,
    location VARCHAR(150),
    total_requests INT DEFAULT 0,
    active_requests INT DEFAULT 0,
    completed_requests INT DEFAULT 0,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 5. DONOR VERIFICATIONS
CREATE TABLE donor_verifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    donor_id INT,
    id_document TEXT,
    medical_report TEXT,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    verified_by INT,
    verified_at TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (donor_id) REFERENCES donors(id) ON DELETE CASCADE,
    FOREIGN KEY (verified_by) REFERENCES admins(id) ON DELETE SET NULL
);

-- 6. RECIPIENT MEDICAL VERIFICATIONS
CREATE TABLE recipient_medical_verifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    recipient_id INT,
    medical_document TEXT,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    verified_by INT,
    verified_at TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (recipient_id) REFERENCES recipients(id) ON DELETE CASCADE,
    FOREIGN KEY (verified_by) REFERENCES admins(id) ON DELETE SET NULL
);

-- 7. BLOOD REQUESTS
CREATE TABLE blood_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    recipient_id INT,
    patient_name VARCHAR(100),
    blood_group VARCHAR(5),
    units_required INT,
    hospital_name VARCHAR(150),
    hospital_location VARCHAR(150),
    contact_phone VARCHAR(20),
    urgency_level ENUM('low', 'medium', 'high', 'critical'),
    status ENUM('pending', 'approved', 'matched', 'completed', 'rejected') DEFAULT 'pending',
    is_emergency BOOLEAN DEFAULT FALSE,
    admin_approved BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (recipient_id) REFERENCES recipients(id) ON DELETE CASCADE
);

-- 8. DONATION REQUESTS (Matches between Donor and Request)
CREATE TABLE donation_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    blood_request_id INT,
    donor_id INT,
    status ENUM('sent', 'accepted', 'rejected', 'completed') DEFAULT 'sent',
    appointment_date DATE,
    appointment_time TIME,
    accepted_at TIMESTAMP NULL DEFAULT NULL,
    completed_at TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (blood_request_id) REFERENCES blood_requests(id) ON DELETE CASCADE,
    FOREIGN KEY (donor_id) REFERENCES donors(id) ON DELETE CASCADE
);

-- 9. DONATION HISTORY
CREATE TABLE donation_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    donor_id INT,
    recipient_id INT,
    blood_group VARCHAR(5),
    units INT,
    hospital_name VARCHAR(150),
    donation_date DATE,
    status ENUM('completed') DEFAULT 'completed',
    FOREIGN KEY (donor_id) REFERENCES donors(id) ON DELETE SET NULL,
    FOREIGN KEY (recipient_id) REFERENCES recipients(id) ON DELETE SET NULL
);

-- 10. SUSPICIOUS PROFILES
CREATE TABLE suspicious_profiles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    reason TEXT,
    risk_level ENUM('low', 'medium', 'high') DEFAULT 'high',
    status ENUM('flagged', 'blocked', 'cleared') DEFAULT 'flagged',
    flagged_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 11. NOTIFICATIONS
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    title VARCHAR(100),
    message TEXT,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 12. ADMIN ACTIONS (Logging)
CREATE TABLE admin_actions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT,
    action_type VARCHAR(50),
    target_table VARCHAR(50),
    target_id INT,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE
);

-- 13. TESTIMONIALS
CREATE TABLE testimonials (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    name VARCHAR(100) NOT NULL,
    role_label VARCHAR(50) NOT NULL,
    story TEXT NOT NULL,
    rating TINYINT DEFAULT 5,
    is_featured BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

