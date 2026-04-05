<?php
/**
 * Manage Staff - Standalone Page (Legacy)
 * Note: Use admin/index.php with manage-staff module instead
 */

// Include required files
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/auth.php';

// Setup secure session
setupSecureSession();
session_start();

// SECURITY CHECK: Require admin login
if (!isAdminLoggedIn()) {
    header('Location: login.php');
    exit();
}

$adminName = $_SESSION['admin_name'] ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Staff - SANS DIGITAL WORKS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        body {
            font-family: 'Inter', sans-serif;
        }
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        .modal.active {
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .modal-content {
            background-color: white;
            border-radius: 12px;
            max-width: 600px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
        }
        .status-active {
            background-color: #d1fae5;
            color: #065f46;
        }
        .status-inactive {
            background-color: #fee2e2;
            color: #991b1b;
        }
    </style>
</head>

<body class="bg-gray-100">

<!-- Sidebar -->
<div class="fixed left-0 top-0 h-full w-64 bg-gradient-to-b from-[#1e3a5f] to-[#2c4a7a] text-white p-5">
    <div class="mb-6">
        <h2 class="text-xl font-bold">Admin Panel</h2>
        <p class="text-xs text-gray-300 mt-1">SANS DIGITAL WORKS</p>
    </div>
    <nav>
        <a href="index.php" class="block py-3 px-4 rounded-lg hover:bg-[#3a4f6b] mb-1 transition-colors"><i class="fas fa-tachometer-alt mr-2"></i> Dashboard</a>
        <a href="manage-staff.php" class="block py-3 px-4 rounded-lg bg-[#3a4f6b] mb-1"><i class="fas fa-users mr-2"></i> Manage Staff</a>
        <a href="#" class="block py-3 px-4 rounded-lg hover:bg-[#3a4f6b] mb-1 transition-colors"><i class="fas fa-user-friends mr-2"></i> Customers</a>
        <a href="#" class="block py-3 px-4 rounded-lg hover:bg-[#3a4f6b] mb-1 transition-colors"><i class="fas fa-briefcase mr-2"></i> Services</a>
        <a href="#" class="block py-3 px-4 rounded-lg hover:bg-[#3a4f6b] mb-1 transition-colors"><i class="fas fa-wallet mr-2"></i> Payments</a>
        <a href="#" class="block py-3 px-4 rounded-lg hover:bg-[#3a4f6b] mb-1 transition-colors"><i class="fas fa-chart-line mr-2"></i> Reports / Analysis</a>
        <a href="#" class="block py-3 px-4 rounded-lg hover:bg-[#3a4f6b] mb-1 transition-colors"><i class="fas fa-history mr-2"></i> Customer History</a>
        <a href="#" class="block py-3 px-4 rounded-lg hover:bg-[#3a4f6b] mb-1 transition-colors"><i class="fas fa-cog mr-2"></i> Settings</a>
    </nav>
    <div class="absolute bottom-0 left-0 right-0 p-5 border-t border-gray-600">
        <p class="text-xs text-gray-300 mb-1">Help & Support</p>
        <p class="text-xs">📞 9327830280</p>
        <p class="text-xs">✉️ sansdigitalworks@gmail.com</p>
    </div>
</div>

<!-- Main Content -->
<div class="ml-64 p-6">

<!-- Top Bar -->
<div class="flex justify-between items-center mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-800">Manage Staff</h1>
        <p class="text-sm text-gray-600 mt-1">Team Members: 5 (2 Female, 3 Male) | Office Hours: Mon-Fri, 11 AM - 8 PM</p>
    </div>
    <div class="flex items-center space-x-4">
        <div class="relative">
            <input type="text" id="searchInput" placeholder="Search staff..." class="pl-10 pr-4 py-2 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-500" onkeyup="searchStaff()">
            <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
        </div>
        <button onclick="openAddModal()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors flex items-center shadow-md">
            <i class="fas fa-plus mr-2"></i> Add New Staff
        </button>
        <div class="flex items-center">
            <span class="mr-2 text-sm text-gray-600">Welcome, Admin</span>
            <div class="w-10 h-10 bg-gradient-to-br from-blue-500 to-purple-600 rounded-full flex items-center justify-center text-white shadow-md">
                <i class="fas fa-user"></i>
            </div>
        </div>
    </div>
</div>

<!-- Company Info Card -->
<div class="bg-gradient-to-r from-blue-600 to-purple-600 p-6 rounded-xl shadow-lg mb-6 text-white">
    <div class="flex justify-between items-start">
        <div>
            <h3 class="text-xl font-bold mb-2"><i class="fas fa-building mr-2"></i>SANS DIGITAL WORKS</h3>
            <p class="text-sm opacity-90 mb-1"><strong>CEO:</strong> Manmohan Pandey | <strong>Founded:</strong> 14 February 2022</p>
            <p class="text-sm opacity-90 mb-1"><strong>Coverage:</strong> All India | <strong>Helpline:</strong> 9327830280</p>
            <p class="text-xs opacity-75 mt-2 italic">"I will not build money, I will build customer trust."</p>
        </div>
        <div class="text-right">
            <div class="bg-white bg-opacity-20 rounded-lg p-3">
                <p class="text-xs opacity-90">Team Strength</p>
                <p class="text-2xl font-bold">5 Members</p>
                <p class="text-xs opacity-90">2 Female, 3 Male</p>
            </div>
        </div>
    </div>
</div>

<!-- Staff Table -->
<div class="bg-white p-6 rounded-xl shadow-md">
    
    <!-- Table Top Controls -->
    <div class="flex justify-between items-center mb-4">
        <div>
            <span class="text-sm text-gray-600">Showing <strong id="showingCount">5</strong> out of <strong>5</strong> total members</span>
            <div class="mt-2 space-x-2">
                <button onclick="filterStatus('all')" class="px-3 py-1 text-xs rounded-full bg-blue-100 text-blue-700 hover:bg-blue-200 transition-colors filter-btn active" data-filter="all">All</button>
                <button onclick="filterStatus('active')" class="px-3 py-1 text-xs rounded-full bg-green-100 text-green-700 hover:bg-green-200 transition-colors filter-btn" data-filter="active">Active</button>
                <button onclick="filterStatus('inactive')" class="px-3 py-1 text-xs rounded-full bg-red-100 text-red-700 hover:bg-red-200 transition-colors filter-btn" data-filter="inactive">Inactive</button>
            </div>
        </div>
        <div class="flex space-x-2">
            <select id="roleFilter" onchange="filterByRole()" class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="all">All Roles</option>
                <option value="admin">Admin</option>
                <option value="staff">Staff</option>
            </select>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200" id="staffTable">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Photo</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Full Name</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Role</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Phone</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200" id="staffTableBody">
                <tr data-status="active" data-role="admin">
                    <td class="px-6 py-4 whitespace-nowrap">
                        <img src="https://ui-avatars.com/api/?name=Manmohan+Pandey&background=0D8ABC&color=fff&size=40" alt="Profile" class="w-10 h-10 rounded-full object-cover">
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm font-medium text-gray-900">Manmohan Pandey</div>
                        <div class="text-xs text-gray-500">CEO & Founder</div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="px-2 py-1 text-xs font-semibold rounded-full bg-purple-100 text-purple-800">Admin</span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">manmohan@sansdigitalworks.com</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">9327830280</td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full status-active">
                            <i class="fas fa-check-circle mr-1"></i>Active
                        </span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                        <button onclick="editStaff('Manmohan Pandey', 'manmohan@sansdigitalworks.com', '9327830280', 'admin', 'active')" class="px-3 py-1 bg-blue-500 text-white rounded-md hover:bg-blue-600 transition-colors text-xs" title="Edit">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button onclick="toggleStatus(this)" class="px-3 py-1 bg-yellow-500 text-white rounded-md hover:bg-yellow-600 transition-colors text-xs" title="Deactivate">
                            <i class="fas fa-pause"></i>
                        </button>
                        <button onclick="deleteStaff(this)" class="px-3 py-1 bg-red-500 text-white rounded-md hover:bg-red-600 transition-colors text-xs" title="Remove">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                </tr>
                
                <tr data-status="active" data-role="staff">
                    <td class="px-6 py-4 whitespace-nowrap">
                        <img src="https://ui-avatars.com/api/?name=Priya+Sharma&background=E91E63&color=fff&size=40" alt="Profile" class="w-10 h-10 rounded-full object-cover">
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm font-medium text-gray-900">Priya Sharma</div>
                        <div class="text-xs text-gray-500">Staff Member</div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">Staff</span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">priya@sansdigitalworks.com</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">9876543211</td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full status-active">
                            <i class="fas fa-check-circle mr-1"></i>Active
                        </span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                        <button onclick="editStaff('Priya Sharma', 'priya@sansdigitalworks.com', '9876543211', 'staff', 'active')" class="px-3 py-1 bg-blue-500 text-white rounded-md hover:bg-blue-600 transition-colors text-xs" title="Edit">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button onclick="toggleStatus(this)" class="px-3 py-1 bg-yellow-500 text-white rounded-md hover:bg-yellow-600 transition-colors text-xs" title="Deactivate">
                            <i class="fas fa-pause"></i>
                        </button>
                        <button onclick="deleteStaff(this)" class="px-3 py-1 bg-red-500 text-white rounded-md hover:bg-red-600 transition-colors text-xs" title="Remove">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                </tr>
                
                <tr data-status="inactive" data-role="staff">
                    <td class="px-6 py-4 whitespace-nowrap">
                        <img src="https://ui-avatars.com/api/?name=Rajesh+Kumar&background=FF9800&color=fff&size=40" alt="Profile" class="w-10 h-10 rounded-full object-cover">
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm font-medium text-gray-900">Rajesh Kumar</div>
                        <div class="text-xs text-gray-500">Staff Member</div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">Staff</span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">rajesh@sansdigitalworks.com</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">9876543212</td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full status-inactive">
                            <i class="fas fa-times-circle mr-1"></i>Inactive
                        </span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                        <button onclick="editStaff('Rajesh Kumar', 'rajesh@sansdigitalworks.com', '9876543212', 'staff', 'inactive')" class="px-3 py-1 bg-blue-500 text-white rounded-md hover:bg-blue-600 transition-colors text-xs" title="Edit">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button onclick="toggleStatus(this)" class="px-3 py-1 bg-green-500 text-white rounded-md hover:bg-green-600 transition-colors text-xs" title="Activate">
                            <i class="fas fa-play"></i>
                        </button>
                        <button onclick="deleteStaff(this)" class="px-3 py-1 bg-red-500 text-white rounded-md hover:bg-red-600 transition-colors text-xs" title="Remove">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    
    <!-- Pagination -->
    <div class="flex justify-between items-center mt-6 pt-4 border-t border-gray-200">
        <div class="flex items-center space-x-2">
            <span class="text-sm text-gray-600">Page 1 of 1</span>
            <div class="flex space-x-1">
                <button class="px-3 py-1 border border-gray-300 rounded-md text-sm hover:bg-gray-50 disabled:opacity-50" disabled>Previous</button>
                <button class="px-3 py-1 bg-blue-600 text-white rounded-md text-sm">1</button>
                <button class="px-3 py-1 border border-gray-300 rounded-md text-sm hover:bg-gray-50 disabled:opacity-50" disabled>Next</button>
            </div>
        </div>
        <div class="text-sm text-gray-600">
            <i class="fas fa-info-circle mr-1"></i>Click actions to edit, activate/deactivate, or remove staff
        </div>
    </div>
    
</div>

</div>

<!-- Add/Edit Staff Modal -->
<div id="staffModal" class="modal">
    <div class="modal-content">
        <div class="bg-gradient-to-r from-blue-600 to-purple-600 p-4 rounded-t-xl text-white">
            <div class="flex justify-between items-center">
                <h3 class="text-lg font-bold" id="modalTitle"><i class="fas fa-user-plus mr-2"></i>Add New Staff</h3>
                <button onclick="closeModal()" class="text-white hover:text-gray-200">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
        </div>
        <form id="staffForm" class="p-6">
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Full Name *</label>
                    <input type="text" id="staffName" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Enter full name">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Role *</label>
                    <select id="staffRole" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Select Role</option>
                        <option value="admin">Admin</option>
                        <option value="staff">Staff</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Email Address *</label>
                    <input type="email" id="staffEmail" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="email@sansdigitalworks.com">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Phone Number *</label>
                    <input type="tel" id="staffPhone" required pattern="[0-9]{10}" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="10-digit mobile number">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                    <select id="staffStatus" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </div>
            
            <div class="mt-6 flex space-x-3">
                <button type="submit" class="flex-1 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors font-medium">
                    <i class="fas fa-save mr-2"></i>Save Staff
                </button>
                <button type="button" onclick="closeModal()" class="flex-1 px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition-colors font-medium">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Modal Functions
function openAddModal() {
    document.getElementById('modalTitle').innerHTML = '<i class="fas fa-user-plus mr-2"></i>Add New Staff';
    document.getElementById('staffForm').reset();
    document.getElementById('staffModal').classList.add('active');
}

function closeModal() {
    document.getElementById('staffModal').classList.remove('active');
}

function editStaff(name, email, phone, role, status) {
    document.getElementById('modalTitle').innerHTML = '<i class="fas fa-user-edit mr-2"></i>Edit Staff';
    document.getElementById('staffName').value = name;
    document.getElementById('staffEmail').value = email;
    document.getElementById('staffPhone').value = phone;
    document.getElementById('staffRole').value = role;
    document.getElementById('staffStatus').value = status;
    document.getElementById('staffModal').classList.add('active');
}

// Form Submission
document.getElementById('staffForm').addEventListener('submit', function(e) {
    e.preventDefault();
    alert('Staff information saved successfully! (Demo - Connect to backend)');
    closeModal();
});

// Toggle Status
function toggleStatus(btn) {
    const row = btn.closest('tr');
    const statusCell = row.querySelector('td:nth-child(6) span');
    const currentStatus = row.getAttribute('data-status');
    
    if (currentStatus === 'active') {
        row.setAttribute('data-status', 'inactive');
        statusCell.className = 'px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full status-inactive';
        statusCell.innerHTML = '<i class="fas fa-times-circle mr-1"></i>Inactive';
        btn.className = 'px-3 py-1 bg-green-500 text-white rounded-md hover:bg-green-600 transition-colors text-xs';
        btn.title = 'Activate';
        btn.innerHTML = '<i class="fas fa-play"></i>';
    } else {
        row.setAttribute('data-status', 'active');
        statusCell.className = 'px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full status-active';
        statusCell.innerHTML = '<i class="fas fa-check-circle mr-1"></i>Active';
        btn.className = 'px-3 py-1 bg-yellow-500 text-white rounded-md hover:bg-yellow-600 transition-colors text-xs';
        btn.title = 'Deactivate';
        btn.innerHTML = '<i class="fas fa-pause"></i>';
    }
}

// Delete Staff
function deleteStaff(btn) {
    if (confirm('Are you sure you want to remove this staff member?')) {
        const row = btn.closest('tr');
        row.style.transition = 'all 0.3s';
        row.style.opacity = '0';
        setTimeout(() => row.remove(), 300);
    }
}

// Search Function
function searchStaff() {
    const input = document.getElementById('searchInput').value.toLowerCase();
    const rows = document.querySelectorAll('#staffTableBody tr');
    let visibleCount = 0;
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        if (text.includes(input)) {
            row.style.display = '';
            visibleCount++;
        } else {
            row.style.display = 'none';
        }
    });
    
    document.getElementById('showingCount').textContent = visibleCount;
}

// Filter by Status
function filterStatus(status) {
    const rows = document.querySelectorAll('#staffTableBody tr');
    const buttons = document.querySelectorAll('.filter-btn');
    let visibleCount = 0;
    
    // Update button styles
    buttons.forEach(btn => {
        if (btn.getAttribute('data-filter') === status) {
            btn.classList.add('active', 'ring-2', 'ring-offset-1');
        } else {
            btn.classList.remove('active', 'ring-2', 'ring-offset-1');
        }
    });
    
    rows.forEach(row => {
        if (status === 'all' || row.getAttribute('data-status') === status) {
            row.style.display = '';
            visibleCount++;
        } else {
            row.style.display = 'none';
        }
    });
    
    document.getElementById('showingCount').textContent = visibleCount;
}

// Filter by Role
function filterByRole() {
    const role = document.getElementById('roleFilter').value;
    const rows = document.querySelectorAll('#staffTableBody tr');
    let visibleCount = 0;
    
    rows.forEach(row => {
        if (role === 'all' || row.getAttribute('data-role') === role) {
            row.style.display = '';
            visibleCount++;
        } else {
            row.style.display = 'none';
        }
    });
    
    document.getElementById('showingCount').textContent = visibleCount;
}

// Close modal when clicking outside
document.getElementById('staffModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeModal();
    }
});
</script>

</body>
</html>
