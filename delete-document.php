<?php
/**
 * Secure Document Deletion Handler - AUTHENTICATED
 * Deletes files and database records safely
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
    if($_SERVER['REQUEST_METHOD'] != 'POST') {
        echo json_encode(['success' => false, 'message' => 'Invalid request method']);
        exit;
    }
    
    $documentId = intval($_POST['document_id'] ?? 0);
    
    if($documentId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid document ID']);
        exit;
    }
    
    // Get file path from database
    $stmt = $db->prepare("SELECT file_path, file_name FROM documents WHERE id = :id");
    $stmt->execute([':id' => $documentId]);
    $document = $stmt->fetch();
    
    if(!$document) {
        echo json_encode(['success' => false, 'message' => 'Document not found']);
        exit;
    }
    
    $filePath = '../' . $document['file_path'];
    
    // Delete physical file if exists
    if(file_exists($filePath)) {
        if(!unlink($filePath)) {
            echo json_encode(['success' => false, 'message' => 'Failed to delete file']);
            exit;
        }
    }
    
    // Delete database record
    $stmt = $db->prepare("DELETE FROM documents WHERE id = :id");
    $stmt->execute([':id' => $documentId]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Document deleted successfully',
        'file_name' => $document['file_name']
    ]);
    
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
} catch(Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
