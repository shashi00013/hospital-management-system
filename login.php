<?php
// login.php
// User Authentication controller supporting role-based redirections and CSRF checks

$page_title = "Sign In";
require_once 'includes/functions.php';
require_once 'includes/auth.php';
require_once 'config/db.php';

// Redirect if already logged in
redirect_if_logged_in();

$errors = [];
$email = $_COOKIE['remember_email'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Verify CSRF Token
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $errors[] = "Invalid CSRF security token.";
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = isset($_POST['remember']);

        // 2. Simple validation
        if (empty($email) || empty($password)) {
            $errors[] = "Email and password are required.";
        }

        if (empty($errors)) {
            try {
                // 3. Find User by Email
                $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
                $stmt->execute([$email]);
                $user = $stmt->fetch();

                if ($user && password_verify($password, $user['password'])) {
                    // Check if account is active
                    if ($user['status'] !== 'active') {
                        $errors[] = "Your account is currently inactive. Please contact support.";
                    } else {
                        // 4. Set Session
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['user_name'] = $user['name'];
                        $_SESSION['user_email'] = $user['email'];
                        $_SESSION['user_role'] = $user['role'];
                        $_SESSION['user_avatar'] = $user['profile_image'];

                        // Retrieve role-specific database IDs
                        if ($user['role'] === 'doctor') {
                            $doc_stmt = $pdo->prepare("SELECT id FROM doctors WHERE user_id = ?");
                            $doc_stmt->execute([$user['id']]);
                            $doc = $doc_stmt->fetch();
                            $_SESSION['doctor_id'] = $doc['id'] ?? null;
                        } elseif ($user['role'] === 'patient') {
                            $pat_stmt = $pdo->prepare("SELECT id FROM patients WHERE user_id = ?");
                            $pat_stmt->execute([$user['id']]);
                            $pat = $pat_stmt->fetch();
                            $_SESSION['patient_id'] = $pat['id'] ?? null;
                        }

                        // Remember Me cookie logic (lasts for 30 days)
                        if ($remember) {
                            setcookie('remember_email', $email, time() + (86400 * 30), "/");
                        } else {
                            if (isset($_COOKIE['remember_email'])) {
                                setcookie('remember_email', '', time() - 3600, "/");
                            }
                        }

                        // 5. Audit Log Activity
                        log_activity($pdo, $user['id'], "Account Login", "User successfully authenticated");

                        // 6. Role-Based Redirection
                        set_alert('success', "Welcome back, " . $user['name'] . "!");
                        if ($user['role'] === 'admin') {
                            header("Location: admin/dashboard.php");
                        } elseif ($user['role'] === 'doctor') {
                            header("Location: doctor/dashboard.php");
                        } else {
                            header("Location: patient/dashboard.php");
                        }
                        exit;
                    }
                } else {
                    $errors[] = "Invalid email or password.";
                    // Log failed login attempt
                    log_activity($pdo, null, "Failed Login Attempt", "Attempted login for: " . $email);
                }
            } catch (Exception $e) {
                $errors[] = "An unexpected database error occurred.";
            }
        }
    }
}

include 'includes/header.php';
?>

<div class="row min-vh-100 align-items-center justify-content-center py-5">
    <div class="col-md-5 col-lg-4">
        <!-- Login Card -->
        <div class="card shadow-lg border-0">
            <div class="card-body p-5">
                <div class="text-center mb-4">
                    <a href="index.php" class="text-decoration-none">
                        <i class="bi bi-hospital text-primary" style="font-size: 3rem;"></i>
                    </a>
                    <h3 class="fw-bold mt-2">Welcome Back</h3>
                    <p class="text-custom-muted small">Sign in to your HMS workstation</p>
                </div>

                <!-- Display Errors -->
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger" role="alert">
                        <ul class="mb-0 ps-3">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo sanitize($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" action="login.php">
                    <!-- CSRF Token -->
                    <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>">

                    <!-- Email Address -->
                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                            <input type="email" class="form-control" id="email" name="email" value="<?php echo sanitize($email); ?>" required placeholder="name@example.com">
                        </div>
                    </div>

                    <!-- Password -->
                    <div class="mb-3">
                        <div class="d-flex justify-content-between">
                            <label for="password" class="form-label">Password</label>
                            <a href="forgot-password.php" class="text-primary text-decoration-none small">Forgot Password?</a>
                        </div>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-shield-lock"></i></span>
                            <input type="password" class="form-control" id="password" name="password" required placeholder="Enter password">
                            <button type="button" class="btn btn-outline-secondary toggle-password" data-target="password">
                                <i class="bi bi-eye-fill"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Remember Me -->
                    <div class="mb-4 form-check">
                        <input type="checkbox" class="form-check-input" id="remember" name="remember" <?php echo !empty($email) ? 'checked' : ''; ?>>
                        <label class="form-check-label text-custom-muted small" for="remember">Remember me on this device</label>
                    </div>

                    <div class="d-grid mb-3">
                        <button type="submit" class="btn btn-primary btn-lg">Sign In</button>
                    </div>

                    <div class="text-center">
                        <p class="text-custom-muted small mb-0">Don't have an account? <a href="register.php" class="text-primary text-decoration-none">Sign Up</a></p>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
