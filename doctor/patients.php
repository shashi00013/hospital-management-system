<?php
// doctor/patients.php
// Patient search panel for doctors to access clinical histories, previous diagnosis and prescriptions

$page_title = "My Patients";
$active_page = "patients";

require_once '../includes/auth.php';
check_role(['doctor']);
require_once '../config/db.php';

$doctor_id = $_SESSION['doctor_id'] ?? 0;
if ($doctor_id <= 0) {
    die("Invalid doctor session. Contact Administrator.");
}

$action = sanitize($_GET['action'] ?? 'list');
$patient_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold text-primary m-0"><i class="bi bi-people"></i> My Patients</h3>
    <?php if ($action !== 'list'): ?>
        <a href="patients.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Back to Patient Files</a>
    <?php endif; ?>
</div>

<!-- === VIEW 1: PATIENT CLINICAL HISTORY TIMELINE === -->
<?php if ($action === 'view' && $patient_id > 0): 
    // Fetch patient personal info
    $stmt = $pdo->prepare("SELECT p.*, u.name, u.email FROM patients p JOIN users u ON p.user_id = u.id WHERE p.id = ?");
    $stmt->execute([$patient_id]);
    $pat = $stmt->fetch();

    if (!$pat):
        echo "<div class='alert alert-danger'>Patient file not found.</div>";
    else:
        // Fetch prescriptions written by THIS doctor for THIS patient
        $pres_stmt = $pdo->prepare("
            SELECT pr.*, a.appointment_date 
            FROM prescriptions pr 
            JOIN appointments a ON pr.appointment_id = a.id 
            WHERE pr.patient_id = ? AND pr.doctor_id = ? 
            ORDER BY pr.created_at DESC
        ");
        $pres_stmt->execute([$patient_id, $doctor_id]);
        $prescriptions = $pres_stmt->fetchAll();
        
        // Fetch all appointments (visits) of this patient with this doctor
        $app_stmt = $pdo->prepare("
            SELECT id, appointment_date, appointment_time, status 
            FROM appointments 
            WHERE patient_id = ? AND doctor_id = ? 
            ORDER BY appointment_date DESC, appointment_time DESC
        ");
        $app_stmt->execute([$patient_id, $doctor_id]);
        $appointments = $app_stmt->fetchAll();
?>

<div class="row">
    <!-- Patient Profile Summary Cards -->
    <div class="col-md-4">
        <div class="card p-4">
            <h5 class="fw-bold mb-1"><?php echo sanitize($pat['name']); ?></h5>
            <p class="text-custom-muted small border-bottom pb-2"><?php echo sanitize($pat['email']); ?></p>
            
            <table class="table table-borderless table-sm small m-0">
                <tr>
                    <td class="text-custom-muted ps-0">Age:</td>
                    <td class="fw-semibold text-end"><?php echo sanitize($pat['age']); ?> Years</td>
                </tr>
                <tr>
                    <td class="text-custom-muted ps-0">Gender:</td>
                    <td class="fw-semibold text-end"><?php echo sanitize($pat['gender']); ?></td>
                </tr>
                <tr>
                    <td class="text-custom-muted ps-0">Blood Group:</td>
                    <td class="fw-semibold text-end text-danger"><?php echo sanitize($pat['blood_group']); ?></td>
                </tr>
                <tr>
                    <td class="text-custom-muted ps-0">Contact Phone:</td>
                    <td class="fw-semibold text-end"><?php echo sanitize($pat['phone']); ?></td>
                </tr>
                <tr>
                    <td colspan="2" class="text-custom-muted ps-0 pt-2 pb-1">Residential Address:</td>
                </tr>
                <tr>
                    <td colspan="2" class="fw-semibold bg-light p-2 rounded small text-wrap"><?php echo nl2br(sanitize($pat['address'])); ?></td>
                </tr>
            </table>
        </div>
    </div>

    <!-- Clinical Timeline -->
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header bg-light fw-bold"><i class="bi bi-file-earmark-medical me-1"></i> Prescriptions Issued by Me</div>
            <div class="card-body p-3">
                <?php if (empty($prescriptions)): ?>
                    <p class="text-custom-muted text-center py-3 m-0">You have not issued any prescriptions to this patient yet.</p>
                <?php else: ?>
                    <?php foreach ($prescriptions as $pr): ?>
                        <div class="border-bottom pb-3 mb-3">
                            <div class="d-flex justify-content-between mb-2">
                                <span class="fw-bold text-primary">Diagnosis: <?php echo sanitize($pr['diagnosis']); ?></span>
                                <span class="small text-custom-muted">Date: <?php echo format_date($pr['created_at']); ?></span>
                            </div>
                            <div class="mb-2">
                                <span class="small fw-semibold d-block text-secondary">Prescribed Medicines:</span>
                                <div class="bg-light p-2 rounded small text-dark font-monospace"><?php echo nl2br(sanitize($pr['medicines'])); ?></div>
                            </div>
                            <?php if (!empty($pr['notes'])): ?>
                                <div>
                                    <span class="small fw-semibold d-block text-secondary">Treatment Notes / Advice:</span>
                                    <p class="m-0 small text-custom-muted"><?php echo nl2br(sanitize($pr['notes'])); ?></p>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header bg-light fw-bold"><i class="bi bi-clock-history me-1"></i> Visit Schedule Logs with Me</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 small">
                        <thead>
                            <tr>
                                <th class="ps-3">Appt Date</th>
                                <th>Time Slot</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($appointments)): ?>
                                <tr>
                                    <td colspan="3" class="text-center py-3 text-custom-muted">No appointments found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($appointments as $app): ?>
                                    <tr>
                                        <td class="ps-3 fw-bold"><?php echo format_date($app['appointment_date']); ?></td>
                                        <td><?php echo format_time($app['appointment_time']); ?></td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                if($app['status'] === 'Pending') echo 'warning text-dark';
                                                elseif($app['status'] === 'Approved') echo 'info text-white';
                                                elseif($app['status'] === 'Completed') echo 'success';
                                                else echo 'danger';
                                            ?>">
                                                <?php echo sanitize($app['status']); ?>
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
</div>
<?php endif; ?>

<!-- === VIEW 2: DEFAULT PATIENT FILES LISTING === -->
<?php if ($action === 'list'): 
    $search = trim($_GET['search'] ?? '');
    
    // Pagination parameters
    $limit = 10;
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    if ($page < 1) $page = 1;
    $offset = ($page - 1) * $limit;

    // Fetch patients who have AT LEAST ONE appointment with THIS doctor
    $query = "
        SELECT DISTINCT p.id, u.name, u.email, p.phone, p.gender, p.age 
        FROM patients p 
        JOIN users u ON p.user_id = u.id 
        JOIN appointments a ON a.patient_id = p.id 
        WHERE a.doctor_id = ?
    ";
    
    $count_query = "
        SELECT COUNT(DISTINCT p.id) 
        FROM patients p 
        JOIN users u ON p.user_id = u.id 
        JOIN appointments a ON a.patient_id = p.id 
        WHERE a.doctor_id = ?
    ";
    $params = [$doctor_id];

    if (!empty($search)) {
        $query .= " AND (u.name LIKE ? OR u.email LIKE ? OR p.phone LIKE ?)";
        $count_query .= " AND (u.name LIKE ? OR u.email LIKE ? OR p.phone LIKE ?)";
        $like_search = "%$search%";
        $params[] = $like_search;
        $params[] = $like_search;
        $params[] = $like_search;
    }

    $query .= " ORDER BY p.id DESC LIMIT $limit OFFSET $offset";

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $patients = $stmt->fetchAll();

    $cnt_stmt = $pdo->prepare($count_query);
    $cnt_stmt->execute($params);
    $total_records = $cnt_stmt->fetchColumn();
    $total_pages = ceil($total_records / $limit);
?>

<!-- Search Bar -->
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="patients.php" class="row g-2">
            <div class="col-md-10">
                <input type="text" class="form-control" name="search" value="<?php echo sanitize($search); ?>" placeholder="Search my patients by name, email, or contact number...">
            </div>
            <div class="col-md-2 d-grid">
                <button type="submit" class="btn btn-outline-primary"><i class="bi bi-search"></i> Search</button>
            </div>
        </form>
    </div>
</div>

<!-- Registry Table -->
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Patient Name</th>
                        <th>Email ID</th>
                        <th>Age / Gender</th>
                        <th>Contact Phone</th>
                        <th class="pe-4 text-end">Clinical Options</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($patients)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-4 text-custom-muted">No patient logs found. Only patients with booked schedules appear in this list.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($patients as $p): ?>
                            <tr>
                                <td class="ps-4 fw-bold text-primary"><?php echo sanitize($p['name']); ?></td>
                                <td><?php echo sanitize($p['email']); ?></td>
                                <td><?php echo sanitize($p['age']); ?> Yrs / <?php echo sanitize($p['gender']); ?></td>
                                <td><?php echo sanitize($p['phone']); ?></td>
                                <td class="pe-4 text-end">
                                    <a href="patients.php?action=view&id=<?php echo $p['id']; ?>" class="btn btn-sm btn-outline-info me-1" title="View Patient Records"><i class="bi bi-journal-medical"></i> View Case File</a>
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
                <a class="page-link" href="patients.php?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>">Previous</a>
            </li>
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <li class="page-item <?php echo $page == $i ? 'active' : ''; ?>">
                    <a class="page-link" href="patients.php?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                </li>
            <?php endfor; ?>
            <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                <a class="page-link" href="patients.php?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>">Next</a>
            </li>
        </ul>
    </nav>
<?php endif; ?>

<?php endif; ?>

<?php include '../includes/footer.php'; ?>
