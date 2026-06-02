<?php
// doctor/profile.php
// Profile editor for doctors allowing contact modifications, availability configurations, avatar uploads, and secure password changes

$page_title = "My Profile";
$active_page = "profile";

require_once '../includes/auth.php';
check_role(['doctor']);
require_once '../config/db.php';

$doctor_id = $_SESSION['doctor_id'] ?? 0;
$user_id = $_SESSION['user_id'];

if ($doctor_id <= 0) {
    die("Invalid doctor session profile. Contact Administrator.");
}

$errors = [];
$success_msg = "";

// === PROCESS FORM SUBMISSIONS ===
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $errors[] = "Security check failed.";
    } else {
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $specialization = trim($_POST['specialization'] ?? '');
        $experience = (int)($_POST['experience'] ?? 0);
        $availability = trim($_POST['availability'] ?? '');

        // Form Validations
        if (empty($name)) $errors[] = "Full Name is required.";
        if (empty($phone)) $errors[] = "Contact Phone is required.";
        if (empty($specialization)) $errors[] = "Specialization is required.";

        // 1. UPDATE PROFILE PICTURE UPLOAD
        if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
            $file_tmp = $_FILES['profile_image']['tmp_name'];
            $file_name = $_FILES['profile_image']['name'];
            $file_size = $_FILES['profile_image']['size'];
            
            // Validate extension
            $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            $allowed_exts = ['jpg', 'jpeg', 'png'];
            
            if (!in_array($ext, $allowed_exts)) {
                $errors[] = "Invalid profile image format. Only JPG, JPEG, and PNG formats are allowed.";
            }
            
            // Validate MIME type (Secure check)
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $file_tmp);
            finfo_close($finfo);
            
            $allowed_mimes = ['image/jpeg', 'image/png', 'image/pjpeg', 'image/x-png'];
            if (!in_array($mime, $allowed_mimes)) {
                $errors[] = "File type check failed. Uploaded file is not a valid image.";
            }

            // Validate Size (Max 2MB)
            if ($file_size > 2 * 1024 * 1024) {
                $errors[] = "Image size exceeds 2MB limits.";
            }

            if (empty($errors)) {
                // Ensure upload directory exists
                $upload_dir = '../assets/uploads/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }

                // Create a unique sanitized filename
                $new_filename = 'avatar_' . bin2hex(random_bytes(8)) . '.' . $ext;
                $dest_path = $upload_dir . $new_filename;

                if (move_uploaded_file($file_tmp, $dest_path)) {
                    // Update user database profile image and delete old avatar if exists
                    $stmt = $pdo->prepare("SELECT profile_image FROM users WHERE id = ?");
                    $stmt->execute([$user_id]);
                    $old_avatar = $stmt->fetchColumn();
                    
                    if (!empty($old_avatar) && file_exists($upload_dir . $old_avatar)) {
                        unlink($upload_dir . $old_avatar);
                    }

                    $upd_stmt = $pdo->prepare("UPDATE users SET profile_image = ? WHERE id = ?");
                    $upd_stmt->execute([$new_filename, $user_id]);
                    $_SESSION['user_avatar'] = $new_filename; // Update session
                } else {
                    $errors[] = "Failed to upload image due to storage constraints.";
                }
            }
        }

        // 2. PASSWORD UPDATE ROUTINE
        $current_pass = $_POST['current_password'] ?? '';
        $new_pass = $_POST['new_password'] ?? '';
        if (!empty($current_pass) || !empty($new_pass)) {
            if (empty($current_pass) || empty($new_pass)) {
                $errors[] = "Both current and new passwords are required to make updates.";
            } else {
                // Verify current password
                $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
                $stmt->execute([$user_id]);
                $curr_hash = $stmt->fetchColumn();

                if (!password_verify($current_pass, $curr_hash)) {
                    $errors[] = "Incorrect current password entered.";
                } elseif (strlen($new_pass) < 6) {
                    $errors[] = "New password must be at least 6 characters.";
                } else {
                    // Hash new password and update
                    $hashed = password_hash($new_pass, PASSWORD_BCRYPT);
                    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $stmt->execute([$hashed, $user_id]);
                    log_activity($pdo, $user_id, "Security Configuration", "Doctor updated password credentials");
                }
            }
        }

        // 3. UPDATE GENERAL INFORMATION
        if (empty($errors)) {
            try {
                $pdo->beginTransaction();

                // Update users table
                $stmt = $pdo->prepare("UPDATE users SET name = ? WHERE id = ?");
                $stmt->execute([$name, $user_id]);
                $_SESSION['user_name'] = $name; // Update session name

                // Update doctors details table
                $stmt = $pdo->prepare("UPDATE doctors SET phone = ?, specialization = ?, experience = ?, availability = ? WHERE id = ?");
                $stmt->execute([$phone, $specialization, $experience, $availability, $doctor_id]);

                log_activity($pdo, $user_id, "Profile Update", "Doctor updated contact profile details");
                $pdo->commit();
                $success_msg = "Your profile details have been updated successfully.";
            } catch (Exception $e) {
                $pdo->rollBack();
                $errors[] = "Error updating profile details: " . $e->getMessage();
            }
        }
    }
}

// Fetch current details
try {
    $stmt = $pdo->prepare("
        SELECT d.*, u.name, u.email, u.profile_image 
        FROM doctors d 
        JOIN users u ON d.user_id = u.id 
        WHERE d.id = ?
    ");
    $stmt->execute([$doctor_id]);
    $doc = $stmt->fetch();
} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

include '../includes/header.php';
?>

<h3 class="mb-4 fw-bold text-primary"><i class="bi bi-person-gear"></i> Edit My Profile</h3>

<!-- Messages -->
<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <ul class="mb-0 ps-3">
            <?php foreach ($errors as $error): ?>
                <li><?php echo sanitize($error); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if (!empty($success_msg)): ?>
    <div class="alert alert-success">
        <i class="bi bi-check-circle-fill me-1"></i> <?php echo sanitize($success_msg); ?>
    </div>
<?php endif; ?>

<div class="row">
    <!-- Left Profile Card -->
    <div class="col-md-4">
        <div class="card text-center p-4">
            <div class="mb-3">
                <?php 
                $avatar = !empty($doc['profile_image']) ? '../assets/uploads/' . $doc['profile_image'] : 'https://cdn-icons-png.flaticon.com/512/149/149071.png';
                ?>
                <img src="<?php echo $avatar; ?>" class="avatar-lg rounded-circle border border-primary border-opacity-25 shadow-sm" alt="My Avatar" onerror="this.src='https://cdn-icons-png.flaticon.com/512/149/149071.png'">
            </div>
            <h5 class="fw-bold mb-1"><?php echo sanitize($doc['name']); ?></h5>
            <p class="text-custom-muted small mb-0"><?php echo sanitize($doc['email']); ?></p>
            <span class="badge bg-primary bg-opacity-10 text-primary mt-2">Physician</span>
        </div>
    </div>

    <!-- Edit Profile Form -->
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-light">Profile Settings</div>
            <div class="card-body">
                <form method="POST" action="profile.php" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>">

                    <div class="row">
                        <!-- Profile Image -->
                        <div class="col-12 mb-3">
                            <label for="profile_image" class="form-label fw-bold">Update Profile Image</label>
                            <input type="file" class="form-control" id="profile_image" name="profile_image" accept="image/*">
                            <small class="text-custom-muted">Allowed formats: JPG, JPEG, PNG. Max file size: 2MB.</small>
                        </div>

                        <!-- Name -->
                        <div class="col-md-6 mb-3">
                            <label for="name" class="form-label fw-bold">Full Name</label>
                            <input type="text" class="form-control" id="name" name="name" value="<?php echo sanitize($doc['name']); ?>" required>
                        </div>

                        <!-- Email -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Email (Disabled)</label>
                            <input type="text" class="form-control" value="<?php echo sanitize($doc['email']); ?>" disabled readonly>
                        </div>

                        <!-- Specialty -->
                        <div class="col-md-6 mb-3">
                            <label for="specialization" class="form-label fw-bold">Specialization</label>
                            <input type="text" class="form-control" id="specialization" name="specialization" value="<?php echo sanitize($doc['specialization']); ?>" required>
                        </div>

                        <!-- Phone -->
                        <div class="col-md-6 mb-3">
                            <label for="phone" class="form-label fw-bold">Phone Number</label>
                            <input type="text" class="form-control" id="phone" name="phone" value="<?php echo sanitize($doc['phone']); ?>" required>
                        </div>

                        <!-- Experience -->
                        <div class="col-md-6 mb-3">
                            <label for="experience" class="form-label fw-bold">Experience (Years)</label>
                            <input type="number" class="form-control" id="experience" name="experience" min="0" value="<?php echo sanitize($doc['experience']); ?>" required>
                        </div>

                        <!-- Availability Hours -->
                        <div class="col-md-6 mb-3">
                            <label for="availability" class="form-label fw-bold">Availability Hours</label>
                            <input type="text" class="form-control" id="availability" name="availability" value="<?php echo sanitize($doc['availability']); ?>" placeholder="e.g. Mon-Fri (9:00 AM - 5:00 PM)">
                        </div>
                    </div>

                    <!-- Password Change header -->
                    <div class="border-top border-light-subtle pt-3 mt-3">
                        <h6 class="fw-bold text-secondary mb-3"><i class="bi bi-key-fill"></i> Change Account Password</h6>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="current_password" class="form-label small fw-semibold text-custom-muted">Current Password</label>
                                <input type="password" class="form-control" id="current_password" name="current_password" placeholder="Enter current password">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="new_password" class="form-label small fw-semibold text-custom-muted">New Password</label>
                                <input type="password" class="form-control" id="new_password" name="new_password" placeholder="Choose new password">
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary px-4 mt-2"><i class="bi bi-save me-1"></i> Save Profile Details</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
