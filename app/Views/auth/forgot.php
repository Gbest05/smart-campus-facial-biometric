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
                        <i class="fa-solid fa-key fs-2"></i>
                    </div>
                    <h2 class="font-outfit fw-bold tracking-tight text-dark-theme-white">Reset Password</h2>
                    <p class="text-muted">Enter your registered email to receive a recovery link</p>
                </div>

                <!-- Glassmorphism Card -->
                <div class="card glass-card border-0 p-4 p-sm-5">
                    <h3 class="font-outfit fw-semibold mb-4 text-dark-theme-white">Forgot Password</h3>
                    
                    <form action="<?php echo APP_URL; ?>/forgot-password" method="POST" autocomplete="off">
                        <?php echo CSRF::field(); ?>

                        <div class="mb-4">
                            <label for="email" class="form-label text-dark-theme-white">Email Address</label>
                            <div class="input-group">
                                <span class="input-group-text bg-transparent border-end-0 border-color text-muted">
                                    <i class="fa-solid fa-envelope"></i>
                                </span>
                                <input type="email" class="form-control bg-transparent border-start-0 border-color text-dark-theme-white" id="email" name="email" required placeholder="e.g. yourname@student.edu">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2.5 rounded-3 fw-medium hover-scale font-outfit shadow-sm">
                            <i class="fa-solid fa-paper-plane me-2"></i>Send Recovery Link
                        </button>
                    </form>

                    <div class="text-center mt-4">
                        <a href="<?php echo APP_URL; ?>/login" class="text-primary text-decoration-none fw-semibold" style="font-size: 0.9rem;">
                            <i class="fa-solid fa-arrow-left me-1"></i>Back to Sign In
                        </a>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<?php
require_once APP_PATH . '/Views/layout/footer.php';
?>
