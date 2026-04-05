<?php
/**
 * Public Documents Page - Shows Only Approved Documents
 * SANS DIGITAL WORKS
 */
require_once 'config/database.php';

$db = Database::getInstance()->getConnection();

// Fetch only approved documents
try {
    $stmt = $db->query("
        SELECT 
            sr.id,
            u.name as customer_name,
            s.service_name,
            sr.documents_json,
            sr.approved_at,
            a.full_name as approved_by
        FROM service_requests sr
        JOIN users u ON sr.user_id = u.id
        JOIN servicesand s ON sr.service_id = s.id
        JOIN admins a ON sr.approved_by = a.id
        WHERE sr.approval_status = 'approved'
        ORDER BY sr.approved_at DESC
    ");
    $approvedDocuments = $stmt->fetchAll();
} catch(PDOException $e) {
    $approvedDocuments = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Approved Documents - SANS DIGITAL WORKS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        .container-main {
            padding: 40px 20px;
        }
        .document-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            transition: transform 0.2s;
        }
        .document-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.15);
        }
        .approved-badge {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            display: inline-block;
        }
        .document-item {
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 12px;
            margin: 8px 0;
            background: #f8f9fa;
        }
        .header-section {
            background: white;
            border-radius: 12px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <div class="container container-main">
        <!-- Header -->
        <div class="header-section text-center">
            <h1 class="mb-2">
                <i class="fas fa-check-circle text-success me-2"></i>
                Approved Documents
            </h1>
            <p class="text-muted mb-3">Documents verified and published by SANS DIGITAL WORKS</p>
            <span class="approved-badge">
                <i class="fas fa-shield-alt me-2"></i>
                <?php echo count($approvedDocuments); ?> Approved Documents
            </span>
        </div>

        <!-- Documents List -->
        <?php if(empty($approvedDocuments)): ?>
        <div class="document-card p-5 text-center">
            <i class="fas fa-folder-open fa-4x text-muted mb-3"></i>
            <h4>No Approved Documents Yet</h4>
            <p class="text-muted">Documents will appear here after admin approval</p>
        </div>
        <?php else: ?>
        
        <?php foreach($approvedDocuments as $doc): ?>
        <div class="document-card p-4">
            <div class="row align-items-center mb-3">
                <div class="col-md-8">
                    <h5 class="mb-1">
                        <i class="fas fa-user me-2 text-primary"></i>
                        <?php echo htmlspecialchars($doc['customer_name']); ?>
                    </h5>
                    <p class="mb-1 text-muted">
                        <i class="fas fa-concierge-bell me-2"></i>
                        <?php echo htmlspecialchars($doc['service_name']); ?>
                    </p>
                </div>
                <div class="col-md-4 text-end">
                    <span class="approved-badge">
                        <i class="fas fa-check me-1"></i>Approved
                    </span>
                    <br><small class="text-muted mt-1 d-block">
                        <?php echo date('d M Y', strtotime($doc['approved_at'])); ?>
                    </small>
                </div>
            </div>
            
            <hr>
            
            <h6 class="mb-3"><i class="fas fa-file-alt me-2"></i>Documents:</h6>
            <?php 
            $documents = json_decode($doc['documents_json'], true);
            if($documents):
            ?>
                <?php foreach($documents as $docType => $docFile): ?>
                <div class="document-item">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <i class="fas fa-file-pdf text-danger me-2"></i>
                            <strong><?php echo ucwords(str_replace('_', ' ', $docType)); ?></strong>
                        </div>
                        <a href="uploads/aadhar/<?php echo htmlspecialchars($docFile); ?>" 
                           target="_blank" 
                           class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-download me-1"></i>View
                        </a>
                    </div>
                    <small class="text-muted"><?php echo htmlspecialchars($docFile); ?></small>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="text-muted">No documents available</p>
            <?php endif; ?>
            
            <div class="mt-3 pt-3 border-top">
                <small class="text-muted">
                    <i class="fas fa-user-shield me-1"></i>
                    Approved by: <?php echo htmlspecialchars($doc['approved_by']); ?>
                </small>
            </div>
        </div>
        <?php endforeach; ?>
        
        <?php endif; ?>
        
        <!-- Footer -->
        <div class="text-center mt-4 text-white">
            <p class="mb-0">© <?php echo date('Y'); ?> SANS DIGITAL WORKS. All rights reserved.</p>
            <small>Only admin-approved documents are displayed on this page</small>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
