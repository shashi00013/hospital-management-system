<?php
// admin/dashboard.php
// Central administration console with dynamic statistics, Chart.js plots, and audit trails

$page_title = "Admin Dashboard";
$active_page = "dashboard";

require_once '../includes/auth.php';
check_role(['admin']); // Restrict to admin role
require_once '../config/db.php';

try {
    // 1. Query Statistics Metrics
    $total_doctors = $pdo->query("SELECT COUNT(*) FROM doctors")->fetchColumn();
    $total_patients = $pdo->query("SELECT COUNT(*) FROM patients")->fetchColumn();
    $total_appointments = $pdo->query("SELECT COUNT(*) FROM appointments")->fetchColumn();
    $todays_appointments = $pdo->query("SELECT COUNT(*) FROM appointments WHERE appointment_date = CURDATE()")->fetchColumn();
    
    $completed_appointments = $pdo->query("SELECT COUNT(*) FROM appointments WHERE status = 'Completed'")->fetchColumn();
    $pending_appointments = $pdo->query("SELECT COUNT(*) FROM appointments WHERE status = 'Pending'")->fetchColumn();

    // 2. Query Monthly Appointments (Last 6 Months)
    $monthly_stmt = $pdo->query("
        SELECT DATE_FORMAT(appointment_date, '%b') AS month_label, COUNT(*) AS count 
        FROM appointments 
        WHERE appointment_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
        GROUP BY DATE_FORMAT(appointment_date, '%Y-%m'), DATE_FORMAT(appointment_date, '%b')
        ORDER BY DATE_FORMAT(appointment_date, '%Y-%m')
    ");
    $monthly_appointments = $monthly_stmt->fetchAll();

    // 3. Query Patient Growth (Last 6 Months)
    $growth_stmt = $pdo->query("
        SELECT DATE_FORMAT(created_at, '%b') AS month_label, COUNT(*) AS count 
        FROM users 
        WHERE role = 'patient' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
        GROUP BY DATE_FORMAT(created_at, '%Y-%m'), DATE_FORMAT(created_at, '%b')
        ORDER BY DATE_FORMAT(created_at, '%Y-%m')
    ");
    $patient_growth = $growth_stmt->fetchAll();

    // 4. Query Appointment Status Distribution
    $status_stmt = $pdo->query("SELECT status, COUNT(*) AS count FROM appointments GROUP BY status");
    $status_distribution = $status_stmt->fetchAll();

    // 5. Query Recent System Activities (Last 10 Logs)
    $logs_stmt = $pdo->query("
        SELECT l.*, u.name AS user_name, u.role AS user_role 
        FROM activity_logs l 
        LEFT JOIN users u ON l.user_id = u.id 
        ORDER BY l.created_at DESC 
        LIMIT 10
    ");
    $activity_logs = $logs_stmt->fetchAll();

} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

include '../includes/header.php';
?>

<h3 class="mb-4 fw-bold text-primary"><i class="bi bi-speedometer2"></i> Administrative Overview</h3>

<!-- Dashboard Cards -->
<div class="row">
    <!-- Total Doctors -->
    <div class="col-md-6 col-lg-3">
        <div class="card stat-card info p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-custom-muted text-uppercase small mb-1 fw-bold">Total Doctors</h6>
                    <h3 class="fw-bold m-0"><?php echo $total_doctors; ?></h3>
                </div>
                <div class="stat-icon text-info">
                    <i class="bi bi-heart-pulse"></i>
                </div>
            </div>
            <div class="mt-2 text-custom-muted small">
                <a href="doctors.php" class="text-decoration-none text-info">Manage Registry →</a>
            </div>
        </div>
    </div>

    <!-- Total Patients -->
    <div class="col-md-6 col-lg-3">
        <div class="card stat-card success p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-custom-muted text-uppercase small mb-1 fw-bold">Total Patients</h6>
                    <h3 class="fw-bold m-0"><?php echo $total_patients; ?></h3>
                </div>
                <div class="stat-icon text-success">
                    <i class="bi bi-people"></i>
                </div>
            </div>
            <div class="mt-2 text-custom-muted small">
                <a href="patients.php" class="text-decoration-none text-success">View Directory →</a>
            </div>
        </div>
    </div>

    <!-- Today's Appointments -->
    <div class="col-md-6 col-lg-3">
        <div class="card stat-card warning p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-custom-muted text-uppercase small mb-1 fw-bold">Today's Visits</h6>
                    <h3 class="fw-bold m-0"><?php echo $todays_appointments; ?></h3>
                </div>
                <div class="stat-icon text-warning">
                    <i class="bi bi-calendar2-event"></i>
                </div>
            </div>
            <div class="mt-2 text-custom-muted small">
                <a href="appointments.php" class="text-decoration-none text-warning">Manage Appointments →</a>
            </div>
        </div>
    </div>

    <!-- Pending Appointments -->
    <div class="col-md-6 col-lg-3">
        <div class="card stat-card danger p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-custom-muted text-uppercase small mb-1 fw-bold">Pending Booking</h6>
                    <h3 class="fw-bold m-0"><?php echo $pending_appointments; ?></h3>
                </div>
                <div class="stat-icon text-danger">
                    <i class="bi bi-hourglass-split"></i>
                </div>
            </div>
            <div class="mt-2 text-custom-muted small">
                <a href="appointments.php" class="text-decoration-none text-danger">Review Requests →</a>
            </div>
        </div>
    </div>
</div>

<!-- Charts Section -->
<div class="row mt-2">
    <!-- Monthly Appointments and Patient Growth -->
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-activity me-2"></i> Monthly Hospital Traffic & Patient Registrations</span>
            </div>
            <div class="card-body">
                <div style="position: relative; height: 320px;">
                    <canvas id="hospitalTrafficChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Appointment Status distribution -->
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <span><i class="bi bi-pie-chart me-2"></i> Appointment Statuses</span>
            </div>
            <div class="card-body">
                <div style="position: relative; height: 320px;" class="d-flex align-items-center justify-content-center">
                    <canvas id="statusChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent System Logs -->
<div class="row mt-2">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <span><i class="bi bi-clock-history me-2"></i> Recent Security & Activity Logs</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4">User</th>
                                <th>Role</th>
                                <th>Action Taken</th>
                                <th>Details</th>
                                <th>IP Address</th>
                                <th class="pe-4">Timestamp</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($activity_logs)): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-custom-muted">No activities logged yet.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($activity_logs as $log): ?>
                                    <tr>
                                        <td class="ps-4 fw-medium"><?php echo sanitize($log['user_name'] ?? 'System / Guest'); ?></td>
                                        <td>
                                            <span class="badge bg-light text-dark text-capitalize border border-secondary border-opacity-10">
                                                <?php echo sanitize($log['user_role'] ?? 'guest'); ?>
                                            </span>
                                        </td>
                                        <td><span class="fw-semibold text-primary"><?php echo sanitize($log['action']); ?></span></td>
                                        <td class="text-truncate" style="max-width: 250px;"><?php echo sanitize($log['details']); ?></td>
                                        <td><code><?php echo sanitize($log['ip_address']); ?></code></td>
                                        <td class="pe-4 text-custom-muted small"><?php echo format_date($log['created_at']) . ' ' . format_time($log['created_at']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Chart JS Initialization Script -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Prepare Data from PHP variables
    
    // Monthly Appointments Data
    const monthlyMonths = <?php echo json_encode(array_column($monthly_appointments, 'month_label')); ?>;
    const monthlyCounts = <?php echo json_encode(array_column($monthly_appointments, 'count')); ?>;
    
    // Patient Growth Data
    const growthMonths = <?php echo json_encode(array_column($patient_growth, 'month_label')); ?>;
    const growthCounts = <?php echo json_encode(array_column($patient_growth, 'count')); ?>;

    // Fallback data if DB is empty
    const trafficLabels = monthlyMonths.length > 0 ? monthlyMonths : ["Jan", "Feb", "Mar", "Apr", "May", "Jun"];
    const trafficVisits = monthlyCounts.length > 0 ? monthlyCounts : [12, 19, 3, 5, 2, 3];
    const trafficRegistrations = growthCounts.length > 0 ? growthCounts : [5, 10, 8, 15, 7, 12];

    // Status Doughnut Data
    const statusLabels = <?php echo json_encode(array_column($status_distribution, 'status')); ?>;
    const statusCounts = <?php echo json_encode(array_column($status_distribution, 'count')); ?>;
    
    const donutLabels = statusLabels.length > 0 ? statusLabels : ["Pending", "Approved", "Rejected", "Completed"];
    const donutCounts = statusCounts.length > 0 ? statusCounts : [2, 5, 1, 10];

    // Chart.js Configuration
    const trafficCtx = document.getElementById('hospitalTrafficChart').getContext('2d');
    new Chart(trafficCtx, {
        type: 'bar',
        data: {
            labels: trafficLabels,
            datasets: [
                {
                    label: 'Appointments Booked',
                    data: trafficVisits,
                    backgroundColor: 'rgba(13, 110, 253, 0.7)',
                    borderColor: 'rgba(13, 110, 253, 1)',
                    borderWidth: 1
                },
                {
                    label: 'New Patients Registered',
                    data: trafficRegistrations,
                    type: 'line',
                    borderColor: '#198754',
                    backgroundColor: 'transparent',
                    tension: 0.3,
                    borderWidth: 2,
                    pointBackgroundColor: '#198754'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0
                    }
                }
            }
        }
    });

    const statusCtx = document.getElementById('statusChart').getContext('2d');
    new Chart(statusCtx, {
        type: 'doughnut',
        data: {
            labels: donutLabels,
            datasets: [{
                data: donutCounts,
                backgroundColor: [
                    '#ffc107', // Pending - Warning
                    '#0dcaf0', // Approved - Info
                    '#dc3545', // Rejected - Danger
                    '#198754'  // Completed - Success
                ],
                hoverOffset: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
});
</script>

<?php include '../includes/footer.php'; ?>
