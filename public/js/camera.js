/**
 * Fast OPay-Style Real-Time Facial Biometric Engine
 * - Crisp HD camera feed with circular/oval SVG progress ring
 * - Real-time Oval Position, Size, Lighting, Multi-Face & Non-Face (cup/object) Rejection
 * - Dynamic Server-Randomized Active Liveness (Turn Left, Turn Right, Blink, Open Mouth)
 * - Fast 224px landmark tracking (~20 FPS) + on-demand 128-D ResNet Face Recognition Embeddings
 */

const Camera = {
    stream: null,
    videoElement: null,
    canvasElement: null,
    detectCanvas: null,
    guideElement: null,
    instructionElement: null,
    statusBadgeElement: null,
    ringProgressElement: null,
    modelsLoaded: false,
    modelsLoadingPromise: null,
    isRunning: false,

    /**
     * Initializes TensorFlow.js (WebGL -> CPU fallback) and loads neural models.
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

            this.updateInstruction('Initializing biometric AI...');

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

            this.updateInstruction('Loading facial recognition models...');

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
     * Starts crisp HD webcam and initializes models.
     */
    start: async function(videoSelector, canvasSelector, guideSelector, instructionSelector, statusBadgeSelector = null, ringProgressSelector = null) {
        this.videoElement = document.querySelector(videoSelector);
        this.canvasElement = document.querySelector(canvasSelector);
        this.guideElement = document.querySelector(guideSelector);
        this.instructionElement = document.querySelector(instructionSelector);
        this.statusBadgeElement = statusBadgeSelector ? document.querySelector(statusBadgeSelector) : null;
        this.ringProgressElement = ringProgressSelector ? document.querySelector(ringProgressSelector) : null;

        if (!this.detectCanvas) {
            this.detectCanvas = document.createElement('canvas');
        }

        if (!this.videoElement || !this.canvasElement) return false;

        try {
            await this.loadModels();

            this.updateInstruction('Starting camera...');
            this.stream = await navigator.mediaDevices.getUserMedia({
                video: {
                    width: { ideal: 1280 },
                    height: { ideal: 720 },
                    facingMode: 'user'
                },
                audio: false
            });

            this.videoElement.srcObject = this.stream;

            return await new Promise((resolve) => {
                this.videoElement.onloadedmetadata = async () => {
                    try {
                        await this.videoElement.play();
                        this.setRingProgress(0);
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
     * Stops active loops and releases webcam stream.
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
            this.guideElement.className = 'opay-face-ring';
        }
        this.setRingProgress(0);
        this.updateStatusBadge('', 'd-none');
    },

    /**
     * Draws a fast downscaled mirrored frame (max 420px wide) for ultra-snappy landmark tracking.
     */
    drawDetectFrame: function() {
        if (!this.videoElement || !this.videoElement.videoWidth) return false;
        const video = this.videoElement;
        const maxW = 420;
        const scale = Math.min(1, maxW / video.videoWidth);
        const w = Math.round(video.videoWidth * scale);
        const h = Math.round(video.videoHeight * scale);

        if (this.detectCanvas.width !== w || this.detectCanvas.height !== h) {
            this.detectCanvas.width = w;
            this.detectCanvas.height = h;
        }

        const ctx = this.detectCanvas.getContext('2d', { willReadFrequently: true });
        ctx.save();
        ctx.translate(w, 0);
        ctx.scale(-1, 1);
        ctx.drawImage(video, 0, 0, w, h);
        ctx.restore();
        return true;
    },

    /**
     * Captures a sharp full-resolution mirrored JPEG snapshot from the live HD video.
     */
    captureSharpFrame: function() {
        if (!this.videoElement || !this.canvasElement || !this.videoElement.videoWidth) return null;
        const video = this.videoElement;
        const canvas = this.canvasElement;
        // Cap snapshot width at 720px for crisp clarity & fast upload
        const scale = Math.min(1, 720 / video.videoWidth);
        canvas.width = Math.round(video.videoWidth * scale);
        canvas.height = Math.round(video.videoHeight * scale);

        const ctx = canvas.getContext('2d');
        ctx.save();
        ctx.translate(canvas.width, 0);
        ctx.scale(-1, 1);
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
        ctx.restore();
        return canvas.toDataURL('image/jpeg', 0.90);
    },

    /**
     * Maps the visible on-screen oval/circle frame into detectCanvas pixel coordinates.
     * Works accurately even when video uses CSS object-fit: cover.
     */
    getGuideMetrics: function() {
        const canvas = this.detectCanvas;
        if (!this.videoElement || !this.guideElement) {
            return { cx: canvas.width / 2, cy: canvas.height / 2, rx: canvas.width * 0.30, ry: canvas.height * 0.40 };
        }

        const video = this.videoElement;
        const vRect = video.getBoundingClientRect();
        const gRect = this.guideElement.getBoundingClientRect();

        if (!vRect.width || !vRect.height || !gRect.width || !gRect.height) {
            return { cx: canvas.width / 2, cy: canvas.height / 2, rx: canvas.width * 0.30, ry: canvas.height * 0.40 };
        }

        // Account for object-fit: cover scaling on the video element
        const videoAspect = video.videoWidth / Math.max(1, video.videoHeight);
        const elemAspect = vRect.width / Math.max(1, vRect.height);

        let displayedW = vRect.width;
        let displayedH = vRect.height;
        let offsetX = 0;
        let offsetY = 0;

        if (videoAspect > elemAspect) {
            displayedW = vRect.height * videoAspect;
            offsetX = (displayedW - vRect.width) / 2;
        } else {
            displayedH = vRect.width / videoAspect;
            offsetY = (displayedH - vRect.height) / 2;
        }

        const scaleX = canvas.width / displayedW;
        const scaleY = canvas.height / displayedH;

        return {
            cx: ((gRect.left + gRect.width / 2 - vRect.left) + offsetX) * scaleX,
            cy: ((gRect.top + gRect.height / 2 - vRect.top) + offsetY) * scaleY,
            rx: (gRect.width / 2) * scaleX,
            ry: (gRect.height / 2) * scaleY
        };
    },

    dist2D: function(p1, p2) {
        return Math.hypot(p1.x - p2.x, p1.y - p2.y);
    },

    computeEAR: function(eyePts) {
        const v1 = this.dist2D(eyePts[1], eyePts[5]);
        const v2 = this.dist2D(eyePts[2], eyePts[4]);
        const h = this.dist2D(eyePts[0], eyePts[3]);
        return h > 0.0001 ? (v1 + v2) / (2.0 * h) : 0;
    },

    computeMAR: function(pts) {
        // Inner mouth height (pt 62 to 66) normalized by inner mouth width (pt 60 to 64)
        const v1 = this.dist2D(pts[62], pts[66]);
        const v2 = this.dist2D(pts[61], pts[67]);
        const v3 = this.dist2D(pts[63], pts[65]);
        const h = this.dist2D(pts[60], pts[64]);
        return h > 0.0001 ? ((v1 + v2 + v3) / 3.0) / h : 0;
    },

    computeFaceBrightness: function(box) {
        const ctx = this.detectCanvas.getContext('2d', { willReadFrequently: true });
        const x = Math.max(0, Math.floor(box.x));
        const y = Math.max(0, Math.floor(box.y));
        const w = Math.min(this.detectCanvas.width - x, Math.floor(box.width));
        const h = Math.min(this.detectCanvas.height - y, Math.floor(box.height));
        if (w <= 4 || h <= 4) return 0;

        const data = ctx.getImageData(x, y, w, h).data;
        let sum = 0;
        let count = 0;
        for (let i = 0; i < data.length; i += 64) {
            sum += 0.299 * data[i] + 0.587 * data[i + 1] + 0.114 * data[i + 2];
            count++;
        }
        return count > 0 ? sum / count : 0;
    },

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
     * Fast real-time frame analyzer:
     * - Rejects cups/non-faces (score + 68-landmark facial anatomy)
     * - Rejects multiple faces
     * - Checks face size & centered position inside the OPay ring/oval
     * - Computes sensitive combined yaw (left/right), roll, EAR (blink), and MAR (open mouth)
     * - Only computes heavy 128-D ResNet descriptor when computeDescriptor=true!
     */
    analyzeCurrentFrame: async function(allowTurn = false, computeDescriptor = false) {
        if (!this.drawDetectFrame()) {
            return { ok: false, code: 'NO_FRAME', message: 'Starting camera feed...' };
        }

        // Slightly more forgiving detector score during head-turn so profile angle doesn't drop tracking.
        // Use sharper 320px input when extracting 128-D recognition descriptors, and ultra-fast 224px for tracking.
        const detThreshold = allowTurn ? 0.46 : 0.54;
        const options = new faceapi.TinyFaceDetectorOptions({
            inputSize: computeDescriptor ? 320 : 224,
            scoreThreshold: detThreshold
        });

        let detections;
        if (computeDescriptor) {
            detections = await faceapi
                .detectAllFaces(this.detectCanvas, options)
                .withFaceLandmarks()
                .withFaceDescriptors();
        } else {
            detections = await faceapi
                .detectAllFaces(this.detectCanvas, options)
                .withFaceLandmarks();
        }

        if (!detections || detections.length === 0) {
            return { ok: false, code: 'NO_FACE', message: 'Position your face inside the frame' };
        }
        if (detections.length > 1) {
            return { ok: false, code: 'MULTI_FACE', message: 'Multiple faces detected — only 1 person allowed' };
        }

        const det = detections[0];
        const score = det.detection.score;
        const box = det.detection.box;
        const pts = det.landmarks.positions;

        // Strict human face anatomy validation (blocks cups, bottles, hands, walls)
        const minScore = allowTurn ? 0.48 : 0.60;
        if (score < minScore) {
            return { ok: false, code: 'LOW_CONFIDENCE', message: 'Hold steady so your face is clearly visible' };
        }

        const aspect = box.width / Math.max(1, box.height);
        if (aspect < 0.50 || aspect > 1.50) {
            return { ok: false, code: 'INVALID_GEOMETRY', message: 'Keep your full face upright inside the frame' };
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
            eyeDist < box.width * 0.18 ||
            eyeDist > box.width * 0.74 ||
            noseTip.y <= eyeMid.y + eyeDist * 0.08 ||
            mouthCenter.y <= noseTip.y + eyeDist * 0.06
        ) {
            return { ok: false, code: 'INVALID_FACE', message: 'No valid human face detected' };
        }

        // Brightness check
        const brightness = this.computeFaceBrightness(box);
        if (brightness < 28) {
            return { ok: false, code: 'TOO_DARK', message: 'Too dark — move to a brighter area' };
        }
        if (brightness > 248) {
            return { ok: false, code: 'TOO_BRIGHT', message: 'Too much glare — adjust lighting' };
        }

        // Oval / Circle size & position validation
        const guide = this.getGuideMetrics();
        const widthRatio = box.width / Math.max(1, guide.rx * 2);
        const heightRatio = box.height / Math.max(1, guide.ry * 2);

        if (widthRatio < 0.36 || heightRatio < 0.30) {
            return { ok: false, code: 'TOO_FAR', message: 'Move closer to the camera' };
        }
        if (widthRatio > 1.28 || heightRatio > 1.22) {
            return { ok: false, code: 'TOO_CLOSE', message: 'Move slightly back from the camera' };
        }

        const faceCx = (box.x + box.width / 2) * 0.55 + noseTip.x * 0.45;
        const faceCy = (box.y + box.height / 2) * 0.55 + noseTip.y * 0.45;
        const dx = (faceCx - guide.cx) / Math.max(1, guide.rx);
        const dy = (faceCy - guide.cy) / Math.max(1, guide.ry);
        const ellipseDist = Math.hypot(dx, dy);
        const maxDist = allowTurn ? 0.64 : 0.46;

        if (ellipseDist > maxDist) {
            let hint = 'Center your face inside the circle';
            if (Math.abs(dx) >= Math.abs(dy)) {
                hint = dx < 0 ? 'Move slightly RIGHT into the frame' : 'Move slightly LEFT into the frame';
            } else {
                hint = dy < 0 ? 'Move slightly DOWN into the frame' : 'Move slightly UP into the frame';
            }
            return { ok: false, code: 'OFF_CENTER', message: hint };
        }

        // Fast, responsive combined head yaw (nose-to-eyes + jaw symmetry)
        // Mirrored canvas: turning head LEFT => yaw < 0; turning head RIGHT => yaw > 0
        const noseOffset = (noseTip.x - eyeMid.x) / Math.max(1, eyeDist);
        const dLeft = Math.max(1, noseTip.x - jawLeft.x);
        const dRight = Math.max(1, jawRight.x - noseTip.x);
        const jawYaw = (dLeft - dRight) / (dLeft + dRight);
        const yaw = (noseOffset * 0.62) + (jawYaw * 0.38);

        const rollDeg = Math.abs(Math.atan2(rightEyeCenter.y - leftEyeCenter.y, rightEyeCenter.x - leftEyeCenter.x) * (180 / Math.PI));
        const ear = (this.computeEAR(leftEyePts) + this.computeEAR(rightEyePts)) / 2.0;
        const mar = this.computeMAR(pts);

        return {
            ok: true,
            code: 'VALID',
            score,
            box,
            yaw,
            rollDeg,
            ear,
            mar,
            descriptor: det.descriptor ? Array.from(det.descriptor) : null
        };
    },

    /**
     * FAST OPAY-STYLE DYNAMIC VERIFICATION:
     * Executes server-issued randomized challenges (e.g. ['turn_right', 'blink'] or ['turn_left', 'open_mouth'])
     * Total time: ~3 to 6 seconds!
     */
    verify: async function(challenges, onSuccess, onFail, onStepChange = null) {
        const dynamicSteps = (Array.isArray(challenges) && challenges.length > 0) ? challenges : ['turn_left', 'blink'];
        const allSteps = ['center_initial', ...dynamicSteps, 'center_final'];

        this.isRunning = true;
        const startTime = Date.now();
        const STEP_TIMEOUT_MS = 18000;

        let stepIdx = 0;
        let stepStartTime = Date.now();
        let holdFrames = 0;

        let baselineEAR = 0.29;
        let earSamples = [];
        let baselineDescriptor = null;

        let eyesClosed = false;
        const metrics = {
            left_yaw: 0,
            right_yaw: 0,
            blink_count: 0,
            max_mar: 0
        };

        const finalDescriptors = [];
        let finalImage = null;
        const stepsCompleted = [];

        const stepPrompts = {
            center_initial: 'Position your face in the circle',
            turn_left: 'Turn your head slightly LEFT',
            turn_right: 'Turn your head slightly RIGHT',
            blink: 'Blink your eyes naturally',
            open_mouth: 'Open your mouth slightly',
            center_final: 'Look straight — verifying...'
        };

        const notify = (activeStep, pct) => {
            this.setRingProgress(pct);
            if (typeof onStepChange === 'function') {
                onStepChange(activeStep, { completed: [...stepsCompleted], percent: pct });
            }
        };

        notify(allSteps[0], 5);

        try {
            while (this.isRunning && stepIdx < allSteps.length) {
                const currentStep = allSteps[stepIdx];
                const elapsed = Date.now() - stepStartTime;
                const remainingSec = Math.max(0, Math.ceil((STEP_TIMEOUT_MS - elapsed) / 1000));

                if (elapsed > STEP_TIMEOUT_MS) {
                    this.isRunning = false;
                    this.setOvalState('error');
                    if (typeof onFail === 'function') {
                        onFail(`Timed out waiting for "${stepPrompts[currentStep]}". Please try again.`);
                    }
                    return;
                }

                const allowTurn = (currentStep === 'turn_left' || currentStep === 'turn_right');
                // Only run heavy 128-D descriptor on the 2nd initial center frame and final capture frames!
                const needDescriptor = (currentStep === 'center_final') || (currentStep === 'center_initial' && holdFrames === 1);

                const res = await this.analyzeCurrentFrame(allowTurn, needDescriptor);

                if (!res.ok) {
                    holdFrames = 0;
                    eyesClosed = false;
                    this.setOvalState('error');
                    this.updateInstruction(res.message);
                    this.updateStatusBadge(`${remainingSec}s`, 'bg-danger');
                    await this.sleep(60);
                    continue;
                }

                const basePct = Math.round((stepIdx / allSteps.length) * 100);

                if (currentStep === 'center_initial') {
                    if (Math.abs(res.yaw) > 0.16 || res.rollDeg > 16) {
                        holdFrames = 0;
                        this.setOvalState('warning');
                        this.updateInstruction('Look straight at the camera');
                        this.updateStatusBadge('Look Straight', 'bg-warning text-dark');
                    } else {
                        holdFrames++;
                        earSamples.push(res.ear);
                        if (res.descriptor) baselineDescriptor = res.descriptor;
                        this.setOvalState('success');
                        this.updateInstruction('Face locked!');

                        if (holdFrames >= 2) {
                            baselineEAR = earSamples.reduce((a, b) => a + b, 0) / earSamples.length;
                            stepsCompleted.push('center_initial');
                            stepIdx++;
                            stepStartTime = Date.now();
                            holdFrames = 0;
                            eyesClosed = false;
                            notify(allSteps[stepIdx], Math.round((stepIdx / allSteps.length) * 100));
                            this.updateInstruction(stepPrompts[allSteps[stepIdx]]);
                        }
                    }
                } else if (currentStep === 'turn_left') {
                    if (res.yaw <= -0.145) {
                        holdFrames++;
                        metrics.left_yaw = Math.min(metrics.left_yaw, res.yaw);
                        this.setOvalState('success');
                        this.updateInstruction('Great! Left turn verified');
                        this.updateStatusBadge('Left OK', 'bg-success');

                        if (holdFrames >= 2) {
                            stepsCompleted.push('turn_left');
                            stepIdx++;
                            stepStartTime = Date.now();
                            holdFrames = 0;
                            notify(allSteps[stepIdx], Math.round((stepIdx / allSteps.length) * 100));
                            this.updateInstruction(stepPrompts[allSteps[stepIdx]]);
                        }
                    } else if (res.yaw >= 0.16) {
                        holdFrames = 0;
                        this.setOvalState('warning');
                        this.updateInstruction('Turn to the LEFT (opposite side)');
                        this.updateStatusBadge(`Turn LEFT (${remainingSec}s)`, 'bg-warning text-dark');
                    } else {
                        holdFrames = 0;
                        this.setOvalState('active');
                        this.updateInstruction('Turn your head slightly LEFT');
                        this.updateStatusBadge(`Turn LEFT (${remainingSec}s)`, 'bg-primary');
                    }
                } else if (currentStep === 'turn_right') {
                    if (res.yaw >= 0.145) {
                        holdFrames++;
                        metrics.right_yaw = Math.max(metrics.right_yaw, res.yaw);
                        this.setOvalState('success');
                        this.updateInstruction('Great! Right turn verified');
                        this.updateStatusBadge('Right OK', 'bg-success');

                        if (holdFrames >= 2) {
                            stepsCompleted.push('turn_right');
                            stepIdx++;
                            stepStartTime = Date.now();
                            holdFrames = 0;
                            notify(allSteps[stepIdx], Math.round((stepIdx / allSteps.length) * 100));
                            this.updateInstruction(stepPrompts[allSteps[stepIdx]]);
                        }
                    } else if (res.yaw <= -0.16) {
                        holdFrames = 0;
                        this.setOvalState('warning');
                        this.updateInstruction('Turn to the RIGHT (opposite side)');
                        this.updateStatusBadge(`Turn RIGHT (${remainingSec}s)`, 'bg-warning text-dark');
                    } else {
                        holdFrames = 0;
                        this.setOvalState('active');
                        this.updateInstruction('Turn your head slightly RIGHT');
                        this.updateStatusBadge(`Turn RIGHT (${remainingSec}s)`, 'bg-primary');
                    }
                } else if (currentStep === 'blink') {
                    if (Math.abs(res.yaw) > 0.22) {
                        this.setOvalState('warning');
                        this.updateInstruction('Look straight and blink your eyes');
                        this.updateStatusBadge(`Look Straight (${remainingSec}s)`, 'bg-warning text-dark');
                    } else {
                        const closeThresh = Math.min(0.25, Math.max(0.16, baselineEAR * 0.82));
                        const openThresh = Math.min(0.27, Math.max(0.18, baselineEAR * 0.88));

                        if (!eyesClosed && res.ear < closeThresh) {
                            eyesClosed = true;
                            this.setOvalState('success');
                            this.updateInstruction('Blink detected...');
                        } else if (eyesClosed && res.ear >= openThresh) {
                            eyesClosed = false;
                            metrics.blink_count++;
                            this.setOvalState('success');
                            this.updateInstruction('Blink verified!');
                            this.updateStatusBadge('Blink OK', 'bg-success');

                            stepsCompleted.push('blink');
                            stepIdx++;
                            stepStartTime = Date.now();
                            holdFrames = 0;
                            notify(allSteps[stepIdx], Math.round((stepIdx / allSteps.length) * 100));
                            this.updateInstruction(stepPrompts[allSteps[stepIdx]]);
                        } else {
                            this.setOvalState('active');
                            this.updateInstruction('Blink your eyes naturally');
                            this.updateStatusBadge(`Blink (${remainingSec}s)`, 'bg-primary');
                        }
                    }
                } else if (currentStep === 'open_mouth') {
                    if (Math.abs(res.yaw) > 0.22) {
                        this.setOvalState('warning');
                        this.updateInstruction('Look straight and open your mouth slightly');
                        this.updateStatusBadge(`Look Straight (${remainingSec}s)`, 'bg-warning text-dark');
                    } else if (res.mar >= 0.27) {
                        holdFrames++;
                        metrics.max_mar = Math.max(metrics.max_mar, res.mar);
                        this.setOvalState('success');
                        this.updateInstruction('Great! Mouth movement verified');
                        this.updateStatusBadge('Verified OK', 'bg-success');

                        if (holdFrames >= 2) {
                            stepsCompleted.push('open_mouth');
                            stepIdx++;
                            stepStartTime = Date.now();
                            holdFrames = 0;
                            notify(allSteps[stepIdx], Math.round((stepIdx / allSteps.length) * 100));
                            this.updateInstruction(stepPrompts[allSteps[stepIdx]]);
                        }
                    } else {
                        holdFrames = 0;
                        this.setOvalState('active');
                        this.updateInstruction('Open your mouth slightly');
                        this.updateStatusBadge(`Open Mouth (${remainingSec}s)`, 'bg-primary');
                    }
                } else if (currentStep === 'center_final') {
                    if (Math.abs(res.yaw) > 0.22 || res.rollDeg > 20) {
                        this.setOvalState('warning');
                        this.updateInstruction('Look straight to finish verification...');
                        this.updateStatusBadge('Look Straight', 'bg-warning text-dark');
                    } else if (res.descriptor) {
                        // Only block glaring mid-session face swap (> 0.68 on norm ~1.33 descriptors)
                        if (baselineDescriptor && this.descriptorDistance(baselineDescriptor, res.descriptor) > 0.68) {
                            this.isRunning = false;
                            this.setOvalState('error');
                            if (typeof onFail === 'function') {
                                onFail('Different face detected during verification. Access denied.');
                            }
                            return;
                        }

                        finalDescriptors.push(res.descriptor);
                        if (!finalImage) {
                            finalImage = this.captureSharpFrame();
                        }
                        this.setOvalState('success');
                        const pct = Math.min(98, basePct + Math.round((finalDescriptors.length / 2) * (100 - basePct)));
                        this.setRingProgress(pct);
                        this.updateInstruction('Matching your face...');
                        this.updateStatusBadge('Matching...', 'bg-success');

                        if (finalDescriptors.length >= 2) {
                            stepsCompleted.push('center_final');
                            notify('done', 100);
                            this.isRunning = false;

                            const payloadDescriptors = baselineDescriptor
                                ? [baselineDescriptor, ...finalDescriptors]
                                : finalDescriptors;

                            const livenessProof = {
                                passed: true,
                                steps_completed: stepsCompleted,
                                oval_validated: true,
                                metrics: {
                                    left_yaw: Number(metrics.left_yaw.toFixed(3)),
                                    right_yaw: Number(metrics.right_yaw.toFixed(3)),
                                    blink_count: metrics.blink_count,
                                    max_mar: Number(metrics.max_mar.toFixed(3))
                                },
                                duration_ms: Date.now() - startTime
                            };

                            if (typeof onSuccess === 'function') {
                                onSuccess({
                                    image: finalImage,
                                    descriptors: payloadDescriptors,
                                    liveness_proof: livenessProof
                                });
                            }
                            return;
                        }
                    }
                }

                await this.sleep(60);
            }
        } catch (err) {
            console.error('Verification error:', err);
            this.isRunning = false;
            if (typeof onFail === 'function') {
                onFail('Facial verification encountered an error. Please try again.');
            }
        }
    },

    /**
     * FAST OPAY-STYLE ENROLLMENT (~4–6 seconds total):
     * 1) Center face -> captures 3 sharp frontal 128-D embeddings + HD profile photo
     * 2) 1 randomized live challenge (turn_left / turn_right / blink / open_mouth) -> proves live person
     * 3) Return straight -> captures 2 more frontal 128-D embeddings (5 total clean frontal embeddings!)
     */
    enroll: async function(challenges, progressBarSelector, progressTextSelector, onSuccess, onFail, onStepChange = null) {
        const progressBar = document.querySelector(progressBarSelector);
        const progressText = document.querySelector(progressTextSelector);
        const dynamicSteps = (Array.isArray(challenges) && challenges.length > 0) ? challenges : ['blink'];
        const allSteps = ['center_initial', ...dynamicSteps, 'center_final'];

        this.isRunning = true;
        const startTime = Date.now();
        const STEP_TIMEOUT_MS = 20000;

        let stepIdx = 0;
        let stepStartTime = Date.now();
        let holdFrames = 0;
        let baselineEAR = 0.29;
        let earSamples = [];
        let eyesClosed = false;

        const metrics = { left_yaw: 0, right_yaw: 0, blink_count: 0, max_mar: 0 };
        const descriptors = [];
        const images = [];
        const stepsCompleted = [];

        const stepPrompts = {
            center_initial: 'Position your face inside the circle',
            turn_left: 'Turn your head slightly LEFT',
            turn_right: 'Turn your head slightly RIGHT',
            blink: 'Blink your eyes naturally',
            open_mouth: 'Open your mouth slightly',
            center_final: 'Look straight to save your face...'
        };

        const updateProgress = (pct, label) => {
            this.setRingProgress(pct);
            if (progressBar) progressBar.style.width = `${pct}%`;
            if (progressText && label) progressText.innerText = label;
        };

        const notify = (activeStep, pct) => {
            updateProgress(pct);
            if (typeof onStepChange === 'function') {
                onStepChange(activeStep, { completed: [...stepsCompleted], percent: pct });
            }
        };

        if (progressBar) progressBar.className = 'progress-bar bg-primary';
        updateProgress(5, 'Align your face inside the circle...');
        notify(allSteps[0], 5);

        try {
            while (this.isRunning && stepIdx < allSteps.length) {
                const currentStep = allSteps[stepIdx];
                const elapsed = Date.now() - stepStartTime;
                const remainingSec = Math.max(0, Math.ceil((STEP_TIMEOUT_MS - elapsed) / 1000));

                if (elapsed > STEP_TIMEOUT_MS) {
                    this.isRunning = false;
                    this.setOvalState('error');
                    if (typeof onFail === 'function') {
                        onFail(`Enrollment timed out on "${stepPrompts[currentStep]}". Please try again.`);
                    }
                    return;
                }

                const allowTurn = (currentStep === 'turn_left' || currentStep === 'turn_right');
                // Extract 128-D embeddings ONLY on frontal steps (sharpest template & fastest tracking!)
                const needDescriptor = (currentStep === 'center_initial' || currentStep === 'center_final');

                const res = await this.analyzeCurrentFrame(allowTurn, needDescriptor);

                if (!res.ok) {
                    holdFrames = 0;
                    eyesClosed = false;
                    this.setOvalState('error');
                    this.updateInstruction(res.message);
                    this.updateStatusBadge(`${remainingSec}s`, 'bg-danger');
                    await this.sleep(65);
                    continue;
                }

                if (currentStep === 'center_initial') {
                    if (Math.abs(res.yaw) > 0.16 || res.rollDeg > 16) {
                        this.setOvalState('warning');
                        this.updateInstruction('Look straight into the camera');
                        this.updateStatusBadge('Look Straight', 'bg-warning text-dark');
                    } else if (res.descriptor) {
                        if (descriptors.length > 0 && this.descriptorDistance(descriptors[0], res.descriptor) > 0.52) {
                            this.setOvalState('error');
                            this.updateInstruction('Only one person may enroll');
                            await this.sleep(200);
                            continue;
                        }
                        descriptors.push(res.descriptor);
                        earSamples.push(res.ear);
                        if (images.length === 0) {
                            const snap = this.captureSharpFrame();
                            if (snap) images.push(snap);
                        }
                        holdFrames++;
                        const pct = Math.round((holdFrames / 3) * 40);
                        this.setOvalState('success');
                        this.updateInstruction('Hold steady — capturing face...');
                        this.updateStatusBadge(`${pct}%`, 'bg-success');
                        updateProgress(pct, `Capturing frontal biometric signature (${descriptors.length}/5)...`);

                        if (holdFrames >= 3) {
                            baselineEAR = earSamples.reduce((a, b) => a + b, 0) / earSamples.length;
                            stepsCompleted.push('center_initial');
                            stepIdx++;
                            stepStartTime = Date.now();
                            holdFrames = 0;
                            eyesClosed = false;
                            notify(allSteps[stepIdx], 45);
                            this.updateInstruction(stepPrompts[allSteps[stepIdx]]);
                        }
                    }
                } else if (currentStep === 'turn_left') {
                    if (res.yaw <= -0.145) {
                        holdFrames++;
                        metrics.left_yaw = Math.min(metrics.left_yaw, res.yaw);
                        this.setOvalState('success');
                        this.updateInstruction('Left turn confirmed!');
                        this.updateStatusBadge('Left OK', 'bg-success');
                        if (holdFrames >= 2) {
                            stepsCompleted.push('turn_left');
                            stepIdx++;
                            stepStartTime = Date.now();
                            holdFrames = 0;
                            notify(allSteps[stepIdx], 72);
                            this.updateInstruction(stepPrompts[allSteps[stepIdx]]);
                        }
                    } else {
                        holdFrames = 0;
                        this.setOvalState(res.yaw >= 0.16 ? 'warning' : 'active');
                        this.updateInstruction(res.yaw >= 0.16 ? 'Turn to the LEFT (opposite side)' : 'Turn your head slightly LEFT');
                        this.updateStatusBadge(`Turn LEFT (${remainingSec}s)`, 'bg-primary');
                    }
                } else if (currentStep === 'turn_right') {
                    if (res.yaw >= 0.145) {
                        holdFrames++;
                        metrics.right_yaw = Math.max(metrics.right_yaw, res.yaw);
                        this.setOvalState('success');
                        this.updateInstruction('Right turn confirmed!');
                        this.updateStatusBadge('Right OK', 'bg-success');
                        if (holdFrames >= 2) {
                            stepsCompleted.push('turn_right');
                            stepIdx++;
                            stepStartTime = Date.now();
                            holdFrames = 0;
                            notify(allSteps[stepIdx], 72);
                            this.updateInstruction(stepPrompts[allSteps[stepIdx]]);
                        }
                    } else {
                        holdFrames = 0;
                        this.setOvalState(res.yaw <= -0.16 ? 'warning' : 'active');
                        this.updateInstruction(res.yaw <= -0.16 ? 'Turn to the RIGHT (opposite side)' : 'Turn your head slightly RIGHT');
                        this.updateStatusBadge(`Turn RIGHT (${remainingSec}s)`, 'bg-primary');
                    }
                } else if (currentStep === 'blink') {
                    const closeThresh = Math.min(0.25, Math.max(0.16, baselineEAR * 0.82));
                    const openThresh = Math.min(0.27, Math.max(0.18, baselineEAR * 0.88));
                    if (!eyesClosed && res.ear < closeThresh) {
                        eyesClosed = true;
                        this.setOvalState('success');
                        this.updateInstruction('Blink detected...');
                    } else if (eyesClosed && res.ear >= openThresh) {
                        eyesClosed = false;
                        metrics.blink_count++;
                        this.setOvalState('success');
                        this.updateInstruction('Blink confirmed!');
                        this.updateStatusBadge('Blink OK', 'bg-success');
                        stepsCompleted.push('blink');
                        stepIdx++;
                        stepStartTime = Date.now();
                        holdFrames = 0;
                        notify(allSteps[stepIdx], 72);
                        this.updateInstruction(stepPrompts[allSteps[stepIdx]]);
                    } else {
                        this.setOvalState('active');
                        this.updateInstruction('Blink your eyes naturally');
                        this.updateStatusBadge(`Blink (${remainingSec}s)`, 'bg-primary');
                    }
                } else if (currentStep === 'open_mouth') {
                    if (res.mar >= 0.27) {
                        holdFrames++;
                        metrics.max_mar = Math.max(metrics.max_mar, res.mar);
                        this.setOvalState('success');
                        this.updateInstruction('Mouth movement confirmed!');
                        this.updateStatusBadge('OK', 'bg-success');
                        if (holdFrames >= 2) {
                            stepsCompleted.push('open_mouth');
                            stepIdx++;
                            stepStartTime = Date.now();
                            holdFrames = 0;
                            notify(allSteps[stepIdx], 72);
                            this.updateInstruction(stepPrompts[allSteps[stepIdx]]);
                        }
                    } else {
                        holdFrames = 0;
                        this.setOvalState('active');
                        this.updateInstruction('Open your mouth slightly');
                        this.updateStatusBadge(`Open Mouth (${remainingSec}s)`, 'bg-primary');
                    }
                } else if (currentStep === 'center_final') {
                    if (Math.abs(res.yaw) > 0.16 || res.rollDeg > 16) {
                        this.setOvalState('warning');
                        this.updateInstruction('Look straight to finalize...');
                        this.updateStatusBadge('Look Straight', 'bg-warning text-dark');
                    } else if (res.descriptor) {
                        if (descriptors.length > 0 && this.descriptorDistance(descriptors[0], res.descriptor) > 0.52) {
                            this.isRunning = false;
                            this.setOvalState('error');
                            if (typeof onFail === 'function') {
                                onFail('Face identity changed during enrollment. Please try again.');
                            }
                            return;
                        }
                        descriptors.push(res.descriptor);
                        holdFrames++;
                        const pct = 72 + Math.round((holdFrames / 2) * 28);
                        this.setOvalState('success');
                        this.updateInstruction('Saving biometric face template...');
                        this.updateStatusBadge(`${Math.min(100, pct)}%`, 'bg-success');
                        updateProgress(Math.min(100, pct), `Finalizing template (${descriptors.length}/5)...`);

                        if (holdFrames >= 2) {
                            stepsCompleted.push('center_final');
                            notify('done', 100);
                            this.isRunning = false;
                            if (progressBar) progressBar.className = 'progress-bar bg-success progress-bar-striped progress-bar-animated';

                            const livenessProof = {
                                passed: true,
                                steps_completed: stepsCompleted,
                                oval_validated: true,
                                metrics: {
                                    left_yaw: Number(metrics.left_yaw.toFixed(3)),
                                    right_yaw: Number(metrics.right_yaw.toFixed(3)),
                                    blink_count: metrics.blink_count,
                                    max_mar: Number(metrics.max_mar.toFixed(3))
                                },
                                duration_ms: Date.now() - startTime
                            };

                            if (typeof onSuccess === 'function') {
                                onSuccess({
                                    images: images,
                                    descriptors: descriptors,
                                    liveness_proof: livenessProof
                                });
                            }
                            return;
                        }
                    }
                }

                await this.sleep(65);
            }
        } catch (err) {
            console.error('Enrollment error:', err);
            this.isRunning = false;
            if (typeof onFail === 'function') {
                onFail('Enrollment encountered an error. Please try again.');
            }
        }
    },

    setOvalState: function(state) {
        if (!this.guideElement) return;
        this.guideElement.className = 'opay-face-ring' + (state ? ' ' + state : '');
    },

    setRingProgress: function(percent) {
        if (!this.ringProgressElement) return;
        const clamped = Math.max(0, Math.min(100, percent));
        const circumference = 2 * Math.PI * 46; // r = 46 on viewBox 0 0 100 100
        const offset = circumference - (clamped / 100) * circumference;
        this.ringProgressElement.style.strokeDasharray = `${circumference}`;
        this.ringProgressElement.style.strokeDashoffset = `${offset}`;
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
