-- =====================================================
-- School & College Admission Service Setup
-- Service ID: 8 (School & College Admission)
-- Sub-categories: Schools, Colleges, Asian International University, BOSSE Board, NIOS Board
-- =====================================================

USE sans_digital_db;

-- Ensure School & College Admission service exists
INSERT INTO servicesand (id, service_name, description, fees, registration_fees, status)
VALUES 
(8, 'School & College Admission', 'Admission assistance for Schools, Colleges, Asian International University, BOSSE Board, and NIOS Board (10th & 12th)', 500.00, 50.00, 'active')
ON DUPLICATE KEY UPDATE 
    service_name = VALUES(service_name),
    description = VALUES(description);

-- Clear existing document requirements for this service and re-add
DELETE FROM document_requirements WHERE service_id = 8;

-- =====================================================
-- Document Requirements for School & College Admission
-- =====================================================

-- Common documents for all admission types
INSERT INTO document_requirements (service_id, document_name, document_code, description, is_required, file_types, max_size_mb, display_order) VALUES
(8, 'Student Passport Size Photo', 'student_photo', 'Recent passport size photograph of student (white background)', 1, 'jpg,jpeg,png', 1, 1),
(8, 'Student Aadhar Card', 'student_aadhar', 'Valid Aadhar card of student (both sides)', 1, 'jpg,jpeg,png,pdf', 2, 2),
(8, 'Birth Certificate', 'birth_certificate', 'Official birth certificate from municipal authority', 1, 'jpg,jpeg,png,pdf', 2, 3),
(8, 'Transfer Certificate (TC)', 'tc_document', 'Transfer/Leaving Certificate from previous institution', 1, 'jpg,jpeg,png,pdf', 2, 4),
(8, 'Previous Marksheets', 'previous_marksheets', 'Last attended class/year marksheet or report card', 1, 'jpg,jpeg,png,pdf', 2, 5);

-- Additional documents
INSERT INTO document_requirements (service_id, document_name, document_code, description, is_required, file_types, max_size_mb, display_order) VALUES
(8, 'Parent/Guardian Aadhar', 'parent_aadhar', "Father's and Mother's Aadhar cards", 1, 'jpg,jpeg,png,pdf', 2, 6),
(8, 'Address Proof', 'address_proof', 'Light Bill / Ration Card / Rent Agreement / Voter ID', 1, 'jpg,jpeg,png,pdf', 2, 7),
(8, 'Caste Certificate', 'caste_certificate', 'SC/ST/OBC/EWS certificate (if applicable for reservation)', 0, 'jpg,jpeg,png,pdf', 2, 8),
(8, 'Income Certificate', 'income_certificate', 'Family income certificate (for fee concession/scholarship)', 0, 'jpg,jpeg,png,pdf', 2, 9),
(8, 'Migration Certificate', 'migration_certificate', 'Migration certificate (for inter-state/board admissions)', 0, 'jpg,jpeg,png,pdf', 2, 10),
(8, 'Character Certificate', 'character_certificate', 'Character certificate from previous institution', 0, 'jpg,jpeg,png,pdf', 2, 11);

-- For specific boards/courses
INSERT INTO document_requirements (service_id, document_name, document_code, description, is_required, file_types, max_size_mb, display_order) VALUES
(8, '10th Marksheet/Certificate', 'marksheet_10', 'SSLC/10th standard pass certificate and marks memo', 0, 'jpg,jpeg,png,pdf', 2, 12),
(8, '12th Marksheet/Certificate', 'marksheet_12', 'HSC/12th standard pass certificate and marks memo', 0, 'jpg,jpeg,png,pdf', 2, 13),
(8, 'Diploma/Degree Certificate', 'diploma_degree_cert', 'Previous qualification certificate (if applicable)', 0, 'jpg,jpeg,png,pdf', 2, 14);

-- Medical/Other
INSERT INTO document_requirements (service_id, document_name, document_code, description, is_required, file_types, max_size_mb, display_order) VALUES
(8, 'Medical Fitness Certificate', 'medical_certificate', 'Medical fitness certificate from registered practitioner', 0, 'jpg,jpeg,png,pdf', 2, 15),
(8, 'Passport Copy', 'passport_copy', 'Valid passport (if available, for international programs)', 0, 'jpg,jpeg,png,pdf', 2, 16);

-- =====================================================
-- Dynamic Form Fields for School & College Admission
-- =====================================================

-- Clear existing fields
DELETE FROM service_fields WHERE service_id = 8;

-- Sub-category selection (Schools, Colleges, AIU, BOSSE, NIOS)
INSERT INTO service_fields (service_id, field_name, field_code, field_type, options, is_required, placeholder, display_order) VALUES
(8, 'Admission Category', 'sub_category', 'select', 'School Admission,College Admission,Asian International University,BOSSE Board (10th),BOSSE Board (12th),NIOS Board (10th),NIOS Board (12th)', 1, 'Select admission type', 1);

-- Institution/School/College name
INSERT INTO service_fields (service_id, field_name, field_code, field_type, options, is_required, placeholder, display_order) VALUES
(8, 'Institution Name', 'institution_name', 'text', NULL, 1, 'Enter school/college/university name', 2);

-- Course/Class applying for
INSERT INTO service_fields (service_id, field_name, field_code, field_type, options, is_required, placeholder, display_order) VALUES
(8, 'Course/Class', 'course_class', 'text', NULL, 1, 'e.g., Class 10, Class 12, B.A., B.Com, B.Tech', 3);

-- Academic Year
INSERT INTO service_fields (service_id, field_name, field_code, field_type, options, is_required, placeholder, display_order) VALUES
(8, 'Academic Year', 'academic_year', 'select', '2024-2025,2025-2026,2026-2027,2027-2028', 1, 'Select academic session', 4);

-- Student Details
INSERT INTO service_fields (service_id, field_name, field_code, field_type, options, is_required, placeholder, display_order) VALUES
(8, 'Student Full Name', 'student_name', 'text', NULL, 1, 'Enter student full name as per records', 5),
(8, 'Date of Birth', 'student_dob', 'date', NULL, 1, '', 6),
(8, 'Gender', 'student_gender', 'select', 'Male,Female,Other', 1, 'Select gender', 7),
(8, 'Nationality', 'nationality', 'text', NULL, 1, 'e.g., Indian', 8),
(8, 'Religion', 'religion', 'text', NULL, 0, 'Optional', 9),
(8, 'Category', 'category', 'select', 'General,OBC,SC,ST,EWS,Other', 0, 'Select category (if applicable)', 10);

-- Parent/Guardian Details
INSERT INTO service_fields (service_id, field_name, field_code, field_type, options, is_required, placeholder, display_order) VALUES
(8, 'Father''s Name', 'father_name', 'text', NULL, 1, 'Enter father''s full name', 11),
(8, 'Father''s Occupation', 'father_occupation', 'text', NULL, 0, 'Enter father''s occupation', 12),
(8, 'Mother''s Name', 'mother_name', 'text', NULL, 1, 'Enter mother''s full name', 13),
(8, 'Mother''s Occupation', 'mother_occupation', 'text', NULL, 0, 'Enter mother''s occupation', 14),
(8, 'Guardian Name (if any)', 'guardian_name', 'text', NULL, 0, 'Enter guardian name if applicable', 15),
(8, 'Guardian Relation', 'guardian_relation', 'text', NULL, 0, 'Relation with student', 16);

-- Contact Information
INSERT INTO service_fields (service_id, field_name, field_code, field_type, options, is_required, placeholder, display_order) VALUES
(8, 'Contact Number', 'contact_number', 'tel', NULL, 1, 'Enter active mobile number', 17),
(8, 'Alternative Number', 'alt_contact', 'tel', NULL, 0, 'Alternative contact number', 18),
(8, 'Email Address', 'email_address', 'email', NULL, 0, 'Enter email address', 19),
(8, 'Permanent Address', 'permanent_address', 'textarea', NULL, 1, 'Enter complete permanent address', 20),
(8, 'Current Address', 'current_address', 'textarea', NULL, 0, 'If different from permanent address', 21),
(8, 'City', 'city', 'text', NULL, 1, 'Enter city', 22),
(8, 'State', 'state', 'text', NULL, 1, 'Enter state', 23),
(8, 'PIN Code', 'pincode', 'text', NULL, 1, 'Enter 6-digit PIN code', 24);

-- Previous Education Details
INSERT INTO service_fields (service_id, field_name, field_code, field_type, options, is_required, placeholder, display_order) VALUES
(8, 'Previous Institution Name', 'previous_institution', 'text', NULL, 1, 'Name of last attended school/college', 25),
(8, 'Board/University', 'previous_board', 'text', NULL, 1, 'e.g., CBSE, ICSE, State Board, BOSSE, NIOS', 26),
(8, 'Year of Passing', 'passing_year', 'text', NULL, 1, 'e.g., 2023, 2024', 27),
(8, 'Percentage/Grade', 'percentage_grade', 'text', NULL, 0, 'Enter percentage or grade obtained', 28),
(8, 'Roll Number', 'roll_number', 'text', NULL, 0, 'Previous examination roll number', 29);

-- Additional Information
INSERT INTO service_fields (service_id, field_name, field_code, field_type, options, is_required, placeholder, display_order) VALUES
(8, 'Blood Group', 'blood_group', 'select', 'A+,A-,B+,B-,AB+,AB-,O+,O-', 0, 'Select blood group', 30),
(8, 'Any Disability', 'disability', 'select', 'No,Yes - Physical,Yes - Visual,Yes - Hearing,Other', 0, 'Select if applicable', 31),
(8, 'Hostel Required', 'hostel_required', 'select', 'No,Yes - Boys Hostel,Yes - Girls Hostel', 0, 'Select if hostel accommodation needed', 32),
(8, 'Transport Required', 'transport_required', 'select', 'No,Yes', 0, 'Select if transport needed', 33),
(8, 'How did you hear about us?', 'reference_source', 'text', NULL, 0, 'e.g., Friend, Social Media, Advertisement', 34),
(8, 'Additional Remarks', 'additional_remarks', 'textarea', NULL, 0, 'Any special requirements or information', 35);

SELECT 'School & College Admission service setup completed successfully!' as status;

-- Verify setup
SELECT 
    s.service_name,
    COUNT(DISTINCT dr.id) as total_documents,
    COUNT(DISTINCT sf.id) as total_fields
FROM servicesand s
LEFT JOIN document_requirements dr ON s.id = dr.service_id
LEFT JOIN service_fields sf ON s.id = sf.service_id
WHERE s.id = 8
GROUP BY s.id, s.service_name;
