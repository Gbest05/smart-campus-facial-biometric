<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\User;
use App\Models\StudentProfile;
use App\Models\Faculty;
use App\Models\Department;
use App\Models\AuditLog;
use App\Helpers\Validator;

class AuthController extends Controller {

    // Displays the login view
    public function showLogin() {
        // Auto login with remember-me cookie if valid
        if ($this->checkRememberMe()) {
            $this->redirect('/dashboard');
        }
        $this->view('auth/login', ['title' => 'Login | Smart Campus']);
    }

    // Handles the login form submission
    public function login() {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = isset($_POST['remember']);

        $userModel = new User();

        // 1. Basic Validation
        if (empty($email) || empty($password)) {
            Session::setFlash('error', 'All fields are required.');
            $this->redirect('/login');
        }

        // 2. IP & Account Brute Force Check (Rate Limiting)
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        if ($this->isBruteForceLocked($ip, $email)) {
            AuditLog::log(null, 'LOGIN_LOCKED', "Brute force block for IP {$ip} / Email {$email}");
            Session::setFlash('error', 'Too many failed login attempts. Please try again after 15 minutes.');
            $this->redirect('/login');
        }

        // 3. Authenticate User
        $user = $userModel->findByEmail($email);
        if (!$user || !password_verify($password, $user['password_hash'])) {
            $this->recordFailedAttempt($ip, $email);
            AuditLog::log(null, 'LOGIN_FAILED', "Failed login attempt for email: {$email}");
            Session::setFlash('error', 'Invalid email or password.');
            $this->redirect('/login');
        }

        // 4. Check Status
        if ($user['status'] !== 'active') {
            AuditLog::log($user['id'], 'LOGIN_SUSPENDED', "Attempted login on suspended account");
            Session::setFlash('error', 'Your account has been suspended. Please contact the administrator.');
            $this->redirect('/login');
        }

        // Clear failed attempts
        $this->clearFailedAttempts($ip, $email);

        // 5. Establish Session
        Session::set('user_id', $user['id']);
        Session::set('user_role', $user['role']);
        Session::set('user_email', $user['email']);

        // Check if student face is enrolled (must have a real stored face_embedding in DB)
        if ($user['role'] === 'student') {
            $profileModel = new StudentProfile();
            $profile = $profileModel->findByUserId($user['id']);
            Session::set('student_name', $profile['full_name'] ?? 'Student');
            $hasRealTemplate = !empty($profile['face_enrolled']) && !empty($profile['face_embedding']);
            if (!empty($profile['face_enrolled']) && empty($profile['face_embedding'])) {
                // Legacy mock enrollment had no real biometric vector — force re-enrollment
                $profileModel->clearFaceEmbedding($user['id']);
            }
            Session::set('face_enrolled', $hasRealTemplate ? 1 : 0);
            Session::remove('face_verified'); // Require face verify for this session
        }

        // 6. Handle Remember Me
        if ($remember) {
            $token = bin2hex(random_bytes(32));
            $userModel->updateRememberToken($user['id'], $token);
            // Cookie valid for 30 days
            setcookie('remember_me', $token, time() + (86400 * 30), "/", "", false, true);
        }

        AuditLog::log($user['id'], 'LOGIN_SUCCESS', "User logged in successfully");

        // 7. Route redirect
        $this->redirect('/dashboard');
    }

    // Displays the student registration form
    public function showRegister() {
        $facultyModel = new Faculty();
        $departmentModel = new Department();

        $faculties = $facultyModel->all('name ASC');
        $departments = $departmentModel->allWithFaculty();

        $this->view('auth/register', [
            'title' => 'Register | Smart Campus',
            'faculties' => $faculties,
            'departments' => $departments
        ]);
    }

    // Handles the student registration submission
    public function register() {
        $fullName = trim($_POST['full_name'] ?? '');
        $matricNumber = trim($_POST['matric_number'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone_number'] ?? '');
        $facultyId = $_POST['faculty_id'] ?? '';
        $departmentId = $_POST['department_id'] ?? '';
        $programme = trim($_POST['programme'] ?? '');
        $level = $_POST['level'] ?? '';
        $password = $_POST['password'] ?? '';

        // 1. Validation
        $requiredFields = ['full_name', 'matric_number', 'email', 'phone_number', 'faculty_id', 'department_id', 'level', 'password'];
        $missing = Validator::required($requiredFields, $_POST);
        
        if (count($missing) > 0) {
            Session::setFlash('error', 'All fields are required. Missing: ' . implode(', ', $missing));
            $this->redirect('/register');
        }

        if (!Validator::email($email)) {
            Session::setFlash('error', 'Invalid email address.');
            $this->redirect('/register');
        }

        if (!Validator::phone($phone)) {
            Session::setFlash('error', 'Invalid phone number format.');
            $this->redirect('/register');
        }

        if (!Validator::password($password)) {
            Session::setFlash('error', 'Password must be at least 6 characters and contain both letters and numbers.');
            $this->redirect('/register');
        }

        $userModel = new User();
        $profileModel = new StudentProfile();
        $deptModel = new Department();

        // 2. Check if email exists
        if ($userModel->findByEmail($email)) {
            Session::setFlash('error', 'Email address is already registered.');
            $this->redirect('/register');
        }

        // 3. Check if matric exists
        if ($profileModel->findByMatricNumber($matricNumber)) {
            Session::setFlash('error', 'Matriculation number is already registered.');
            $this->redirect('/register');
        }

        // Fetch department to auto-populate Programme column
        $dept = $deptModel->find($departmentId);
        $programme = $dept ? "B.Sc. " . $dept['name'] : 'B.Sc. Student';

        // 4. Create database records inside transaction
        $db = \App\Core\Database::getInstance()->getConnection();
        
        try {
            $db->beginTransaction();

            // Insert into Users table
            $userId = $userModel->create([
                'email' => $email,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'role' => 'student',
                'status' => 'active'
            ]);

            // Insert into Student Profiles table
            $profileModel->create([
                'user_id' => $userId,
                'full_name' => $fullName,
                'matric_number' => $matricNumber,
                'faculty_id' => $facultyId,
                'department_id' => $departmentId,
                'programme' => $programme,
                'level' => $level,
                'phone_number' => $phone,
                'face_enrolled' => 0
            ]);

            $db->commit();

            AuditLog::log($userId, 'REGISTER_SUCCESS', "Student registered matric {$matricNumber}");
            
            // Set sessions and log in automatically
            Session::set('user_id', $userId);
            Session::set('user_role', 'student');
            Session::set('user_email', $email);
            Session::set('student_name', $fullName);
            Session::set('face_enrolled', 0);

            // Redirect automatically to face enrollment view
            Session::setFlash('success', 'Registration complete. Please enroll your face to activate your dashboard.');
            $this->redirect('/student/enroll');

        } catch (\Exception $e) {
            $db->rollBack();
            error_log("Student registration rollback: " . $e->getMessage());
            Session::setFlash('error', 'Failed to register account due to database error.');
            $this->redirect('/register');
        }
    }

    // Handles redirection routing depending on the session user role
    public function dashboard() {
        $role = Session::get('user_role');
        if ($role === 'admin') {
            $this->redirect('/admin/dashboard');
        } elseif ($role === 'student') {
            $this->redirect('/student/dashboard');
        } else {
            $this->redirect('/logout');
        }
    }

    // Displays the forgot password view
    public function showForgot() {
        $this->view('auth/forgot', ['title' => 'Forgot Password | Smart Campus']);
    }

    // Process request for reset password link
    public function forgot() {
        $email = trim($_POST['email'] ?? '');
        if (empty($email) || !Validator::email($email)) {
            Session::setFlash('error', 'Please provide a valid email address.');
            $this->redirect('/forgot-password');
        }

        $userModel = new User();
        $user = $userModel->findByEmail($email);

        if ($user) {
            // Generate reset token valid for 1 hour
            $token = bin2hex(random_bytes(32));
            $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            $userModel->setPasswordResetToken($email, $token, $expiry);
            AuditLog::log($user['id'], 'PASSWORD_RESET_REQUESTED', "Reset token generated");

            // Mock Email sending in logger/file
            $resetLink = APP_URL . "/reset-password/" . $token;
            \App\Helpers\Logger::info("PASSWORD RESET LINK FOR {$email}: {$resetLink}", 'auth.log');
        }

        // To prevent account harvesting, always show success toast
        Session::setFlash('success', 'If the email exists, a password reset link has been dispatched to your inbox (check logs/auth.log for link).');
        $this->redirect('/forgot-password');
    }

    // Displays password reset view
    public function showReset($token) {
        $userModel = new User();
        $user = $userModel->findByResetToken($token);

        if (!$user) {
            Session::setFlash('error', 'Invalid or expired password reset link.');
            $this->redirect('/login');
        }

        $this->view('auth/reset', [
            'title' => 'Reset Password | Smart Campus',
            'token' => $token
        ]);
    }

    // Performs password reset
    public function reset($token) {
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (empty($password) || $password !== $confirm) {
            Session::setFlash('error', 'Passwords do not match.');
            $this->redirect("/reset-password/{$token}");
        }

        if (!Validator::password($password)) {
            Session::setFlash('error', 'Password must be at least 6 characters and contain letters and numbers.');
            $this->redirect("/reset-password/{$token}");
        }

        $userModel = new User();
        $user = $userModel->findByResetToken($token);

        if (!$user) {
            Session::setFlash('error', 'Invalid or expired password reset link.');
            $this->redirect('/login');
        }

        $userModel->resetPassword($user['id'], password_hash($password, PASSWORD_BCRYPT));
        AuditLog::log($user['id'], 'PASSWORD_RESET_SUCCESS', "Password reset completed via token");

        Session::setFlash('success', 'Password reset successful. Please log in.');
        $this->redirect('/login');
    }

    // Destroys user session and logs them out
    public function logout() {
        $userId = Session::get('user_id');
        AuditLog::log($userId, 'LOGOUT', "User logged out");

        // Clear remember-me cookie and tokens
        if (isset($_COOKIE['remember_me'])) {
            if ($userId) {
                $userModel = new User();
                $userModel->updateRememberToken($userId, null);
            }
            setcookie('remember_me', '', time() - 3600, "/");
        }

        Session::destroy();
        $this->redirect('/login');
    }

    // Checks remember me cookie and automatically logs in
    private function checkRememberMe() {
        if (isset($_COOKIE['remember_me']) && !Session::has('user_id')) {
            $token = $_COOKIE['remember_me'];
            $userModel = new User();
            $user = $userModel->findByRememberToken($token);
            
            if ($user && $user['status'] === 'active') {
                Session::set('user_id', $user['id']);
                Session::set('user_role', $user['role']);
                Session::set('user_email', $user['email']);
                
                if ($user['role'] === 'student') {
                    $profileModel = new StudentProfile();
                    $profile = $profileModel->findByUserId($user['id']);
                    Session::set('student_name', $profile['full_name'] ?? 'Student');
                    $hasRealTemplate = !empty($profile['face_enrolled']) && !empty($profile['face_embedding']);
                    if (!empty($profile['face_enrolled']) && empty($profile['face_embedding'])) {
                        $profileModel->clearFaceEmbedding($user['id']);
                    }
                    Session::set('face_enrolled', $hasRealTemplate ? 1 : 0);
                    Session::remove('face_verified');
                }
                AuditLog::log($user['id'], 'REMEMBER_ME_LOGIN', "Automatic login via cookie");
                return true;
            }
        }
        return false;
    }

    // Verifies if login attempts have triggered brute force limits (max 5 fails in 15 mins)
    private function isBruteForceLocked($ip, $email) {
        $db = \App\Core\Database::getInstance()->getConnection();
        $checkTime = date('Y-m-d H:i:s', strtotime('-15 minutes'));
        
        $sql = "SELECT COUNT(*) FROM failed_attempts 
                WHERE (ip_address = :ip OR email = :email) 
                AND attempted_at > :check_time";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            'ip' => $ip,
            'email' => $email,
            'check_time' => $checkTime
        ]);
        return $stmt->fetchColumn() >= 5;
    }

    // Logs a failed login attempt
    private function recordFailedAttempt($ip, $email) {
        $db = \App\Core\Database::getInstance()->getConnection();
        $sql = "INSERT INTO failed_attempts (ip_address, email, attempted_at) VALUES (?, ?, ?)";
        $stmt = $db->prepare($sql);
        $stmt->execute([$ip, $email, date('Y-m-d H:i:s')]);
    }

    // Clears failed attempts upon successful login
    private function clearFailedAttempts($ip, $email) {
        $db = \App\Core\Database::getInstance()->getConnection();
        $sql = "DELETE FROM failed_attempts WHERE ip_address = ? OR email = ?";
        $stmt = $db->prepare($sql);
        $stmt->execute([$ip, $email]);
    }
}
