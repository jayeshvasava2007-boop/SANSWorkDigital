<?php
/**
 * Secure File Upload Handler - AUTHENTICATED
 * Handles document uploads with validation and security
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

// Configuration
$uploadDir = '../uploads/';
$allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'application/pdf'];
$maxFileSize = 5 * 1024 * 1024; // 5MB

try {
    if($_SERVER['REQUEST_METHOD'] != 'POST' || !isset($_FILES['file'])) {
        echo json_encode(['success' => false, 'message' => 'No file uploaded']);
        exit;
    }
    
    $file = $_FILES['file'];
    $customerId = intval($_POST['customer_id'] ?? 0);
    $documentType = $_POST['document_type'] ?? 'general';
    
    // Validate customer ID
    if($customerId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid customer ID']);
        exit;
    }
    
    // Check file size
    if($file['size'] > $maxFileSize) {
        echo json_encode(['success' => false, 'message' => 'File too large. Max 5MB allowed']);
        exit;
    }
    
    // Validate file type
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);
    
    if(!in_array($mimeType, $allowedTypes)) {
        echo json_encode(['success' => false, 'message' => 'Invalid file type. Only JPG, PNG, PDF allowed']);
        exit;
    }
    
    // Create unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $fileName = time() . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
    
    // Create customer directory if not exists
    $customerDir = $uploadDir . 'user_' . $customerId . '/';
    if(!is_dir($customerDir)) {
        mkdir($customerDir, 0755, true);
    }
    
    $targetPath = $customerDir . $fileName;
    $relativePath = 'uploads/user_' . $customerId . '/' . $fileName;
    
    // Move uploaded file
    if(move_uploaded_file($file['tmp_name'], $targetPath)) {
        // Save to database
        $stmt = $db->prepare("
            INSERT INTO documents (customer_id, document_type, file_path, file_name, uploaded_at)
            VALUES (:customer_id, :doc_type, :file_path, :file_name, NOW())
        ");
        $stmt->execute([
            ':customer_id' => $customerId,
            ':doc_type' => $documentType,
            ':file_path' => $relativePath,
            ':file_name' => $file['name']
        ]);
        
        echo json_encode([
            'success' => true,
            'message' => 'File uploaded successfully',
            'file_path' => $relativePath,
            'file_name' => $file['name']
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to upload file']);
    }
    
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
} catch(Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
