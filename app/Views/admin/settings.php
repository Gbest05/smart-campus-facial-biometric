<?php
require_once APP_PATH . '/Views/layout/header.php';
require_once APP_PATH . '/Views/layout/sidebar_admin.php';
use App\Helpers\CSRF;
?>

<main class="main-content">
    <!-- Navbar Top -->
    <div class="navbar-top">
        <button class="btn d-md-none border-0 text-muted me-2" onclick="toggleSidebar()">
            <i class="fa-solid fa-bars fs-4"></i>
        </button>
        <h4 class="font-outfit fw-bold m-0 text-dark-theme-white">Global System Settings</h4>
    </div>

    <!-- Main Container -->
    <div class="container-fluid p-0">
        <div class="row">
            <div class="col-12 col-xl-10">
                
                <div class="card glass-card border-0 p-4 shadow-sm mb-4">
                    <h5 class="font-outfit fw-semibold mb-4 text-dark-theme-white">System Settings Details</h5>
                    
                    <form action="<?php echo APP_URL; ?>/admin/settings/save" method="POST" enctype="multipart/form-data" autocomplete="off">
                        <?php echo CSRF::field(); ?>

                        <div class="row g-3">
                            <!-- System Name -->
                            <div class="col-md-6 mb-3">
                                <label for="system_name" class="form-label text-dark-theme-white">System Name</label>
                                <input type="text" class="form-control bg-transparent border-color text-dark-theme-white font-outfit" id="system_name" name="system_name" value="<?php echo htmlspecialchars($settings['system_name'] ?? 'Smart Campus Verification System'); ?>" required>
                            </div>

                            <!-- University Name -->
                            <div class="col-md-6 mb-3">
                                <label for="university_name" class="form-label text-dark-theme-white">University Name</label>
                                <input type="text" class="form-control bg-transparent border-color text-dark-theme-white font-outfit" id="university_name" name="university_name" value="<?php echo htmlspecialchars($settings['university_name'] ?? 'State University'); ?>" required>
                            </div>

                            <!-- Verification Similarity Threshold -->
                            <div class="col-md-6 mb-3">
                                <label for="verification_threshold" class="form-label text-dark-theme-white">Verification Similarity Threshold</label>
                                <div class="d-flex align-items-center gap-3">
                                    <input type="range" class="form-range flex-grow-1" id="verification_threshold" name="verification_threshold" min="0.4" max="0.9" step="0.05" value="<?php echo htmlspecialchars($settings['verification_threshold'] ?? '0.60'); ?>" oninput="updateSliderLabel(this.value)">
                                    <span class="badge bg-primary fs-6 font-outfit" id="threshold-val-label"><?php echo htmlspecialchars($settings['verification_threshold'] ?? '0.60'); ?></span>
                                </div>
                                <div class="form-text text-muted" style="font-size: 0.75rem;">Adjust comparison tolerance. Recommended range: 0.55 - 0.65.</div>
                            </div>

                            <!-- Session Timeout -->
                            <div class="col-md-6 mb-3">
                                <label for="session_timeout" class="form-label text-dark-theme-white">Session Idle Timeout (seconds)</label>
                                <input type="number" class="form-control bg-transparent border-color text-dark-theme-white font-outfit" id="session_timeout" name="session_timeout" value="<?php echo htmlspecialchars($settings['session_timeout'] ?? '1800'); ?>" required>
                                <div class="form-text text-muted" style="font-size: 0.75rem;">Duration before user is requested to verify face again. (1800s = 30 minutes).</div>
                            </div>

                            <!-- System Logo -->
                            <div class="col-md-12 mb-3">
                                <label class="form-label text-dark-theme-white">University Logo</label>
                                <?php if (!empty($settings['logo'])): ?>
                                    <div class="mb-2">
                                        <img src="<?php echo APP_URL . $settings['logo']; ?>" alt="Logo Preview" class="img-thumbnail" style="max-height: 80px;">
                                    </div>
                                <?php endif; ?>
                                <input type="file" class="form-control bg-transparent border-color text-dark-theme-white" name="logo" accept="image/*">
                            </div>

                            <hr class="border-color my-4">
                            <h5 class="font-outfit fw-semibold mb-3 text-dark-theme-white">Email Server Configurations (SMTP)</h5>

                            <!-- SMTP Host -->
                            <div class="col-md-6 mb-3">
                                <label for="email_host" class="form-label text-dark-theme-white">SMTP Host</label>
                                <input type="text" class="form-control bg-transparent border-color text-dark-theme-white font-outfit" id="email_host" name="email_host" value="<?php echo htmlspecialchars($settings['email_host'] ?? ''); ?>" placeholder="smtp.mailtrap.io">
                            </div>

                            <!-- SMTP Port -->
                            <div class="col-md-3 mb-3">
                                <label for="email_port" class="form-label text-dark-theme-white">SMTP Port</label>
                                <input type="number" class="form-control bg-transparent border-color text-dark-theme-white font-outfit" id="email_port" name="email_port" value="<?php echo htmlspecialchars($settings['email_port'] ?? '587'); ?>">
                            </div>

                            <!-- SMTP Username -->
                            <div class="col-md-6 mb-3">
                                <label for="email_username" class="form-label text-dark-theme-white">SMTP Username</label>
                                <input type="text" class="form-control bg-transparent border-color text-dark-theme-white" id="email_username" name="email_username" value="<?php echo htmlspecialchars($settings['email_username'] ?? ''); ?>">
                            </div>

                            <!-- SMTP Password -->
                            <div class="col-md-6 mb-4">
                                <label for="email_password" class="form-label text-dark-theme-white">SMTP Password</label>
                                <input type="password" class="form-control bg-transparent border-color text-dark-theme-white" id="email_password" name="email_password" value="<?php echo htmlspecialchars($settings['email_password'] ?? ''); ?>" placeholder="••••••••••••">
                            </div>
                            <hr class="border-color my-4">
                            <h5 class="font-outfit fw-semibold mb-3 text-dark-theme-white">Landing Page Customization</h5>

                            <!-- Hero Section Title -->
                            <div class="col-md-12 mb-3">
                                <label for="landing_hero_title" class="form-label text-dark-theme-white">Hero Section Title</label>
                                <input type="text" class="form-control bg-transparent border-color text-dark-theme-white font-outfit" id="landing_hero_title" name="landing_hero_title" value="<?php echo htmlspecialchars($settings['landing_hero_title'] ?? 'Contactless Biometric Face Verification'); ?>" required>
                            </div>

                            <!-- Hero Section Description -->
                            <div class="col-md-12 mb-3">
                                <label for="landing_hero_desc" class="form-label text-dark-theme-white">Hero Section Description</label>
                                <textarea class="form-control bg-transparent border-color text-dark-theme-white" id="landing_hero_desc" name="landing_hero_desc" rows="3" required><?php echo htmlspecialchars($settings['landing_hero_desc'] ?? 'Unlock secure access to campus resources. Harnessing advanced InsightFace recognition and active liveness verification metrics to guarantee authentic, spoof-proof student gating.'); ?></textarea>
                            </div>

                            <!-- Showcase Title -->
                            <div class="col-md-12 mb-3">
                                <label for="landing_showcase_title" class="form-label text-dark-theme-white">Showcase Section Title</label>
                                <input type="text" class="form-control bg-transparent border-color text-dark-theme-white font-outfit" id="landing_showcase_title" name="landing_showcase_title" value="<?php echo htmlspecialchars($settings['landing_showcase_title'] ?? 'Seamless Smart Campus Integration'); ?>" required>
                            </div>

                            <!-- Showcase Description -->
                            <div class="col-md-12 mb-3">
                                <label for="landing_showcase_desc" class="form-label text-dark-theme-white">Showcase Description</label>
                                <textarea class="form-control bg-transparent border-color text-dark-theme-white" id="landing_showcase_desc" name="landing_showcase_desc" rows="3" required><?php echo htmlspecialchars($settings['landing_showcase_desc'] ?? 'Our facial biometric verification engine connects effortlessly to your existing campus infrastructures. Speed up student queues and secure administrative spaces with modern web services.'); ?></textarea>
                            </div>

                            <!-- Showcase Image Upload -->
                            <div class="col-md-12 mb-3">
                                <label class="form-label text-dark-theme-white">Showcase Section Illustration Image</label>
                                <div class="mb-2">
                                    <img src="<?php echo APP_URL; ?>/public/assets/campus_showcase.jpg?t=<?php echo time(); ?>" alt="Showcase Preview" class="img-thumbnail" style="max-height: 150px;">
                                </div>
                                <input type="file" class="form-control bg-transparent border-color text-dark-theme-white" name="landing_showcase_image" accept="image/*">
                                <div class="form-text text-muted" style="font-size: 0.75rem;">Upload an image to replace the main showcase graphic layout (PNG or JPG).</div>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary px-4 py-2.5 rounded-3 fw-medium hover-scale font-outfit shadow-sm">
                            <i class="fa-solid fa-floppy-disk me-2"></i>Save Configuration
                        </button>
                    </form>
                </div>

            </div>
        </div>
    </div>
</main>

<script>
    function updateSliderLabel(val) {
        document.getElementById('threshold-val-label').innerText = val;
    }
</script>

<?php
require_once APP_PATH . '/Views/layout/footer.php';
?>
