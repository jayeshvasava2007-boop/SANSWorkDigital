<?php
// Customer History Module - Complete customer transaction timeline
// Shows all services, payments, documents for selected customer

require_once '../config/database.php';
$db = Database::getInstance()->getConnection();

// Get customer ID from URL
$customerId = intval($_GET['customer_id'] ?? 0);

// Handle delete action
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    try {
        if($_POST['action'] == 'delete_record') {
            $recordId = intval($_POST['record_id']);
            
            $stmt = $db->prepare("DELETE FROM service_requests WHERE id = :id");
            $stmt->execute([':id' => $recordId]);
            
            echo json_encode(['success' => true, 'message' => 'Record deleted successfully']);
            exit;
            
        } elseif($_POST['action'] == 'update_status') {
            $recordId = intval($_POST['record_id']);
            $newStatus = $_POST['status'];
            
            $stmt = $db->prepare("
                UPDATE service_requests 
                SET application_status = :status
                WHERE id = :id
            ");
            $stmt->execute([
                ':status' => $newStatus,
                ':id' => $recordId
            ]);
            
            echo json_encode(['success' => true, 'message' => 'Status updated']);
            exit;
        }
        
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        exit;
    }
}

// Fetch customer details
try {
    $stmt = $db->prepare("
        SELECT id, name, email, phone, address, aadhar_number, pan_number, created_at
        FROM users
        WHERE id = :id
    ");
    $stmt->execute([':id' => $customerId]);
    $customer = $stmt->fetch();
    
    if(!$customer) {
        die('<div class="alert alert-danger">Customer not found</div>');
    }
    
    // Fetch all service requests for this customer
    $stmt = $db->prepare("
        SELECT 
            sr.id,
            sr.created_at,
            sr.updated_at,
            s.service_name,
            s.description as service_description,
            sr.amount,
            sr.registration_fee,
            (sr.amount + sr.registration_fee) as total_amount,
            sr.payment_status,
            sr.application_status,
            sr.approval_status,
            sr.documents_json,
            sr.personal_data,
            sr.notes,
            a.full_name as assigned_staff
        FROM service_requests sr
        JOIN servicesand s ON sr.service_id = s.id
        LEFT JOIN admins a ON sr.assigned_to = a.id
        WHERE sr.user_id = :user_id
        ORDER BY sr.created_at DESC
    ");
    $stmt->execute([':user_id' => $customerId]);
    $serviceHistory = $stmt->fetchAll();
    
    // Calculate total payments
    $totalPayments = array_sum(array_map(fn($s) => $s['payment_status'] == 'success' ? $s['total_amount'] : 0, $serviceHistory));
    
    // Count by status
    $completedCount = count(array_filter($serviceHistory, fn($s) => $s['application_status'] == 'completed'));
    $processingCount = count(array_filter($serviceHistory, fn($s) => $s['application_status'] == 'in_progress'));
    $pendingCount = count(array_filter($serviceHistory, fn($s) => $s['application_status'] == 'pending'));
    
} catch(PDOException $e) {
    $customer = null;
    $serviceHistory = [];
    $totalPayments = 0;
    $completedCount = 0;
    $processingCount = 0;
    $pendingCount = 0;
}
?>

<!-- Company Info Banner -->
<div class="bg-gradient-to-r from-teal-600 to-cyan-600 p-4 rounded-lg text-white mb-4" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
    <div class="row align-items-center">
        <div class="col-md-8">
            <h5 class="mb-1"><i class="fas fa-history me-2"></i>Customer History</h5>
            <p class="mb-0 small">Complete service timeline and transaction records</p>
        </div>
        <div class="col-md-4 text-end">
            <a href="#" onclick="loadModule('customers')" class="btn btn-light btn-sm">
                <i class="fas fa-arrow-left me-1"></i>Back to Customers
            </a>
        </div>
    </div>
</div>

<?php if($customer): ?>
<!-- Customer Profile Card -->
<div class="card shadow-sm mb-4">
    <div class="card-body p-0">
        <div class="d-flex justify-content-between align-items-center p-4 border-bottom" style="background: #f8fafc;">
            <div class="d-flex align-items-center">
                <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($customer['name']); ?>&background=random&size=80" 
                     class="rounded-circle me-3" width="60">
                <div>
                    <h5 class="mb-1"><?php echo htmlspecialchars($customer['name']); ?></h5>
                    <small class="text-muted d-block">
                        <i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($customer['email']); ?>
                    </small>
                    <small class="text-muted d-block">
                        <i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($customer['phone']); ?>
                    </small>
                    <?php if($customer['address']): ?>
                    <small class="text-muted d-block">
                        <i class="fas fa-map-marker-alt me-1"></i><?php echo htmlspecialchars($customer['address']); ?>
                    </small>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="text-end">
                <p class="small text-muted mb-1">Total Payments</p>
                <h3 class="text-primary mb-0">₹<span id="totalAmountDisplay"><?php echo number_format($totalPayments, 0); ?></span></h3>
                <small class="text-success">
                    <i class="fas fa-check-circle me-1"></i><?php echo $completedCount; ?> Completed
                </small>
            </div>
        </div>
        
        <!-- Quick Stats -->
        <div class="row g-0 border-top">
            <div class="col-4 text-center p-3 border-end">
                <h6 class="text-muted mb-1">Total Services</h6>
                <h4 class="mb-0 text-primary"><?php echo count($serviceHistory); ?></h4>
            </div>
            <div class="col-4 text-center p-3 border-end">
                <h6 class="text-muted mb-1">Completed</h6>
                <h4 class="mb-0 text-success"><?php echo $completedCount; ?></h4>
            </div>
            <div class="col-4 text-center p-3">
                <h6 class="text-muted mb-1">In Progress</h6>
                <h4 class="mb-0 text-warning"><?php echo $processingCount; ?></h4>
            </div>
        </div>
    </div>
</div>

<!-- Timeline Section -->
<div class="card shadow-sm">
    <div class="card-header bg-light d-flex justify-content-between align-items-center">
        <h6 class="mb-0"><i class="fas fa-stream me-2 text-primary"></i>Service Timeline</h6>
        <div class="btn-group btn-group-sm">
            <button class="btn btn-outline-secondary active" onclick="filterTimeline('all')">All</button>
            <button class="btn btn-outline-secondary" onclick="filterTimeline('completed')">Completed</button>
            <button class="btn btn-outline-secondary" onclick="filterTimeline('processing')">Processing</button>
        </div>
    </div>
    
    <div class="card-body p-4">
        <?php if(empty($serviceHistory)): ?>
        <div class="text-center py-5 text-muted">
            <i class="fas fa-inbox fa-4x mb-3"></i>
            <h5>No service history found</h5>
            <p>This customer hasn't availed any services yet.</p>
        </div>
        <?php else: ?>
        <div class="timeline" id="timelineContainer">
            <?php foreach($serviceHistory as $index => $service): ?>
            <div class="timeline-item" data-status="<?php echo $service['application_status']; ?>">
                <div class="d-flex justify-content-between align-items-start">
                    <div class="flex-grow-1">
                        <small class="text-muted d-block mb-1">
                            <i class="far fa-calendar me-1"></i>
                            <?php echo date('F d, Y', strtotime($service['created_at'])); ?>
                            at <?php echo date('h:i A', strtotime($service['created_at'])); ?>
                        </small>
                        
                        <h6 class="mb-2">
                            <i class="fas fa-briefcase me-2 text-primary"></i>
                            <?php echo htmlspecialchars($service['service_name']); ?>
                        </h6>
                        
                        <?php if($service['service_description']): ?>
                        <p class="small text-muted mb-2"><?php echo htmlspecialchars($service['service_description']); ?></p>
                        <?php endif; ?>
                        
                        <!-- Document Tooltip -->
                        <?php if($service['documents_json']): ?>
                        <?php 
                        $docs = json_decode($service['documents_json'], true);
                        $docList = is_array($docs) ? implode(', ', array_keys($docs)) : '';
                        ?>
                        <div class="custom-tooltip small text-muted mb-2 d-inline-block">
                            <i class="fas fa-info-circle me-1"></i>Documents Submitted
                            <span class="tooltiptext"><?php echo htmlspecialchars($docList); ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Document Previews -->
                        <?php if($service['documents_json']): ?>
                        <?php 
                        $docs = json_decode($service['documents_json'], true);
                        if(is_array($docs) && !empty($docs)):
                        ?>
                        <div class="mt-2">
                            <?php foreach($docs as $docType => $docPath): ?>
                                <?php if($docPath && file_exists('../' . $docPath)): ?>
                                <a href="../<?php echo htmlspecialchars($docPath); ?>" 
                                   data-lightbox="docs-<?php echo $service['id']; ?>" 
                                   data-title="<?php echo htmlspecialchars($docType); ?>"
                                   class="me-2 d-inline-block">
                                    <img src="../<?php echo htmlspecialchars($docPath); ?>" 
                                         class="doc-preview" 
                                         alt="<?php echo htmlspecialchars($docType); ?>">
                                </a>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                        <?php endif; ?>
                        
                        <!-- Assigned Staff -->
                        <?php if($service['assigned_staff']): ?>
                        <small class="text-muted d-block mt-2">
                            <i class="fas fa-user-tie me-1"></i>Assigned to: <?php echo htmlspecialchars($service['assigned_staff']); ?>
                        </small>
                        <?php endif; ?>
                        
                        <!-- Notes -->
                        <?php if($service['notes']): ?>
                        <div class="alert alert-light border mt-2 p-2 small">
                            <i class="fas fa-sticky-note me-1 text-warning"></i>
                            <?php echo htmlspecialchars($service['notes']); ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="text-end ms-3">
                        <h6 class="payment-val mb-2" data-amount="<?php echo $service['total_amount']; ?>">
                            ₹<?php echo number_format($service['total_amount'], 0); ?>
                        </h6>
                        
                        <!-- Status Badge -->
                        <?php
                        $badgeClass = match($service['application_status']) {
                            'completed' => 'badge-completed',
                            'in_progress' => 'badge-process',
                            default => 'badge-pending'
                        };
                        $statusText = ucfirst(str_replace('_', ' ', $service['application_status']));
                        ?>
                        <span class="<?php echo $badgeClass; ?> d-inline-block mb-2">
                            <?php echo $statusText; ?>
                        </span>
                        
                        <!-- Payment Status -->
                        <br>
                        <?php if($service['payment_status'] == 'success'): ?>
                            <small class="text-success"><i class="fas fa-check-circle me-1"></i>Paid</small>
                        <?php elseif($service['payment_status'] == 'pending'): ?>
                            <small class="text-warning"><i class="fas fa-clock me-1"></i>Pending</small>
                        <?php else: ?>
                            <small class="text-danger"><i class="fas fa-times-circle me-1"></i>Failed</small>
                        <?php endif; ?>
                        
                        <!-- Actions -->
                        <div class="mt-2">
                            <button class="btn btn-sm btn-outline-primary" onclick="viewDetails(<?php echo $service['id']; ?>)" title="View Details">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button class="btn btn-sm btn-outline-danger" onclick="deleteRecord(<?php echo $service['id']; ?>)" title="Delete Record">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Footer Actions -->
    <div class="card-footer bg-light d-flex justify-content-between align-items-center">
        <small class="text-muted">
            <i class="fas fa-info-circle me-1"></i>
            Showing <?php echo count($serviceHistory); ?> service records
        </small>
        <div>
            <button class="btn btn-outline-primary btn-sm me-2" onclick="exportCustomerHistory()">
                <i class="fas fa-file-export me-1"></i>Export History
            </button>
            <button class="btn btn-danger btn-sm" onclick="confirmDeleteCustomer()">
                <i class="fas fa-trash me-1"></i>Delete Customer
            </button>
        </div>
    </div>
</div>

<?php endif; ?>

<style>
/* Timeline Styles */
.timeline {
    position: relative;
    padding: 20px 0;
}

.timeline::before {
    content: '';
    position: absolute;
    top: 0;
    bottom: 0;
    width: 2px;
    background: #e2e8f0;
    left: 20px;
}

.timeline-item {
    padding-left: 50px;
    margin-bottom: 30px;
    position: relative;
}

.timeline-item::before {
    content: '';
    position: absolute;
    left: 12px;
    top: 5px;
    width: 16px;
    height: 16px;
    background: #3b82f6;
    border-radius: 50%;
    border: 2px solid white;
    box-shadow: 0 0 0 2px #3b82f6;
}

.timeline-item[data-status="completed"]::before {
    background: #10b981;
    box-shadow: 0 0 0 2px #10b981;
}

.timeline-item[data-status="in_progress"]::before {
    background: #f59e0b;
    box-shadow: 0 0 0 2px #f59e0b;
}

.timeline-item[data-status="pending"]::before {
    background: #ef4444;
    box-shadow: 0 0 0 2px #ef4444;
}

/* Badges */
.badge-completed {
    background: #dcfce7;
    color: #166534;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}

.badge-process {
    background: #fef9c3;
    color: #854d0e;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}

.badge-pending {
    background: #fee2e2;
    color: #991b1b;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}

/* Tooltip */
.custom-tooltip {
    position: relative;
    cursor: pointer;
}

.tooltiptext {
    visibility: hidden;
    position: absolute;
    background: #333;
    color: #fff;
    padding: 6px 10px;
    border-radius: 5px;
    font-size: 11px;
    bottom: 130%;
    left: 50%;
    transform: translateX(-50%);
    opacity: 0;
    transition: 0.3s;
    white-space: nowrap;
    z-index: 1000;
}

.custom-tooltip:hover .tooltiptext {
    visibility: visible;
    opacity: 1;
}

/* Image Preview */
.doc-preview {
    width: 80px;
    height: 80px;
    object-fit: cover;
    border-radius: 8px;
    border: 2px solid #e5e7eb;
    transition: transform 0.2s;
}

.doc-preview:hover {
    transform: scale(1.05);
    border-color: #3b82f6;
}

/* Delete Button */
.btn-delete {
    color: #ef4444;
    border: none;
    background: none;
    cursor: pointer;
    padding: 5px 10px;
    border-radius: 5px;
    transition: background 0.2s;
}

.btn-delete:hover {
    background: #fee2e2;
}
</style>

<!-- Lightbox CSS -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/css/lightbox.min.css">

<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/js/lightbox.min.js"></script>

<script>
// Initialize Lightbox
lightbox.option({
    'resizeDuration': 200,
    'wrapAround': true,
    'albumLabel': "Image %1 of %2"
});

// Filter Timeline
function filterTimeline(status) {
    const items = document.querySelectorAll('.timeline-item');
    const buttons = document.querySelectorAll('.btn-group .btn');
    
    // Update button states
    buttons.forEach(btn => btn.classList.remove('active'));
    event.target.classList.add('active');
    
    // Filter items
    items.forEach(item => {
        if(status === 'all' || item.dataset.status === status) {
            item.style.display = 'block';
        } else {
            item.style.display = 'none';
        }
    });
}

// View Details Modal
function viewDetails(recordId) {
    alert('View full details for record #' + recordId + '\n(Detailed modal coming soon)');
}

// Delete Record
function deleteRecord(recordId) {
    if(!confirm('Are you sure you want to delete this service record? This action cannot be undone.')) return;
    
    const formData = new FormData();
    formData.append('action', 'delete_record');
    formData.append('record_id', recordId);
    
    fetch('admin/customer-history-module.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            alert(data.message);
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

// Delete Customer
function confirmDeleteCustomer() {
    if(!confirm('WARNING: This will delete the customer and ALL their service records. Are you sure?')) return;
    
    alert('Customer deletion feature coming soon with full data backup option');
}

// Export History
function exportCustomerHistory() {
    let csv = 'Date,Service,Amount,Payment Status,Application Status\n';
    
    const rows = document.querySelectorAll('.timeline-item');
    rows.forEach(row => {
        const date = row.querySelector('.text-muted')?.textContent.trim() || '';
        const service = row.querySelector('h6')?.textContent.trim() || '';
        const amount = row.querySelector('.payment-val')?.textContent.trim() || '';
        const appStatus = row.querySelector('.badge-completed, .badge-process, .badge-pending')?.textContent.trim() || '';
        
        csv += `"${date}","${service}","${amount}","${appStatus}"\n`;
    });
    
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `customer_history_<?php echo $customerId; ?>_${new Date().toISOString().split('T')[0]}.csv`;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    window.URL.revokeObjectURL(url);
    
    alert('Customer history exported successfully!');
}

// Recalculate total (for dynamic updates)
function calculateTotal() {
    let total = 0;
    document.querySelectorAll('.payment-val').forEach(el => {
        total += parseInt(el.dataset.amount) || 0;
    });
    document.getElementById('totalAmountDisplay').innerText = total.toLocaleString('en-IN');
}

// Send WhatsApp Reminder
function sendReminder(phone, name, service) {
    // Remove country code if present and add 91
    phone = phone.replace(/[^0-9]/g, '');
    if(phone.startsWith('0')) phone = phone.substring(1);
    if(!phone.startsWith('91')) phone = '91' + phone;
    
    const msg = `Hello ${name},\n\nSans Digital Works se reminder:\n\nAapka ${service} ka payment pending hai.\nKripya jald complete karein 🙏\n\nThank you!`;
    
    window.open(`https://wa.me/${phone}?text=${encodeURIComponent(msg)}`, '_blank');
}

// Run on load
window.onload = calculateTotal;
</script>
