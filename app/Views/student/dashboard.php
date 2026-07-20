<?php
require_once APP_PATH . '/Views/layout/header.php';
require_once APP_PATH . '/Views/layout/sidebar_student.php';
?>

<main class="main-content">
    <!-- Navbar Top -->
    <div class="navbar-top d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center">
            <button class="btn d-md-none border-0 text-muted me-2" onclick="toggleSidebar()">
                <i class="fa-solid fa-bars fs-4"></i>
            </button>
            <h4 class="font-outfit fw-bold m-0 text-dark-theme-white">Student Dashboard</h4>
        </div>
        <div>
            <span class="text-muted font-outfit" style="font-size: 0.9rem;"><?php echo date('l, F j, Y'); ?></span>
        </div>
    </div>

    <!-- Main Container -->
    <div class="container-fluid p-0">
        
        <!-- Welcome Jumbotron -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card glass-card border-0 p-4 shadow-sm bg-gradient-primary text-white" style="background: linear-gradient(135deg, #0d6efd 0%, #0a4fba 100%);">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h2 class="font-outfit fw-bold mb-2">Welcome Back, <?php echo htmlspecialchars($profile['full_name'] ?? 'Student'); ?>!</h2>
                            <p class="m-0 text-white-50">Your biometric session is active. You have full access to campus services.</p>
                        </div>
                        <div class="col-md-4 text-md-end mt-3 mt-md-0">
                            <span class="badge bg-white text-primary px-3 py-2 fs-6 rounded-pill shadow-sm">
                                <i class="fa-solid fa-circle-check text-success me-1"></i> Verified
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Left Column: Profile Card & Recent Logins -->
            <div class="col-lg-8">
                
                <!-- Student Profile Details -->
                <div class="card glass-card border-0 p-4 shadow-sm mb-4">
                    <h5 class="font-outfit fw-semibold mb-4 text-dark-theme-white">Academic & Biometric Profile</h5>
                    <div class="row align-items-center">
                        <!-- Biometric Photo Section -->
                        <div class="col-md-3 text-center mb-4 mb-md-0 border-md-end pe-md-4">
                            <?php
                            $userId = \App\Core\Session::get('user_id');
                            $faceImgPath = '/public/face_images/enrolled_' . $userId . '.jpg';
                            $faceImgUrl = APP_URL . $faceImgPath;
                            $hasFaceImg = file_exists(ROOT_PATH . $faceImgPath);
                            ?>
                            <div class="position-relative d-inline-block">
                                <?php if ($hasFaceImg): ?>
                                    <img src="<?php echo $faceImgUrl; ?>?t=<?php echo filemtime(ROOT_PATH . $faceImgPath); ?>" alt="Registered Biometric Face" class="img-fluid rounded-4 shadow border border-primary p-1" style="width: 130px; height: 130px; object-fit: cover;">
                                <?php else: ?>
                                    <div class="bg-primary-light text-primary rounded-4 d-flex align-items-center justify-content-center border border-primary p-1" style="width: 130px; height: 130px; margin: 0 auto;">
                                        <i class="fa-solid fa-user-shield fs-1"></i>
                                    </div>
                                <?php endif; ?>
                                <span class="position-absolute bottom-0 start-50 translate-middle-x badge bg-success px-2 py-1 rounded-pill shadow" style="font-size: 0.7rem; white-space: nowrap; bottom: -8px !important;">
                                    <i class="fa-solid fa-fingerprint me-1"></i>Enrolled Face
                                </span>
                            </div>
                        </div>

                        <!-- Academic Details Section -->
                        <div class="col-md-9 ps-md-4">
                            <div class="row g-3">
                                <div class="col-6 col-sm-4">
                                    <span class="d-block text-muted" style="font-size: 0.8rem;">MATRIC NUMBER</span>
                                    <span class="fw-semibold text-dark-theme-white font-outfit"><?php echo htmlspecialchars($profile['matric_number']); ?></span>
                                </div>
                                <div class="col-6 col-sm-4">
                                    <span class="d-block text-muted" style="font-size: 0.8rem;">FACULTY</span>
                                    <span class="fw-semibold text-dark-theme-white"><?php echo htmlspecialchars($profile['faculty_name']); ?></span>
                                </div>
                                <div class="col-6 col-sm-4">
                                    <span class="d-block text-muted" style="font-size: 0.8rem;">DEPARTMENT</span>
                                    <span class="fw-semibold text-dark-theme-white"><?php echo htmlspecialchars($profile['department_name']); ?></span>
                                </div>
                                <div class="col-6 col-sm-4">
                                    <span class="d-block text-muted" style="font-size: 0.8rem;">PROGRAMME</span>
                                    <span class="fw-semibold text-dark-theme-white"><?php echo htmlspecialchars($profile['programme']); ?></span>
                                </div>
                                <div class="col-6 col-sm-4">
                                    <span class="d-block text-muted" style="font-size: 0.8rem;">LEVEL</span>
                                    <span class="fw-semibold text-dark-theme-white font-outfit"><?php echo htmlspecialchars($profile['level']); ?> L</span>
                                </div>
                                <div class="col-6 col-sm-4">
                                    <span class="d-block text-muted" style="font-size: 0.8rem;">PHONE NUMBER</span>
                                    <span class="fw-semibold text-dark-theme-white font-outfit"><?php echo htmlspecialchars($profile['phone_number']); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Last Login / Verification Details -->
                <div class="card glass-card border-0 p-4 shadow-sm mb-4">
                    <h5 class="font-outfit fw-semibold mb-3 text-dark-theme-white">Last Login Verification</h5>
                    <?php if ($lastLogin): ?>
                        <div class="d-flex align-items-center justify-content-between p-3 bg-light-gray rounded-3">
                            <div class="d-flex align-items-center gap-3">
                                <div class="bg-primary-light text-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                                    <i class="fa-solid fa-desktop fs-5"></i>
                                </div>
                                <div>
                                    <span class="d-block fw-semibold text-dark-theme-white"><?php echo htmlspecialchars($lastLogin['device']); ?> &bull; <?php echo htmlspecialchars($lastLogin['browser']); ?></span>
                                    <small class="text-muted">IP Address: <?php echo htmlspecialchars($lastLogin['ip_address']); ?></small>
                                </div>
                            </div>
                            <div class="text-end">
                                <span class="d-block fw-semibold text-dark-theme-white font-outfit"><?php echo date('M j, Y', strtotime($lastLogin['date'])); ?></span>
                                <small class="text-muted font-outfit"><?php echo date('h:i A', strtotime($lastLogin['time'])); ?></small>
                            </div>
                        </div>
                    <?php else: ?>
                        <p class="text-muted m-0">No recent verification attempts found.</p>
                    <?php endif; ?>
                </div>

            </div>

            <!-- Right Column: Announcements & Summary Stats -->
            <div class="col-lg-4">
                
                <!-- Quick Stats -->
                <div class="row g-3 mb-4">
                    <div class="col-6">
                        <div class="card glass-card border-0 p-3 text-center shadow-sm">
                            <span class="d-block text-muted" style="font-size: 0.75rem;">VERIFICATIONS</span>
                            <span class="fs-3 fw-bold text-dark-theme-white font-outfit"><?php echo $stats['total']; ?></span>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="card glass-card border-0 p-3 text-center shadow-sm border-start border-success border-3">
                            <span class="d-block text-muted" style="font-size: 0.75rem;">PASSED</span>
                            <span class="fs-3 fw-bold text-success font-outfit"><?php echo $stats['success']; ?></span>
                        </div>
                    </div>
                </div>

                <!-- Announcements Panel -->
                <div class="card glass-card border-0 p-4 shadow-sm mb-4">
                    <h5 class="font-outfit fw-semibold mb-3 text-dark-theme-white">Announcements</h5>
                    <div class="d-flex flex-column gap-3">
                        <?php if (empty($announcements)): ?>
                            <p class="text-muted m-0" style="font-size: 0.9rem;">No active campus announcements.</p>
                        <?php else: ?>
                            <?php foreach ($announcements as $ann): ?>
                                <div class="pb-3 border-bottom border-color last-border-0">
                                    <h6 class="m-0 fw-semibold text-dark-theme-white" style="font-size: 0.95rem;"><?php echo htmlspecialchars($ann['title']); ?></h6>
                                    <small class="text-muted font-outfit d-block mb-1" style="font-size: 0.75rem;">
                                        Posted <?php echo date('M j, Y', strtotime($ann['created_at'])); ?>
                                    </small>
                                    <p class="text-muted m-0" style="font-size: 0.85rem; line-height: 1.4;"><?php echo htmlspecialchars($ann['content']); ?></p>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

            </div>
        </div>

    </div>
</main>

<style>
    .last-border-0:last-child {
        border-bottom: 0 !important;
        padding-bottom: 0 !important;
    }
</style>

<?php
require_once APP_PATH . '/Views/layout/footer.php';
?>
