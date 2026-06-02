<?php
// doctor/dashboard.php
// Workstation dashboard for doctors listing today's statistics, availability configurations, and upcoming visits

$page_title = "Doctor Dashboard";
$active_page = "dashboard";

require_once '../includes/auth.php';
check_role(['doctor']); // Restrict to doctors
require_once '../config/db.php';

$doctor_id = $_SESSION['doctor_id'] ?? 0;
$user_id = $_SESSION['user_id'];

if ($doctor_id <= 0) {
    die("Invalid doctor session profile. Please contact administrator.");
}

// === HANDLE QUICK AVAILABILITY UPDATE ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_availability'])) {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        set_alert('danger', 'Security check failed.');
    } else {
        $availability_text = trim($_POST['availability'] ?? '');
        try {
            $stmt = $pdo->prepare("UPDATE doctors SET availability = ? WHERE id = ?");
            $stmt->execute([$availability_text, $doctor_id]);
            log_activity($pdo, $user_id, "Availability Configuration", "Doctor modified availability: " . $availability_text);
            set_alert('success', 'Your weekly availability hours have been updated.');
        } catch (Exception $e) {
            set_alert('danger', 'Error updating availability: ' . $e->getMessage());
        }
    }
    header("Location: dashboard.php");
    exit;
}

try {
    // 1. Query Statistics for this specific doctor
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND appointment_date = CURDATE()");
    $stmt->execute([$doctor_id]);
    $todays_count = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND status = 'Pending'");
    $stmt->execute([$doctor_id]);
    $pending_count = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND status = 'Completed'");
    $stmt->execute([$doctor_id]);
    $completed_count = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(DISTINCT patient_id) FROM appointments WHERE doctor_id = ?");
    $stmt->execute([$doctor_id]);
    $patient_count = $stmt->fetchColumn();

    // 2. Query Doctor Availability info
    $stmt = $pdo->prepare("SELECT availability FROM doctors WHERE id = ?");
    $stmt->execute([$doctor_id]);
    $availability = $stmt->fetchColumn();

    // 3. Query Upcoming Appointments (Today & Future, limit to 5)
    $stmt = $pdo->prepare("
        SELECT a.*, u.name AS patient_name, p.age, p.gender, p.blood_group, p.phone 
        FROM appointments a 
        JOIN patients p ON a.patient_id = p.id 
        JOIN users u ON p.user_id = u.id 
        WHERE a.doctor_id = ? AND a.appointment_date >= CURDATE() AND a.status != 'Completed' AND a.status != 'Rejected'
        ORDER BY a.appointment_date ASC, a.appointment_time ASC 
        LIMIT 5
    ");
    $stmt->execute([$doctor_id]);
    $upcoming_visits = $stmt->fetchAll();

} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

include '../includes/header.php';
?>

<div class="row mb-4 align-items-center">
    <div class="col-md-8">
        <h3 class="fw-bold text-primary m-0"><i class="bi bi-person-workspace"></i> Physician Workstation</h3>
        <p class="text-custom-muted m-0">Review patient visits, approve schedule requests, and issue medical prescriptions.</p>
    </div>
    <!-- Quick Availability Banner -->
    <div class="col-md-4 text-md-end mt-2 mt-md-0">
        <div class="badge bg-primary bg-opacity-10 text-primary p-2 text-wrap">
            <i class="bi bi-clock-history"></i> Current Hours: <?php echo sanitize($availability ?: 'Not Set'); ?>
        </div>
    </div>
</div>

<!-- Stats Indicators -->
<div class="row">
    <!-- Today's Visits -->
    <div class="col-md-6 col-lg-3">
        <div class="card stat-card info p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-custom-muted text-uppercase small mb-1 fw-bold">Today's Visits</h6>
                    <h3 class="fw-bold m-0"><?php echo $todays_count; ?></h3>
                </div>
                <div class="stat-icon text-info">
                    <i class="bi bi-calendar-event"></i>
                </div>
            </div>
            <div class="mt-2 small">
                <a href="appointments.php" class="text-decoration-none text-info">View Appointments →</a>
            </div>
        </div>
    </div>

    <!-- Pending Bookings -->
    <div class="col-md-6 col-lg-3">
        <div class="card stat-card warning p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-custom-muted text-uppercase small mb-1 fw-bold">Pending Booking</h6>
                    <h3 class="fw-bold m-0"><?php echo $pending_count; ?></h3>
                </div>
                <div class="stat-icon text-warning">
                    <i class="bi bi-hourglass-split"></i>
                </div>
            </div>
            <div class="mt-2 small">
                <a href="appointments.php" class="text-decoration-none text-warning">Process Approvals →</a>
            </div>
        </div>
    </div>

    <!-- Completed Visits -->
    <div class="col-md-6 col-lg-3">
        <div class="card stat-card success p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-custom-muted text-uppercase small mb-1 fw-bold">Completed Visits</h6>
                    <h3 class="fw-bold m-0"><?php echo $completed_count; ?></h3>
                </div>
                <div class="stat-icon text-success">
                    <i class="bi bi-check2-square"></i>
                </div>
            </div>
            <div class="mt-2 small">
                <span class="text-success small">Successful Patients Treated</span>
            </div>
        </div>
    </div>

    <!-- Total Patients Scoped -->
    <div class="col-md-6 col-lg-3">
        <div class="card stat-card primary p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-custom-muted text-uppercase small mb-1 fw-bold">My Patients</h6>
                    <h3 class="fw-bold m-0"><?php echo $patient_count; ?></h3>
                </div>
                <div class="stat-icon text-primary">
                    <i class="bi bi-people"></i>
                </div>
            </div>
            <div class="mt-2 small">
                <a href="patients.php" class="text-decoration-none text-primary">Browse Patient files →</a>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Left column: Upcoming appointments -->
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><i class="bi bi-calendar-range"></i> Upcoming Scheduled Visits (Next 5)</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-3">Patient Name</th>
                                <th>Age/Gender</th>
                                <th>Blood Group</th>
                                <th>Date & Time</th>
                                <th>Status</th>
                                <th class="pe-3 text-end">Options</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($upcoming_visits)): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-custom-muted">No upcoming appointments scheduled.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($upcoming_visits as $visit): ?>
                                    <tr>
                                        <td class="ps-3">
                                            <div class="fw-bold"><?php echo sanitize($visit['patient_name']); ?></div>
                                            <small class="text-custom-muted">Phone: <?php echo sanitize($visit['phone']); ?></small>
                                        </td>
                                        <td><?php echo sanitize($visit['age']); ?> Yrs / <?php echo sanitize($visit['gender']); ?></td>
                                        <td><span class="badge bg-danger bg-opacity-10 text-danger"><?php echo sanitize($visit['blood_group']); ?></span></td>
                                        <td>
                                            <div class="fw-semibold"><?php echo format_date($visit['appointment_date']); ?></div>
                                            <small class="text-custom-muted"><?php echo format_time($visit['appointment_time']); ?></small>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo $visit['status'] === 'Approved' ? 'info text-white' : 'warning text-dark'; ?>">
                                                <?php echo sanitize($visit['status']); ?>
                                            </span>
                                        </td>
                                        <td class="pe-3 text-end">
                                            <?php if ($visit['status'] === 'Approved'): ?>
                                                <a href="prescriptions.php?action=create&appointment_id=<?php echo $visit['id']; ?>" class="btn btn-sm btn-success">
                                                    <i class="bi bi-file-earmark-medical"></i> Diagnose
                                                </a>
                                            <?php else: ?>
                                                <a href="appointments.php" class="btn btn-sm btn-outline-primary">Process</a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Right column: Availability config form -->
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><i class="bi bi-clock"></i> Quick Availability Hours</div>
            <div class="card-body">
                <form method="POST" action="dashboard.php">
                    <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>">
                    <input type="hidden" name="update_availability" value="1">
                    
                    <div class="mb-3">
                        <label for="availability" class="form-label small fw-semibold text-custom-muted">Define Weekly Operating Hours</label>
                        <textarea class="form-control" id="availability" name="availability" rows="4" required placeholder="e.g. Mon-Wed (10:00 AM - 4:00 PM)&#10;Fri (1:00 PM - 5:00 PM)"><?php echo sanitize($availability); ?></textarea>
                        <small class="text-custom-muted d-block mt-1">This scheduling window will display to patients during booking.</small>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Update Hours</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
