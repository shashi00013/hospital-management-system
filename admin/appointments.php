<?php
// admin/appointments.php
// Centralized scheduler board allowing admins to review, approve, reject, or complete patient bookings

$page_title = "Manage Appointments";
$active_page = "appointments";

require_once '../includes/auth.php';
check_role(['admin']);
require_once '../config/db.php';

// Fetch all doctors for search filters
$doctors_list = $pdo->query("SELECT d.id, u.name FROM doctors d JOIN users u ON d.user_id = u.id ORDER BY u.name ASC")->fetchAll();

// Pagination setup
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Read filter parameters
$status_filter = sanitize($_GET['status'] ?? '');
$doctor_filter = isset($_GET['doctor_id']) ? (int)$_GET['doctor_id'] : 0;
$start_date = sanitize($_GET['start_date'] ?? '');
$end_date = sanitize($_GET['end_date'] ?? '');

// Build Dynamic SQL Query
$query = "
    SELECT a.*, 
           up.name AS patient_name, p.phone AS patient_phone, 
           ud.name AS doctor_name, d.specialization 
    FROM appointments a 
    JOIN patients p ON a.patient_id = p.id 
    JOIN users up ON p.user_id = up.id 
    JOIN doctors d ON a.doctor_id = d.id 
    JOIN users ud ON d.user_id = ud.id 
    WHERE 1=1
";
$count_query = "
    SELECT COUNT(*) 
    FROM appointments a 
    JOIN patients p ON a.patient_id = p.id 
    JOIN users up ON p.user_id = up.id 
    JOIN doctors d ON a.doctor_id = d.id 
    JOIN users ud ON d.user_id = ud.id 
    WHERE 1=1
";
$params = [];

if (!empty($status_filter)) {
    $query .= " AND a.status = ?";
    $count_query .= " AND a.status = ?";
    $params[] = $status_filter;
}

if ($doctor_filter > 0) {
    $query .= " AND a.doctor_id = ?";
    $count_query .= " AND a.doctor_id = ?";
    $params[] = $doctor_filter;
}

if (!empty($start_date)) {
    $query .= " AND a.appointment_date >= ?";
    $count_query .= " AND a.appointment_date >= ?";
    $params[] = $start_date;
}

if (!empty($end_date)) {
    $query .= " AND a.appointment_date <= ?";
    $count_query .= " AND a.appointment_date <= ?";
    $params[] = $end_date;
}

// Order appointments (newest appointments first)
$query .= " ORDER BY a.appointment_date DESC, a.appointment_time DESC LIMIT $limit OFFSET $offset";

// Execute
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$appointments = $stmt->fetchAll();

$cnt_stmt = $pdo->prepare($count_query);
$cnt_stmt->execute($params);
$total_records = $cnt_stmt->fetchColumn();
$total_pages = ceil($total_records / $limit);

include '../includes/header.php';
?>

<h3 class="mb-4 fw-bold text-primary"><i class="bi bi-calendar-check"></i> Appointment Scheduling Board</h3>

<!-- Advanced Search and Filters Panel -->
<div class="card mb-4">
    <div class="card-header"><i class="bi bi-funnel"></i> Filters & Search Parameters</div>
    <div class="card-body">
        <form method="GET" action="appointments.php" class="row g-3">
            <!-- Filter by Status -->
            <div class="col-md-3">
                <label for="status" class="form-label small fw-semibold">Booking Status</label>
                <select class="form-select form-select-sm" id="status" name="status">
                    <option value="">All Statuses</option>
                    <option value="Pending" <?php echo $status_filter === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="Approved" <?php echo $status_filter === 'Approved' ? 'selected' : ''; ?>>Approved</option>
                    <option value="Rejected" <?php echo $status_filter === 'Rejected' ? 'selected' : ''; ?>>Rejected</option>
                    <option value="Completed" <?php echo $status_filter === 'Completed' ? 'selected' : ''; ?>>Completed</option>
                </select>
            </div>

            <!-- Filter by Doctor -->
            <div class="col-md-3">
                <label for="doctor_id" class="form-label small fw-semibold">Assigned Doctor</label>
                <select class="form-select form-select-sm" id="doctor_id" name="doctor_id">
                    <option value="0">All Doctors</option>
                    <?php foreach ($doctors_list as $doc): ?>
                        <option value="<?php echo $doc['id']; ?>" <?php echo $doctor_filter === (int)$doc['id'] ? 'selected' : ''; ?>>
                            <?php echo sanitize($doc['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Filter by Start Date -->
            <div class="col-md-3">
                <label for="start_date" class="form-label small fw-semibold">From Date</label>
                <input type="date" class="form-control form-control-sm" id="start_date" name="start_date" value="<?php echo sanitize($start_date); ?>">
            </div>

            <!-- Filter by End Date -->
            <div class="col-md-3">
                <label for="end_date" class="form-label small fw-semibold">To Date</label>
                <input type="date" class="form-control form-control-sm" id="end_date" name="end_date" value="<?php echo sanitize($end_date); ?>">
            </div>

            <div class="col-12 d-flex justify-content-end gap-2">
                <a href="appointments.php" class="btn btn-sm btn-outline-secondary">Reset Filters</a>
                <button type="submit" class="btn btn-sm btn-primary px-4"><i class="bi bi-search"></i> Apply Filters</button>
            </div>
        </form>
    </div>
</div>

<!-- Appointments Board Listing -->
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Patient Details</th>
                        <th>Assigned Specialist</th>
                        <th>Scheduled Date</th>
                        <th>Scheduled Time</th>
                        <th>Booking Status</th>
                        <th class="pe-4 text-end">Update Status Options</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($appointments)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-custom-muted">No appointments match selected parameters.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($appointments as $app): ?>
                            <tr id="row-<?php echo $app['id']; ?>">
                                <td class="ps-4">
                                    <div class="fw-bold"><?php echo sanitize($app['patient_name']); ?></div>
                                    <small class="text-custom-muted">Phone: <?php echo sanitize($app['patient_phone']); ?></small>
                                </td>
                                <td>
                                    <div class="fw-semibold text-primary"><?php echo sanitize($app['doctor_name']); ?></div>
                                    <small class="text-custom-muted"><?php echo sanitize($app['specialization']); ?></small>
                                </td>
                                <td><?php echo format_date($app['appointment_date']); ?></td>
                                <td><?php echo format_time($app['appointment_time']); ?></td>
                                <td>
                                    <span id="badge-<?php echo $app['id']; ?>" class="badge <?php 
                                        if($app['status'] === 'Pending') echo 'bg-warning text-dark';
                                        elseif($app['status'] === 'Approved') echo 'bg-info text-white';
                                        elseif($app['status'] === 'Completed') echo 'bg-success';
                                        else echo 'bg-danger';
                                    ?>">
                                        <?php echo sanitize($app['status']); ?>
                                    </span>
                                </td>
                                <td class="pe-4 text-end">
                                    <div class="btn-group btn-group-sm" role="group">
                                        <button type="button" class="btn btn-outline-info" 
                                                onclick="updateAppointmentStatus(<?php echo $app['id']; ?>, 'Approved', 'row-<?php echo $app['id']; ?>')" 
                                                title="Approve Appointment"
                                                <?php echo $app['status'] === 'Approved' || $app['status'] === 'Completed' ? 'disabled' : ''; ?>>
                                            <i class="bi bi-check-circle"></i> Approve
                                        </button>
                                        <button type="button" class="btn btn-outline-danger" 
                                                onclick="updateAppointmentStatus(<?php echo $app['id']; ?>, 'Rejected', 'row-<?php echo $app['id']; ?>')" 
                                                title="Reject Appointment"
                                                <?php echo $app['status'] === 'Rejected' || $app['status'] === 'Completed' ? 'disabled' : ''; ?>>
                                            <i class="bi bi-x-circle"></i> Reject
                                        </button>
                                        <button type="button" class="btn btn-outline-success" 
                                                onclick="updateAppointmentStatus(<?php echo $app['id']; ?>, 'Completed', 'row-<?php echo $app['id']; ?>')" 
                                                title="Complete Appointment"
                                                <?php echo $app['status'] === 'Completed' || $app['status'] === 'Rejected' || $app['status'] === 'Pending' ? 'disabled' : ''; ?>>
                                            <i class="bi bi-check-all"></i> Complete
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Pagination Controls -->
<?php if ($total_pages > 1): ?>
    <nav class="mt-4">
        <ul class="pagination justify-content-center">
            <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                <a class="page-link" href="appointments.php?page=<?php echo $page - 1; ?>&status=<?php echo urlencode($status_filter); ?>&doctor_id=<?php echo $doctor_filter; ?>&start_date=<?php echo urlencode($start_date); ?>&end_date=<?php echo urlencode($end_date); ?>">Previous</a>
            </li>
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <li class="page-item <?php echo $page == $i ? 'active' : ''; ?>">
                    <a class="page-link" href="appointments.php?page=<?php echo $i; ?>&status=<?php echo urlencode($status_filter); ?>&doctor_id=<?php echo $doctor_filter; ?>&start_date=<?php echo urlencode($start_date); ?>&end_date=<?php echo urlencode($end_date); ?>"><?php echo $i; ?></a>
                </li>
            <?php endfor; ?>
            <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                <a class="page-link" href="appointments.php?page=<?php echo $page + 1; ?>&status=<?php echo urlencode($status_filter); ?>&doctor_id=<?php echo $doctor_filter; ?>&start_date=<?php echo urlencode($start_date); ?>&end_date=<?php echo urlencode($end_date); ?>">Next</a>
            </li>
        </ul>
    </nav>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
