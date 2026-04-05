-- Complete Fix for user_documents Table
-- Run this in phpMyAdmin to add ALL missing columns

USE sans_digital_db;

-- First, check if table exists
SET @table_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES 
    WHERE TABLE_SCHEMA = 'sans_digital_db' AND TABLE_NAME = 'user_documents');

-- If table doesn't exist, create it
SET @sql = IF(@table_exists = 0,
    'CREATE TABLE user_documents (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        service_request_id INT NOT NULL,
        document_id INT NOT NULL,
        file_name VARCHAR(255) NOT NULL,
        original_filename VARCHAR(255),
        file_path VARCHAR(500) NOT NULL DEFAULT ''uploads/documents/'',
        status ENUM(''pending'', ''approved'', ''rejected'') DEFAULT ''pending'',
        admin_remark TEXT,
        uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        verified_at TIMESTAMP NULL,
        verified_by INT,
        INDEX idx_user (user_id),
        INDEX idx_service_request (service_request_id),
        INDEX idx_document (document_id),
        INDEX idx_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
    'SELECT "Table already exists" as message'
);

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add missing columns if they don't exist
-- Check and add user_id
SET @column_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = 'sans_digital_db' AND TABLE_NAME = 'user_documents' AND COLUMN_NAME = 'user_id');

SET @sql = IF(@column_exists = 0,
    'ALTER TABLE user_documents ADD COLUMN user_id INT NOT NULL AFTER id',
    'SELECT "Column user_id already exists" as message'
);

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Check and add service_request_id
SET @column_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = 'sans_digital_db' AND TABLE_NAME = 'user_documents' AND COLUMN_NAME = 'service_request_id');

SET @sql = IF(@column_exists = 0,
    'ALTER TABLE user_documents ADD COLUMN service_request_id INT NOT NULL AFTER user_id',
    'SELECT "Column service_request_id already exists" as message'
);

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Check and add document_id
SET @column_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = 'sans_digital_db' AND TABLE_NAME = 'user_documents' AND COLUMN_NAME = 'document_id');

SET @sql = IF(@column_exists = 0,
    'ALTER TABLE user_documents ADD COLUMN document_id INT NOT NULL AFTER service_request_id',
    'SELECT "Column document_id already exists" as message'
);

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Check and add file_name
SET @column_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = 'sans_digital_db' AND TABLE_NAME = 'user_documents' AND COLUMN_NAME = 'file_name');

SET @sql = IF(@column_exists = 0,
    'ALTER TABLE user_documents ADD COLUMN file_name VARCHAR(255) NOT NULL AFTER document_id',
    'SELECT "Column file_name already exists" as message'
);

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Check and add original_filename
SET @column_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = 'sans_digital_db' AND TABLE_NAME = 'user_documents' AND COLUMN_NAME = 'original_filename');

SET @sql = IF(@column_exists = 0,
    'ALTER TABLE user_documents ADD COLUMN original_filename VARCHAR(255) AFTER file_name',
    'SELECT "Column original_filename already exists" as message'
);

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Check and add status
SET @column_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = 'sans_digital_db' AND TABLE_NAME = 'user_documents' AND COLUMN_NAME = 'status');

SET @sql = IF(@column_exists = 0,
    'ALTER TABLE user_documents ADD COLUMN status ENUM(''pending'', ''approved'', ''rejected'') DEFAULT ''pending'' AFTER file_path',
    'SELECT "Column status already exists" as message'
);

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Verify final structure
SELECT "Final table structure:" as message;
DESCRIBE user_documents;
