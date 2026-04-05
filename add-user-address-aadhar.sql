-- =====================================================
-- Add Address and Aadhar Card Fields to Users Table
-- =====================================================

USE sans_digital_db;

-- Add address column
ALTER TABLE users 
ADD COLUMN address TEXT AFTER phone;

-- Add Aadhar card image columns
ALTER TABLE users 
ADD COLUMN aadhar_front VARCHAR(255) AFTER address,
ADD COLUMN aadhar_back VARCHAR(255) AFTER aadhar_front;

-- Add indexes for better query performance
CREATE INDEX idx_aadhar_front ON users(aadhar_front);
CREATE INDEX idx_aadhar_back ON users(aadhar_back);
