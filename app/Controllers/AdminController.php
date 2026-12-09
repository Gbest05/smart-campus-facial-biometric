<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\User;
use App\Models\StudentProfile;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\VerificationLog;
use App\Models\Announcement;
use App\Models\Setting;
use App\Models\AuditLog;
use App\Helpers\Validator;
use App\Helpers\CurlHelper;
use PDO;

class AdminController extends Controller {

    // Displays the Admin Dashboard overview
    public function dashboard() {
        $db = \App\Core\Database::getInstance()->getConnection();

        // 1. Statistics Cards Data
        $stats = [];
        $stats['total_students'] = $db->query("SELECT COUNT(*) FROM student_profiles")->fetchColumn();
        $stats['verified_students'] = $db->query("SELECT COUNT(*) FROM student_profiles WHERE face_enrolled = 1")->fetchColumn();
        
        $stats['failed_verifications'] = $db->query("SELECT COUNT(*) FROM verification_logs WHERE status = 'failed'")->fetchColumn();
        
        $today = date('Y-m-d');
        $stats['today_verifications'] = $db->query("SELECT COUNT(*) FROM verification_logs WHERE date = '$today'")->fetchColumn();
        $stats['total_departments'] = $db->query("SELECT COUNT(*) FROM departments")->fetchColumn();

        // 2. Recent Activities
        $recentVerifications = $db->query("
            SELECT vl.*, sp.full_name, sp.matric_number 
            FROM verification_logs vl
            JOIN student_profiles sp ON vl.user_id = sp.user_id
            ORDER BY vl.date DESC, vl.time DESC
            LIMIT 5
        ")->fetchAll();

        $recentAudits = $db->query("
            SELECT al.*, u.email 
            FROM audit_logs al
            LEFT JOIN users u ON al.user_id = u.id
            ORDER BY al.created_at DESC
            LIMIT 5
        ")->fetchAll();

        // 3. Chart Aggregations
        // A. Verification success/fail rates
        $rates = $db->query("SELECT status, COUNT(*) as count FROM verification_logs GROUP BY status")->fetchAll();
        $chartRates = ['success' => 0, 'failed' => 0];
        foreach ($rates as $r) {
            if ($r['status'] === 'success') $chartRates['success'] = (int)$r['count'];
            else $chartRates['failed'] = (int)$r['count'];
        }

        // B. Daily logs for last 7 days
        $sevenDaysAgo = date('Y-m-d', strtotime('-6 days'));
        $daily = $db->query("
            SELECT date, 
                   SUM(CASE WHEN status='success' THEN 1 ELSE 0 END) as success,
                   SUM(CASE WHEN status='failed' THEN 1 ELSE 0 END) as failed
            FROM verification_logs
            WHERE date >= '$sevenDaysAgo'
            GROUP BY date
            ORDER BY date ASC
        ")->fetchAll();

        $chartDaily = ['dates' => [], 'success' => [], 'failed' => []];
        // Populate dates to ensure structure
        for ($i = 6; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-$i days"));
            $chartDaily['dates'][] = date('D (j M)', strtotime($d));
            
            // Find matches in SQL
            $matched = false;
            foreach ($daily as $dayRow) {
                if ($dayRow['date'] === $d) {
                    $chartDaily['success'][] = (int)$dayRow['success'];
                    $chartDaily['failed'][] = (int)$dayRow['failed'];
                    $matched = true;
                    break;
                }
            }
            if (!$matched) {
                $chartDaily['success'][] = 0;
                $chartDaily['failed'][] = 0;
            }
        }

        // C. Department distributions
        $deptDistribution = $db->query("
            SELECT d.code, COUNT(sp.id) as count 
            FROM departments d
            LEFT JOIN student_profiles sp ON d.id = sp.department_id
            GROUP BY d.id
            ORDER BY count DESC
            LIMIT 5
        ")->fetchAll();

        // D. Monthly logs
        $monthly = $db->query("
            SELECT strftime('%Y-%m', date) as month, COUNT(*) as count 
            FROM verification_logs 
            GROUP BY month 
            ORDER BY month ASC
            LIMIT 6
        ")->fetchAll();
        
        $chartMonthly = ['months' => [], 'counts' => []];
        foreach ($monthly as $m) {
            $chartMonthly['months'][] = date('F Y', strtotime($m['month'] . '-01'));
            $chartMonthly['counts'][] = (int)$m['count'];
        }

        $this->view('admin/dashboard', [
            'title' => 'Admin Dashboard | Smart Campus',
            'stats' => $stats,
            'recentVerifications' => $recentVerifications,
            'recentAudits' => $recentAudits,
            'chartRates' => $chartRates,
            'chartDaily' => $chartDaily,
            'deptDistribution' => $deptDistribution,
            'chartMonthly' => $chartMonthly
        ]);
    }

    // Displays Student records list with AJAX search/filtering endpoints
    public function students() {
        $facultyModel = new Faculty();
        $departmentModel = new Department();

        $faculties = $facultyModel->all('name ASC');
        $departments = $departmentModel->allWithFaculty();

        // Check if AJAX request
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
            $db = \App\Core\Database::getInstance()->getConnection();
            
            $search = $_GET['search'] ?? '';
            $facultyId = $_GET['faculty_id'] ?? '';
            $departmentId = $_GET['department_id'] ?? '';
            $status = $_GET['status'] ?? '';
            $level = $_GET['level'] ?? '';

            $sql = "SELECT sp.*, u.email, u.status, f.name as faculty_name, d.name as department_name 
                    FROM student_profiles sp
                    JOIN users u ON sp.user_id = u.id
                    JOIN faculties f ON sp.faculty_id = f.id
                    JOIN departments d ON sp.department_id = d.id";
            
            $where = [];
            $params = [];

            if (!empty($search)) {
                $where[] = "(sp.full_name LIKE :search OR sp.matric_number LIKE :search OR u.email LIKE :search)";
                $params['search'] = "%$search%";
            }
            if (!empty($facultyId)) {
                $where[] = "sp.faculty_id = :fac_id";
                $params['fac_id'] = $facultyId;
            }
            if (!empty($departmentId)) {
                $where[] = "sp.department_id = :dept_id";
                $params['dept_id'] = $departmentId;
            }
            if (!empty($status)) {
                $where[] = "u.status = :status";
                $params['status'] = $status;
            }
            if (!empty($level)) {
                $where[] = "sp.level = :level";
                $params['level'] = $level;
            }

            if (count($where) > 0) {
                $sql .= " WHERE " . implode(" AND ", $where);
            }

            $sql .= " ORDER BY sp.full_name ASC";
            
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            $studentsList = $stmt->fetchAll();
            
            return $this->json(['success' => true, 'students' => $studentsList]);
        }

        $this->view('admin/students', [
            'title' => 'Student Management | Smart Campus',
            'faculties' => $faculties,
            'departments' => $departments
        ]);
    }

    // Adds a student profile manually
    public function addStudent() {
        $fullName = trim($_POST['full_name'] ?? '');
        $matricNumber = trim($_POST['matric_number'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone_number'] ?? '');
        $facultyId = $_POST['faculty_id'] ?? '';
        $departmentId = $_POST['department_id'] ?? '';
        $programme = trim($_POST['programme'] ?? '');
        $level = $_POST['level'] ?? '';
        $password = $_POST['password'] ?? '';

        // Validation
        if (empty($fullName) || empty($matricNumber) || empty($email) || empty($phone) || empty($facultyId) || empty($departmentId) || empty($programme) || empty($level) || empty($password)) {
            Session::setFlash('error', 'All fields are required.');
            $this->redirect('/admin/students');
        }

        $userModel = new User();
        $profileModel = new StudentProfile();

        if ($userModel->findByEmail($email)) {
            Session::setFlash('error', 'Email already exists.');
            $this->redirect('/admin/students');
        }

        if ($profileModel->findByMatricNumber($matricNumber)) {
            Session::setFlash('error', 'Matric number already exists.');
            $this->redirect('/admin/students');
        }

        $db = \App\Core\Database::getInstance()->getConnection();
        try {
            $db->beginTransaction();

            $userId = $userModel->create([
                'email' => $email,
                'password_hash' => password_hash($password, PASSWORD_BCRYPT),
                'role' => 'student',
                'status' => 'active'
            ]);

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
            AuditLog::log(Session::get('user_id'), 'MANUAL_STUDENT_ADD', "Manually registered student: {$matricNumber}");
            Session::setFlash('success', 'Student profile created successfully.');
        } catch (\Exception $e) {
            $db->rollBack();
            Session::setFlash('error', 'Database write error: ' . $e->getMessage());
        }

        $this->redirect('/admin/students');
    }

    // Edits a student profile manually
    public function editStudent($id) {
        $fullName = trim($_POST['full_name'] ?? '');
        $phone = trim($_POST['phone_number'] ?? '');
        $facultyId = $_POST['faculty_id'] ?? '';
        $departmentId = $_POST['department_id'] ?? '';
        $programme = trim($_POST['programme'] ?? '');
        $level = $_POST['level'] ?? '';
        $password = $_POST['password'] ?? '';

        if (empty($fullName) || empty($phone) || empty($facultyId) || empty($departmentId) || empty($programme) || empty($level)) {
            Session::setFlash('error', 'All fields are required.');
            $this->redirect('/admin/students');
        }

        $profileModel = new StudentProfile();
        $userModel = new User();

        $profile = $profileModel->find($id);
        if (!$profile) {
            Session::setFlash('error', 'Student profile record not found.');
            $this->redirect('/admin/students');
        }

        $db = \App\Core\Database::getInstance()->getConnection();
        try {
            $db->beginTransaction();

            $profileModel->update($id, [
                'full_name' => $fullName,
                'phone_number' => $phone,
                'faculty_id' => $facultyId,
                'department_id' => $departmentId,
                'programme' => $programme,
                'level' => $level
            ]);

            if (!empty($password)) {
                $userModel->update($profile['user_id'], [
                    'password_hash' => password_hash($password, PASSWORD_BCRYPT)
                ]);
            }

            $db->commit();
            AuditLog::log(Session::get('user_id'), 'MANUAL_STUDENT_EDIT', "Manually edited student profile ID: {$id}");
            Session::setFlash('success', 'Student profile updated successfully.');
        } catch (\Exception $e) {
            $db->rollBack();
            Session::setFlash('error', 'Database write error: ' . $e->getMessage());
        }

        $this->redirect('/admin/students');
    }

    // Toggles a student account status (suspends/activates)
    public function toggleStudentStatus($id) {
        $userModel = new User();
        $user = $userModel->find($id);

        if (!$user) {
            return $this->json(['success' => false, 'message' => 'User not found.'], 404);
        }

        $newStatus = $user['status'] === 'active' ? 'suspended' : 'active';
        $userModel->update($id, ['status' => $newStatus]);
        
        AuditLog::log(Session::get('user_id'), 'USER_STATUS_TOGGLE', "Set user {$user['email']} status to {$newStatus}");
        
        return $this->json([
            'success' => true, 
            'message' => "Student profile has been " . ($newStatus === 'active' ? 'activated.' : 'suspended.'),
            'status' => $newStatus
        ]);
    }

    // Deletes a student account & biometric embedding file
    public function deleteStudent($id) {
        $userModel = new User();
        $user = $userModel->find($id);

        if (!$user) {
            Session::setFlash('error', 'User record not found.');
            $this->redirect('/admin/students');
        }

        // Remove local enrolled face image if present
        $enrolledImg = ROOT_PATH . '/public/face_images/enrolled_' . $id . '.jpg';
        if (file_exists($enrolledImg)) {
            @unlink($enrolledImg);
        }

        // Call Python API to delete face embedding from filesystem if configured
        if (defined('PYTHON_API_URL') && !empty(PYTHON_API_URL)) {
            CurlHelper::post('/delete-face', ['user_id' => (string)$id]);
        }

        // SQLite Cascade will automatically clean up student_profiles & verification_logs
        $userModel->delete($id);

        AuditLog::log(Session::get('user_id'), 'STUDENT_DELETE', "Deleted student account: {$user['email']}");
        Session::setFlash('success', 'Student record and biometric files deleted.');
        
        $this->redirect('/admin/students');
    }

    // Handles Announcements creation POST requests
    public function addAnnouncement() {
        $title = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');

        if (empty($title) || empty($content)) {
            Session::setFlash('error', 'Title and content are required.');
            $this->redirect('/admin/dashboard');
        }

        $annModel = new Announcement();
        $annModel->create([
            'title' => $title,
            'content' => $content,
            'created_by' => Session::get('user_id')
        ]);

        AuditLog::log(Session::get('user_id'), 'ANNOUNCEMENT_ADD', "Created announcement: {$title}");
        Session::setFlash('success', 'Announcement published.');
        
        $this->redirect('/admin/dashboard');
    }

    // Displays Faculties and Departments Management Grid
    public function departments() {
        $facultyModel = new Faculty();
        $departmentModel = new Department();

        $faculties = $facultyModel->all('name ASC');
        $departments = $departmentModel->allWithFaculty();

        $this->view('admin/departments', [
            'title' => 'Departments CRUD | Smart Campus',
            'faculties' => $faculties,
            'departments' => $departments
        ]);
    }

    // Adds a department CRUD operation
    public function addDepartment() {
        $name = trim($_POST['name'] ?? '');
        $code = strtoupper(trim($_POST['code'] ?? ''));
        $facultyId = $_POST['faculty_id'] ?? '';

        if (empty($name) || empty($code) || empty($facultyId)) {
            Session::setFlash('error', 'All fields are required.');
            $this->redirect('/admin/departments');
        }

        $deptModel = new Department();
        if ($deptModel->findByCode($code)) {
            Session::setFlash('error', 'Department code already exists.');
            $this->redirect('/admin/departments');
        }

        $deptModel->create([
            'name' => $name,
            'code' => $code,
            'faculty_id' => $facultyId
        ]);

        AuditLog::log(Session::get('user_id'), 'DEPARTMENT_ADD', "Added department code: {$code}");
        Session::setFlash('success', 'Department created successfully.');
        $this->redirect('/admin/departments');
    }

    // Deletes a department CRUD
    public function deleteDepartment($id) {
        $deptModel = new Department();
        $deptModel->delete($id);

        AuditLog::log(Session::get('user_id'), 'DEPARTMENT_DELETE', "Deleted department ID: {$id}");
        Session::setFlash('success', 'Department deleted successfully.');
        $this->redirect('/admin/departments');
    }

    // CRUD: Displays and manages Faculties
    public function faculties() {
        $facultyModel = new Faculty();
        $faculties = $facultyModel->all('name ASC');

        $this->view('admin/faculties', [
            'title' => 'Faculties CRUD | Smart Campus',
            'faculties' => $faculties
        ]);
    }

    // CRUD: Adds faculty
    public function addFaculty() {
        $name = trim($_POST['name'] ?? '');
        $code = strtoupper(trim($_POST['code'] ?? ''));

        if (empty($name) || empty($code)) {
            Session::setFlash('error', 'All fields are required.');
            $this->redirect('/admin/faculties');
        }

        $facModel = new Faculty();
        if ($facModel->findByCode($code)) {
            Session::setFlash('error', 'Faculty code already exists.');
            $this->redirect('/admin/faculties');
        }

        $facModel->create([
            'name' => $name,
            'code' => $code
        ]);

        AuditLog::log(Session::get('user_id'), 'FACULTY_ADD', "Added faculty code: {$code}");
        Session::setFlash('success', 'Faculty created successfully.');
        $this->redirect('/admin/faculties');
    }

    // CRUD: Deletes faculty
    public function deleteFaculty($id) {
        $facModel = new Faculty();
        $facModel->delete($id);

        AuditLog::log(Session::get('user_id'), 'FACULTY_DELETE', "Deleted faculty ID: {$id}");
        Session::setFlash('success', 'Faculty deleted successfully.');
        $this->redirect('/admin/faculties');
    }

    // Displays verification logs with filters
    public function logs() {
        $logModel = new VerificationLog();
        $deptModel = new Department();

        $departments = $deptModel->all('name ASC');

        $filters = [
            'date_range' => $_GET['date_range'] ?? '',
            'department_id' => $_GET['department_id'] ?? '',
            'status' => $_GET['status'] ?? '',
            'search' => $_GET['search'] ?? ''
        ];

        $logs = $logModel->getLogsFiltered($filters);

        $this->view('admin/logs', [
            'title' => 'Verification Logs | Smart Campus',
            'logs' => $logs,
            'departments' => $departments,
            'filters' => $filters
        ]);
    }

    // Displays System configuration Panel
    public function settings() {
        $settingModel = new Setting();
        $settings = $settingModel->getKeyValuePairs();

        $this->view('admin/settings', [
            'title' => 'System Settings | Smart Campus',
            'settings' => $settings
        ]);
    }

    // Saves changes to settings
    public function saveSettings() {
        $settingModel = new Setting();
        
        $settingsToSave = [
            'system_name' => trim($_POST['system_name'] ?? 'Smart Campus Verification'),
            'university_name' => trim($_POST['university_name'] ?? 'State University'),
            'verification_threshold' => trim($_POST['verification_threshold'] ?? '0.60'),
            'session_timeout' => trim($_POST['session_timeout'] ?? '1800'),
            'email_host' => trim($_POST['email_host'] ?? ''),
            'email_port' => trim($_POST['email_port'] ?? '587'),
            'email_username' => trim($_POST['email_username'] ?? ''),
            'email_password' => trim($_POST['email_password'] ?? ''),
            'landing_hero_title' => trim($_POST['landing_hero_title'] ?? 'Contactless Biometric Face Verification'),
            'landing_hero_desc' => trim($_POST['landing_hero_desc'] ?? ''),
            'landing_showcase_title' => trim($_POST['landing_showcase_title'] ?? 'Seamless Smart Campus Integration'),
            'landing_showcase_desc' => trim($_POST['landing_showcase_desc'] ?? '')
        ];

        // Handles logo uploads
        if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
            $tmpName = $_FILES['logo']['tmp_name'];
            $name = time() . '_' . basename($_FILES['logo']['name']);
            $uploadDest = UPLOAD_PATH . '/' . $name;
            
            if (move_uploaded_file($tmpName, $uploadDest)) {
                $settingsToSave['logo'] = '/public/uploads/' . $name;
            }
        }

        // Handles landing showcase image override
        if (isset($_FILES['landing_showcase_image']) && $_FILES['landing_showcase_image']['error'] === UPLOAD_ERR_OK) {
            $tmpName = $_FILES['landing_showcase_image']['tmp_name'];
            $dest = ROOT_PATH . '/public/assets/campus_showcase.jpg';
            move_uploaded_file($tmpName, $dest);
        }

        foreach ($settingsToSave as $k => $v) {
            $settingModel->set($k, $v);
        }

        AuditLog::log(Session::get('user_id'), 'SETTINGS_UPDATE', "Updated global settings parameters");
        Session::setFlash('success', 'System settings saved successfully.');
        
        $this->redirect('/admin/settings');
    }

    // Displays reports generation form view
    public function reports() {
        $deptModel = new Department();
        $departments = $deptModel->all('name ASC');

        $this->view('admin/reports', [
            'title' => 'System Reports | Smart Campus',
            'departments' => $departments
        ]);
    }

    // Handles downloading CSV/Excel reporting logs
    public function exportReport() {
        $logModel = new VerificationLog();
        
        $filters = [
            'date_range' => $_GET['date_range'] ?? '',
            'department_id' => $_GET['department_id'] ?? '',
            'status' => $_GET['status'] ?? '',
            'search' => $_GET['search'] ?? ''
        ];

        $logs = $logModel->getLogsFiltered($filters);
        $format = $_GET['format'] ?? 'csv';

        if ($format === 'pdf') {
            // Since we don't have TCPDF/Fpdf library by default, we can render a printable HTML view!
            // When user prints, they can save as PDF. This is standard, modular, and extremely customizable!
            $this->view('admin/pdf_report', [
                'logs' => $logs,
                'filters' => $filters
            ]);
            return;
        }

        // Export as CSV
        $filename = "verification_report_" . date('Ymd_His') . ".csv";
        
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        $output = fopen('php://output', 'w');
        
        // Add headers
        fputcsv($output, ['S/N', 'Matric Number', 'Student Name', 'Department', 'Date', 'Time', 'Device', 'Browser', 'IP Address', 'Score', 'Status']);
        
        foreach ($logs as $index => $row) {
            fputcsv($output, [
                $index + 1,
                $row['matric_number'],
                $row['full_name'],
                $row['department_name'],
                $row['date'],
                $row['time'],
                $row['device'],
                $row['browser'],
                $row['ip_address'],
                $row['score'] > 0 ? round($row['score'] * 100, 1) . '%' : 'N/A',
                strtoupper($row['status'])
            ]);
        }
        
        fclose($output);
        exit;
    }

    // Handles bulk uploading of students via CSV
    public function importStudents() {
        if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
            Session::setFlash('error', 'Please upload a valid CSV file.');
            $this->redirect('/admin/students');
        }

        $filePath = $_FILES['csv_file']['tmp_name'];
        $file = fopen($filePath, 'r');
        
        // Read header row
        $header = fgetcsv($file);
        if (!$header) {
            fclose($file);
            Session::setFlash('error', 'CSV file is empty.');
            $this->redirect('/admin/students');
        }

        // Expected headers
        $expected = ['full_name', 'matric_number', 'email', 'phone_number', 'faculty_code', 'department_code', 'level', 'password'];
        
        // Clean headers (remove BOM if present, trim whitespace)
        $header = array_map(function($h) {
            return trim(preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $h));
        }, $header);

        // Verify headers match
        $diff = array_diff($expected, $header);
        if (count($diff) > 0) {
            fclose($file);
            Session::setFlash('error', 'CSV headers are invalid. Missing columns: ' . implode(', ', $diff));
            $this->redirect('/admin/students');
        }

        $db = \App\Core\Database::getInstance()->getConnection();
        $userModel = new User();
        $profileModel = new StudentProfile();

        $successCount = 0;
        $skippedCount = 0;
        $errors = [];

        $rowNum = 1;
        while (($row = fgetcsv($file)) !== false) {
            $rowNum++;
            if (count($row) < count($expected)) {
                $skippedCount++;
                $errors[] = "Row {$rowNum}: Columns count mismatch.";
                continue;
            }

            // Map data
            $data = array_combine($header, array_map('trim', $row));
            
            $fullName = $data['full_name'];
            $matricNumber = $data['matric_number'];
            $email = $data['email'];
            $phone = $data['phone_number'];
            $facCode = $data['faculty_code'];
            $deptCode = $data['department_code'];
            $level = $data['level'];
            $password = $data['password'];

            // Validate mandatory fields
            if (empty($fullName) || empty($matricNumber) || empty($email) || empty($facCode) || empty($deptCode) || empty($level) || empty($password)) {
                $skippedCount++;
                $errors[] = "Row {$rowNum}: Missing mandatory cells.";
                continue;
            }

            // Validate format
            if (!Validator::email($email)) {
                $skippedCount++;
                $errors[] = "Row {$rowNum}: Invalid email format ({$email}).";
                continue;
            }

            // Check duplicate email
            if ($userModel->findByEmail($email)) {
                $skippedCount++;
                $errors[] = "Row {$rowNum}: Email already exists ({$email}).";
                continue;
            }

            // Check duplicate matric
            if ($profileModel->findByMatricNumber($matricNumber)) {
                $skippedCount++;
                $errors[] = "Row {$rowNum}: Matric number already exists ({$matricNumber}).";
                continue;
            }

            // Lookup faculty ID
            $facStmt = $db->prepare("SELECT id FROM faculties WHERE code = ?");
            $facStmt->execute([$facCode]);
            $facultyId = $facStmt->fetchColumn();
            if (!$facultyId) {
                $skippedCount++;
                $errors[] = "Row {$rowNum}: Faculty code '{$facCode}' not found.";
                continue;
            }

            // Lookup department ID
            $deptStmt = $db->prepare("SELECT id FROM departments WHERE code = ? AND faculty_id = ?");
            $deptStmt->execute([$deptCode, $facultyId]);
            $departmentId = $deptStmt->fetchColumn();
            if (!$departmentId) {
                $skippedCount++;
                $errors[] = "Row {$rowNum}: Department code '{$deptCode}' not found in faculty '{$facCode}'.";
                continue;
            }

            // Insert student records inside a transaction
            try {
                $db->beginTransaction();

                $userId = $userModel->create([
                    'email' => $email,
                    'password_hash' => password_hash($password, PASSWORD_BCRYPT),
                    'role' => 'student',
                    'status' => 'active'
                ]);

                $profileModel->create([
                    'user_id' => $userId,
                    'full_name' => $fullName,
                    'matric_number' => $matricNumber,
                    'faculty_id' => $facultyId,
                    'department_id' => $departmentId,
                    'programme' => 'B.Sc. ' . $deptCode,
                    'level' => $level,
                    'phone_number' => $phone,
                    'face_enrolled' => 0
                ]);

                $db->commit();
                $successCount++;
            } catch (\Exception $e) {
                $db->rollBack();
                $skippedCount++;
                $errors[] = "Row {$rowNum}: DB save failure ({$e->getMessage()}).";
            }
        }

        fclose($file);

        // Set feedback message summary
        if ($successCount > 0) {
            $msg = "Imported {$successCount} students successfully.";
            if ($skippedCount > 0) {
                $msg .= " Skipped {$skippedCount} rows due to issues.";
            }
            Session::setFlash('success', $msg);
            
            // Log security audit
            $adminId = Session::get('user_id');
            AuditLog::log($adminId, 'BULK_IMPORT_SUCCESS', "Admin imported {$successCount} students from CSV");
        } else {
            Session::setFlash('error', 'Bulk import failed. No records were imported. Errors: ' . implode(' | ', array_slice($errors, 0, 3)));
        }

        $this->redirect('/admin/students');
    }

    // Handles bulk uploading of faculties and departments via CSV
    public function importDepartmentsAndFaculties() {
        if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
            Session::setFlash('error', 'Please upload a valid CSV file.');
            $this->redirect('/admin/departments');
        }

        $filePath = $_FILES['csv_file']['tmp_name'];
        $file = fopen($filePath, 'r');
        
        // Read header row
        $header = fgetcsv($file);
        if (!$header) {
            fclose($file);
            Session::setFlash('error', 'CSV file is empty.');
            $this->redirect('/admin/departments');
        }

        // Expected headers
        $expected = ['faculty_name', 'faculty_code', 'department_name', 'department_code'];
        
        // Clean headers (remove BOM if present, trim whitespace)
        $header = array_map(function($h) {
            return trim(preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $h));
        }, $header);

        // Verify headers match
        $diff = array_diff($expected, $header);
        if (count($diff) > 0) {
            fclose($file);
            Session::setFlash('error', 'CSV headers are invalid. Missing columns: ' . implode(', ', $diff));
            $this->redirect('/admin/departments');
        }

        $db = \App\Core\Database::getInstance()->getConnection();
        
        $successFac = 0;
        $successDept = 0;
        $skippedCount = 0;

        $rowNum = 1;
        while (($row = fgetcsv($file)) !== false) {
            $rowNum++;
            if (count($row) < count($expected)) {
                $skippedCount++;
                continue;
            }

            // Map data
            $data = array_combine($header, array_map('trim', $row));
            
            $facName = $data['faculty_name'];
            $facCode = $data['faculty_code'];
            $deptName = $data['department_name'];
            $deptCode = $data['department_code'];

            if (empty($facName) || empty($facCode) || empty($deptName) || empty($deptCode)) {
                $skippedCount++;
                continue;
            }

            try {
                // 1. Lookup or create Faculty
                $facStmt = $db->prepare("SELECT id FROM faculties WHERE code = ?");
                $facStmt->execute([$facCode]);
                $facultyId = $facStmt->fetchColumn();

                if (!$facultyId) {
                    $insertFac = $db->prepare("INSERT INTO faculties (name, code) VALUES (?, ?)");
                    $insertFac->execute([$facName, $facCode]);
                    $facultyId = $db->lastInsertId();
                    $successFac++;
                }

                // 2. Lookup or create Department under this Faculty
                $deptStmt = $db->prepare("SELECT id FROM departments WHERE code = ? AND faculty_id = ?");
                $deptStmt->execute([$deptCode, $facultyId]);
                $deptId = $deptStmt->fetchColumn();

                if (!$deptId) {
                    $insertDept = $db->prepare("INSERT INTO departments (faculty_id, name, code) VALUES (?, ?, ?)");
                    $insertDept->execute([$facultyId, $deptName, $deptCode]);
                    $successDept++;
                }
            } catch (\Exception $e) {
                $skippedCount++;
            }
        }

        fclose($file);

        // Feedback summary flash
        if ($successFac > 0 || $successDept > 0) {
            $msg = "Import completed successfully! Created {$successFac} faculties and {$successDept} departments.";
            if ($skippedCount > 0) {
                $msg .= " Skipped {$skippedCount} row items due to parsing issues.";
            }
            Session::setFlash('success', $msg);
            
            // Log security audit
            $adminId = Session::get('user_id');
            AuditLog::log($adminId, 'BULK_IMPORT_SUCCESS', "Admin imported {$successFac} faculties and {$successDept} departments");
        } else {
            Session::setFlash('info', 'Import complete. No new faculties or departments were added (records already exist).');
        }

        $this->redirect('/admin/departments');
    }

    // Handles editing a department details
    public function editDepartment($id) {
        $deptModel = new Department();
        $name = trim($_POST['name'] ?? '');
        $code = trim($_POST['code'] ?? '');
        $facultyId = $_POST['faculty_id'] ?? '';

        if (empty($name) || empty($code) || empty($facultyId)) {
            Session::setFlash('error', 'All fields are required.');
            $this->redirect('/admin/departments');
        }

        $deptModel->update($id, [
            'name' => $name,
            'code' => $code,
            'faculty_id' => $facultyId
        ]);

        AuditLog::log(Session::get('user_id'), 'DEPT_UPDATE', "Updated department details for ID {$id}");
        Session::setFlash('success', 'Department details updated successfully.');
        $this->redirect('/admin/departments');
    }

    // Handles editing a faculty details
    public function editFaculty($id) {
        $facModel = new Faculty();
        $name = trim($_POST['name'] ?? '');
        $code = trim($_POST['code'] ?? '');

        if (empty($name) || empty($code)) {
            Session::setFlash('error', 'All fields are required.');
            $this->redirect('/admin/departments');
        }

        $facModel->update($id, [
            'name' => $name,
            'code' => $code
        ]);

        AuditLog::log(Session::get('user_id'), 'FACULTY_UPDATE', "Updated faculty details for ID {$id}");
        Session::setFlash('success', 'Faculty details updated successfully.');
        $this->redirect('/admin/departments');
    }
}
