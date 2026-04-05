-- =====================================================
-- Service Form Fee Payment System
-- Creates table to track ₹50 form fee payments
-- =====================================================

USE sans_digital_db;

-- Create service_form_fees table
CREATE TABLE IF NOT EXISTS service_form_fees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    service_id INT NOT NULL,
    amount DECIMAL(10, 2) NOT NULL DEFAULT 50.00,
    payment_status ENUM('pending', 'success', 'failed', 'refunded') DEFAULT 'pending',
    payment_id VARCHAR(100) COMMENT 'Razorpay Payment ID',
    razorpay_order_id VARCHAR(100) COMMENT 'Razorpay Order ID',
    razorpay_signature VARCHAR(255) COMMENT 'Razorpay Payment Signature',
    paid_at TIMESTAMP NULL COMMENT 'Payment completion timestamp',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES servicesand(id) ON DELETE RESTRICT,
    INDEX idx_user_service (user_id, service_id),
    INDEX idx_payment_status (payment_status),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add sub_category column to service_requests for School & College Admission
ALTER TABLE service_requests 
ADD COLUMN IF NOT EXISTS sub_category VARCHAR(100) NULL COMMENT 'Sub-category like School, College, BOSSE, NIOS, AIU' AFTER service_id;

-- Add institution_name column for School & College Admission
ALTER TABLE service_requests 
ADD COLUMN IF NOT EXISTS institution_name VARCHAR(255) NULL COMMENT 'Name of school/college/institution' AFTER sub_category;

-- Add course_class column for School & College Admission  
ALTER TABLE service_requests 
ADD COLUMN IF NOT EXISTS course_class VARCHAR(100) NULL COMMENT 'Course or class applying for' AFTER institution_name;

-- Add academic_year column
ALTER TABLE service_requests 
ADD COLUMN IF NOT EXISTS academic_year VARCHAR(20) NULL COMMENT 'Academic year like 2024-2025' AFTER course_class;

-- Add form_fee_paid flag to service_requests
ALTER TABLE service_requests 
ADD COLUMN IF NOT EXISTS form_fee_paid BOOLEAN DEFAULT FALSE COMMENT 'Whether ₹50 form fee was paid' AFTER payment_status;

-- Add form_fee_id reference
ALTER TABLE service_requests 
ADD COLUMN IF NOT EXISTS form_fee_id INT NULL COMMENT 'Reference to service_form_fees table' AFTER form_fee_paid;

SELECT 'Service Form Fee tables and columns created successfully!' as status;
