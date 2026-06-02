<?php
// forgot-password.php
// Password Reset Simulation screen for college project demo

$page_title = "Forgot Password";
require_once 'includes/functions.php';
require_once 'includes/auth.php';

redirect_if_logged_in();

$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error_message = "Invalid CSRF security token.";
    } else {
        $email = trim($_POST['email'] ?? '');
        if (empty($email)) {
            $error_message = "Please enter your registered email address.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_message = "Please enter a valid email address.";
        } else {
            // Simulate password reset email sendout
            $success_message = "If the email is registered in our database, a secure password reset link has been dispatched to: " . sanitize($email);
        }
    }
}

include 'includes/header.php';
?>

<div class="row min-vh-100 align-items-center justify-content-center py-5">
    <div class="col-md-5 col-lg-4">
        <!-- Forgot Password Card -->
        <div class="card shadow-lg border-0">
            <div class="card-body p-5">
                <div class="text-center mb-4">
                    <a href="index.php" class="text-decoration-none">
                        <i class="bi bi-hospital text-primary" style="font-size: 3rem;"></i>
                    </a>
                    <h3 class="fw-bold mt-2">Reset Password</h3>
                    <p class="text-custom-muted small">Enter your email to receive recovery instructions</p>
                </div>

                <!-- Display Messages -->
                <?php if (!empty($error_message)): ?>
                    <div class="alert alert-danger" role="alert">
                        <?php echo sanitize($error_message); ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($success_message)): ?>
                    <div class="alert alert-success shadow-sm" role="alert">
                        <i class="bi bi-envelope-check-fill me-2 fs-5"></i>
                        <?php echo sanitize($success_message); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="forgot-password.php">
                    <!-- CSRF Token -->
                    <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>">

                    <!-- Email Address -->
                    <div class="mb-4">
                        <label for="email" class="form-label">Email Address</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                            <input type="email" class="form-control" id="email" name="email" required placeholder="name@example.com">
                        </div>
                    </div>

                    <div class="d-grid mb-3">
                        <button type="submit" class="btn btn-primary btn-lg">Send Reset Link</button>
                    </div>

                    <div class="text-center">
                        <p class="text-custom-muted small mb-0"><a href="login.php" class="text-primary text-decoration-none">Back to Login</a></p>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
