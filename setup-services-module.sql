-- =====================================================
-- SERVICES MODULE - Database Setup
-- Inserts default services for SANS DIGITAL WORKS
-- =====================================================

USE sans_digital_db;

-- Clear existing services (optional - comment out if you want to keep existing)
-- DELETE FROM servicesand;

-- Insert default services as per requirements
INSERT INTO servicesand (service_name, description, fees, registration_fees, status) VALUES
('PAN Card', 'New and Changes Options', 400.00, 50.00, 'active'),
('Aadhaar Card', 'Update and New (based on service form)', 199.00, 50.00, 'active'),
('Voter Card', 'New and Update Options', 300.00, 50.00, 'active'),
('Driving License', 'New and Update (based on service form)', 99.00, 50.00, 'active'),
('Bank & Financial Work', 'Account Opening, Company Account Maintenance, GST, Income Tax, etc.', 199.00, 50.00, 'active'),
('Job Placement & Online Work', 'Job openings and online work opportunities', 149.00, 50.00, 'active'),
('School & College Admission', 'Admission services for Asian International University, BOSSE Board, and NIOS Board (10th & 12th)', 59.00, 50.00, 'active')
ON DUPLICATE KEY UPDATE 
    description = VALUES(description),
    fees = VALUES(fees);

-- Verify services inserted
SELECT 
    id,
    service_name,
    description,
    fees,
    registration_fees,
    status,
    created_at
FROM servicesand
ORDER BY id ASC;

-- Show statistics
SELECT 
    COUNT(*) as total_services,
    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_services,
    SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) as inactive_services,
    AVG(fees) as average_fees,
    MIN(fees) as min_fees,
    MAX(fees) as max_fees
FROM servicesand;

-- =====================================================
-- End of Services Module Setup
-- =====================================================
