<?php
require_once APP_PATH . '/Views/layout/header.php';
use App\Helpers\CSRF;
?>

<div class="auth-bg">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-sm-10 col-md-8 col-lg-5">
                
                <!-- Logo & Brand Header -->
                <div class="text-center mb-4">
                    <div class="d-inline-flex align-items-center justify-content-center bg-primary text-white rounded-circle shadow-lg mb-3" style="width: 70px; height: 70px;">
                        <i class="fa-solid fa-lock-open fs-2"></i>
                    </div>
                    <h2 class="font-outfit fw-bold tracking-tight text-dark-theme-white">New Password</h2>
                    <p class="text-muted">Specify your new profile password credentials</p>
                </div>

                <!-- Glassmorphism Card -->
                <div class="card glass-card border-0 p-4 p-sm-5">
                    <h3 class="font-outfit fw-semibold mb-4 text-dark-theme-white">Set Password</h3>
                    
                    <form action="<?php echo APP_URL; ?>/reset-password/<?php echo $token; ?>" method="POST" autocomplete="off" onsubmit="return validatePasswords()">
                        <?php echo CSRF::field(); ?>

                        <div class="mb-3">
                            <label for="password" class="form-label text-dark-theme-white">New Password</label>
                            <div class="input-group">
                                <span class="input-group-text bg-transparent border-end-0 border-color text-muted">
                                    <i class="fa-solid fa-lock"></i>
                                </span>
                                <input type="password" class="form-control bg-transparent border-start-0 border-end-0 border-color text-dark-theme-white" id="password" name="password" required placeholder="Min 6 characters">
                                <button class="btn btn-outline-secondary border-start-0 border-color password-toggle" type="button">
                                    <i class="fa-solid fa-eye text-muted"></i>
                                </button>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="confirm_password" class="form-label text-dark-theme-white">Confirm Password</label>
                            <div class="input-group">
                                <span class="input-group-text bg-transparent border-end-0 border-color text-muted">
                                    <i class="fa-solid fa-circle-check"></i>
                                </span>
                                <input type="password" class="form-control bg-transparent border-start-0 border-end-0 border-color text-dark-theme-white" id="confirm_password" name="confirm_password" required placeholder="Confirm password">
                                <button class="btn btn-outline-secondary border-start-0 border-color password-toggle" type="button">
                                    <i class="fa-solid fa-eye text-muted"></i>
                                </button>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2.5 rounded-3 fw-medium hover-scale font-outfit shadow-sm">
                            <i class="fa-solid fa-key me-2"></i>Reset Password
                        </button>
                    </form>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
    function validatePasswords() {
        const pass = document.getElementById('password').value;
        const conf = document.getElementById('confirm_password').value;

        if (pass !== conf) {
            Swal.fire({
                icon: 'error',
                title: 'Mismatch',
                text: 'Passwords do not match.',
                confirmButtonColor: '#dc3545'
            });
            return false;
        }
        return true;
    }
</script>

<?php
require_once APP_PATH . '/Views/layout/footer.php';
?>
