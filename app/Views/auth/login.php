<?php
require_once APP_PATH . '/Views/layout/header.php';
use App\Helpers\CSRF;
?>

<div class="auth-bg">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-sm-10 col-md-8 col-lg-5">
                
                <!-- Logo & Brand Header -->
                <div class="text-center mb-3">
                    <a href="<?php echo APP_URL; ?>/" class="text-decoration-none d-inline-block hover-scale">
                        <div class="d-inline-flex align-items-center justify-content-center bg-primary text-white rounded-circle shadow-lg mb-2" style="width: 60px; height: 60px;">
                            <i class="fa-solid fa-graduation-cap fs-3"></i>
                        </div>
                    </a>
                    <h2 class="font-outfit fw-bold tracking-tight text-dark-theme-white mb-1" style="font-size: 1.6rem;">
                        <a href="<?php echo APP_URL; ?>/" class="text-decoration-none text-dark-theme-white">Smart Campus</a>
                    </h2>
                    <p class="text-muted small m-0">Contactless Facial Biometric Verification</p>
                </div>

                <!-- Glassmorphism Card -->
                <div class="card glass-card border-0 p-3 p-sm-4">
                    <h3 class="font-outfit fw-semibold mb-3 text-dark-theme-white" style="font-size: 1.25rem;">Account Login</h3>
                    
                    <form action="<?php echo APP_URL; ?>/login" method="POST" autocomplete="off">
                        <?php echo CSRF::field(); ?>

                        <div class="mb-2.5">
                            <label for="email" class="form-label text-dark-theme-white mb-1" style="font-size: 0.9rem;">Email Address</label>
                            <div class="input-group">
                                <span class="input-group-text bg-transparent border-end-0 border-color text-muted py-1.5">
                                    <i class="fa-solid fa-envelope"></i>
                                </span>
                                <input type="email" class="form-control bg-transparent border-start-0 border-color text-dark-theme-white py-1.5" id="email" name="email" required placeholder="e.g. name@student.edu">
                            </div>
                        </div>

                        <div class="mb-2.5">
                            <div class="d-flex justify-content-between mb-1">
                                <label for="password" class="form-label m-0 text-dark-theme-white" style="font-size: 0.9rem;">Password</label>
                                <a href="<?php echo APP_URL; ?>/forgot-password" class="text-primary text-decoration-none" style="font-size: 0.85rem;">Forgot?</a>
                            </div>
                            <div class="input-group">
                                <span class="input-group-text bg-transparent border-end-0 border-color text-muted py-1.5">
                                    <i class="fa-solid fa-lock"></i>
                                </span>
                                <input type="password" class="form-control bg-transparent border-start-0 border-end-0 border-color text-dark-theme-white py-1.5" id="password" name="password" required placeholder="Enter password">
                                <button class="btn btn-outline-secondary border-start-0 border-color password-toggle py-1.5" type="button">
                                    <i class="fa-solid fa-eye text-muted"></i>
                                </button>
                            </div>
                        </div>

                        <div class="mb-3 d-flex align-items-center justify-content-between">
                            <div class="form-check m-0">
                                <input class="form-check-input border-color cursor-pointer" type="checkbox" id="remember" name="remember">
                                <label class="form-check-label text-dark-theme-white cursor-pointer" for="remember" style="font-size: 0.85rem;">
                                    Remember Me
                                </label>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2 rounded-3 fw-medium hover-scale font-outfit shadow-sm">
                            <i class="fa-solid fa-arrow-right-to-bracket me-2"></i>Sign In
                        </button>
                    </form>

                    <div class="text-center mt-3">
                        <span class="text-muted" style="font-size: 0.85rem;">New student? </span>
                        <a href="<?php echo APP_URL; ?>/register" class="text-primary text-decoration-none fw-semibold" style="font-size: 0.85rem;">Create Profile</a>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<?php
require_once APP_PATH . '/Views/layout/footer.php';
?>
