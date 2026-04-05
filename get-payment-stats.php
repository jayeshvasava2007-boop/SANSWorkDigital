<?php
/**
 * Real-Time Payment Data API
 * Returns live payment statistics for dashboard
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

require_once '../config/database.php';

$db = Database::getInstance()->getConnection();

try {
    // Today's Payment Statistics
    $stmt = $db->query("SELECT * FROM vw_today_payments");
    $todayStats = $stmt->fetch() ?? [
        'total_today' => 0,
        'paid_today' => 0,
        'pending_today' => 0,
        'registration_fees_today' => 0,
        'service_charges_today' => 0,
        'revenue_today' => 0
    ];
    
    // Monthly Payment Statistics
    $stmt = $db->query("SELECT * FROM vw_monthly_payments");
    $monthlyStats = $stmt->fetch() ?? [
        'total_transactions' => 0,
        'successful_count' => 0,
        'total_reg_fees' => 0,
        'total_service_charges' => 0,
        'total_monthly_revenue' => 0
    ];
    
    // Service-wise Revenue Breakdown
    $stmt = $db->query("SELECT * FROM vw_service_revenue LIMIT 10");
    $serviceRevenue = $stmt->fetchAll();
    
    // Recent Transactions (Last 10)
    $stmt = $db->query("
        SELECT 
            sr.id,
            sr.created_at,
            u.name as customer_name,
            s.service_name,
            sr.registration_fee,
            sr.amount as service_charge,
            sr.total_amount,
            sr.payment_status,
            sr.payment_method,
            sr.transaction_id,
            sr.paid_at
        FROM service_requests sr
        JOIN users u ON sr.user_id = u.id
        JOIN servicesand s ON sr.service_id = s.id
        ORDER BY sr.created_at DESC
        LIMIT 10
    ");
    $recentTransactions = $stmt->fetchAll();
    
    // Overall Statistics
    $stmt = $db->query("
        SELECT 
            COUNT(*) as total_customers,
            SUM(CASE WHEN payment_status = 'success' THEN 1 ELSE 0 END) as total_paid,
            SUM(CASE WHEN payment_status = 'pending' THEN 1 ELSE 0 END) as total_pending,
            SUM(CASE WHEN payment_status = 'success' THEN registration_fee ELSE 0 END) as lifetime_reg_fees,
            SUM(CASE WHEN payment_status = 'success' THEN amount ELSE 0 END) as lifetime_service_charges,
            SUM(CASE WHEN payment_status = 'success' THEN (amount + registration_fee) ELSE 0 END) as lifetime_revenue
        FROM service_requests
    ");
    $overallStats = $stmt->fetch();
    
    // Payment Method Distribution
    $stmt = $db->query("
        SELECT 
            payment_method,
            COUNT(*) as count,
            SUM(total_amount) as total_amount
        FROM service_requests
        WHERE payment_status = 'success'
        AND payment_method IS NOT NULL
        GROUP BY payment_method
        ORDER BY count DESC
    ");
    $paymentMethods = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'timestamp' => date('Y-m-d H:i:s'),
        'data' => [
            'today' => $todayStats,
            'monthly' => $monthlyStats,
            'overall' => $overallStats,
            'service_revenue' => $serviceRevenue,
            'recent_transactions' => $recentTransactions,
            'payment_methods' => $paymentMethods
        ]
    ]);
    
} catch(PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
