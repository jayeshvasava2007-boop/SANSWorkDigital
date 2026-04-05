<?php
/**
 * Registration Fee Payment Page
 * Users must pay ₹50 registration fee after signing up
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

$registrationFee = 50.00; // Fixed ₹50 registration fee

// Check if user has already paid the registration fee
$stmt = $db->prepare("
    SELECT id, payment_status 
    FROM registration_fees 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 1
");
$stmt->execute([$userId]);
$existingPayment = $stmt->fetch();

// If already paid and successful, redirect to dashboard
if ($existingPayment && $existingPayment['payment_status'] == 'success') {
    header('Location: dashboard.php');
    exit();
}

// Handle registration fee payment initiation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pay_registration_fee'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please refresh and try again.';
    } else {
        try {
            // Create a pending record
            $stmt = $db->prepare("
                INSERT INTO registration_fees (user_id, amount, payment_status, created_at)
                VALUES (?, ?, 'pending', NOW())
            ");
            $stmt->execute([$userId, $registrationFee]);
            $feeId = $db->lastInsertId();
            
            // Redirect to payment page
            header('Location: process-registration-fee.php?fee_id=' . $feeId);
            exit();
            
        } catch (Exception $e) {
            error_log("Registration fee payment error: " . $e->getMessage());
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
    <title>Pay Registration Fee - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body { 
            font-family: 'Roboto', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .main-container {
            max-width: 900px;
            width: 100%;
        }
        
        /* Progress Indicator */
        .progress-bar-custom {
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
            border-radius: 50px;
            padding: 15px 30px;
            margin-bottom: 30px;
            color: white;
        }
        
        .step-indicator {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
        }
        
        .step {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
        }
        
        .step-number {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: white;
            color: #667eea;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 14px;
        }
        
        .step.active .step-number {
            background: #28a745;
            color: white;
        }
        
        .step.completed .step-number {
            background: #28a745;
            color: white;
        }
        
        .step-divider {
            width: 50px;
            height: 2px;
            background: rgba(255, 255, 255, 0.5);
        }
        
        /* Main Card */
        .registration-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
        }
        
        /* Header Section */
        .card-header-section {
            background: linear-gradient(135deg, #5a67d8 0%, #6b46c1 100%);
            color: white;
            padding: 40px;
            text-align: center;
        }
        
        .lock-icon {
            width: 60px;
            height: 60px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 28px;
        }
        
        .card-header-section h2 {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 10px;
        }
        
        .card-header-section p {
            font-size: 16px;
            opacity: 0.9;
            margin: 0;
        }
        
        /* Body Section - Two Column Layout */
        .card-body-section {
            padding: 40px;
        }
        
        .benefits-column {
            padding-right: 30px;
            border-right: 2px solid #e5e7eb;
        }
        
        .payment-column {
            padding-left: 30px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        
        .section-title {
            font-size: 20px;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 25px;
        }
        
        /* Benefits List */
        .benefit-item {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            margin-bottom: 20px;
            padding: 15px;
            background: #f9fafb;
            border-radius: 10px;
            transition: all 0.3s ease;
        }
        
        .benefit-item:hover {
            background: #f3f4f6;
            transform: translateX(5px);
        }
        
        .benefit-icon {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 18px;
            flex-shrink: 0;
        }
        
        .benefit-content h5 {
            font-size: 16px;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 4px;
        }
        
        .benefit-content p {
            font-size: 14px;
            color: #6b7280;
            margin: 0;
            line-height: 1.4;
        }
        
        /* Payment Section */
        .amount-display {
            text-align: center;
            padding: 30px;
            background: linear-gradient(135deg, #f3f4f6 0%, #e5e7eb 100%);
            border-radius: 15px;
            margin-bottom: 25px;
        }
        
        .amount-label {
            font-size: 14px;
            color: #6b7280;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 10px;
        }
        
        .amount-value {
            font-size: 48px;
            font-weight: 700;
            color: #5a67d8;
            line-height: 1;
        }
        
        .amount-note {
            font-size: 13px;
            color: #9ca3af;
            margin-top: 10px;
        }
        
        /* CTA Button */
        .btn-pay-now {
            background: linear-gradient(135deg, #5a67d8 0%, #6b46c1 100%);
            border: none;
            color: white;
            padding: 18px 40px;
            font-size: 18px;
            font-weight: 700;
            border-radius: 12px;
            width: 100%;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(90, 103, 216, 0.4);
            position: relative;
            overflow: hidden;
        }
        
        .btn-pay-now:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(90, 103, 216, 0.5);
            background: linear-gradient(135deg, #4c51bf 0%, #553c9a 100%);
        }
        
        .btn-pay-now:active {
            transform: translateY(0);
        }
        
        .btn-pay-now i {
            margin-right: 10px;
        }
        
        /* Trust Signals */
        .trust-signals {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 20px;
            margin-top: 25px;
            padding-top: 25px;
            border-top: 1px solid #e5e7eb;
        }
        
        .trust-item {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 13px;
            color: #6b7280;
        }
        
        .trust-item i {
            color: #10b981;
            font-size: 16px;
        }
        
        /* Logout Link */
        .logout-link {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #9ca3af;
            font-size: 14px;
            text-decoration: none;
            transition: color 0.3s ease;
        }
        
        .logout-link:hover {
            color: #6b7280;
            text-decoration: underline;
        }
        
        /* Alert Messages */
        .alert {
            border-radius: 10px;
            border: none;
            padding: 15px 20px;
            margin-bottom: 25px;
        }
        
        .alert-danger {
            background: #fee2e2;
            color: #dc2626;
        }
        
        .alert-success {
            background: #d1fae5;
            color: #059669;
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .benefits-column {
                border-right: none;
                border-bottom: 2px solid #e5e7eb;
                padding-right: 0;
                padding-bottom: 30px;
                margin-bottom: 30px;
            }
            
            .payment-column {
                padding-left: 0;
            }
            
            .card-header-section {
                padding: 30px 20px;
            }
            
            .card-body-section {
                padding: 30px 20px;
            }
            
            .amount-value {
                font-size: 36px;
            }
            
            .trust-signals {
                flex-direction: column;
                gap: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="main-container">
        <!-- Progress Indicator -->
        <div class="progress-bar-custom">
            <div class="step-indicator">
                <div class="step completed">
                    <div class="step-number"><i class="bi bi-check"></i></div>
                    <span>Register</span>
                </div>
                <div class="step-divider"></div>
                <div class="step active">
                    <div class="step-number">2</div>
                    <span>Payment</span>
                </div>
                <div class="step-divider"></div>
                <div class="step">
                    <div class="step-number">3</div>
                    <span>Dashboard</span>
                </div>
            </div>
        </div>
        
        <!-- Main Card -->
        <div class="registration-card">
            <!-- Header -->
            <div class="card-header-section">
                <div class="lock-icon">
                    <i class="bi bi-shield-lock-fill"></i>
                </div>
                <h2>One-Time Registration Fee – ₹50</h2>
                <p>Pay once, access all services for lifetime</p>
            </div>
            
            <!-- Body -->
            <div class="card-body-section">
                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle-fill"></i> <?php echo sanitizeOutput($error); ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="bi bi-check-circle-fill"></i> <?php echo sanitizeOutput($success); ?>
                    </div>
                <?php endif; ?>
                
                <div class="row">
                    <!-- Left Column - Benefits -->
                    <div class="col-md-7 benefits-column">
                        <h3 class="section-title">What You Get</h3>
                        
                        <div class="benefit-item">
                            <div class="benefit-icon">
                                <i class="bi bi-infinity"></i>
                            </div>
                            <div class="benefit-content">
                                <h5>Lifetime Access</h5>
                                <p>One-time payment gives you unlimited access to all services forever</p>
                            </div>
                        </div>
                        
                        <div class="benefit-item">
                            <div class="benefit-icon">
                                <i class="bi bi-grid-3x3-gap-fill"></i>
                            </div>
                            <div class="benefit-content">
                                <h5>All Services Included</h5>
                                <p>PAN Card, Aadhaar, Voter ID, Driving License & more</p>
                            </div>
                        </div>
                        
                        <div class="benefit-item">
                            <div class="benefit-icon">
                                <i class="bi bi-shield-check"></i>
                            </div>
                            <div class="benefit-content">
                                <h5>Secure Platform</h5>
                                <p>Your data is encrypted and protected with industry standards</p>
                            </div>
                        </div>
                        
                        <div class="benefit-item">
                            <div class="benefit-icon">
                                <i class="bi bi-headset"></i>
                            </div>
                            <div class="benefit-content">
                                <h5>24/7 Support</h5>
                                <p>Dedicated customer support team available round the clock</p>
                            </div>
                        </div>
                        
                        <div class="benefit-item">
                            <div class="benefit-icon">
                                <i class="bi bi-lightning-charge-fill"></i>
                            </div>
                            <div class="benefit-content">
                                <h5>Fast Processing</h5>
                                <p>Quick application processing with real-time status updates</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Right Column - Payment -->
                    <div class="col-md-5 payment-column">
                        <div class="amount-display">
                            <div class="amount-label">Registration Fee</div>
                            <div class="amount-value">₹50</div>
                            <div class="amount-note">One-time payment • No hidden charges</div>
                        </div>
                        
                        <form method="POST" action="">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            
                            <button type="submit" name="pay_registration_fee" class="btn btn-pay-now">
                                <i class="bi bi-credit-card-2-front-fill"></i> Pay ₹50 & Continue
                            </button>
                        </form>
                        
                        <div class="trust-signals">
                            <div class="trust-item">
                                <i class="bi bi-shield-lock"></i>
                                <span>SSL Secured</span>
                            </div>
                            <div class="trust-item">
                                <i class="bi bi-patch-check-fill"></i>
                                <span>Razorpay Verified</span>
                            </div>
                            <div class="trust-item">
                                <i class="bi bi-envelope-fill"></i>
                                <span>support@sansdigital.com</span>
                            </div>
                        </div>
                        
                        <a href="logout.php" class="logout-link">
                            <i class="bi bi-box-arrow-right"></i> Logout
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
