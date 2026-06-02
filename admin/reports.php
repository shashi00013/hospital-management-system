<?php
// admin/reports.php
// Management reporter for compiling and exporting patient directories, appointment lists, and doctor performance profiles

$page_title = "Reports Center";
$active_page = "reports";

require_once '../includes/auth.php';
check_role(['admin']);
require_once '../config/db.php';

// Retrieve filter options
$report_type = sanitize($_GET['report_type'] ?? 'appointments');
$status = sanitize($_GET['status'] ?? '');
$specialization = sanitize($_GET['specialization'] ?? '');
$start_date = sanitize($_GET['start_date'] ?? '');
$end_date = sanitize($_GET['end_date'] ?? '');

$data = [];
$headers = [];

// Helper variables for filters
$doctors = $pdo->query("SELECT DISTINCT specialization FROM doctors WHERE specialization != '' ORDER BY specialization ASC")->fetchAll(PDO::FETCH_COLUMN);

// === 1. BUILD QUERY BASED ON REPORT TYPE ===
try {
    if ($report_type === 'patients') {
        $headers = ['Record ID', 'Patient Name', 'Email ID', 'Age', 'Gender', 'Blood Group', 'Phone Number', 'Account Status', 'Date Registered'];
        
        $sql = "SELECT p.id, u.name, u.email, p.age, p.gender, p.blood_group, p.phone, u.status, u.created_at 
                FROM patients p 
                JOIN users u ON p.user_id = u.id 
                WHERE 1=1";
        $params = [];
        
        if (!empty($status)) {
            $sql .= " AND u.status = ?";
            $params[] = $status;
        }
        if (!empty($start_date)) {
            $sql .= " AND u.created_at >= ?";
            $params[] = $start_date . " 00:00:00";
        }
        if (!empty($end_date)) {
            $sql .= " AND u.created_at <= ?";
            $params[] = $end_date . " 23:59:59";
        }
        
        $sql .= " ORDER BY p.id ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $data = $stmt->fetchAll(PDO::FETCH_NUM); // Fetch index-based array for easy CSV mapping
    } 
    
    elseif ($report_type === 'doctors') {
        $headers = ['Registry ID', 'Doctor Name', 'Email ID', 'Specialization', 'Phone Number', 'Experience (Yrs)', 'Weekly Availability', 'Account Status'];
        
        $sql = "SELECT d.id, u.name, u.email, d.specialization, d.phone, d.experience, d.availability, u.status 
                FROM doctors d 
                JOIN users u ON d.user_id = u.id 
                WHERE 1=1";
        $params = [];
        
        if (!empty($status)) {
            $sql .= " AND u.status = ?";
            $params[] = $status;
        }
        if (!empty($specialization)) {
            $sql .= " AND d.specialization = ?";
            $params[] = $specialization;
        }
        
        $sql .= " ORDER BY d.id ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $data = $stmt->fetchAll(PDO::FETCH_NUM);
    } 
    
    else { // default: appointments
        $headers = ['Booking ID', 'Patient Name', 'Assigned Doctor', 'Specialization', 'Scheduled Date', 'Scheduled Time', 'Status', 'Date Booked'];
        
        $sql = "SELECT a.id, up.name AS patient_name, ud.name AS doctor_name, d.specialization, a.appointment_date, a.appointment_time, a.status, a.created_at 
                FROM appointments a 
                JOIN patients p ON a.patient_id = p.id 
                JOIN users up ON p.user_id = up.id 
                JOIN doctors d ON a.doctor_id = d.id 
                JOIN users ud ON d.user_id = ud.id 
                WHERE 1=1";
        $params = [];
        
        if (!empty($status)) {
            $sql .= " AND a.status = ?";
            $params[] = $status;
        }
        if ($specialization !== '') {
            $sql .= " AND d.specialization = ?";
            $params[] = $specialization;
        }
        if (!empty($start_date)) {
            $sql .= " AND a.appointment_date >= ?";
            $params[] = $start_date;
        }
        if (!empty($end_date)) {
            $sql .= " AND a.appointment_date <= ?";
            $params[] = $end_date;
        }
        
        $sql .= " ORDER BY a.id ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $data = $stmt->fetchAll(PDO::FETCH_NUM);
    }
} catch (PDOException $e) {
    die("Database Error while compiling reports: " . $e->getMessage());
}

// === 2. HANDLE CSV EXPORT DISPATCH ===
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    // Clear output buffer to ensure clean CSV file
    ob_end_clean();
    
    // Set headers to trigger file download
    $filename = "hms_" . sanitize($report_type) . "_report_" . date('Ymd_His') . ".csv";
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=' . $filename);
    
    $output = fopen('php://output', 'w');
    
    // Add UTF-8 BOM for Excel compatibility
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Write headers
    fputcsv($output, $headers);
    
    // Write data rows
    foreach ($data as $row) {
        fputcsv($output, $row);
    }
    
    fclose($output);
    exit;
}

// === 3. HANDLE PRINT/PDF PREVIEW MODE ===
$print_mode = isset($_GET['print']) && $_GET['print'] === 'true';
if ($print_mode) {
    // Render clean print-friendly template
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Hospital Management System - Printable Report</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <style>
            body { font-size: 12px; background: white; padding: 20px; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            th, td { border: 1px solid #dee2e6; padding: 8px; text-align: left; }
            th { background-color: #f8f9fa !important; }
            .report-header { border-bottom: 3px double #333; padding-bottom: 10px; margin-bottom: 20px; }
        </style>
    </head>
    <body onload="window.print()">
        <div class="report-header">
            <h2>City Hospital Registry Reports</h2>
            <div class="text-uppercase fw-bold text-secondary"><?php echo sanitize($report_type); ?> Report</div>
            <div class="small text-muted">Generated on: <?php echo date('d M Y, h:i A'); ?></div>
        </div>
        
        <table class="table table-bordered">
            <thead>
                <tr>
                    <?php foreach ($headers as $head): ?>
                        <th><?php echo htmlspecialchars($head); ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($data)): ?>
                    <tr>
                        <td colspan="<?php echo count($headers); ?>" class="text-center py-3">No matching records found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($data as $row): ?>
                        <tr>
                            <?php foreach ($row as $val): ?>
                                <td><?php echo htmlspecialchars($val ?? 'N/A'); ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </body>
    </html>
    <?php
    exit;
}

// Normal UI Mode
include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold text-primary m-0"><i class="bi bi-file-earmark-bar-graph"></i> Report Compilation Center</h3>
    <div class="d-flex gap-2">
        <a href="reports.php?<?php echo htmlspecialchars($_SERVER['QUERY_STRING'] ?? '', ENT_QUOTES, 'UTF-8'); ?>&print=true" target="_blank" class="btn btn-outline-secondary"><i class="bi bi-printer"></i> Print / PDF</a>
        <a href="reports.php?<?php echo htmlspecialchars($_SERVER['QUERY_STRING'] ?? '', ENT_QUOTES, 'UTF-8'); ?>&export=csv" class="btn btn-success"><i class="bi bi-filetype-csv"></i> Export CSV</a>
    </div>
</div>

<!-- Filters Selector Form -->
<div class="card mb-4">
    <div class="card-header"><i class="bi bi-gear-fill"></i> Select Report Criteria</div>
    <div class="card-body">
        <form method="GET" action="reports.php" class="row g-3">
            <!-- Report Type selection -->
            <div class="col-md-3">
                <label for="report_type" class="form-label small fw-semibold">Report Category</label>
                <select class="form-select" id="report_type" name="report_type" onchange="this.form.submit()">
                    <option value="appointments" <?php echo $report_type === 'appointments' ? 'selected' : ''; ?>>Appointments Log</option>
                    <option value="patients" <?php echo $report_type === 'patients' ? 'selected' : ''; ?>>Patients Directory</option>
                    <option value="doctors" <?php echo $report_type === 'doctors' ? 'selected' : ''; ?>>Doctors Registry</option>
                </select>
            </div>

            <!-- Contextual Filters depending on Report Category -->
            <?php if ($report_type === 'patients'): ?>
                <div class="col-md-3">
                    <label for="status" class="form-label small fw-semibold">Account Status</label>
                    <select class="form-select" id="status" name="status">
                        <option value="">All Statuses</option>
                        <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="start_date" class="form-label small fw-semibold">Registered From</label>
                    <input type="date" class="form-control" id="start_date" name="start_date" value="<?php echo sanitize($start_date); ?>">
                </div>
                <div class="col-md-3">
                    <label for="end_date" class="form-label small fw-semibold">Registered To</label>
                    <input type="date" class="form-control" id="end_date" name="end_date" value="<?php echo sanitize($end_date); ?>">
                </div>

            <?php elseif ($report_type === 'doctors'): ?>
                <div class="col-md-3">
                    <label for="status" class="form-label small fw-semibold">Registry Status</label>
                    <select class="form-select" id="status" name="status">
                        <option value="">All Statuses</option>
                        <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="specialization" class="form-label small fw-semibold">Department Specialty</label>
                    <select class="form-select" id="specialization" name="specialization">
                        <option value="">All Specialties</option>
                        <?php foreach ($doctors as $spec): ?>
                            <option value="<?php echo $spec; ?>" <?php echo $specialization === $spec ? 'selected' : ''; ?>><?php echo sanitize($spec); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

            <?php else: // default appointments ?>
                <div class="col-md-2">
                    <label for="status" class="form-label small fw-semibold">Booking Status</label>
                    <select class="form-select" id="status" name="status">
                        <option value="">All Statuses</option>
                        <option value="Pending" <?php echo $status === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="Approved" <?php echo $status === 'Approved' ? 'selected' : ''; ?>>Approved</option>
                        <option value="Rejected" <?php echo $status === 'Rejected' ? 'selected' : ''; ?>>Rejected</option>
                        <option value="Completed" <?php echo $status === 'Completed' ? 'selected' : ''; ?>>Completed</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="specialization" class="form-label small fw-semibold">Department Specialty</label>
                    <select class="form-select" id="specialization" name="specialization">
                        <option value="">All Specialties</option>
                        <?php foreach ($doctors as $spec): ?>
                            <option value="<?php echo $spec; ?>" <?php echo $specialization === $spec ? 'selected' : ''; ?>><?php echo sanitize($spec); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="start_date" class="form-label small fw-semibold">Appt Date From</label>
                    <input type="date" class="form-control" id="start_date" name="start_date" value="<?php echo sanitize($start_date); ?>">
                </div>
                <div class="col-md-2">
                    <label for="end_date" class="form-label small fw-semibold">Appt Date To</label>
                    <input type="date" class="form-control" id="end_date" name="end_date" value="<?php echo sanitize($end_date); ?>">
                </div>
            <?php endif; ?>

            <div class="col-12 d-flex justify-content-end">
                <button type="submit" class="btn btn-primary px-4"><i class="bi bi-filter"></i> Generate Report</button>
            </div>
        </form>
    </div>
</div>

<!-- Report Display Board -->
<div class="card">
    <div class="card-header bg-light d-flex justify-content-between align-items-center">
        <span class="fw-bold text-uppercase"><i class="bi bi-table me-2"></i> Report Preview (<?php echo count($data); ?> Records)</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <?php foreach ($headers as $head): ?>
                            <th class="ps-3"><?php echo sanitize($head); ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($data)): ?>
                        <tr>
                            <td colspan="<?php echo count($headers); ?>" class="text-center py-5 text-custom-muted">No records match the selected report options.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($data as $row): ?>
                            <tr>
                                <?php foreach ($row as $key => $val): ?>
                                    <td class="ps-3">
                                        <?php 
                                        // Simple formatting checks for dates or status badges to make the preview look neat
                                        if ($val === 'active' || $val === 'Completed') {
                                            echo "<span class='badge bg-success'>".sanitize($val)."</span>";
                                        } elseif ($val === 'inactive' || $val === 'Rejected') {
                                            echo "<span class='badge bg-danger'>".sanitize($val)."</span>";
                                        } elseif ($val === 'Pending') {
                                            echo "<span class='badge bg-warning text-dark'>".sanitize($val)."</span>";
                                        } elseif ($val === 'Approved') {
                                            echo "<span class='badge bg-info text-white'>".sanitize($val)."</span>";
                                        } else {
                                            echo sanitize($val ?? 'N/A'); 
                                        }
                                        ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
