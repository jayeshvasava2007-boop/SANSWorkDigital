-- =====================================================
-- USER'S DOCUMENT REQUIREMENTS SETUP
-- Based on phpMyAdmin export
-- Sans Digital Work - SDW
-- =====================================================

USE sans_digital_db;

-- Clear existing requirements for these services first
DELETE FROM document_requirements WHERE service_id IN (1, 2, 5);

-- =====================================================
-- SERVICE 1: PAN Card Services
-- =====================================================
INSERT INTO document_requirements 
(service_id, document_name, document_code, file_types, max_size_mb, is_required, display_order) 
VALUES
(1, 'Passport Size Photo', 'photo', 'jpg,png', 1, 1, 1),
(1, 'Signature', 'signature', 'jpg,png', 1, 1, 2),
(1, 'Aadhaar Card Copy', 'aadhar', 'jpg,pdf', 2, 1, 3);

-- =====================================================
-- SERVICE 2: Aadhaar Card Services
-- =====================================================
INSERT INTO document_requirements 
(service_id, document_name, document_code, file_types, max_size_mb, is_required, display_order) 
VALUES
(2, 'Aadhaar Card', 'aadhar', 'jpg,pdf', 2, 1, 1),
(2, 'Address Proof', 'address', 'jpg,pdf', 2, 1, 2);

-- =====================================================
-- SERVICE 5: Bank & Financial Services
-- =====================================================
INSERT INTO document_requirements 
(service_id, document_name, document_code, file_types, max_size_mb, is_required, display_order) 
VALUES
(5, 'PAN Card', 'pan', 'jpg,pdf', 2, 1, 1),
(5, 'Bank Statement', 'bank', 'pdf', 2, 1, 2);

-- =====================================================
-- Verification Query
-- =====================================================
SELECT 
    s.service_name,
    dr.document_name,
    dr.document_code,
    CASE WHEN dr.is_required = 1 THEN 'Required' ELSE 'Optional' END as requirement_type,
    dr.file_types,
    dr.max_size_mb,
    dr.display_order
FROM document_requirements dr
JOIN servicesand s ON dr.service_id = s.id
WHERE dr.service_id IN (1, 2, 5)
ORDER BY dr.service_id, dr.display_order;
