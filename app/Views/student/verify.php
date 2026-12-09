<?php
require_once APP_PATH . '/Views/layout/header.php';
require_once APP_PATH . '/Views/layout/sidebar_student.php';
use App\Helpers\BiometricHelper;

$activeChallenges = $challenges ?? ['turn_left', 'blink'];
$challengeMeta = [];
foreach ($activeChallenges as $ch) {
    $challengeMeta[$ch] = BiometricHelper::getChallengeMeta($ch);
}
?>

<main class="main-content">
    <!-- Navbar Top -->
    <div class="navbar-top">
        <button class="btn d-md-none border-0 text-muted me-2" onclick="toggleSidebar()">
            <i class="fa-solid fa-bars fs-4"></i>
        </button>
        <h4 class="font-outfit fw-bold m-0 text-dark-theme-white">Face Verification</h4>
    </div>

    <!-- Main Container -->
    <div class="container-fluid p-0">
        <div class="row justify-content-center">
            <div class="col-12 col-xl-10">

                <div class="card glass-card border-0 p-4 shadow-sm mb-4">
                    <h3 class="font-outfit fw-semibold text-dark-theme-white mb-1">Quick Biometric Face Verification</h3>
                    <p class="text-muted m-0">Follow the randomized live prompts inside the circle. Only the enrolled student face can unlock this portal.</p>
                </div>

                <div class="row">
                    <!-- OPay-Style Circular Scanner Column -->
                    <div class="col-lg-7 mb-4">
                        <div class="card glass-card border-0 p-4 h-100 d-flex flex-column justify-content-center align-items-center text-center">
                            <div class="opay-scanner-wrapper w-100">
                                <!-- Bold High-Contrast Prompt Above Camera -->
                                <div id="camera-instruction" class="opay-prompt-banner">
                                    Tap "Verify My Face" to begin
                                </div>

                                <!-- Circular HD Viewport + Animated Progress Ring -->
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

                                <!-- Action Buttons -->
                                <div class="d-flex flex-wrap justify-content-center gap-2 mt-2">
                                    <button id="start-verify-btn" class="btn btn-primary px-5 py-3 rounded-pill hover-scale font-outfit shadow-sm fw-semibold fs-6" onclick="startVerificationSequence()">
                                        <i class="fa-solid fa-shield-halved me-2"></i>Verify My Face
                                    </button>
                                    <button id="cancel-verify-btn" class="btn btn-outline-danger px-4 py-3 rounded-pill font-outfit fw-medium fs-6 d-none" onclick="cancelVerificationSequence()">
                                        <i class="fa-solid fa-xmark me-1"></i>Cancel
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Dynamic Randomized Steps Column -->
                    <div class="col-lg-5 mb-4">
                        <div class="card glass-card border-0 p-4 h-100">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <h5 class="font-outfit fw-semibold m-0 text-dark-theme-white">Session Liveness Steps</h5>
                                <span class="badge bg-primary-light text-primary rounded-pill">Randomized</span>
                            </div>
                            <p class="small text-muted mb-3">Every login assigns a fresh random sequence so photos, videos, objects, or other people cannot pass.</p>

                            <ul class="list-unstyled d-flex flex-column gap-2 mb-0" id="liveness-steps-list"></ul>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</main>

<script src="<?php echo APP_URL; ?>/public/js/vendor/face-api.js"></script>
<script src="<?php echo APP_URL; ?>/public/js/camera.js?v=4"></script>
<script>
    let activeVerification = false;
    let currentChallenges = <?php echo json_encode(array_values($activeChallenges)); ?>;

    const CHALLENGE_META = {
        center_initial: { title: 'Position Face in Circle', desc: 'Keep your full face clearly centered.', icon: 'fa-expand' },
        turn_left: { title: 'Turn Head Left', desc: 'Gently turn your head slightly to the left.', icon: 'fa-arrow-left' },
        turn_right: { title: 'Turn Head Right', desc: 'Gently turn your head slightly to the right.', icon: 'fa-arrow-right' },
        blink: { title: 'Blink Your Eyes', desc: 'Look straight and blink naturally.', icon: 'fa-eye' },
        open_mouth: { title: 'Open Your Mouth', desc: 'Open your mouth slightly for a moment.', icon: 'fa-face-surprise' },
        center_final: { title: 'Identity Match', desc: 'Look straight to verify against database.', icon: 'fa-shield-check' }
    };

    function getAllStepKeys() {
        return ['center_initial', ...currentChallenges, 'center_final'];
    }

    function renderStepsList() {
        const list = document.getElementById('liveness-steps-list');
        if (!list) return;
        const keys = getAllStepKeys();
        list.innerHTML = keys.map((key, idx) => {
            const m = CHALLENGE_META[key] || { title: key, desc: '', icon: 'fa-check' };
            return `
                <li class="d-flex align-items-start gap-3 liveness-step-item" id="step-${key}">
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

    function updateVerifyStepsUI(activeStep, meta) {
        const completed = (meta && meta.completed) ? meta.completed : [];
        getAllStepKeys().forEach((key) => {
            const el = document.getElementById('step-' + key);
            if (!el) return;
            const iconBox = el.querySelector('.step-icon');
            const m = CHALLENGE_META[key] || { icon: 'fa-circle' };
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

    async function refreshRandomChallenges() {
        const res = await Api.get('/student/liveness-challenge?mode=verify');
        if (res && res.success && Array.isArray(res.challenges)) {
            currentChallenges = res.challenges;
            renderStepsList();
        }
    }

    function resetVerifyButtons() {
        const verifyBtn = document.getElementById('start-verify-btn');
        const cancelBtn = document.getElementById('cancel-verify-btn');
        verifyBtn.disabled = false;
        verifyBtn.innerHTML = '<i class="fa-solid fa-shield-halved me-2"></i>Verify My Face';
        cancelBtn.classList.add('d-none');
        activeVerification = false;
    }

    async function cancelVerificationSequence() {
        Camera.stop();
        resetVerifyButtons();
        await refreshRandomChallenges();
        document.getElementById('camera-instruction').innerText = 'Cancelled. Tap "Verify My Face" to try again.';
    }

    async function startVerificationSequence() {
        if (activeVerification) return;
        activeVerification = true;
        renderStepsList();

        const verifyBtn = document.getElementById('start-verify-btn');
        const cancelBtn = document.getElementById('cancel-verify-btn');
        verifyBtn.disabled = true;
        verifyBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Starting...';

        const success = await Camera.start(
            '#webcam-preview',
            '#capture-canvas',
            '#oval-guide',
            '#camera-instruction',
            '#camera-status-badge',
            '#opay-ring-progress'
        );

        if (!success) {
            resetVerifyButtons();
            return;
        }

        verifyBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Scanning Live...';
        cancelBtn.classList.remove('d-none');

        Camera.verify(
            currentChallenges,
            async function(payload) {
                document.getElementById('app-loading-screen').classList.remove('d-none');
                document.getElementById('app-loading-screen').classList.add('d-flex');

                const result = await Api.post('/student/verify', {
                    image: payload.image,
                    descriptors: payload.descriptors,
                    liveness_proof: payload.liveness_proof
                });

                document.getElementById('app-loading-screen').classList.add('d-none');
                document.getElementById('app-loading-screen').classList.remove('d-flex');

                if (result && result.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Verified!',
                        text: result.message || 'Face matched! Unlocking your dashboard...',
                        timer: 1600,
                        timerProgressBar: true,
                        showConfirmButton: false
                    }).then(() => {
                        Camera.stop();
                        window.location.href = Api.appUrl() + '/dashboard';
                    });
                } else {
                    const failReason = (result && (result.message || result.error)) ? (result.message || result.error) : 'Face verification denied.';
                    if (result && Array.isArray(result.next_challenges)) {
                        currentChallenges = result.next_challenges;
                    }

                    Swal.fire({
                        icon: 'error',
                        title: 'Access Denied',
                        text: failReason,
                        confirmButtonColor: '#dc3545'
                    }).then(() => {
                        Camera.stop();
                        if (result && result.require_enroll) {
                            window.location.href = Api.appUrl() + '/student/enroll';
                            return;
                        }
                        renderStepsList();
                        resetVerifyButtons();
                        document.getElementById('camera-instruction').innerText = 'Tap "Verify My Face" to try again';
                    });
                }
            },
            async function(livenessFailReason) {
                Camera.stop();
                await refreshRandomChallenges();
                Swal.fire({
                    icon: 'warning',
                    title: 'Verification Incomplete',
                    text: livenessFailReason || 'Please follow the live prompt inside the circle and try again.',
                    confirmButtonColor: '#dc3545'
                }).then(() => {
                    resetVerifyButtons();
                    document.getElementById('camera-instruction').innerText = 'Tap "Verify My Face" to try again';
                });
            },
            updateVerifyStepsUI
        );
    }

    // Initial render of server-assigned randomized steps
    renderStepsList();
</script>

<?php
require_once APP_PATH . '/Views/layout/footer.php';
?>
