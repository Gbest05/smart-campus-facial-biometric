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
                            <h3 class="font-outfit fw-semibold text-dark-theme-white mb-2">Enroll Your Face</h3>
                            <p class="text-muted m-0">To activate your student profile, we need to capture 15 frames of your face to generate a secure biometric embedding. Please sit in a well-lit area and follow the on-screen instructions.</p>
                        </div>
                        <div class="col-lg-5 text-lg-end mt-3 mt-lg-0">
                            <button id="start-capture-btn" class="btn btn-primary px-4 py-2.5 rounded-3 hover-scale font-outfit" onclick="startEnrollmentSequence()">
                                <i class="fa-solid fa-camera me-2"></i>Start Capture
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
                                <video id="webcam-preview" class="camera-preview" autoplay playsinline></video>
                                <canvas id="capture-canvas" class="d-none"></canvas>
                                
                                <!-- Oval Guide Overlay -->
                                <div class="oval-guide-overlay">
                                    <div id="oval-guide" class="oval-guide"></div>
                                </div>

                                <!-- Text Instruction -->
                                <div id="camera-instruction" class="liveness-instruction">
                                    Camera is offline. Click "Start Capture" to begin.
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

                    <!-- Steps Checklist Column -->
                    <div class="col-lg-5 mb-4">
                        <div class="card glass-card border-0 p-4 h-100">
                            <h5 class="font-outfit fw-semibold mb-4 text-dark-theme-white">Enrollment Tips</h5>
                            
                            <ul class="list-unstyled d-flex flex-column gap-3 mb-0">
                                <li class="d-flex align-items-start gap-3">
                                    <div class="bg-primary-light text-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; min-width: 32px;">
                                        <i class="fa-solid fa-lightbulb"></i>
                                    </div>
                                    <div>
                                        <h6 class="m-0 fw-semibold text-dark-theme-white">Bright Lighting</h6>
                                        <small class="text-muted">Ensure light is in front of your face. Avoid overhead bulbs or backlighting from windows.</small>
                                    </div>
                                </li>
                                <li class="d-flex align-items-start gap-3">
                                    <div class="bg-primary-light text-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; min-width: 32px;">
                                        <i class="fa-solid fa-expand"></i>
                                    </div>
                                    <div>
                                        <h6 class="m-0 fw-semibold text-dark-theme-white">Fit Inside Oval</h6>
                                        <small class="text-muted">Align your face inside the dashed oval template on the camera stream.</small>
                                    </div>
                                </li>
                                <li class="d-flex align-items-start gap-3">
                                    <div class="bg-primary-light text-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; min-width: 32px;">
                                        <i class="fa-solid fa-arrows-to-eye"></i>
                                    </div>
                                    <div>
                                        <h6 class="m-0 fw-semibold text-dark-theme-white">Slight Head Motions</h6>
                                        <small class="text-muted">Move your head slightly left, right, up, and down during capture. This captures facial profiles for accurate alignment.</small>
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
    let activeEnrollment = false;

    async function startEnrollmentSequence() {
        if (activeEnrollment) return;
        activeEnrollment = true;

        const startBtn = document.getElementById('start-capture-btn');
        startBtn.disabled = true;
        startBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Streaming...';

        // Start Webcam
        const success = await Camera.start(
            '#webcam-preview',
            '#capture-canvas',
            '#oval-guide',
            '#camera-instruction'
        );

        if (!success) {
            startBtn.disabled = false;
            startBtn.innerHTML = '<i class="fa-solid fa-camera me-2"></i>Start Capture';
            activeEnrollment = false;
            return;
        }

        // Show progress elements
        document.getElementById('progress-wrapper').classList.remove('d-none');

        // Start Capture loop
        Camera.enroll(
            '#capture-progress',
            '#capture-text',
            async function(frames) {
                // Show global processing overlay
                document.getElementById('app-loading-screen').classList.remove('d-none');
                document.getElementById('app-loading-screen').classList.add('d-flex');

                // Send base64 frames to PHP
                const result = await Api.post('/student/enroll', { images: frames });
                
                // Hide global processing overlay
                document.getElementById('app-loading-screen').classList.add('d-none');
                document.getElementById('app-loading-screen').classList.remove('d-flex');

                if (result && result.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success',
                        text: 'Face profile registered successfully!',
                        confirmButtonColor: '#198754'
                    }).then(() => {
                        Camera.stop();
                        window.location.href = Api.appUrl() + '/dashboard';
                    });
                } else {
                    const errText = result ? result.message : 'Biometric enrollment failed.';
                    let errHtml = `<p>${errText}</p>`;
                    
                    if (result && result.errors && result.errors.length > 0) {
                        errHtml += `<ul class="text-start" style="font-size: 0.8rem; max-height: 150px; overflow-y: auto;">`;
                        result.errors.forEach(e => {
                            errHtml += `<li>${e}</li>`;
                        });
                        errHtml += `</ul>`;
                    }

                    Swal.fire({
                        icon: 'error',
                        title: 'Enrollment Failed',
                        html: errHtml,
                        confirmButtonColor: '#dc3545'
                    }).then(() => {
                        Camera.stop();
                        // Reset page state
                        startBtn.disabled = false;
                        startBtn.innerHTML = '<i class="fa-solid fa-camera me-2"></i>Start Capture';
                        document.getElementById('progress-wrapper').classList.add('d-none');
                        document.getElementById('camera-instruction').innerText = 'Camera is offline. Click "Start Capture" to retry.';
                        activeEnrollment = false;
                    });
                }
            }
        );
    }
</script>

<?php
require_once APP_PATH . '/Views/layout/footer.php';
?>
