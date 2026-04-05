<?php
/**
 * Real-Time Customer Update System
 * Handles live updates when customers register, login, or submit forms
 */

require_once '../config/database.php';
require_once '../includes/auth.php';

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


// Get action from request
$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    $db = Database::getInstance()->getConnection();
    
    switch($action) {
        case 'notify_new_customer':
            // Called when a new customer registers
            handleNewCustomerRegistration($db);
            break;
            
        case 'notify_login':
            // Called when a customer logs in
            handleCustomerLogin($db);
            break;
            
        case 'notify_form_submission':
            // Called when customer submits any form
            handleFormSubmission($db);
            break;
            
        case 'get_live_updates':
            // Polling endpoint for admin dashboard
            getLiveUpdates($db);
            break;
            
        case 'mark_notification_read':
            // Mark notification as read
            markNotificationRead($db);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
    
} catch(Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

/**
 * Handle new customer registration
 */
function handleNewCustomerRegistration($db) {
    $userId = $_POST['user_id'] ?? 0;
    $userName = $_POST['user_name'] ?? '';
    $userEmail = $_POST['user_email'] ?? '';
    $userPhone = $_POST['user_phone'] ?? '';
    
    if(!$userId) {
        echo json_encode(['success' => false, 'message' => 'User ID required']);
        return;
    }
    
    // Create notification for admins
    $stmt = $db->prepare("
        INSERT INTO notifications 
        (type, title, message, user_id, is_read, created_at)
        VALUES 
        ('new_customer', 'New Customer Registered', 
         CONCAT(?, ' has just registered'), ?, 0, NOW())
    ");
    $stmt->execute([$userName, $userId]);
    
    // Log activity
    logCustomerActivity($db, $userId, 'Customer Registration', "New customer registered: {$userName}");
    
    // Broadcast to all connected admins (via polling)
    echo json_encode([
        'success' => true,
        'message' => 'Notification sent to admins',
        'notification' => [
            'type' => 'new_customer',
            'title' => 'New Customer Registered',
            'message' => "{$userName} has just registered",
            'user_id' => $userId,
            'timestamp' => date('Y-m-d H:i:s')
        ]
    ]);
}

/**
 * Handle customer login
 */
function handleCustomerLogin($db) {
    $userId = $_SESSION['user_id'] ?? 0;
    
    if(!$userId) {
        echo json_encode(['success' => false, 'message' => 'Not logged in']);
        return;
    }
    
    // Get user details
    $stmt = $db->prepare("SELECT name, email, phone FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if(!$user) {
        echo json_encode(['success' => false, 'message' => 'User not found']);
        return;
    }
    
    // Create login notification
    $stmt = $db->prepare("
        INSERT INTO notifications 
        (type, title, message, user_id, is_read, created_at)
        VALUES 
        ('customer_login', 'Customer Login', 
         CONCAT(?, ' just logged in'), ?, 0, NOW())
    ");
    $stmt->execute([$user['name'], $userId]);
    
    // Update last login timestamp
    $stmt = $db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
    $stmt->execute([$userId]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Login recorded',
        'user' => $user
    ]);
}

/**
 * Handle form submission
 */
function handleFormSubmission($db) {
    $userId = $_POST['user_id'] ?? 0;
    $formType = $_POST['form_type'] ?? 'general';
    $details = $_POST['details'] ?? '';
    
    if(!$userId) {
        echo json_encode(['success' => false, 'message' => 'User ID required']);
        return;
    }
    
    // Get user details
    $stmt = $db->prepare("SELECT name FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if(!$user) {
        echo json_encode(['success' => false, 'message' => 'User not found']);
        return;
    }
    
    // Create notification based on form type
    $title = 'Form Submitted';
    $message = "{$user['name']} submitted {$formType} form";
    
    if($formType == 'service_request') {
        $title = 'New Service Request';
        $message = "{$user['name']} submitted a new service request";
    } elseif($formType == 'document_upload') {
        $title = 'Document Uploaded';
        $message = "{$user['name']} uploaded new documents";
    } elseif($formType == 'payment') {
        $title = 'Payment Initiated';
        $message = "{$user['name']} initiated a payment";
    }
    
    $stmt = $db->prepare("
        INSERT INTO notifications 
        (type, title, message, user_id, metadata, is_read, created_at)
        VALUES 
        (?, ?, ?, ?, ?, 0, NOW())
    ");
    $stmt->execute([$formType, $title, $message, $userId, $details]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Form submission recorded',
        'notification' => [
            'title' => $title,
            'message' => $message
        ]
    ]);
}

/**
 * Get live updates for admin dashboard (polling endpoint)
 */
function getLiveUpdates($db) {
    $lastCheck = $_GET['last_check'] ?? date('Y-m-d H:i:s', strtotime('-5 minutes'));
    
    // Get unread notifications
    $stmt = $db->prepare("
        SELECT n.*, u.name as user_name, u.email as user_email
        FROM notifications n
        LEFT JOIN users u ON n.user_id = u.id
        WHERE n.is_read = 0
        AND n.created_at > ?
        ORDER BY n.created_at DESC
        LIMIT 20
    ");
    $stmt->execute([$lastCheck]);
    $notifications = $stmt->fetchAll();
    
    // Get recent customer activities
    $stmt = $db->prepare("
        SELECT 
            al.*,
            u.name as user_name,
            u.email as user_email
        FROM activity_log al
        LEFT JOIN users u ON al.user_id = u.id
        WHERE al.created_at > ?
        ORDER BY al.created_at DESC
        LIMIT 10
    ");
    $stmt->execute([$lastCheck]);
    $activities = $stmt->fetchAll();
    
    // Get count of new registrations today
    $stmt = $db->query("
        SELECT COUNT(*) as count 
        FROM users 
        WHERE DATE(created_at) = CURDATE()
    ");
    $todayRegistrations = $stmt->fetch()['count'];
    
    // Get count of pending actions
    $stmt = $db->query("
        SELECT COUNT(*) as count 
        FROM notifications 
        WHERE is_read = 0
    ");
    $pendingNotifications = $stmt->fetch()['count'];
    
    echo json_encode([
        'success' => true,
        'notifications' => $notifications,
        'activities' => $activities,
        'stats' => [
            'today_registrations' => $todayRegistrations,
            'pending_notifications' => $pendingNotifications
        ],
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}

/**
 * Mark notification as read
 */
function markNotificationRead($db) {
    $notificationId = $_POST['notification_id'] ?? 0;
    
    if(!$notificationId) {
        echo json_encode(['success' => false, 'message' => 'Notification ID required']);
        return;
    }
    
    $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE id = ?");
    $stmt->execute([$notificationId]);
    
    echo json_encode(['success' => true, 'message' => 'Notification marked as read']);
}

/**
 * Log customer activity
 */
function logCustomerActivity($db, $userId, $action, $details = '') {
    try {
        $stmt = $db->prepare("
            INSERT INTO activity_log (user_id, action, details, ip_address, created_at)
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->execute([
            $userId,
            $action,
            $details,
            $_SERVER['REMOTE_ADDR'] ?? ''
        ]);
    } catch(Exception $e) {
        error_log("Activity logging error: " . $e->getMessage());
    }
}
?>
