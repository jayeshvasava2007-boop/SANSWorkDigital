<?php
// Manage Staff Module - Included in admin/index.php
// This module provides staff management functionality

// Fetch staff data from database
try {
    $stmt = $db->query("
        SELECT id, username, full_name, role, is_active, created_at, last_login
        FROM admins
        ORDER BY created_at DESC
    ");
    $staffList = $stmt->fetchAll();
} catch(PDOException $e) {
    $staffList = [];
}
?>

<!-- Company Info Banner -->
<div class="bg-gradient-to-r from-blue-600 to-purple-600 p-4 rounded-lg text-white mb-4" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
    <div class="row align-items-center">
        <div class="col-md-8">
            <h5 class="mb-1"><i class="fas fa-building me-2"></i>SANS DIGITAL WORKS</h5>
            <p class="mb-0 small">Team Management | CEO: Manmohan Pandey | Founded: 14 Feb 2022</p>
        </div>
        <div class="col-md-4 text-end">
            <span class="badge bg-light text-dark"><?php echo count($staffList); ?> Team Members</span>
        </div>
    </div>
</div>

<!-- Add New Staff Button -->
<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0"><i class="fas fa-users me-2 text-primary"></i>Staff List</h5>
    <button class="btn btn-primary" onclick="openAddStaffModal()">
        <i class="fas fa-plus me-1"></i>Add New Staff
    </button>
</div>

<!-- Staff Table -->
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0" id="staffTable">
                <thead class="table-light">
                    <tr>
                        <th>Photo</th>
                        <th>Full Name</th>
                        <th>Role</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($staffList)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                            <i class="fas fa-users fa-3x mb-2 d-block"></i>
                            No staff members found
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach($staffList as $staff): ?>
                    <tr data-staff-id="<?php echo $staff['id']; ?>" data-status="<?php echo $staff['is_active'] ? 'active' : 'inactive'; ?>">
                        <td>
                            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($staff['full_name']); ?>&background=random&size=40" 
                                 alt="<?php echo htmlspecialchars($staff['full_name']); ?>" 
                                 class="rounded-circle" width="40" height="40">
                        </td>
                        <td>
                            <strong><?php echo htmlspecialchars($staff['full_name']); ?></strong>
                            <?php if($staff['role'] == 'super_admin'): ?>
                            <br><small class="text-muted">CEO & Founder</small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if($staff['role'] == 'super_admin'): ?>
                                <span class="badge bg-purple" style="background-color: #9c27b0;">Super Admin</span>
                            <?php elseif($staff['role'] == 'admin'): ?>
                                <span class="badge bg-primary">Admin</span>
                            <?php else: ?>
                                <span class="badge bg-info">Operator</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($staff['username']); ?>@sansdigitalworks.com</td>
                        <td>-</td>
                        <td>
                            <?php if($staff['is_active']): ?>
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
                                    onclick="editStaff(<?php echo $staff['id']; ?>, '<?php echo addslashes($staff['full_name']); ?>', '<?php echo $staff['role']; ?>', <?php echo $staff['is_active'] ? 'true' : 'false'; ?>)"
                                    title="Edit">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-sm <?php echo $staff['is_active'] ? 'btn-outline-warning' : 'btn-outline-success'; ?> me-1" 
                                    onclick="toggleStaffStatus(<?php echo $staff['id']; ?>, this)"
                                    title="<?php echo $staff['is_active'] ? 'Deactivate' : 'Activate'; ?>">
                                <i class="fas fa-<?php echo $staff['is_active'] ? 'pause' : 'play'; ?>"></i>
                            </button>
                            <?php if($staff['role'] != 'super_admin'): ?>
                            <button class="btn btn-sm btn-outline-danger" 
                                    onclick="deleteStaff(<?php echo $staff['id']; ?>, '<?php echo addslashes($staff['full_name']); ?>')"
                                    title="Remove">
                                <i class="fas fa-trash"></i>
                            </button>
                            <?php endif; ?>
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
            <small class="text-muted">Showing <?php echo count($staffList); ?> of <?php echo count($staffList); ?> total members</small>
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

<!-- Add/Edit Staff Modal -->
<div class="modal fade" id="staffModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                <h5 class="modal-title" id="staffModalTitle">
                    <i class="fas fa-user-plus me-2"></i>Add New Staff
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="staffForm" onsubmit="saveStaff(event)">
                <div class="modal-body">
                    <input type="hidden" id="staffId" name="staff_id">
                    
                    <div class="mb-3">
                        <label for="staffName" class="form-label">Full Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="staffName" name="full_name" required placeholder="Enter full name">
                    </div>
                    
                    <div class="mb-3">
                        <label for="staffUsername" class="form-label">Username <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="staffUsername" name="username" required placeholder="Username for login">
                        <small class="text-muted">This will be used for login (email: username@sansdigitalworks.com)</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="staffRole" class="form-label">Role <span class="text-danger">*</span></label>
                        <select class="form-select" id="staffRole" name="role" required>
                            <option value="">Select Role</option>
                            <option value="admin">Admin</option>
                            <option value="operator">Operator</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="staffPassword" class="form-label">Password <span class="text-danger" id="passwordRequired">*</span></label>
                        <input type="password" class="form-control" id="staffPassword" name="password" placeholder="Enter password">
                        <small class="text-muted" id="passwordHint">Leave blank to keep current password when editing</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="staffStatus" name="is_active" checked>
                            <label class="form-check-label" for="staffStatus">Active</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i>Save Staff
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
.badge.bg-purple {
    background-color: #9c27b0 !important;
}
</style>

<script>
let staffModal;

document.addEventListener('DOMContentLoaded', function() {
    staffModal = new bootstrap.Modal(document.getElementById('staffModal'));
});

function openAddStaffModal() {
    document.getElementById('staffModalTitle').innerHTML = '<i class="fas fa-user-plus me-2"></i>Add New Staff';
    document.getElementById('staffForm').reset();
    document.getElementById('staffId').value = '';
    document.getElementById('staffPassword').required = true;
    document.getElementById('passwordRequired').style.display = 'inline';
    document.getElementById('passwordHint').textContent = 'Password is required for new staff';
    staffModal.show();
}

function editStaff(id, name, role, isActive) {
    document.getElementById('staffModalTitle').innerHTML = '<i class="fas fa-user-edit me-2"></i>Edit Staff';
    document.getElementById('staffId').value = id;
    document.getElementById('staffName').value = name;
    document.getElementById('staffUsername').value = ''; // Can't change username easily
    document.getElementById('staffUsername').disabled = true;
    document.getElementById('staffRole').value = role;
    document.getElementById('staffStatus').checked = isActive;
    document.getElementById('staffPassword').required = false;
    document.getElementById('passwordRequired').style.display = 'none';
    document.getElementById('passwordHint').textContent = 'Leave blank to keep current password';
    staffModal.show();
}

function saveStaff(event) {
    event.preventDefault();
    
    const formData = new FormData(document.getElementById('staffForm'));
    const staffId = formData.get('staff_id');
    
    // Here you would make an AJAX call to save the data
    // For demo purposes, we'll just show an alert
    alert(staffId ? 'Staff updated successfully!' : 'Staff added successfully!');
    
    staffModal.hide();
    // Reload the page to show updated data
    location.reload();
}

function toggleStaffStatus(staffId, btn) {
    if(confirm('Are you sure you want to change the status of this staff member?')) {
        // Here you would make an AJAX call to update the status
        alert('Status updated successfully!');
        location.reload();
    }
}

function deleteStaff(staffId, staffName) {
    if(confirm(`Are you sure you want to remove ${staffName}? This action cannot be undone.`)) {
        // Here you would make an AJAX call to delete the staff
        alert('Staff removed successfully!');
        location.reload();
    }
}
</script>
