<?php
// Document Approval Module - For Admin Dashboard
// Manages document review and approval workflow

require_once '../config/database.php';
$db = Database::getInstance()->getConnection();

// Handle approval actions
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    try {
        $adminId = $_SESSION['admin_id'] ?? 1; // Get from session
        
        if($_POST['action'] == 'approve_documents') {
            $requestId = intval($_POST['request_id']);
            
            // Update approval status
            $stmt = $db->prepare("
                UPDATE service_requests 
                SET approval_status = 'approved',
                    approved_by = :admin_id,
                    approved_at = NOW()
                WHERE id = :id
            ");
            $stmt->execute([
                ':admin_id' => $adminId,
                ':id' => $requestId
            ]);
            
            // Log the approval
            $stmt = $db->prepare("
                INSERT INTO document_approval_log 
                (request_id, admin_id, action, previous_status, new_status, notes, created_at)
                VALUES 
                (:request_id, :admin_id, 'approved', 'pending', 'approved', :notes, NOW())
            ");
            $stmt->execute([
                ':request_id' => $requestId,
                ':admin_id' => $adminId,
                ':notes' => $_POST['notes'] ?? 'Documents approved'
            ]);
            
            echo json_encode(['success' => true, 'message' => 'Documents approved and published successfully!']);
            exit;
            
        } elseif($_POST['action'] == 'reject_documents') {
            $requestId = intval($_POST['request_id']);
            $reason = $_POST['rejection_reason'] ?? 'Documents do not meet requirements';
            
            // Update rejection status
            $stmt = $db->prepare("
                UPDATE service_requests 
                SET approval_status = 'rejected',
                    approved_by = :admin_id,
                    approved_at = NOW(),
                    rejection_reason = :reason
                WHERE id = :id
            ");
            $stmt->execute([
                ':admin_id' => $adminId,
                ':id' => $requestId,
                ':reason' => $reason
            ]);
            
            // Log the rejection
            $stmt = $db->prepare("
                INSERT INTO document_approval_log 
                (request_id, admin_id, action, previous_status, new_status, notes, created_at)
                VALUES 
                (:request_id, :admin_id, 'rejected', 'pending', 'rejected', :notes, NOW())
            ");
            $stmt->execute([
                ':request_id' => $requestId,
                ':admin_id' => $adminId,
                ':notes' => $reason
            ]);
            
            echo json_encode(['success' => true, 'message' => 'Documents rejected. Customer will be notified.']);
            exit;
            
        } elseif($_POST['action'] == 'request_revision') {
            $requestId = intval($_POST['request_id']);
            $notes = $_POST['revision_notes'] ?? 'Please update documents';
            
            // Update status to pending with notes
            $stmt = $db->prepare("
                INSERT INTO document_approval_log 
                (request_id, admin_id, action, previous_status, new_status, notes, created_at)
                VALUES 
                (:request_id, :admin_id, 'revision_requested', 'pending', 'pending', :notes, NOW())
            ");
            $stmt->execute([
                ':request_id' => $requestId,
                ':admin_id' => $adminId,
                ':notes' => $notes
            ]);
            
            echo json_encode(['success' => true, 'message' => 'Revision requested. Customer notified.']);
            exit;
        }
        
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        exit;
    }
}

// Fetch pending approvals
try {
    $stmt = $db->query("SELECT * FROM vw_pending_approvals");
    $pendingApprovals = $stmt->fetchAll();
} catch(PDOException $e) {
    $pendingApprovals = [];
}

// Fetch recently approved
try {
    $stmt = $db->query("
        SELECT * FROM vw_approved_documents 
        ORDER BY approved_at DESC 
        LIMIT 10
    ");
    $recentlyApproved = $stmt->fetchAll();
} catch(PDOException $e) {
    $recentlyApproved = [];
}

// Statistics
$totalPending = count($pendingApprovals);
$totalApproved = count($recentlyApproved);
?>

<!-- Approval Statistics -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card text-center p-3 bg-warning text-dark">
            <i class="fas fa-clock fa-2x mb-2"></i>
            <h6>Pending Approvals</h6>
            <h3><?php echo $totalPending; ?></h3>
            <small>Requires your attention</small>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card text-center p-3 bg-success text-white">
            <i class="fas fa-check-circle fa-2x mb-2"></i>
            <h6>Recently Approved</h6>
            <h3><?php echo $totalApproved; ?></h3>
            <small>Last 10 approvals</small>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card text-center p-3 bg-info text-white">
            <i class="fas fa-eye fa-2x mb-2"></i>
            <h6>Published Documents</h6>
            <h3><?php echo $totalApproved; ?></h3>
            <small>Visible on website</small>
        </div>
    </div>
</div>

<!-- Pending Approvals Section -->
<div class="card mb-4">
    <div class="card-header bg-warning text-dark">
        <h5 class="mb-0"><i class="fas fa-tasks me-2"></i>Pending Document Approvals</h5>
    </div>
    <div class="card-body p-0">
        <?php if(empty($pendingApprovals)): ?>
        <div class="text-center py-5">
            <i class="fas fa-check-double fa-4x text-success mb-3"></i>
            <h5>All Caught Up!</h5>
            <p class="text-muted">No pending document approvals</p>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>Service</th>
                        <th>Submitted</th>
                        <th>Days Pending</th>
                        <th>Documents</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($pendingApprovals as $approval): ?>
                    <tr>
                        <td><strong>#<?php echo $approval['request_id']; ?></strong></td>
                        <td>
                            <strong><?php echo htmlspecialchars($approval['customer_name']); ?></strong>
                            <br><small class="text-muted"><?php echo htmlspecialchars($approval['customer_email']); ?></small>
                        </td>
                        <td>
                            <span class="badge bg-info"><?php echo htmlspecialchars($approval['service_name']); ?></span>
                        </td>
                        <td><?php echo date('d M Y', strtotime($approval['submission_date'])); ?></td>
                        <td>
                            <?php if($approval['days_pending'] > 3): ?>
                                <span class="badge bg-danger"><?php echo $approval['days_pending']; ?> days</span>
                            <?php else: ?>
                                <span class="badge bg-warning"><?php echo $approval['days_pending']; ?> days</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php 
                            $docs = json_decode($approval['documents_json'], true);
                            if($docs): 
                            ?>
                                <span class="badge bg-primary"><?php echo count($docs); ?> files</span>
                            <?php else: ?>
                                <span class="text-muted">No docs</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-success me-1" 
                                    onclick="viewAndApprove(<?php echo $approval['request_id']; ?>)"
                                    title="Review & Approve">
                                <i class="fas fa-eye"></i> Review
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Recently Approved Section -->
<div class="card">
    <div class="card-header bg-success text-white">
        <h5 class="mb-0"><i class="fas fa-check-double me-2"></i>Recently Approved & Published</h5>
    </div>
    <div class="card-body p-0">
        <?php if(empty($recentlyApproved)): ?>
        <div class="text-center py-5">
            <i class="fas fa-folder-open fa-4x text-muted mb-3"></i>
            <p class="text-muted">No approved documents yet</p>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Customer</th>
                        <th>Service</th>
                        <th>Approved By</th>
                        <th>Approved At</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($recentlyApproved as $approved): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($approved['customer_name']); ?></strong></td>
                        <td><?php echo htmlspecialchars($approved['service_name']); ?></td>
                        <td><?php echo htmlspecialchars($approved['approved_by_name']); ?></td>
                        <td><?php echo date('d M Y H:i', strtotime($approved['approved_at'])); ?></td>
                        <td>
                            <span class="status-badge status-approved">
                                <i class="fas fa-check-circle me-1"></i>Published
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Review & Approve Modal -->
<div class="modal fade" id="reviewModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-search me-2"></i>Review Documents</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="reviewModalBody">
                <!-- Content loaded dynamically -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-danger" onclick="showRejectForm()">
                    <i class="fas fa-times me-1"></i>Reject
                </button>
                <button type="button" class="btn btn-success" onclick="approveDocuments()">
                    <i class="fas fa-check me-1"></i>Approve & Publish
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Reject Modal -->
<div class="modal fade" id="rejectModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="fas fa-times-circle me-2"></i>Reject Documents</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Rejection Reason <span class="text-danger">*</span></label>
                    <textarea class="form-control" id="rejectionReason" rows="4" required placeholder="Explain why documents are rejected..."></textarea>
                    <small class="text-muted">This will be sent to the customer</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" onclick="rejectDocuments()">
                    <i class="fas fa-times me-1"></i>Confirm Rejection
                </button>
            </div>
        </div>
    </div>
</div>

<style>
.status-badge {
    padding: 4px 12px;
    border-radius: 15px;
    font-size: 0.85rem;
    font-weight: 600;
    display: inline-block;
}
.status-approved {
    background-color: #d4edda;
    color: #155724;
}
.document-preview {
    border: 1px solid #ddd;
    border-radius: 8px;
    padding: 10px;
    margin: 5px 0;
    background: #f8f9fa;
}
</style>

<script>
let reviewModal, rejectModal;
let currentRequestId = null;

document.addEventListener('DOMContentLoaded', function() {
    reviewModal = new bootstrap.Modal(document.getElementById('reviewModal'));
    rejectModal = new bootstrap.Modal(document.getElementById('rejectModal'));
});

function viewAndApprove(requestId) {
    currentRequestId = requestId;
    
    fetch(`../api/get-document-details.php?id=${requestId}`)
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                let html = `
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <h6>Customer Information</h6>
                            <p><strong>Name:</strong> ${data.customer.name}</p>
                            <p><strong>Email:</strong> ${data.customer.email}</p>
                            <p><strong>Phone:</strong> ${data.customer.phone}</p>
                        </div>
                        <div class="col-md-6">
                            <h6>Service Details</h6>
                            <p><strong>Service:</strong> ${data.service_name}</p>
                            <p><strong>Submitted:</strong> ${data.submission_date}</p>
                            <p><strong>Days Pending:</strong> ${data.days_pending}</p>
                        </div>
                    </div>
                `;
                
                // Show School & College Admission specific details if available
                if(data.sub_category || data.institution_name) {
                    html += `
                        <div class="alert alert-info mb-3">
                            <h6 class="mb-2"><i class="fas fa-graduation-cap me-2"></i>Admission Details</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    ${data.sub_category ? `<p class="mb-1"><strong>Category:</strong> ${data.sub_category}</p>` : ''}
                                    ${data.institution_name ? `<p class="mb-1"><strong>Institution:</strong> ${data.institution_name}</p>` : ''}
                                </div>
                                <div class="col-md-6">
                                    ${data.course_class ? `<p class="mb-1"><strong>Course/Class:</strong> ${data.course_class}</p>` : ''}
                                    ${data.academic_year ? `<p class="mb-1"><strong>Academic Year:</strong> ${data.academic_year}</p>` : ''}
                                </div>
                            </div>
                        </div>
                    `;
                }
                
                // Show dynamic form fields if available
                if(data.dynamic_fields && data.dynamic_fields !== '[]' && data.dynamic_fields !== '{}') {
                    try {
                        const fields = typeof data.dynamic_fields === 'string' ? JSON.parse(data.dynamic_fields) : data.dynamic_fields;
                        if(Object.keys(fields).length > 0) {
                            html += `
                                <div class="card mb-3">
                                    <div class="card-header bg-light">
                                        <h6 class="mb-0"><i class="fas fa-list-alt me-2"></i>Form Details</h6>
                                    </div>
                                    <div class="card-body" style="max-height: 300px; overflow-y: auto;">
                                        <div class="row">
                            `;
                            
                            for(const [key, value] of Object.entries(fields)) {
                                if(value && value !== '') {
                                    html += `
                                        <div class="col-md-6 mb-2">
                                            <small class="text-muted d-block">${key.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase())}</small>
                                            <strong>${value}</strong>
                                        </div>
                                    `;
                                }
                            }
                            
                            html += `
                                        </div>
                                    </div>
                                </div>
                            `;
                        }
                    } catch(e) {
                        console.log('Error parsing dynamic fields:', e);
                    }
                }
                
                html += `<hr><h6>Uploaded Documents</h6>`;
                
                const docs = JSON.parse(data.documents_json);
                for(const [key, value] of Object.entries(docs)) {
                    // Determine file path based on document type
                    let filePath = `../uploads/aadhar/${value}`;
                    if(value.includes('/')) {
                        filePath = `../${value}`;
                    }
                    
                    html += `
                        <div class="document-preview">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <i class="fas fa-file-alt me-2 text-primary"></i>
                                    <strong>${key.replace(/_/g, ' ').toUpperCase()}</strong>
                                </div>
                                <a href="${filePath}" target="_blank" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-download me-1"></i>View
                                </a>
                            </div>
                            <small class="text-muted">${value}</small>
                        </div>
                    `;
                }
                
                document.getElementById('reviewModalBody').innerHTML = html;
                reviewModal.show();
            }
        })
        .catch(error => {
            alert('Error loading document details');
            console.error(error);
        });
}

function approveDocuments() {
    if(!confirm('Are you sure you want to approve and publish these documents?')) return;
    
    const formData = new FormData();
    formData.append('action', 'approve_documents');
    formData.append('request_id', currentRequestId);
    
    fetch('admin/document-approval-module.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            alert(data.message);
            reviewModal.hide();
            location.reload();
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        alert('An error occurred. Please try again.');
        console.error(error);
    });
}

function showRejectForm() {
    reviewModal.hide();
    rejectModal.show();
}

function rejectDocuments() {
    const reason = document.getElementById('rejectionReason').value;
    
    if(!reason) {
        alert('Please provide a rejection reason');
        return;
    }
    
    const formData = new FormData();
    formData.append('action', 'reject_documents');
    formData.append('request_id', currentRequestId);
    formData.append('rejection_reason', reason);
    
    fetch('admin/document-approval-module.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            alert(data.message);
            rejectModal.hide();
            location.reload();
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        alert('An error occurred. Please try again.');
        console.error(error);
    });
}
</script>
