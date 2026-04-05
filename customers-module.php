<?php
// Customers Module - Included in admin/index.php
// Customer Information Entry and Management System

require_once '../config/database.php';
$db = Database::getInstance()->getConnection();

// Handle form submission
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    try {
        if($_POST['action'] == 'add_customer') {
            // Validate required fields
            $required = ['full_name', 'mobile', 'email', 'address', 'service_id', 'amount'];
            foreach($required as $field) {
                if(empty($_POST[$field])) {
                    echo json_encode(['success' => false, 'message' => 'Please fill all required fields']);
                    exit;
                }
            }
            
            // Handle file uploads
            $uploadDir = '../uploads/aadhar/';
            if(!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            $aadharFront = '';
            $aadharBack = '';
            
            if(isset($_FILES['aadhar_front']) && $_FILES['aadhar_front']['error'] == 0) {
                $ext = pathinfo($_FILES['aadhar_front']['name'], PATHINFO_EXTENSION);
                $aadharFront = 'front_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
                move_uploaded_file($_FILES['aadhar_front']['tmp_name'], $uploadDir . $aadharFront);
            }
            
            if(isset($_FILES['aadhar_back']) && $_FILES['aadhar_back']['error'] == 0) {
                $ext = pathinfo($_FILES['aadhar_back']['name'], PATHINFO_EXTENSION);
                $aadharBack = 'back_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
                move_uploaded_file($_FILES['aadhar_back']['tmp_name'], $uploadDir . $aadharBack);
            }
            
            // Insert customer into users table
            $stmt = $db->prepare("
                INSERT INTO users (name, email, phone, address, aadhar_number, pan_number, created_at)
                VALUES (:name, :email, :phone, :address, :aadhar, :pan, NOW())
            ");
            
            $stmt->execute([
                ':name' => $_POST['full_name'],
                ':email' => $_POST['email'],
                ':phone' => $_POST['mobile'],
                ':address' => $_POST['address'],
                ':aadhar' => $_POST['aadhar_number'] ?? '',
                ':pan' => $_POST['pan_number'] ?? ''
            ]);
            
            $userId = $db->lastInsertId();
            
            // Insert service request with approval status
            $stmt = $db->prepare("
                INSERT INTO service_requests 
                (user_id, service_id, payment_status, application_status, amount, aadhar_image_path, personal_data, documents_json, approval_status, created_at)
                VALUES 
                (:user_id, :service_id, :payment_status, :work_status, :amount, :aadhar_path, :personal_data, :documents_json, 'pending', NOW())
            ");
            
            $documentsJson = json_encode([
                'aadhar_front' => $aadharFront,
                'aadhar_back' => $aadharBack
            ]);
            
            $stmt->execute([
                ':user_id' => $userId,
                ':service_id' => $_POST['service_id'],
                ':payment_status' => $_POST['payment_status'] ?? 'pending',
                ':work_status' => $_POST['work_status'] ?? 'Pending',
                ':amount' => $_POST['amount'],
                ':aadhar_path' => $aadharFront,
                ':personal_data' => $personalData,
                ':documents_json' => $documentsJson
            ]);
            
            echo json_encode(['success' => true, 'message' => 'Customer added successfully!']);
            exit;
            
        } elseif($_POST['action'] == 'update_customer') {
            // Update existing customer
            $stmt = $db->prepare("
                UPDATE users 
                SET name = :name, email = :email, phone = :phone, address = :address, 
                    aadhar_number = :aadhar, pan_number = :pan
                WHERE id = :id
            ");
            
            $stmt->execute([
                ':name' => $_POST['full_name'],
                ':email' => $_POST['email'],
                ':phone' => $_POST['mobile'],
                ':address' => $_POST['address'],
                ':aadhar' => $_POST['aadhar_number'] ?? '',
                ':pan' => $_POST['pan_number'] ?? '',
                ':id' => $_POST['customer_id']
            ]);
            
            echo json_encode(['success' => true, 'message' => 'Customer updated successfully!']);
            exit;
        }
        
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        exit;
    }
}

// Fetch customers list
try {
    $stmt = $db->query("
        SELECT 
            u.id,
            u.name,
            u.email,
            u.phone,
            u.address,
            u.aadhar_number,
            u.pan_number,
            u.created_at,
            s.service_name,
            sr.payment_status,
            sr.application_status as work_status,
            sr.amount
        FROM users u
        LEFT JOIN service_requests sr ON u.id = sr.user_id
        LEFT JOIN servicesand s ON sr.service_id = s.id
        ORDER BY u.created_at DESC
    ");
    $customers = $stmt->fetchAll();
} catch(PDOException $e) {
    $customers = [];
}

// Fetch services for dropdown
try {
    $stmt = $db->query("SELECT id, service_name, fees FROM servicesand WHERE status = 'active' ORDER BY service_name");
    $services = $stmt->fetchAll();
} catch(PDOException $e) {
    $services = [];
}
?>

<!-- Company Info Banner -->
<div class="bg-gradient-to-r from-blue-600 to-purple-600 p-4 rounded-lg text-white mb-4" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
    <div class="row align-items-center">
        <div class="col-md-8">
            <h5 class="mb-1"><i class="fas fa-users me-2"></i>Customer Management</h5>
            <p class="mb-0 small">Manage customer information, documents, and service requests</p>
        </div>
        <div class="col-md-4 text-end">
            <span class="badge bg-light text-dark"><?php echo count($customers); ?> Total Customers</span>
        </div>
    </div>
</div>

<!-- Add Customer Button -->
<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0"><i class="fas fa-user-plus me-2 text-primary"></i>Admin Customer Information Entry Form</h5>
    <button class="btn btn-primary" onclick="openAddCustomerModal()">
        <i class="fas fa-plus me-1"></i>Add New Customer
    </button>
</div>

<!-- Customer List Table -->
<div class="card mb-4">
    <div class="card-header bg-light">
        <h6 class="mb-0"><i class="fas fa-list me-2"></i>Customer List</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0" id="customerTable">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Full Name</th>
                        <th>Mobile</th>
                        <th>Email</th>
                        <th>Service</th>
                        <th>Amount</th>
                        <th>Payment Status</th>
                        <th>Work Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($customers)): ?>
                    <tr>
                        <td colspan="9" class="text-center py-4 text-muted">
                            <i class="fas fa-users fa-3x mb-2 d-block"></i>
                            No customers found. Add your first customer!
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach($customers as $customer): ?>
                    <tr data-customer-id="<?php echo $customer['id']; ?>">
                        <td><strong>#<?php echo $customer['id']; ?></strong></td>
                        <td>
                            <strong><?php echo htmlspecialchars($customer['name']); ?></strong>
                            <?php if($customer['pan_number']): ?>
                            <br><small class="text-muted">PAN: <?php echo htmlspecialchars($customer['pan_number']); ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($customer['phone']); ?></td>
                        <td><?php echo htmlspecialchars($customer['email']); ?></td>
                        <td>
                            <?php if($customer['service_name']): ?>
                                <span class="badge bg-info"><?php echo htmlspecialchars($customer['service_name']); ?></span>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td><strong>₹<?php echo number_format($customer['amount'] ?? 0, 0); ?></strong></td>
                        <td>
                            <?php if($customer['payment_status'] == 'success'): ?>
                                <span class="status-badge status-paid">
                                    <i class="fas fa-check-circle me-1"></i>Paid
                                </span>
                            <?php elseif($customer['payment_status'] == 'pending'): ?>
                                <span class="status-badge status-pending">
                                    <i class="fas fa-clock me-1"></i>Pending
                                </span>
                            <?php else: ?>
                                <span class="status-badge status-failed">
                                    <i class="fas fa-times-circle me-1"></i><?php echo ucfirst($customer['payment_status'] ?? 'N/A'); ?>
                                </span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if($customer['work_status'] == 'Completed'): ?>
                                <span class="badge bg-success"><?php echo $customer['work_status']; ?></span>
                            <?php elseif($customer['work_status'] == 'Processing'): ?>
                                <span class="badge bg-warning text-dark"><?php echo $customer['work_status']; ?></span>
                            <?php else: ?>
                                <span class="badge bg-secondary"><?php echo $customer['work_status'] ?? 'Pending'; ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-outline-primary me-1" 
                                    onclick="viewCustomer(<?php echo $customer['id']; ?>)"
                                    title="View Details">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button class="btn btn-sm btn-outline-info me-1" 
                                    onclick="editCustomer(<?php echo $customer['id']; ?>)"
                                    title="Edit">
                                <i class="fas fa-edit"></i>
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
            <small class="text-muted">Showing <?php echo count($customers); ?> of <?php echo count($customers); ?> total customers</small>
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
</div>

<!-- Add/Edit Customer Modal -->
<div class="modal fade" id="customerModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                <h5 class="modal-title" id="customerModalTitle">
                    <i class="fas fa-user-plus me-2"></i>Add New Customer
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="customerForm" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" id="customerId" name="customer_id">
                    <input type="hidden" id="formAction" name="action" value="add_customer">
                    
                    <!-- Customer Details Section -->
                    <h6 class="mb-3 text-primary"><i class="fas fa-user me-2"></i>Customer Details</h6>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="fullName" class="form-label">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="fullName" name="full_name" required placeholder="Enter full name">
                        </div>
                        <div class="col-md-6">
                            <label for="mobile" class="form-label">Mobile Number <span class="text-danger">*</span></label>
                            <input type="tel" class="form-control" id="mobile" name="mobile" required pattern="[0-9]{10}" placeholder="10-digit mobile number">
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="email" name="email" required placeholder="email@example.com">
                        </div>
                        <div class="col-md-6">
                            <label for="address" class="form-label">Address <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="address" name="address" rows="2" required placeholder="Full address"></textarea>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="aadharNumber" class="form-label">Aadhar Number</label>
                            <input type="text" class="form-control" id="aadharNumber" name="aadhar_number" pattern="[0-9]{12}" placeholder="12-digit Aadhar number">
                        </div>
                        <div class="col-md-6">
                            <label for="panNumber" class="form-label">PAN Number</label>
                            <input type="text" class="form-control" id="panNumber" name="pan_number" pattern="[A-Z]{5}[0-9]{4}[A-Z]{1}" placeholder="ABCDE1234F">
                        </div>
                    </div>
                    
                    <hr class="my-4">
                    
                    <!-- Document Upload Section -->
                    <h6 class="mb-3 text-primary"><i class="fas fa-upload me-2"></i>Document Upload</h6>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="aadharFront" class="form-label">Aadhar Front Upload</label>
                            <input type="file" class="form-control" id="aadharFront" name="aadhar_front" accept="image/*,.pdf">
                            <small class="text-muted">Upload front side of Aadhar card</small>
                            <div id="aadharFrontPreview" class="mt-2"></div>
                        </div>
                        <div class="col-md-6">
                            <label for="aadharBack" class="form-label">Aadhar Back Upload</label>
                            <input type="file" class="form-control" id="aadharBack" name="aadhar_back" accept="image/*,.pdf">
                            <small class="text-muted">Upload back side of Aadhar card</small>
                            <div id="aadharBackPreview" class="mt-2"></div>
                        </div>
                    </div>
                    
                    <hr class="my-4">
                    
                    <!-- Service & Payment Details Section -->
                    <h6 class="mb-3 text-primary"><i class="fas fa-concierge-bell me-2"></i>Service & Payment Details</h6>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="serviceId" class="form-label">Select Service <span class="text-danger">*</span></label>
                            <select class="form-select" id="serviceId" name="service_id" required onchange="updateAmount()">
                                <option value="">Choose a service...</option>
                                <?php foreach($services as $service): ?>
                                <option value="<?php echo $service['id']; ?>" data-fees="<?php echo $service['fees']; ?>">
                                    <?php echo htmlspecialchars($service['service_name']); ?> - ₹<?php echo number_format($service['fees'], 0); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="amount" class="form-label">Amount (₹) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="amount" name="amount" required min="0" step="0.01" placeholder="0.00">
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="paymentStatus" class="form-label">Payment Status</label>
                            <select class="form-select" id="paymentStatus" name="payment_status">
                                <option value="pending">Pending</option>
                                <option value="success">Paid</option>
                                <option value="failed">Failed</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="workStatus" class="form-label">Work Status</label>
                            <select class="form-select" id="workStatus" name="work_status">
                                <option value="Pending">Pending</option>
                                <option value="Processing">Processing</option>
                                <option value="Completed">Completed</option>
                                <option value="Rejected">Rejected</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i>Save Customer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Customer Details Modal -->
<div class="modal fade" id="viewCustomerModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-user me-2"></i>Customer Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="customerDetailsContent">
                <!-- Content will be loaded dynamically -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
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
.form-section {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 15px;
}
</style>

<script>
let customerModal, viewCustomerModal;

document.addEventListener('DOMContentLoaded', function() {
    customerModal = new bootstrap.Modal(document.getElementById('customerModal'));
    viewCustomerModal = new bootstrap.Modal(document.getElementById('viewCustomerModal'));
});

function openAddCustomerModal() {
    document.getElementById('customerModalTitle').innerHTML = '<i class="fas fa-user-plus me-2"></i>Add New Customer';
    document.getElementById('customerForm').reset();
    document.getElementById('customerId').value = '';
    document.getElementById('formAction').value = 'add_customer';
    document.getElementById('aadharFront').required = true;
    document.getElementById('aadharBack').required = true;
    customerModal.show();
}

function editCustomer(customerId) {
    // Fetch customer data and populate form
    fetch(`api/get-customer.php?id=${customerId}`)
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                document.getElementById('customerModalTitle').innerHTML = '<i class="fas fa-user-edit me-2"></i>Edit Customer';
                document.getElementById('customerId').value = data.customer.id;
                document.getElementById('formAction').value = 'update_customer';
                document.getElementById('fullName').value = data.customer.name;
                document.getElementById('mobile').value = data.customer.phone;
                document.getElementById('email').value = data.customer.email;
                document.getElementById('address').value = data.customer.address || '';
                document.getElementById('aadharNumber').value = data.customer.aadhar_number || '';
                document.getElementById('panNumber').value = data.customer.pan_number || '';
                document.getElementById('serviceId').value = data.customer.service_id || '';
                document.getElementById('amount').value = data.customer.amount || '';
                document.getElementById('paymentStatus').value = data.customer.payment_status || 'pending';
                document.getElementById('workStatus').value = data.customer.work_status || 'Pending';
                document.getElementById('aadharFront').required = false;
                document.getElementById('aadharBack').required = false;
                customerModal.show();
            }
        })
        .catch(error => {
            alert('Error loading customer data');
            console.error(error);
        });
}

function viewCustomer(customerId) {
    fetch(`api/get-customer.php?id=${customerId}`)
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                const customer = data.customer;
                let html = `
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-primary">Personal Information</h6>
                            <p><strong>Name:</strong> ${customer.name}</p>
                            <p><strong>Mobile:</strong> ${customer.phone}</p>
                            <p><strong>Email:</strong> ${customer.email}</p>
                            <p><strong>Address:</strong> ${customer.address || 'N/A'}</p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-primary">Identification</h6>
                            <p><strong>Aadhar:</strong> ${customer.aadhar_number || 'N/A'}</p>
                            <p><strong>PAN:</strong> ${customer.pan_number || 'N/A'}</p>
                        </div>
                    </div>
                    <hr>
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-primary">Service Details</h6>
                            <p><strong>Service:</strong> ${customer.service_name || 'N/A'}</p>
                            <p><strong>Amount:</strong> ₹${parseFloat(customer.amount || 0).toFixed(2)}</p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-primary">Status</h6>
                            <p><strong>Payment:</strong> <span class="badge bg-${customer.payment_status == 'success' ? 'success' : 'warning'}">${customer.payment_status}</span></p>
                            <p><strong>Work:</strong> <span class="badge bg-info">${customer.work_status || 'Pending'}</span></p>
                        </div>
                    </div>
                `;
                document.getElementById('customerDetailsContent').innerHTML = html;
                viewCustomerModal.show();
            }
        })
        .catch(error => {
            alert('Error loading customer details');
            console.error(error);
        });
}

function updateAmount() {
    const serviceSelect = document.getElementById('serviceId');
    const selectedOption = serviceSelect.options[serviceSelect.selectedIndex];
    const fees = selectedOption.getAttribute('data-fees');
    if(fees) {
        document.getElementById('amount').value = fees;
    }
}

// Form submission
document.getElementById('customerForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    
    fetch('admin/customers-module.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            alert(data.message);
            customerModal.hide();
            location.reload();
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        alert('An error occurred. Please try again.');
        console.error(error);
    });
});
</script>
