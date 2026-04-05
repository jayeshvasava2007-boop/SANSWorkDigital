<?php
/**
 * User Login Page
 * Sans Digital Work - SDW
 */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/includes/auth.php';

setupSecureSession();
session_start();
generateCSRFToken();

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}

$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token';
    } else {
        $email = sanitizeInput($_POST['email'] ?? '');
        $phone = sanitizeInput($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        
        // Determine login identifier (email or phone)
        $loginIdentifier = !empty($phone) ? $phone : $email;
        
        if (empty($loginIdentifier) || empty($password)) {
            $error = 'Email/Phone and password are required';
        } else {
            $result = loginUser($loginIdentifier, $password);
            
            if ($result['success']) {
                // Trigger live update notification
                notifyCustomerLogin($result['user']['id']);
                
                // Redirect to dashboard
                header('Location: dashboard.php');
                exit();
            } else {
                $error = $result['message'];
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo SITE_NAME; ?></title>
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
        
        .login-wrapper {
            width: 100%;
            max-width: 450px;
        }
        
        /* Logo Section */
        .logo-section {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .logo-container {
            width: 80px;
            height: 80px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        }
        
        .logo-container img {
            max-width: 60px;
            max-height: 60px;
            object-fit: contain;
        }
        
        .site-name {
            color: white;
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 5px;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.2);
        }
        
        .tagline {
            color: rgba(255, 255, 255, 0.9);
            font-size: 14px;
            font-weight: 400;
        }
        
        /* Login Card */
        .login-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            overflow: hidden;
        }
        
        .card-header-custom {
            background: linear-gradient(135deg, #5a67d8 0%, #6b46c1 100%);
            color: white;
            padding: 25px;
            text-align: center;
        }
        
        .card-header-custom h3 {
            font-size: 22px;
            font-weight: 700;
            margin: 0;
        }
        
        .card-body-custom {
            padding: 35px 30px;
        }
        
        /* Form Styles */
        .form-label {
            font-weight: 600;
            color: #374151;
            font-size: 14px;
            margin-bottom: 6px;
        }
        
        .form-control {
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            padding: 12px 15px;
            font-size: 15px;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            border-color: #5a67d8;
            box-shadow: 0 0 0 3px rgba(90, 103, 216, 0.1);
        }
        
        .input-icon {
            position: relative;
        }
        
        .input-icon i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
            font-size: 18px;
        }
        
        .input-icon .form-control {
            padding-left: 45px;
        }
        
        /* Login Button */
        .btn-login {
            background: linear-gradient(135deg, #5a67d8 0%, #6b46c1 100%);
            border: none;
            color: white;
            padding: 14px;
            font-size: 16px;
            font-weight: 700;
            border-radius: 10px;
            width: 100%;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(90, 103, 216, 0.3);
            margin-top: 10px;
        }
        
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(90, 103, 216, 0.4);
            background: linear-gradient(135deg, #4c51bf 0%, #553c9a 100%);
        }
        
        .btn-login:active {
            transform: translateY(0);
        }
        
        /* Alert Messages */
        .alert {
            border-radius: 10px;
            border: none;
            padding: 12px 18px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        
        .alert-danger {
            background: #fee2e2;
            color: #dc2626;
        }
        
        .alert-success {
            background: #d1fae5;
            color: #059669;
        }
        
        /* Footer Links */
        .login-footer {
            text-align: center;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #e5e7eb;
        }
        
        .forgot-link {
            color: #6b7280;
            font-size: 14px;
            text-decoration: none;
            transition: color 0.3s ease;
        }
        
        .forgot-link:hover {
            color: #5a67d8;
            text-decoration: underline;
        }
        
        .register-text {
            text-align: center;
            margin-top: 20px;
            color: rgba(255, 255, 255, 0.9);
            font-size: 14px;
        }
        
        .register-text a {
            color: white;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .register-text a:hover {
            text-decoration: underline;
            color: #fbbf24;
        }
        
        /* Divider */
        .divider {
            display: flex;
            align-items: center;
            margin: 20px 0;
            color: #9ca3af;
            font-size: 13px;
        }
        
        .divider::before,
        .divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: #e5e7eb;
        }
        
        .divider span {
            padding: 0 15px;
        }
        
        /* Responsive */
        @media (max-width: 576px) {
            .card-body-custom {
                padding: 25px 20px;
            }
            
            .site-name {
                font-size: 24px;
            }
            
            .logo-container {
                width: 70px;
                height: 70px;
            }
            
            .logo-container img {
                max-width: 50px;
                max-height: 50px;
            }
        }
    </style>
</head>
<body>
    <div class="login-wrapper">
        <!-- Logo Section -->
        <div class="logo-section">
            <div class="logo-container">
                <img src="log.png" alt="<?php echo SITE_NAME; ?> Logo">
            </div>
            <h1 class="site-name"><?php echo SITE_NAME; ?></h1>
            <p class="tagline">Your trusted digital service partner</p>
        </div>
        
        <!-- Login Card -->
        <div class="login-card">
            <!-- Card Header -->
            <div class="card-header-custom">
                <h3><i class="bi bi-person-circle"></i> Login to SDW</h3>
            </div>
            
            <!-- Card Body -->
            <div class="card-body-custom">
                <?php 
                // Show registration success message if exists
                if (isset($_SESSION['registration_success'])): 
                ?>
                    <div class="alert alert-success">
                        <i class="bi bi-check-circle-fill"></i> 
                        <?php echo sanitizeOutput($_SESSION['registration_success']); ?>
                        <?php unset($_SESSION['registration_success']); ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle-fill"></i> 
                        <?php echo sanitizeOutput($error); ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <!-- Email Field -->
                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address</label>
                        <div class="input-icon">
                            <i class="bi bi-envelope"></i>
                            <input type="email" 
                                   class="form-control" 
                                   id="email" 
                                   name="email" 
                                   placeholder="Enter your email"
                                   autocomplete="username"
                                   value="<?php echo isset($_POST['email']) ? sanitizeOutput($_POST['email']) : ''; ?>">
                        </div>
                    </div>
                    
                    <!-- Phone Field (Alternative) -->
                    <div class="mb-3">
                        <label for="phone" class="form-label">Phone Number <span class="text-muted">(Optional)</span></label>
                        <div class="input-icon">
                            <i class="bi bi-phone"></i>
                            <input type="tel" 
                                   class="form-control" 
                                   id="phone" 
                                   name="phone" 
                                   placeholder="e.g., 9876543210"
                                   pattern="[0-9]{10}" 
                                   title="Please enter 10 digit mobile number"
                                   value="<?php echo isset($_POST['phone']) ? sanitizeOutput($_POST['phone']) : ''; ?>">
                        </div>
                        <small class="text-muted" style="font-size: 12px;">Or use your registered mobile number</small>
                    </div>
                    
                    <!-- Password Field -->
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <div class="input-icon">
                            <i class="bi bi-lock"></i>
                            <input type="password" 
                                   class="form-control" 
                                   id="password" 
                                   name="password" 
                                   placeholder="Enter your password"
                                   required
                                   autocomplete="current-password">
                        </div>
                    </div>
                    
                    <!-- Login Button -->
                    <button type="submit" class="btn btn-login">
                        <i class="bi bi-box-arrow-in-right"></i> Login
                    </button>
                </form>
                
                <!-- Footer Links -->
                <div class="login-footer">
                    <a href="#" class="forgot-link">
                        <i class="bi bi-question-circle"></i> Forgot Password?
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Register Link -->
        <div class="register-text">
            Don't have an account? <a href="register.php">Register here</a>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
