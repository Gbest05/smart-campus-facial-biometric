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
        <h4 class="font-outfit fw-bold m-0 text-dark-theme-white">Biometric Facial Enrollment</h4>
    </div>

    <!-- Main Container -->
    <div class="container-fluid p-0">
        <div class="row justify-content-center">
            <div class="col-12 col-xl-10">

                <div class="card glass-card border-0 p-4 shadow-sm mb-4">
                    <div class="row align-items-center">
                        <div class="col-lg-7">
                            <h3 class="font-outfit fw-semibold text-dark-theme-white mb-2">Enroll Your Biometric Face</h3>
                            <p class="text-muted m-0">Position your face inside the oval and complete the guided head movements. Your unique 128-point neural facial signature will be saved in the database so only your face can unlock this account.</p>
                        </div>
                        <div class="col-lg-5 text-lg-end mt-3 mt-lg-0 d-flex flex-wrap justify-content-lg-end gap-2">
                            <button id="start-capture-btn" class="btn btn-primary px-4 py-2.5 rounded-3 hover-scale font-outfit" onclick="startEnrollmentSequence()">
                                <i class="fa-solid fa-camera me-2"></i>Start Enrollment
                            </button>
                            <button id="cancel-enroll-btn" class="btn btn-outline-danger px-3 py-2.5 rounded-3 font-outfit d-none" onclick="cancelEnrollmentSequence()">
                                <i class="fa-solid fa-xmark me-1"></i>Cancel
                            </button>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Webcam Stream Column -->
                    <div class="col-lg-7 mb-4">
                        <div class="card glass-card border-0 p-3 h-100 d-flex flex-column justify-content-center">
                            <!-- Camera Viewport Wrapper -->
                            <div class="camera-container">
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

                                <!-- Text Instruction -->
                                <div id="camera-instruction" class="liveness-instruction">
                                    Camera is offline. Click "Start Enrollment" to begin.
                                </div>
                            </div>

                            <!-- Capture Progress Bar -->
                            <div class="mt-4 px-3 d-none" id="progress-wrapper">
                                <div class="progress rounded-pill mb-2" style="height: 12px;">
                                    <div id="capture-progress" class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 0%"></div>
                                </div>
                                <div id="capture-text" class="text-center font-outfit text-muted" style="font-size: 0.85rem;">Initializing...</div>
                            </div>
                        </div>
                    </div>

                    <!-- Live Guided Enrollment Steps Column -->
                    <div class="col-lg-5 mb-4">
                        <div class="card glass-card border-0 p-4 h-100">
                            <h5 class="font-outfit fw-semibold mb-3 text-dark-theme-white">Guided Enrollment Steps</h5>
                            <p class="small text-muted mb-3">Capture pauses automatically if your face leaves the oval or lighting is too poor.</p>

                            <ul class="list-unstyled d-flex flex-column gap-2 mb-0">
                                <li class="d-flex align-items-start gap-3 liveness-step-item" id="enroll-step-center_initial">
                                    <div class="step-icon bg-primary-light text-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; min-width: 32px;">
                                        <i class="fa-solid fa-1"></i>
                                    </div>
                                    <div>
                                        <h6 class="m-0 fw-semibold text-dark-theme-white">Center Face in Oval</h6>
                                        <small class="text-muted">Look straight ahead with your full face filling the oval guide.</small>
                                    </div>
                                </li>
                                <li class="d-flex align-items-start gap-3 liveness-step-item" id="enroll-step-turn_left">
                                    <div class="step-icon bg-primary-light text-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; min-width: 32px;">
                                        <i class="fa-solid fa-2"></i>
                                    </div>
                                    <div>
                                        <h6 class="m-0 fw-semibold text-dark-theme-white">Turn Slightly Left</h6>
                                        <small class="text-muted">Turn your head slightly to the left to capture your left profile.</small>
                                    </div>
                                </li>
                                <li class="d-flex align-items-start gap-3 liveness-step-item" id="enroll-step-turn_right">
                                    <div class="step-icon bg-primary-light text-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; min-width: 32px;">
                                        <i class="fa-solid fa-3"></i>
                                    </div>
                                    <div>
                                        <h6 class="m-0 fw-semibold text-dark-theme-white">Turn Slightly Right</h6>
                                        <small class="text-muted">Turn your head slightly to the right to capture your right profile.</small>
                                    </div>
                                </li>
                                <li class="d-flex align-items-start gap-3 liveness-step-item" id="enroll-step-center_final">
                                    <div class="step-icon bg-primary-light text-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; min-width: 32px;">
                                        <i class="fa-solid fa-4"></i>
                                    </div>
                                    <div>
                                        <h6 class="m-0 fw-semibold text-dark-theme-white">Center &amp; Save Template</h6>
                                        <small class="text-muted">Look straight again to finalize and encrypt your face signature.</small>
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
    let activeEnrollment = false;
    const enrollStepKeys = ['center_initial', 'turn_left', 'turn_right', 'center_final'];

    function resetEnrollStepsUI() {
        enrollStepKeys.forEach((key, idx) => {
            const el = document.getElementById('enroll-step-' + key);
            if (!el) return;
            el.classList.remove('step-active', 'step-done');
            const iconBox = el.querySelector('.step-icon');
            if (iconBox) {
                iconBox.className = 'step-icon bg-primary-light text-primary rounded-circle d-flex align-items-center justify-content-center';
                iconBox.innerHTML = `<i class="fa-solid fa-${idx + 1}"></i>`;
            }
        });
    }

    function updateEnrollStepsUI(activeStep, meta) {
        const completed = (meta && meta.completed) ? meta.completed : [];
        enrollStepKeys.forEach((key, idx) => {
            const el = document.getElementById('enroll-step-' + key);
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
    }

    function resetEnrollButtons() {
        const startBtn = document.getElementById('start-capture-btn');
        const cancelBtn = document.getElementById('cancel-enroll-btn');
        startBtn.disabled = false;
        startBtn.innerHTML = '<i class="fa-solid fa-camera me-2"></i>Start Enrollment';
        cancelBtn.classList.add('d-none');
        document.getElementById('progress-wrapper').classList.add('d-none');
        activeEnrollment = false;
    }

    function cancelEnrollmentSequence() {
        Camera.stop();
        resetEnrollStepsUI();
        resetEnrollButtons();
        document.getElementById('camera-instruction').innerText = 'Enrollment cancelled. Click "Start Enrollment" to retry.';
    }

    async function startEnrollmentSequence() {
        if (activeEnrollment) return;
        activeEnrollment = true;
        resetEnrollStepsUI();

        const startBtn = document.getElementById('start-capture-btn');
        const cancelBtn = document.getElementById('cancel-enroll-btn');
        startBtn.disabled = true;
        startBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Loading AI...';

        // Start Webcam & Load AI models
        const success = await Camera.start(
            '#webcam-preview',
            '#capture-canvas',
            '#oval-guide',
            '#camera-instruction',
            '#camera-status-badge'
        );

        if (!success) {
            resetEnrollButtons();
            return;
        }

        startBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Enrolling...';
        cancelBtn.classList.remove('d-none');
        document.getElementById('progress-wrapper').classList.remove('d-none');

        // Start Guided Real Face Enrollment
        Camera.enroll(
            '#capture-progress',
            '#capture-text',
            async function(payload) {
                document.getElementById('app-loading-screen').classList.remove('d-none');
                document.getElementById('app-loading-screen').classList.add('d-flex');

                const result = await Api.post('/student/enroll', {
                    images: payload.images,
                    descriptors: payload.descriptors,
                    liveness_proof: payload.liveness_proof
                });

                document.getElementById('app-loading-screen').classList.add('d-none');
                document.getElementById('app-loading-screen').classList.remove('d-flex');

                if (result && result.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Biometric Face Enrolled',
                        text: 'Your facial template has been saved. Please complete live verification to unlock your dashboard.',
                        confirmButtonColor: '#198754'
                    }).then(() => {
                        Camera.stop();
                        window.location.href = Api.appUrl() + '/student/verify';
                    });
                } else {
                    const errText = (result && result.message) ? result.message : 'Biometric enrollment failed.';
                    Swal.fire({
                        icon: 'error',
                        title: 'Enrollment Failed',
                        text: errText,
                        confirmButtonColor: '#dc3545'
                    }).then(() => {
                        Camera.stop();
                        resetEnrollStepsUI();
                        resetEnrollButtons();
                        document.getElementById('camera-instruction').innerText = 'Camera is offline. Click "Start Enrollment" to retry.';
                    });
                }
            },
            function(failReason) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Enrollment Incomplete',
                    text: failReason || 'Could not complete facial enrollment. Keep your face inside the oval and try again.',
                    confirmButtonColor: '#dc3545'
                }).then(() => {
                    Camera.stop();
                    resetEnrollStepsUI();
                    resetEnrollButtons();
                    document.getElementById('camera-instruction').innerText = 'Camera is offline. Click "Start Enrollment" to retry.';
                });
            },
            updateEnrollStepsUI
        );
    }
</script>

<?php
require_once APP_PATH . '/Views/layout/footer.php';
?>
