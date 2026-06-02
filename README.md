# City Hospital Management System (HMS)

City Hospital Management System is a production-ready, full-stack medical registry portal built with **PHP 8+**, **MySQL**, and **Bootstrap 5**. Designed with a clean healthcare theme, this application supports three distinct user roles (Administrators, Doctors, and Patients) to orchestrate appointment bookings, clinical prescriptions, system credentials audits, and reporting.

---

## 🛠️ Technologies Used

* **Frontend:** HTML5, CSS3, Bootstrap 5, JavaScript (AJAX / Fetch API), Bootstrap Icons, Chart.js
* **Backend:** PHP 8.0+
* **Database:** MySQL 5.7+ / 8.0
* **Security Standards:** Cryptographic CSRF Tokens, Parameterized prepared statements (PDO), BCrypt Password Hashing (`password_hash`), XSS Output Escaping (`htmlspecialchars`), Secure profile image upload validations.

---

## 🌟 Key Features

### 1. Administrator Dashboard
* **Dynamic Analytics Cards:** Monitor real-time counts for active doctors, registered patients, and today's upcoming checkups.
* **Chart.js Visualizations:** Doughnut plots for appointment status distributions and bar charts for monthly booking frequencies.
* **Doctor CRUD Management:** Full registration, details updates, custom availability hours, and secure profile deletions.
* **Patient Case Logs:** Access patient demographics, residential addresses, and check visit history timelines.
* **System Users Control:** Toggle login status flags (Active/Inactive) to block account access instantly, and execute administrative password resets.
* **Dynamic Reports Compiler:** Generate patient directories, appointments, and doctor registry logs. Export tables directly to **CSV** or open printable previews.

### 2. Doctor Portal
* **Pending Visites Queue:** Approve, reject, or cancel appointment timeslots dynamically.
* **Clinical Prescriptions Composer:** Issue diagnoses, input medications/dosage tables, and final advice fields. फाइनल prescription submission completes the appointment booking.
* **Case Archive:** Search patient visit history, previous prescriptions, and diagnosis timeline.
* **Workstation Profile:** Configure weekly availability slots, update phone numbers, and upload profile pictures.

### 3. Patient Portal
* **Checkup Scheduler:** Interactive doctor dropdown search showing real-time availability hours.
* **My Health Records:** Check active appointments booking statuses, read past doctor prescriptions, and print detailed Rx sheets.
* **Personal Profile File:** Manage contact numbers, residential address, age, gender, blood group, and upload profile avatars.

---

## 📂 Folder Structure

```text
hospital-management-system/
├── admin/                  # Administrative controllers
│   ├── dashboard.php
│   ├── doctors.php
│   ├── patients.php
│   ├── appointments.php
│   ├── reports.php
│   └── users.php
├── doctor/                 # Physician workstation files
│   ├── dashboard.php
│   ├── appointments.php
│   ├── patients.php
│   ├── prescriptions.php
│   └── profile.php
├── patient/                # Patient dashboard files
│   ├── dashboard.php
│   ├── appointments.php
│   ├── prescriptions.php
│   └── profile.php
├── assets/                 # Static asset directories
│   ├── css/
│   │   └── style.css       # Healthcare theme variables and stylesheets
│   ├── js/
│   │   └── main.js        # Global AJAX controllers and UI toggles
│   ├── uploads/            # Profile avatar uploads
│   └── images/
├── config/
│   └── db.php              # Secure PDO Database Connection configuration
├── includes/
│   ├── auth.php            # Session validation guards
│   ├── functions.php       # Sanitizers, CSRF, and flash alerts helpers
│   ├── ajax_handlers.php   # Central server-side AJAX processors
│   ├── header.php
│   ├── footer.php
│   ├── navbar.php
│   └── sidebar.php
├── index.php               # Landing portal entry screen
├── login.php               # Secure credential authenticator
├── register.php            # Patient account signup
├── forgot-password.php     # Simulated password reset
├── logout.php              # Session cleaning controller
├── schema.sql              # Database Tables and mock seed inserts
└── README.md               # Setup guidelines
```

---

## 🚀 Installation & Database Setup

### Prerequisites
* Install a local web server environment (e.g. **XAMPP**, **WAMP**, **Laragon**) containing PHP 8.0+ and MySQL database.
* Clone or copy the project folder directly into your server's root directory (e.g. `htdocs/` for XAMPP).

### Setup Instructions
1. **Launch MySQL Database:** Start MySQL service inside your server control panel.
2. **Import Database Schema:**
   * Open **phpMyAdmin** (`http://localhost/phpmyadmin`).
   * Create a new database named `hospital_management`.
   * Select the database, click the **Import** tab, browse and select the [schema.sql](file:///c:/Users/SHASHI/Desktop/New%20folder%20(3)/schema.sql) file from the root folder, and click **Go**.
3. **Database Configuration:**
   * Open [db.php](file:///c:/Users/SHASHI/Desktop/New%20folder%20(3)/config/db.php) and adjust credentials (host, dbname, username, password) to match your local server environment if they differ from the defaults (username: `root`, password: empty).
4. **Access Portal:**
   * Start your Apache server.
   * Open your browser and navigate to: `http://localhost/hospital-management-system/index.php` (or path relative to your web server root).

---

## 🔑 Demo Access Credentials

| Role | Username | Password |
| :--- | :--- | :--- |
| **System Administrator** | `admin@hms.com` | `admin123` |
| **Medical Doctor** | `doctor@hms.com` | `doctor123` |
| **Registered Patient** | `patient@hms.com` | `patient123` |

---

## 🛡️ Security Implementation Details

1. **SQL Injection Blockers:** All database communications utilize PHP Data Objects (PDO) with strict parameterized prepared statements. Raw input concatenations are strictly forbidden.
2. **XSS Prevention:** Output escaping wrapper (`htmlspecialchars`) sanitizes all user data printed to the screen.
3. **CSRF Protection:** Tokens are cryptographically generated and stored in session parameters, verifying form origins on all critical updates (profile changes, appointment bookings, role adjustments).
4. **Avatar Uploader Sanity:** Strict check validations are enforced on dynamic avatar uploads, verifying exact image MIME types (`image/jpeg`, `image/png`) and blocking files larger than 2MB.

---

## 🔮 Future Scope
* **Live Video Consultation:** Integrate WebRTC or Zoom APIs for virtual physician consultations.
* **Billing and Invoice Portal:** Auto-generate invoices for completed consultations and medication prescriptions, supporting online payment integrations.
* **Auto Email Notifications:** Connect PHPMailer to dispatch actual email notifications for appointment approvals and password reset links.
