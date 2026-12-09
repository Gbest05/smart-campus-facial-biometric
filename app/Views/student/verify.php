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
                    <h3 class="font-outfit fw-semibold text-dark-theme-white mb-2">Secure Active Liveness &amp; Face Verification</h3>
                    <p class="text-muted m-0">To unlock your campus portal, complete every active liveness movement inside the oval guide. Your live facial signature is matched strictly against your enrolled biometric template in the database.</p>
                </div>

                <div class="row">
                    <!-- Webcam Stream Column -->
                    <div class="col-lg-7 mb-4">
                        <div class="card glass-card border-0 p-3 h-100 d-flex flex-column justify-content-center text-center">

                            <!-- Camera Viewport Wrapper -->
                            <div class="camera-container mb-3">
                                <video id="webcam-preview" class="camera-preview" autoplay playsinline muted></video>
                                <canvas id="capture-canvas" class="d-none"></canvas>

                                <!-- Top Live Status Pill -->
                                <div class="camera-status-pill">
                                    <span id="camera-status-badge" class="d-none"></span>
                                </div>

                                <!-- Oval Guide Overlay -->
                                <div class="oval-guide-overlay">
                                    <div id="oval-guide" class="oval-guide"></div>
                                </div>

                                <!-- Live Text Instruction -->
                                <div id="camera-instruction" class="liveness-instruction">
                                    Camera is offline. Click "Verify Identity" to start.
                                </div>
                            </div>

                            <!-- Trigger Buttons -->
                            <div class="px-3 d-flex flex-wrap justify-content-center gap-2">
                                <button id="start-verify-btn" class="btn btn-primary px-4 py-3 rounded-pill hover-scale font-outfit shadow-sm fw-medium fs-6" onclick="startVerificationSequence()">
                                    <i class="fa-solid fa-shield-halved me-2"></i>Verify Identity
                                </button>
                                <button id="cancel-verify-btn" class="btn btn-outline-danger px-4 py-3 rounded-pill font-outfit fw-medium fs-6 d-none" onclick="cancelVerificationSequence()">
                                    <i class="fa-solid fa-xmark me-1"></i>Cancel
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Real-Time Liveness Steps Checklist Column -->
                    <div class="col-lg-5 mb-4">
                        <div class="card glass-card border-0 p-4 h-100">
                            <h5 class="font-outfit fw-semibold mb-3 text-dark-theme-white">Active Liveness Checklist</h5>
                            <p class="small text-muted mb-3">Each step must be physically performed while your face is centered inside the oval.</p>

                            <ul class="list-unstyled d-flex flex-column gap-2 mb-0" id="liveness-steps-list">
                                <li class="d-flex align-items-start gap-3 liveness-step-item" id="step-center_initial">
                                    <div class="step-icon bg-primary-light text-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; min-width: 32px;">
                                        <i class="fa-solid fa-1"></i>
                                    </div>
                                    <div>
                                        <h6 class="m-0 fw-semibold text-dark-theme-white">Center Face in Oval</h6>
                                        <small class="text-muted">Position your face close enough and centered inside the oval guide.</small>
                                    </div>
                                </li>
                                <li class="d-flex align-items-start gap-3 liveness-step-item" id="step-turn_left">
                                    <div class="step-icon bg-primary-light text-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; min-width: 32px;">
                                        <i class="fa-solid fa-2"></i>
                                    </div>
                                    <div>
                                        <h6 class="m-0 fw-semibold text-dark-theme-white">Turn Head Left</h6>
                                        <small class="text-muted">Slowly turn your head to the left until detected.</small>
                                    </div>
                                </li>
                                <li class="d-flex align-items-start gap-3 liveness-step-item" id="step-turn_right">
                                    <div class="step-icon bg-primary-light text-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; min-width: 32px;">
                                        <i class="fa-solid fa-3"></i>
                                    </div>
                                    <div>
                                        <h6 class="m-0 fw-semibold text-dark-theme-white">Turn Head Right</h6>
                                        <small class="text-muted">Slowly turn your head to the right until detected.</small>
                                    </div>
                                </li>
                                <li class="d-flex align-items-start gap-3 liveness-step-item" id="step-blink_twice">
                                    <div class="step-icon bg-primary-light text-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; min-width: 32px;">
                                        <i class="fa-solid fa-4"></i>
                                    </div>
                                    <div>
                                        <h6 class="m-0 fw-semibold text-dark-theme-white">Blink Eyes Twice <span id="blink-counter-badge" class="badge bg-secondary ms-1 d-none">0/2</span></h6>
                                        <small class="text-muted">Look straight and blink naturally two times.</small>
                                    </div>
                                </li>
                                <li class="d-flex align-items-start gap-3 liveness-step-item" id="step-center_final">
                                    <div class="step-icon bg-primary-light text-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; min-width: 32px;">
                                        <i class="fa-solid fa-5"></i>
                                    </div>
                                    <div>
                                        <h6 class="m-0 fw-semibold text-dark-theme-white">Center &amp; Identity Match</h6>
                                        <small class="text-muted">Hold steady inside the oval while your face is matched to the database.</small>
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

<script src="<?php echo APP_URL; ?>/public/js/vendor/face-api.js"></script>
<script src="<?php echo APP_URL; ?>/public/js/camera.js?v=2"></script>
<script>
    let activeVerification = false;
    const verifyStepKeys = ['center_initial', 'turn_left', 'turn_right', 'blink_twice', 'center_final'];

    function resetVerifyStepsUI() {
        verifyStepKeys.forEach((key, idx) => {
            const el = document.getElementById('step-' + key);
            if (!el) return;
            el.classList.remove('step-active', 'step-done');
            const iconBox = el.querySelector('.step-icon');
            if (iconBox) {
                iconBox.className = 'step-icon bg-primary-light text-primary rounded-circle d-flex align-items-center justify-content-center';
                iconBox.innerHTML = `<i class="fa-solid fa-${idx + 1}"></i>`;
            }
        });
        const blinkBadge = document.getElementById('blink-counter-badge');
        if (blinkBadge) {
            blinkBadge.className = 'badge bg-secondary ms-1 d-none';
            blinkBadge.innerText = '0/2';
        }
    }

    function updateVerifyStepsUI(activeStep, meta) {
        const completed = (meta && meta.completed) ? meta.completed : [];
        verifyStepKeys.forEach((key, idx) => {
            const el = document.getElementById('step-' + key);
            if (!el) return;
            const iconBox = el.querySelector('.step-icon');
            el.classList.remove('step-active', 'step-done');

            if (completed.includes(key)) {
                el.classList.add('step-done');
                if (iconBox) {
                    iconBox.className = 'step-icon bg-success text-white rounded-circle d-flex align-items-center justify-content-center';
                    iconBox.innerHTML = '<i class="fa-solid fa-check"></i>';
                }
            } else if (key === activeStep) {
                el.classList.add('step-active');
                if (iconBox) {
                    iconBox.className = 'step-icon bg-primary text-white rounded-circle d-flex align-items-center justify-content-center';
                    iconBox.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';
                }
            } else {
                if (iconBox) {
                    iconBox.className = 'step-icon bg-primary-light text-primary rounded-circle d-flex align-items-center justify-content-center';
                    iconBox.innerHTML = `<i class="fa-solid fa-${idx + 1}"></i>`;
                }
            }
        });

        const blinkBadge = document.getElementById('blink-counter-badge');
        if (blinkBadge && (activeStep === 'blink_twice' || completed.includes('blink_twice'))) {
            const count = (meta && typeof meta.blinkCount === 'number') ? meta.blinkCount : 0;
            blinkBadge.className = `badge ${count >= 2 ? 'bg-success' : 'bg-primary'} ms-1`;
            blinkBadge.innerText = `${Math.min(count, 2)}/2`;
        }
    }

    function resetVerifyButtons() {
        const verifyBtn = document.getElementById('start-verify-btn');
        const cancelBtn = document.getElementById('cancel-verify-btn');
        verifyBtn.disabled = false;
        verifyBtn.innerHTML = '<i class="fa-solid fa-shield-halved me-2"></i>Verify Identity';
        cancelBtn.classList.add('d-none');
        activeVerification = false;
    }

    function cancelVerificationSequence() {
        Camera.stop();
        resetVerifyStepsUI();
        resetVerifyButtons();
        document.getElementById('camera-instruction').innerText = 'Verification cancelled. Click "Verify Identity" to try again.';
    }

    async function startVerificationSequence() {
        if (activeVerification) return;
        activeVerification = true;
        resetVerifyStepsUI();

        const verifyBtn = document.getElementById('start-verify-btn');
        const cancelBtn = document.getElementById('cancel-verify-btn');
        verifyBtn.disabled = true;
        verifyBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Loading AI...';

        // Start Webcam & Load Neural Models
        const success = await Camera.start(
            '#webcam-preview',
            '#capture-canvas',
            '#oval-guide',
            '#camera-instruction',
            '#camera-status-badge'
        );

        if (!success) {
            resetVerifyButtons();
            return;
        }

        verifyBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Verifying Live...';
        cancelBtn.classList.remove('d-none');

        // Run strict real-time active liveness state machine
        Camera.verify(
            async function(payload) {
                // Show global processing overlay
                document.getElementById('app-loading-screen').classList.remove('d-none');
                document.getElementById('app-loading-screen').classList.add('d-flex');

                const result = await Api.post('/student/verify', {
                    image: payload.image,
                    descriptors: payload.descriptors,
                    liveness_proof: payload.liveness_proof
                });

                // Hide global processing overlay
                document.getElementById('app-loading-screen').classList.add('d-none');
                document.getElementById('app-loading-screen').classList.remove('d-flex');

                if (result && result.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Face Verified',
                        text: result.message || 'Welcome back! Identity verified.',
                        timer: 2000,
                        timerProgressBar: true,
                        showConfirmButton: false
                    }).then(() => {
                        Camera.stop();
                        window.location.href = Api.appUrl() + '/dashboard';
                    });
                } else {
                    const failReason = (result && result.message) ? result.message : 'Biometric verification denied.';

                    Swal.fire({
                        icon: 'error',
                        title: 'Verification Denied',
                        text: failReason,
                        confirmButtonColor: '#dc3545'
                    }).then(() => {
                        Camera.stop();
                        if (result && result.require_enroll) {
                            window.location.href = Api.appUrl() + '/student/enroll';
                            return;
                        }
                        resetVerifyStepsUI();
                        resetVerifyButtons();
                        document.getElementById('camera-instruction').innerText = 'Camera is offline. Click "Verify Identity" to retry.';
                    });
                }
            },
            function(livenessFailReason) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Liveness Check Incomplete',
                    text: livenessFailReason || 'Please follow all liveness instructions inside the oval and try again.',
                    confirmButtonColor: '#dc3545'
                }).then(() => {
                    Camera.stop();
                    resetVerifyStepsUI();
                    resetVerifyButtons();
                    document.getElementById('camera-instruction').innerText = 'Camera is offline. Click "Verify Identity" to retry.';
                });
            },
            updateVerifyStepsUI
        );
    }
</script>

<?php
require_once APP_PATH . '/Views/layout/footer.php';
?>
