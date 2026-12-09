<?php
/**
 * Database Setup & Migration Script
 * Run this script to initialize the SQLite database and seed initial data.
 */

require_once dirname(__DIR__) . '/config/config.php';

echo "Initializing Database setup..." . PHP_EOL;

try {
    // Create DB directory if it doesn't exist
    $dbDir = dirname(DATABASE_PATH);
    if (!file_exists($dbDir)) {
        mkdir($dbDir, 0777, true);
        echo "Created database directory: {$dbDir}" . PHP_EOL;
    }

    // Connect to SQLite
    $db = new PDO("sqlite:" . DATABASE_PATH);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec("PRAGMA foreign_keys = ON;");
    echo "Connected to SQLite database: " . DATABASE_PATH . PHP_EOL;

    // Define table creation queries
    $queries = [];

    // 1. Users Table
    $queries['users'] = "
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            email VARCHAR(255) UNIQUE NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            role VARCHAR(20) NOT NULL,
            status VARCHAR(20) DEFAULT 'active',
            remember_token VARCHAR(255) DEFAULT NULL,
            reset_token VARCHAR(255) DEFAULT NULL,
            reset_expires_at DATETIME DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
        CREATE UNIQUE INDEX IF NOT EXISTS idx_users_email ON users(email);
    ";

    // 2. Faculties Table
    $queries['faculties'] = "
        CREATE TABLE IF NOT EXISTS faculties (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name VARCHAR(255) NOT NULL,
            code VARCHAR(50) UNIQUE NOT NULL
        );
        CREATE UNIQUE INDEX IF NOT EXISTS idx_faculties_code ON faculties(code);
    ";

    // 3. Departments Table
    $queries['departments'] = "
        CREATE TABLE IF NOT EXISTS departments (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            faculty_id INTEGER NOT NULL,
            name VARCHAR(255) NOT NULL,
            code VARCHAR(50) UNIQUE NOT NULL,
            FOREIGN KEY (faculty_id) REFERENCES faculties(id) ON DELETE CASCADE
        );
        CREATE UNIQUE INDEX IF NOT EXISTS idx_departments_code ON departments(code);
    ";

    // 4. Student Profiles Table
    $queries['student_profiles'] = "
        CREATE TABLE IF NOT EXISTS student_profiles (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            full_name VARCHAR(255) NOT NULL,
            matric_number VARCHAR(50) UNIQUE NOT NULL,
            faculty_id INTEGER NOT NULL,
            department_id INTEGER NOT NULL,
            programme VARCHAR(255) NOT NULL,
            level VARCHAR(20) NOT NULL,
            phone_number VARCHAR(20) NOT NULL,
            face_enrolled INTEGER DEFAULT 0,
            face_embedding TEXT DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (faculty_id) REFERENCES faculties(id),
            FOREIGN KEY (department_id) REFERENCES departments(id)
        );
        CREATE UNIQUE INDEX IF NOT EXISTS idx_students_matric ON student_profiles(matric_number);
    ";

    // 5. Verification Logs Table
    $queries['verification_logs'] = "
        CREATE TABLE IF NOT EXISTS verification_logs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            date DATE NOT NULL,
            time TIME NOT NULL,
            device VARCHAR(255),
            browser VARCHAR(100),
            ip_address VARCHAR(45),
            score REAL DEFAULT 0.0,
            status VARCHAR(20) NOT NULL,
            photo_path VARCHAR(255) DEFAULT NULL,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        );
        CREATE INDEX IF NOT EXISTS idx_logs_user_id ON verification_logs(user_id);
        CREATE INDEX IF NOT EXISTS idx_logs_date ON verification_logs(date);
    ";

    // 6. Announcements Table
    $queries['announcements'] = "
        CREATE TABLE IF NOT EXISTS announcements (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title VARCHAR(255) NOT NULL,
            content TEXT NOT NULL,
            created_by INTEGER NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (created_by) REFERENCES users(id)
        );
    ";

    // 7. Settings Table
    $queries['settings'] = "
        CREATE TABLE IF NOT EXISTS settings (
            key VARCHAR(100) PRIMARY KEY,
            value TEXT NOT NULL
        );
    ";

    // 8. Audit Logs Table
    $queries['audit_logs'] = "
        CREATE TABLE IF NOT EXISTS audit_logs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER DEFAULT NULL,
            action VARCHAR(100) NOT NULL,
            details TEXT,
            ip_address VARCHAR(45),
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
        );
    ";

    // 9. Failed Attempts Table
    $queries['failed_attempts'] = "
        CREATE TABLE IF NOT EXISTS failed_attempts (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            ip_address VARCHAR(45) NOT NULL,
            email VARCHAR(255) NOT NULL,
            attempted_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
    ";

    // Execute queries to build database structure
    foreach ($queries as $name => $sql) {
        $db->exec($sql);
        echo "Table status verified: [{$name}]" . PHP_EOL;
    }

    echo "Tables constructed successfully." . PHP_EOL;

    // --- SEEDING DATA ---
    echo "Seeding initial lookup data..." . PHP_EOL;

    // Seed Faculties
    $facultiesData = [
        ['Science', 'SCI'],
        ['Engineering', 'ENG'],
        ['Environmental Studies', 'ENV'],
        ['Management Sciences', 'MGT']
    ];
    $stmt = $db->prepare("INSERT OR IGNORE INTO faculties (name, code) VALUES (?, ?)");
    foreach ($facultiesData as $fac) {
        $stmt->execute($fac);
    }
    echo "Faculties seeded." . PHP_EOL;

    // Seed Departments
    $sciId = $db->query("SELECT id FROM faculties WHERE code = 'SCI'")->fetchColumn();
    $engId = $db->query("SELECT id FROM faculties WHERE code = 'ENG'")->fetchColumn();
    $envId = $db->query("SELECT id FROM faculties WHERE code = 'ENV'")->fetchColumn();
    $mgtId = $db->query("SELECT id FROM faculties WHERE code = 'MGT'")->fetchColumn();

    $departmentsData = [
        [$sciId, 'Computer Science', 'CSC'],
        [$sciId, 'Mathematics', 'MTH'],
        [$sciId, 'Microbiology', 'MCB'],
        [$engId, 'Electrical & Electronics Engineering', 'EEE'],
        [$engId, 'Mechanical Engineering', 'MEE'],
        [$envId, 'Architecture', 'ARC'],
        [$mgtId, 'Accounting', 'ACC']
    ];
    $stmt = $db->prepare("INSERT OR IGNORE INTO departments (faculty_id, name, code) VALUES (?, ?, ?)");
    foreach ($departmentsData as $dept) {
        $stmt->execute($dept);
    }
    echo "Departments seeded." . PHP_EOL;

    // Seed Default Admin User
    $adminEmail = 'admin@smartcampus.edu';
    $adminPasswordHash = password_hash('admin123', PASSWORD_BCRYPT);
    $adminCheck = $db->prepare("SELECT id FROM users WHERE email = ?");
    $adminCheck->execute([$adminEmail]);
    if (!$adminCheck->fetch()) {
        $adminInsert = $db->prepare("INSERT INTO users (email, password_hash, role, status) VALUES (?, ?, 'admin', 'active')");
        $adminInsert->execute([$adminEmail, $adminPasswordHash]);
        echo "Default Administrator account seeded: {$adminEmail} / admin123" . PHP_EOL;
    } else {
        echo "Administrator account already exists." . PHP_EOL;
    }

    // Seed Default Student User
    $studentEmail = 'student@smartcampus.edu';
    $studentPasswordHash = password_hash('student123', PASSWORD_BCRYPT);
    $studentCheck = $db->prepare("SELECT id FROM users WHERE email = ?");
    $studentCheck->execute([$studentEmail]);
    if (!$studentCheck->fetch()) {
        $studentInsert = $db->prepare("INSERT INTO users (email, password_hash, role, status) VALUES (?, ?, 'student', 'active')");
        $studentInsert->execute([$studentEmail, $studentPasswordHash]);
        $studentId = $db->lastInsertId();

        // Get Computer Science department and Science faculty IDs
        $sciFacultyId = $db->query("SELECT id FROM faculties WHERE code = 'SCI'")->fetchColumn();
        $cscDeptId = $db->query("SELECT id FROM departments WHERE code = 'CSC'")->fetchColumn();

        $profileInsert = $db->prepare("
            INSERT INTO student_profiles (user_id, full_name, matric_number, faculty_id, department_id, programme, level, phone_number, face_enrolled)
            VALUES (?, 'Jane Doe', 'CSC/2026/001', ?, ?, 'B.Sc. Computer Science', '400', '08098765432', 0)
        ");
        $profileInsert->execute([$studentId, $sciFacultyId, $cscDeptId]);
        echo "Default Student account seeded: {$studentEmail} / student123" . PHP_EOL;
    } else {
        echo "Student account already exists." . PHP_EOL;
    }

    // Seed Settings
    $settingsData = [
        'system_name' => 'Smart Campus Verification System',
        'logo' => '',
        'university_name' => 'State University of Technology',
        'verification_threshold' => '0.60',
        'session_timeout' => '1800',
        'email_host' => 'smtp.example.com',
        'email_port' => '587',
        'email_username' => 'noreply@smartcampus.edu',
        'email_password' => 'securepassword'
    ];
    $stmt = $db->prepare("INSERT OR REPLACE INTO settings (key, value) VALUES (?, ?)");
    foreach ($settingsData as $k => $v) {
        $stmt->execute([$k, $v]);
    }
    echo "System settings seeded." . PHP_EOL;

    // Seed a System Announcement
    $adminId = $db->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1")->fetchColumn();
    if ($adminId) {
        $annCheck = $db->query("SELECT COUNT(*) FROM announcements")->fetchColumn();
        if ($annCheck == 0) {
            $stmt = $db->prepare("INSERT INTO announcements (title, content, created_by) VALUES (?, ?, ?)");
            $stmt->execute([
                'Facial Biometric Enrollment Active',
                'Welcome to the new academic session. All students are required to enroll their faces on their profiles before accessing campus services.',
                $adminId
            ]);
            echo "Initial announcement seeded." . PHP_EOL;
        }
    }

    echo "Database setup completed successfully!" . PHP_EOL;

} catch (Exception $e) {
    echo "Error during setup: " . $e->getMessage() . PHP_EOL;
    exit(1);
}
