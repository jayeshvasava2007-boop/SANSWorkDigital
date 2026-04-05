-- =====================================================
-- ADD UPLOADED_DOCUMENTS COLUMN TO SERVICE_REQUESTS
-- Sans Digital Work - SDW
-- Required for dynamic document upload system
-- =====================================================

USE sans_digital_db;

-- Check if column exists, if not add it
SET @dbname = DATABASE();
SET @tablename = 'service_requests';
SET @columnname = 'uploaded_documents';
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE
      (table_name = @tablename)
      AND (table_schema = @dbname)
      AND (column_name = @columnname)
  ) > 0,
  'SELECT 1',
  CONCAT('ALTER TABLE ', @tablename, ' ADD COLUMN ', @columnname, ' JSON NULL COMMENT \'JSON array of uploaded file paths\' AFTER aadhar_image_path')
));

PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- Also ensure dynamic_fields column exists (for future use)
SET @columnname = 'dynamic_fields';
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE
      (table_name = @tablename)
      AND (table_schema = @dbname)
      AND (column_name = @columnname)
  ) > 0,
  'SELECT 1',
  CONCAT('ALTER TABLE ', @tablename, ' ADD COLUMN ', @columnname, ' JSON NULL COMMENT \'JSON encoded dynamic form fields\' AFTER uploaded_documents')
));

PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- Verify the changes
SELECT 
    COLUMN_NAME, 
    DATA_TYPE, 
    COLUMN_COMMENT
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA = 'sans_digital_db'
AND TABLE_NAME = 'service_requests'
AND COLUMN_NAME IN ('uploaded_documents', 'dynamic_fields');
