<?php
// index.php
// Main landing page for the Hospital Management System

$page_title = "Welcome";
require_once 'includes/functions.php';
require_once 'includes/auth.php';

// Redirect if the user is already logged in
redirect_if_logged_in();

include 'includes/header.php';
?>

<div class="row min-vh-100 align-items-center justify-content-center py-5">
    <div class="col-lg-10">
        <!-- Main Card Container -->
        <div class="card border-0 shadow-lg overflow-hidden">
            <div class="row g-0">
                <!-- Branding & Introduction Panel -->
                <div class="col-md-6 bg-primary text-white p-5 d-flex flex-column justify-content-center">
                    <div class="mb-4">
                        <i class="bi bi-hospital" style="font-size: 4rem;"></i>
                    </div>
                    <h1 class="fw-bold mb-3">City Hospital Management System</h1>
                    <p class="lead mb-4">A secure, integrated, role-based platform designed to connect administrators, medical specialists, and patients for efficient care delivery.</p>
                    <div class="mt-auto">
                        <div class="d-flex align-items-center gap-2 text-white-50">
                            <i class="bi bi-shield-check"></i>
                            <span>Secure & Compliant Data Security</span>
                        </div>
                    </div>
                </div>

                <!-- Action Panel (Login & Registration Triggers) -->
                <div class="col-md-6 p-5 d-flex flex-column justify-content-center bg-body-tertiary">
                    <h3 class="fw-bold mb-4 text-center">Get Started</h3>
                    
                    <div class="d-grid gap-3 mb-4">
                        <!-- Direct Patient Login -->
                        <a href="login.php" class="btn btn-outline-primary btn-lg p-3 text-start d-flex align-items-center justify-content-between shadow-sm hover-shadow">
                            <div>
                                <h6 class="fw-bold m-0"><i class="bi bi-door-open-fill me-2"></i> Access Account</h6>
                                <small class="text-muted">Sign in to your personalized dashboard</small>
                            </div>
                            <i class="bi bi-arrow-right-short fs-4"></i>
                        </a>

                        <!-- Register as Patient -->
                        <a href="register.php" class="btn btn-outline-success btn-lg p-3 text-start d-flex align-items-center justify-content-between shadow-sm hover-shadow">
                            <div>
                                <h6 class="fw-bold m-0"><i class="bi bi-person-plus-fill me-2"></i> Register Patient</h6>
                                <small class="text-muted">Book appointments & access medical files</small>
                            </div>
                            <i class="bi bi-arrow-right-short fs-4"></i>
                        </a>
                    </div>

                    <div class="mt-4 border-top border-light-subtle pt-3 text-center">
                        <p class="text-custom-muted small">
                            Are you a Doctor or Admin? Use the login portal above to access your assigned workstation.
                        </p>
                        <div class="small text-muted mt-3">
                            <strong>Demo Credentials:</strong><br>
                            Admin: <code>admin@hms.com</code> | Pass: <code>admin123</code><br>
                            Doctor: <code>doctor@hms.com</code> | Pass: <code>doctor123</code><br>
                            Patient: <code>patient@hms.com</code> | Pass: <code>patient123</code>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
