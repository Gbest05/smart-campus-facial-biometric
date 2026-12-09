/**
 * Real-Time Biometric Camera, Oval Position Validator & Active Liveness State Machine
 * Uses @vladmandic/face-api (TinyFaceDetector + 68-Point Landmarks + 128-D ResNet Face Recognition)
 */

const Camera = {
    stream: null,
    videoElement: null,
    canvasElement: null,
    guideElement: null,
    instructionElement: null,
    statusBadgeElement: null,
    modelsLoaded: false,
    modelsLoadingPromise: null,
    isRunning: false,
    abortController: null,

    /**
     * Loads real neural network models for face detection, 68-point landmarks, and 128-D recognition embeddings.
     */
    loadModels: async function() {
        if (this.modelsLoaded) return true;
        if (this.modelsLoadingPromise) return this.modelsLoadingPromise;

        this.modelsLoadingPromise = (async () => {
            if (typeof faceapi === 'undefined') {
                throw new Error('Face recognition AI library failed to load. Please refresh the page.');
            }

            const appUrl = (typeof Api !== 'undefined' && Api.appUrl) ? Api.appUrl() : '';
            const localModelUrl = appUrl + '/public/models';
            const cdnModelUrl = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.14/model';

            this.updateInstruction('Initializing AI engine...');

            // Initialize TensorFlow.js backend cleanly (WebGL preferred, CPU fallback; avoids uninitialized WASM error)
            if (faceapi.tf) {
                let backendReady = false;
                for (const backend of ['webgl', 'cpu']) {
                    try {
                        const ok = await faceapi.tf.setBackend(backend);
                        await faceapi.tf.ready();
                        if (ok !== false) {
                            backendReady = true;
                            break;
                        }
                    } catch (beErr) {
                        console.warn(`TFJS backend '${backend}' init failed:`, beErr);
                    }
                }
                if (!backendReady) {
                    await faceapi.tf.ready();
                }
            }

            this.updateInstruction('Loading AI facial recognition models...');

            try {
                await Promise.all([
                    faceapi.nets.tinyFaceDetector.loadFromUri(localModelUrl),
                    faceapi.nets.faceLandmark68Net.loadFromUri(localModelUrl),
                    faceapi.nets.faceRecognitionNet.loadFromUri(localModelUrl)
                ]);
                this.modelsLoaded = true;
                return true;
            } catch (localErr) {
                console.warn('Local model load failed, falling back to CDN:', localErr);
                await Promise.all([
                    faceapi.nets.tinyFaceDetector.loadFromUri(cdnModelUrl),
                    faceapi.nets.faceLandmark68Net.loadFromUri(cdnModelUrl),
                    faceapi.nets.faceRecognitionNet.loadFromUri(cdnModelUrl)
                ]);
                this.modelsLoaded = true;
                return true;
            }
        })();

        try {
            return await this.modelsLoadingPromise;
        } catch (err) {
            this.modelsLoadingPromise = null;
            throw err;
        }
    },

    /**
     * Starts the user webcam and initializes AI models.
     */
    start: async function(videoSelector, canvasSelector, guideSelector, instructionSelector, statusBadgeSelector = null) {
        this.videoElement = document.querySelector(videoSelector);
        this.canvasElement = document.querySelector(canvasSelector);
        this.guideElement = document.querySelector(guideSelector);
        this.instructionElement = document.querySelector(instructionSelector);
        this.statusBadgeElement = statusBadgeSelector ? document.querySelector(statusBadgeSelector) : null;

        if (!this.videoElement || !this.canvasElement) return false;

        try {
            // Load AI models first so user knows engine is ready
            await this.loadModels();

            this.updateInstruction('Requesting camera access...');
            this.stream = await navigator.mediaDevices.getUserMedia({
                video: {
                    width: { ideal: 640 },
                    height: { ideal: 480 },
                    facingMode: 'user'
                },
                audio: false
            });

            this.videoElement.srcObject = this.stream;

            return await new Promise((resolve) => {
                this.videoElement.onloadedmetadata = async () => {
                    try {
                        await this.videoElement.play();
                        resolve(true);
                    } catch (playErr) {
                        console.error('Video play failed:', playErr);
                        resolve(false);
                    }
                };
            });
        } catch (error) {
            console.error('Camera / AI init failed:', error);
            Swal.fire({
                icon: 'error',
                title: 'Camera / AI Initialization Error',
                text: error.message || 'Could not access the webcam or load facial recognition models. Please check camera permissions.',
                confirmButtonColor: '#dc3545'
            });
            return false;
        }
    },

    /**
     * Stops active liveness loops and releases the webcam stream.
     */
    stop: function() {
        this.isRunning = false;
        if (this.stream) {
            this.stream.getTracks().forEach(track => track.stop());
            this.stream = null;
        }
        if (this.videoElement) {
            this.videoElement.srcObject = null;
        }
        if (this.guideElement) {
            this.guideElement.className = 'oval-guide';
        }
        this.updateStatusBadge('', 'd-none');
    },

    /**
     * Draws the current mirrored video frame onto the capture canvas.
     * Mirroring ensures canvas coordinates match what the user sees on screen (left = screen left).
     */
    drawMirroredFrame: function() {
        if (!this.videoElement || !this.canvasElement) return false;
        const video = this.videoElement;
        const canvas = this.canvasElement;

        if (!video.videoWidth || !video.videoHeight) return false;

        if (canvas.width !== video.videoWidth || canvas.height !== video.videoHeight) {
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
        }

        const ctx = canvas.getContext('2d', { willReadFrequently: true });
        ctx.save();
        ctx.translate(canvas.width, 0);
        ctx.scale(-1, 1);
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
        ctx.restore();
        return true;
    },

    /**
     * Captures the currently drawn canvas frame as a Base64 JPEG.
     */
    captureFrame: function(redraw = true) {
        if (redraw && !this.drawMirroredFrame()) return null;
        return this.canvasElement.toDataURL('image/jpeg', 0.85);
    },

    /**
     * Maps the on-screen CSS oval guide bounding box into native canvas pixel coordinates.
     */
    getOvalMetrics: function() {
        const canvas = this.canvasElement;
        if (!this.videoElement || !this.guideElement) {
            return {
                cx: canvas.width / 2,
                cy: canvas.height / 2,
                rx: canvas.width * 0.28,
                ry: canvas.height * 0.38
            };
        }

        const videoRect = this.videoElement.getBoundingClientRect();
        const ovalRect = this.guideElement.getBoundingClientRect();

        if (!videoRect.width || !videoRect.height || !ovalRect.width || !ovalRect.height) {
            return {
                cx: canvas.width / 2,
                cy: canvas.height / 2,
                rx: canvas.width * 0.28,
                ry: canvas.height * 0.38
            };
        }

        const scaleX = canvas.width / videoRect.width;
        const scaleY = canvas.height / videoRect.height;

        return {
            cx: (ovalRect.left + ovalRect.width / 2 - videoRect.left) * scaleX,
            cy: (ovalRect.top + ovalRect.height / 2 - videoRect.top) * scaleY,
            rx: (ovalRect.width / 2) * scaleX,
            ry: (ovalRect.height / 2) * scaleY
        };
    },

    /**
     * Euclidean distance between two 2D points.
     */
    dist2D: function(p1, p2) {
        return Math.hypot(p1.x - p2.x, p1.y - p2.y);
    },

    /**
     * Computes Eye Aspect Ratio (EAR) from 6 eye landmarks.
     */
    computeEAR: function(eyePts) {
        const v1 = this.dist2D(eyePts[1], eyePts[5]);
        const v2 = this.dist2D(eyePts[2], eyePts[4]);
        const h = this.dist2D(eyePts[0], eyePts[3]);
        if (h <= 0.0001) return 0;
        return (v1 + v2) / (2.0 * h);
    },

    /**
     * Computes average brightness inside the detected face bounding box.
     */
    computeFaceBrightness: function(box) {
        const ctx = this.canvasElement.getContext('2d', { willReadFrequently: true });
        const x = Math.max(0, Math.floor(box.x));
        const y = Math.max(0, Math.floor(box.y));
        const w = Math.min(this.canvasElement.width - x, Math.floor(box.width));
        const h = Math.min(this.canvasElement.height - y, Math.floor(box.height));
        if (w <= 4 || h <= 4) return 0;

        const imgData = ctx.getImageData(x, y, w, h).data;
        let sum = 0;
        let count = 0;
        // Sample every 16th pixel for speed
        for (let i = 0; i < imgData.length; i += 64) {
            sum += 0.299 * imgData[i] + 0.587 * imgData[i + 1] + 0.114 * imgData[i + 2];
            count++;
        }
        return count > 0 ? sum / count : 0;
    },

    /**
     * Analyzes the current frame for:
     * 1) Real human face presence (strict score + 68-point facial geometry sanity check; rejects cups/objects)
     * 2) Exactly 1 face (blocks multiple people)
     * 3) Lighting quality
     * 4) Face size (close enough / not too close to fill the oval)
     * 5) Face position centered inside the oval guide
     * 6) Head Yaw (left/right), Roll (tilt), and Eye Aspect Ratio (blink detection)
     */
    analyzeCurrentFrame: async function(allowTurnOffset = false, computeDescriptor = false) {
        if (!this.drawMirroredFrame()) {
            return { ok: false, code: 'NO_FRAME', message: 'Waiting for camera stream...' };
        }

        const options = new faceapi.TinyFaceDetectorOptions({
            inputSize: 320,
            scoreThreshold: 0.58
        });

        let detections;
        if (computeDescriptor) {
            detections = await faceapi
                .detectAllFaces(this.canvasElement, options)
                .withFaceLandmarks()
                .withFaceDescriptors();
        } else {
            detections = await faceapi
                .detectAllFaces(this.canvasElement, options)
                .withFaceLandmarks();
        }

        // 1. Check face count
        if (!detections || detections.length === 0) {
            return { ok: false, code: 'NO_FACE', message: 'No face detected. Place your face inside the oval.' };
        }
        if (detections.length > 1) {
            return { ok: false, code: 'MULTI_FACE', message: 'Multiple faces detected! Only one person is allowed.' };
        }

        const det = detections[0];
        const score = det.detection.score;
        const box = det.detection.box;
        const pts = det.landmarks.positions;

        // 2. Strict confidence check (rejects non-face objects like cups/hands)
        if (score < 0.62) {
            return { ok: false, code: 'LOW_CONFIDENCE', message: 'Face not clear enough. Ensure your full face is visible.' };
        }

        // 3. Facial landmark anatomy & geometry validation (rejects non-face false positives)
        const aspect = box.width / Math.max(1, box.height);
        if (aspect < 0.52 || aspect > 1.45) {
            return { ok: false, code: 'INVALID_GEOMETRY', message: 'Keep your face upright and clearly visible.' };
        }

        const leftEyePts = pts.slice(36, 42);
        const rightEyePts = pts.slice(42, 48);
        const noseTip = pts[30];
        const jawLeft = pts[0];
        const jawRight = pts[16];
        const mouthPts = pts.slice(48, 68);

        const avgPt = (arr) => ({
            x: arr.reduce((s, p) => s + p.x, 0) / arr.length,
            y: arr.reduce((s, p) => s + p.y, 0) / arr.length
        });

        const leftEyeCenter = avgPt(leftEyePts);
        const rightEyeCenter = avgPt(rightEyePts);
        const mouthCenter = avgPt(mouthPts);
        const eyeMid = {
            x: (leftEyeCenter.x + rightEyeCenter.x) / 2,
            y: (leftEyeCenter.y + rightEyeCenter.y) / 2
        };

        const eyeDist = this.dist2D(leftEyeCenter, rightEyeCenter);
        if (
            leftEyeCenter.x >= rightEyeCenter.x ||
            eyeDist < box.width * 0.20 ||
            eyeDist > box.width * 0.72 ||
            noseTip.y <= eyeMid.y + eyeDist * 0.10 ||
            mouthCenter.y <= noseTip.y + eyeDist * 0.08
        ) {
            return { ok: false, code: 'INVALID_FACE', message: 'No valid human face detected. Look directly at the camera.' };
        }

        // 4. Lighting brightness check
        const brightness = this.computeFaceBrightness(box);
        if (brightness < 32) {
            return { ok: false, code: 'TOO_DARK', message: 'Lighting is too dark. Move to a brighter area.' };
        }
        if (brightness > 246) {
            return { ok: false, code: 'TOO_BRIGHT', message: 'Too much glare/brightness. Adjust your lighting.' };
        }

        // 5. Face size check relative to the oval guide
        const oval = this.getOvalMetrics();
        const ovalDiameterX = oval.rx * 2;
        const ovalDiameterY = oval.ry * 2;
        const widthRatio = box.width / Math.max(1, ovalDiameterX);
        const heightRatio = box.height / Math.max(1, ovalDiameterY);

        if (widthRatio < 0.42 || heightRatio < 0.35) {
            return { ok: false, code: 'TOO_FAR', message: 'Move closer — your face is too small inside the oval.' };
        }
        if (widthRatio > 1.22 || heightRatio > 1.12) {
            return { ok: false, code: 'TOO_CLOSE', message: 'Move slightly back so your whole face fits inside the oval.' };
        }

        // 6. Face position check inside the oval guide
        const faceCx = (box.x + box.width / 2) * 0.6 + noseTip.x * 0.4;
        const faceCy = (box.y + box.height / 2) * 0.6 + noseTip.y * 0.4;

        const dx = (faceCx - oval.cx) / Math.max(1, oval.rx);
        const dy = (faceCy - oval.cy) / Math.max(1, oval.ry);
        const ellipseDist = Math.hypot(dx, dy);
        const maxAllowedDist = allowTurnOffset ? 0.58 : 0.42;

        if (ellipseDist > maxAllowedDist) {
            let dirHint = 'Center your face inside the oval.';
            if (Math.abs(dx) >= Math.abs(dy)) {
                dirHint = dx < 0 ? 'Move your face slightly to the RIGHT into the oval.' : 'Move your face slightly to the LEFT into the oval.';
            } else {
                dirHint = dy < 0 ? 'Move your face slightly DOWN into the oval.' : 'Move your face slightly UP into the oval.';
            }
            return { ok: false, code: 'OFF_CENTER', message: dirHint };
        }

        // 7. Compute Head Yaw, Roll, and Eye Aspect Ratio (EAR)
        // On the mirrored canvas: jawLeft (pt 0) is screen-left, jawRight (pt 16) is screen-right.
        // Turning head LEFT moves noseTip toward jawLeft => dLeft < dRight => yawRatio < 0.
        // Turning head RIGHT moves noseTip toward jawRight => dLeft > dRight => yawRatio > 0.
        const dLeft = Math.max(1, noseTip.x - jawLeft.x);
        const dRight = Math.max(1, jawRight.x - noseTip.x);
        const yawRatio = (dLeft - dRight) / (dLeft + dRight);

        const rollDeg = Math.abs(Math.atan2(rightEyeCenter.y - leftEyeCenter.y, rightEyeCenter.x - leftEyeCenter.x) * (180 / Math.PI));
        const leftEAR = this.computeEAR(leftEyePts);
        const rightEAR = this.computeEAR(rightEyePts);
        const ear = (leftEAR + rightEAR) / 2.0;

        return {
            ok: true,
            code: 'VALID',
            score,
            box,
            yawRatio,
            rollDeg,
            ear,
            brightness,
            descriptor: det.descriptor ? Array.from(det.descriptor) : null
        };
    },

    /**
     * Euclidean distance between two 128-D descriptors (client-side anti-swap check).
     */
    descriptorDistance: function(d1, d2) {
        if (!d1 || !d2 || d1.length !== d2.length) return 1.0;
        let sum = 0;
        for (let i = 0; i < d1.length; i++) {
            const diff = d1[i] - d2[i];
            sum += diff * diff;
        }
        return Math.sqrt(sum);
    },

    /**
     * STRICT ACTIVE LIVENESS STATE MACHINE FOR VERIFICATION:
     * 1) CENTER_INITIAL  - Face inside oval, big enough, straight, calibrates open-eye EAR
     * 2) TURN_LEFT       - Must genuinely turn head left (yawRatio <= -0.22)
     * 3) TURN_RIGHT      - Must genuinely turn head right (yawRatio >= 0.22)
     * 4) BLINK_TWICE     - Must genuinely blink eyes twice (2 complete OPEN -> CLOSED -> OPEN cycles)
     * 5) CENTER_FINAL    - Return to center inside oval, extract 3 consistent 128-D neural descriptors
     *
     * Never advances on timers! Fails and refuses capture if user does not complete every step.
     */
    verify: async function(onSuccess, onFail, onStepChange = null) {
        this.isRunning = true;
        const startTime = Date.now();
        const STEP_TIMEOUT_MS = 20000; // 20s max per step

        const steps = ['center_initial', 'turn_left', 'turn_right', 'blink_twice', 'center_final'];
        let stepIdx = 0;
        let stepStartTime = Date.now();

        let holdFrames = 0;
        let earSamples = [];
        let baselineEAR = 0.29;
        let baselineDescriptor = null;

        let minLeftYaw = 0;
        let maxRightYaw = 0;

        let blinkCount = 0;
        let eyesClosed = false;
        let closedFrames = 0;

        let finalDescriptors = [];
        let finalImage = null;
        const stepsCompleted = [];

        const notifyStep = (state, meta = {}) => {
            if (typeof onStepChange === 'function') {
                onStepChange(state, meta);
            }
        };

        notifyStep('center_initial', { status: 'active', completed: [] });

        try {
            while (this.isRunning && stepIdx < steps.length) {
                const currentStep = steps[stepIdx];
                const elapsedStep = Date.now() - stepStartTime;
                const remainingSec = Math.max(0, Math.ceil((STEP_TIMEOUT_MS - elapsedStep) / 1000));

                // Strict step timeout enforcement
                if (elapsedStep > STEP_TIMEOUT_MS) {
                    this.isRunning = false;
                    this.setOvalState('error');
                    const labels = {
                        center_initial: 'Center your face inside the oval',
                        turn_left: 'Turn your head to the LEFT',
                        turn_right: 'Turn your head to the RIGHT',
                        blink_twice: 'Blink your eyes twice',
                        center_final: 'Center your face to finish verification'
                    };
                    if (typeof onFail === 'function') {
                        onFail(`Liveness check timed out during "${labels[currentStep]}". Please follow every instruction and try again.`);
                    }
                    return;
                }

                const allowTurn = (currentStep === 'turn_left' || currentStep === 'turn_right');
                const needDescriptor = (currentStep === 'center_final') || (currentStep === 'center_initial' && holdFrames === 4);

                const res = await this.analyzeCurrentFrame(allowTurn, needDescriptor);

                if (!res.ok) {
                    // Position or face invalid — DO NOT advance state!
                    holdFrames = 0;
                    eyesClosed = false;
                    closedFrames = 0;
                    this.setOvalState('error');
                    this.updateInstruction(res.message);
                    this.updateStatusBadge(`Position Required (${remainingSec}s)`, 'bg-danger');
                    await this.sleep(120);
                    continue;
                }

                // Valid human face inside oval! Evaluate current liveness state machine step:
                if (currentStep === 'center_initial') {
                    if (Math.abs(res.yawRatio) > 0.18) {
                        holdFrames = 0;
                        this.setOvalState('warning');
                        this.updateInstruction('Look straight ahead into the camera.');
                        this.updateStatusBadge(`Align Straight (${remainingSec}s)`, 'bg-warning text-dark');
                    } else if (res.rollDeg > 15) {
                        holdFrames = 0;
                        this.setOvalState('warning');
                        this.updateInstruction('Keep your head level (do not tilt sideways).');
                        this.updateStatusBadge(`Keep Level (${remainingSec}s)`, 'bg-warning text-dark');
                    } else if (res.ear < 0.19) {
                        holdFrames = 0;
                        this.setOvalState('warning');
                        this.updateInstruction('Open your eyes and look straight at the camera.');
                        this.updateStatusBadge(`Open Eyes (${remainingSec}s)`, 'bg-warning text-dark');
                    } else {
                        holdFrames++;
                        earSamples.push(res.ear);
                        this.setOvalState('success');
                        this.updateInstruction(`Step 1/5: Face centered! Hold steady... (${holdFrames}/5)`);
                        this.updateStatusBadge(`Centering ${Math.round((holdFrames / 5) * 100)}%`, 'bg-success');

                        if (holdFrames >= 5) {
                            baselineEAR = earSamples.reduce((a, b) => a + b, 0) / earSamples.length;
                            if (res.descriptor) baselineDescriptor = res.descriptor;
                            stepsCompleted.push('center_initial');
                            stepIdx++;
                            stepStartTime = Date.now();
                            holdFrames = 0;
                            notifyStep('turn_left', { status: 'active', completed: [...stepsCompleted] });
                            this.updateInstruction('Step 2/5: Slowly turn your head to the LEFT');
                        }
                    }
                } else if (currentStep === 'turn_left') {
                    if (res.yawRatio <= -0.22) {
                        holdFrames++;
                        minLeftYaw = Math.min(minLeftYaw, res.yawRatio);
                        this.setOvalState('success');
                        this.updateInstruction(`Step 2/5: Left turn detected! Hold... (${holdFrames}/2)`);
                        this.updateStatusBadge(`Turn Left OK`, 'bg-success');

                        if (holdFrames >= 2) {
                            stepsCompleted.push('turn_left');
                            stepIdx++;
                            stepStartTime = Date.now();
                            holdFrames = 0;
                            notifyStep('turn_right', { status: 'active', completed: [...stepsCompleted] });
                            this.updateInstruction('Step 3/5: Now slowly turn your head to the RIGHT');
                        }
                    } else if (res.yawRatio >= 0.18) {
                        holdFrames = 0;
                        this.setOvalState('warning');
                        this.updateInstruction('Wrong direction! Turn your head to the LEFT.');
                        this.updateStatusBadge(`Turn LEFT (${remainingSec}s)`, 'bg-warning text-dark');
                    } else {
                        holdFrames = 0;
                        this.setOvalState('active');
                        this.updateInstruction('Step 2/5: Turn your head clearly to the LEFT.');
                        this.updateStatusBadge(`Turn LEFT (${remainingSec}s)`, 'bg-primary');
                    }
                } else if (currentStep === 'turn_right') {
                    if (res.yawRatio >= 0.22) {
                        holdFrames++;
                        maxRightYaw = Math.max(maxRightYaw, res.yawRatio);
                        this.setOvalState('success');
                        this.updateInstruction(`Step 3/5: Right turn detected! Hold... (${holdFrames}/2)`);
                        this.updateStatusBadge(`Turn Right OK`, 'bg-success');

                        if (holdFrames >= 2) {
                            stepsCompleted.push('turn_right');
                            stepIdx++;
                            stepStartTime = Date.now();
                            holdFrames = 0;
                            eyesClosed = false;
                            closedFrames = 0;
                            blinkCount = 0;
                            notifyStep('blink_twice', { status: 'active', completed: [...stepsCompleted], blinkCount: 0 });
                            this.updateInstruction('Step 4/5: Look straight and BLINK TWICE (0/2)');
                        }
                    } else if (res.yawRatio <= -0.18) {
                        holdFrames = 0;
                        this.setOvalState('warning');
                        this.updateInstruction('Wrong direction! Turn your head to the RIGHT.');
                        this.updateStatusBadge(`Turn RIGHT (${remainingSec}s)`, 'bg-warning text-dark');
                    } else {
                        holdFrames = 0;
                        this.setOvalState('active');
                        this.updateInstruction('Step 3/5: Turn your head clearly to the RIGHT.');
                        this.updateStatusBadge(`Turn RIGHT (${remainingSec}s)`, 'bg-primary');
                    }
                } else if (currentStep === 'blink_twice') {
                    if (Math.abs(res.yawRatio) > 0.22) {
                        this.setOvalState('warning');
                        this.updateInstruction(`Look straight ahead and blink twice (${blinkCount}/2).`);
                        this.updateStatusBadge(`Look Straight (${remainingSec}s)`, 'bg-warning text-dark');
                    } else {
                        // Adaptive blink threshold calibrated to this person's baseline open-eye EAR
                        const closeThresh = Math.min(0.24, Math.max(0.16, baselineEAR * 0.80));
                        const openThresh = Math.min(0.27, Math.max(0.19, baselineEAR * 0.88));

                        if (!eyesClosed && res.ear < closeThresh) {
                            closedFrames++;
                            if (closedFrames >= 1) {
                                eyesClosed = true;
                                this.setOvalState('success');
                                this.updateInstruction(`Eyes closed — now open your eyes (${blinkCount}/2)`);
                            }
                        } else if (eyesClosed && res.ear >= openThresh) {
                            eyesClosed = false;
                            closedFrames = 0;
                            blinkCount++;
                            notifyStep('blink_twice', { status: 'active', completed: [...stepsCompleted], blinkCount });
                            this.setOvalState('success');
                            this.updateInstruction(`Blink ${blinkCount}/2 confirmed!`);
                            this.updateStatusBadge(`Blinks: ${blinkCount}/2`, 'bg-success');

                            if (blinkCount >= 2) {
                                stepsCompleted.push('blink_twice');
                                stepIdx++;
                                stepStartTime = Date.now();
                                holdFrames = 0;
                                finalDescriptors = [];
                                notifyStep('center_final', { status: 'active', completed: [...stepsCompleted], blinkCount });
                                this.updateInstruction('Step 5/5: Look straight & hold still to verify identity...');
                            }
                        } else {
                            this.setOvalState('active');
                            this.updateInstruction(`Step 4/5: Look straight and BLINK TWICE (${blinkCount}/2)`);
                            this.updateStatusBadge(`Blinks: ${blinkCount}/2 (${remainingSec}s)`, 'bg-primary');
                        }
                    }
                } else if (currentStep === 'center_final') {
                    const closeThresh = Math.min(0.23, Math.max(0.15, baselineEAR * 0.78));
                    if (Math.abs(res.yawRatio) > 0.16 || res.rollDeg > 15 || res.ear < closeThresh) {
                        this.setOvalState('warning');
                        this.updateInstruction('Look straight with eyes open and hold still...');
                        this.updateStatusBadge(`Hold Still (${remainingSec}s)`, 'bg-warning text-dark');
                    } else if (res.descriptor) {
                        // Anti-face-swap check between Step 1 and Step 5
                        if (baselineDescriptor && this.descriptorDistance(baselineDescriptor, res.descriptor) > 0.52) {
                            this.isRunning = false;
                            this.setOvalState('error');
                            if (typeof onFail === 'function') {
                                onFail('Different face detected during liveness sequence. Verification aborted.');
                            }
                            return;
                        }

                        finalDescriptors.push(res.descriptor);
                        if (!finalImage) {
                            finalImage = this.captureFrame(false);
                        }
                        this.setOvalState('success');
                        this.updateInstruction(`Step 5/5: Capturing biometric signature... (${finalDescriptors.length}/3)`);
                        this.updateStatusBadge(`Verifying ${Math.round((finalDescriptors.length / 3) * 100)}%`, 'bg-success');

                        if (finalDescriptors.length >= 3) {
                            stepsCompleted.push('center_final');
                            notifyStep('done', { status: 'done', completed: [...stepsCompleted], blinkCount });
                            this.isRunning = false;
                            this.updateInstruction('Liveness verified! Matching against database...');

                            const livenessProof = {
                                passed: true,
                                steps_completed: stepsCompleted,
                                oval_validated: true,
                                left_yaw: Number(minLeftYaw.toFixed(3)),
                                right_yaw: Number(maxRightYaw.toFixed(3)),
                                blink_count: blinkCount,
                                duration_ms: Date.now() - startTime
                            };

                            if (typeof onSuccess === 'function') {
                                onSuccess({
                                    image: finalImage,
                                    descriptors: finalDescriptors,
                                    liveness_proof: livenessProof
                                });
                            }
                            return;
                        }
                    }
                }

                await this.sleep(100);
            }
        } catch (err) {
            console.error('Verification loop error:', err);
            this.isRunning = false;
            if (typeof onFail === 'function') {
                onFail('Facial verification encountered an error. Please try again.');
            }
        }
    },

    /**
     * STRICT GUIDED FACIAL ENROLLMENT STATE MACHINE:
     * 1) CENTER_INITIAL - Captures 4 frontal 128-D descriptors + profile photo
     * 2) TURN_LEFT      - Confirms live left turn & captures 2 descriptors
     * 3) TURN_RIGHT     - Confirms live right turn & captures 2 descriptors
     * 4) CENTER_FINAL   - Confirms return to center & captures 4 frontal descriptors
     *
     * Rejects non-faces, cups, multiple faces, and off-oval faces at every single frame.
     */
    enroll: async function(progressBarSelector, progressTextSelector, onSuccess, onFail, onStepChange = null) {
        const progressBar = document.querySelector(progressBarSelector);
        const progressText = document.querySelector(progressTextSelector);
        if (!progressBar || !progressText) return;

        this.isRunning = true;
        const startTime = Date.now();
        const STEP_TIMEOUT_MS = 25000;

        const targetPerStep = {
            center_initial: 4,
            turn_left: 2,
            turn_right: 2,
            center_final: 4
        };
        const totalSamples = 12;
        const steps = ['center_initial', 'turn_left', 'turn_right', 'center_final'];

        let stepIdx = 0;
        let stepCaptured = 0;
        let stepStartTime = Date.now();

        const descriptors = [];
        const images = [];
        const stepsCompleted = [];
        let minLeftYaw = 0;
        let maxRightYaw = 0;

        progressBar.style.width = '0%';
        progressBar.className = 'progress-bar bg-primary';
        progressText.innerText = 'Align your face inside the oval to begin...';

        const notifyStep = (state, meta = {}) => {
            if (typeof onStepChange === 'function') {
                onStepChange(state, meta);
            }
        };
        notifyStep('center_initial', { status: 'active', completed: [] });

        try {
            while (this.isRunning && stepIdx < steps.length) {
                const currentStep = steps[stepIdx];
                const elapsedStep = Date.now() - stepStartTime;
                const remainingSec = Math.max(0, Math.ceil((STEP_TIMEOUT_MS - elapsedStep) / 1000));

                if (elapsedStep > STEP_TIMEOUT_MS) {
                    this.isRunning = false;
                    this.setOvalState('error');
                    if (typeof onFail === 'function') {
                        onFail('Enrollment timed out because your face was not aligned for the required step. Please try again.');
                    }
                    return;
                }

                const allowTurn = (currentStep === 'turn_left' || currentStep === 'turn_right');
                const res = await this.analyzeCurrentFrame(allowTurn, true);

                if (!res.ok) {
                    this.setOvalState('error');
                    this.updateInstruction(res.message);
                    this.updateStatusBadge(`Paused (${remainingSec}s)`, 'bg-danger');
                    progressText.innerText = `Waiting for valid face inside oval (${descriptors.length}/${totalSamples} captured)`;
                    await this.sleep(150);
                    continue;
                }

                // Check pose condition for current enrollment stage
                let poseOk = false;
                let poseHint = '';

                if (currentStep === 'center_initial' || currentStep === 'center_final') {
                    if (Math.abs(res.yawRatio) <= 0.17 && res.rollDeg <= 15 && res.ear >= 0.18) {
                        poseOk = true;
                    } else if (Math.abs(res.yawRatio) > 0.17) {
                        poseHint = 'Look straight ahead into the camera.';
                    } else if (res.rollDeg > 15) {
                        poseHint = 'Keep your head upright and level.';
                    } else {
                        poseHint = 'Keep your eyes open and look straight.';
                    }
                } else if (currentStep === 'turn_left') {
                    if (res.yawRatio <= -0.20) {
                        poseOk = true;
                        minLeftYaw = Math.min(minLeftYaw, res.yawRatio);
                    } else if (res.yawRatio >= 0.18) {
                        poseHint = 'Wrong side — turn your head slightly to the LEFT.';
                    } else {
                        poseHint = 'Step 2/4: Turn your head slightly to the LEFT.';
                    }
                } else if (currentStep === 'turn_right') {
                    if (res.yawRatio >= 0.20) {
                        poseOk = true;
                        maxRightYaw = Math.max(maxRightYaw, res.yawRatio);
                    } else if (res.yawRatio <= -0.18) {
                        poseHint = 'Wrong side — turn your head slightly to the RIGHT.';
                    } else {
                        poseHint = 'Step 3/4: Turn your head slightly to the RIGHT.';
                    }
                }

                if (!poseOk) {
                    this.setOvalState('warning');
                    this.updateInstruction(poseHint);
                    this.updateStatusBadge(`Follow Prompt (${remainingSec}s)`, 'bg-warning text-dark');
                    await this.sleep(140);
                    continue;
                }

                // Valid pose & valid 128-D face descriptor!
                if (res.descriptor) {
                    // Ensure consistency with first captured face so nobody swaps in mid-enrollment
                    if (descriptors.length > 0 && this.descriptorDistance(descriptors[0], res.descriptor) > 0.56) {
                        this.setOvalState('error');
                        this.updateInstruction('Different face detected! Only the student owner may enroll.');
                        await this.sleep(250);
                        continue;
                    }

                    descriptors.push(res.descriptor);
                    // Save crisp frontal images (index 0 is guaranteed clean frontal face for Student Dashboard!)
                    if (currentStep === 'center_initial' || images.length < 5) {
                        const frame = this.captureFrame(false);
                        if (frame) images.push(frame);
                    }

                    stepCaptured++;
                    this.setOvalState('success');

                    const pct = Math.round((descriptors.length / totalSamples) * 100);
                    progressBar.style.width = `${pct}%`;
                    progressText.innerText = `Captured ${descriptors.length} of ${totalSamples} verified biometric samples (${pct}%)`;
                    this.updateStatusBadge(`Capturing ${pct}%`, 'bg-success');

                    const stepMessages = {
                        center_initial: `Step 1/4: Hold still looking straight (${stepCaptured}/${targetPerStep.center_initial})`,
                        turn_left: `Step 2/4: Holding left angle (${stepCaptured}/${targetPerStep.turn_left})`,
                        turn_right: `Step 3/4: Holding right angle (${stepCaptured}/${targetPerStep.turn_right})`,
                        center_final: `Step 4/4: Finalizing frontal profile (${stepCaptured}/${targetPerStep.center_final})`
                    };
                    this.updateInstruction(stepMessages[currentStep]);

                    if (stepCaptured >= targetPerStep[currentStep]) {
                        stepsCompleted.push(currentStep);
                        stepIdx++;
                        stepCaptured = 0;
                        stepStartTime = Date.now();
                        if (stepIdx < steps.length) {
                            notifyStep(steps[stepIdx], { status: 'active', completed: [...stepsCompleted] });
                        }
                    }
                }

                await this.sleep(260);
            }

            if (!this.isRunning) return;

            this.isRunning = false;
            notifyStep('done', { status: 'done', completed: [...stepsCompleted] });
            this.updateInstruction('Saving encrypted 128-D biometric template...');
            progressBar.className = 'progress-bar bg-success progress-bar-striped progress-bar-animated';

            const livenessProof = {
                passed: true,
                steps_completed: stepsCompleted,
                oval_validated: true,
                left_yaw: Number(minLeftYaw.toFixed(3)),
                right_yaw: Number(maxRightYaw.toFixed(3)),
                duration_ms: Date.now() - startTime
            };

            if (typeof onSuccess === 'function') {
                onSuccess({
                    images: images,
                    descriptors: descriptors,
                    liveness_proof: livenessProof
                });
            }
        } catch (err) {
            console.error('Enrollment loop error:', err);
            this.isRunning = false;
            if (typeof onFail === 'function') {
                onFail('Biometric enrollment error occurred. Please try again.');
            }
        }
    },

    setOvalState: function(state) {
        if (!this.guideElement) return;
        this.guideElement.className = 'oval-guide' + (state ? ' ' + state : '');
    },

    updateStatusBadge: function(text, badgeClass) {
        if (!this.statusBadgeElement) return;
        if (!text) {
            this.statusBadgeElement.className = 'd-none';
            this.statusBadgeElement.innerText = '';
            return;
        }
        this.statusBadgeElement.className = `badge rounded-pill px-3 py-2 shadow-sm ${badgeClass}`;
        this.statusBadgeElement.innerText = text;
    },

    sleep: function(ms) {
        return new Promise(resolve => setTimeout(resolve, ms));
    },

    updateInstruction: function(text) {
        if (this.instructionElement) {
            this.instructionElement.innerText = text;
        }
    }
};
