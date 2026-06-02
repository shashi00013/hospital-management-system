<?php
// includes/navbar.php
// Top Navigation Bar displayed to authenticated users

$base_url = file_exists('config/db.php') ? './' : '../';

// Retrieve profile picture helper
$user_name = $_SESSION['user_name'] ?? 'User';
$user_role = $_SESSION['user_role'] ?? 'patient';
$user_email = $_SESSION['user_email'] ?? '';

// Fallback profile image or placeholder
$avatar_url = $base_url . 'assets/images/default-avatar.png';
if (isset($_SESSION['user_avatar']) && !empty($_SESSION['user_avatar'])) {
    $avatar_url = $base_url . 'assets/uploads/' . $_SESSION['user_avatar'];
}
?>
<nav class="top-navbar">
    <div class="d-flex align-items-center gap-3">
        <button id="sidebarCollapse" class="sidebar-toggle" aria-label="Toggle Sidebar">
            <i class="bi bi-list"></i>
        </button>
        <h5 class="m-0 d-none d-sm-block text-primary fw-bold">
            <i class="bi bi-heart-pulse-fill"></i> HMS Portal
        </h5>
    </div>

    <div class="d-flex align-items-center gap-3">
        <!-- Light/Dark Mode Switcher -->
        <button id="theme-toggle" class="theme-switch-btn" title="Toggle Theme">
            <i class="bi bi-moon-stars-fill"></i>
        </button>

        <!-- User Information & Dropdown -->
        <div class="dropdown">
            <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle text-custom-muted" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                <img src="<?php echo $avatar_url; ?>" alt="Profile" class="avatar-img me-2 border border-secondary border-opacity-25" onerror="this.src='https://cdn-icons-png.flaticon.com/512/149/149071.png'">
                <span class="d-none d-md-inline fw-semibold text-custom-muted"><?php echo sanitize($user_name); ?></span>
            </a>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm border border-light-subtle" aria-labelledby="userDropdown">
                <li class="px-3 py-2 border-bottom border-light-subtle">
                    <div class="fw-bold text-truncate" style="max-width: 180px;"><?php echo sanitize($user_name); ?></div>
                    <div class="text-custom-muted small text-truncate" style="max-width: 180px;"><?php echo sanitize($user_email); ?></div>
                    <span class="badge bg-primary bg-opacity-10 text-primary mt-1 text-capitalize"><?php echo sanitize($user_role); ?></span>
                </li>
                <li>
                    <?php
                    $profile_link = $base_url . $user_role . '/profile.php';
                    ?>
                    <a class="dropdown-item py-2" href="<?php echo $profile_link; ?>">
                        <i class="bi bi-person me-2"></i> My Profile
                    </a>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <a class="dropdown-item py-2 text-danger" href="<?php echo $base_url; ?>logout.php">
                        <i class="bi bi-box-arrow-right me-2"></i> Logout
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>
