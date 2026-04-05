-- =====================================================
-- Sans Digital Work Database Schema
-- Database: sans_digital_db
-- =====================================================

CREATE DATABASE IF NOT EXISTS sans_digital_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sans_digital_db;

-- =====================================================
-- Table: users (Customer Information)
-- =====================================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_phone (phone)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Table: servicesand (Available Services)
-- =====================================================
CREATE TABLE IF NOT EXISTS servicesand (
    id INT AUTO_INCREMENT PRIMARY KEY,
    service_name VARCHAR(150) NOT NULL,
    description TEXT,
    fees DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    registration_fees DECIMAL(10, 2) NOT NULL DEFAULT 50.00,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Table: service_requests (Customer Applications)
-- =====================================================
CREATE TABLE IF NOT EXISTS service_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    service_id INT NOT NULL,
    aadhar_number VARCHAR(50) NOT NULL COMMENT 'Encrypted Aadhar Number',
    aadhar_image_path VARCHAR(255) NOT NULL,
    personal_data TEXT COMMENT 'JSON encoded additional data',
    payment_status ENUM('pending', 'success', 'failed', 'refunded') DEFAULT 'pending',
    payment_id VARCHAR(100) COMMENT 'Razorpay/Instamojo Payment ID',
    application_status ENUM('Pending', 'Processing', 'Completed', 'Rejected') DEFAULT 'Pending',
    admin_id INT NULL COMMENT 'Admin who processed this',
    remarks TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES servicesand(id) ON DELETE RESTRICT,
    INDEX idx_user_id (user_id),
    INDEX idx_service_id (service_id),
    INDEX idx_application_status (application_status),
    INDEX idx_payment_status (payment_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Table: admins (Admin Panel Users - 3 Members)
-- =====================================================
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('super_admin', 'admin', 'operator') DEFAULT 'admin',
    permissions JSON COMMENT 'Permission settings',
    is_active BOOLEAN DEFAULT TRUE,
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Table: admin_activity_log (Track Admin Actions)
-- =====================================================
CREATE TABLE IF NOT EXISTS admin_activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NOT NULL,
    action VARCHAR(100) NOT NULL,
    request_id INT NULL,
    details TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE,
    INDEX idx_admin_id (admin_id),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Insert Default Data
-- =====================================================

-- Sample Services (Updated for Sans Digital Works)
INSERT INTO servicesand (service_name, description, fees, registration_fees, status) VALUES
('PAN Card - New & Changes', 'New PAN card application and corrections/changes', 400.00, 50.00, 'active'),
('Aadhar Card - Update & New', 'Aadhar card update, correction, and new registration', 199.00, 50.00, 'active'),
('Voter ID Card', 'New voter ID card application and updates', 300.00, 50.00, 'active'),
('Driving License', 'Driving license application and related services', 99.00, 50.00, 'active'),
('Bank & Financial Services', 'Bank account opening, company accounts, books maintenance, GST, Income Tax, and other financial services', 199.00, 50.00, 'active'),
('Job Placement & Online Work', 'Job placement services and online work opportunities', 149.00, 50.00, 'active'),
('School & College Admission', 'Admission assistance for schools, colleges, Asian International University, BOSSE Board, NIOS Board (10th & 12th)', 59.00, 50.00, 'active');

-- Default Admin Accounts (3 Admins as requested)
-- Passwords are hashed using bcrypt (default passwords: admin@123)
INSERT INTO admins (username, password_hash, full_name, role, permissions) VALUES
('manmohan', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Manmohan Pandey - CEO', 'super_admin', '{"all": true}'),
('admin2', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Team Member 2', 'admin', '{"view": true, "edit": true}'),
('admin3', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Team Member 3', 'operator', '{"view": true, "edit": false}');

-- =====================================================
-- Views for Easy Reporting
-- =====================================================

-- View: All applications with user and service details
CREATE OR REPLACE VIEW vw_service_requests AS
SELECT 
    sr.id,
    sr.user_id,
    u.name AS user_name,
    u.email AS user_email,
    u.phone AS user_phone,
    sr.service_id,
    s.service_name,
    s.fees,
    s.registration_fees,
    sr.payment_status,
    sr.application_status,
    sr.admin_id,
    a.full_name AS processed_by,
    sr.created_at,
    sr.updated_at
FROM service_requests sr
LEFT JOIN users u ON sr.user_id = u.id
LEFT JOIN servicesand s ON sr.service_id = s.id
LEFT JOIN admins a ON sr.admin_id = a.id;

-- =====================================================
-- End of Schema
-- =====================================================
