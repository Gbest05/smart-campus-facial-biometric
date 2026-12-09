<?php
require_once APP_PATH . '/Views/layout/header.php';
require_once APP_PATH . '/Views/layout/sidebar_student.php';

$activeChallenges = $challenges ?? ['blink'];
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
                        <div class="col-lg-8">
                            <h3 class="font-outfit fw-semibold text-dark-theme-white mb-1">Register Your Face</h3>
                            <p class="text-muted m-0">Center your face inside the circle and follow the quick live prompt. Your facial signature is encrypted in the database so only you can access your portal.</p>
                        </div>
                        <div class="col-lg-4 text-lg-end mt-3 mt-lg-0 d-flex flex-wrap justify-content-lg-end gap-2">
                            <button id="start-capture-btn" class="btn btn-primary px-4 py-2.5 rounded-pill hover-scale font-outfit fw-semibold" onclick="startEnrollmentSequence()">
                                <i class="fa-solid fa-camera me-2"></i>Start Enrollment
                            </button>
                            <button id="cancel-enroll-btn" class="btn btn-outline-danger px-3 py-2.5 rounded-pill font-outfit d-none" onclick="cancelEnrollmentSequence()">
                                <i class="fa-solid fa-xmark me-1"></i>Cancel
                            </button>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- OPay-Style Circular Scanner Column -->
                    <div class="col-lg-7 mb-4">
                        <div class="card glass-card border-0 p-4 h-100 d-flex flex-column justify-content-center align-items-center text-center">
                            <div class="opay-scanner-wrapper w-100">
                                <div id="camera-instruction" class="opay-prompt-banner">
                                    Tap "Start Enrollment" to register your face
                                </div>

                                <div class="opay-ring-stage">
                                    <svg class="opay-svg-ring" viewBox="0 0 100 100">
                                        <circle class="opay-ring-track" cx="50" cy="50" r="46"></circle>
                                        <circle id="opay-ring-progress" class="opay-ring-progress" cx="50" cy="50" r="46"></circle>
                                    </svg>

                                    <div id="oval-guide" class="opay-face-ring">
                                        <video id="webcam-preview" class="camera-preview" autoplay playsinline muted></video>
                                        <canvas id="capture-canvas" class="d-none"></canvas>
                                    </div>

                                    <div class="camera-status-pill">
                                        <span id="camera-status-badge" class="d-none"></span>
                                    </div>
                                </div>

                                <!-- Capture Progress Bar -->
                                <div class="w-100 px-3 mt-2 d-none" id="progress-wrapper" style="max-width: 340px;">
                                    <div class="progress rounded-pill mb-2" style="height: 10px;">
                                        <div id="capture-progress" class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 0%"></div>
                                    </div>
                                    <div id="capture-text" class="text-center font-outfit text-muted" style="font-size: 0.85rem;">Initializing...</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Dynamic Enrollment Steps Column -->
                    <div class="col-lg-5 mb-4">
                        <div class="card glass-card border-0 p-4 h-100">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <h5 class="font-outfit fw-semibold m-0 text-dark-theme-white">Enrollment Steps</h5>
                                <span class="badge bg-primary-light text-primary rounded-pill">Fast Scan</span>
                            </div>
                            <p class="small text-muted mb-3">Takes about 5 seconds. Ensure bright front lighting and keep only your face in the circle.</p>

                            <ul class="list-unstyled d-flex flex-column gap-2 mb-0" id="enroll-steps-list"></ul>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</main>

<script src="<?php echo APP_URL; ?>/public/js/vendor/face-api.js"></script>
<script src="<?php echo APP_URL; ?>/public/js/camera.js?v=3"></script>
<script>
    let activeEnrollment = false;
    let currentChallenges = <?php echo json_encode(array_values($activeChallenges)); ?>;

    const ENROLL_META = {
        center_initial: { title: 'Center Face in Circle', desc: 'Look straight into the camera to capture your profile.', icon: 'fa-expand' },
        turn_left: { title: 'Turn Head Left', desc: 'Gently turn your head slightly to the left.', icon: 'fa-arrow-left' },
        turn_right: { title: 'Turn Head Right', desc: 'Gently turn your head slightly to the right.', icon: 'fa-arrow-right' },
        blink: { title: 'Blink Your Eyes', desc: 'Blink naturally to confirm liveness.', icon: 'fa-eye' },
        open_mouth: { title: 'Open Your Mouth', desc: 'Open your mouth slightly to confirm liveness.', icon: 'fa-face-surprise' },
        center_final: { title: 'Save Face Signature', desc: 'Look straight briefly to encrypt and store your face.', icon: 'fa-fingerprint' }
    };

    function getAllEnrollSteps() {
        return ['center_initial', ...currentChallenges, 'center_final'];
    }

    function renderEnrollSteps() {
        const list = document.getElementById('enroll-steps-list');
        if (!list) return;
        list.innerHTML = getAllEnrollSteps().map((key, idx) => {
            const m = ENROLL_META[key] || { title: key, desc: '', icon: 'fa-check' };
            return `
                <li class="d-flex align-items-start gap-3 liveness-step-item" id="enroll-step-${key}">
                    <div class="step-icon bg-primary-light text-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 34px; height: 34px; min-width: 34px;">
                        <i class="fa-solid ${m.icon}"></i>
                    </div>
                    <div>
                        <h6 class="m-0 fw-semibold text-dark-theme-white">${idx + 1}. ${m.title}</h6>
                        <small class="text-muted">${m.desc}</small>
                    </div>
                </li>
            `;
        }).join('');
    }

    function updateEnrollStepsUI(activeStep, meta) {
        const completed = (meta && meta.completed) ? meta.completed : [];
        getAllEnrollSteps().forEach((key) => {
            const el = document.getElementById('enroll-step-' + key);
            if (!el) return;
            const iconBox = el.querySelector('.step-icon');
            const m = ENROLL_META[key] || { icon: 'fa-circle' };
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
                    iconBox.innerHTML = `<i class="fa-solid ${m.icon}"></i>`;
                }
            }
        });
    }

    async function refreshEnrollChallenge() {
        const res = await Api.get('/student/liveness-challenge?mode=enroll');
        if (res && res.success && Array.isArray(res.challenges)) {
            currentChallenges = res.challenges;
            renderEnrollSteps();
        }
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

    async function cancelEnrollmentSequence() {
        Camera.stop();
        resetEnrollButtons();
        await refreshEnrollChallenge();
        document.getElementById('camera-instruction').innerText = 'Cancelled. Tap "Start Enrollment" to retry.';
    }

    async function startEnrollmentSequence() {
        if (activeEnrollment) return;
        activeEnrollment = true;
        renderEnrollSteps();

        const startBtn = document.getElementById('start-capture-btn');
        const cancelBtn = document.getElementById('cancel-enroll-btn');
        startBtn.disabled = true;
        startBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Starting...';

        const success = await Camera.start(
            '#webcam-preview',
            '#capture-canvas',
            '#oval-guide',
            '#camera-instruction',
            '#camera-status-badge',
            '#opay-ring-progress'
        );

        if (!success) {
            resetEnrollButtons();
            return;
        }

        startBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Scanning...';
        cancelBtn.classList.remove('d-none');
        document.getElementById('progress-wrapper').classList.remove('d-none');

        Camera.enroll(
            currentChallenges,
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
                        title: 'Face Registered!',
                        text: 'Your facial signature has been saved. Now complete live verification to unlock your dashboard.',
                        confirmButtonColor: '#198754'
                    }).then(() => {
                        Camera.stop();
                        window.location.href = Api.appUrl() + '/student/verify';
                    });
                } else {
                    const errText = (result && result.message) ? result.message : 'Biometric enrollment failed.';
                    if (result && Array.isArray(result.next_challenges)) {
                        currentChallenges = result.next_challenges;
                    }
                    Swal.fire({
                        icon: 'error',
                        title: 'Enrollment Failed',
                        text: errText,
                        confirmButtonColor: '#dc3545'
                    }).then(() => {
                        Camera.stop();
                        renderEnrollSteps();
                        resetEnrollButtons();
                        document.getElementById('camera-instruction').innerText = 'Tap "Start Enrollment" to retry';
                    });
                }
            },
            async function(failReason) {
                Camera.stop();
                await refreshEnrollChallenge();
                Swal.fire({
                    icon: 'warning',
                    title: 'Enrollment Incomplete',
                    text: failReason || 'Keep your face inside the circle and try again.',
                    confirmButtonColor: '#dc3545'
                }).then(() => {
                    resetEnrollButtons();
                    document.getElementById('camera-instruction').innerText = 'Tap "Start Enrollment" to retry';
                });
            },
            updateEnrollStepsUI
        );
    }

    renderEnrollSteps();
</script>

<?php
require_once APP_PATH . '/Views/layout/footer.php';
?>
