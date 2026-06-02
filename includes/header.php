<?php
// includes/header.php
// Header layout template containing metadata, CSS styles, and session initialization

// Include config and helper functions if not already included
$base_path = file_exists('config/db.php') ? '' : '../';
require_once $base_path . 'config/db.php';
require_once $base_path . 'includes/functions.php';

// Generate base url path for links
$base_url = file_exists('config/db.php') ? './' : '../';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . " - Hospital Management System" : "Hospital Management System"; ?></title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Custom Style CSS -->
    <link rel="stylesheet" href="<?php echo $base_url; ?>assets/css/style.css">
</head>
<body>
    <?php if (isset($_SESSION['user_id'])): ?>
    <div class="app-wrapper">
        <!-- Sidebar Navigation -->
        <?php include $base_path . 'includes/sidebar.php'; ?>
        
        <!-- Main Content Wrapper -->
        <div class="main-content">
            <!-- Top Navbar -->
            <?php include $base_path . 'includes/navbar.php'; ?>
            
            <!-- Page Contents Container -->
            <div class="container-fluid p-4">
                <!-- Display alerts here -->
                <?php display_alerts(); ?>
    <?php else: ?>
        <div class="container p-4">
            <!-- Display alerts here -->
            <?php display_alerts(); ?>
    <?php endif; ?>
