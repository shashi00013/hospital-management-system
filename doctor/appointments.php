<?php
// doctor/appointments.php
// Worklist of patient visits assigned to this doctor, with approval and complete buttons

$page_title = "My Appointments";
$active_page = "appointments";

require_once '../includes/auth.php';
check_role(['doctor']);
require_once '../config/db.php';

$doctor_id = $_SESSION['doctor_id'] ?? 0;
if ($doctor_id <= 0) {
    die("Invalid doctor session profile. Contact Administrator.");
}

// Pagination setup
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Filter Parameters
$status_filter = sanitize($_GET['status'] ?? '');
$search_date = sanitize($_GET['date'] ?? '');

// Build Query
$query = "
    SELECT a.*, u.name AS patient_name, p.phone AS patient_phone, p.gender, p.age 
    FROM appointments a 
    JOIN patients p ON a.patient_id = p.id 
    JOIN users u ON p.user_id = u.id 
    WHERE a.doctor_id = ?
";
$count_query = "
    SELECT COUNT(*) 
    FROM appointments a 
    JOIN patients p ON a.patient_id = p.id 
    JOIN users u ON p.user_id = u.id 
    WHERE a.doctor_id = ?
";
$params = [$doctor_id];

if (!empty($status_filter)) {
    $query .= " AND a.status = ?";
    $count_query .= " AND a.status = ?";
    $params[] = $status_filter;
}

if (!empty($search_date)) {
    $query .= " AND a.appointment_date = ?";
    $count_query .= " AND a.appointment_date = ?";
    $params[] = $search_date;
}

$query .= " ORDER BY a.appointment_date DESC, a.appointment_time DESC LIMIT $limit OFFSET $offset";

// Execute
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$appointments = $stmt->fetchAll();

$cnt_stmt = $pdo->prepare($count_query);
$cnt_stmt->execute([$doctor_id]); // Wait, the params list needs all bound values! Let's correct the parameters.
// The count query count uses the same filters so we should execute it with $params!
// Let's execute count query with $params.
$cnt_stmt = $pdo->prepare($count_query);
$cnt_stmt->execute($params);
$total_records = $cnt_stmt->fetchColumn();
$total_pages = ceil($total_records / $limit);

include '../includes/header.php';
?>

<h3 class="mb-4 fw-bold text-primary"><i class="bi bi-calendar-check"></i> Assigned Appointments</h3>

<!-- Search & Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="appointments.php" class="row g-2">
            <div class="col-md-5">
                <select class="form-select" name="status">
                    <option value="">All Statuses</option>
                    <option value="Pending" <?php echo $status_filter === 'Pending' ? 'selected' : ''; ?>>Pending Approval</option>
                    <option value="Approved" <?php echo $status_filter === 'Approved' ? 'selected' : ''; ?>>Approved Visits</option>
                    <option value="Rejected" <?php echo $status_filter === 'Rejected' ? 'selected' : ''; ?>>Rejected Visits</option>
                    <option value="Completed" <?php echo $status_filter === 'Completed' ? 'selected' : ''; ?>>Completed Visits</option>
                </select>
            </div>
            <div class="col-md-5">
                <input type="date" class="form-control" name="date" value="<?php echo sanitize($search_date); ?>" placeholder="Date select">
            </div>
            <div class="col-md-2 d-grid">
                <button type="submit" class="btn btn-outline-primary"><i class="bi bi-funnel"></i> Filter</button>
            </div>
        </form>
    </div>
</div>

<!-- Appointments List -->
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Patient Profile</th>
                        <th>Age / Gender</th>
                        <th>Scheduled Date</th>
                        <th>Time Slot</th>
                        <th>Booking Status</th>
                        <th class="pe-4 text-end">Work Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($appointments)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-custom-muted">No appointments found matching filters.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($appointments as $app): ?>
                            <tr id="row-<?php echo $app['id']; ?>">
                                <td class="ps-4">
                                    <div class="fw-bold text-primary"><?php echo sanitize($app['patient_name']); ?></div>
                                    <small class="text-custom-muted">Phone: <?php echo sanitize($app['patient_phone']); ?></small>
                                </td>
                                <td><?php echo sanitize($app['age']); ?> Yrs / <?php echo sanitize($app['gender']); ?></td>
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
                                        <!-- Actions -->
                                        <?php if ($app['status'] === 'Pending'): ?>
                                            <button type="button" class="btn btn-outline-info" 
                                                    onclick="updateAppointmentStatus(<?php echo $app['id']; ?>, 'Approved', 'row-<?php echo $app['id']; ?>')" 
                                                    title="Approve Request">
                                                <i class="bi bi-check-circle"></i> Approve
                                            </button>
                                            <button type="button" class="btn btn-outline-danger" 
                                                    onclick="updateAppointmentStatus(<?php echo $app['id']; ?>, 'Rejected', 'row-<?php echo $app['id']; ?>')" 
                                                    title="Reject Request">
                                                <i class="bi bi-x-circle"></i> Reject
                                            </button>
                                        <?php elseif ($app['status'] === 'Approved'): ?>
                                            <a href="prescriptions.php?action=create&appointment_id=<?php echo $app['id']; ?>" class="btn btn-success">
                                                <i class="bi bi-file-earmark-medical"></i> Diagnose & Prescribe
                                            </a>
                                            <button type="button" class="btn btn-outline-danger" 
                                                    onclick="updateAppointmentStatus(<?php echo $app['id']; ?>, 'Rejected', 'row-<?php echo $app['id']; ?>')" 
                                                    title="Cancel Approved Appointment">
                                                <i class="bi bi-x-circle"></i> Cancel
                                            </button>
                                        <?php elseif ($app['status'] === 'Completed'): ?>
                                            <span class="text-success small fw-semibold"><i class="bi bi-check-all"></i> Prescribed</span>
                                        <?php else: ?>
                                            <span class="text-danger small fw-semibold"><i class="bi bi-x-octagon"></i> Cancelled</span>
                                        <?php endif; ?>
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
    <nav class="mt-3">
        <ul class="pagination justify-content-center">
            <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                <a class="page-link" href="appointments.php?page=<?php echo $page - 1; ?>&status=<?php echo urlencode($status_filter); ?>&date=<?php echo urlencode($search_date); ?>">Previous</a>
            </li>
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <li class="page-item <?php echo $page == $i ? 'active' : ''; ?>">
                    <a class="page-link" href="appointments.php?page=<?php echo $i; ?>&status=<?php echo urlencode($status_filter); ?>&date=<?php echo urlencode($search_date); ?>"><?php echo $i; ?></a>
                </li>
            <?php endfor; ?>
            <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                <a class="page-link" href="appointments.php?page=<?php echo $page + 1; ?>&status=<?php echo urlencode($status_filter); ?>&date=<?php echo urlencode($search_date); ?>">Next</a>
            </li>
        </ul>
    </nav>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
