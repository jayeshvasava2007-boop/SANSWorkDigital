<?php
// Reports & Analysis Module - Comprehensive Analytics Dashboard
// Includes filters, charts, statistics, and export functionality

require_once '../config/database.php';
$db = Database::getInstance()->getConnection();

// Get filter parameters
$startDate = $_GET['start_date'] ?? date('Y-m-01'); // First day of current month
$endDate = $_GET['end_date'] ?? date('Y-m-d'); // Today

try {
    // Total Revenue (filtered by date range)
    $stmt = $db->prepare("
        SELECT 
            SUM(CASE WHEN sr.payment_status = 'success' THEN (sr.amount + sr.registration_fee) ELSE 0 END) as total_revenue,
            COUNT(DISTINCT sr.user_id) as total_customers,
            SUM(CASE WHEN sr.payment_status = 'success' THEN 1 ELSE 0 END) as paid_count,
            SUM(CASE WHEN sr.payment_status = 'pending' THEN 1 ELSE 0 END) as pending_count,
            COUNT(*) as total_transactions
        FROM service_requests sr
        WHERE DATE(sr.created_at) BETWEEN :start_date AND :end_date
    ");
    $stmt->execute([':start_date' => $startDate, ':end_date' => $endDate]);
    $stats = $stmt->fetch() ?? [
        'total_revenue' => 0,
        'total_customers' => 0,
        'paid_count' => 0,
        'pending_count' => 0,
        'total_transactions' => 0
    ];
    
    // Calculate percentages
    $totalPayments = $stats['paid_count'] + $stats['pending_count'];
    $paidPercentage = $totalPayments > 0 ? round(($stats['paid_count'] / $totalPayments) * 100) : 0;
    $pendingPercentage = $totalPayments > 0 ? round(($stats['pending_count'] / $totalPayments) * 100) : 0;
    
    // Monthly revenue trend (last 6 months)
    $stmt = $db->query("
        SELECT 
            DATE_FORMAT(created_at, '%b') as month,
            SUM(CASE WHEN payment_status = 'success' THEN (amount + registration_fee) ELSE 0 END) as revenue
        FROM service_requests
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
        ORDER BY created_at ASC
        LIMIT 6
    ");
    $monthlyRevenue = $stmt->fetchAll();
    
    // Service distribution for pie chart
    $stmt = $db->prepare("
        SELECT 
            s.service_name,
            COUNT(sr.id) as count
        FROM servicesand s
        LEFT JOIN service_requests sr ON s.id = sr.service_id 
            AND DATE(sr.created_at) BETWEEN :start_date AND :end_date
        GROUP BY s.id, s.service_name
        HAVING count > 0
        ORDER BY count DESC
        LIMIT 8
    ");
    $stmt->execute([':start_date' => $startDate, ':end_date' => $endDate]);
    $serviceDistribution = $stmt->fetchAll();
    
    // Recent transactions
    $stmt = $db->prepare("
        SELECT 
            u.name as customer_name,
            s.service_name,
            (sr.amount + sr.registration_fee) as total_amount,
            sr.payment_status,
            sr.created_at
        FROM service_requests sr
        JOIN users u ON sr.user_id = u.id
        JOIN servicesand s ON sr.service_id = s.id
        WHERE DATE(sr.created_at) BETWEEN :start_date AND :end_date
        ORDER BY sr.created_at DESC
        LIMIT 10
    ");
    $stmt->execute([':start_date' => $startDate, ':end_date' => $endDate]);
    $recentTransactions = $stmt->fetchAll();
    
} catch(PDOException $e) {
    $stats = ['total_revenue' => 0, 'total_customers' => 0, 'paid_count' => 0, 'pending_count' => 0, 'total_transactions' => 0];
    $paidPercentage = 0;
    $pendingPercentage = 0;
    $monthlyRevenue = [];
    $serviceDistribution = [];
    $recentTransactions = [];
}
?>

<!-- Company Info Banner -->
<div class="bg-gradient-to-r from-blue-600 to-purple-600 p-4 rounded-lg text-white mb-4" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
    <div class="row align-items-center">
        <div class="col-md-8">
            <h5 class="mb-1"><i class="fas fa-chart-bar me-2"></i>Reports & Analysis</h5>
            <p class="mb-0 small">Comprehensive business analytics and insights</p>
        </div>
        <div class="col-md-4 text-end">
            <span class="badge bg-light text-dark">
                <?php echo date('M d, Y', strtotime($startDate)); ?> - <?php echo date('M d, Y', strtotime($endDate)); ?>
            </span>
        </div>
    </div>
</div>

<!-- Date Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <input type="hidden" name="module" value="reports">
            <div class="col-md-4">
                <label class="form-label fw-bold">Start Date</label>
                <input type="date" name="start_date" class="form-control" value="<?php echo htmlspecialchars($startDate); ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-bold">End Date</label>
                <input type="date" name="end_date" class="form-control" value="<?php echo htmlspecialchars($endDate); ?>">
            </div>
            <div class="col-md-4 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-filter me-2"></i>Apply Filter
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card border-success h-100">
            <div class="card-body text-center">
                <i class="fas fa-rupee-sign fa-2x text-success mb-2"></i>
                <h6 class="text-muted">Total Revenue</h6>
                <h4 class="text-success mb-0">₹<?php echo number_format($stats['total_revenue'], 0); ?></h4>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card border-primary h-100">
            <div class="card-body text-center">
                <i class="fas fa-users fa-2x text-primary mb-2"></i>
                <h6 class="text-muted">Total Customers</h6>
                <h4 class="text-primary mb-0"><?php echo number_format($stats['total_customers']); ?></h4>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card border-info h-100">
            <div class="card-body text-center">
                <i class="fas fa-check-circle fa-2x text-info mb-2"></i>
                <h6 class="text-muted">Paid</h6>
                <h4 class="text-info mb-0"><?php echo $paidPercentage; ?>%</h4>
                <small class="text-muted"><?php echo $stats['paid_count']; ?> transactions</small>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card border-warning h-100">
            <div class="card-body text-center">
                <i class="fas fa-clock fa-2x text-warning mb-2"></i>
                <h6 class="text-muted">Pending</h6>
                <h4 class="text-warning mb-0"><?php echo $pendingPercentage; ?>%</h4>
                <small class="text-muted"><?php echo $stats['pending_count']; ?> transactions</small>
            </div>
        </div>
    </div>
</div>

<!-- Charts Section -->
<div class="row g-3 mb-4">
    <!-- Revenue Trend Chart -->
    <div class="col-md-8">
        <div class="card h-100">
            <div class="card-header bg-light">
                <h6 class="mb-0"><i class="fas fa-chart-line me-2 text-primary"></i>Revenue Trend (Last 6 Months)</h6>
            </div>
            <div class="card-body">
                <canvas id="revenueChart" height="250"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Payment Status Pie Chart -->
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-header bg-light">
                <h6 class="mb-0"><i class="fas fa-chart-pie me-2 text-success"></i>Payment Status</h6>
            </div>
            <div class="card-body">
                <canvas id="pieChart" height="250"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Service Distribution Chart -->
<div class="card mb-4">
    <div class="card-header bg-light">
        <h6 class="mb-0"><i class="fas fa-chart-bar me-2 text-info"></i>Service Distribution</h6>
    </div>
    <div class="card-body">
        <canvas id="serviceBarChart" height="100"></canvas>
    </div>
</div>

<!-- Recent Transactions Table -->
<div class="card">
    <div class="card-header bg-light d-flex justify-content-between align-items-center">
        <h6 class="mb-0"><i class="fas fa-list-alt me-2 text-primary"></i>Recent Transactions</h6>
        <button class="btn btn-success btn-sm" onclick="exportReport()">
            <i class="fas fa-file-export me-1"></i>Export Report
        </button>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0" id="transactionsTable">
                <thead class="table-light">
                    <tr>
                        <th>Name</th>
                        <th>Service</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($recentTransactions)): ?>
                    <tr>
                        <td colspan="5" class="text-center py-4 text-muted">
                            <i class="fas fa-inbox fa-3x mb-2 d-block"></i>
                            No transactions found for selected period
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach($recentTransactions as $txn): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($txn['customer_name']); ?></strong></td>
                        <td>
                            <span class="badge bg-info"><?php echo htmlspecialchars($txn['service_name']); ?></span>
                        </td>
                        <td>
                            <strong class="text-success">₹<?php echo number_format($txn['total_amount'], 0); ?></strong>
                        </td>
                        <td>
                            <?php if($txn['payment_status'] == 'success'): ?>
                                <span class="badge bg-success">Paid</span>
                            <?php elseif($txn['payment_status'] == 'pending'): ?>
                                <span class="badge bg-warning">Pending</span>
                            <?php else: ?>
                                <span class="badge bg-danger">Failed</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <small><?php echo date('d M Y', strtotime($txn['created_at'])); ?></small>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
// Prepare chart data
const monthlyData = <?php echo json_encode($monthlyRevenue); ?>;
const serviceData = <?php echo json_encode($serviceDistribution); ?>;
const paidCount = <?php echo $stats['paid_count']; ?>;
const pendingCount = <?php echo $stats['pending_count']; ?>;

// Revenue Line Chart
const ctx1 = document.getElementById('revenueChart').getContext('2d');
new Chart(ctx1, {
    type: 'line',
    data: {
        labels: monthlyData.map(d => d.month),
        datasets: [{
            label: 'Revenue',
            data: monthlyData.map(d => parseFloat(d.revenue || 0)),
            borderColor: '#667eea',
            backgroundColor: 'rgba(102, 126, 234, 0.1)',
            borderWidth: 3,
            fill: true,
            tension: 0.4,
            pointRadius: 5,
            pointBackgroundColor: '#667eea'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: true,
                position: 'top'
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return '₹' + value.toLocaleString('en-IN');
                    }
                }
            }
        }
    }
});

// Payment Status Pie Chart
const ctx2 = document.getElementById('pieChart').getContext('2d');
new Chart(ctx2, {
    type: 'doughnut',
    data: {
        labels: ['Paid', 'Pending'],
        datasets: [{
            data: [paidCount, pendingCount],
            backgroundColor: ['#28a745', '#ffc107'],
            borderWidth: 2,
            borderColor: '#fff'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom'
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                        const percentage = ((context.parsed / total) * 100).toFixed(1);
                        return context.label + ': ' + context.parsed + ' (' + percentage + '%)';
                    }
                }
            }
        }
    }
});

// Service Distribution Bar Chart
const ctx3 = document.getElementById('serviceBarChart').getContext('2d');
new Chart(ctx3, {
    type: 'bar',
    data: {
        labels: serviceData.map(s => s.service_name),
        datasets: [{
            label: 'Number of Services',
            data: serviceData.map(s => parseInt(s.count || 0)),
            backgroundColor: [
                '#667eea', '#764ba2', '#f093fb', '#f5576c',
                '#4facfe', '#00f2fe', '#43e97b', '#fa709a'
            ],
            borderWidth: 0,
            borderRadius: 5
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: false
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    stepSize: 1
                }
            }
        }
    }
});

function exportReport() {
    // Generate CSV content
    let csv = 'Name,Service,Amount,Status,Date\n';
    
    const rows = document.querySelectorAll('#transactionsTable tbody tr');
    rows.forEach(row => {
        const cells = row.querySelectorAll('td');
        if(cells.length > 0) {
            const name = cells[0]?.textContent.trim() || '';
            const service = cells[1]?.querySelector('.badge')?.textContent || '';
            const amount = cells[2]?.textContent.trim() || '';
            const status = cells[3]?.querySelector('.badge')?.textContent || '';
            const date = cells[4]?.textContent.trim() || '';
            
            csv += `"${name}","${service}","${amount}","${status}","${date}"\n`;
        }
    });
    
    // Create download link
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `report_${new Date().toISOString().split('T')[0]}.csv`;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    window.URL.revokeObjectURL(url);
    
    alert('Report exported successfully!');
}
</script>
