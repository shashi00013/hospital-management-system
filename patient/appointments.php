<?php
// patient/appointments.php
// Booking management interface for patients to view appointment history and book checkups

$page_title = "Book Appointment";
$active_page = "appointments";

require_once '../includes/auth.php';
check_role(['patient']);
require_once '../config/db.php';

$patient_id = $_SESSION['patient_id'] ?? 0;
$user_id = $_SESSION['user_id'];

if ($patient_id <= 0) {
    die("Invalid patient session. Contact Administrator.");
}

$errors = [];
$success_msg = "";

// === 1. PROCESS APPOINTMENT BOOKING POST ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_appointment'])) {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $errors[] = "Security check failed.";
    } else {
        $doctor_id = (int)($_POST['doctor_id'] ?? 0);
        $appt_date = sanitize($_POST['appointment_date'] ?? '');
        $appt_time = sanitize($_POST['appointment_time'] ?? '');

        // Validations
        if ($doctor_id <= 0) $errors[] = "Please select a valid medical specialist.";
        if (empty($appt_date)) $errors[] = "Appointment date is required.";
        if (empty($appt_time)) $errors[] = "Appointment time slot is required.";
        
        // Date validation: must be today or in future
        if (!empty($appt_date) && strtotime($appt_date) < strtotime(date('Y-m-d'))) {
            $errors[] = "Appointment date cannot be in the past.";
        }

        if (empty($errors)) {
            try {
                // Check if appointment slot is already booked for this doctor (Simple double booking prevention)
                $chk_stmt = $pdo->prepare("SELECT id FROM appointments WHERE doctor_id = ? AND appointment_date = ? AND appointment_time = ? AND status != 'Rejected'");
                $chk_stmt->execute([$doctor_id, $appt_date, $appt_time]);
                
                if ($chk_stmt->fetch()) {
                    $errors[] = "The selected time slot is already booked for this doctor. Please choose a different time.";
                } else {
                    // Insert appointment
                    $ins_stmt = $pdo->prepare("INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, status) VALUES (?, ?, ?, ?, 'Pending')");
                    $ins_stmt->execute([$patient_id, $doctor_id, $appt_date, $appt_time]);

                    log_activity($pdo, $user_id, "Appointment Booked", "Booked appointment with Doctor ID: {$doctor_id} for {$appt_date} at {$appt_time}");
                    
                    set_alert('success', 'Your appointment request has been submitted successfully and is pending approval.');
                    header("Location: appointments.php");
                    exit;
                }
            } catch (Exception $e) {
                $errors[] = "Database error: " . $e->getMessage();
            }
        }
    }
}

// === 2. GATHER DATA FOR RENDERING ===
try {
    // Fetch all active doctors for dropdown list
    $doctors_stmt = $pdo->query("
        SELECT d.id, u.name, d.specialization, d.availability 
        FROM doctors d 
        JOIN users u ON d.user_id = u.id 
        WHERE u.status = 'active'
        ORDER BY u.name ASC
    ");
    $doctors = $doctors_stmt->fetchAll();

    // Fetch booking history (Paginated, 10 records per page)
    $limit = 10;
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    if ($page < 1) $page = 1;
    $offset = ($page - 1) * $limit;

    $stmt = $pdo->prepare("
        SELECT a.*, ud.name AS doctor_name, d.specialization, d.phone AS doctor_phone 
        FROM appointments a 
        JOIN doctors d ON a.doctor_id = d.id 
        JOIN users ud ON d.user_id = ud.id 
        WHERE a.patient_id = ? 
        ORDER BY a.appointment_date DESC, a.appointment_time DESC 
        LIMIT $limit OFFSET $offset
    ");
    $stmt->execute([$patient_id]);
    $history = $stmt->fetchAll();

    $cnt_stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE patient_id = ?");
    $cnt_stmt->execute([$patient_id]);
    $total_records = $cnt_stmt->fetchColumn();
    $total_pages = ceil($total_records / $limit);

} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

include '../includes/header.php';
?>

<div class="row">
    <!-- Left Column: Booking Form -->
    <div class="col-lg-4 mb-4">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white"><i class="bi bi-calendar-plus"></i> Schedule New Visit</div>
            <div class="card-body">
                <!-- Errors -->
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger p-2 small">
                        <ul class="mb-0 ps-3">
                            <?php foreach ($errors as $err): ?>
                                <li><?php echo sanitize($err); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" action="appointments.php">
                    <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>">
                    <input type="hidden" name="book_appointment" value="1">

                    <!-- Select Doctor -->
                    <div class="mb-3">
                        <label for="doctor_id" class="form-label small fw-bold">Select Doctor / Specialist</label>
                        <select class="form-select" id="doctor_id" name="doctor_id" required onchange="updateAvailabilityIndicator(this)">
                            <option value="">-- Choose Doctor --</option>
                            <?php foreach ($doctors as $doc): ?>
                                <option value="<?php echo $doc['id']; ?>" data-avail="<?php echo sanitize($doc['availability']); ?>">
                                    <?php echo sanitize($doc['name']) . ' (' . sanitize($doc['specialization']) . ')'; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Availability indicator text -->
                    <div id="availability-indicator" class="alert alert-info py-2 px-3 small d-none">
                        <i class="bi bi-info-circle"></i> Availability hours: <span id="avail-text"></span>
                    </div>

                    <!-- Date Selection -->
                    <div class="mb-3">
                        <label for="appointment_date" class="form-label small fw-bold">Date of Visit</label>
                        <input type="date" class="form-control" id="appointment_date" name="appointment_date" min="<?php echo date('Y-m-d'); ?>" required>
                    </div>

                    <!-- Time Selection -->
                    <div class="mb-3">
                        <label for="appointment_time" class="form-label small fw-bold">Preferred Time Slot</label>
                        <input type="time" class="form-control" id="appointment_time" name="appointment_time" required>
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Book Appointment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Right Column: Booking History -->
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header bg-light fw-bold"><i class="bi bi-clock-history"></i> My Appointment History</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-3">Doctor</th>
                                <th>Specialization</th>
                                <th>Schedule Date</th>
                                <th>Time</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($history)): ?>
                                <tr>
                                    <td colspan="5" class="text-center py-5 text-custom-muted">You have no booking records yet. Use the scheduler panel on the left to request a checkup.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($history as $h): ?>
                                    <tr>
                                        <td class="ps-3 fw-bold text-primary"><?php echo sanitize($h['doctor_name']); ?></td>
                                        <td><span class="badge bg-light text-dark border border-secondary border-opacity-10"><?php echo sanitize($h['specialization']); ?></span></td>
                                        <td><?php echo format_date($h['appointment_date']); ?></td>
                                        <td><?php echo format_time($h['appointment_time']); ?></td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                if($h['status'] === 'Pending') echo 'warning text-dark';
                                                elseif($h['status'] === 'Approved') echo 'info text-white';
                                                elseif($h['status'] === 'Completed') echo 'success';
                                                else echo 'danger';
                                            ?>">
                                                <?php echo sanitize($h['status']); ?>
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

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <nav class="mt-3">
                <ul class="pagination justify-content-center">
                    <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                        <a class="page-link" href="appointments.php?page=<?php echo $page - 1; ?>">Previous</a>
                    </li>
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?php echo $page == $i ? 'active' : ''; ?>">
                            <a class="page-link" href="appointments.php?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                        <a class="page-link" href="appointments.php?page=<?php echo $page + 1; ?>">Next</a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</div>

<script>
// Dynamic Doctor Availability Display Selector
function updateAvailabilityIndicator(select) {
    const activeOption = select.options[select.selectedIndex];
    const availText = activeOption.getAttribute('data-avail');
    const indicator = document.getElementById('availability-indicator');
    const span = document.getElementById('avail-text');
    
    if (availText && availText.trim() !== '') {
        span.textContent = availText;
        indicator.classList.remove('d-none');
    } else {
        indicator.classList.add('d-none');
    }
}
</script>

<?php include '../includes/footer.php'; ?>
