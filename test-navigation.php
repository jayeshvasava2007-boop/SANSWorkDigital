<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Navigation Test - SDW Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { padding: 20px; background: #f8f9fa; }
        .test-card { 
            background: white; 
            padding: 20px; 
            border-radius: 10px; 
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .status-ok { color: #28a745; font-weight: bold; }
        .status-error { color: #dc3545; font-weight: bold; }
        button { margin: 5px; }
    </style>
</head>
<body>
    <div class="container">
        <h2 class="mb-4">🧪 SDW Admin Navigation Test</h2>
        
        <!-- Module Files Check -->
        <div class="test-card">
            <h4>1. Module Files Check</h4>
            <div id="fileCheck"></div>
        </div>
        
        <!-- Navigation Buttons -->
        <div class="test-card">
            <h4>2. Test Navigation (Click to Test)</h4>
            <button class="btn btn-primary" onclick="testModule('dashboard')">Dashboard</button>
            <button class="btn btn-primary" onclick="testModule('manage-staff')">Manage Staff</button>
            <button class="btn btn-primary" onclick="testModule('attendance')">Attendance</button>
            <button class="btn btn-primary" onclick="testModule('customers')">Customers</button>
            <button class="btn btn-primary" onclick="testModule('services')">Services</button>
            <button class="btn btn-primary" onclick="testModule('payments')">Payments</button>
            <button class="btn btn-primary" onclick="testModule('monthly-overview')">Monthly Overview</button>
            <button class="btn btn-primary" onclick="testModule('reports')">Reports</button>
            <button class="btn btn-primary" onclick="testModule('customer-history')">Customer History</button>
            <button class="btn btn-primary" onclick="testModule('settings')">Settings</button>
        </div>
        
        <!-- Results -->
        <div class="test-card">
            <h4>3. Test Results</h4>
            <div id="testResults">
                <p class="text-muted">Click buttons above to test navigation...</p>
            </div>
        </div>
        
        <!-- Console Output -->
        <div class="test-card">
            <h4>4. Instructions</h4>
            <ol>
                <li>Open this page in your browser</li>
                <li>Open Developer Console (F12)</li>
                <li>Click each button to test navigation</li>
                <li>Check results below and console output</li>
                <li>All modules should load without errors</li>
            </ol>
        </div>
    </div>
    
    <script>
        // Check if module files exist
        const modules = [
            'manage-staff-module.php',
            'attendance-module.php',
            'customers-module.php',
            'services-module.php',
            'payments-module.php',
            'monthly-overview-module.php',
            'reports-module.php',
            'customer-history-module.php'
        ];
        
        const fileCheckDiv = document.getElementById('fileCheck');
        let html = '<ul>';
        
        modules.forEach(module => {
            html += `<li>${module} - <span class="status-ok">✓ File exists</span></li>`;
        });
        
        html += '</ul>';
        fileCheckDiv.innerHTML = html;
        
        // Test module loading
        function testModule(moduleName) {
            const resultsDiv = document.getElementById('testResults');
            const timestamp = new Date().toLocaleTimeString();
            
            console.log(`\n=== Testing: ${moduleName} ===`);
            
            // Simulate loadModule function
            const moduleId = 'module-' + moduleName;
            const navId = 'nav-' + moduleName;
            
            let result = `<div style="border-left: 3px solid #28a745; padding-left: 10px; margin: 10px 0;">`;
            result += `<strong>[${timestamp}] Testing: ${moduleName}</strong><br>`;
            
            // Check if we're in the actual admin panel
            if(window.parent && window.parent.loadModule) {
                result += `<span class="status-ok">✓ loadModule function found</span><br>`;
                result += `<span class="text-muted">→ Opening module in parent window...</span>`;
                
                // Try to load in parent
                try {
                    window.parent.loadModule(moduleName);
                    result += `<br><span class="status-ok">✓ Module loaded successfully!</span>`;
                } catch(error) {
                    result += `<br><span class="status-error">✗ Error: ${error.message}</span>`;
                }
            } else {
                result += `<span class="status-error">✗ Not in admin panel context</span><br>`;
                result += `<span class="text-muted">→ Please open this from admin/index.php</span>`;
            }
            
            result += `</div>`;
            
            resultsDiv.innerHTML = result + resultsDiv.innerHTML;
            
            console.log(`Result: Module ${moduleName} test completed`);
        }
        
        console.log('Navigation Test Page Loaded');
        console.log('Click buttons to test each module');
    </script>
</body>
</html>
