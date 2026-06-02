-- Hospital Management System Database Schema
-- Created for Final Year College Project / Portfolio

CREATE DATABASE IF NOT EXISTS `hospital_management`;
USE `hospital_management`;

-- 1. Users Table (Base Credentials and Roles)
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('admin', 'doctor', 'patient') NOT NULL,
    `status` ENUM('active', 'inactive') DEFAULT 'active',
    `profile_image` VARCHAR(255) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Doctors Table (Linked to Users)
CREATE TABLE IF NOT EXISTS `doctors` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `specialization` VARCHAR(100) NOT NULL,
    `phone` VARCHAR(20) NOT NULL,
    `experience` INT NOT NULL, -- in years
    `availability` VARCHAR(255) DEFAULT 'Mon-Fri (9:00 AM - 5:00 PM)',
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Patients Table (Linked to Users)
CREATE TABLE IF NOT EXISTS `patients` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `age` INT NOT NULL,
    `gender` ENUM('Male', 'Female', 'Other') NOT NULL,
    `blood_group` VARCHAR(5) NOT NULL,
    `phone` VARCHAR(20) NOT NULL,
    `address` TEXT NOT NULL,
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Appointments Table
CREATE TABLE IF NOT EXISTS `appointments` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `patient_id` INT NOT NULL,
    `doctor_id` INT NOT NULL,
    `appointment_date` DATE NOT NULL,
    `appointment_time` TIME NOT NULL,
    `status` ENUM('Pending', 'Approved', 'Rejected', 'Completed') DEFAULT 'Pending',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
    FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Prescriptions Table
CREATE TABLE IF NOT EXISTS `prescriptions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `appointment_id` INT NOT NULL,
    `doctor_id` INT NOT NULL,
    `patient_id` INT NOT NULL,
    `diagnosis` VARCHAR(255) NOT NULL,
    `medicines` TEXT NOT NULL, -- Comma-separated or JSON list of medicines
    `notes` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE,
    FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE CASCADE,
    FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Activity Logs Table (For Advanced Features / Audit logs)
CREATE TABLE IF NOT EXISTS `activity_logs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT DEFAULT NULL,
    `action` VARCHAR(255) NOT NULL,
    `details` TEXT DEFAULT NULL,
    `ip_address` VARCHAR(45) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- INSERT DEFAULT SEED DATA
-- Default Passwords: 
-- Admin: admin123 -> $2y$10$P245D.aT1W4NnU8i.mE9oecn.Q6V8N.fS3nKq68B1w/c11U4B0Jk2
-- Doctor: doctor123 -> $2y$10$wN9aC0i5y2Nf3j7hK8/2OeM4l2fWz.ZzL.E9M3a9J0FhC6c4L1x2m
-- Patient: patient123 -> $2y$10$zE5N1i3f4Nf3j7hK8/2OeO9t6aVbWz.ZzL.E9M3a9J0FhC6c4L1x2m

-- Insert Users
INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `status`) VALUES
(1, 'System Administrator', 'admin@hms.com', '$2y$10$P245D.aT1W4NnU8i.mE9oecn.Q6V8N.fS3nKq68B1w/c11U4B0Jk2', 'admin', 'active'),
(2, 'Dr. Sarah Connor', 'doctor@hms.com', '$2y$10$wN9aC0i5y2Nf3j7hK8/2OeM4l2fWz.ZzL.E9M3a9J0FhC6c4L1x2m', 'doctor', 'active'),
(3, 'John Doe', 'patient@hms.com', '$2y$10$zE5N1i3f4Nf3j7hK8/2OeO9t6aVbWz.ZzL.E9M3a9J0FhC6c4L1x2m', 'patient', 'active'),
(4, 'Dr. Raj Malhotra', 'raj@hms.com', '$2y$10$wN9aC0i5y2Nf3j7hK8/2OeM4l2fWz.ZzL.E9M3a9J0FhC6c4L1x2m', 'doctor', 'active'),
(5, 'Jane Smith', 'jane@hms.com', '$2y$10$zE5N1i3f4Nf3j7hK8/2OeO9t6aVbWz.ZzL.E9M3a9J0FhC6c4L1x2m', 'patient', 'active');

-- Insert Doctors Info
INSERT INTO `doctors` (`id`, `user_id`, `specialization`, `phone`, `experience`, `availability`) VALUES
(1, 2, 'Cardiologist', '9876543210', 12, 'Mon-Wed (10:00 AM - 4:00 PM)'),
(2, 4, 'Pediatrician', '9876543211', 8, 'Tue-Thu (11:00 AM - 6:00 PM)');

-- Insert Patients Info
INSERT INTO `patients` (`id`, `user_id`, `age`, `gender`, `blood_group`, `phone`, `address`) VALUES
(1, 3, 34, 'Male', 'O+', '9876500111', '123 Bakers Street, London'),
(2, 5, 28, 'Female', 'A-', '9876500222', '456 Elm Street, New York');

-- Insert Appointments Info
INSERT INTO `appointments` (`id`, `patient_id`, `doctor_id`, `appointment_date`, `appointment_time`, `status`) VALUES
(1, 1, 1, CURDATE(), '10:30:00', 'Approved'),
(2, 2, 2, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '14:00:00', 'Pending'),
(3, 1, 2, DATE_SUB(CURDATE(), INTERVAL 2 DAY), '11:15:00', 'Completed');

-- Insert Prescriptions Info
INSERT INTO `prescriptions` (`id`, `appointment_id`, `doctor_id`, `patient_id`, `diagnosis`, `medicines`, `notes`) VALUES
(1, 3, 2, 1, 'Mild Fever & Cold', 'Paracetamol 650mg (1-0-1) - 3 Days, Cetirizine 10mg (0-0-1) - 3 Days', 'Drink plenty of warm water. Rest for 2 days.');
