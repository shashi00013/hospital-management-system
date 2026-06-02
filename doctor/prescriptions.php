<?php
// doctor/prescriptions.php
// Prescription editor and historical record log for doctors to write and print diagnoses

$page_title = "Prescriptions Management";
$active_page = "prescriptions";

require_once '../includes/auth.php';
check_role(['doctor']);
require_once '../config/db.php';

$doctor_id = $_SESSION['doctor_id'] ?? 0;
if ($doctor_id <= 0) {
    die("Invalid doctor session. Contact Administrator.");
}

$action = sanitize($_GET['action'] ?? 'list');
$errors = [];

// === 1. PROCESS PRESCRIPTION CREATION ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'create') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $errors[] = "Security check failed.";
    } else {
        $appointment_id = (int)($_POST['appointment_id'] ?? 0);
        $diagnosis = trim($_POST['diagnosis'] ?? '');
        $medicines = trim($_POST['medicines'] ?? '');
        $notes = trim($_POST['notes'] ?? '');

        // Validations
        if ($appointment_id <= 0) $errors[] = "Appointment ID mapping is invalid.";
        if (empty($diagnosis)) $errors[] = "Diagnosis cannot be empty.";
        if (empty($medicines)) $errors[] = "Medicines list cannot be empty.";

        if (empty($errors)) {
            try {
                // Fetch appointment details to verify ownership and extract patient ID
                $stmt = $pdo->prepare("SELECT patient_id, status FROM appointments WHERE id = ? AND doctor_id = ?");
                $stmt->execute([$appointment_id, $doctor_id]);
                $app = $stmt->fetch();

                if (!$app) {
                    $errors[] = "Appointment registry record not found or unauthorized.";
                } elseif ($app['status'] === 'Completed') {
                    $errors[] = "A prescription has already been issued for this appointment.";
                } else {
                    $pdo->beginTransaction();

                    // Insert Prescription
                    $stmt_ins = $pdo->prepare("INSERT INTO prescriptions (appointment_id, doctor_id, patient_id, diagnosis, medicines, notes) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt_ins->execute([$appointment_id, $doctor_id, $app['patient_id'], $diagnosis, $medicines, $notes]);

                    // Update Appointment status to Completed
                    $stmt_upd = $pdo->prepare("UPDATE appointments SET status = 'Completed' WHERE id = ?");
                    $stmt_upd->execute([$appointment_id]);

                    // Log activity
                    log_activity($pdo, $_SESSION['user_id'], "Prescription Issued", "Issued prescription for Appointment ID: {$appointment_id}");

                    $pdo->commit();
                    set_alert('success', 'Prescription created and appointment finalized successfully.');
                    header("Location: prescriptions.php");
                    exit;
                }
            } catch (Exception $e) {
                $pdo->rollBack();
                $errors[] = "Error issuing prescription: " . $e->getMessage();
            }
        }
    }
}

include '../includes/header.php';
?>

<!-- === VIEW 1: CREATE PRESCRIPTION FORM === -->
<?php if ($action === 'create'): 
    $appt_id = isset($_GET['appointment_id']) ? (int)$_GET['appointment_id'] : 0;
    
    // Fetch appointment metadata to prepopulate form details
    $stmt = $pdo->prepare("
        SELECT a.id, u.name AS patient_name, p.age, p.gender, p.blood_group, a.status 
        FROM appointments a 
        JOIN patients p ON a.patient_id = p.id 
        JOIN users u ON p.user_id = u.id 
        WHERE a.id = ? AND a.doctor_id = ?
    ");
    $stmt->execute([$appt_id, $doctor_id]);
    $appt = $stmt->fetch();

    if (!$appt):
        echo "<div class='alert alert-danger mb-0'>Appointment details not found or unauthorized access.</div>";
    elseif ($appt['status'] === 'Completed'):
        echo "<div class='alert alert-warning mb-0'>This visit has already been finalized with a prescription.</div>";
    else:
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold text-primary m-0"><i class="bi bi-file-earmark-medical"></i> Write New Prescription</h3>
    <a href="appointments.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Back to Schedule</a>
</div>

<!-- DISPLAY ERRORS -->
<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <ul class="mb-0 ps-3">
            <?php foreach ($errors as $error): ?>
                <li><?php echo sanitize($error); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="row">
    <!-- Patient Medical Case File card -->
    <div class="col-md-4">
        <div class="card p-3 mb-3">
            <h6 class="fw-bold text-primary border-bottom pb-2">Patient Case Summary</h6>
            <table class="table table-sm table-borderless m-0 small">
                <tr>
                    <td class="text-custom-muted ps-0">Full Name:</td>
                    <td class="fw-semibold text-end"><?php echo sanitize($appt['patient_name']); ?></td>
                </tr>
                <tr>
                    <td class="text-custom-muted ps-0">Age:</td>
                    <td class="fw-semibold text-end"><?php echo sanitize($appt['age']); ?> Years</td>
                </tr>
                <tr>
                    <td class="text-custom-muted ps-0">Gender:</td>
                    <td class="fw-semibold text-end"><?php echo sanitize($appt['gender']); ?></td>
                </tr>
                <tr>
                    <td class="text-custom-muted ps-0">Blood Group:</td>
                    <td class="fw-semibold text-end text-danger"><?php echo sanitize($appt['blood_group']); ?></td>
                </tr>
                <tr>
                    <td class="text-custom-muted ps-0">Appointment Ref:</td>
                    <td class="fw-semibold text-end text-custom-muted">#<?php echo $appt['id']; ?></td>
                </tr>
            </table>
        </div>
    </div>

    <!-- Treatment formulation form -->
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-light">Clinical Form</div>
            <div class="card-body">
                <form method="POST" action="prescriptions.php?action=create">
                    <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>">
                    <input type="hidden" name="appointment_id" value="<?php echo $appt['id']; ?>">

                    <div class="mb-3">
                        <label for="diagnosis" class="form-label fw-bold">Diagnosis / Clinical Findings</label>
                        <input type="text" class="form-control" id="diagnosis" name="diagnosis" required placeholder="e.g. Chronic Migraine, Seasonal Influenza">
                    </div>

                    <div class="mb-3">
                        <label for="medicines" class="form-label fw-bold">Medicines / Dosage Instructions</label>
                        <textarea class="form-control" id="medicines" name="medicines" rows="5" required placeholder="e.g.&#10;1. Ibuprofen 400mg (1 tablet after lunch) - 5 days&#10;2. Paracetamol 650mg (SOS)"></textarea>
                    </div>

                    <div class="mb-3">
                        <label for="notes" class="form-label fw-bold">Clinical Advice / Notes (Optional)</label>
                        <textarea class="form-control" id="notes" name="notes" rows="3" placeholder="e.g. Bed rest recommended. Drink warm fluids. Follow up in 5 days."></textarea>
                    </div>

                    <button type="submit" class="btn btn-success px-4"><i class="bi bi-file-earmark-medical me-1"></i> Issue Prescription & Finalize Visit</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- === VIEW 2: SHOW PRESCRIPTION HISTORICAL DETAILS === -->
<?php elseif ($action === 'view' && isset($_GET['id'])): 
    $pres_id = (int)$_GET['id'];
    $stmt = $pdo->prepare("
        SELECT pr.*, up.name AS patient_name, up.email AS patient_email, pp.age, pp.gender, pp.blood_group, pp.phone,
               ud.name AS doctor_name, d.specialization 
        FROM prescriptions pr 
        JOIN patients pp ON pr.patient_id = pp.id 
        JOIN users up ON pp.user_id = up.id 
        JOIN doctors d ON pr.doctor_id = d.id 
        JOIN users ud ON d.user_id = ud.id 
        WHERE pr.id = ? AND pr.doctor_id = ?
    ");
    $stmt->execute([$pres_id, $doctor_id]);
    $pres = $stmt->fetch();

    if (!$pres):
        echo "<div class='alert alert-danger mb-0'>Prescription record not found or unauthorized access.</div>";
    else:
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold text-primary m-0"><i class="bi bi-prescription"></i> Prescription File</h3>
    <div class="d-flex gap-2">
        <button onclick="window.print()" class="btn btn-outline-secondary"><i class="bi bi-printer"></i> Print</button>
        <a href="prescriptions.php" class="btn btn-outline-primary">Back to Archives</a>
    </div>
</div>

<div class="card p-5" id="printable-prescription">
    <!-- Header -->
    <div class="row prescription-header mb-4">
        <div class="col-6">
            <h4 class="fw-bold text-primary mb-0"><i class="bi bi-hospital"></i> City Hospital Ltd.</h4>
            <small class="text-custom-muted">Tel: +91 9876543210 | info@cityhospital.com</small>
        </div>
        <div class="col-6 text-end">
            <h5 class="fw-bold text-dark mb-0"><?php echo sanitize($pres['doctor_name']); ?></h5>
            <small class="text-primary fw-medium"><?php echo sanitize($pres['specialization']); ?></small>
        </div>
    </div>

    <!-- Patient and Doctor information -->
    <div class="row bg-light p-3 rounded mb-4">
        <div class="col-md-6 mb-2">
            <small class="text-custom-muted d-block">PATIENT DETAILS:</small>
            <strong>Name:</strong> <?php echo sanitize($pres['patient_name']); ?><br>
            <strong>Age/Gender:</strong> <?php echo sanitize($pres['age']); ?> Yrs / <?php echo sanitize($pres['gender']); ?><br>
            <strong>Phone:</strong> <?php echo sanitize($pres['phone']); ?>
        </div>
        <div class="col-md-6 mb-2 text-md-end">
            <small class="text-custom-muted d-block">PRESCRIPTION METADATA:</small>
            <strong>Ref ID:</strong> #PRE-<?php echo $pres['id']; ?><br>
            <strong>Date:</strong> <?php echo format_date($pres['created_at']); ?><br>
            <strong>Blood Group:</strong> <span class="text-danger"><?php echo sanitize($pres['blood_group']); ?></span>
        </div>
    </div>

    <!-- Rx Body -->
    <div class="prescription-body">
        <h5 class="fw-bold text-dark border-bottom pb-2"><i class="bi bi-capsule"></i> Rx (Prescription)</h5>
        
        <div class="mb-4">
            <h6 class="fw-bold text-secondary">DIAGNOSIS FINDINGS:</h6>
            <p class="fs-5 fw-medium ps-3 border-start border-primary border-4"><?php echo sanitize($pres['diagnosis']); ?></p>
        </div>

        <div class="mb-4">
            <h6 class="fw-bold text-secondary">MEDICINES & DOSAGES:</h6>
            <div class="bg-light p-3 rounded font-monospace" style="white-space: pre-wrap;"><?php echo sanitize($pres['medicines']); ?></div>
        </div>

        <?php if (!empty($pres['notes'])): ?>
            <div class="mb-4">
                <h6 class="fw-bold text-secondary">ADVICE / INSTRUCTIONS:</h6>
                <p class="ps-3 text-custom-muted"><?php echo nl2br(sanitize($pres['notes'])); ?></p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <div class="row prescription-footer mt-5 text-custom-muted">
        <div class="col-6">
            <small>This is a computer-generated medical record prescription.</small>
        </div>
        <div class="col-6 text-end">
            <div class="pt-4 border-top border-secondary border-opacity-25 inline-block" style="display: inline-block; width: 180px;">
                <small>Authorized Signature</small>
            </div>
        </div>
    </div>
</div>

<style>
@media print {
    body * { visibility: hidden; }
    #printable-prescription, #printable-prescription * { visibility: visible; }
    #printable-prescription { position: absolute; left: 0; top: 0; width: 100%; border: none; box-shadow: none; padding: 0; }
}
</style>
<?php endif; ?>

<!-- === VIEW 3: DEFAULT PRESCRIPTIONS ARCHIVE LISTING === -->
<?php else: 
    $search = trim($_GET['search'] ?? '');
    
    // Pagination parameters
    $limit = 10;
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    if ($page < 1) $page = 1;
    $offset = ($page - 1) * $limit;

    // Fetch prescriptions written by THIS doctor
    $query = "
        SELECT pr.*, u.name AS patient_name, pp.phone AS patient_phone 
        FROM prescriptions pr 
        JOIN patients pp ON pr.patient_id = pp.id 
        JOIN users u ON pp.user_id = u.id 
        WHERE pr.doctor_id = ?
    ";
    
    $count_query = "
        SELECT COUNT(*) 
        FROM prescriptions pr 
        JOIN patients pp ON pr.patient_id = pp.id 
        JOIN users u ON pp.user_id = u.id 
        WHERE pr.doctor_id = ?
    ";
    $params = [$doctor_id];

    if (!empty($search)) {
        $query .= " AND (u.name LIKE ? OR pr.diagnosis LIKE ?)";
        $count_query .= " AND (u.name LIKE ? OR pr.diagnosis LIKE ?)";
        $like_search = "%$search%";
        $params[] = $like_search;
        $params[] = $like_search;
    }

    $query .= " ORDER BY pr.id DESC LIMIT $limit OFFSET $offset";

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $prescriptions = $stmt->fetchAll();

    $cnt_stmt = $pdo->prepare($count_query);
    $cnt_stmt->execute($params);
    $total_records = $cnt_stmt->fetchColumn();
    $total_pages = ceil($total_records / $limit);
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold text-primary m-0"><i class="bi bi-prescription"></i> Prescription Archives</h3>
</div>

<!-- Search Panel -->
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="prescriptions.php" class="row g-2">
            <div class="col-md-10">
                <input type="text" class="form-control" name="search" value="<?php echo sanitize($search); ?>" placeholder="Search archives by patient name or diagnosis result...">
            </div>
            <div class="col-md-2 d-grid">
                <button type="submit" class="btn btn-outline-primary"><i class="bi bi-search"></i> Search</button>
            </div>
        </form>
    </div>
</div>

<!-- Archives Table -->
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Prescription Ref</th>
                        <th>Patient Name</th>
                        <th>Diagnosis Result</th>
                        <th>Date Prescribed</th>
                        <th class="pe-4 text-end">Administration Options</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($prescriptions)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-4 text-custom-muted">No prescriptions archived yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($prescriptions as $pr): ?>
                            <tr>
                                <td class="ps-4 text-custom-muted">#PRE-<?php echo $pr['id']; ?></td>
                                <td class="fw-bold text-dark"><?php echo sanitize($pr['patient_name']); ?></td>
                                <td><span class="fw-semibold text-primary"><?php echo sanitize($pr['diagnosis']); ?></span></td>
                                <td><?php echo format_date($pr['created_at']); ?></td>
                                <td class="pe-4 text-end">
                                    <a href="prescriptions.php?action=view&id=<?php echo $pr['id']; ?>" class="btn btn-sm btn-outline-info me-1" title="View Prescription File"><i class="bi bi-file-text"></i> View File</a>
                                    <a href="prescriptions.php?action=view&id=<?php echo $pr['id']; ?>" class="btn btn-sm btn-outline-secondary" title="Print Layout"><i class="bi bi-printer"></i> Print</a>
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
                <a class="page-link" href="prescriptions.php?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>">Previous</a>
            </li>
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <li class="page-item <?php echo $page == $i ? 'active' : ''; ?>">
                    <a class="page-link" href="prescriptions.php?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                </li>
            <?php endfor; ?>
            <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                <a class="page-link" href="prescriptions.php?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>">Next</a>
            </li>
        </ul>
    </nav>
<?php endif; ?>

<?php endif; ?>

<?php include '../includes/footer.php'; ?>
