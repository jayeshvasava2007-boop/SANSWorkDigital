<?php
/**
 * Monthly Overview Live Data API
 * Returns real-time monthly statistics for dashboard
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
    // Current month stats (last 30 days)
    $stmt = $db->query("
        SELECT 
            COUNT(*) as total_services,
            SUM(CASE WHEN sr.payment_status = 'success' THEN (sr.amount + sr.registration_fee) ELSE 0 END) as total_income,
            SUM(CASE WHEN sr.application_status = 'completed' AND sr.payment_status = 'success' THEN 1 ELSE 0 END) as completed_services,
            SUM(CASE WHEN sr.application_status IN ('pending', 'in_progress') THEN 1 ELSE 0 END) as pending_services,
            AVG(CASE WHEN sr.payment_status = 'success' THEN (sr.amount + sr.registration_fee) ELSE 0 END) as avg_transaction_value
        FROM service_requests sr
        WHERE sr.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    ");
    $currentMonth = $stmt->fetch() ?? [
        'total_services' => 0,
        'total_income' => 0,
        'completed_services' => 0,
        'pending_services' => 0,
        'avg_transaction_value' => 0
    ];
    
    // Previous month stats (for comparison)
    $stmt = $db->query("
        SELECT 
            COUNT(*) as total_services,
            SUM(CASE WHEN sr.payment_status = 'success' THEN (sr.amount + sr.registration_fee) ELSE 0 END) as total_income,
            SUM(CASE WHEN sr.application_status = 'completed' AND sr.payment_status = 'success' THEN 1 ELSE 0 END) as completed_services,
            SUM(CASE WHEN sr.application_status IN ('pending', 'in_progress') THEN 1 ELSE 0 END) as pending_services
        FROM service_requests sr
        WHERE sr.created_at >= DATE_SUB(NOW(), INTERVAL 60 DAY)
        AND sr.created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)
    ");
    $previousMonth = $stmt->fetch() ?? [
        'total_services' => 0,
        'total_income' => 0,
        'completed_services' => 0,
        'pending_services' => 0
    ];
    
    // Calculate changes
    $profitChange = $currentMonth['total_income'] - $previousMonth['total_income'];
    $servicesChange = $currentMonth['total_services'] - $previousMonth['total_services'];
    $pendingChange = $currentMonth['pending_services'] - $previousMonth['pending_services'];
    $completedChange = $currentMonth['completed_services'] - $previousMonth['completed_services'];
    
    // Estimate expenses (operational costs ~20% of income)
    $estimatedExpenses = $currentMonth['total_income'] * 0.20;
    $netProfit = $currentMonth['total_income'] - $estimatedExpenses;
    
    // Service-wise breakdown for pie chart
    $stmt = $db->query("
        SELECT 
            s.service_name,
            COUNT(sr.id) as count,
            ROUND((COUNT(sr.id) * 100.0 / NULLIF(SUM(COUNT(sr.id)) OVER(), 0)), 1) as percentage
        FROM servicesand s
        LEFT JOIN service_requests sr ON s.id = sr.service_id 
            AND sr.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY s.id, s.service_name
        HAVING count > 0
        ORDER BY count DESC
    ");
    $serviceBreakdown = $stmt->fetchAll();
    
    // Daily income trend (last 30 days)
    $stmt = $db->query("
        SELECT 
            DATE(sr.created_at) as date,
            SUM(CASE WHEN sr.payment_status = 'success' THEN (sr.amount + sr.registration_fee) ELSE 0 END) as daily_income,
            SUM(CASE WHEN sr.payment_status = 'success' THEN (sr.amount + sr.registration_fee) ELSE 0 END) * 0.20 as estimated_expense
        FROM service_requests sr
        WHERE sr.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY DATE(sr.created_at)
        ORDER BY date ASC
    ");
    $dailyTrend = $stmt->fetchAll();
    
    // Recent service entries
    $stmt = $db->query("
        SELECT 
            sr.id,
            sr.created_at,
            u.name as customer_name,
            u.phone as customer_phone,
            s.service_name,
            sr.amount,
            sr.registration_fee,
            (sr.amount + sr.registration_fee) as total_amount,
            sr.application_status,
            sr.payment_status
        FROM service_requests sr
        JOIN users u ON sr.user_id = u.id
        JOIN servicesand s ON sr.service_id = s.id
        WHERE sr.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        ORDER BY sr.created_at DESC
        LIMIT 10
    ");
    $recentEntries = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'timestamp' => date('Y-m-d H:i:s'),
        'data' => [
            'total_services' => intval($currentMonth['total_services']),
            'total_income' => floatval($currentMonth['total_income']),
            'completed_services' => intval($currentMonth['completed_services']),
            'pending_services' => intval($currentMonth['pending_services']),
            'estimated_expenses' => floatval($estimatedExpenses),
            'net_profit' => floatval($netProfit),
            'profit_change' => floatval($profitChange),
            'services_change' => intval($servicesChange),
            'pending_change' => intval($pendingChange),
            'completed_change' => intval($completedChange),
            'service_breakdown' => $serviceBreakdown,
            'daily_trend' => $dailyTrend,
            'recent_entries' => $recentEntries
        ]
    ]);
    
} catch(PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
