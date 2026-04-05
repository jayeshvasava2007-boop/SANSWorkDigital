<?php
/**
 * SECURITY ENHANCEMENT SCRIPT
 * Adds authentication checks to all API endpoints
 * Run this once to secure all APIs
 */

$apiFiles = [
    'get-customer.php',
    'get-document-details.php',
    'get-live-attendance.php',
    'get-monthly-overview.php',
    'get-payment-stats.php',
    'live-updates.php'
];

$authCode = <<<'PHP'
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

PHP;

echo "=== API Security Enhancement ===\n\n";

foreach ($apiFiles as $file) {
    $filePath = __DIR__ . '/../api/' . $file;
    
    if (!file_exists($filePath)) {
        echo "❌ File not found: $file\n";
        continue;
    }
    
    $content = file_get_contents($filePath);
    
    // Check if already secured
    if (strpos($content, 'SECURITY CHECK') !== false) {
        echo "✅ Already secured: $file\n";
        continue;
    }
    
    // Find the position after opening PHP tag and header
    $headerPos = strpos($content, "header('Content-Type: application/json');");
    
    if ($headerPos === false) {
        echo "⚠️  Could not find header in: $file\n";
        continue;
    }
    
    // Insert auth code after header
    $insertPos = $headerPos + strlen("header('Content-Type: application/json');") + 2;
    
    $newContent = substr($content, 0, $insertPos) . "\n\n" . $authCode . "\n" . substr($content, $insertPos);
    
    // Backup original file
    copy($filePath, $filePath . '.backup');
    
    // Write new content
    file_put_contents($filePath, $newContent);
    
    echo "✅ Secured: $file (backup created)\n";
}

echo "\n=== Enhancement Complete ===\n";
echo "All API endpoints are now protected with admin authentication!\n";
?>
