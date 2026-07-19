<?php
use App\Core\Session;
?>
    <!-- JS Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.12/dist/sweetalert2.all.min.js"></script>
    <script src="<?php echo APP_URL; ?>/public/js/main.js"></script>

    <!-- Auto Flash Messages Alert Trigger -->
    <?php if (Session::hasFlash('success')): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'success',
                    title: 'Success',
                    text: <?php echo json_encode(Session::getFlash('success')); ?>,
                    timer: 4000,
                    timerProgressBar: true,
                    confirmButtonColor: '#0d6efd'
                });
            });
        </script>
    <?php endif; ?>

    <?php if (Session::hasFlash('error')): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: <?php echo json_encode(Session::getFlash('error')); ?>,
                    confirmButtonColor: '#dc3545'
                });
            });
        </script>
    <?php endif; ?>
</body>
</html>
