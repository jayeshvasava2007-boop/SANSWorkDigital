-- Add Mobile Number Column to Admins Table
-- Run this in phpMyAdmin to enable mobile login

USE sans_digital_db;

-- Add phone column if it doesn't exist
ALTER TABLE admins 
ADD COLUMN IF NOT EXISTS phone VARCHAR(20) UNIQUE NULL AFTER full_name COMMENT 'Mobile number for login';

-- Add index for faster lookup
ALTER TABLE admins 
ADD INDEX IF NOT EXISTS idx_phone (phone);

-- Update existing admin accounts with mobile numbers (EXAMPLE)
-- Change these to your actual mobile numbers
UPDATE admins SET phone = '9876543210' WHERE username = 'superadmin';
UPDATE admins SET phone = '9876543211' WHERE username = 'admin1';
UPDATE admins SET phone = '9876543212' WHERE username = 'operator1';

-- Verify the changes
SELECT id, username, phone, full_name, role FROM admins ORDER BY id;
