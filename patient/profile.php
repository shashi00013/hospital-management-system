<?php
// patient/profile.php
// Profile editor for patients to update contact details, upload profile picture and modify account credentials

$page_title = "My Profile";
$active_page = "profile";

require_once '../includes/auth.php';
check_role(['patient']);
require_once '../config/db.php';

$patient_id = $_SESSION['patient_id'] ?? 0;
$user_id = $_SESSION['user_id'];

if ($patient_id <= 0) {
    die("Invalid patient profile session. Contact Administrator.");
}

$errors = [];
$success_msg = "";

// === PROCESS FORM SUBMISSION ===
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $errors[] = "Security check failed.";
    } else {
        $name = trim($_POST['name'] ?? '');
        $age = (int)($_POST['age'] ?? 0);
        $gender = $_POST['gender'] ?? 'Other';
        $blood_group = trim($_POST['blood_group'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');

        // Validations
        if (empty($name)) $errors[] = "Full Name is required.";
        if ($age < 0) $errors[] = "Please enter a valid age.";
        if (empty($phone)) $errors[] = "Phone number is required.";

        // 1. SECURE IMAGE UPLOAD ROUTINE
        if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
            $file_tmp = $_FILES['profile_image']['tmp_name'];
            $file_name = $_FILES['profile_image']['name'];
            $file_size = $_FILES['profile_image']['size'];

            // Extension validation
            $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            $allowed_exts = ['jpg', 'jpeg', 'png'];

            if (!in_array($ext, $allowed_exts)) {
                $errors[] = "Invalid profile picture format. Only JPG, JPEG, and PNG are allowed.";
            }

            // Secure MIME type validation
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $file_tmp);
            finfo_close($finfo);

            $allowed_mimes = ['image/jpeg', 'image/png', 'image/pjpeg', 'image/x-png'];
            if (!in_array($mime, $allowed_mimes)) {
                $errors[] = "Security check failed. The uploaded file is not a valid image format.";
            }

            // Max file size restriction (2MB)
            if ($file_size > 2 * 1024 * 1024) {
                $errors[] = "Avatar file size must be less than 2MB.";
            }

            if (empty($errors)) {
                $upload_dir = '../assets/uploads/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }

                // Cryptographically unique name
                $new_filename = 'avatar_' . bin2hex(random_bytes(8)) . '.' . $ext;
                $dest_path = $upload_dir . $new_filename;

                if (move_uploaded_file($file_tmp, $dest_path)) {
                    // Fetch and delete old profile picture if exists
                    $stmt = $pdo->prepare("SELECT profile_image FROM users WHERE id = ?");
                    $stmt->execute([$user_id]);
                    $old_avatar = $stmt->fetchColumn();

                    if (!empty($old_avatar) && file_exists($upload_dir . $old_avatar)) {
                        unlink($upload_dir . $old_avatar);
                    }

                    $upd_stmt = $pdo->prepare("UPDATE users SET profile_image = ? WHERE id = ?");
                    $upd_stmt->execute([$new_filename, $user_id]);
                    $_SESSION['user_avatar'] = $new_filename; // Update session variable
                } else {
                    $errors[] = "Failed to upload image.";
                }
            }
        }

        // 2. PASSWORDS MODIFICATION
        $current_pass = $_POST['current_password'] ?? '';
        $new_pass = $_POST['new_password'] ?? '';
        
        if (!empty($current_pass) || !empty($new_pass)) {
            if (empty($current_pass) || empty($new_pass)) {
                $errors[] = "Both current and new passwords are required to change credentials.";
            } else {
                $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
                $stmt->execute([$user_id]);
                $curr_hash = $stmt->fetchColumn();

                if (!password_verify($current_pass, $curr_hash)) {
                    $errors[] = "Incorrect current password.";
                } elseif (strlen($new_pass) < 6) {
                    $errors[] = "New password must be at least 6 characters.";
                } else {
                    $hashed = password_hash($new_pass, PASSWORD_BCRYPT);
                    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $stmt->execute([$hashed, $user_id]);
                    log_activity($pdo, $user_id, "Security Configuration", "Patient updated password credentials");
                }
            }
        }

        // 3. CORE PROFILE UPDATES
        if (empty($errors)) {
            try {
                $pdo->beginTransaction();

                // Update users table (Name)
                $stmt = $pdo->prepare("UPDATE users SET name = ? WHERE id = ?");
                $stmt->execute([$name, $user_id]);
                $_SESSION['user_name'] = $name; // Update session

                // Update patients details table
                $stmt = $pdo->prepare("UPDATE patients SET age = ?, gender = ?, blood_group = ?, phone = ?, address = ? WHERE id = ?");
                $stmt->execute([$age, $gender, $blood_group, $phone, $address, $patient_id]);

                log_activity($pdo, $user_id, "Profile Update", "Patient updated contact details");
                $pdo->commit();
                $success_msg = "Your profile details have been updated successfully.";
            } catch (Exception $e) {
                $pdo->rollBack();
                $errors[] = "Error updating profile: " . $e->getMessage();
            }
        }
    }
}

// Fetch current details
try {
    $stmt = $pdo->prepare("
        SELECT p.*, u.name, u.email, u.profile_image 
        FROM patients p 
        JOIN users u ON p.user_id = u.id 
        WHERE p.id = ?
    ");
    $stmt->execute([$patient_id]);
    $pat = $stmt->fetch();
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
    <!-- Left Profile Avatar view -->
    <div class="col-md-4 mb-4">
        <div class="card text-center p-4">
            <div class="mb-3">
                <?php 
                $avatar = !empty($pat['profile_image']) ? '../assets/uploads/' . $pat['profile_image'] : 'https://cdn-icons-png.flaticon.com/512/149/149071.png';
                ?>
                <img src="<?php echo $avatar; ?>" class="avatar-lg rounded-circle border border-primary border-opacity-25 shadow-sm" alt="My Profile Avatar" onerror="this.src='https://cdn-icons-png.flaticon.com/512/149/149071.png'">
            </div>
            <h5 class="fw-bold mb-1"><?php echo sanitize($pat['name']); ?></h5>
            <p class="text-custom-muted small mb-0"><?php echo sanitize($pat['email']); ?></p>
            <span class="badge bg-success bg-opacity-10 text-success mt-2">Registered Patient</span>
        </div>
    </div>

    <!-- Right Profile Edit Form -->
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-light">Profile Details</div>
            <div class="card-body">
                <form method="POST" action="profile.php" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>">

                    <div class="row">
                        <!-- Profile Image -->
                        <div class="col-12 mb-3">
                            <label for="profile_image" class="form-label fw-bold">Update Profile Avatar</label>
                            <input type="file" class="form-control" id="profile_image" name="profile_image" accept="image/*">
                            <small class="text-custom-muted">Allowed formats: JPG, JPEG, PNG. Max: 2MB.</small>
                        </div>

                        <!-- Name -->
                        <div class="col-md-6 mb-3">
                            <label for="name" class="form-label fw-bold">Full Name</label>
                            <input type="text" class="form-control" id="name" name="name" value="<?php echo sanitize($pat['name']); ?>" required>
                        </div>

                        <!-- Email -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Email (Disabled)</label>
                            <input type="text" class="form-control" value="<?php echo sanitize($pat['email']); ?>" disabled readonly>
                        </div>

                        <!-- Age -->
                        <div class="col-md-6 mb-3">
                            <label for="age" class="form-label fw-bold">Age</label>
                            <input type="number" class="form-control" id="age" name="age" min="0" value="<?php echo sanitize($pat['age']); ?>" required>
                        </div>

                        <!-- Gender -->
                        <div class="col-md-6 mb-3">
                            <label for="gender" class="form-label fw-bold">Gender</label>
                            <select class="form-select" id="gender" name="gender">
                                <option value="Male" <?php echo $pat['gender'] === 'Male' ? 'selected' : ''; ?>>Male</option>
                                <option value="Female" <?php echo $pat['gender'] === 'Female' ? 'selected' : ''; ?>>Female</option>
                                <option value="Other" <?php echo $pat['gender'] === 'Other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>

                        <!-- Blood Group -->
                        <div class="col-md-6 mb-3">
                            <label for="blood_group" class="form-label fw-bold">Blood Group</label>
                            <input type="text" class="form-control" id="blood_group" name="blood_group" value="<?php echo sanitize($pat['blood_group']); ?>" placeholder="e.g. A+, B-, O+">
                        </div>

                        <!-- Phone -->
                        <div class="col-md-6 mb-3">
                            <label for="phone" class="form-label fw-bold">Contact Phone</label>
                            <input type="text" class="form-control" id="phone" name="phone" value="<?php echo sanitize($pat['phone']); ?>" required>
                        </div>

                        <!-- Address -->
                        <div class="col-12 mb-3">
                            <label for="address" class="form-label fw-bold">Residential Address</label>
                            <textarea class="form-control" id="address" name="address" rows="3"><?php echo sanitize($pat['address']); ?></textarea>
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
