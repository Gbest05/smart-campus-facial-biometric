<?php
require_once APP_PATH . '/Views/layout/header.php';
require_once APP_PATH . '/Views/layout/sidebar_student.php';
?>

<main class="main-content">
    <!-- Navbar Top -->
    <div class="navbar-top">
        <button class="btn d-md-none border-0 text-muted me-2" onclick="toggleSidebar()">
            <i class="fa-solid fa-bars fs-4"></i>
        </button>
        <h4 class="font-outfit fw-bold m-0 text-dark-theme-white">Identity Gating Verification</h4>
    </div>

    <!-- Main Container -->
    <div class="container-fluid p-0">
        <div class="row justify-content-center">
            <div class="col-12 col-xl-10">
                
                <div class="card glass-card border-0 p-4 shadow-sm mb-4">
                    <h3 class="font-outfit fw-semibold text-dark-theme-white mb-2">Secure Face Verification</h3>
                    <p class="text-muted <?php echo (defined('PYTHON_API_MOCK') && PYTHON_API_MOCK) ? 'mb-3' : 'm-0'; ?>">To access your campus dashboard, your face must be matched with your enrolled biometric profile. Sit comfortably, look straight, and follow the liveness checks.</p>
                    
                    <?php if (defined('PYTHON_API_MOCK') && PYTHON_API_MOCK): ?>
                        <div class="p-3 rounded-3" style="background: rgba(255, 193, 7, 0.08); border: 1px solid rgba(255, 193, 7, 0.2);">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <i class="fa-solid fa-triangle-exclamation text-warning fs-5"></i>
                                <span class="fw-bold text-dark-theme-white" style="font-size: 0.9rem;">Biometric Offline Simulator Mode</span>
                            </div>
                            <p class="small text-muted mb-3">The system is running offline in mock mode. Choose which face scenario to simulate when you run the verification sequence:</p>
                            <div class="d-flex flex-column flex-sm-row gap-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="mock_face_match" id="mock-match-success" value="success" checked>
                                    <label class="form-check-label small fw-semibold text-dark-theme-white cursor-pointer" for="mock-match-success">
                                        <i class="fa-solid fa-circle-check text-success me-1"></i>Registered Owner Face (Pass Access)
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="mock_face_match" id="mock-match-fail" value="fail">
                                    <label class="form-check-label small fw-semibold text-danger cursor-pointer" for="mock-match-fail">
                                        <i class="fa-solid fa-circle-xmark text-danger me-1"></i>Unregistered / Different Face (Deny Access)
                                    </label>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="row">
                    <!-- Webcam Stream Column -->
                    <div class="col-lg-7 mb-4">
                        <div class="card glass-card border-0 p-3 h-100 d-flex flex-column justify-content-center text-center">
                            
                            <!-- Camera Viewport Wrapper -->
                            <div class="camera-container mb-3">
                                <video id="webcam-preview" class="camera-preview" autoplay playsinline></video>
                                <canvas id="capture-canvas" class="d-none"></canvas>
                                
                                <!-- Oval Guide Overlay -->
                                <div class="oval-guide-overlay">
                                    <div id="oval-guide" class="oval-guide"></div>
                                </div>

                                <!-- Text Instruction -->
                                <div id="camera-instruction" class="liveness-instruction">
                                    Camera is offline. Click "Verify Identity" to start.
                                </div>
                            </div>
                            
                            <!-- Trigger Button -->
                            <div class="px-3">
                                <button id="start-verify-btn" class="btn btn-primary px-5 py-3 rounded-pill hover-scale font-outfit shadow-sm fw-medium fs-6" onclick="startVerificationSequence()">
                                    <i class="fa-solid fa-shield-halved me-2"></i>Verify Identity
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Steps Checklist Column -->
                    <div class="col-lg-5 mb-4">
                        <div class="card glass-card border-0 p-4 h-100">
                            <h5 class="font-outfit fw-semibold mb-4 text-dark-theme-white">Liveness Verification Checklist</h5>
                            
                            <ul class="list-unstyled d-flex flex-column gap-3 mb-0">
                                <li class="d-flex align-items-start gap-3">
                                    <div class="bg-primary-light text-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; min-width: 32px;">
                                        <i class="fa-solid fa-1"></i>
                                    </div>
                                    <div>
                                        <h6 class="m-0 fw-semibold text-dark-theme-white">Fit Inside Guide</h6>
                                        <small class="text-muted">Place your head inside the dashed oval template. Hold the device steady.</small>
                                    </div>
                                </li>
                                <li class="d-flex align-items-start gap-3">
                                    <div class="bg-primary-light text-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; min-width: 32px;">
                                        <i class="fa-solid fa-2"></i>
                                    </div>
                                    <div>
                                        <h6 class="m-0 fw-semibold text-dark-theme-white">Liveness Blink Check</h6>
                                        <small class="text-muted">When prompted, blink your eyes clearly. This prevents photos or printouts from bypassing access.</small>
                                    </div>
                                </li>
                                <li class="d-flex align-items-start gap-3">
                                    <div class="bg-primary-light text-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; min-width: 32px;">
                                        <i class="fa-solid fa-3"></i>
                                    </div>
                                    <div>
                                        <h6 class="m-0 fw-semibold text-dark-theme-white">Instant Comparison</h6>
                                        <small class="text-muted">The system will capture a high-resolution frame, compute facial similarities, and verify access.</small>
                                    </div>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</main>

<script src="<?php echo APP_URL; ?>/public/js/camera.js"></script>
<script>
    let activeVerification = false;

    async function startVerificationSequence() {
        if (activeVerification) return;
        activeVerification = true;

        const verifyBtn = document.getElementById('start-verify-btn');
        verifyBtn.disabled = true;
        verifyBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Streaming...';

        // Start Webcam
        const success = await Camera.start(
            '#webcam-preview',
            '#capture-canvas',
            '#oval-guide',
            '#camera-instruction'
        );

        if (!success) {
            verifyBtn.disabled = false;
            verifyBtn.innerHTML = '<i class="fa-solid fa-shield-halved me-2"></i>Verify Identity';
            activeVerification = false;
            return;
        }

        // Run liveness prompt and snap frame
        Camera.verify(async function(base64Frame) {
            // Show global processing overlay
            document.getElementById('app-loading-screen').classList.remove('d-none');
            document.getElementById('app-loading-screen').classList.add('d-flex');

            const mockMatchVal = document.querySelector('input[name="mock_face_match"]:checked')?.value || 'success';
            // Send base64 frame to PHP verify endpoint
            const result = await Api.post('/student/verify', { 
                image: base64Frame,
                mock_match: mockMatchVal
            });
            
            // Hide global processing overlay
            document.getElementById('app-loading-screen').classList.add('d-none');
            document.getElementById('app-loading-screen').classList.remove('d-flex');

            if (result && result.success) {
                // Success Toast
                Swal.fire({
                    icon: 'success',
                    title: 'Face Verified',
                    text: 'Welcome back! Verification completed.',
                    timer: 2000,
                    timerProgressBar: true,
                    showConfirmButton: false
                }).then(() => {
                    Camera.stop();
                    window.location.href = Api.appUrl() + '/dashboard';
                });
            } else {
                const failReason = result ? result.message : 'Verification denied.';
                
                Swal.fire({
                    icon: 'error',
                    title: 'Verification Failed',
                    text: failReason,
                    confirmButtonColor: '#dc3545'
                }).then(() => {
                    Camera.stop();
                    // Reset page state
                    verifyBtn.disabled = false;
                    verifyBtn.innerHTML = '<i class="fa-solid fa-shield-halved me-2"></i>Verify Identity';
                    document.getElementById('camera-instruction').innerText = 'Camera is offline. Click "Verify Identity" to retry.';
                    activeVerification = false;
                });
            }
        });
    }
</script>

<?php
require_once APP_PATH . '/Views/layout/footer.php';
?>
