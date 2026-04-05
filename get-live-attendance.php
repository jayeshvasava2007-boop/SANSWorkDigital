<?php
/**
 * Live Attendance Data API
 * Returns real-time attendance data for auto-refresh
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
    // Get date parameter (default to today)
    $selectedDate = $_GET['date'] ?? date('Y-m-d');
    
    // Fetch all active staff
    $stmt = $db->query("
        SELECT id, full_name, role, phone, email
        FROM admins
        WHERE status = 'active'
        ORDER BY 
            CASE role 
                WHEN 'super_admin' THEN 1 
                WHEN 'admin' THEN 2 
                ELSE 3 
            END,
            full_name ASC
    ");
    $staffList = $stmt->fetchAll();
    
    // Fetch attendance for selected date
    $stmt = $db->prepare("
        SELECT admin_id, in_time, out_time, status, work_load_percentage
        FROM staff_attendance
        WHERE attendance_date = :date
    ");
    $stmt->execute([':date' => $selectedDate]);
    $attendanceRecords = [];
    while($row = $stmt->fetch()) {
        $attendanceRecords[$row['admin_id']] = $row;
    }
    
    // Build attendance data array
    $attendanceData = [];
    foreach($staffList as $staff) {
        $attendance = $attendanceRecords[$staff['id']] ?? null;
        
        $attendanceData[] = [
            'id' => $staff['id'],
            'name' => $staff['full_name'],
            'role' => ucfirst(str_replace('_', ' ', $staff['role'])),
            'phone' => $staff['phone'],
            'email' => $staff['email'],
            'in_time' => $attendance ? $attendance['in_time'] : null,
            'out_time' => $attendance ? $attendance['out_time'] : null,
            'status' => $attendance ? $attendance['status'] : 'Absent',
            'work_load' => $attendance ? intval($attendance['work_load_percentage']) : 0
        ];
    }
    
    // Calculate statistics
    $totalStaff = count($attendanceData);
    $presentCount = count(array_filter($attendanceData, fn($s) => $s['status'] == 'Present' || $s['status'] == 'Late'));
    $absentCount = count(array_filter($attendanceData, fn($s) => $s['status'] == 'Absent'));
    $leaveCount = count(array_filter($attendanceData, fn($s) => $s['status'] == 'Leave'));
    $avgWorkLoad = $totalStaff > 0 ? round(array_sum(array_column($attendanceData, 'work_load')) / $totalStaff) : 0;
    
    echo json_encode([
        'success' => true,
        'timestamp' => date('Y-m-d H:i:s'),
        'attendance' => $attendanceData,
        'stats' => [
            'total_staff' => $totalStaff,
            'present_count' => $presentCount,
            'absent_count' => $absentCount,
            'leave_count' => $leaveCount,
            'avg_work_load' => $avgWorkLoad
        ]
    ]);
    
} catch(PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
