<?php
/**
 * Payment Processing API - SECURE
 * Handles payment status updates and revenue calculations
 * Requires admin authentication
 */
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

try {
    if($_SERVER['REQUEST_METHOD'] == 'POST') {
        $action = $_POST['action'] ?? '';
        
        if($action == 'update_payment_status') {
            $paymentId = intval($_POST['payment_id']);
            $newStatus = $_POST['status'] ?? 'paid';
            
            // Get current payment amount
            $stmt = $db->prepare("
                SELECT amount, registration_fee, payment_status 
                FROM service_requests 
                WHERE id = :id
            ");
            $stmt->execute([':id' => $paymentId]);
            $payment = $stmt->fetch();
            
            if(!$payment) {
                echo json_encode(['success' => false, 'message' => 'Payment not found']);
                exit;
            }
            
            // Update payment status
            $stmt = $db->prepare("
                UPDATE service_requests 
                SET payment_status = :status,
                    paid_at = CASE WHEN :status = 'success' THEN NOW() ELSE paid_at END
                WHERE id = :id
            ");
            $stmt->execute([
                ':status' => $newStatus,
                ':id' => $paymentId
            ]);
            
            echo json_encode([
                'success' => true, 
                'message' => 'Payment status updated successfully',
                'amount' => $payment['amount'] + $payment['registration_fee']
            ]);
            
        } elseif($action == 'get_total_revenue') {
            // Calculate total revenue from paid services
            $stmt = $db->query("
                SELECT 
                    SUM(amount + registration_fee) as total_revenue,
                    COUNT(*) as total_payments
                FROM service_requests
                WHERE payment_status = 'success'
            ");
            $result = $stmt->fetch();
            
            echo json_encode([
                'success' => true,
                'total_revenue' => floatval($result['total_revenue'] ?? 0),
                'total_payments' => intval($result['total_payments'] ?? 0)
            ]);
        }
        
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    }
    
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
