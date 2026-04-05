<?php
// Services Module - Included in admin/index.php
// Service Management System for SANS DIGITAL WORKS

require_once '../config/database.php';
$db = Database::getInstance()->getConnection();

// Handle form submissions
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    try {
        if($_POST['action'] == 'add_service') {
            // Validate required fields
            if(empty($_POST['service_name']) || empty($_POST['charges'])) {
                echo json_encode(['success' => false, 'message' => 'Service name and charges are required']);
                exit;
            }
            
            $stmt = $db->prepare("
                INSERT INTO servicesand 
                (service_name, description, fees, registration_fees, status, created_at)
                VALUES 
                (:service_name, :description, :fees, 50.00, 'active', NOW())
            ");
            
            $stmt->execute([
                ':service_name' => $_POST['service_name'],
                ':description' => $_POST['description'] ?? '',
                ':fees' => floatval($_POST['charges'])
            ]);
            
            echo json_encode(['success' => true, 'message' => 'Service added successfully!']);
            exit;
            
        } elseif($_POST['action'] == 'update_service') {
            if(empty($_POST['service_id'])) {
                echo json_encode(['success' => false, 'message' => 'Service ID required']);
                exit;
            }
            
            $stmt = $db->prepare("
                UPDATE servicesand 
                SET service_name = :service_name,
                    description = :description,
                    fees = :fees,
                    status = :status
                WHERE id = :id
            ");
            
            $stmt->execute([
                ':service_name' => $_POST['service_name'],
                ':description' => $_POST['description'] ?? '',
                ':fees' => floatval($_POST['charges']),
                ':status' => $_POST['status'] ?? 'active',
                ':id' => $_POST['service_id']
            ]);
            
            echo json_encode(['success' => true, 'message' => 'Service updated successfully!']);
            exit;
            
        } elseif($_POST['action'] == 'delete_service') {
            if(empty($_POST['service_id'])) {
                echo json_encode(['success' => false, 'message' => 'Service ID required']);
                exit;
            }
            
            // Check if service has any active requests
            $stmt = $db->prepare("SELECT COUNT(*) as count FROM service_requests WHERE service_id = ?");
            $stmt->execute([$_POST['service_id']]);
            $count = $stmt->fetch()['count'];
            
            if($count > 0) {
                echo json_encode(['success' => false, 'message' => "Cannot delete service with $count active requests. Set status to inactive instead."]);
                exit;
            }
            
            $stmt = $db->prepare("DELETE FROM servicesand WHERE id = ?");
            $stmt->execute([$_POST['service_id']]);
            
            echo json_encode(['success' => true, 'message' => 'Service deleted successfully!']);
            exit;
            
        } elseif($_POST['action'] == 'toggle_status') {
            if(empty($_POST['service_id'])) {
                echo json_encode(['success' => false, 'message' => 'Service ID required']);
                exit;
            }
            
            $stmt = $db->prepare("UPDATE servicesand SET status = IF(status = 'active', 'inactive', 'active') WHERE id = ?");
            $stmt->execute([$_POST['service_id']]);
            
            echo json_encode(['success' => true, 'message' => 'Status updated successfully!']);
            exit;
        }
        
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        exit;
    }
}

// Fetch all services
try {
    $stmt = $db->query("
        SELECT 
            id,
            service_name,
            description,
            fees,
            registration_fees,
            status,
            created_at,
            (SELECT COUNT(*) FROM service_requests sr WHERE sr.service_id = servicesand.id) as total_requests
        FROM servicesand
        ORDER BY created_at DESC
    ");
    $services = $stmt->fetchAll();
} catch(PDOException $e) {
    $services = [];
}

// Calculate statistics
$totalServices = count($services);
$activeServices = count(array_filter($services, fn($s) => $s['status'] == 'active'));
$inactiveServices = $totalServices - $activeServices;
$totalRevenue = array_sum(array_column($services, 'fees'));
?>

<!-- Company Info Banner -->
<div class="bg-gradient-to-r from-blue-600 to-purple-600 p-4 rounded-lg text-white mb-4" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
    <div class="row align-items-center">
        <div class="col-md-8">
            <h5 class="mb-1"><i class="fas fa-concierge-bell me-2"></i>Service Management</h5>
            <p class="mb-0 small">Manage all services offered by SANS DIGITAL WORKS</p>
        </div>
        <div class="col-md-4 text-end">
            <span class="badge bg-light text-dark me-2"><?php echo $totalServices; ?> Total Services</span>
            <span class="badge bg-success"><?php echo $activeServices; ?> Active</span>
        </div>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card text-center p-3 bg-primary text-white">
            <i class="fas fa-list fa-2x mb-2"></i>
            <h6>Total Services</h6>
            <h3><?php echo $totalServices; ?></h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center p-3 bg-success text-white">
            <i class="fas fa-check-circle fa-2x mb-2"></i>
            <h6>Active Services</h6>
            <h3><?php echo $activeServices; ?></h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center p-3 bg-secondary text-white">
            <i class="fas fa-pause-circle fa-2x mb-2"></i>
            <h6>Inactive Services</h6>
            <h3><?php echo $inactiveServices; ?></h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center p-3 bg-info text-white">
            <i class="fas fa-rupee-sign fa-2x mb-2"></i>
            <h6>Avg. Charges</h6>
            <h3>₹<?php echo $totalServices > 0 ? number_format($totalRevenue / $totalServices, 0) : 0; ?></h3>
        </div>
    </div>
</div>

<!-- Add Service Button -->
<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0"><i class="fas fa-cogs me-2 text-primary"></i>Services List</h5>
    <button class="btn btn-primary" onclick="openAddServiceModal()">
        <i class="fas fa-plus me-1"></i>Add New Service
    </button>
</div>

<!-- Services Table -->
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0" id="servicesTable">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Service Name</th>
                        <th>Description</th>
                        <th>Charges</th>
                        <th>Reg. Fees</th>
                        <th>Total Requests</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($services)): ?>
                    <tr>
                        <td colspan="8" class="text-center py-4 text-muted">
                            <i class="fas fa-concierge-bell fa-3x mb-2 d-block"></i>
                            No services found. Add your first service!
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach($services as $service): ?>
                    <tr data-service-id="<?php echo $service['id']; ?>">
                        <td><strong>#<?php echo $service['id']; ?></strong></td>
                        <td>
                            <strong><?php echo htmlspecialchars($service['service_name']); ?></strong>
                        </td>
                        <td>
                            <small class="text-muted">
                                <?php echo htmlspecialchars(substr($service['description'], 0, 60)); ?>
                                <?php if(strlen($service['description']) > 60): ?>...<?php endif; ?>
                            </small>
                        </td>
                        <td>
                            <strong class="text-success">₹<?php echo number_format($service['fees'], 0); ?></strong>
                        </td>
                        <td>
                            <span class="badge bg-info">₹<?php echo number_format($service['registration_fees'], 0); ?></span>
                        </td>
                        <td>
                            <span class="badge bg-primary"><?php echo $service['total_requests']; ?></span>
                        </td>
                        <td>
                            <?php if($service['status'] == 'active'): ?>
                                <span class="status-badge status-active">
                                    <i class="fas fa-check-circle me-1"></i>Active
                                </span>
                            <?php else: ?>
                                <span class="status-badge status-inactive">
                                    <i class="fas fa-times-circle me-1"></i>Inactive
                                </span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-outline-primary me-1" 
                                    onclick="editService(<?php echo $service['id']; ?>, '<?php echo addslashes($service['service_name']); ?>', '<?php echo addslashes($service['description']); ?>', <?php echo $service['fees']; ?>, '<?php echo $service['status']; ?>')"
                                    title="Edit">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-sm <?php echo $service['status'] == 'active' ? 'btn-outline-warning' : 'btn-outline-success'; ?> me-1" 
                                    onclick="toggleServiceStatus(<?php echo $service['id']; ?>)"
                                    title="<?php echo $service['status'] == 'active' ? 'Deactivate' : 'Activate'; ?>">
                                <i class="fas fa-<?php echo $service['status'] == 'active' ? 'pause' : 'play'; ?>"></i>
                            </button>
                            <button class="btn btn-sm btn-outline-danger" 
                                    onclick="deleteService(<?php echo $service['id']; ?>, '<?php echo addslashes($service['service_name']); ?>')"
                                    title="Delete">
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
            <small class="text-muted">Showing <?php echo count($services); ?> of <?php echo count($services); ?> total services</small>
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

<!-- Add/Edit Service Modal -->
<div class="modal fade" id="serviceModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                <h5 class="modal-title" id="serviceModalTitle">
                    <i class="fas fa-plus-circle me-2"></i>Add New Service
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="serviceForm" onsubmit="saveService(event)">
                <div class="modal-body">
                    <input type="hidden" id="serviceId" name="service_id">
                    <input type="hidden" id="formAction" name="action" value="add_service">
                    
                    <div class="mb-3">
                        <label for="serviceName" class="form-label">Service Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="serviceName" name="service_name" required placeholder="e.g., PAN Card">
                    </div>
                    
                    <div class="mb-3">
                        <label for="serviceDescription" class="form-label">Description</label>
                        <textarea class="form-control" id="serviceDescription" name="description" rows="3" placeholder="Service description..."></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="serviceCharges" class="form-label">Charges (₹) <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="serviceCharges" name="charges" required min="0" step="0.01" placeholder="0.00">
                        <small class="text-muted">Service fee charged to customer</small>
                    </div>
                    
                    <div class="mb-3" id="statusField" style="display:none;">
                        <label class="form-label">Status</label>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="serviceStatus" name="status" checked>
                            <label class="form-check-label" for="serviceStatus">Active</label>
                        </div>
                    </div>
                    
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Note:</strong> Registration fee is fixed at ₹50 for all services.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i>Save Service
                    </button>
                </div>
            </form>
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
.status-active {
    background-color: #d4edda;
    color: #155724;
}
.status-inactive {
    background-color: #f8d7da;
    color: #721c24;
}
</style>

<script>
let serviceModal;

document.addEventListener('DOMContentLoaded', function() {
    serviceModal = new bootstrap.Modal(document.getElementById('serviceModal'));
});

function openAddServiceModal() {
    document.getElementById('serviceModalTitle').innerHTML = '<i class="fas fa-plus-circle me-2"></i>Add New Service';
    document.getElementById('serviceForm').reset();
    document.getElementById('serviceId').value = '';
    document.getElementById('formAction').value = 'add_service';
    document.getElementById('statusField').style.display = 'none';
    serviceModal.show();
}

function editService(id, name, description, charges, status) {
    document.getElementById('serviceModalTitle').innerHTML = '<i class="fas fa-edit me-2"></i>Edit Service';
    document.getElementById('serviceId').value = id;
    document.getElementById('formAction').value = 'update_service';
    document.getElementById('serviceName').value = name;
    document.getElementById('serviceDescription').value = description;
    document.getElementById('serviceCharges').value = charges;
    document.getElementById('serviceStatus').checked = status === 'active';
    document.getElementById('statusField').style.display = 'block';
    serviceModal.show();
}

function saveService(event) {
    event.preventDefault();
    
    const formData = new FormData(document.getElementById('serviceForm'));
    
    fetch('admin/services-module.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            alert(data.message);
            serviceModal.hide();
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

function toggleServiceStatus(serviceId) {
    if(confirm('Are you sure you want to change the status of this service?')) {
        const formData = new FormData();
        formData.append('action', 'toggle_status');
        formData.append('service_id', serviceId);
        
        fetch('admin/services-module.php', {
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
}

function deleteService(serviceId, serviceName) {
    if(confirm(`Are you sure you want to delete "${serviceName}"? This action cannot be undone.`)) {
        const formData = new FormData();
        formData.append('action', 'delete_service');
        formData.append('service_id', serviceId);
        
        fetch('admin/services-module.php', {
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
}
</script>
