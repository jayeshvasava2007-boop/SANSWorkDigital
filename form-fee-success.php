<?php
/**
 * Form Fee Payment Success Handler
 */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/includes/auth.php';

setupSecureSession();
session_start();
requireLogin();

$db = Database::getInstance()->getConnection();
$userId = getCurrentUserId();

// Get payment details
$razorpayPaymentId = $_GET['razorpay_payment_id'] ?? '';
$razorpayOrderId = $_GET['razorpay_order_id'] ?? '';
$razorpaySignature = $_GET['razorpay_signature'] ?? '';
$feeId = (int)($_GET['fee_id'] ?? 0);
$serviceId = (int)($_GET['service_id'] ?? 0);

if (empty($razorpayPaymentId) || $feeId === 0 || $serviceId === 0) {
    die('Invalid payment details');
}

try {
    // Verify payment signature if Razorpay keys are configured
    if (defined('RAZORPAY_KEY_SECRET') && !empty($razorpaySignature)) {
        $generatedSignature = hash_hmac('sha256', $razorpayOrderId . '|' . $razorpayPaymentId, RAZORPAY_KEY_SECRET);
        
        if ($generatedSignature !== $razorpaySignature) {
            header('Location: payment-failed.php?error=signature_mismatch&fee_id=' . $feeId);
            exit();
        }
    }
    
    // Update payment status
    $stmt = $db->prepare("
        UPDATE service_form_fees 
        SET payment_status = 'success',
            payment_id = ?,
            razorpay_order_id = ?,
            razorpay_signature = ?,
            paid_at = NOW()
        WHERE id = ? AND user_id = ?
    ");
    $stmt->execute([$razorpayPaymentId, $razorpayOrderId, $razorpaySignature, $feeId, $userId]);
    
    // Redirect to application form with fee_paid flag
    header('Location: apply-service.php?id=' . $serviceId . '&fee_paid=1&payment_success=1');
    exit();
    
} catch (Exception $e) {
    error_log("Form fee payment verification error: " . $e->getMessage());
    header('Location: payment-failed.php?error=verification_failed&fee_id=' . $feeId);
    exit();
}
?>
