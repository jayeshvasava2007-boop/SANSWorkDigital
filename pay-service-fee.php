<?php
/**
 * Service Form Fee Payment Page
 * Users must pay ₹50 service form fee before accessing the application form
 */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/includes/auth.php';

setupSecureSession();
session_start();
generateCSRFToken();
requireLogin();

$db = Database::getInstance()->getConnection();
$userId = getCurrentUserId();
$error = '';
$success = '';

// Get service ID from URL
$serviceId = (int)($_GET['id'] ?? 0);

if ($serviceId === 0) {
    header('Location: index.php');
    exit();
}

// Get service details
$stmt = $db->prepare("SELECT * FROM servicesand WHERE id = ? AND status = 'active'");
$stmt->execute([$serviceId]);
$service = $stmt->fetch();

if (!$service) {
    die('Service not found or inactive');
}

$serviceFormFee = 50.00; // Fixed ₹50 service form fee

// Check if user has already paid the form fee for this service
$stmt = $db->prepare("
    SELECT id, payment_status 
    FROM service_form_fees 
    WHERE user_id = ? AND service_id = ? 
    ORDER BY created_at DESC 
    LIMIT 1
");
$stmt->execute([$userId, $serviceId]);
$existingPayment = $stmt->fetch();

// If already paid and successful, redirect to application form
if ($existingPayment && $existingPayment['payment_status'] == 'success') {
    header('Location: apply-service.php?id=' . $serviceId . '&fee_paid=1');
    exit();
}

// Handle form fee payment initiation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pay_form_fee'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please refresh and try again.';
    } else {
        try {
            // Create Razorpay order for ₹50
            $orderData = [
                'receipt' => 'form_fee_' . $userId . '_' . $serviceId . '_' . time(),
                'amount' => $serviceFormFee * 100, // Amount in paise
                'currency' => 'INR',
                'payment_capture' => 1
            ];
            
            // For now, we'll create a pending record and redirect to payment
            $stmt = $db->prepare("
                INSERT INTO service_form_fees (user_id, service_id, amount, payment_status, created_at)
                VALUES (?, ?, ?, 'pending', NOW())
            ");
            $stmt->execute([$userId, $serviceId, $serviceFormFee]);
            $feeId = $db->lastInsertId();
            
            // Redirect to payment page
            header('Location: pay-form-fee.php?fee_id=' . $feeId . '&service_id=' . $serviceId);
            exit();
            
        } catch (Exception $e) {
            error_log("Form fee payment error: " . $e->getMessage());
            $error = 'Failed to initiate payment. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pay Service Form Fee - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body { 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .payment-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            max-width: 600px;
            width: 100%;
            overflow: hidden;
        }
        .payment-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px 30px;
            text-align: center;
        }
        .payment-body {
            padding: 40px 30px;
        }
        .fee-amount {
            font-size: 3rem;
            font-weight: bold;
            color: #667eea;
            margin: 20px 0;
        }
        .feature-list {
            list-style: none;
            padding: 0;
            margin: 30px 0;
        }
        .feature-list li {
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }
        .feature-list li:last-child {
            border-bottom: none;
        }
        .feature-list i {
            color: #28a745;
            margin-right: 10px;
        }
        .btn-pay {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 15px 40px;
            font-size: 1.2rem;
            font-weight: bold;
            border-radius: 50px;
            transition: all 0.3s ease;
        }
        .btn-pay:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.4);
        }
        .info-box {
            background: #f8f9fa;
            border-left: 4px solid #667eea;
            padding: 15px;
            margin: 20px 0;
            border-radius: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="payment-card">
            <div class="payment-header">
                <i class="bi bi-shield-check" style="font-size: 4rem;"></i>
                <h2 class="mt-3 mb-0">Service Form Fee Payment</h2>
                <p class="mb-0 mt-2 opacity-75">Secure Payment Gateway</p>
            </div>
            
            <div class="payment-body">
                <h4 class="text-center mb-4"><?php echo sanitizeOutput($service['service_name']); ?></h4>
                
                <div class="text-center">
                    <p class="text-muted mb-2">Service Form Fee</p>
                    <div class="fee-amount">₹<?php echo number_format($serviceFormFee, 2); ?></div>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle"></i> <?php echo sanitizeOutput($error); ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="bi bi-check-circle"></i> <?php echo sanitizeOutput($success); ?>
                    </div>
                <?php endif; ?>
                
                <div class="info-box">
                    <h6><i class="bi bi-info-circle"></i> Why Service Form Fee?</h6>
                    <p class="mb-0 small">
                        This one-time fee helps us process your application efficiently and provides access to our complete service suite including document verification, application tracking, and dedicated support.
                    </p>
                </div>
                
                <ul class="feature-list">
                    <li>
                        <i class="bi bi-check-circle-fill"></i>
                        <strong>Access to Application Form</strong> - Complete your service application
                    </li>
                    <li>
                        <i class="bi bi-check-circle-fill"></i>
                        <strong>Document Upload</strong> - Securely upload required documents
                    </li>
                    <li>
                        <i class="bi bi-check-circle-fill"></i>
                        <strong>Application Tracking</strong> - Track your application status in real-time
                    </li>
                    <li>
                        <i class="bi bi-check-circle-fill"></i>
                        <strong>Dedicated Support</strong> - Get assistance from our team
                    </li>
                    <li>
                        <i class="bi bi-check-circle-fill"></i>
                        <strong>Valid for All Services</strong> - One fee covers your application
                    </li>
                </ul>
                
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="service_id" value="<?php echo $serviceId; ?>">
                    
                    <div class="d-grid gap-3">
                        <button type="submit" name="pay_form_fee" class="btn btn-primary btn-pay">
                            <i class="bi bi-credit-card"></i> Pay ₹<?php echo number_format($serviceFormFee, 2); ?> & Continue
                        </button>
                        
                        <a href="index.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left"></i> Back to Home
                        </a>
                    </div>
                </form>
                
                <div class="text-center mt-4">
                    <small class="text-muted">
                        <i class="bi bi-shield-lock"></i> Secured by Razorpay | SSL Encrypted
                    </small>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
