<?php
// includes/sidebar.php
// Sidebar Navigation Layout template with role-specific menu links

$base_url = file_exists('config/db.php') ? './' : '../';
$user_role = $_SESSION['user_role'] ?? 'patient';
$active = $active_page ?? '';
?>
<div class="sidebar">
    <!-- Brand Title -->
    <div class="brand">
        <i class="bi bi-hospital"></i>
        <span>City Hospital</span>
    </div>

    <!-- Dynamic Menu Links based on User Role -->
    <ul class="nav-links">
        
        <?php if ($user_role === 'admin'): ?>
            <!-- ADMIN MENU OPTIONS -->
            <li class="<?php echo $active === 'dashboard' ? 'active' : ''; ?>">
                <a href="<?php echo $base_url; ?>admin/dashboard.php">
                    <i class="bi bi-grid-1x2-fill"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="<?php echo $active === 'doctors' ? 'active' : ''; ?>">
                <a href="<?php echo $base_url; ?>admin/doctors.php">
                    <i class="bi bi-heart-pulse"></i>
                    <span>Manage Doctors</span>
                </a>
            </li>
            <li class="<?php echo $active === 'patients' ? 'active' : ''; ?>">
                <a href="<?php echo $base_url; ?>admin/patients.php">
                    <i class="bi bi-people"></i>
                    <span>Manage Patients</span>
                </a>
            </li>
            <li class="<?php echo $active === 'appointments' ? 'active' : ''; ?>">
                <a href="<?php echo $base_url; ?>admin/appointments.php">
                    <i class="bi bi-calendar-check"></i>
                    <span>Appointments</span>
                </a>
            </li>
            <li class="<?php echo $active === 'reports' ? 'active' : ''; ?>">
                <a href="<?php echo $base_url; ?>admin/reports.php">
                    <i class="bi bi-file-earmark-bar-graph"></i>
                    <span>Reports</span>
                </a>
            </li>
            <li class="<?php echo $active === 'users' ? 'active' : ''; ?>">
                <a href="<?php echo $base_url; ?>admin/users.php">
                    <i class="bi bi-shield-lock"></i>
                    <span>Manage Users</span>
                </a>
            </li>

        <?php elseif ($user_role === 'doctor'): ?>
            <!-- DOCTOR MENU OPTIONS -->
            <li class="<?php echo $active === 'dashboard' ? 'active' : ''; ?>">
                <a href="<?php echo $base_url; ?>doctor/dashboard.php">
                    <i class="bi bi-grid-1x2-fill"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="<?php echo $active === 'appointments' ? 'active' : ''; ?>">
                <a href="<?php echo $base_url; ?>doctor/appointments.php">
                    <i class="bi bi-calendar-check"></i>
                    <span>My Appointments</span>
                </a>
            </li>
            <li class="<?php echo $active === 'patients' ? 'active' : ''; ?>">
                <a href="<?php echo $base_url; ?>doctor/patients.php">
                    <i class="bi bi-people"></i>
                    <span>My Patients</span>
                </a>
            </li>
            <li class="<?php echo $active === 'prescriptions' ? 'active' : ''; ?>">
                <a href="<?php echo $base_url; ?>doctor/prescriptions.php">
                    <i class="bi bi-prescription"></i>
                    <span>Prescriptions</span>
                </a>
            </li>
            <li class="<?php echo $active === 'profile' ? 'active' : ''; ?>">
                <a href="<?php echo $base_url; ?>doctor/profile.php">
                    <i class="bi bi-person-gear"></i>
                    <span>My Profile</span>
                </a>
            </li>

        <?php elseif ($user_role === 'patient'): ?>
            <!-- PATIENT MENU OPTIONS -->
            <li class="<?php echo $active === 'dashboard' ? 'active' : ''; ?>">
                <a href="<?php echo $base_url; ?>patient/dashboard.php">
                    <i class="bi bi-grid-1x2-fill"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="<?php echo $active === 'appointments' ? 'active' : ''; ?>">
                <a href="<?php echo $base_url; ?>patient/appointments.php">
                    <i class="bi bi-calendar-plus"></i>
                    <span>Book Appointment</span>
                </a>
            </li>
            <li class="<?php echo $active === 'prescriptions' ? 'active' : ''; ?>">
                <a href="<?php echo $base_url; ?>patient/prescriptions.php">
                    <i class="bi bi-prescription"></i>
                    <span>My Prescriptions</span>
                </a>
            </li>
            <li class="<?php echo $active === 'profile' ? 'active' : ''; ?>">
                <a href="<?php echo $base_url; ?>patient/profile.php">
                    <i class="bi bi-person-gear"></i>
                    <span>My Profile</span>
                </a>
            </li>
        <?php endif; ?>
        
    </ul>

    <!-- Sidebar Footer -->
    <div class="sidebar-footer">
        <small>Role: <span class="text-white text-capitalize"><?php echo sanitize($user_role); ?></span></small>
    </div>
</div>
