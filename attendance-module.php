<?php
// Staff Attendance Module - Daily attendance tracking system
// Integrated with SDW Admin Panel

require_once '../config/database.php';
$db = Database::getInstance()->getConnection();

// Get selected date
$selectedDate = $_GET['date'] ?? date('Y-m-d');

// Handle AJAX save request
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'save_attendance') {
    header('Content-Type: application/json');
    
    try {
        $attendanceData = json_decode($_POST['attendance_data'], true);
        $savedCount = 0;
        
        foreach($attendanceData as $record) {
            $adminId = intval($record['admin_id']);
            $date = $record['date'];
            $inTime = $record['in_time'] ?: null;
            $outTime = $record['out_time'] ?: null;
            $status = $record['status'];
            $workLoad = intval($record['work_load']);
            
            // Check if record exists
            $stmt = $db->prepare("SELECT id FROM staff_attendance WHERE admin_id = :admin_id AND attendance_date = :date");
            $stmt->execute([':admin_id' => $adminId, ':date' => $date]);
            $existing = $stmt->fetch();
            
            if($existing) {
                // Update existing record
                $stmt = $db->prepare("
                    UPDATE staff_attendance 
                    SET in_time = :in_time,
                        out_time = :out_time,
                        status = :status,
                        work_load_percentage = :work_load,
                        updated_at = NOW()
                    WHERE admin_id = :admin_id AND attendance_date = :date
                ");
            } else {
                // Insert new record
                $stmt = $db->prepare("
                    INSERT INTO staff_attendance 
                    (admin_id, attendance_date, in_time, out_time, status, work_load_percentage, created_at, updated_at)
                    VALUES 
                    (:admin_id, :date, :in_time, :out_time, :status, :work_load, NOW(), NOW())
                ");
            }
            
            $stmt->execute([
                ':admin_id' => $adminId,
                ':date' => $date,
                ':in_time' => $inTime,
                ':out_time' => $outTime,
                ':status' => $status,
                ':work_load' => $workLoad
            ]);
            
            $savedCount++;
        }
        
        echo json_encode(['success' => true, 'message' => "Attendance saved for {$savedCount} staff members"]);
        exit;
        
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        exit;
    }
}

// Fetch all active staff
try {
    $stmt = $db->query("
        SELECT id, full_name, role, phone, email
        FROM admins
        WHERE status = 'active'
        ORDER BY 
            CASE role 
                WHEN 'super_admin' THEN 1 
                WHEN 'admin' THEN 2 
                ELSE 3 
            END,
            full_name ASC
    ");
    $staffList = $stmt->fetchAll();
    
    // Fetch attendance for selected date
    $stmt = $db->prepare("
        SELECT admin_id, in_time, out_time, status, work_load_percentage
        FROM staff_attendance
        WHERE attendance_date = :date
    ");
    $stmt->execute([':date' => $selectedDate]);
    $attendanceRecords = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    // Build attendance data array
    $attendanceData = [];
    foreach($staffList as $staff) {
        $recordKey = $staff['id'];
        $attendance = null;
        
        // Find matching attendance record
        foreach($attendanceRecords as $att) {
            if($att['admin_id'] == $staff['id']) {
                $attendance = $att;
                break;
            }
        }
        
        $attendanceData[] = [
            'id' => $staff['id'],
            'name' => $staff['full_name'],
            'role' => ucfirst(str_replace('_', ' ', $staff['role'])),
            'phone' => $staff['phone'],
            'email' => $staff['email'],
            'in_time' => $attendance ? substr($attendance['in_time'], 0, 5) : null,
            'out_time' => $attendance ? substr($attendance['out_time'], 0, 5) : null,
            'status' => $attendance ? $attendance['status'] : 'Absent',
            'work_load' => $attendance ? $attendance['work_load_percentage'] : 0
        ];
    }
    
    // Calculate statistics
    $totalStaff = count($attendanceData);
    $presentCount = count(array_filter($attendanceData, fn($s) => $s['status'] == 'Present' || $s['status'] == 'Late'));
    $absentCount = count(array_filter($attendanceData, fn($s) => $s['status'] == 'Absent'));
    $leaveCount = count(array_filter($attendanceData, fn($s) => $s['status'] == 'Leave'));
    $avgWorkLoad = $totalStaff > 0 ? round(array_sum(array_column($attendanceData, 'work_load')) / $totalStaff) : 0;
    
} catch(PDOException $e) {
    $attendanceData = [];
    $totalStaff = 0;
    $presentCount = 0;
    $absentCount = 0;
    $leaveCount = 0;
    $avgWorkLoad = 0;
}
?>

<!-- Company Info Banner -->
<div class="bg-gradient-to-r from-indigo-600 to-blue-600 p-4 rounded-lg text-white mb-4" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
    <div class="row align-items-center">
        <div class="col-md-8">
            <h5 class="mb-1"><i class="fas fa-calendar-check me-2"></i>Daily Attendance</h5>
            <p class="mb-0 small">Track staff attendance and work performance</p>
        </div>
        <div class="col-md-4 text-end">
            <span class="badge bg-light text-dark">
                <?php echo date('l, F d, Y', strtotime($selectedDate)); ?>
            </span>
        </div>
    </div>
</div>

<!-- Date Picker & Actions -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="" class="row g-3 align-items-end">
            <input type="hidden" name="module" value="attendance">
            <div class="col-md-4">
                <label class="form-label fw-bold">Select Date</label>
                <input type="date" name="date" class="form-control" value="<?php echo htmlspecialchars($selectedDate); ?>" id="datePicker">
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-outline-primary w-100">
                    <i class="fas fa-search me-2"></i>View Attendance
                </button>
            </div>
            <div class="col-md-4">
                <button type="button" class="btn btn-primary w-100 shadow-sm" onclick="saveAttendance()">
                    <i class="fas fa-save me-2"></i>Save All
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card border-primary h-100">
            <div class="card-body text-center p-3">
                <i class="fas fa-users fa-2x text-primary mb-2"></i>
                <h6 class="text-muted mb-1">Total Staff</h6>
                <h3 class="mb-0 text-primary" id="totalCount"><?php echo $totalStaff; ?></h3>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card border-success h-100">
            <div class="card-body text-center p-3">
                <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                <h6 class="text-muted mb-1">Present</h6>
                <h3 class="mb-0 text-success" id="presentCount"><?php echo $presentCount; ?></h3>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card border-danger h-100">
            <div class="card-body text-center p-3">
                <i class="fas fa-times-circle fa-2x text-danger mb-2"></i>
                <h6 class="text-muted mb-1">Absent</h6>
                <h3 class="mb-0 text-danger" id="absentCount"><?php echo $absentCount; ?></h3>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card border-info h-100">
            <div class="card-body text-center p-3">
                <i class="fas fa-chart-line fa-2x text-info mb-2"></i>
                <h6 class="text-muted mb-1">Avg Work Load</h6>
                <h3 class="mb-0 text-info" id="avgWorkLoad"><?php echo $avgWorkLoad; ?>%</h3>
            </div>
        </div>
    </div>
</div>

<!-- Attendance Table -->
<div class="card">
    <div class="card-header bg-light">
        <h6 class="mb-0"><i class="fas fa-list me-2 text-primary"></i>Staff Attendance Records</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0 attendance-table">
                <thead class="table-light">
                    <tr>
                        <th>Staff Member</th>
                        <th>In Time</th>
                        <th>Out Time</th>
                        <th>Status</th>
                        <th>Work Load (%)</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody id="staffList">
                    <?php if(empty($attendanceData)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">
                            <i class="fas fa-users-slash fa-3x mb-2 d-block"></i>
                            No staff members found
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach($attendanceData as $index => $staff): ?>
                    <tr data-staff-id="<?php echo $staff['id']; ?>">
                        <td>
                            <div class="d-flex align-items-center">
                                <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($staff['name']); ?>&background=random&size=40" 
                                     class="staff-avatar me-3 rounded-circle">
                                <div>
                                    <div class="fw-bold"><?php echo htmlspecialchars($staff['name']); ?></div>
                                    <small class="text-muted"><?php echo htmlspecialchars($staff['role']); ?></small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <input type="time" 
                                   class="form-control form-control-sm border-0 in-time" 
                                   value="<?php echo $staff['in_time'] ? date('H:i', strtotime($staff['in_time'])) : ''; ?>"
                                   data-original="<?php echo $staff['in_time'] ?? ''; ?>">
                        </td>
                        <td>
                            <input type="time" 
                                   class="form-control form-control-sm border-0 out-time"
                                   value="<?php echo $staff['out_time'] ? date('H:i', strtotime($staff['out_time'])) : ''; ?>"
                                   data-original="<?php echo $staff['out_time'] ?? ''; ?>">
                        </td>
                        <td>
                            <select class="form-select status-select" onchange="updateSummary()">
                                <option value="Present" <?php echo $staff['status'] == 'Present' ? 'selected' : ''; ?>>Present</option>
                                <option value="Absent" <?php echo $staff['status'] == 'Absent' ? 'selected' : ''; ?>>Absent</option>
                                <option value="Late" <?php echo $staff['status'] == 'Late' ? 'selected' : ''; ?>>Late</option>
                                <option value="Leave" <?php echo $staff['status'] == 'Leave' ? 'selected' : ''; ?>>Leave</option>
                            </select>
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <input type="range" 
                                       class="form-range work-load-slider" 
                                       min="0" 
                                       max="100" 
                                       value="<?php echo $staff['work_load']; ?>"
                                       oninput="document.getElementById('wl-<?php echo $index; ?>').innerText = this.value + '%'">
                                <span id="wl-<?php echo $index; ?>" class="badge bg-light text-dark"><?php echo $staff['work_load']; ?>%</span>
                            </div>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-light text-primary" title="Edit Details">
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
</div>

<style>
.staff-avatar {
    width: 40px;
    height: 40px;
    object-fit: cover;
}

.attendance-table th {
    background: #f8fafc;
    font-weight: 600;
    font-size: 13px;
    color: #64748b;
    text-transform: uppercase;
}

.status-select {
    border-radius: 20px;
    padding: 2px 10px;
    font-size: 13px;
    border: 1px solid #e2e8f0;
}

.work-load-slider {
    width: 100px;
}
</style>

<script>
// ==========================================
// LIVE ATTENDANCE UPDATES
// ==========================================
let attendanceRefreshInterval;

// Set current date display
document.addEventListener('DOMContentLoaded', function() {
    const currentDate = new Date('<?php echo $selectedDate; ?>');
    document.getElementById('currentDateDisplay')?.innerText = currentDate.toDateString();
    
    // Start live updates
    startLiveAttendanceUpdates();
});

function startLiveAttendanceUpdates() {
    // Load immediately
    loadLiveAttendance();
    
    // Refresh every 10 seconds
    attendanceRefreshInterval = setInterval(loadLiveAttendance, 10000);
}

function loadLiveAttendance() {
    // Only refresh if on today's date (avoid refreshing historical data)
    const today = new Date().toISOString().split('T')[0];
    const selectedDate = '<?php echo $selectedDate; ?>';
    
    if(selectedDate === today) {
        fetch('../api/get-live-attendance.php?date=' + selectedDate)
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                updateAttendanceTable(data.attendance);
                updateStatistics(data.stats);
                updateLastRefreshTime();
            }
        })
        .catch(error => console.error('Live attendance error:', error));
    }
}

function updateAttendanceTable(attendanceData) {
    const tbody = document.getElementById('staffList');
    
    if(!attendanceData || attendanceData.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="6" class="text-center py-4 text-muted">
                    <i class="fas fa-users-slash fa-3x mb-2 d-block"></i>
                    No staff members found
                </td>
            </tr>
        `;
        return;
    }
    
    let html = '';
    attendanceData.forEach((staff, index) => {
        const inTimeValue = staff.in_time ? staff.in_time.substring(0, 5) : '';
        const outTimeValue = staff.out_time ? staff.out_time.substring(0, 5) : '';
        
        html += `
        <tr data-staff-id="${staff.id}">
            <td>
                <div class="d-flex align-items-center">
                    <img src="https://ui-avatars.com/api/?name=${encodeURIComponent(staff.name)}&background=random&size=40" 
                         class="staff-avatar me-3 rounded-circle">
                    <div>
                        <div class="fw-bold">${escapeHtml(staff.name)}</div>
                        <small class="text-muted">${escapeHtml(staff.role)}</small>
                    </div>
                </div>
            </td>
            <td>
                <input type="time" 
                       class="form-control form-control-sm border-0 in-time" 
                       value="${inTimeValue}"
                       data-original="${staff.in_time || ''}">
            </td>
            <td>
                <input type="time" 
                       class="form-control form-control-sm border-0 out-time"
                       value="${outTimeValue}"
                       data-original="${staff.out_time || ''}">
            </td>
            <td>
                <select class="form-select status-select" onchange="updateSummary()">
                    <option value="Present" ${staff.status == 'Present' ? 'selected' : ''}>Present</option>
                    <option value="Absent" ${staff.status == 'Absent' ? 'selected' : ''}>Absent</option>
                    <option value="Late" ${staff.status == 'Late' ? 'selected' : ''}>Late</option>
                    <option value="Leave" ${staff.status == 'Leave' ? 'selected' : ''}>Leave</option>
                </select>
            </td>
            <td>
                <div class="d-flex align-items-center gap-2">
                    <input type="range" 
                           class="form-range work-load-slider" 
                           min="0" 
                           max="100" 
                           value="${staff.work_load}"
                           oninput="document.getElementById('wl-${index}').innerText = this.value + '%'">
                    <span id="wl-${index}" class="badge bg-light text-dark">${staff.work_load}%</span>
                </div>
            </td>
            <td>
                <button class="btn btn-sm btn-light text-primary" title="Edit Details">
                    <i class="fas fa-edit"></i>
                </button>
            </td>
        </tr>`;
    });
    
    tbody.innerHTML = html;
}

function updateStatistics(stats) {
    document.getElementById('totalCount').innerText = stats.total_staff;
    document.getElementById('presentCount').innerText = stats.present_count;
    document.getElementById('absentCount').innerText = stats.absent_count;
    document.getElementById('avgWorkLoad').innerText = stats.avg_work_load + '%';
}

function updateLastRefreshTime() {
    // Optional: Add a small indicator showing last refresh time
    const now = new Date();
    const timeStr = now.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
    console.log('Attendance updated at: ' + timeStr);
}

function updateSummary() {
    const selects = document.querySelectorAll('.status-select');
    let present = 0;
    let absent = 0;
    
    selects.forEach(sel => {
        if(sel.value === "Present" || sel.value === "Late") present++;
        if(sel.value === "Absent") absent++;
    });
    
    document.getElementById('presentCount').innerText = present;
    document.getElementById('absentCount').innerText = absent;
}

function saveAttendance() {
    const rows = document.querySelectorAll('#staffList tr[data-staff-id]');
    const attendanceData = [];
    
    rows.forEach(row => {
        const staffId = row.getAttribute('data-staff-id');
        const inTime = row.querySelector('.in-time').value;
        const outTime = row.querySelector('.out-time').value;
        const status = row.querySelector('.status-select').value;
        const workLoad = row.querySelector('.work-load-slider').value;
        
        attendanceData.push({
            admin_id: staffId,
            date: '<?php echo $selectedDate; ?>',
            in_time: inTime,
            out_time: outTime,
            status: status,
            work_load: workLoad
        });
    });
    
    if(attendanceData.length === 0) {
        alert('No attendance data to save');
        return;
    }
    
    const formData = new FormData();
    formData.append('action', 'save_attendance');
    formData.append('attendance_data', JSON.stringify(attendanceData));
    
    fetch('admin/attendance-module.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            alert(data.message);
            // Reload after save to get fresh data
            loadLiveAttendance();
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        alert('An error occurred. Please try again.');
        console.error(error);
    });
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
</script>
