-- =====================================================
-- STAFF ATTENDANCE SYSTEM - Database Setup
-- Tracks daily attendance, in/out times, and work load
-- =====================================================

USE sans_digital_db;

-- Create staff attendance table
CREATE TABLE IF NOT EXISTS staff_attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NOT NULL COMMENT 'Reference to admins table',
    attendance_date DATE NOT NULL COMMENT 'Date of attendance',
    in_time TIME NULL COMMENT 'Check-in time',
    out_time TIME NULL COMMENT 'Check-out time',
    status ENUM('Present', 'Absent', 'Late', 'Leave') DEFAULT 'Absent' COMMENT 'Attendance status',
    work_load_percentage INT DEFAULT 0 COMMENT 'Work completion percentage (0-100)',
    notes TEXT NULL COMMENT 'Additional notes or remarks',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Unique constraint: one record per staff per day
    UNIQUE KEY unique_staff_date (admin_id, attendance_date),
    
    -- Indexes for performance
    INDEX idx_attendance_date (attendance_date),
    INDEX idx_status (status),
    INDEX idx_admin_id (admin_id),
    
    -- Foreign key
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create attendance summary view for quick stats
CREATE OR REPLACE VIEW vw_daily_attendance_summary AS
SELECT 
    attendance_date,
    COUNT(*) as total_staff,
    SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) as present_count,
    SUM(CASE WHEN status = 'Absent' THEN 1 ELSE 0 END) as absent_count,
    SUM(CASE WHEN status = 'Late' THEN 1 ELSE 0 END) as late_count,
    SUM(CASE WHEN status = 'Leave' THEN 1 ELSE 0 END) as leave_count,
    AVG(work_load_percentage) as avg_work_load
FROM staff_attendance
GROUP BY attendance_date
ORDER BY attendance_date DESC;

-- Create monthly attendance report view
CREATE OR REPLACE VIEW vw_monthly_attendance AS
SELECT 
    a.id as admin_id,
    a.full_name,
    a.role,
    YEAR(sa.attendance_date) as year,
    MONTH(sa.attendance_date) as month,
    COUNT(*) as total_days,
    SUM(CASE WHEN sa.status = 'Present' THEN 1 ELSE 0 END) as days_present,
    SUM(CASE WHEN sa.status = 'Absent' THEN 1 ELSE 0 END) as days_absent,
    SUM(CASE WHEN sa.status = 'Late' THEN 1 ELSE 0 END) as days_late,
    SUM(CASE WHEN sa.status = 'Leave' THEN 1 ELSE 0 END) as days_on_leave,
    AVG(sa.work_load_percentage) as avg_work_load,
    MIN(sa.in_time) as earliest_in,
    MAX(sa.out_time) as latest_out
FROM admins a
LEFT JOIN staff_attendance sa ON a.id = sa.admin_id
WHERE YEAR(sa.attendance_date) = YEAR(CURDATE())
AND MONTH(sa.attendance_date) = MONTH(CURDATE())
GROUP BY a.id, a.full_name, a.role, YEAR(sa.attendance_date), MONTH(sa.attendance_date);

-- Insert sample attendance data for testing (optional)
-- Uncomment below to add test data
/*
INSERT INTO staff_attendance (admin_id, attendance_date, in_time, out_time, status, work_load_percentage)
SELECT 
    id,
    CURDATE(),
    CASE 
        WHEN id % 3 = 0 THEN NULL
        ELSE CONCAT('0', 9 + (id % 3), ':', LPAD((id * 5) % 60, 2, '0'))
    END as in_time,
    CASE 
        WHEN id % 3 = 0 THEN NULL
        ELSE '20:00:00'
    END as out_time,
    CASE 
        WHEN id % 4 = 0 THEN 'Absent'
        WHEN id % 5 = 0 THEN 'Late'
        WHEN id % 6 = 0 THEN 'Leave'
        ELSE 'Present'
    END as status,
    CASE 
        WHEN id % 3 = 0 THEN 0
        ELSE 70 + (id * 7) % 30
    END as work_load_percentage
FROM admins
WHERE status = 'active';
*/

-- Verify table creation
SHOW TABLES LIKE 'staff_attendance';

-- Show table structure
DESCRIBE staff_attendance;

-- Display today's attendance summary
SELECT 'Today''s Attendance Summary' as info;
SELECT * FROM vw_daily_attendance_summary WHERE attendance_date = CURDATE();

-- =====================================================
-- End of Staff Attendance System Setup
-- =====================================================
