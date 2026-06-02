<?php
// admin/doctors.php
// Registry for doctor profiles supporting full CRUD, search, pagination, and DB transactions

$page_title = "Manage Doctors";
$active_page = "doctors";

require_once '../includes/auth.php';
check_role(['admin']);
require_once '../config/db.php';

$errors = [];
$success = "";

// Sub-view Router (List, Add, Edit, Delete)
$action = sanitize($_GET['action'] ?? 'list');
$doctor_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// === 1. PROCESS DELETE ===
if ($action === 'delete' && $doctor_id > 0) {
    if (!isset($_GET['csrf_token']) || !verify_csrf_token($_GET['csrf_token'])) {
        set_alert('danger', 'Security token mismatch. Unable to delete.');
    } else {
        try {
            $pdo->beginTransaction();
            // Fetch User ID linked to Doctor
            $stmt = $pdo->prepare("SELECT user_id, name FROM doctors d JOIN users u ON d.user_id = u.id WHERE d.id = ?");
            $stmt->execute([$doctor_id]);
            $doc = $stmt->fetch();

            if ($doc) {
                // Delete user (cascade handles the doctor entry)
                $delete_stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                $delete_stmt->execute([$doc['user_id']]);

                log_activity($pdo, $_SESSION['user_id'], "Doctor Deletion", "Deleted doctor: " . $doc['name']);
                $pdo->commit();
                set_alert('success', 'Doctor registry entry deleted successfully.');
            } else {
                $pdo->rollBack();
                set_alert('danger', 'Doctor entry not found.');
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            set_alert('danger', 'Error deleting doctor: ' . $e->getMessage());
        }
    }
    header("Location: doctors.php");
    exit;
}

// === 2. PROCESS ADD / UPDATE POST REQUESTS ===
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $errors[] = "Security check failed.";
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $specialization = trim($_POST['specialization'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $experience = (int)($_POST['experience'] ?? 0);
        $availability = trim($_POST['availability'] ?? '');
        $status = $_POST['status'] ?? 'active';

        // Validations
        if (empty($name)) $errors[] = "Name is required.";
        if (empty($specialization)) $errors[] = "Specialization is required.";
        if (empty($phone)) $errors[] = "Contact phone is required.";

        if ($action === 'add') {
            $password = $_POST['password'] ?? '';
            if (empty($email)) $errors[] = "Email is required.";
            if (empty($password)) $errors[] = "Password is required.";
            
            // Check duplicate email
            if (empty($errors)) {
                $chk = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $chk->execute([$email]);
                if ($chk->fetch()) $errors[] = "Email is already taken.";
            }

            if (empty($errors)) {
                try {
                    $pdo->beginTransaction();
                    $hashed = password_hash($password, PASSWORD_BCRYPT);
                    
                    // Insert User
                    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, status) VALUES (?, ?, ?, 'doctor', ?)");
                    $stmt->execute([$name, $email, $hashed, $status]);
                    $new_user_id = $pdo->lastInsertId();

                    // Insert Doctor details
                    $stmt = $pdo->prepare("INSERT INTO doctors (user_id, specialization, phone, experience, availability) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$new_user_id, $specialization, $phone, $experience, $availability]);

                    log_activity($pdo, $_SESSION['user_id'], "Doctor Creation", "Created doctor account for " . $name);
                    $pdo->commit();
                    set_alert('success', 'Doctor added successfully.');
                    header("Location: doctors.php");
                    exit;
                } catch (Exception $e) {
                    $pdo->rollBack();
                    $errors[] = "Error adding doctor: " . $e->getMessage();
                }
            }
        } 
        
        elseif ($action === 'edit' && $doctor_id > 0) {
            // Edit Doctor Form submission
            if (empty($errors)) {
                try {
                    $pdo->beginTransaction();
                    
                    // Retrieve User ID linked to Doctor
                    $u_stmt = $pdo->prepare("SELECT user_id FROM doctors WHERE id = ?");
                    $u_stmt->execute([$doctor_id]);
                    $user_id = $u_stmt->fetchColumn();

                    if ($user_id) {
                        // Optional password update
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
                            // Update Doctor specific table
                            $stmt = $pdo->prepare("UPDATE doctors SET specialization = ?, phone = ?, experience = ?, availability = ? WHERE id = ?");
                            $stmt->execute([$specialization, $phone, $experience, $availability, $doctor_id]);

                            log_activity($pdo, $_SESSION['user_id'], "Doctor Modification", "Updated doctor details for ID: " . $doctor_id);
                            $pdo->commit();
                            set_alert('success', 'Doctor profile details updated successfully.');
                            header("Location: doctors.php");
                            exit;
                        } else {
                            $pdo->rollBack();
                        }
                    } else {
                        $pdo->rollBack();
                        $errors[] = "Doctor link user not found.";
                    }
                } catch (Exception $e) {
                    $pdo->rollBack();
                    $errors[] = "Error updating doctor details: " . $e->getMessage();
                }
            }
        }
    }
}

include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold text-primary m-0"><i class="bi bi-heart-pulse"></i> Doctor Management</h3>
    <?php if ($action === 'list'): ?>
        <a href="doctors.php?action=add" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Add Doctor</a>
    <?php else: ?>
        <a href="doctors.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Back to Registry</a>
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

<!-- === VIEW 1: ADD DOCTOR === -->
<?php if ($action === 'add'): ?>
<div class="card">
    <div class="card-header">Register New Doctor</div>
    <div class="card-body">
        <form method="POST" action="doctors.php?action=add">
            <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="name" class="form-label fw-semibold">Full Name</label>
                    <input type="text" class="form-control" id="name" name="name" required placeholder="Dr. Jane Doe">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="email" class="form-label fw-semibold">Email Address</label>
                    <input type="email" class="form-control" id="email" name="email" required placeholder="doctorname@hms.com">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="password" class="form-label fw-semibold">Login Password</label>
                    <input type="password" class="form-control" id="password" name="password" required placeholder="Choose a temporary password">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="specialization" class="form-label fw-semibold">Specialization / Department</label>
                    <input type="text" class="form-control" id="specialization" name="specialization" required placeholder="e.g. Cardiologist, Neurologist">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="phone" class="form-label fw-semibold">Phone Number</label>
                    <input type="text" class="form-control" id="phone" name="phone" required placeholder="e.g. +91 9876543210">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="experience" class="form-label fw-semibold">Experience (Years)</label>
                    <input type="number" class="form-control" id="experience" name="experience" min="0" required placeholder="e.g. 5">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="availability" class="form-label fw-semibold">Availability Hours</label>
                    <input type="text" class="form-control" id="availability" name="availability" placeholder="e.g. Mon-Fri (10 AM - 4 PM)">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="status" class="form-label fw-semibold">System Access Status</label>
                    <select class="form-select" id="status" name="status">
                        <option value="active">Active (Granted Access)</option>
                        <option value="inactive">Inactive (Revoked Access)</option>
                    </select>
                </div>
            </div>
            <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i> Save Doctor</button>
        </form>
    </div>
</div>

<!-- === VIEW 2: EDIT DOCTOR === -->
<?php elseif ($action === 'edit' && $doctor_id > 0): 
    // Fetch current doctor details
    $stmt = $pdo->prepare("SELECT d.*, u.name, u.email, u.status FROM doctors d JOIN users u ON d.user_id = u.id WHERE d.id = ?");
    $stmt->execute([$doctor_id]);
    $doc = $stmt->fetch();
    if (!$doc):
        echo "<div class='alert alert-danger'>Doctor profile not found.</div>";
    else:
?>
<div class="card">
    <div class="card-header">Edit Doctor Registry: <?php echo sanitize($doc['name']); ?></div>
    <div class="card-body">
        <form method="POST" action="doctors.php?action=edit&id=<?php echo $doctor_id; ?>">
            <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="name" class="form-label fw-semibold">Full Name</label>
                    <input type="text" class="form-control" id="name" name="name" value="<?php echo sanitize($doc['name']); ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="email" class="form-label fw-semibold">Email Address (Cannot Change)</label>
                    <input type="email" class="form-control" id="email" value="<?php echo sanitize($doc['email']); ?>" disabled readonly>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="password" class="form-label fw-semibold">Reset Password (Leave blank to keep current)</label>
                    <input type="password" class="form-control" id="password" name="password" placeholder="Enter new password if changing">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="specialization" class="form-label fw-semibold">Specialization</label>
                    <input type="text" class="form-control" id="specialization" name="specialization" value="<?php echo sanitize($doc['specialization']); ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="phone" class="form-label fw-semibold">Phone Number</label>
                    <input type="text" class="form-control" id="phone" name="phone" value="<?php echo sanitize($doc['phone']); ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="experience" class="form-label fw-semibold">Experience (Years)</label>
                    <input type="number" class="form-control" id="experience" name="experience" value="<?php echo sanitize($doc['experience']); ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="availability" class="form-label fw-semibold">Availability Hours</label>
                    <input type="text" class="form-control" id="availability" name="availability" value="<?php echo sanitize($doc['availability']); ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="status" class="form-label fw-semibold">System Access Status</label>
                    <select class="form-select" id="status" name="status">
                        <option value="active" <?php echo $doc['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo $doc['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>
            </div>
            <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i> Save Changes</button>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- === VIEW 3: DEFAULT REGISTRY LISTING === -->
<?php else: 
    // Fetch query search terms
    $search = trim($_GET['search'] ?? '');
    
    // Pagination parameters
    $limit = 10;
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    if ($page < 1) $page = 1;
    $offset = ($page - 1) * $limit;

    // Build Dynamic Query
    $query = "SELECT d.*, u.name, u.email, u.status FROM doctors d JOIN users u ON d.user_id = u.id";
    $count_query = "SELECT COUNT(*) FROM doctors d JOIN users u ON d.user_id = u.id";
    $params = [];

    if (!empty($search)) {
        $query .= " WHERE u.name LIKE ? OR d.specialization LIKE ? OR u.email LIKE ?";
        $count_query .= " WHERE u.name LIKE ? OR d.specialization LIKE ? OR u.email LIKE ?";
        $like_search = "%$search%";
        $params = [$like_search, $like_search, $like_search];
    }

    $query .= " ORDER BY d.id DESC LIMIT $limit OFFSET $offset";

    // Execute queries
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $doctors = $stmt->fetchAll();

    $cnt_stmt = $pdo->prepare($count_query);
    $cnt_stmt->execute($params);
    $total_records = $cnt_stmt->fetchColumn();
    $total_pages = ceil($total_records / $limit);
?>

<!-- Search Bar & Filters -->
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="doctors.php" class="row g-2">
            <div class="col-md-10">
                <input type="text" class="form-control" name="search" value="<?php echo sanitize($search); ?>" placeholder="Search doctor by name, specialization, or email ID...">
            </div>
            <div class="col-md-2 d-grid">
                <button type="submit" class="btn btn-outline-primary"><i class="bi bi-search"></i> Search</button>
            </div>
        </form>
    </div>
</div>

<!-- Doctors Registry Table -->
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Dr. Name</th>
                        <th>Email</th>
                        <th>Specialization</th>
                        <th>Phone</th>
                        <th>Experience</th>
                        <th>Availability</th>
                        <th>Status</th>
                        <th class="pe-4 text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($doctors)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-4 text-custom-muted">No doctors found in system database.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($doctors as $d): ?>
                            <tr>
                                <td class="ps-4 fw-bold text-primary"><?php echo sanitize($d['name']); ?></td>
                                <td><?php echo sanitize($d['email']); ?></td>
                                <td><span class="badge bg-primary bg-opacity-10 text-primary fw-medium"><?php echo sanitize($d['specialization']); ?></span></td>
                                <td><?php echo sanitize($d['phone']); ?></td>
                                <td><?php echo sanitize($d['experience']); ?> Years</td>
                                <td><small class="text-custom-muted"><?php echo sanitize($d['availability']); ?></small></td>
                                <td>
                                    <span class="badge bg-<?php echo $d['status'] === 'active' ? 'success' : 'danger'; ?>">
                                        <?php echo sanitize($d['status']); ?>
                                    </span>
                                </td>
                                <td class="pe-4 text-end">
                                    <a href="doctors.php?action=edit&id=<?php echo $d['id']; ?>" class="btn btn-sm btn-outline-secondary me-1" title="Edit Doctor Profile"><i class="bi bi-pencil-square"></i></a>
                                    <a href="doctors.php?action=delete&id=<?php echo $d['id']; ?>&csrf_token=<?php echo get_csrf_token(); ?>" class="btn btn-sm btn-outline-danger" title="Remove Doctor" onclick="return confirm('Are you sure you want to remove this doctor from registry? This will delete all their details.');"><i class="bi bi-trash"></i></a>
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
                <a class="page-link" href="doctors.php?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>">Previous</a>
            </li>
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <li class="page-item <?php echo $page == $i ? 'active' : ''; ?>">
                    <a class="page-link" href="doctors.php?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                </li>
            <?php endfor; ?>
            <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                <a class="page-link" href="doctors.php?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>">Next</a>
            </li>
        </ul>
    </nav>
<?php endif; ?>

<?php endif; ?>

<?php include '../includes/footer.php'; ?>
