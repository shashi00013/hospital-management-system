<?php
// patient/dashboard.php
// Workstation dashboard for patients displaying upcoming appointments, recent prescriptions and health card summaries

$page_title = "Patient Dashboard";
$active_page = "dashboard";

require_once '../includes/auth.php';
check_role(['patient']); // Restrict to patients
require_once '../config/db.php';

$patient_id = $_SESSION['patient_id'] ?? 0;
if ($patient_id <= 0) {
    die("Invalid patient session profile. Contact Administrator.");
}

try {
    // 1. Query Statistics for this specific patient
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE patient_id = ?");
    $stmt->execute([$patient_id]);
    $total_appts = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE patient_id = ? AND status = 'Approved'");
    $stmt->execute([$patient_id]);
    $approved_appts = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE patient_id = ? AND status = 'Completed'");
    $stmt->execute([$patient_id]);
    $completed_appts = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM prescriptions WHERE patient_id = ?");
    $stmt->execute([$patient_id]);
    $total_pres = $stmt->fetchColumn();

    // 2. Query Upcoming Appointments (Today & Future, limit to 5)
    $stmt = $pdo->prepare("
        SELECT a.*, ud.name AS doctor_name, d.specialization, d.phone AS doctor_phone 
        FROM appointments a 
        JOIN doctors d ON a.doctor_id = d.id 
        JOIN users ud ON d.user_id = ud.id 
        WHERE a.patient_id = ? AND a.appointment_date >= CURDATE() AND a.status != 'Completed' AND a.status != 'Rejected'
        ORDER BY a.appointment_date ASC, a.appointment_time ASC 
        LIMIT 5
    ");
    $stmt->execute([$patient_id]);
    $upcoming_visits = $stmt->fetchAll();

    // 3. Query Recent Prescriptions (Limit to 5)
    $stmt = $pdo->prepare("
        SELECT pr.*, ud.name AS doctor_name, d.specialization 
        FROM prescriptions pr 
        JOIN doctors d ON pr.doctor_id = d.id 
        JOIN users ud ON d.user_id = ud.id 
        WHERE pr.patient_id = ? 
        ORDER BY pr.created_at DESC 
        LIMIT 5
    ");
    $stmt->execute([$patient_id]);
    $recent_prescriptions = $stmt->fetchAll();

} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-primary m-0"><i class="bi bi-person-heart"></i> My Health Dashboard</h3>
        <p class="text-custom-muted m-0">View scheduled doctor visits, search prescriptions, and manage your health file.</p>
    </div>
    <a href="appointments.php" class="btn btn-primary"><i class="bi bi-calendar-plus me-1"></i> Book Appointment</a>
</div>

<!-- Stats Indicators -->
<div class="row">
    <!-- Total Appointments -->
    <div class="col-md-6 col-lg-3">
        <div class="card stat-card primary p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-custom-muted text-uppercase small mb-1 fw-bold">My Bookings</h6>
                    <h3 class="fw-bold m-0"><?php echo $total_appts; ?></h3>
                </div>
                <div class="stat-icon text-primary">
                    <i class="bi bi-journal-medical"></i>
                </div>
            </div>
            <div class="mt-2 small">
                <a href="appointments.php" class="text-decoration-none text-primary">History Tracker →</a>
            </div>
        </div>
    </div>

    <!-- Approved Schedules -->
    <div class="col-md-6 col-lg-3">
        <div class="card stat-card info p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-custom-muted text-uppercase small mb-1 fw-bold">Approved Visits</h6>
                    <h3 class="fw-bold m-0"><?php echo $approved_appts; ?></h3>
                </div>
                <div class="stat-icon text-info">
                    <i class="bi bi-calendar-check-fill"></i>
                </div>
            </div>
            <div class="mt-2 small">
                <span class="text-info small">Confirmed upcoming checkups</span>
            </div>
        </div>
    </div>

    <!-- Completed Visits -->
    <div class="col-md-6 col-lg-3">
        <div class="card stat-card success p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-custom-muted text-uppercase small mb-1 fw-bold">Completed Visits</h6>
                    <h3 class="fw-bold m-0"><?php echo $completed_appts; ?></h3>
                </div>
                <div class="stat-icon text-success">
                    <i class="bi bi-check-all"></i>
                </div>
            </div>
            <div class="mt-2 small">
                <span class="text-success small">Successful medical consultations</span>
            </div>
        </div>
    </div>

    <!-- Prescriptions Issued -->
    <div class="col-md-6 col-lg-3">
        <div class="card stat-card danger p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-custom-muted text-uppercase small mb-1 fw-bold">Prescriptions</h6>
                    <h3 class="fw-bold m-0"><?php echo $total_pres; ?></h3>
                </div>
                <div class="stat-icon text-danger">
                    <i class="bi bi-prescription"></i>
                </div>
            </div>
            <div class="mt-2 small">
                <a href="prescriptions.php" class="text-decoration-none text-danger">View Prescriptions →</a>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Left panel: Upcoming appointments -->
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header bg-light"><i class="bi bi-clock-history"></i> Upcoming Scheduled Visits</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-3">Assigned Doctor</th>
                                <th>Department</th>
                                <th>Date & Time</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($upcoming_visits)): ?>
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-custom-muted">No upcoming appointments. Need a checkup? <a href="appointments.php" class="text-decoration-none">Book one now.</a></td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($upcoming_visits as $visit): ?>
                                    <tr>
                                        <td class="ps-3 fw-bold text-primary"><?php echo sanitize($visit['doctor_name']); ?></td>
                                        <td><span class="badge bg-light text-dark border border-secondary border-opacity-10"><?php echo sanitize($visit['specialization']); ?></span></td>
                                        <td>
                                            <div class="fw-semibold small"><?php echo format_date($visit['appointment_date']); ?></div>
                                            <small class="text-custom-muted"><?php echo format_time($visit['appointment_time']); ?></small>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo $visit['status'] === 'Approved' ? 'info text-white' : 'warning text-dark'; ?>">
                                                <?php echo sanitize($visit['status']); ?>
                                            </span>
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

    <!-- Right panel: Recent Prescriptions -->
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header bg-light"><i class="bi bi-file-earmark-medical"></i> Recent Medical Prescriptions</div>
            <div class="card-body p-3">
                <?php if (empty($recent_prescriptions)): ?>
                    <p class="text-custom-muted text-center py-3 m-0">No prescriptions issued yet.</p>
                <?php else: ?>
                    <?php foreach ($recent_prescriptions as $pres): ?>
                        <div class="border-bottom pb-2 mb-2 last-border-none">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-bold text-dark small"><?php echo sanitize($pres['doctor_name']); ?></span>
                                <span class="small text-custom-muted" style="font-size: 0.75rem;"><?php echo format_date($pres['created_at']); ?></span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-truncate text-custom-muted small" style="max-width: 200px;">Diagnosis: <?php echo sanitize($pres['diagnosis']); ?></span>
                                <a href="prescriptions.php?action=view&id=<?php echo $pres['id']; ?>" class="btn btn-sm btn-outline-info p-1 py-0" style="font-size: 0.75rem;"><i class="bi bi-file-text"></i> View Rx</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
