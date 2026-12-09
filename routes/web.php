<?php
use App\Core\Router;

// Register Middlewares on the Router
Router::registerMiddleware('guest', ['App\Middleware\AuthMiddleware', 'handleGuest']);
Router::registerMiddleware('auth', ['App\Middleware\AuthMiddleware', 'handleAuth']);
Router::registerMiddleware('admin', ['App\Middleware\AuthMiddleware', 'handleAdmin']);
Router::registerMiddleware('student', ['App\Middleware\AuthMiddleware', 'handleStudent']);
Router::registerMiddleware('face_verified', ['App\Middleware\AuthMiddleware', 'handleFaceVerified']);
Router::registerMiddleware('csrf', ['App\Middleware\CSRFMiddleware', 'handle']);

// ==========================================
// GUEST ROUTES
// ==========================================
Router::get('/', 'HomeController@index');
Router::get('/login', 'AuthController@showLogin', ['guest']);
Router::post('/login', 'AuthController@login', ['guest', 'csrf']);

Router::get('/register', 'AuthController@showRegister', ['guest']);
Router::post('/register', 'AuthController@register', ['guest', 'csrf']);

Router::get('/forgot-password', 'AuthController@showForgot', ['guest']);
Router::post('/forgot-password', 'AuthController@forgot', ['guest', 'csrf']);

Router::get('/reset-password/{token}', 'AuthController@showReset', ['guest']);
Router::post('/reset-password/{token}', 'AuthController@reset', ['guest', 'csrf']);

// ==========================================
// COMMON AUTHENTICATED ROUTES
// ==========================================
Router::get('/logout', 'AuthController@logout', ['auth']);
Router::get('/dashboard', 'AuthController@dashboard', ['auth']);

// ==========================================
// STUDENT VIEWS
// ==========================================
// Enrollment and verification bypass face_verified check
Router::get('/student/enroll', 'StudentController@showEnroll', ['auth', 'student']);
Router::post('/student/enroll', 'StudentController@enroll', ['auth', 'student', 'csrf']);

Router::get('/student/verify', 'StudentController@showVerify', ['auth', 'student']);
Router::post('/student/verify', 'StudentController@verify', ['auth', 'student', 'csrf']);
Router::get('/student/liveness-challenge', 'StudentController@newChallenge', ['auth', 'student']);

// Protected dashboards
Router::get('/student/dashboard', 'StudentController@dashboard', ['auth', 'student', 'face_verified']);
Router::get('/student/history', 'StudentController@history', ['auth', 'student', 'face_verified']);
Router::get('/student/profile', 'StudentController@profile', ['auth', 'student', 'face_verified']);
Router::post('/student/profile/update', 'StudentController@updateProfile', ['auth', 'student', 'face_verified', 'csrf']);

// ==========================================
// ADMIN VIEWS
// ==========================================
Router::get('/admin/dashboard', 'AdminController@dashboard', ['auth', 'admin']);
Router::get('/admin/students', 'AdminController@students', ['auth', 'admin']);
Router::post('/admin/students/add', 'AdminController@addStudent', ['auth', 'admin', 'csrf']);
Router::post('/admin/students/edit/{id}', 'AdminController@editStudent', ['auth', 'admin', 'csrf']);
Router::post('/admin/students/delete/{id}', 'AdminController@deleteStudent', ['auth', 'admin', 'csrf']);
Router::post('/admin/students/toggle-status/{id}', 'AdminController@toggleStudentStatus', ['auth', 'admin', 'csrf']);
Router::post('/admin/students/import', 'AdminController@importStudents', ['auth', 'admin', 'csrf']);

Router::get('/admin/departments', 'AdminController@departments', ['auth', 'admin']);
Router::post('/admin/departments/add', 'AdminController@addDepartment', ['auth', 'admin', 'csrf']);
Router::post('/admin/departments/import', 'AdminController@importDepartmentsAndFaculties', ['auth', 'admin', 'csrf']);
Router::post('/admin/departments/delete/{id}', 'AdminController@deleteDepartment', ['auth', 'admin', 'csrf']);
Router::post('/admin/departments/edit/{id}', 'AdminController@editDepartment', ['auth', 'admin', 'csrf']);

Router::get('/admin/faculties', 'AdminController@faculties', ['auth', 'admin']);
Router::post('/admin/faculties/add', 'AdminController@addFaculty', ['auth', 'admin', 'csrf']);
Router::post('/admin/faculties/delete/{id}', 'AdminController@deleteFaculty', ['auth', 'admin', 'csrf']);
Router::post('/admin/faculties/edit/{id}', 'AdminController@editFaculty', ['auth', 'admin', 'csrf']);

Router::get('/admin/logs', 'AdminController@logs', ['auth', 'admin']);
Router::get('/admin/settings', 'AdminController@settings', ['auth', 'admin']);
Router::post('/admin/settings/save', 'AdminController@saveSettings', ['auth', 'admin', 'csrf']);

Router::get('/admin/reports', 'AdminController@reports', ['auth', 'admin']);
Router::get('/admin/reports/export', 'AdminController@exportReport', ['auth', 'admin']);

Router::post('/admin/announcements/add', 'AdminController@addAnnouncement', ['auth', 'admin', 'csrf']);
