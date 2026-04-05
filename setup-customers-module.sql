-- =====================================================
-- CUSTOMERS MODULE - Database Setup
-- Ensures all required columns exist for customer management
-- =====================================================

USE sans_digital_db;

-- Add address column to users table if not exists
ALTER TABLE users 
ADD COLUMN IF NOT EXISTS address TEXT NULL COMMENT 'User full address' AFTER phone;

-- Add aadhar_number column to users table if not exists
ALTER TABLE users 
ADD COLUMN IF NOT EXISTS aadhar_number VARCHAR(50) NULL COMMENT 'Encrypted Aadhar number' AFTER address;

-- Add pan_number column to users table if not exists
ALTER TABLE users 
ADD COLUMN IF NOT EXISTS pan_number VARCHAR(10) NULL COMMENT 'PAN card number' AFTER aadhar_number;

-- Add amount column to service_requests if not exists
ALTER TABLE service_requests 
ADD COLUMN IF NOT EXISTS amount DECIMAL(10, 2) NULL COMMENT 'Service amount charged' AFTER application_status;

-- Create indexes for better performance
CREATE INDEX IF NOT EXISTS idx_users_aadhar ON users(aadhar_number);
CREATE INDEX IF NOT EXISTS idx_users_pan ON users(pan_number);
CREATE INDEX IF NOT EXISTS idx_service_requests_amount ON service_requests(amount);

-- Verify columns exist
SELECT 
    COLUMN_NAME, 
    DATA_TYPE, 
    IS_NULLABLE, 
    COLUMN_COMMENT
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA = 'sans_digital_db'
AND TABLE_NAME = 'users'
AND COLUMN_NAME IN ('address', 'aadhar_number', 'pan_number')
ORDER BY ORDINAL_POSITION;

SELECT 
    COLUMN_NAME, 
    DATA_TYPE, 
    IS_NULLABLE, 
    COLUMN_COMMENT
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA = 'sans_digital_db'
AND TABLE_NAME = 'service_requests'
AND COLUMN_NAME = 'amount'
ORDER BY ORDINAL_POSITION;

-- =====================================================
-- Sample Data for Testing (Optional)
-- =====================================================

-- Insert sample customers if table is empty
INSERT INTO users (name, email, phone, address, aadhar_number, pan_number, created_at)
SELECT 'Akash Mehta', 'akash@example.com', '9876543210', '123 Main Street, Mumbai', '123456789012', 'ABCDE1234F', NOW()
WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'akash@example.com');

INSERT INTO users (name, email, phone, address, aadhar_number, pan_number, created_at)
SELECT 'Priya Sharma', 'priya@example.com', '9876543211', '456 Park Avenue, Delhi', '234567890123', 'FGHIJ5678K', NOW()
WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'priya@example.com');

INSERT INTO users (name, email, phone, address, aadhar_number, pan_number, created_at)
SELECT 'Rajesh Kumar', 'rajesh@example.com', '9876543212', '789 Garden Road, Bangalore', '345678901234', 'LMNOP9012Q', NOW()
WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'rajesh@example.com');

-- Insert sample service requests
INSERT INTO service_requests (user_id, service_id, payment_status, application_status, amount, created_at)
SELECT u.id, 1, 'success', 'Completed', 450.00, NOW()
FROM users u 
WHERE u.email = 'akash@example.com'
AND NOT EXISTS (
    SELECT 1 FROM service_requests sr WHERE sr.user_id = u.id
);

INSERT INTO service_requests (user_id, service_id, payment_status, application_status, amount, created_at)
SELECT u.id, 2, 'pending', 'Pending', 249.00, NOW()
FROM users u 
WHERE u.email = 'priya@example.com'
AND NOT EXISTS (
    SELECT 1 FROM service_requests sr WHERE sr.user_id = u.id
);

INSERT INTO service_requests (user_id, service_id, payment_status, application_status, amount, created_at)
SELECT u.id, 5, 'success', 'Processing', 249.00, NOW()
FROM users u 
WHERE u.email = 'rajesh@example.com'
AND NOT EXISTS (
    SELECT 1 FROM service_requests sr WHERE sr.user_id = u.id
);

-- Verify sample data
SELECT 
    u.id,
    u.name,
    u.email,
    u.phone,
    u.address,
    u.aadhar_number,
    u.pan_number,
    s.service_name,
    sr.payment_status,
    sr.application_status,
    sr.amount
FROM users u
LEFT JOIN service_requests sr ON u.id = sr.user_id
LEFT JOIN servicesand s ON sr.service_id = s.id
ORDER BY u.created_at DESC;

-- =====================================================
-- End of Customers Module Setup
-- =====================================================
