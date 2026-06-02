<?php
// admin/users.php
// User credentials directory providing options to search, toggle status (active/inactive), and reset user passwords

$page_title = "Manage Users";
$active_page = "users";

require_once '../includes/auth.php';
check_role(['admin']);
require_once '../config/db.php';

$errors = [];
$success_msg = "";

$action = sanitize($_GET['action'] ?? 'list');
$user_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// === 1. PROCESS STATUS TOGGLING ===
if ($action === 'toggle_status' && $user_id > 0) {
    if (!isset($_GET['csrf_token']) || !verify_csrf_token($_GET['csrf_token'])) {
        set_alert('danger', 'Security check failed. Cannot toggle status.');
    } else {
        // Prevent toggle on self
        if ($user_id === (int)$_SESSION['user_id']) {
            set_alert('danger', 'Self-lock prevention: You cannot disable your own administrator account.');
        } else {
            try {
                // Fetch current status
                $stmt = $pdo->prepare("SELECT status, name FROM users WHERE id = ?");
                $stmt->execute([$user_id]);
                $user = $stmt->fetch();

                if ($user) {
                    $new_status = $user['status'] === 'active' ? 'inactive' : 'active';
                    $upd = $pdo->prepare("UPDATE users SET status = ? WHERE id = ?");
                    $upd->execute([$new_status, $user_id]);

                    log_activity($pdo, $_SESSION['user_id'], "User Status Toggle", "Updated status of user '{$user['name']}' to {$new_status}");
                    set_alert('success', "User '{$user['name']}' status updated to {$new_status}.");
                } else {
                    set_alert('danger', 'User not found.');
                }
            } catch (Exception $e) {
                set_alert('danger', 'Error toggling user status: ' . $e->getMessage());
            }
        }
    }
    header("Location: users.php");
    exit;
}

// === 2. PROCESS PASSWORD RESET POST REQUEST ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'reset_password' && $user_id > 0) {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $errors[] = "Security check failed.";
    } else {
        $new_password = $_POST['new_password'] ?? '';
        if (empty($new_password)) {
            $errors[] = "Password cannot be empty.";
        } elseif (strlen($new_password) < 6) {
            $errors[] = "Password must be at least 6 characters.";
        }

        if (empty($errors)) {
            try {
                $hashed = password_hash($new_password, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([$hashed, $user_id]);

                // Fetch details for logging
                $stmt_usr = $pdo->prepare("SELECT name FROM users WHERE id = ?");
                $stmt_usr->execute([$user_id]);
                $usr_name = $stmt_usr->fetchColumn();

                log_activity($pdo, $_SESSION['user_id'], "User Password Reset", "Reset password for user '{$usr_name}'");
                set_alert('success', "Password for user '{$usr_name}' reset successfully.");
                header("Location: users.php");
                exit;
            } catch (Exception $e) {
                $errors[] = "Error resetting password: " . $e->getMessage();
            }
        }
    }
}

include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold text-primary m-0"><i class="bi bi-shield-lock"></i> Users Dashboard</h3>
    <?php if ($action !== 'list'): ?>
        <a href="users.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Back to Accounts</a>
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

<!-- === VIEW 1: PASSWORD RESET FORM === -->
<?php if ($action === 'reset_password' && $user_id > 0): 
    $stmt = $pdo->prepare("SELECT name, email, role FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $usr = $stmt->fetch();
    if (!$usr):
        echo "<div class='alert alert-danger'>User account not found.</div>";
    else:
?>
<div class="card">
    <div class="card-header">Force Reset Password: <?php echo sanitize($usr['name']); ?></div>
    <div class="card-body">
        <form method="POST" action="users.php?action=reset_password&id=<?php echo $user_id; ?>">
            <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>">
            <div class="mb-3">
                <label class="form-label fw-bold">Account User</label>
                <input type="text" class="form-control" value="<?php echo sanitize($usr['name']) . ' (' . sanitize($usr['email']) . ')'; ?>" disabled readonly>
            </div>
            <div class="mb-3">
                <label for="new_password" class="form-label fw-bold">New Password</label>
                <input type="password" class="form-control" id="new_password" name="new_password" required placeholder="Min 6 characters">
            </div>
            <button type="submit" class="btn btn-primary"><i class="bi bi-key me-1"></i> Reset Password</button>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- === VIEW 2: DEFAULT USERS DIRECTORY LISTING === -->
<?php else: 
    $search = trim($_GET['search'] ?? '');
    $role_filter = sanitize($_GET['role'] ?? '');
    
    // Pagination parameters
    $limit = 10;
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    if ($page < 1) $page = 1;
    $offset = ($page - 1) * $limit;

    // Build Dynamic Query
    $query = "SELECT id, name, email, role, status, created_at FROM users WHERE 1=1";
    $count_query = "SELECT COUNT(*) FROM users WHERE 1=1";
    $params = [];

    if (!empty($search)) {
        $query .= " AND (name LIKE ? OR email LIKE ?)";
        $count_query .= " AND (name LIKE ? OR email LIKE ?)";
        $like_search = "%$search%";
        $params[] = $like_search;
        $params[] = $like_search;
    }

    if (!empty($role_filter)) {
        $query .= " AND role = ?";
        $count_query .= " AND role = ?";
        $params[] = $role_filter;
    }

    $query .= " ORDER BY id DESC LIMIT $limit OFFSET $offset";

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $users = $stmt->fetchAll();

    $cnt_stmt = $pdo->prepare($count_query);
    $cnt_stmt->execute($params);
    $total_records = $cnt_stmt->fetchColumn();
    $total_pages = ceil($total_records / $limit);
?>

<!-- Search Bar & Filters -->
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="users.php" class="row g-2">
            <div class="col-md-7">
                <input type="text" class="form-control" name="search" value="<?php echo sanitize($search); ?>" placeholder="Search users by name or email ID...">
            </div>
            <div class="col-md-3">
                <select class="form-select" name="role">
                    <option value="">All Roles</option>
                    <option value="admin" <?php echo $role_filter === 'admin' ? 'selected' : ''; ?>>Admin</option>
                    <option value="doctor" <?php echo $role_filter === 'doctor' ? 'selected' : ''; ?>>Doctor</option>
                    <option value="patient" <?php echo $role_filter === 'patient' ? 'selected' : ''; ?>>Patient</option>
                </select>
            </div>
            <div class="col-md-2 d-grid">
                <button type="submit" class="btn btn-outline-primary"><i class="bi bi-search"></i> Search</button>
            </div>
        </form>
    </div>
</div>

<!-- Users Registry Table -->
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">UID</th>
                        <th>User Name</th>
                        <th>Email ID</th>
                        <th>System Role</th>
                        <th>Account Status</th>
                        <th>Date Registered</th>
                        <th class="pe-4 text-end">Administration Options</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-custom-muted">No user accounts found matching options.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td class="ps-4 text-custom-muted">#<?php echo $u['id']; ?></td>
                                <td class="fw-bold"><?php echo sanitize($u['name']); ?></td>
                                <td><?php echo sanitize($u['email']); ?></td>
                                <td>
                                    <span class="badge bg-opacity-10 bg-primary text-primary text-uppercase small">
                                        <?php echo sanitize($u['role']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-<?php echo $u['status'] === 'active' ? 'success' : 'danger'; ?>">
                                        <?php echo sanitize($u['status']); ?>
                                    </span>
                                </td>
                                <td class="small text-custom-muted"><?php echo format_date($u['created_at']); ?></td>
                                <td class="pe-4 text-end">
                                    <!-- Toggle Status Button -->
                                    <a href="users.php?action=toggle_status&id=<?php echo $u['id']; ?>&csrf_token=<?php echo get_csrf_token(); ?>" 
                                       class="btn btn-sm btn-<?php echo $u['status'] === 'active' ? 'outline-warning' : 'outline-success'; ?> me-1" 
                                       title="Toggle Active/Inactive"
                                       onclick="return confirm('Are you sure you want to toggle access status for this user?');">
                                        <i class="bi <?php echo $u['status'] === 'active' ? 'bi-lock' : 'bi-unlock'; ?>"></i>
                                        <?php echo $u['status'] === 'active' ? 'Disable' : 'Enable'; ?>
                                    </a>

                                    <!-- Reset Password Button -->
                                    <a href="users.php?action=reset_password&id=<?php echo $u['id']; ?>" class="btn btn-sm btn-outline-secondary" title="Reset Password">
                                        <i class="bi bi-key"></i> Reset Pass
                                    </a>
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
                <a class="page-link" href="users.php?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&role=<?php echo urlencode($role_filter); ?>">Previous</a>
            </li>
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <li class="page-item <?php echo $page == $i ? 'active' : ''; ?>">
                    <a class="page-link" href="users.php?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&role=<?php echo urlencode($role_filter); ?>"><?php echo $i; ?></a>
                </li>
            <?php endfor; ?>
            <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                <a class="page-link" href="users.php?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&role=<?php echo urlencode($role_filter); ?>">Next</a>
            </li>
        </ul>
    </nav>
<?php endif; ?>

<?php endif; ?>

<?php include '../includes/header.php'; ?>
