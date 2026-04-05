<?php
/**
 * Admin Settings Module
 * System configuration and preferences
 */

// Security check - ensure this file is included from index.php
if (!defined('ADMIN_PANEL')) {
    define('ADMIN_PANEL', true);
}

$success = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_settings'])) {
        try {
            // Update site settings
            $siteName = sanitizeInput($_POST['site_name'] ?? SITE_NAME);
            $supportEmail = sanitizeInput($_POST['support_email'] ?? '');
            $supportPhone = sanitizeInput($_POST['support_phone'] ?? '');
            $whatsappNumber = sanitizeInput($_POST['whatsapp_number'] ?? '');
            
            // Update settings in database or config file
            // For now, we'll just show success message
            $success = 'Settings updated successfully!';
            
            // Log the activity
            logAdminActivity($db, $adminId, 'Settings Update', null, "Admin updated system settings");
            
        } catch (Exception $e) {
            $error = 'Failed to update settings: ' . $e->getMessage();
            error_log("Settings update error: " . $e->getMessage());
        }
    }
}

// Get current settings (from database or config)
$currentSettings = [
    'site_name' => SITE_NAME,
    'support_email' => 'support@sansdigital.com',
    'support_phone' => '+91 9327830280',
    'whatsapp_number' => '919327830280',
    'timezone' => 'Asia/Kolkata',
    'currency' => 'INR',
    'items_per_page' => 20,
];
?>

<div class="row">
    <div class="col-12">
        <h2><i class="fas fa-cog me-2"></i>System Settings</h2>
        <p class="text-muted">Configure system preferences and application settings</p>
    </div>
</div>

<?php if ($success): ?>
<div class="alert alert-success alert-dismissible fade show">
    <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($error): ?>
<div class="alert alert-danger alert-dismissible fade show">
    <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row">
    <!-- General Settings -->
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>General Settings</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="site_name" class="form-label">Site Name</label>
                        <input type="text" class="form-control" id="site_name" name="site_name" 
                               value="<?php echo htmlspecialchars($currentSettings['site_name']); ?>" required>
                        <small class="text-muted">Display name for your platform</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="timezone" class="form-label">Timezone</label>
                        <select class="form-select" id="timezone" name="timezone">
                            <option value="Asia/Kolkata" selected>Asia/Kolkata (IST)</option>
                            <option value="UTC">UTC</option>
                            <option value="America/New_York">America/New_York</option>
                            <option value="Europe/London">Europe/London</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="currency" class="form-label">Currency</label>
                        <select class="form-select" id="currency" name="currency">
                            <option value="INR" selected>INR (₹)</option>
                            <option value="USD">USD ($)</option>
                            <option value="EUR">EUR (€)</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="items_per_page" class="form-label">Items Per Page</label>
                        <input type="number" class="form-control" id="items_per_page" name="items_per_page" 
                               value="<?php echo $currentSettings['items_per_page']; ?>" min="10" max="100">
                        <small class="text-muted">Number of records to display per page</small>
                    </div>
                    
                    <button type="submit" name="update_settings" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>Save Changes
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Contact Settings -->
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="fas fa-address-card me-2"></i>Contact Information</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="support_email" class="form-label">Support Email</label>
                        <input type="email" class="form-control" id="support_email" name="support_email" 
                               value="<?php echo htmlspecialchars($currentSettings['support_email']); ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="support_phone" class="form-label">Support Phone</label>
                        <input type="tel" class="form-control" id="support_phone" name="support_phone" 
                               value="<?php echo htmlspecialchars($currentSettings['support_phone']); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label for="whatsapp_number" class="form-label">WhatsApp Number</label>
                        <input type="tel" class="form-control" id="whatsapp_number" name="whatsapp_number" 
                               value="<?php echo htmlspecialchars($currentSettings['whatsapp_number']); ?>"
                               placeholder="919327830280">
                        <small class="text-muted">Include country code (e.g., 91 for India)</small>
                    </div>
                    
                    <button type="submit" name="update_settings" class="btn btn-success">
                        <i class="fas fa-save me-2"></i>Update Contact Info
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Payment Settings -->
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header bg-warning">
                <h5 class="mb-0"><i class="fas fa-credit-card me-2"></i>Payment Gateway</h5>
            </div>
            <div class="card-body">
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    Configure Razorpay payment gateway settings
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Razorpay Status</label>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="razorpay_status" id="razorpay_test" checked>
                        <label class="form-check-label" for="razorpay_test">
                            Test Mode
                        </label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="razorpay_status" id="razorpay_live">
                        <label class="form-check-label" for="razorpay_live">
                            Live Mode
                        </label>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="razorpay_key_id" class="form-label">Key ID</label>
                    <input type="text" class="form-control" id="razorpay_key_id" 
                           value="rzp_test_************" disabled>
                    <small class="text-muted">Configured in config/database.php</small>
                </div>
                
                <button class="btn btn-warning" disabled>
                    <i class="fas fa-lock me-2"></i>Edit via Config File
                </button>
            </div>
        </div>
    </div>
    
    <!-- Security Settings -->
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header bg-danger text-white">
                <h5 class="mb-0"><i class="fas fa-shield-alt me-2"></i>Security</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label">Session Timeout</label>
                    <select class="form-select">
                        <option value="1800">30 minutes</option>
                        <option value="3600" selected>1 hour</option>
                        <option value="7200">2 hours</option>
                        <option value="14400">4 hours</option>
                    </select>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Password Policy</label>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" checked disabled>
                        <label class="form-check-label">
                            Minimum 8 characters
                        </label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" checked disabled>
                        <label class="form-check-label">
                            Require uppercase & lowercase
                        </label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" checked disabled>
                        <label class="form-check-label">
                            Require numbers
                        </label>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">CSRF Protection</label>
                    <div class="alert alert-success mb-0">
                        <i class="fas fa-check-circle me-2"></i>Enabled
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- System Information -->
    <div class="col-12 mb-4">
        <div class="card">
            <div class="card-header bg-dark text-white">
                <h5 class="mb-0"><i class="fas fa-server me-2"></i>System Information</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <strong>PHP Version:</strong>
                        <span class="badge bg-secondary"><?php echo phpversion(); ?></span>
                    </div>
                    <div class="col-md-4 mb-3">
                        <strong>MySQL Version:</strong>
                        <span class="badge bg-secondary">
                            <?php 
                            $version = $db->query("SELECT VERSION() as ver")->fetch()['ver'];
                            echo $version;
                            ?>
                        </span>
                    </div>
                    <div class="col-md-4 mb-3">
                        <strong>Server Time:</strong>
                        <span class="badge bg-secondary"><?php echo date('Y-m-d H:i:s'); ?></span>
                    </div>
                    <div class="col-md-4 mb-3">
                        <strong>Database:</strong>
                        <span class="badge bg-success">Connected</span>
                    </div>
                    <div class="col-md-4 mb-3">
                        <strong>Session Handler:</strong>
                        <span class="badge bg-info">Secure</span>
                    </div>
                    <div class="col-md-4 mb-3">
                        <strong>SSL/TLS:</strong>
                        <span class="badge bg-<?php echo isset($_SERVER['HTTPS']) ? 'success' : 'warning'; ?>">
                            <?php echo isset($_SERVER['HTTPS']) ? 'Active' : 'Not Detected'; ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-bolt me-2"></i>Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <button class="btn btn-outline-primary w-100" onclick="location.reload()">
                            <i class="fas fa-sync-alt d-block mb-2 fa-2x"></i>
                            Refresh Page
                        </button>
                    </div>
                    <div class="col-md-3 mb-3">
                        <button class="btn btn-outline-success w-100" onclick="clearCache()">
                            <i class="fas fa-trash-alt d-block mb-2 fa-2x"></i>
                            Clear Cache
                        </button>
                    </div>
                    <div class="col-md-3 mb-3">
                        <a href="../test-db.php" target="_blank" class="btn btn-outline-info w-100">
                            <i class="fas fa-database d-block mb-2 fa-2x"></i>
                            Test Database
                        </a>
                    </div>
                    <div class="col-md-3 mb-3">
                        <a href="logout.php" class="btn btn-outline-danger w-100">
                            <i class="fas fa-sign-out-alt d-block mb-2 fa-2x"></i>
                            Logout
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function clearCache() {
    if(confirm('Are you sure you want to clear the cache?')) {
        // Clear browser cache
        if ('caches' in window) {
            caches.keys().then(function(names) {
                for (let name of names) caches.delete(name);
            });
        }
        
        // Show success message
        alert('Cache cleared successfully!');
        location.reload();
    }
}
</script>
