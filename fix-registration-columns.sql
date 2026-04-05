-- =====================================================
-- FIX REGISTRATION TABLE - Add Missing Columns
-- Sans Digital Work - SDW
-- =====================================================

USE sans_digital_db;

-- Add address column if not exists
ALTER TABLE users 
ADD COLUMN IF NOT EXISTS address TEXT NULL COMMENT 'User address' AFTER phone;

-- Add aadhar_front column if not exists
ALTER TABLE users 
ADD COLUMN IF NOT EXISTS aadhar_front VARCHAR(255) NULL COMMENT 'Aadhar card front image path' AFTER address;

-- Add aadhar_back column if not exists
ALTER TABLE users 
ADD COLUMN IF NOT EXISTS aadhar_back VARCHAR(255) NULL COMMENT 'Aadhar card back image path' AFTER aadhar_front;

-- Verify the changes
SELECT 
    COLUMN_NAME, 
    DATA_TYPE, 
    IS_NULLABLE, 
    COLUMN_COMMENT
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA = 'sans_digital_db'
  AND TABLE_NAME = 'users'
  AND COLUMN_NAME IN ('address', 'aadhar_front', 'aadhar_back')
ORDER BY ORDINAL_POSITION;
