-- =====================================================
-- Registration Fee Payment System
-- Creates table to track ₹50 registration fee payments
-- =====================================================

USE sans_digital_db;

-- Create registration_fees table
CREATE TABLE IF NOT EXISTS registration_fees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    amount DECIMAL(10, 2) NOT NULL DEFAULT 50.00,
    payment_status ENUM('pending', 'success', 'failed', 'refunded') DEFAULT 'pending',
    payment_id VARCHAR(100) COMMENT 'Razorpay Payment ID',
    razorpay_order_id VARCHAR(100) COMMENT 'Razorpay Order ID',
    razorpay_signature VARCHAR(255) COMMENT 'Razorpay Payment Signature',
    paid_at TIMESTAMP NULL COMMENT 'Payment completion timestamp',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_payment_status (payment_status),
    INDEX idx_created_at (created_at),
    UNIQUE KEY idx_user_unique (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SELECT 'Registration fee table created successfully!' as status;
