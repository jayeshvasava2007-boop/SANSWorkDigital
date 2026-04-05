<?php
/**
 * Fix Registration Database - Add Missing Columns
 * Sans Digital Work - SDW
 */
require_once __DIR__ . '/config/database.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Fix Registration Database</title>
    <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>
    <style>
        body { padding: 40px; background: #f8f9fa; }
        .container { max-width: 800px; background: white; padding: 40px; border-radius: 10px; box-shadow: 0 4px 20px rgba(0,0,0,0.1); }
        h1 { color: #0d6efd; margin-bottom: 30px; }
        .success { color: #198754; }
        .error { color: #dc3545; }
        .info { color: #0d6efd; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>🔧 Fix Registration Database</h1>
        <p class='mb-4'>Adding missing columns to users table...</p>
        <hr>
";

try {
    $db = Database::getInstance()->getConnection();
    
    echo "<h3 class='info'>Step 1: Adding 'address' column...</h3>";
    try {
        $db->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS address TEXT NULL COMMENT 'User address' AFTER phone");
        echo "<p class='success'>✅ Address column added successfully!</p>";
    } catch (Exception $e) {
        echo "<p class='error'>⚠️ Address column: " . $e->getMessage() . "</p>";
    }
    
    echo "<h3 class='info'>Step 2: Adding 'aadhar_front' column...</h3>";
    try {
        $db->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS aadhar_front VARCHAR(255) NULL COMMENT 'Aadhar card front image path' AFTER address");
        echo "<p class='success'>✅ Aadhar front column added successfully!</p>";
    } catch (Exception $e) {
        echo "<p class='error'>⚠️ Aadhar front: " . $e->getMessage() . "</p>";
    }
    
    echo "<h3 class='info'>Step 3: Adding 'aadhar_back' column...</h3>";
    try {
        $db->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS aadhar_back VARCHAR(255) NULL COMMENT 'Aadhar card back image path' AFTER aadhar_front");
        echo "<p class='success'>✅ Aadhar back column added successfully!</p>";
    } catch (Exception $e) {
        echo "<p class='error'>⚠️ Aadhar back: " . $e->getMessage() . "</p>";
    }
    
    // Verify columns exist
    echo "<h3 class='info'>Step 4: Verifying columns...</h3>";
    $stmt = $db->query("
        SELECT COLUMN_NAME, DATA_TYPE, IS_NULLABLE 
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = 'sans_digital_db'
          AND TABLE_NAME = 'users'
          AND COLUMN_NAME IN ('address', 'aadhar_front', 'aadhar_back')
        ORDER BY ORDINAL_POSITION
    ");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($columns) >= 3) {
        echo "<table class='table table-bordered mt-3'>";
        echo "<thead><tr><th>Column Name</th><th>Data Type</th><th>Nullable</th></tr></thead><tbody>";
        foreach ($columns as $col) {
            echo "<tr>";
            echo "<td>✅ {$col['COLUMN_NAME']}</td>";
            echo "<td>{$col['DATA_TYPE']}</td>";
            echo "<td>{$col['IS_NULLABLE']}</td>";
            echo "</tr>";
        }
        echo "</tbody></table>";
        
        echo "<div class='alert alert-success mt-4'>";
        echo "<strong>🎉 Success!</strong> All required columns have been added.<br>";
        echo "Your registration form should now work properly!";
        echo "</div>";
        
        echo "<div class='mt-4'>";
        echo "<a href='test-registration.php' class='btn btn-primary me-2'>Re-run Test</a>";
        echo "<a href='register.php' class='btn btn-success'>Go to Registration</a>";
        echo "</div>";
    } else {
        echo "<div class='alert alert-warning'>";
        echo "⚠️ Some columns may not have been created. Please check manually.";
        echo "</div>";
    }
    
} catch (Exception $e) {
    echo "<div class='alert alert-danger'>";
    echo "<strong>Error:</strong> " . $e->getMessage();
    echo "</div>";
}

echo "
    </div>
    <script src='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js'></script>
</body>
</html>
";
?>
