<?php
// Monthly Overview Module - Financial Analytics Dashboard
// Displays 30-day performance summary with charts and insights

require_once '../config/database.php';
$db = Database::getInstance()->getConnection();

// Fetch monthly statistics (last 30 days)
try {
    // Current month stats
    $stmt = $db->query("
        SELECT 
            COUNT(*) as total_services,
            SUM(CASE WHEN sr.payment_status = 'success' THEN (sr.amount + sr.registration_fee) ELSE 0 END) as total_income,
            SUM(CASE WHEN sr.application_status = 'completed' AND sr.payment_status = 'success' THEN 1 ELSE 0 END) as completed_services,
            SUM(CASE WHEN sr.application_status = 'pending' OR sr.application_status = 'in_progress' THEN 1 ELSE 0 END) as pending_services,
            AVG(CASE WHEN sr.payment_status = 'success' THEN (sr.amount + sr.registration_fee) ELSE 0 END) as avg_transaction_value
        FROM service_requests sr
        WHERE sr.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    ");
    $currentMonth = $stmt->fetch() ?? [
        'total_services' => 0,
        'total_income' => 0,
        'completed_services' => 0,
        'pending_services' => 0,
        'avg_transaction_value' => 0
    ];
    
    // Previous month stats (for comparison)
    $stmt = $db->query("
        SELECT 
            COUNT(*) as total_services,
            SUM(CASE WHEN sr.payment_status = 'success' THEN (sr.amount + sr.registration_fee) ELSE 0 END) as total_income,
            SUM(CASE WHEN sr.application_status = 'completed' AND sr.payment_status = 'success' THEN 1 ELSE 0 END) as completed_services,
            SUM(CASE WHEN sr.application_status = 'pending' OR sr.application_status = 'in_progress' THEN 1 ELSE 0 END) as pending_services
        FROM service_requests sr
        WHERE sr.created_at >= DATE_SUB(NOW(), INTERVAL 60 DAY)
        AND sr.created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)
    ");
    $previousMonth = $stmt->fetch() ?? [
        'total_services' => 0,
        'total_income' => 0,
        'completed_services' => 0,
        'pending_services' => 0
    ];
    
    // Calculate changes
    $profitChange = $currentMonth['total_income'] - $previousMonth['total_income'];
    $servicesChange = $currentMonth['total_services'] - $previousMonth['total_services'];
    $pendingChange = $currentMonth['pending_services'] - $previousMonth['pending_services'];
    $completedChange = $currentMonth['completed_services'] - $previousMonth['completed_services'];
    
    // Estimate expenses (operational costs ~20% of income)
    $estimatedExpenses = $currentMonth['total_income'] * 0.20;
    $netProfit = $currentMonth['total_income'] - $estimatedExpenses;
    
    // Service-wise breakdown for pie chart
    $stmt = $db->query("
        SELECT 
            s.service_name,
            COUNT(sr.id) as count,
            ROUND((COUNT(sr.id) * 100.0 / NULLIF(SUM(COUNT(sr.id)) OVER(), 0)), 1) as percentage
        FROM servicesand s
        LEFT JOIN service_requests sr ON s.id = sr.service_id 
            AND sr.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY s.id, s.service_name
        HAVING count > 0
        ORDER BY count DESC
    ");
    $serviceBreakdown = $stmt->fetchAll();
    
    // Daily income trend (last 30 days)
    $stmt = $db->query("
        SELECT 
            DATE(sr.created_at) as date,
            SUM(CASE WHEN sr.payment_status = 'success' THEN (sr.amount + sr.registration_fee) ELSE 0 END) as daily_income,
            SUM(CASE WHEN sr.payment_status = 'success' THEN (sr.amount + sr.registration_fee) ELSE 0 END) * 0.20 as estimated_expense
        FROM service_requests sr
        WHERE sr.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY DATE(sr.created_at)
        ORDER BY date ASC
    ");
    $dailyTrend = $stmt->fetchAll();
    
    // Recent service entries
    $stmt = $db->query("
        SELECT 
            sr.id,
            sr.created_at,
            u.name as customer_name,
            u.phone as customer_phone,
            s.service_name,
            sr.amount,
            sr.registration_fee,
            (sr.amount + sr.registration_fee) as total_amount,
            sr.application_status,
            sr.payment_status
        FROM service_requests sr
        JOIN users u ON sr.user_id = u.id
        JOIN servicesand s ON sr.service_id = s.id
        WHERE sr.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        ORDER BY sr.created_at DESC
        LIMIT 10
    ");
    $recentEntries = $stmt->fetchAll();
    
} catch(PDOException $e) {
    $currentMonth = ['total_services' => 0, 'total_income' => 0, 'completed_services' => 0, 'pending_services' => 0];
    $previousMonth = ['total_services' => 0, 'total_income' => 0, 'completed_services' => 0, 'pending_services' => 0];
    $profitChange = 0;
    $servicesChange = 0;
    $pendingChange = 0;
    $completedChange = 0;
    $estimatedExpenses = 0;
    $netProfit = 0;
    $serviceBreakdown = [];
    $dailyTrend = [];
    $recentEntries = [];
}
?>

<!-- Company Info Banner -->
<div class="bg-gradient-to-r from-purple-600 to-indigo-600 p-4 rounded-lg text-white mb-4" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
    <div class="row align-items-center">
        <div class="col-md-8">
            <h5 class="mb-1"><i class="fas fa-chart-pie me-2"></i>Monthly Overview</h5>
            <p class="mb-0 small">Last 30 Days Performance Summary - Live Data</p>
        </div>
        <div class="col-md-4 text-end">
            <span class="badge bg-light text-dark me-2"><?php echo date('M d', strtotime('-30 days')); ?> - <?php echo date('M d, Y'); ?></span>
            <span class="badge bg-success" id="liveUpdateBadge">
                <i class="fas fa-sync-alt me-1"></i>Live
            </span>
        </div>
    </div>
</div>

<!-- Key Metrics Cards -->
<div class="row g-3 mb-4">
    <!-- Total Profit -->
    <div class="col-md-3">
        <div class="card border-success h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <p class="text-muted mb-1 small">Total Profit</p>
                        <h3 class="mb-1 text-success" id="totalProfit">₹<?php echo number_format($netProfit, 0); ?></h3>
                        <small class="<?php echo $profitChange >= 0 ? 'text-success' : 'text-danger'; ?>" id="profitChange">
                            <i class="fas fa-<?php echo $profitChange >= 0 ? 'arrow-up' : 'arrow-down'; ?>"></i>
                            ₹<?php echo number_format(abs($profitChange), 0); ?>
                        </small>
                    </div>
                    <div class="bg-success bg-opacity-10 p-2 rounded">
                        <i class="fas fa-wallet fa-2x text-success"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Total Services -->
    <div class="col-md-3">
        <div class="card border-primary h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <p class="text-muted mb-1 small">Total Services</p>
                        <h3 class="mb-1 text-primary" id="totalServices"><?php echo $currentMonth['total_services']; ?></h3>
                        <small class="<?php echo $servicesChange >= 0 ? 'text-success' : 'text-danger'; ?>" id="servicesChange">
                            <i class="fas fa-<?php echo $servicesChange >= 0 ? 'arrow-up' : 'arrow-down'; ?>"></i>
                            <?php echo abs($servicesChange); ?>
                        </small>
                    </div>
                    <div class="bg-primary bg-opacity-10 p-2 rounded">
                        <i class="fas fa-briefcase fa-2x text-primary"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Pending Services -->
    <div class="col-md-3">
        <div class="card border-warning h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <p class="text-muted mb-1 small">Pending Services</p>
                        <h3 class="mb-1 text-warning" id="pendingServices"><?php echo $currentMonth['pending_services']; ?></h3>
                        <small class="<?php echo $pendingChange <= 0 ? 'text-success' : 'text-danger'; ?>" id="pendingChange">
                            <i class="fas fa-<?php echo $pendingChange <= 0 ? 'arrow-down' : 'arrow-up'; ?>"></i>
                            <?php echo abs($pendingChange); ?>
                        </small>
                    </div>
                    <div class="bg-warning bg-opacity-10 p-2 rounded">
                        <i class="fas fa-clock fa-2x text-warning"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Completed Services -->
    <div class="col-md-3">
        <div class="card border-info h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <p class="text-muted mb-1 small">Completed Services</p>
                        <h3 class="mb-1 text-info" id="completedServices"><?php echo $currentMonth['completed_services']; ?></h3>
                        <small class="<?php echo $completedChange >= 0 ? 'text-success' : 'text-danger'; ?>" id="completedChange">
                            <i class="fas fa-<?php echo $completedChange >= 0 ? 'arrow-up' : 'arrow-down'; ?>"></i>
                            <?php echo abs($completedChange); ?>
                        </small>
                    </div>
                    <div class="bg-info bg-opacity-10 p-2 rounded">
                        <i class="fas fa-check-circle fa-2x text-info"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts Section -->
<div class="row g-3 mb-4">
    <!-- Profit & Loss Chart -->
    <div class="col-md-8">
        <div class="card h-100">
            <div class="card-header bg-light">
                <h6 class="mb-0"><i class="fas fa-chart-line me-2 text-primary"></i>Profit & Loss Trend (Last 30 Days)</h6>
            </div>
            <div class="card-body">
                <canvas id="profitLossChart" height="250"></canvas>
            </div>
            <div class="card-footer bg-light">
                <div class="row text-center">
                    <div class="col-4">
                        <small class="text-muted d-block">Total Income</small>
                        <strong class="text-success" id="totalIncomeSummary">₹<?php echo number_format($currentMonth['total_income'], 0); ?></strong>
                    </div>
                    <div class="col-4">
                        <small class="text-muted d-block">Total Expense</small>
                        <strong class="text-danger" id="totalExpenseSummary">₹<?php echo number_format($estimatedExpenses, 0); ?></strong>
                    </div>
                    <div class="col-4">
                        <small class="text-muted d-block">Net Profit</small>
                        <strong class="text-primary" id="netProfitSummary">₹<?php echo number_format($netProfit, 0); ?></strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Top Services Pie Chart -->
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-header bg-light">
                <h6 class="mb-0"><i class="fas fa-chart-pie me-2 text-success"></i>Top Services This Month</h6>
            </div>
            <div class="card-body">
                <canvas id="servicesPieChart" height="250"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Recent Service Entries -->
<div class="card">
    <div class="card-header bg-light d-flex justify-content-between align-items-center">
        <h6 class="mb-0"><i class="fas fa-list-alt me-2 text-info"></i>Recent Service Entries</h6>
        <a href="#" class="btn btn-sm btn-outline-primary" onclick="loadModule('payments')">View All</a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0" id="recentEntriesTable">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Customer</th>
                        <th>Service</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($recentEntries)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">
                            <i class="fas fa-inbox fa-3x mb-2 d-block"></i>
                            No service entries in the last 30 days
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach($recentEntries as $entry): ?>
                    <tr>
                        <td>
                            <strong><?php echo date('d M y', strtotime($entry['created_at'])); ?></strong>
                            <br><small class="text-muted"><?php echo date('H:i', strtotime($entry['created_at'])); ?></small>
                        </td>
                        <td>
                            <strong><?php echo htmlspecialchars($entry['customer_name']); ?></strong>
                            <br><small class="text-muted"><?php echo htmlspecialchars($entry['customer_phone']); ?></small>
                        </td>
                        <td>
                            <span class="badge bg-info"><?php echo htmlspecialchars($entry['service_name']); ?></span>
                        </td>
                        <td>
                            <strong class="text-success">₹<?php echo number_format($entry['total_amount'], 0); ?></strong>
                            <br><small class="text-muted">Reg: ₹<?php echo number_format($entry['registration_fee'], 0); ?></small>
                        </td>
                        <td>
                            <?php 
                            $statusClass = match($entry['application_status']) {
                                'completed' => 'status-paid',
                                'in_progress' => 'status-pending',
                                default => 'status-failed'
                            };
                            $statusIcon = match($entry['application_status']) {
                                'completed' => 'fa-check-circle',
                                'in_progress' => 'fa-spinner fa-spin',
                                default => 'fa-clock'
                            };
                            ?>
                            <span class="<?php echo $statusClass; ?>">
                                <i class="fas <?php echo $statusIcon; ?> me-1"></i>
                                <?php echo ucfirst(str_replace('_', ' ', $entry['application_status'])); ?>
                            </span>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-outline-primary" onclick="viewServiceDetails(<?php echo $entry['id']; ?>)">
                                <i class="fas fa-eye me-1"></i>View
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
.status-paid {
    background-color: #d4edda;
    color: #155724;
    padding: 4px 12px;
    border-radius: 15px;
    font-size: 0.85rem;
    font-weight: 600;
}
.status-pending {
    background-color: #fff3cd;
    color: #856404;
    padding: 4px 12px;
    border-radius: 15px;
    font-size: 0.85rem;
    font-weight: 600;
}
.status-failed {
    background-color: #f8d7da;
    color: #721c24;
    padding: 4px 12px;
    border-radius: 15px;
    font-size: 0.85rem;
    font-weight: 600;
}
</style>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
// ==========================================
// LIVE DATA UPDATES
// ==========================================
let monthlyOverviewInterval;
let profitLossChart, servicesPieChart;

// Start live updates when module loads
document.addEventListener('DOMContentLoaded', function() {
    startLiveMonthlyUpdates();
});

function startLiveMonthlyUpdates() {
    // Fetch data immediately
    fetchMonthlyData();
    
    // Update every 20 seconds
    monthlyOverviewInterval = setInterval(fetchMonthlyData, 20000);
}

function fetchMonthlyData() {
    fetch('../api/get-monthly-overview.php')
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                updateMonthlyDisplay(data.data);
                updateLiveBadge();
            }
        })
        .catch(error => console.error('Monthly overview error:', error));
}

function updateMonthlyDisplay(stats) {
    // Update metric cards
    document.getElementById('totalProfit').textContent = '₹' + formatNumber(stats.net_profit);
    document.getElementById('profitChange').innerHTML = `
        <i class="fas fa-${stats.profit_change >= 0 ? 'arrow-up' : 'arrow-down'}"></i>
        ₹${formatNumber(Math.abs(stats.profit_change))}
    `;
    document.getElementById('profitChange').className = stats.profit_change >= 0 ? 'text-success' : 'text-danger';
    
    document.getElementById('totalServices').textContent = stats.total_services;
    document.getElementById('servicesChange').innerHTML = `
        <i class="fas fa-${stats.services_change >= 0 ? 'arrow-up' : 'arrow-down'}"></i>
        ${Math.abs(stats.services_change)}
    `;
    document.getElementById('servicesChange').className = stats.services_change >= 0 ? 'text-success' : 'text-danger';
    
    document.getElementById('pendingServices').textContent = stats.pending_services;
    document.getElementById('pendingChange').innerHTML = `
        <i class="fas fa-${stats.pending_change <= 0 ? 'arrow-down' : 'arrow-up'}"></i>
        ${Math.abs(stats.pending_change)}
    `;
    document.getElementById('pendingChange').className = stats.pending_change <= 0 ? 'text-success' : 'text-danger';
    
    document.getElementById('completedServices').textContent = stats.completed_services;
    document.getElementById('completedChange').innerHTML = `
        <i class="fas fa-${stats.completed_change >= 0 ? 'arrow-up' : 'arrow-down'}"></i>
        ${Math.abs(stats.completed_change)}
    `;
    document.getElementById('completedChange').className = stats.completed_change >= 0 ? 'text-success' : 'text-danger';
    
    // Update chart summary
    document.getElementById('totalIncomeSummary').textContent = '₹' + formatNumber(stats.total_income);
    document.getElementById('totalExpenseSummary').textContent = '₹' + formatNumber(stats.estimated_expenses);
    document.getElementById('netProfitSummary').textContent = '₹' + formatNumber(stats.net_profit);
    
    // Update charts
    updateCharts(stats.daily_trend, stats.service_breakdown);
    
    // Update recent entries table
    updateRecentEntriesTable(stats.recent_entries);
}

function updateCharts(dailyTrend, serviceBreakdown) {
    // Update Profit & Loss Chart
    if(profitLossChart) {
        profitLossChart.data.labels = dailyTrend.map(d => {
            const date = new Date(d.date);
            return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
        });
        profitLossChart.data.datasets[0].data = dailyTrend.map(d => parseFloat(d.daily_income || 0));
        profitLossChart.data.datasets[1].data = dailyTrend.map(d => parseFloat(d.estimated_expense || 0));
        profitLossChart.update('none'); // Update without animation
    }
    
    // Update Pie Chart
    if(servicesPieChart) {
        servicesPieChart.data.labels = serviceBreakdown.map(s => s.service_name);
        servicesPieChart.data.datasets[0].data = serviceBreakdown.map(s => parseFloat(s.percentage || 0));
        servicesPieChart.update('none');
    }
}

function updateRecentEntriesTable(entries) {
    const tbody = document.querySelector('#recentEntriesTable tbody');
    
    if(!entries || entries.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-muted"><i class="fas fa-inbox fa-3x mb-2 d-block"></i>No service entries in the last 30 days</td></tr>';
        return;
    }
    
    let html = '';
    entries.forEach(entry => {
        const date = new Date(entry.created_at);
        const dateStr = date.toLocaleDateString('en-US', { day: '2-digit', month: 'short', year: '2-digit' });
        const timeStr = date.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
        
        let statusClass, statusIcon, statusText;
        if(entry.application_status === 'completed') {
            statusClass = 'status-paid';
            statusIcon = 'fa-check-circle';
            statusText = 'Completed';
        } else if(entry.application_status === 'in_progress') {
            statusClass = 'status-pending';
            statusIcon = 'fa-spinner fa-spin';
            statusText = 'In Process';
        } else {
            statusClass = 'status-failed';
            statusIcon = 'fa-clock';
            statusText = 'Pending';
        }
        
        html += `
            <tr>
                <td>
                    <strong>${dateStr}</strong>
                    <br><small class="text-muted">${timeStr}</small>
                </td>
                <td>
                    <strong>${escapeHtml(entry.customer_name)}</strong>
                    <br><small class="text-muted">${escapeHtml(entry.customer_phone)}</small>
                </td>
                <td>
                    <span class="badge bg-info">${escapeHtml(entry.service_name)}</span>
                </td>
                <td>
                    <strong class="text-success">₹${formatNumber(entry.total_amount)}</strong>
                    <br><small class="text-muted">Reg: ₹${formatNumber(entry.registration_fee)}</small>
                </td>
                <td>
                    <span class="${statusClass}">
                        <i class="fas ${statusIcon} me-1"></i>${statusText}
                    </span>
                </td>
                <td>
                    <button class="btn btn-sm btn-outline-primary" onclick="viewServiceDetails(${entry.id})">
                        <i class="fas fa-eye me-1"></i>View
                    </button>
                </td>
            </tr>
        `;
    });
    
    tbody.innerHTML = html;
}

function updateLiveBadge() {
    const badge = document.getElementById('liveUpdateBadge');
    const now = new Date();
    const timeStr = now.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
    badge.innerHTML = `<i class="fas fa-sync-alt me-1"></i>Updated: ${timeStr}`;
}

function formatNumber(num) {
    return parseFloat(num || 0).toLocaleString('en-IN', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function viewServiceDetails(serviceId) {
    alert('View details for service #' + serviceId + '\n(Full modal implementation coming soon)');
}

// ==========================================
// INITIAL CHART SETUP (Server-side data)
// ==========================================
const initialDailyData = <?php echo json_encode($dailyTrend); ?>;
const initialServiceData = <?php echo json_encode($serviceBreakdown); ?>;

// Profit & Loss Line Chart
const ctx1 = document.getElementById('profitLossChart').getContext('2d');
profitLossChart = new Chart(ctx1, {
    type: 'line',
    data: {
        labels: initialDailyData.map(d => {
            const date = new Date(d.date);
            return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
        }),
        datasets: [{
            label: 'Income',
            data: initialDailyData.map(d => parseFloat(d.daily_income || 0)),
            borderColor: '#28a745',
            backgroundColor: 'rgba(40, 167, 69, 0.1)',
            borderWidth: 2,
            fill: true,
            tension: 0.4
        }, {
            label: 'Expenses',
            data: initialDailyData.map(d => parseFloat(d.estimated_expense || 0)),
            borderColor: '#dc3545',
            backgroundColor: 'rgba(220, 53, 69, 0.1)',
            borderWidth: 2,
            fill: true,
            tension: 0.4
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'top',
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

// Services Pie Chart
const ctx2 = document.getElementById('servicesPieChart').getContext('2d');
servicesPieChart = new Chart(ctx2, {
    type: 'pie',
    data: {
        labels: initialServiceData.map(s => s.service_name),
        datasets: [{
            data: initialServiceData.map(s => parseFloat(s.percentage || 0)),
            backgroundColor: [
                '#667eea', '#764ba2', '#f093fb', '#f5576c',
                '#4facfe', '#00f2fe', '#43e97b', '#fa709a'
            ],
            borderWidth: 2,
            borderColor: '#fff'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom',
                labels: {
                    boxWidth: 12,
                    padding: 10,
                    font: {
                        size: 11
                    }
                }
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        return context.label + ': ' + context.parsed + '%';
                    }
                }
            }
        }
    }
});
</script>
