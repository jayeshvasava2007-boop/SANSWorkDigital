-- =====================================================
-- REAL-TIME PAYMENT TRACKING SYSTEM - Database Setup
-- Tracks registration fees and service charges in real-time
-- =====================================================

USE sans_digital_db;

-- Add payment tracking columns if not exist
ALTER TABLE service_requests 
ADD COLUMN IF NOT EXISTS registration_fee DECIMAL(10,2) DEFAULT 50.00 COMMENT 'Fixed registration fee' AFTER amount;

ALTER TABLE service_requests 
ADD COLUMN IF NOT EXISTS total_amount DECIMAL(10,2) GENERATED ALWAYS AS (amount + registration_fee) STORED COMMENT 'Total amount (service + registration)' AFTER registration_fee;

ALTER TABLE service_requests 
ADD COLUMN IF NOT EXISTS payment_method VARCHAR(50) NULL COMMENT 'Payment method used' AFTER payment_status;

ALTER TABLE service_requests 
ADD COLUMN IF NOT EXISTS transaction_id VARCHAR(100) NULL COMMENT 'Payment gateway transaction ID' AFTER payment_method;

ALTER TABLE service_requests 
ADD COLUMN IF NOT EXISTS paid_at TIMESTAMP NULL COMMENT 'Actual payment timestamp' AFTER approved_at;

-- Create indexes for payment queries
CREATE INDEX IF NOT EXISTS idx_payment_status ON service_requests(payment_status);
CREATE INDEX IF NOT EXISTS idx_paid_at ON service_requests(paid_at);
CREATE INDEX IF NOT EXISTS idx_transaction_id ON service_requests(transaction_id);
CREATE INDEX IF NOT EXISTS idx_total_amount ON service_requests(total_amount);

-- Create payment summary view for real-time dashboard
CREATE OR REPLACE VIEW vw_payment_summary AS
SELECT 
    DATE(created_at) as payment_date,
    COUNT(*) as total_transactions,
    SUM(CASE WHEN payment_status = 'success' THEN 1 ELSE 0 END) as successful_payments,
    SUM(CASE WHEN payment_status = 'pending' THEN 1 ELSE 0 END) as pending_payments,
    SUM(CASE WHEN payment_status = 'failed' THEN 1 ELSE 0 END) as failed_payments,
    SUM(CASE WHEN payment_status = 'success' THEN registration_fee ELSE 0 END) as total_registration_fees,
    SUM(CASE WHEN payment_status = 'success' THEN amount ELSE 0 END) as total_service_charges,
    SUM(CASE WHEN payment_status = 'success' THEN (amount + registration_fee) ELSE 0 END) as total_revenue,
    AVG(CASE WHEN payment_status = 'success' THEN (amount + registration_fee) ELSE 0 END) as avg_transaction_value
FROM service_requests
GROUP BY DATE(created_at)
ORDER BY payment_date DESC;

-- Create today's payment stats view
CREATE OR REPLACE VIEW vw_today_payments AS
SELECT 
    COUNT(*) as total_today,
    SUM(CASE WHEN payment_status = 'success' THEN 1 ELSE 0 END) as paid_today,
    SUM(CASE WHEN payment_status = 'pending' THEN 1 ELSE 0 END) as pending_today,
    SUM(CASE WHEN payment_status = 'success' THEN registration_fee ELSE 0 END) as registration_fees_today,
    SUM(CASE WHEN payment_status = 'success' THEN amount ELSE 0 END) as service_charges_today,
    SUM(CASE WHEN payment_status = 'success' THEN (amount + registration_fee) ELSE 0 END) as revenue_today
FROM service_requests
WHERE DATE(created_at) = CURDATE();

-- Create monthly payment stats view
CREATE OR REPLACE VIEW vw_monthly_payments AS
SELECT 
    YEAR(created_at) as year,
    MONTH(created_at) as month,
    COUNT(*) as total_transactions,
    SUM(CASE WHEN payment_status = 'success' THEN 1 ELSE 0 END) as successful_count,
    SUM(CASE WHEN payment_status = 'success' THEN registration_fee ELSE 0 END) as total_reg_fees,
    SUM(CASE WHEN payment_status = 'success' THEN amount ELSE 0 END) as total_service_charges,
    SUM(CASE WHEN payment_status = 'success' THEN (amount + registration_fee) ELSE 0 END) as total_monthly_revenue
FROM service_requests
WHERE YEAR(created_at) = YEAR(CURDATE())
AND MONTH(created_at) = MONTH(CURDATE())
GROUP BY YEAR(created_at), MONTH(created_at);

-- Create service-wise revenue view
CREATE OR REPLACE VIEW vw_service_revenue AS
SELECT 
    s.service_name,
    COUNT(sr.id) as total_requests,
    SUM(CASE WHEN sr.payment_status = 'success' THEN 1 ELSE 0 END) as paid_count,
    SUM(CASE WHEN sr.payment_status = 'success' THEN sr.registration_fee ELSE 0 END) as total_reg_fees,
    SUM(CASE WHEN sr.payment_status = 'success' THEN sr.amount ELSE 0 END) as total_service_charges,
    SUM(CASE WHEN sr.payment_status = 'success' THEN (sr.amount + sr.registration_fee) ELSE 0 END) as total_revenue,
    AVG(CASE WHEN sr.payment_status = 'success' THEN (sr.amount + sr.registration_fee) ELSE 0 END) as avg_value
FROM servicesand s
LEFT JOIN service_requests sr ON s.id = sr.service_id
GROUP BY s.id, s.service_name
ORDER BY total_revenue DESC;

-- Verify columns added
SELECT 
    COLUMN_NAME, 
    DATA_TYPE, 
    COLUMN_DEFAULT,
    COLUMN_COMMENT
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA = 'sans_digital_db'
AND TABLE_NAME = 'service_requests'
AND COLUMN_NAME IN ('registration_fee', 'total_amount', 'payment_method', 'transaction_id', 'paid_at')
ORDER BY ORDINAL_POSITION;

-- Show payment statistics
SELECT 'Today''s Payments' as metric, * FROM vw_today_payments;

SELECT 'Monthly Summary' as metric, * FROM vw_monthly_payments;

SELECT 'Service Revenue Breakdown' as metric, * FROM vw_service_revenue;

-- =====================================================
-- Sample Payment Data for Testing
-- =====================================================

-- Update existing records with registration fees
UPDATE service_requests 
SET registration_fee = 50.00,
    payment_method = 'UPI',
    paid_at = created_at
WHERE payment_status = 'success'
AND registration_fee IS NULL;

-- Insert sample transactions with different statuses
INSERT INTO service_requests (user_id, service_id, amount, registration_fee, payment_status, payment_method, transaction_id, paid_at, created_at)
SELECT 
    u.id,
    1, -- PAN Card
    400.00,
    50.00,
    'success',
    'UPI',
    CONCAT('TXN_', UNIX_TIMESTAMP()),
    NOW(),
    NOW()
FROM users u 
LIMIT 1;

-- =====================================================
-- End of Real-Time Payment Tracking Setup
-- =====================================================
