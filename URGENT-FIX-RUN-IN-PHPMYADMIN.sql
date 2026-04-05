-- =====================================================
-- URGENT FIX: Run this in phpMyAdmin
-- =====================================================
-- Steps:
-- 1. Open http://localhost/phpmyadmin
-- 2. Click on "sans_digital_db" database (left sidebar)
-- 3. Click "SQL" tab at the top
-- 4. Copy this entire code and paste it
-- 5. Click "Go" button
-- =====================================================

USE sans_digital_db;

-- Add the missing uploaded_documents column
ALTER TABLE service_requests 
ADD COLUMN uploaded_documents JSON NULL COMMENT 'JSON array of uploaded file paths' AFTER aadhar_image_path;

-- Add dynamic_fields column for future enhancements
ALTER TABLE service_requests 
ADD COLUMN dynamic_fields JSON NULL COMMENT 'JSON encoded dynamic form fields' AFTER uploaded_documents;

-- Verify it worked - this will show all columns in service_requests table
SELECT COLUMN_NAME, DATA_TYPE, IS_NULLABLE, COLUMN_COMMENT
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA = 'sans_digital_db'
AND TABLE_NAME = 'service_requests'
ORDER BY ORDINAL_POSITION;
