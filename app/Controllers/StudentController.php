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
        // Redirect if already enrolled
        if (Session::get('face_enrolled') == 1) {
            Session::setFlash('info', 'Your face is already enrolled.');
            $this->redirect('/dashboard');
        }

        $this->view('student/enroll', [
            'title' => 'Facial Enrollment | Smart Campus'
        ]);
    }

    // Handles AJAX request to enroll face images
    public function enroll() {
        // Read raw JSON post body
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true);
        
        $userId = Session::get('user_id');
        $images = $data['images'] ?? [];

        if (empty($images) || !is_array($images) || count($images) < 10) {
            return $this->json([
                'success' => false,
                'message' => 'Please provide at least 10 biometric images.'
            ], 400);
        }

        // Bridge to Python FastAPI
        $response = CurlHelper::post('/register-face', [
            'user_id' => (string)$userId,
            'images' => $images
        ]);

        if (isset($response['success']) && $response['success'] === true) {
            // Save first face image frame locally for profile display
            if (!empty($images[0])) {
                $base64 = $images[0];
                if (strpos($base64, ',') !== false) {
                    $base64 = explode(',', $base64)[1];
                }
                $destDir = ROOT_PATH . '/public/face_images';
                if (!file_exists($destDir)) {
                    mkdir($destDir, 0777, true);
                }
                file_put_contents($destDir . '/enrolled_' . $userId . '.jpg', base64_decode($base64));
            }

            // Update enrollment status in DB
            $profileModel = new StudentProfile();
            $profileModel->updateFaceEnrolledStatus($userId, 1);
            
            // Sync status to current session
            Session::set('face_enrolled', 1);
            AuditLog::log($userId, 'FACE_ENROLLED', "Facial biometrics enrolled with {$response['saved_frames']} frames.");

            return $this->json([
                'success' => true,
                'message' => 'Facial biometrics enrolled successfully!'
            ]);
        }

        $errMessage = $response['detail']['message'] ?? ($response['error'] ?? 'Enrollment failed.');
        $errors = $response['detail']['errors'] ?? [];

        return $this->json([
            'success' => false,
            'message' => $errMessage,
            'errors' => $errors
        ], 400);
    }

    // Displays the face verification gateway
    public function showVerify() {
        // Ensure student has enrolled face first
        if (Session::get('face_enrolled') == 0) {
            Session::setFlash('warning', 'Please enroll your face before attempting verification.');
            $this->redirect('/student/enroll');
        }

        // Redirect if already verified
        if (Session::get('face_verified') === true) {
            $this->redirect('/dashboard');
        }

        $this->view('student/verify', [
            'title' => 'Facial Verification | Smart Campus'
        ]);
    }

    // Handles AJAX request to verify live facial frame
    public function verify() {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true);
        
        $userId = Session::get('user_id');
        $image = $data['image'] ?? '';
        $mockMatch = $data['mock_match'] ?? 'success';

        if (empty($image)) {
            return $this->json(['success' => false, 'message' => 'Image frame is required.'], 400);
        }

        // Send check request to Python FastAPI
        $response = CurlHelper::post('/verify-face', [
            'user_id' => (string)$userId,
            'image' => $image,
            'mock_match' => $mockMatch
        ]);

        $logModel = new VerificationLog();

        // 1. Check if verification succeeded
        if (isset($response['verified']) && $response['verified'] === true) {
            $score = $response['score'] ?? 0.0;
            
            // Set session verification
            Session::set('face_verified', true);
            
            // Log verification in DB
            $logModel->logVerification($userId, $score, 'success');
            
            AuditLog::log($userId, 'FACE_VERIFY_SUCCESS', "Face verified with score: " . round($score, 2));

            return $this->json([
                'success' => true,
                'message' => 'Verification successful! Redirecting...',
                'score' => $score
            ]);
        }

        // 2. Verification failed or liveness reject
        $score = $response['score'] ?? 0.0;
        $reason = $response['reason'] ?? ($response['error'] ?? 'Biometric matching failed.');

        // Save verification failure snapshot to disk for audit
        $photoName = 'failed_' . $userId . '_' . time() . '.jpg';
        $photoPath = '/public/uploads/failed_snaps/' . $photoName;
        $absolutePath = ROOT_PATH . $photoPath;
        
        // Ensure failed snaps directory exists
        $failedSnapsDir = dirname($absolutePath);
        if (!file_exists($failedSnapsDir)) {
            mkdir($failedSnapsDir, 0777, true);
        }

        // Save image file
        if (strpos($image, ',') !== false) {
            $base64 = explode(',', $image)[1];
        } else {
            $base64 = $image;
        }
        file_put_contents($absolutePath, base64_decode($base64));

        // Save verification failure log
        $logModel->logVerification($userId, $score, 'failed', $photoPath);
        AuditLog::log($userId, 'FACE_VERIFY_FAILED', "Face verification failed. Reason: {$reason}");

        return $this->json([
            'success' => false,
            'message' => $reason,
            'score' => $score
        ], 400);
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
