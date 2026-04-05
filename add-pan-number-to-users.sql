-- =====================================================
-- Add PAN Number Column to Users Table
-- For Admin Customer Entry Form
-- =====================================================

USE sans_digital_db;

-- Add pan_number column if it doesn't exist
SET @dbname = DATABASE();
SET @tablename = 'users';
SET @columnname = 'pan_number';
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE
      (table_name = @tablename)
      AND (table_schema = @dbname)
      AND (column_name = @columnname)
  ) > 0,
  "SELECT 1",
  CONCAT("ALTER TABLE ", @tablename, " ADD COLUMN ", @columnname, " VARCHAR(10) AFTER aadhar_number")
));

PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- Add index for better performance
CREATE INDEX IF NOT EXISTS idx_pan_number ON users(pan_number);

-- Verify the column was added
SELECT COLUMN_NAME, DATA_TYPE, CHARACTER_MAXIMUM_LENGTH 
FROM INFORMATION_SCHEMA.COLUMNS 
WHERE TABLE_SCHEMA = 'sans_digital_db' 
AND TABLE_NAME = 'users' 
AND COLUMN_NAME IN ('aadhar_number', 'pan_number', 'address');
