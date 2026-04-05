<?php
// API Endpoint: Get Document Details for Approval Review
header('Content-Type: application/json');


// Include required files
require_once '../config/database.php';
require_once '../includes/security.php';
require_once '../includes/auth.php';

// Setup secure session
setupSecureSession();
session_start();

// SECURITY CHECK: Require admin login
if (!isAdminLoggedIn()) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized. Please login as admin.'
    ]);
    exit();
}

$db = Database::getInstance()->getConnection();
$adminId = $_SESSION['admin_id'];

require_once '../config/database.php';

$db = Database::getInstance()->getConnection();

if(!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'Request ID required']);
    exit;
}

$requestId = intval($_GET['id']);

try {
    $stmt = $db->prepare("
        SELECT 
            sr.id,
            sr.uploaded_documents,
            sr.dynamic_fields,
            sr.sub_category,
            sr.institution_name,
            sr.course_class,
            sr.academic_year,
            sr.approval_status,
            sr.created_at as submission_date,
            DATEDIFF(NOW(), sr.created_at) as days_pending,
            u.name,
            u.email,
            u.phone,
            s.service_name
        FROM service_requests sr
        JOIN users u ON sr.user_id = u.id
        JOIN servicesand s ON sr.service_id = s.id
        WHERE sr.id = :id
    ");
    
    $stmt->execute([':id' => $requestId]);
    $data = $stmt->fetch();
    
    if($data) {
        // Parse uploaded_documents JSON
        $documents = json_decode($data['uploaded_documents'], true) ?: [];
        
        // Parse dynamic_fields JSON if exists
        $dynamicFields = json_decode($data['dynamic_fields'], true) ?: [];
        
        echo json_encode([
            'success' => true,
            'customer' => [
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone']
            ],
            'service_name' => $data['service_name'],
            'sub_category' => $data['sub_category'] ?? '',
            'institution_name' => $data['institution_name'] ?? '',
            'course_class' => $data['course_class'] ?? '',
            'academic_year' => $data['academic_year'] ?? '',
            'documents_json' => json_encode($documents),
            'dynamic_fields' => json_encode($dynamicFields),
            'submission_date' => date('d M Y', strtotime($data['submission_date'])),
            'days_pending' => $data['days_pending'],
            'approval_status' => $data['approval_status']
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Request not found']);
    }
    
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
