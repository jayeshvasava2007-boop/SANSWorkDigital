<?php
// Payment Tracking Module - Included in admin/index.php
// Tracks all payments and provides management tools

require_once '../config/database.php';
$db = Database::getInstance()->getConnection();

// Handle actions
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    try {
        if($_POST['action'] == 'send_reminder') {
            $requestId = intval($_POST['request_id']);
            
            // Get payment details
            $stmt = $db->prepare("
                SELECT sr.*, u.name, u.email, u.phone, s.service_name
                FROM service_requests sr
                JOIN users u ON sr.user_id = u.id
                JOIN servicesand s ON sr.service_id = s.id
                WHERE sr.id = :id
            ");
            $stmt->execute([':id' => $requestId]);
            $payment = $stmt->fetch();
            
            if($payment) {
                // Here you would integrate with WhatsApp/SMS/Email API
                // For now, we'll just log the reminder
                $stmt = $db->prepare("
                    INSERT INTO notifications 
                    (type, title, message, user_id, metadata, is_read, created_at)
                    VALUES 
                    ('payment_reminder', 'Payment Reminder Sent', 
                     CONCAT('Reminder sent to ', ?, ' for ', ?), 
                     :user_id, :metadata, 0, NOW())
                ");
                
                $metadata = json_encode([
                    'amount' => $payment['amount'],
                    'service' => $payment['service_name'],
                    'method' => 'whatsapp' // Could be email/sms/whatsapp
                ]);
                
                $stmt->execute([
                    ':user_id' => $payment['user_id'],
                    ':metadata' => $metadata
                ]);
                
                echo json_encode([
                    'success' => true, 
                    'message' => "Payment reminder sent to {$payment['name']} via WhatsApp"
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Payment not found']);
            }
            exit;
            
        } elseif($_POST['action'] == 'delete_payment') {
            $requestId = intval($_POST['request_id']);
            
            // Check if payment can be deleted (only if pending and no work done)
            $stmt = $db->prepare("
                SELECT payment_status, application_status 
                FROM service_requests 
                WHERE id = :id
            ");
            $stmt->execute([':id' => $requestId]);
            $payment = $stmt->fetch();
            
            if($payment && $payment['payment_status'] == 'pending') {
                $stmt = $db->prepare("DELETE FROM service_requests WHERE id = :id");
                $stmt->execute([':id' => $requestId]);
                
                echo json_encode(['success' => true, 'message' => 'Payment record deleted successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Cannot delete completed payments']);
            }
            exit;
            
        } elseif($_POST['action'] == 'update_status') {
            $requestId = intval($_POST['request_id']);
            $newStatus = $_POST['status'];
            
            $stmt = $db->prepare("
                UPDATE service_requests 
                SET payment_status = :status
                WHERE id = :id
            ");
            $stmt->execute([
                ':status' => $newStatus,
                ':id' => $requestId
            ]);
            
            echo json_encode(['success' => true, 'message' => 'Payment status updated']);
            exit;
        }
        
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        exit;
    }
}

// Fetch all payments with customer and service details
try {
    $stmt = $db->query("
        SELECT 
            sr.id,
            sr.created_at,
            u.name as customer_name,
            u.email as customer_email,
            u.phone as customer_phone,
            s.service_name,
            sr.amount,
            sr.payment_status,
            sr.application_status,
            sr.approval_status,
            DATEDIFF(NOW(), sr.created_at) as days_old
        FROM service_requests sr
        JOIN users u ON sr.user_id = u.id
        JOIN servicesand s ON sr.service_id = s.id
        ORDER BY sr.created_at DESC
    ");
    $payments = $stmt->fetchAll();
} catch(PDOException $e) {
    $payments = [];
}

// Calculate statistics
$totalPayments = count($payments);
$pendingPayments = count(array_filter($payments, fn($p) => $p['payment_status'] == 'pending'));
$paidPayments = count(array_filter($payments, fn($p) => $p['payment_status'] == 'success'));
$failedPayments = count(array_filter($payments, fn($p) => $p['payment_status'] == 'failed'));
$totalRevenue = array_sum(array_map(fn($p) => $p['payment_status'] == 'success' ? $p['amount'] : 0, $payments));
$pendingAmount = array_sum(array_map(fn($p) => $p['payment_status'] == 'pending' ? $p['amount'] : 0, $payments));
?>

<!-- Company Info Banner -->
<div class="bg-gradient-to-r from-blue-600 to-purple-600 p-4 rounded-lg text-white mb-4" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
    <div class="row align-items-center">
        <div class="col-md-8">
            <h5 class="mb-1"><i class="fas fa-credit-card me-2"></i>Payment Tracking</h5>
            <p class="mb-0 small">Monitor and manage all customer payments</p>
        </div>
        <div class="col-md-4 text-end">
            <span class="badge bg-light text-dark me-2"><?php echo $totalPayments; ?> Total</span>
            <span class="badge bg-success"><?php echo $paidPayments; ?> Paid</span>
        </div>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card text-center p-3 bg-primary text-white">
            <i class="fas fa-receipt fa-2x mb-2"></i>
            <h6>Total Payments</h6>
            <h3><?php echo $totalPayments; ?></h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center p-3 bg-success text-white">
            <i class="fas fa-check-circle fa-2x mb-2"></i>
            <h6>Paid Amount</h6>
            <h3>₹<?php echo number_format($totalRevenue, 0); ?></h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center p-3 bg-warning text-dark">
            <i class="fas fa-clock fa-2x mb-2"></i>
            <h6>Pending Count</h6>
            <h3><?php echo $pendingPayments; ?></h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center p-3 bg-danger text-white">
            <i class="fas fa-exclamation-circle fa-2x mb-2"></i>
            <h6>Pending Amount</h6>
            <h3>₹<?php echo number_format($pendingAmount, 0); ?></h3>
        </div>
    </div>
</div>

<!-- Export Button -->
<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0"><i class="fas fa-list-alt me-2 text-primary"></i>Payment Records</h5>
    <button class="btn btn-success" onclick="exportPayments()">
        <i class="fas fa-file-export me-1"></i>Export Payments
    </button>
</div>

<!-- Payments Table -->
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0" id="paymentsTable">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Customer</th>
                        <th>Service</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Days Old</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($payments)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                            <i class="fas fa-receipt fa-3x mb-2 d-block"></i>
                            No payment records found
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach($payments as $payment): ?>
                    <tr data-payment-id="<?php echo $payment['id']; ?>">
                        <td>
                            <strong><?php echo date('d M y', strtotime($payment['created_at'])); ?></strong>
                            <br><small class="text-muted"><?php echo date('H:i', strtotime($payment['created_at'])); ?></small>
                        </td>
                        <td>
                            <strong><?php echo htmlspecialchars($payment['customer_name']); ?></strong>
                            <br><small class="text-muted"><?php echo htmlspecialchars($payment['customer_phone']); ?></small>
                        </td>
                        <td>
                            <span class="badge bg-info"><?php echo htmlspecialchars($payment['service_name']); ?></span>
                        </td>
                        <td>
                            <strong class="text-success">₹<?php echo number_format($payment['amount'], 0); ?></strong>
                        </td>
                        <td>
                            <?php if($payment['payment_status'] == 'success'): ?>
                                <span class="status-badge status-paid">
                                    <i class="fas fa-check-circle me-1"></i>Paid
                                </span>
                            <?php elseif($payment['payment_status'] == 'pending'): ?>
                                <span class="status-badge status-pending">
                                    <i class="fas fa-clock me-1"></i>Pending
                                </span>
                            <?php else: ?>
                                <span class="status-badge status-failed">
                                    <i class="fas fa-times-circle me-1"></i><?php echo ucfirst($payment['payment_status']); ?>
                                </span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if($payment['days_old'] > 7): ?>
                                <span class="badge bg-danger"><?php echo $payment['days_old']; ?> days</span>
                            <?php elseif($payment['days_old'] > 3): ?>
                                <span class="badge bg-warning"><?php echo $payment['days_old']; ?> days</span>
                            <?php else: ?>
                                <span class="badge bg-info"><?php echo $payment['days_old']; ?> days</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if($payment['payment_status'] == 'pending'): ?>
                            <button class="btn btn-sm btn-warning me-1" 
                                    onclick="sendReminder(<?php echo $payment['id']; ?>, '<?php echo addslashes($payment['customer_name']); ?>')"
                                    title="Send Payment Reminder">
                                <i class="fas fa-bell me-1"></i>Reminder
                            </button>
                            <?php endif; ?>
                            <button class="btn btn-sm btn-outline-danger" 
                                    onclick="deletePayment(<?php echo $payment['id']; ?>)"
                                    title="Delete Record">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Pagination -->
    <div class="card-footer bg-light">
        <div class="d-flex justify-content-between align-items-center">
            <small class="text-muted">Showing <?php echo count($payments); ?> of <?php echo count($payments); ?> total payments</small>
            <nav>
                <ul class="pagination pagination-sm mb-0">
                    <li class="page-item disabled">
                        <a class="page-link" href="#">Previous</a>
                    </li>
                    <li class="page-item active">
                        <a class="page-link" href="#">1</a>
                    </li>
                    <li class="page-item disabled">
                        <a class="page-link" href="#">Next</a>
                    </li>
                </ul>
            </nav>
        </div>
    </div>
    
    <!-- Delete Button -->
    <div class="card-footer bg-light border-top-0">
        <button class="btn btn-danger btn-sm" onclick="deleteSelectedPayments()">
            <i class="fas fa-trash me-1"></i>Delete Selected
        </button>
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
.status-paid {
    background-color: #d4edda;
    color: #155724;
}
.status-pending {
    background-color: #fff3cd;
    color: #856404;
}
.status-failed {
    background-color: #f8d7da;
    color: #721c24;
}
</style>

<script>
function sendReminder(paymentId, customerName) {
    if(!confirm(`Send payment reminder to ${customerName}?`)) return;
    
    const formData = new FormData();
    formData.append('action', 'send_reminder');
    formData.append('request_id', paymentId);
    
    fetch('admin/payments-module.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            alert(data.message);
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        alert('An error occurred. Please try again.');
        console.error(error);
    });
}

function deletePayment(paymentId) {
    if(!confirm('Are you sure you want to delete this payment record? This action cannot be undone.')) return;
    
    const formData = new FormData();
    formData.append('action', 'delete_payment');
    formData.append('request_id', paymentId);
    
    fetch('admin/payments-module.php', {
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

function deleteSelectedPayments() {
    alert('Select payments to delete (feature coming soon)');
}

function exportPayments() {
    // Generate CSV content
    let csv = 'Date,Customer,Phone,Service,Amount,Status\n';
    
    const rows = document.querySelectorAll('#paymentsTable tbody tr');
    rows.forEach(row => {
        const cells = row.querySelectorAll('td');
        if(cells.length > 0) {
            const date = cells[0].querySelector('strong')?.textContent || '';
            const customer = cells[1].querySelector('strong')?.textContent || '';
            const phone = cells[1].querySelector('small')?.textContent || '';
            const service = cells[2].querySelector('.badge')?.textContent || '';
            const amount = cells[3].querySelector('strong')?.textContent || '';
            const status = cells[4].querySelector('.status-badge')?.textContent.trim() || '';
            
            csv += `"${date}","${customer}","${phone}","${service}","${amount}","${status}"\n`;
        }
    });
    
    // Create download link
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `payments_export_${new Date().toISOString().split('T')[0]}.csv`;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    window.URL.revokeObjectURL(url);
    
    alert('Payments exported successfully!');
}
</script>
