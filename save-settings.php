<?php
/**
 * Settings Management API - AUTHENTICATED
 * Handles website settings save and retrieve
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
        $data = json_decode(file_get_contents('php://input'), true);
        
        if(!$data) {
            echo json_encode(['success' => false, 'message' => 'Invalid data']);
            exit;
        }
        
        // Update or insert settings
        $stmt = $db->prepare("
            INSERT INTO settings (setting_key, setting_value, updated_at)
            VALUES (:key, :value, NOW())
            ON DUPLICATE KEY UPDATE 
            setting_value = :value2,
            updated_at = NOW()
        ");
        
        $updatedCount = 0;
        foreach($data as $key => $value) {
            $stmt->execute([
                ':key' => $key,
                ':value' => is_bool($value) ? ($value ? '1' : '0') : $value,
                ':value2' => is_bool($value) ? ($value ? '1' : '0') : $value
            ]);
            $updatedCount++;
        }
        
        echo json_encode([
            'success' => true,
            'message' => "Settings updated successfully",
            'updated_count' => $updatedCount
        ]);
        
    } elseif($_SERVER['REQUEST_METHOD'] == 'GET') {
        // Get all settings
        $stmt = $db->query("SELECT setting_key, setting_value FROM settings");
        $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        
        echo json_encode([
            'success' => true,
            'settings' => $settings
        ]);
    }
    
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
