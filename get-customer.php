<?php
// API Endpoint: Get Customer Details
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
    echo json_encode(['success' => false, 'message' => 'Customer ID required']);
    exit;
}

$customerId = intval($_GET['id']);

try {
    $stmt = $db->prepare("
        SELECT 
            u.id,
            u.name,
            u.email,
            u.phone,
            u.address,
            u.aadhar_number,
            u.pan_number,
            u.created_at,
            s.id as service_id,
            s.service_name,
            sr.payment_status,
            sr.application_status as work_status,
            sr.amount,
            sr.personal_data
        FROM users u
        LEFT JOIN service_requests sr ON u.id = sr.user_id
        LEFT JOIN servicesand s ON sr.service_id = s.id
        WHERE u.id = :id
        ORDER BY sr.created_at DESC
        LIMIT 1
    ");
    
    $stmt->execute([':id' => $customerId]);
    $customer = $stmt->fetch();
    
    if($customer) {
        echo json_encode(['success' => true, 'customer' => $customer]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Customer not found']);
    }
    
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
