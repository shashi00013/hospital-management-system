// assets/js/main.js
// Common frontend interactions, dynamic AJAX handlers and Theme Controller

document.addEventListener('DOMContentLoaded', function() {
    // === 1. LIGHT/DARK THEME TOGGLE CONTROLLER ===
    const themeToggleBtn = document.getElementById('theme-toggle');
    const currentTheme = localStorage.getItem('theme') || 'light';
    
    // Set initial theme
    document.documentElement.setAttribute('data-theme', currentTheme);
    updateThemeIcon(currentTheme);

    if (themeToggleBtn) {
        themeToggleBtn.addEventListener('click', function() {
            let theme = document.documentElement.getAttribute('data-theme');
            let newTheme = theme === 'dark' ? 'light' : 'dark';
            
            document.documentElement.setAttribute('data-theme', newTheme);
            localStorage.setItem('theme', newTheme);
            updateThemeIcon(newTheme);
        });
    }

    function updateThemeIcon(theme) {
        const icon = document.querySelector('#theme-toggle i');
        if (icon) {
            if (theme === 'dark') {
                icon.className = 'bi bi-sun-fill text-warning';
            } else {
                icon.className = 'bi bi-moon-stars-fill text-dark';
            }
        }
    }

    // === 2. MOBILE SIDEBAR TOGGLE ===
    const sidebarToggle = document.getElementById('sidebarCollapse');
    const sidebar = document.querySelector('.sidebar');
    
    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener('click', function() {
            sidebar.classList.toggle('show');
        });
    }

    // Close sidebar on mobile when clicking outside
    document.addEventListener('click', function(e) {
        if (window.innerWidth <= 768 && sidebar && sidebar.classList.contains('show')) {
            if (!sidebar.contains(e.target) && !sidebarToggle.contains(e.target)) {
                sidebar.classList.remove('show');
            }
        }
    });

    // === 3. PASSWORD SHOW/HIDE TOGGLE ===
    const togglePasswordBtns = document.querySelectorAll('.toggle-password');
    togglePasswordBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const targetId = this.getAttribute('data-target');
            const targetInput = document.getElementById(targetId);
            if (targetInput) {
                const icon = this.querySelector('i');
                if (targetInput.type === 'password') {
                    targetInput.type = 'text';
                    icon.classList.replace('bi-eye-fill', 'bi-eye-slash-fill');
                } else {
                    targetInput.type = 'password';
                    icon.classList.replace('bi-eye-slash-fill', 'bi-eye-fill');
                }
            }
        });
    });

    // === 4. AJAX SYSTEM HELPER FOR APPOINTMENT STATUS UPDATES ===
    window.updateAppointmentStatus = function(appointmentId, newStatus, rowId = null) {
        if (!confirm(`Are you sure you want to change the status to ${newStatus}?`)) {
            return;
        }

        const formData = new FormData();
        formData.append('appointment_id', appointmentId);
        formData.append('status', newStatus);
        formData.append('action', 'update_status');

        // Send AJAX request
        fetch('../includes/ajax_handlers.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update badge styling and UI dynamically
                if (rowId) {
                    const badge = document.querySelector(`#badge-${appointmentId}`);
                    if (badge) {
                        badge.textContent = newStatus;
                        badge.className = 'badge ' + getStatusBadgeClass(newStatus);
                    }
                    
                    // Show small notification alert
                    showToast('success', 'Appointment status updated successfully.');
                    
                    // Reload if we are on dashboard to refresh counters, or just update UI
                    setTimeout(() => { location.reload(); }, 1000);
                } else {
                    location.reload();
                }
            } else {
                showToast('danger', data.message || 'Error occurred while updating status.');
            }
        })
        .catch(err => {
            console.error(err);
            showToast('danger', 'System error occurred.');
        });
    };

    function getStatusBadgeClass(status) {
        switch (status) {
            case 'Pending': return 'bg-warning text-dark';
            case 'Approved': return 'bg-info text-white';
            case 'Rejected': return 'bg-danger';
            case 'Completed': return 'bg-success';
            default: return 'bg-secondary';
        }
    }

    // === 5. TOAST NOTIFICATION UTILITY ===
    window.showToast = function(type, message) {
        const toastContainer = document.getElementById('toast-container');
        if (!toastContainer) {
            // If container doesn't exist, create it
            const container = document.createElement('div');
            container.id = 'toast-container';
            container.className = 'position-fixed bottom-0 end-0 p-3';
            container.style.zIndex = '1050';
            document.body.appendChild(container);
        }
        
        const id = 'toast-' + Date.now();
        const toastHTML = `
            <div id="${id}" class="toast align-items-center text-white bg-${type === 'danger' ? 'danger' : (type === 'success' ? 'success' : 'warning')} border-0" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                    <div class="toast-body">
                        ${message}
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
            </div>
        `;
        
        document.getElementById('toast-container').insertAdjacentHTML('beforeend', toastHTML);
        const toastElement = document.getElementById(id);
        const bsToast = new bootstrap.Toast(toastElement, { delay: 4000 });
        bsToast.show();
        
        // Remove from DOM after hidden
        toastElement.addEventListener('hidden.bs.toast', function () {
            toastElement.remove();
        });
    };
});
