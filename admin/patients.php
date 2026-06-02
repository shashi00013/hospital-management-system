<?php
// admin/patients.php
// Patient profile registry with CRUD operations, search filters, and medical history timeline

$page_title = "Manage Patients";
$active_page = "patients";

require_once '../includes/auth.php';
check_role(['admin']);
require_once '../config/db.php';

$errors = [];
$success = "";

$action = sanitize($_GET['action'] ?? 'list');
$patient_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// === 1. PROCESS DELETE ===
if ($action === 'delete' && $patient_id > 0) {
    if (!isset($_GET['csrf_token']) || !verify_csrf_token($_GET['csrf_token'])) {
        set_alert('danger', 'Security check failure. Deletion blocked.');
    } else {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("SELECT user_id, name FROM patients p JOIN users u ON p.user_id = u.id WHERE p.id = ?");
            $stmt->execute([$patient_id]);
            $pat = $stmt->fetch();

            if ($pat) {
                // Delete user (cascade handles the patient entry)
                $delete_stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                $delete_stmt->execute([$pat['user_id']]);

                log_activity($pdo, $_SESSION['user_id'], "Patient Deletion", "Deleted patient: " . $pat['name']);
                $pdo->commit();
                set_alert('success', 'Patient record deleted successfully.');
            } else {
                $pdo->rollBack();
                set_alert('danger', 'Patient record not found.');
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            set_alert('danger', 'Error deleting patient: ' . $e->getMessage());
        }
    }
    header("Location: patients.php");
    exit;
}

// === 2. PROCESS ADD / UPDATE POST REQUESTS ===
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $errors[] = "Security check failed.";
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $age = (int)($_POST['age'] ?? 0);
        $gender = $_POST['gender'] ?? 'Other';
        $blood_group = trim($_POST['blood_group'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $status = $_POST['status'] ?? 'active';

        // Validations
        if (empty($name)) $errors[] = "Name is required.";
        if ($age < 0) $errors[] = "Please enter a valid age.";
        if (empty($phone)) $errors[] = "Phone number is required.";

        if ($action === 'add') {
            $password = $_POST['password'] ?? '';
            if (empty($email)) $errors[] = "Email is required.";
            if (empty($password)) $errors[] = "Password is required.";
            
            // Check duplicate email
            if (empty($errors)) {
                $chk = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $chk->execute([$email]);
                if ($chk->fetch()) $errors[] = "Email address is already registered.";
            }

            if (empty($errors)) {
                try {
                    $pdo->beginTransaction();
                    $hashed = password_hash($password, PASSWORD_BCRYPT);

                    // Insert user
                    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, status) VALUES (?, ?, ?, 'patient', ?)");
                    $stmt->execute([$name, $email, $hashed, $status]);
                    $new_user_id = $pdo->lastInsertId();

                    // Insert patient details
                    $stmt = $pdo->prepare("INSERT INTO patients (user_id, age, gender, blood_group, phone, address) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$new_user_id, $age, $gender, $blood_group, $phone, $address]);

                    log_activity($pdo, $_SESSION['user_id'], "Patient Creation", "Added patient account: " . $name);
                    $pdo->commit();
                    set_alert('success', 'Patient record added successfully.');
                    header("Location: patients.php");
                    exit;
                } catch (Exception $e) {
                    $pdo->rollBack();
                    $errors[] = "Error adding patient: " . $e->getMessage();
                }
            }
        } 
        
        elseif ($action === 'edit' && $patient_id > 0) {
            if (empty($errors)) {
                try {
                    $pdo->beginTransaction();
                    
                    // Fetch user id
                    $u_stmt = $pdo->prepare("SELECT user_id FROM patients WHERE id = ?");
                    $u_stmt->execute([$patient_id]);
                    $user_id = $u_stmt->fetchColumn();

                    if ($user_id) {
                        // Password update check
                        $password = $_POST['password'] ?? '';
                        if (!empty($password)) {
                            if (strlen($password) < 6) {
                                $errors[] = "New password must be at least 6 characters.";
                            } else {
                                $hashed = password_hash($password, PASSWORD_BCRYPT);
                                $stmt = $pdo->prepare("UPDATE users SET name = ?, status = ?, password = ? WHERE id = ?");
                                $stmt->execute([$name, $status, $hashed, $user_id]);
                            }
                        } else {
                            $stmt = $pdo->prepare("UPDATE users SET name = ?, status = ? WHERE id = ?");
                            $stmt->execute([$name, $status, $user_id]);
                        }

                        if (empty($errors)) {
                            // Update patient details
                            $stmt = $pdo->prepare("UPDATE patients SET age = ?, gender = ?, blood_group = ?, phone = ?, address = ? WHERE id = ?");
                            $stmt->execute([$age, $gender, $blood_group, $phone, $address, $patient_id]);

                            log_activity($pdo, $_SESSION['user_id'], "Patient Modification", "Updated details for patient ID: " . $patient_id);
                            $pdo->commit();
                            set_alert('success', 'Patient record updated successfully.');
                            header("Location: patients.php");
                            exit;
                        } else {
                            $pdo->rollBack();
                        }
                    } else {
                        $pdo->rollBack();
                        $errors[] = "Patient mapping error.";
                    }
                } catch (Exception $e) {
                    $pdo->rollBack();
                    $errors[] = "Error updating patient: " . $e->getMessage();
                }
            }
        }
    }
}

include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold text-primary m-0"><i class="bi bi-people"></i> Patient Registry</h3>
    <?php if ($action === 'list'): ?>
        <a href="patients.php?action=add" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Add Patient</a>
    <?php else: ?>
        <a href="patients.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Back to Registry</a>
    <?php endif; ?>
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

<!-- === VIEW 1: ADD PATIENT === -->
<?php if ($action === 'add'): ?>
<div class="card">
    <div class="card-header">Register New Patient File</div>
    <div class="card-body">
        <form method="POST" action="patients.php?action=add">
            <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="name" class="form-label fw-semibold">Patient Full Name</label>
                    <input type="text" class="form-control" id="name" name="name" required placeholder="John Doe">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="email" class="form-label fw-semibold">Email Address</label>
                    <input type="email" class="form-control" id="email" name="email" required placeholder="patient@example.com">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="password" class="form-label fw-semibold">Temporary Password</label>
                    <input type="password" class="form-control" id="password" name="password" required placeholder="Enter password">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="age" class="form-label fw-semibold">Age</label>
                    <input type="number" class="form-control" id="age" name="age" min="0" required placeholder="e.g. 35">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="gender" class="form-label fw-semibold">Gender</label>
                    <select class="form-select" id="gender" name="gender">
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="blood_group" class="form-label fw-semibold">Blood Group</label>
                    <input type="text" class="form-control" id="blood_group" name="blood_group" placeholder="e.g. A+, B-, O+">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="phone" class="form-label fw-semibold">Contact Phone</label>
                    <input type="text" class="form-control" id="phone" name="phone" required placeholder="e.g. 9876543210">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="status" class="form-label fw-semibold">Access Status</label>
                    <select class="form-select" id="status" name="status">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <div class="col-md-12 mb-3">
                    <label for="address" class="form-label fw-semibold">Residential Address</label>
                    <textarea class="form-control" id="address" name="address" rows="3" placeholder="Enter patient home address details..."></textarea>
                </div>
            </div>
            <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i> Save Patient Record</button>
        </form>
    </div>
</div>

<!-- === VIEW 2: EDIT PATIENT === -->
<?php elseif ($action === 'edit' && $patient_id > 0): 
    $stmt = $pdo->prepare("SELECT p.*, u.name, u.email, u.status FROM patients p JOIN users u ON p.user_id = u.id WHERE p.id = ?");
    $stmt->execute([$patient_id]);
    $pat = $stmt->fetch();
    if (!$pat):
        echo "<div class='alert alert-danger'>Patient record not found.</div>";
    else:
?>
<div class="card">
    <div class="card-header">Edit Patient Details: <?php echo sanitize($pat['name']); ?></div>
    <div class="card-body">
        <form method="POST" action="patients.php?action=edit&id=<?php echo $patient_id; ?>">
            <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="name" class="form-label fw-semibold">Full Name</label>
                    <input type="text" class="form-control" id="name" name="name" value="<?php echo sanitize($pat['name']); ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="email" class="form-label fw-semibold">Email Address (Cannot Change)</label>
                    <input type="email" class="form-control" id="email" value="<?php echo sanitize($pat['email']); ?>" disabled readonly>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="password" class="form-label fw-semibold">Reset Password (Leave empty to keep current)</label>
                    <input type="password" class="form-control" id="password" name="password" placeholder="Enter new password">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="age" class="form-label fw-semibold">Age</label>
                    <input type="number" class="form-control" id="age" name="age" value="<?php echo sanitize($pat['age']); ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="gender" class="form-label fw-semibold">Gender</label>
                    <select class="form-select" id="gender" name="gender">
                        <option value="Male" <?php echo $pat['gender'] === 'Male' ? 'selected' : ''; ?>>Male</option>
                        <option value="Female" <?php echo $pat['gender'] === 'Female' ? 'selected' : ''; ?>>Female</option>
                        <option value="Other" <?php echo $pat['gender'] === 'Other' ? 'selected' : ''; ?>>Other</option>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="blood_group" class="form-label fw-semibold">Blood Group</label>
                    <input type="text" class="form-control" id="blood_group" name="blood_group" value="<?php echo sanitize($pat['blood_group']); ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="phone" class="form-label fw-semibold">Phone Number</label>
                    <input type="text" class="form-control" id="phone" name="phone" value="<?php echo sanitize($pat['phone']); ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="status" class="form-label fw-semibold">Access Status</label>
                    <select class="form-select" id="status" name="status">
                        <option value="active" <?php echo $pat['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo $pat['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>
                <div class="col-md-12 mb-3">
                    <label for="address" class="form-label fw-semibold">Residential Address</label>
                    <textarea class="form-control" id="address" name="address" rows="3"><?php echo sanitize($pat['address']); ?></textarea>
                </div>
            </div>
            <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i> Save Changes</button>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- === VIEW 3: PATIENT HISTORY TIMELINE / MEDICAL RECORD === -->
<?php elseif ($action === 'view' && $patient_id > 0): 
    // Fetch patient details
    $stmt = $pdo->prepare("SELECT p.*, u.name, u.email, u.status, u.profile_image FROM patients p JOIN users u ON p.user_id = u.id WHERE p.id = ?");
    $stmt->execute([$patient_id]);
    $pat = $stmt->fetch();

    if (!$pat):
        echo "<div class='alert alert-danger'>Patient record not found.</div>";
    else:
        // Fetch Appointments
        $app_stmt = $pdo->prepare("SELECT a.*, u.name AS doctor_name FROM appointments a JOIN doctors d ON a.doctor_id = d.id JOIN users u ON d.user_id = u.id WHERE a.patient_id = ? ORDER BY a.appointment_date DESC, a.appointment_time DESC");
        $app_stmt->execute([$patient_id]);
        $appointments = $app_stmt->fetchAll();

        // Fetch Prescriptions
        $pres_stmt = $pdo->prepare("SELECT pr.*, u.name AS doctor_name FROM prescriptions pr JOIN doctors d ON pr.doctor_id = d.id JOIN users u ON d.user_id = u.id WHERE pr.patient_id = ? ORDER BY pr.created_at DESC");
        $pres_stmt->execute([$patient_id]);
        $prescriptions = $pres_stmt->fetchAll();
?>

<div class="row">
    <!-- Left Panel: Patient Details -->
    <div class="col-md-4">
        <div class="card text-center p-4">
            <div class="mb-3">
                <?php 
                $avatar_url = !empty($pat['profile_image']) ? '../assets/uploads/' . $pat['profile_image'] : 'https://cdn-icons-png.flaticon.com/512/149/149071.png';
                ?>
                <img src="<?php echo $avatar_url; ?>" class="avatar-lg rounded-circle border border-primary border-opacity-25 shadow-sm" alt="Patient Profile">
            </div>
            <h5 class="fw-bold mb-1"><?php echo sanitize($pat['name']); ?></h5>
            <p class="text-custom-muted small mb-3"><?php echo sanitize($pat['email']); ?></p>
            <span class="badge bg-<?php echo $pat['status'] === 'active' ? 'success' : 'danger'; ?> mx-auto mb-3"><?php echo sanitize($pat['status']); ?></span>

            <ul class="list-group list-group-flush text-start border-top mt-3 small">
                <li class="list-group-item px-0 py-2 d-flex justify-content-between">
                    <span class="text-custom-muted">Age:</span>
                    <span class="fw-semibold"><?php echo sanitize($pat['age']); ?> Years</span>
                </li>
                <li class="list-group-item px-0 py-2 d-flex justify-content-between">
                    <span class="text-custom-muted">Gender:</span>
                    <span class="fw-semibold"><?php echo sanitize($pat['gender']); ?></span>
                </li>
                <li class="list-group-item px-0 py-2 d-flex justify-content-between">
                    <span class="text-custom-muted">Blood Group:</span>
                    <span class="fw-semibold text-danger"><?php echo sanitize($pat['blood_group']); ?></span>
                </li>
                <li class="list-group-item px-0 py-2 d-flex justify-content-between">
                    <span class="text-custom-muted">Contact Phone:</span>
                    <span class="fw-semibold"><?php echo sanitize($pat['phone']); ?></span>
                </li>
                <li class="list-group-item px-0 py-2">
                    <span class="text-custom-muted d-block mb-1">Residential Address:</span>
                    <p class="m-0 fw-medium text-wrap small"><?php echo nl2br(sanitize($pat['address'])); ?></p>
                </li>
            </ul>
        </div>
    </div>

    <!-- Right Panel: Medical Timeline -->
    <div class="col-md-8">
        <!-- Tab navigation -->
        <ul class="nav nav-tabs border-bottom mb-3" id="patientTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="appointments-tab" data-bs-toggle="tab" data-bs-target="#appointments-content" type="button" role="tab">
                    <i class="bi bi-calendar-check me-1"></i> Visit History (<?php echo count($appointments); ?>)
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="prescriptions-tab" data-bs-toggle="tab" data-bs-target="#prescriptions-content" type="button" role="tab">
                    <i class="bi bi-prescription me-1"></i> Issued Prescriptions (<?php echo count($prescriptions); ?>)
                </button>
            </li>
        </ul>

        <div class="tab-content" id="patientTabContent">
            <!-- Visit History Tab -->
            <div class="tab-pane fade show active" id="appointments-content" role="tabpanel">
                <div class="card">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th class="ps-3">Assigned Doctor</th>
                                        <th>Date</th>
                                        <th>Time</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($appointments)): ?>
                                        <tr>
                                            <td colspan="4" class="text-center py-4 text-custom-muted">No appointments found for this patient.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($appointments as $app): ?>
                                            <tr>
                                                <td class="ps-3 fw-bold text-primary"><?php echo sanitize($app['doctor_name']); ?></td>
                                                <td><?php echo format_date($app['appointment_date']); ?></td>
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

            <!-- Issued Prescriptions Tab -->
            <div class="tab-pane fade" id="prescriptions-content" role="tabpanel">
                <?php if (empty($prescriptions)): ?>
                    <div class="card text-center py-4 text-custom-muted">No prescriptions issued yet.</div>
                <?php else: ?>
                    <?php foreach ($prescriptions as $pr): ?>
                        <div class="card mb-3">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <span class="fw-bold text-primary"><i class="bi bi-person-badge me-1"></i> Prescribed by: <?php echo sanitize($pr['doctor_name']); ?></span>
                                <span class="small text-custom-muted"><?php echo format_date($pr['created_at']); ?></span>
                            </div>
                            <div class="card-body">
                                <h6 class="fw-bold mb-2">Diagnosis:</h6>
                                <p class="text-custom-muted border-bottom pb-2"><?php echo sanitize($pr['diagnosis']); ?></p>
                                
                                <h6 class="fw-bold mb-2">Medicines / Dosage:</h6>
                                <p class="text-custom-muted border-bottom pb-2"><?php echo nl2br(sanitize($pr['medicines'])); ?></p>
                                
                                <?php if (!empty($pr['notes'])): ?>
                                    <h6 class="fw-bold mb-2">Advice / Notes:</h6>
                                    <p class="text-custom-muted m-0"><?php echo nl2br(sanitize($pr['notes'])); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- === VIEW 4: DEFAULT REGISTRY LISTING === -->
<?php else: 
    $search = trim($_GET['search'] ?? '');
    
    // Pagination parameters
    $limit = 10;
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    if ($page < 1) $page = 1;
    $offset = ($page - 1) * $limit;

    // Build Dynamic Query
    $query = "SELECT p.*, u.name, u.email, u.status FROM patients p JOIN users u ON p.user_id = u.id";
    $count_query = "SELECT COUNT(*) FROM patients p JOIN users u ON p.user_id = u.id";
    $params = [];

    if (!empty($search)) {
        $query .= " WHERE u.name LIKE ? OR u.email LIKE ? OR p.phone LIKE ?";
        $count_query .= " WHERE u.name LIKE ? OR u.email LIKE ? OR p.phone LIKE ?";
        $like_search = "%$search%";
        $params = [$like_search, $like_search, $like_search];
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

<!-- Search Bar & Filters -->
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="patients.php" class="row g-2">
            <div class="col-md-10">
                <input type="text" class="form-control" name="search" value="<?php echo sanitize($search); ?>" placeholder="Search patients by name, email, or contact phone...">
            </div>
            <div class="col-md-2 d-grid">
                <button type="submit" class="btn btn-outline-primary"><i class="bi bi-search"></i> Search</button>
            </div>
        </form>
    </div>
</div>

<!-- Patients Registry Table -->
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Patient Name</th>
                        <th>Email ID</th>
                        <th>Age / Gender</th>
                        <th>Blood Group</th>
                        <th>Phone</th>
                        <th>Status</th>
                        <th class="pe-4 text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($patients)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-custom-muted">No patient records found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($patients as $p): ?>
                            <tr>
                                <td class="ps-4">
                                    <a href="patients.php?action=view&id=<?php echo $p['id']; ?>" class="fw-bold text-primary text-decoration-none">
                                        <?php echo sanitize($p['name']); ?>
                                    </a>
                                </td>
                                <td><?php echo sanitize($p['email']); ?></td>
                                <td><?php echo sanitize($p['age']); ?> Yrs / <?php echo sanitize($p['gender']); ?></td>
                                <td><span class="badge bg-danger bg-opacity-10 text-danger"><?php echo sanitize($p['blood_group']); ?></span></td>
                                <td><?php echo sanitize($p['phone']); ?></td>
                                <td>
                                    <span class="badge bg-<?php echo $p['status'] === 'active' ? 'success' : 'danger'; ?>">
                                        <?php echo sanitize($p['status']); ?>
                                    </span>
                                </td>
                                <td class="pe-4 text-end">
                                    <a href="patients.php?action=view&id=<?php echo $p['id']; ?>" class="btn btn-sm btn-outline-info me-1" title="View Medical Profile"><i class="bi bi-eye"></i></a>
                                    <a href="patients.php?action=edit&id=<?php echo $p['id']; ?>" class="btn btn-sm btn-outline-secondary me-1" title="Edit Patient Info"><i class="bi bi-pencil-square"></i></a>
                                    <a href="patients.php?action=delete&id=<?php echo $p['id']; ?>&csrf_token=<?php echo get_csrf_token(); ?>" class="btn btn-sm btn-outline-danger" title="Remove Record" onclick="return confirm('Are you sure you want to remove this patient? This deletes their entire account, appointments, and prescriptions.');"><i class="bi bi-trash"></i></a>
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
