<?php
require_once APP_PATH . '/Views/layout/header.php';
?>

<!-- Landing Page Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-primary-dark py-3 border-bottom border-secondary-dark">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2 font-outfit fw-bold text-white" href="<?php echo APP_URL; ?>/">
            <i class="fa-solid fa-graduation-cap fs-4 text-primary-light"></i>
            <span>Smart Campus Biometrics</span>
        </a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#landingNavbar" aria-controls="landingNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="landingNavbar">
            <ul class="navbar-nav ms-auto align-items-center gap-3 mt-3 mt-lg-0">
                <li class="nav-item">
                    <button class="btn text-white bg-transparent border-0 py-2 px-3" onclick="toggleTheme()" id="theme-toggle-btn" title="Toggle Dark/Light Mode">
                        <i class="fa-solid fa-moon fs-5"></i>
                    </button>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-white fw-medium py-2 px-3" href="<?php echo APP_URL; ?>/login">Sign In</a>
                </li>
                <li class="nav-item">
                    <a class="btn btn-primary px-4 py-2 rounded-pill font-outfit hover-scale shadow-sm fw-medium" href="<?php echo APP_URL; ?>/register">Get Started</a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- Hero Section -->
<header class="py-5 bg-gradient-hero text-dark-theme-white">
    <div class="container py-5">
        <div class="row align-items-center g-5">
            <!-- Hero Text -->
            <div class="col-lg-7 text-center text-lg-start">
                <span class="badge bg-primary-light text-primary px-3 py-2 rounded-pill font-outfit fw-semibold mb-3">AI-Powered Portal Security</span>
                <h1 class="display-4 font-outfit fw-bold tracking-tight mb-4">
                    <?php echo htmlspecialchars($settings['landing_hero_title'] ?? 'Contactless Biometric Face Verification'); ?>
                </h1>
                <p class="fs-5 text-muted mb-5" style="line-height: 1.6;">
                    <?php echo htmlspecialchars($settings['landing_hero_desc'] ?? 'Unlock secure access to campus resources. Harnessing advanced InsightFace recognition and active liveness verification metrics to guarantee authentic, spoof-proof student gating.'); ?>
                </p>
                <div class="d-flex flex-column flex-sm-row justify-content-center justify-content-lg-start gap-3">
                    <a href="<?php echo APP_URL; ?>/register" class="btn btn-primary btn-lg px-5 py-3 rounded-pill hover-scale font-outfit shadow-sm fw-semibold">
                        <i class="fa-solid fa-camera me-2"></i>Enroll Biometrics
                    </a>
                    <a href="<?php echo APP_URL; ?>/login" class="btn btn-outline-secondary btn-lg px-5 py-3 rounded-pill hover-scale font-outfit fw-medium">
                        <i class="fa-solid fa-arrow-right-to-bracket me-2"></i>Sign In Portal
                    </a>
                </div>
            </div>
            <!-- Hero Graphics mockup -->
            <div class="col-lg-5 d-flex justify-content-center">
                <div class="card glass-card border-0 p-4 shadow-lg text-center hover-scale" style="max-width: 350px;">
                    <div class="position-relative d-inline-block mx-auto mb-4" style="width: 140px; height: 140px;">
                        <div class="position-absolute w-100 h-100 rounded-circle border border-primary border-3 border-dashed animate-rotate"></div>
                        <div class="position-absolute w-100 h-100 top-0 start-0 d-flex align-items-center justify-content-center">
                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center shadow-lg" style="width: 110px; height: 110px;">
                                <i class="fa-solid fa-user-shield fs-1"></i>
                            </div>
                        </div>
                    </div>
                    <h5 class="font-outfit fw-semibold mb-2">Instant Scanning</h5>
                    <p class="text-muted small mb-0">Detects liveness parameters, computes coordinates, and completes student verification in under 500ms.</p>
                </div>
            </div>
        </div>
    </div>
</header>

<!-- Features section -->
<section class="py-5 bg-light-gray border-top border-color">
    <div class="container py-4">
        <div class="text-center mb-5">
            <h2 class="font-outfit fw-bold tracking-tight text-dark-theme-white">Advanced System Features</h2>
            <p class="text-muted">A secure bridge between standard web access and biometric authentication</p>
        </div>
        <div class="row g-4">
            <!-- Feature 1 -->
            <div class="col-md-4">
                <div class="card glass-card border-0 p-4 h-100 shadow-sm hover-scale">
                    <div class="bg-primary-light text-primary rounded-circle d-flex align-items-center justify-content-center mb-4" style="width: 48px; height: 48px;">
                        <i class="fa-solid fa-brain fs-5"></i>
                    </div>
                    <h5 class="font-outfit fw-semibold mb-3 text-dark-theme-white">InsightFace Model</h5>
                    <p class="text-muted m-0" style="font-size: 0.95rem; line-height: 1.6;">
                        Utilizes high-precision deep learning pipelines to build 512-dimensional face vectors, generating secure matching with cosine similarity comparisons.
                    </p>
                </div>
            </div>
            <!-- Feature 2 -->
            <div class="col-md-4">
                <div class="card glass-card border-0 p-4 h-100 shadow-sm hover-scale">
                    <div class="bg-success-light text-success rounded-circle d-flex align-items-center justify-content-center mb-4" style="width: 48px; height: 48px; background: rgba(25, 135, 84, 0.1);">
                        <i class="fa-solid fa-eye fs-5"></i>
                    </div>
                    <h5 class="font-outfit fw-semibold mb-3 text-dark-theme-white">Liveness Verification</h5>
                    <p class="text-muted m-0" style="font-size: 0.95rem; line-height: 1.6;">
                        Prevents access spoofing using printouts or photos. Prompting interactive liveness actions (blink triggers) before comparing face embeddings.
                    </p>
                </div>
            </div>
            <!-- Feature 3 -->
            <div class="col-md-4">
                <div class="card glass-card border-0 p-4 h-100 shadow-sm hover-scale">
                    <div class="bg-info-light text-info rounded-circle d-flex align-items-center justify-content-center mb-4" style="width: 48px; height: 48px; background: rgba(13, 202, 240, 0.1);">
                        <i class="fa-solid fa-chart-pie fs-5"></i>
                    </div>
                    <h5 class="font-outfit fw-semibold mb-3 text-dark-theme-white">Audit & Analytics</h5>
                    <p class="text-muted m-0" style="font-size: 0.95rem; line-height: 1.6;">
                        Complete auditing dashboard tracking all access timestamps, client device profiles, IP addresses, scores, and camera snap captures of failures.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Campus Integration Section -->
<section class="py-5 bg-gradient-showcase border-top border-color">
    <div class="container py-4">
        <div class="row align-items-center g-5">
            <div class="col-lg-5 order-lg-2">
                <span class="badge bg-success-light text-success px-3 py-2 rounded-pill font-outfit fw-semibold mb-3" style="background: rgba(25, 135, 84, 0.1);">Eco-System Integration</span>
                <h3 class="font-outfit fw-bold tracking-tight text-dark-theme-white mb-3" style="font-size: 1.85rem;">
                    <?php echo htmlspecialchars($settings['landing_showcase_title'] ?? 'Seamless Smart Campus Integration'); ?>
                </h3>
                <p class="text-muted mb-4" style="line-height: 1.6; font-size: 0.95rem;">
                    <?php echo htmlspecialchars($settings['landing_showcase_desc'] ?? 'Our facial biometric verification engine connects effortlessly to your existing campus infrastructures. Speed up student queues and secure administrative spaces with modern web services.'); ?>
                </p>
                <ul class="list-unstyled mb-0 text-muted" style="font-size: 0.9rem;">
                    <li class="mb-2"><i class="fa-solid fa-circle-check text-primary me-2"></i> Examination Halls Entry Gatekeeping</li>
                    <li class="mb-2"><i class="fa-solid fa-circle-check text-primary me-2"></i> Contactless Library Access & Book Issuance</li>
                    <li><i class="fa-solid fa-circle-check text-primary me-2"></i> Real-time Automated Attendance Tracking</li>
                </ul>
            </div>
            <div class="col-lg-7 order-lg-1">
                <?php 
                $showcaseImgPath = ROOT_PATH . '/public/assets/campus_showcase.jpg';
                $mtime = file_exists($showcaseImgPath) ? filemtime($showcaseImgPath) : time();
                ?>
                <img src="<?php echo APP_URL; ?>/public/assets/campus_showcase.jpg?t=<?php echo $mtime; ?>" class="img-fluid rounded-4 shadow-lg border border-color hover-scale" alt="Smart Campus Showcase">
            </div>
        </div>
    </div>
</section>

<!-- Timeline Walkthrough -->
<section class="py-5 border-top border-color">
    <div class="container py-4">
        <div class="text-center mb-5">
            <h2 class="font-outfit fw-bold tracking-tight text-dark-theme-white">How It Works</h2>
            <p class="text-muted">Four simple steps to activate secure password-free biometric gating</p>
        </div>
        <div class="row g-4">
            <div class="col-6 col-md-3 text-center">
                <div class="fs-1 fw-bold text-primary font-outfit mb-2">1</div>
                <h6 class="fw-semibold text-dark-theme-white">Create Profile</h6>
                <p class="text-muted small">Register contact info, matric number, and academic level credentials.</p>
            </div>
            <div class="col-6 col-md-3 text-center">
                <div class="fs-1 fw-bold text-primary font-outfit mb-2">2</div>
                <h6 class="fw-semibold text-dark-theme-white">Enroll Face</h6>
                <p class="text-muted small">Capture 15 facial frames from the camera to compile your average vector template.</p>
            </div>
            <div class="col-6 col-md-3 text-center">
                <div class="fs-1 fw-bold text-primary font-outfit mb-2">3</div>
                <h6 class="fw-semibold text-dark-theme-white">Verify Liveness</h6>
                <p class="text-muted small">Perform a secure, rapid blink liveness check on subsequent login attempts.</p>
            </div>
            <div class="col-6 col-md-3 text-center">
                <div class="fs-1 fw-bold text-primary font-outfit mb-2">4</div>
                <h6 class="fw-semibold text-dark-theme-white">Gain Access</h6>
                <p class="text-muted small">Instantly enter student dashboards and complete institutional operations.</p>
            </div>
        </div>
    </div>
</section>

<!-- Footer -->
<footer class="py-4 bg-primary-dark text-white-50 border-top border-secondary-dark text-center">
    <div class="container">
        <p class="m-0 font-outfit small">Smart Campus facial biometric verification &copy; <?php echo date('Y'); ?>. Final Year Computer Science Project.</p>
    </div>
</footer>

<style>
    /* Hero animations and colors styling */
    .bg-gradient-hero {
        background: radial-gradient(circle at 85% 15%, rgba(13, 110, 253, 0.08) 0%, transparent 50%),
                    radial-gradient(circle at 15% 85%, rgba(13, 110, 253, 0.02) 0%, transparent 50%);
    }

    .bg-gradient-showcase {
        background: radial-gradient(circle at 10% 80%, rgba(13, 110, 253, 0.03) 0%, transparent 60%);
    }
    
    .animate-rotate {
        animation: spin 8s linear infinite;
    }
    
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
</style>

<?php
require_once APP_PATH . '/Views/layout/footer.php';
?>
