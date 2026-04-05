-- =====================================================
-- QUICK FIX: Add uploaded_documents Column
-- Run this directly in phpMyAdmin SQL tab
-- =====================================================

USE sans_digital_db;

-- Add uploaded_documents column if it doesn't exist
ALTER TABLE service_requests 
ADD COLUMN IF NOT EXISTS uploaded_documents JSON NULL COMMENT 'JSON array of uploaded file paths' AFTER aadhar_image_path;

-- Add dynamic_fields column for future use
ALTER TABLE service_requests 
ADD COLUMN IF NOT EXISTS dynamic_fields JSON NULL COMMENT 'JSON encoded dynamic form fields' AFTER uploaded_documents;

-- Verify the columns were added
SELECT 
    COLUMN_NAME, 
    DATA_TYPE, 
    COLUMN_COMMENT
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA = 'sans_digital_db'
AND TABLE_NAME = 'service_requests'
ORDER BY ORDINAL_POSITION;
