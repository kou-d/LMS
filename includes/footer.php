</div> <!-- End container main-content -->

<footer class="bg-white text-center py-4 mt-5 border-top shadow-sm">
    <div class="container">
        <p class="mb-0 text-muted">&copy; <?php echo date('Y'); ?> Hệ thống Quản lý Thư viện. All rights reserved.</p>
    </div>
</footer>

<!-- Bootstrap JS Bundle with Popper -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- Custom JS -->
<script>
    // Tự động ẩn thông báo flash sau 5 giây
    document.addEventListener("DOMContentLoaded", function() {
        setTimeout(function() {
            var alerts = document.querySelectorAll('.alert:not(.alert-permanent)');
            alerts.forEach(function(alert) {
                var bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
    });
</script>
</body>
</html>