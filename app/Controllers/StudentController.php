<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\StudentProfile;
use App\Models\VerificationLog;
use App\Models\Announcement;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\Faculty;
use App\Models\Department;
use App\Models\Setting;
use App\Helpers\BiometricHelper;
use App\Helpers\CurlHelper;
use App\Helpers\Validator;

class StudentController extends Controller {

    // Displays the student dashboard
    public function dashboard() {
        $userId = Session::get('user_id');
        
        $profileModel = new StudentProfile();
        $logModel = new VerificationLog();
        $announcementModel = new Announcement();
        
        $profile = $profileModel->getProfileWithDetails($userId);
        
        // Fetch last verification attempt
        $logs = $logModel->getLogsForUser($userId);
        $lastLogin = !empty($logs) ? $logs[0] : null;

        // Fetch announcements
        $announcements = $announcementModel->getLatest(5);

        // Fetch verification statistics for this student
        $successCount = 0;
        $failedCount = 0;
        foreach ($logs as $l) {
            if ($l['status'] === 'success') $successCount++;
            else $failedCount++;
        }

        $this->view('student/dashboard', [
            'title' => 'Student Dashboard | Smart Campus',
            'profile' => $profile,
            'lastLogin' => $lastLogin,
            'announcements' => $announcements,
            'stats' => [
                'total' => count($logs),
                'success' => $successCount,
                'failed' => $failedCount
            ]
        ]);
    }

    // Displays the face biometric enrollment UI
    public function showEnroll() {
        $userId = Session::get('user_id');
        $profileModel = new StudentProfile();
        $hasEmbedding = $profileModel->getFaceEmbedding($userId) !== null;

        // Redirect only if truly enrolled with a real database embedding
        if (Session::get('face_enrolled') == 1 && $hasEmbedding) {
            Session::setFlash('info', 'Your face is already enrolled.');
            $this->redirect('/dashboard');
        }

        if (!$hasEmbedding) {
            Session::set('face_enrolled', 0);
        }

        // Issue a fresh randomized 1-step active liveness challenge for enrollment
        $enrollChallenges = BiometricHelper::generateChallenges(1);
        Session::set('enroll_challenges', $enrollChallenges);

        $this->view('student/enroll', [
            'title' => 'Facial Enrollment | Smart Campus',
            'challenges' => $enrollChallenges
        ]);
    }

    // Handles AJAX request to enroll verified 128-D face descriptors and profile image
    public function enroll() {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true);

        $userId = Session::get('user_id');
        $images = $data['images'] ?? [];
        $descriptors = $data['descriptors'] ?? [];
        $livenessProof = $data['liveness_proof'] ?? null;

        // 1. Validate active liveness & oval compliance against server-issued enrollment challenge
        $expectedChallenges = Session::get('enroll_challenges');
        if (!is_array($expectedChallenges) || empty($expectedChallenges)) {
            return $this->json([
                'success' => false,
                'message' => 'Enrollment liveness session expired. Please refresh and try again.'
            ], 400);
        }

        $livenessCheck = BiometricHelper::validateLivenessProof($livenessProof, $expectedChallenges);
        if (!$livenessCheck['valid']) {
            // Rotate challenge on failure so next retry gets a fresh random movement
            $nextChallenges = BiometricHelper::generateChallenges(1);
            Session::set('enroll_challenges', $nextChallenges);
            return $this->json([
                'success' => false,
                'message' => $livenessCheck['reason'],
                'next_challenges' => $nextChallenges
            ], 400);
        }

        // 2. Validate and aggregate 128-D neural facial descriptors
        if (!is_array($descriptors) || count($descriptors) < 4) {
            return $this->json([
                'success' => false,
                'message' => 'Insufficient facial biometric samples detected. Please keep your face centered inside the oval.'
            ], 400);
        }

        $templateResult = BiometricHelper::buildEnrollmentTemplate($descriptors);
        if (!$templateResult['valid']) {
            return $this->json([
                'success' => false,
                'message' => $templateResult['error']
            ], 400);
        }

        // 3. Save enrolled 128-D biometric template directly in SQLite database
        $templatePayload = [
            'version' => 'faceapi_resnet_128_v2',
            'enrolled_at' => date('c'),
            'sample_count' => count($descriptors),
            'avg' => $templateResult['avg'],
            'samples' => $templateResult['samples']
        ];

        $profileModel = new StudentProfile();
        $saved = $profileModel->saveFaceEmbedding($userId, json_encode($templatePayload));

        if (!$saved) {
            return $this->json([
                'success' => false,
                'message' => 'Failed to save biometric template to database.'
            ], 500);
        }

        // 4. Save clean frontal face snapshot for Student Dashboard display
        if (!empty($images[0]) && is_string($images[0])) {
            $base64 = $images[0];
            if (strpos($base64, ',') !== false) {
                $base64 = explode(',', $base64)[1];
            }
            $decodedImg = base64_decode($base64, true);
            if ($decodedImg !== false) {
                $destDir = ROOT_PATH . '/public/face_images';
                if (!file_exists($destDir)) {
                    mkdir($destDir, 0777, true);
                }
                file_put_contents($destDir . '/enrolled_' . $userId . '.jpg', $decodedImg);
            }
        }

        // 5. Optional sync with Python FastAPI if explicitly configured
        if (defined('PYTHON_API_URL') && !empty(PYTHON_API_URL) && is_array($images) && count($images) > 0) {
            CurlHelper::post('/register-face', [
                'user_id' => (string)$userId,
                'images' => $images
            ]);
        }

        // Sync status to current session (user must verify to enter dashboard)
        Session::remove('enroll_challenges');
        Session::set('face_enrolled', 1);
        Session::remove('face_verified');
        AuditLog::log($userId, 'FACE_ENROLLED', "Enrolled 128-D biometric face template ({$templatePayload['sample_count']} validated samples).");

        return $this->json([
            'success' => true,
            'message' => 'Facial biometric template registered and stored securely!'
        ]);
    }

    // Displays the face verification gateway with freshly randomized challenges
    public function showVerify() {
        $userId = Session::get('user_id');
        $profileModel = new StudentProfile();
        $hasEmbedding = $profileModel->getFaceEmbedding($userId) !== null;

        // Ensure student has a real enrolled face embedding in DB
        if (Session::get('face_enrolled') == 0 || !$hasEmbedding) {
            if (!$hasEmbedding) {
                $profileModel->clearFaceEmbedding($userId);
                Session::set('face_enrolled', 0);
                Session::setFlash('warning', 'Please enroll your face to save your biometric template before verifying.');
            } else {
                Session::setFlash('warning', 'Please enroll your face before attempting verification.');
            }
            $this->redirect('/student/enroll');
        }

        // Redirect if already verified
        if (Session::get('face_verified') === true) {
            $this->redirect('/dashboard');
        }

        // Issue a fresh randomized 2-step active liveness sequence for this verification attempt
        $verifyChallenges = BiometricHelper::generateChallenges(2);
        Session::set('verify_challenges', $verifyChallenges);

        $this->view('student/verify', [
            'title' => 'Facial Verification | Smart Campus',
            'challenges' => $verifyChallenges
        ]);
    }

    // Issues a fresh randomized liveness challenge sequence for retry attempts
    public function newChallenge() {
        $mode = $_GET['mode'] ?? 'verify';
        $count = ($mode === 'enroll') ? 1 : 2;
        $challenges = BiometricHelper::generateChallenges($count);
        Session::set($mode === 'enroll' ? 'enroll_challenges' : 'verify_challenges', $challenges);

        $meta = [];
        foreach ($challenges as $c) {
            $meta[$c] = BiometricHelper::getChallengeMeta($c);
        }

        return $this->json([
            'success' => true,
            'challenges' => $challenges,
            'meta' => $meta
        ]);
    }

    // Handles AJAX request to strictly verify active liveness + 128-D face match against DB
    public function verify() {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true);

        $userId = Session::get('user_id');
        $image = $data['image'] ?? '';
        $descriptors = $data['descriptors'] ?? [];
        $livenessProof = $data['liveness_proof'] ?? null;

        // Ensure session stays unverified unless every single check passes
        Session::remove('face_verified');

        $profileModel = new StudentProfile();
        $logModel = new VerificationLog();

        // Rotate challenges immediately so every retry gets a new random sequence
        $expectedChallenges = Session::get('verify_challenges');
        $nextChallenges = BiometricHelper::generateChallenges(2);
        Session::set('verify_challenges', $nextChallenges);

        // Helper to save failure snapshot & log
        $recordFailure = function($reason, $score = 0.0, $extra = []) use ($userId, $image, $logModel, $nextChallenges) {
            $photoPath = null;
            if (!empty($image) && is_string($image)) {
                $photoName = 'failed_' . $userId . '_' . time() . '.jpg';
                $photoPath = '/public/uploads/failed_snaps/' . $photoName;
                $absolutePath = ROOT_PATH . $photoPath;
                $failedSnapsDir = dirname($absolutePath);
                if (!file_exists($failedSnapsDir)) {
                    mkdir($failedSnapsDir, 0777, true);
                }
                $base64 = (strpos($image, ',') !== false) ? explode(',', $image)[1] : $image;
                $decoded = base64_decode($base64, true);
                if ($decoded !== false) {
                    file_put_contents($absolutePath, $decoded);
                }
            }

            $logModel->logVerification($userId, $score, 'failed', $photoPath);
            AuditLog::log($userId, 'FACE_VERIFY_FAILED', "Face verification denied. Reason: {$reason}");

            return $this->json(array_merge([
                'success' => false,
                'message' => $reason,
                'score' => $score,
                'next_challenges' => $nextChallenges
            ], $extra), 400);
        };

        // 1. Verify stored enrolled template exists in SQLite for THIS logged-in user
        $storedTemplate = $profileModel->getFaceEmbedding($userId);
        if ($storedTemplate === null) {
            $profileModel->clearFaceEmbedding($userId);
            Session::set('face_enrolled', 0);
            return $recordFailure(
                'No enrolled biometric template found for your account. Please enroll your face first.',
                0.0,
                ['require_enroll' => true]
            );
        }

        // 2. Enforce strict server-issued randomized liveness proof
        if (!is_array($expectedChallenges) || empty($expectedChallenges)) {
            return $recordFailure('Verification session expired. Please retry.', 0.0);
        }

        $livenessCheck = BiometricHelper::validateLivenessProof($livenessProof, $expectedChallenges);
        if (!$livenessCheck['valid']) {
            return $recordFailure($livenessCheck['reason'], 0.0);
        }

        // 3. Validate live facial descriptors were extracted
        if (!is_array($descriptors) || count($descriptors) < 1) {
            return $recordFailure('No valid face descriptor detected. Ensure a real human face is centered inside the oval.', 0.0);
        }

        // 4. Load admin-configured similarity threshold (default 0.60 => strict Euclidean distance <= 0.48)
        $settingModel = new Setting();
        $threshold = (float)$settingModel->get('verification_threshold', defined('DEFAULT_THRESHOLD') ? DEFAULT_THRESHOLD : 0.60);

        // 5. Perform real 1:1 128-D neural embedding comparison against enrolled student face
        $match = BiometricHelper::verifyAgainstTemplate($descriptors, $storedTemplate, $threshold);

        if ($match['verified'] === true) {
            $score = $match['score'];
            $distance = $match['distance'];
            $pct = round($score * 100, 1);

            // Grant session access ONLY after randomized liveness + biometric identity match
            Session::remove('verify_challenges');
            Session::set('face_verified', true);

            $logModel->logVerification($userId, $score, 'success');
            AuditLog::log($userId, 'FACE_VERIFY_SUCCESS', "Face verified against enrolled template (Score: {$pct}%, Distance: {$distance}).");

            return $this->json([
                'success' => true,
                'message' => "Identity verified! Biometric match confidence: {$pct}%.",
                'score' => $score,
                'distance' => $distance
            ]);
        }

        // 6. Biometric mismatch — deny login and log intruder snapshot
        return $recordFailure(
            $match['reason'] ?? 'Biometric verification failed: Face does not match the registered student.',
            $match['score'] ?? 0.0,
            ['distance' => $match['distance'] ?? 1.0]
        );
    }

    // Displays verification history log page
    public function history() {
        $userId = Session::get('user_id');
        $logModel = new VerificationLog();
        $logs = $logModel->getLogsForUser($userId);

        $this->view('student/history', [
            'title' => 'Verification History | Smart Campus',
            'logs' => $logs
        ]);
    }

    // Displays student profile editing page
    public function profile() {
        $userId = Session::get('user_id');
        $profileModel = new StudentProfile();
        $profile = $profileModel->getProfileWithDetails($userId);

        $facultyModel = new Faculty();
        $departmentModel = new Department();

        $faculties = $facultyModel->all('name ASC');
        $departments = $departmentModel->allWithFaculty();

        $this->view('student/profile', [
            'title' => 'My Profile | Smart Campus',
            'profile' => $profile,
            'faculties' => $faculties,
            'departments' => $departments
        ]);
    }

    // Handles profile update POST requests
    public function updateProfile() {
        $userId = Session::get('user_id');
        
        $fullName = trim($_POST['full_name'] ?? '');
        $phone = trim($_POST['phone_number'] ?? '');
        $facultyId = $_POST['faculty_id'] ?? '';
        $departmentId = $_POST['department_id'] ?? '';
        $programme = trim($_POST['programme'] ?? '');
        $level = $_POST['level'] ?? '';
        $password = $_POST['password'] ?? '';

        // Validate basic fields
        if (empty($fullName) || empty($phone) || empty($programme) || empty($level)) {
            Session::setFlash('error', 'All profile fields are required.');
            $this->redirect('/student/profile');
        }

        if (!Validator::phone($phone)) {
            Session::setFlash('error', 'Invalid phone number format.');
            $this->redirect('/student/profile');
        }

        $profileModel = new StudentProfile();
        $userModel = new User();

        $db = \App\Core\Database::getInstance()->getConnection();
        
        try {
            $db->beginTransaction();

            // Update student profile data
            $profile = $profileModel->findByUserId($userId);
            $profileModel->update($profile['id'], [
                'full_name' => $fullName,
                'phone_number' => $phone,
                'faculty_id' => $facultyId,
                'department_id' => $departmentId,
                'programme' => $programme,
                'level' => $level
            ]);

            // Sync updated name to current session
            Session::set('student_name', $fullName);

            // Optional Password update
            if (!empty($password)) {
                if (!Validator::password($password)) {
                    throw new \Exception('Password must be at least 6 characters and contain letters and numbers.');
                }
                $userModel->update($userId, [
                    'password_hash' => password_hash($password, PASSWORD_BCRYPT)
                ]);
                AuditLog::log($userId, 'PASSWORD_CHANGE', "User updated profile password");
            }

            $db->commit();
            AuditLog::log($userId, 'PROFILE_UPDATE', "User updated profile contact details");
            Session::setFlash('success', 'Profile updated successfully.');
            
        } catch (\Exception $e) {
            $db->rollBack();
            Session::setFlash('error', 'Failed to update profile: ' . $e->getMessage());
        }

        $this->redirect('/student/profile');
    }
}
