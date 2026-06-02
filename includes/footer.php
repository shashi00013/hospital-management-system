<?php
// includes/footer.php
// Footer layout template containing closing HTML structure and JS scripts

$base_url = file_exists('config/db.php') ? './' : '../';
?>
            </div> <!-- Close container-fluid or container -->
            
            <?php if (isset($_SESSION['user_id'])): ?>
            <!-- Footer brand info inside main panel -->
            <footer class="mt-auto py-3 bg-transparent text-center border-top border-light-subtle">
                <span class="text-custom-muted small">© <?php echo date('Y'); ?> Hospital Management System. Built for Evaluation.</span>
            </footer>
            <?php endif; ?>
        </div> <!-- Close main-content -->
    </div> <!-- Close app-wrapper (if logged in) -->

    <!-- Bootstrap 5 JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom Theme JS -->
    <script src="<?php echo $base_url; ?>assets/js/main.js"></script>
</body>
</html>
