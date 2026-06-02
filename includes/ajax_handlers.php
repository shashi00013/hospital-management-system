<?php
// includes/ajax_handlers.php
// Centralized server-side AJAX requests controller for live data exchanges

header('Content-Type: application/json');

require_once 'functions.php';
require_once '../config/db.php';

// Check if user is authenticated
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access. Session expired.']);
    exit;
}

$user_role = $_SESSION['user_role'] ?? '';
$user_id = $_SESSION['user_id'];

// Get action parameter
$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    
    // 1. UPDATE APPOINTMENT STATUS (Admins and Doctors)
    case 'update_status':
        if (!in_array($user_role, ['admin', 'doctor'])) {
            echo json_encode(['success' => false, 'message' => 'Insufficient permissions.']);
            exit;
        }

        $appointment_id = (int)($_POST['appointment_id'] ?? 0);
        $new_status = $_POST['status'] ?? '';

        // Validate allowed statuses
        $allowed_statuses = ['Pending', 'Approved', 'Rejected', 'Completed'];
        if (!in_array($new_status, $allowed_statuses)) {
            echo json_encode(['success' => false, 'message' => 'Invalid status option.']);
            exit;
        }

        if ($appointment_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid appointment ID.']);
            exit;
        }

        try {
            $pdo->beginTransaction();

            // Fetch details for logging
            $stmt = $pdo->prepare("
                SELECT a.id, u.name AS patient_name, a.status AS old_status 
                FROM appointments a
                JOIN patients p ON a.patient_id = p.id
                JOIN users u ON p.user_id = u.id
                WHERE a.id = ?
            ");
            $stmt->execute([$appointment_id]);
            $appointment = $stmt->fetch();

            if (!$appointment) {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'message' => 'Appointment record not found.']);
                exit;
            }

            // Update status
            $update = $pdo->prepare("UPDATE appointments SET status = ? WHERE id = ?");
            $update->execute([$new_status, $appointment_id]);

            // Log activity
            log_activity(
                $pdo, 
                $user_id, 
                "Appointment Status Update", 
                "Updated status for appointment ID: {$appointment_id} (Patient: {$appointment['patient_name']}) from {$appointment['old_status']} to {$new_status}"
            );

            $pdo->commit();
            echo json_encode(['success' => true, 'message' => 'Status updated successfully.']);
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
            exit;
        }
        break;

    // 2. LIVE SEARCH PATIENTS (For Auto Suggest / Live Search)
    case 'search_patients':
        if (!in_array($user_role, ['admin', 'doctor'])) {
            echo json_encode(['success' => false, 'message' => 'Access Denied.']);
            exit;
        }

        $term = trim($_GET['term'] ?? '');
        if (empty($term)) {
            echo json_encode([]);
            exit;
        }

        try {
            // Find patients matching the query term
            $stmt = $pdo->prepare("
                SELECT p.id, u.name, u.email, p.phone 
                FROM patients p 
                JOIN users u ON p.user_id = u.id 
                WHERE u.name LIKE ? OR u.email LIKE ? OR p.phone LIKE ?
                LIMIT 10
            ");
            $like_term = "%$term%";
            $stmt->execute([$like_term, $like_term, $like_term]);
            $results = $stmt->fetchAll();

            echo json_encode($results);
            exit;
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            exit;
        }
        break;

    // 3. LIVE SEARCH DOCTORS (For Auto Suggest / Filter dropdowns)
    case 'search_doctors':
        $term = trim($_GET['term'] ?? '');
        if (empty($term)) {
            echo json_encode([]);
            exit;
        }

        try {
            // Find doctors matching the query term
            $stmt = $pdo->prepare("
                SELECT d.id, u.name, d.specialization, d.availability 
                FROM doctors d 
                JOIN users u ON d.user_id = u.id 
                WHERE u.name LIKE ? OR d.specialization LIKE ?
                LIMIT 10
            ");
            $like_term = "%$term%";
            $stmt->execute([$like_term, $like_term]);
            $results = $stmt->fetchAll();

            echo json_encode($results);
            exit;
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            exit;
        }
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Undefined action request.']);
        exit;
}
?>
