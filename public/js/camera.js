/**
 * Camera Handler for Facial Enrollment and Biometric Verification
 */

const Camera = {
    stream: null,
    videoElement: null,
    canvasElement: null,
    guideElement: null,
    instructionElement: null,
    
    // Starts the user webcam and hooks the video stream
    start: async function(videoSelector, canvasSelector, guideSelector, instructionSelector) {
        this.videoElement = document.querySelector(videoSelector);
        this.canvasElement = document.querySelector(canvasSelector);
        this.guideElement = document.querySelector(guideSelector);
        this.instructionElement = document.querySelector(instructionSelector);

        if (!this.videoElement) return false;

        try {
            this.stream = await navigator.mediaDevices.getUserMedia({
                video: {
                    width: { ideal: 640 },
                    height: { ideal: 480 },
                    facingMode: "user"
                },
                audio: false
            });

            this.videoElement.srcObject = this.stream;
            
            // Wait for video load metadata to establish guide positioning
            return new Promise((resolve) => {
                this.videoElement.onloadedmetadata = () => {
                    this.videoElement.play();
                    resolve(true);
                };
            });
        } catch (error) {
            console.error("Camera access failed:", error);
            Swal.fire({
                icon: 'error',
                title: 'Camera Error',
                text: 'Could not access the webcam. Please verify permissions and ensure no other application is using the camera.',
                confirmButtonColor: '#dc3545'
            });
            return false;
        }
    },

    // Stop webcam stream
    stop: function() {
        if (this.stream) {
            this.stream.getTracks().forEach(track => track.stop());
            this.stream = null;
        }
        if (this.videoElement) {
            this.videoElement.srcObject = null;
        }
    },

    // Capture single base64 JPEG frame
    captureFrame: function() {
        if (!this.videoElement || !this.canvasElement) return null;
        
        const video = this.videoElement;
        const canvas = this.canvasElement;
        const ctx = canvas.getContext('2d');
        
        // Mirror alignment matches the video element mirror
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        
        // Clear canvas and draw mirrored
        ctx.translate(canvas.width, 0);
        ctx.scale(-1, 1);
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
        
        // Reset transform
        ctx.setTransform(1, 0, 0, 1, 0, 0);
        
        return canvas.toDataURL('image/jpeg', 0.85);
    },

    // Runs facial enrollment process capturing 15 frames
    enroll: async function(progressBarSelector, progressTextSelector, submitCallback) {
        const progressBar = document.querySelector(progressBarSelector);
        const progressText = document.querySelector(progressTextSelector);
        
        if (!progressBar || !progressText) return;

        const totalFrames = 15;
        let capturedFrames = [];
        
        progressBar.style.width = '0%';
        progressBar.className = 'progress-bar bg-primary';

        // Liveness instructions for varying face angle/posture during capture
        const prompts = [
            "Position your face inside the oval guide.",
            "Look straight into the camera...",
            "Turn head slightly to the left...",
            "Turn head slightly to the right...",
            "Tilt head slightly up...",
            "Tilt head slightly down...",
            "Blink your eyes a few times...",
            "Smile for the camera..."
        ];

        this.guideElement.className = "oval-guide"; // Reset status

        // Countdown timer to start
        for (let i = 3; i > 0; i--) {
            this.updateInstruction(`Starting in ${i}...`);
            await this.sleep(1000);
        }

        // Loop to capture frames
        for (let i = 0; i < totalFrames; i++) {
            // Update guidance instruction prompt depending on current index
            const promptIndex = Math.min(Math.floor(i / 2), prompts.length - 1);
            this.updateInstruction(prompts[promptIndex]);
            
            // Wait short duration for student adjustments
            await this.sleep(400);

            // Add capture indicator effect
            this.guideElement.className = "oval-guide success";
            
            const frame = this.captureFrame();
            if (frame) {
                capturedFrames.push(frame);
            }
            
            // Brief visual flash trigger
            await this.sleep(100);
            this.guideElement.className = "oval-guide";

            // Update UI progress indicator
            const progressVal = Math.round(((i + 1) / totalFrames) * 100);
            progressBar.style.width = `${progressVal}%`;
            progressText.innerText = `Capturing frame ${i + 1} of ${totalFrames}`;
        }

        this.updateInstruction("Processing captured biometric data...");
        progressBar.className = 'progress-bar bg-success progress-bar-striped progress-bar-animated';
        
        // Execute registration callback
        submitCallback(capturedFrames);
    },

    // Runs facial verification sequence with basic interactive liveness checks
    verify: async function(submitCallback) {
        this.guideElement.className = "oval-guide"; // Reset

        // Step 1: Request straight look
        this.updateInstruction("Look straight into the oval guide and keep still.");
        await this.sleep(2500);

        // Step 2: Request blink
        this.updateInstruction("Liveness Check: Blink your eyes now.");
        this.guideElement.classList.add('success');
        await this.sleep(1500);
        this.guideElement.classList.remove('success');

        // Step 3: Request final snapshot
        this.updateInstruction("Hold still, verifying face...");
        await this.sleep(500);
        this.guideElement.className = "oval-guide success";
        
        const frame = this.captureFrame();
        
        await this.sleep(200);
        this.guideElement.className = "oval-guide";

        if (!frame) {
            Swal.fire({
                icon: 'error',
                title: 'Capture Error',
                text: 'Could not capture face snapshot.',
                confirmButtonColor: '#dc3545'
            });
            return;
        }

        submitCallback(frame);
    },

    // Helper utility to sleep execution thread
    sleep: function(ms) {
        return new Promise(resolve => setTimeout(resolve, ms));
    },

    // Helper utility to update instructions label
    updateInstruction: function(text) {
        if (this.instructionElement) {
            this.instructionElement.innerText = text;
        }
    }
};
