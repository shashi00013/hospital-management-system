<?php
// patient/prescriptions.php
// Prescription viewing dashboard for patients to inspect and print prescriptions written for them

$page_title = "My Prescriptions";
$active_page = "prescriptions";

require_once '../includes/auth.php';
check_role(['patient']);
require_once '../config/db.php';

$patient_id = $_SESSION['patient_id'] ?? 0;
if ($patient_id <= 0) {
    die("Invalid patient session profile. Contact Administrator.");
}

$action = sanitize($_GET['action'] ?? 'list');

include '../includes/header.php';
?>

<!-- === VIEW 1: PRINT-FRIENDLY DETAILED PRESCRIPTION Rx === -->
<?php if ($action === 'view' && isset($_GET['id'])): 
    $pres_id = (int)$_GET['id'];
    
    // Fetch prescription, verifying it belongs to this patient!
    $stmt = $pdo->prepare("
        SELECT pr.*, up.name AS patient_name, pp.age, pp.gender, pp.blood_group, pp.phone,
               ud.name AS doctor_name, d.specialization 
        FROM prescriptions pr 
        JOIN patients pp ON pr.patient_id = pp.id 
        JOIN users up ON pp.user_id = up.id 
        JOIN doctors d ON pr.doctor_id = d.id 
        JOIN users ud ON d.user_id = ud.id 
        WHERE pr.id = ? AND pr.patient_id = ?
    ");
    $stmt->execute([$pres_id, $patient_id]);
    $pres = $stmt->fetch();

    if (!$pres):
        echo "<div class='alert alert-danger mb-0'>Prescription file not found or unauthorized access.</div>";
    else:
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold text-primary m-0"><i class="bi bi-prescription"></i> Prescription File</h3>
    <div class="d-flex gap-2">
        <button onclick="window.print()" class="btn btn-outline-secondary"><i class="bi bi-printer"></i> Print</button>
        <a href="prescriptions.php" class="btn btn-outline-primary">Back to List</a>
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

<!-- === VIEW 2: DEFAULT PRESCRIPTIONS LOG LISTING === -->
<?php else: 
    $search = trim($_GET['search'] ?? '');
    
    // Pagination parameters
    $limit = 10;
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    if ($page < 1) $page = 1;
    $offset = ($page - 1) * $limit;

    // Fetch prescriptions for THIS patient
    $query = "
        SELECT pr.*, ud.name AS doctor_name, d.specialization 
        FROM prescriptions pr 
        JOIN doctors d ON pr.doctor_id = d.id 
        JOIN users ud ON d.user_id = ud.id 
        WHERE pr.patient_id = ?
    ";
    
    $count_query = "
        SELECT COUNT(*) FROM prescriptions WHERE patient_id = ?
    ";
    $params = [$patient_id];

    if (!empty($search)) {
        $query .= " AND (ud.name LIKE ? OR pr.diagnosis LIKE ?)";
        $count_query .= " AND (ud.name LIKE ? OR pr.diagnosis LIKE ?)";
        $like_search = "%$search%";
        $params[] = $like_search;
        $params[] = $like_search;
    }

    $query .= " ORDER BY pr.id DESC LIMIT $limit OFFSET $offset";

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $prescriptions = $stmt->fetchAll();

    // Prepare count execution parameters
    $cnt_stmt = $pdo->prepare($count_query);
    if (!empty($search)) {
        $cnt_stmt->execute([$patient_id, $like_search, $like_search]);
    } else {
        $cnt_stmt->execute([$patient_id]);
    }
    $total_records = $cnt_stmt->fetchColumn();
    $total_pages = ceil($total_records / $limit);
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold text-primary m-0"><i class="bi bi-prescription"></i> My Prescriptions Logs</h3>
</div>

<!-- Search Panel -->
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="prescriptions.php" class="row g-2">
            <div class="col-md-10">
                <input type="text" class="form-control" name="search" value="<?php echo sanitize($search); ?>" placeholder="Search prescriptions by doctor name or diagnosis details...">
            </div>
            <div class="col-md-2 d-grid">
                <button type="submit" class="btn btn-outline-primary"><i class="bi bi-search"></i> Search</button>
            </div>
        </form>
    </div>
</div>

<!-- Prescriptions Table -->
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Prescription Ref</th>
                        <th>Prescribing Specialist</th>
                        <th>Diagnosis Result</th>
                        <th>Date Prescribed</th>
                        <th class="pe-4 text-end">Clinical Options</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($prescriptions)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-4 text-custom-muted">No prescriptions issued to you yet. Completed visits will trigger prescription files.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($prescriptions as $pr): ?>
                            <tr>
                                <td class="ps-4 text-custom-muted">#PRE-<?php echo $pr['id']; ?></td>
                                <td>
                                    <div class="fw-bold"><?php echo sanitize($pr['doctor_name']); ?></div>
                                    <small class="text-custom-muted"><?php echo sanitize($pr['specialization']); ?></small>
                                </td>
                                <td><span class="fw-semibold text-primary"><?php echo sanitize($pr['diagnosis']); ?></span></td>
                                <td><?php echo format_date($pr['created_at']); ?></td>
                                <td class="pe-4 text-end">
                                    <a href="prescriptions.php?action=view&id=<?php echo $pr['id']; ?>" class="btn btn-sm btn-outline-info me-1" title="View Prescription File"><i class="bi bi-file-text"></i> View Rx</a>
                                    <a href="prescriptions.php?action=view&id=<?php echo $pr['id']; ?>" class="btn btn-sm btn-outline-secondary" title="Print File"><i class="bi bi-printer"></i> Print</a>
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
