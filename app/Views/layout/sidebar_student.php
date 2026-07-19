<?php
$currentUri = $_SERVER['REQUEST_URI'] ?? '';
$activePage = '';

if (strpos($currentUri, '/student/dashboard') !== false) $activePage = 'dashboard';
elseif (strpos($currentUri, '/student/verify') !== false) $activePage = 'verify';
elseif (strpos($currentUri, '/student/history') !== false) $activePage = 'history';
elseif (strpos($currentUri, '/student/profile') !== false) $activePage = 'profile';
elseif (strpos($currentUri, '/student/enroll') !== false) $activePage = 'enroll';

$isVerified = $_SESSION['face_verified'] ?? false;
$isEnrolled = $_SESSION['face_enrolled'] ?? 0;
?>
<!-- Student Sidebar -->
<aside class="sidebar bg-primary-dark text-white d-flex flex-column" id="main-sidebar">
    <div class="sidebar-header p-4 d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-2">
            <i class="fa-solid fa-graduation-cap fs-4 text-primary-light"></i>
            <h5 class="m-0 font-outfit fw-bold tracking-tight">Smart Campus</h5>
        </div>
        <button class="btn d-md-none text-white border-0 p-0" onclick="toggleSidebar()">
            <i class="fa-solid fa-xmark fs-5"></i>
        </button>
    </div>
    
    <div class="sidebar-user p-3 mx-3 my-2 bg-glass-dark rounded-3 d-flex flex-column gap-2">
        <div class="d-flex align-items-center gap-3">
            <div class="user-avatar bg-primary-light text-primary rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 40px; height: 40px;">
                <?php echo strtoupper(substr($_SESSION['student_name'] ?? 'ST', 0, 2)); ?>
            </div>
            <div class="user-meta overflow-hidden">
                <span class="d-block fw-semibold text-truncate font-outfit" style="font-size: 0.9rem;"><?php echo htmlspecialchars($_SESSION['student_name'] ?? 'Student'); ?></span>
                <span class="d-block text-secondary-light text-truncate" style="font-size: 0.75rem;"><?php echo htmlspecialchars($_SESSION['user_email'] ?? ''); ?></span>
            </div>
        </div>
        
        <div class="text-center mt-2 border-top border-secondary-dark pt-2">
            <?php if (!$isEnrolled): ?>
                <span class="badge bg-warning text-dark w-100 py-1.5"><i class="fa-solid fa-triangle-exclamation me-1"></i> Face Pending Enrollment</span>
            <?php elseif (!$isVerified): ?>
                <span class="badge bg-danger w-100 py-1.5"><i class="fa-solid fa-lock me-1"></i> Face Locked</span>
            <?php else: ?>
                <span class="badge bg-success w-100 py-1.5"><i class="fa-solid fa-circle-check me-1"></i> Session Verified</span>
            <?php endif; ?>
        </div>
    </div>
    
    <nav class="sidebar-nav flex-grow-1 px-3 py-2 overflow-y-auto">
        <ul class="nav nav-pills flex-column gap-1">
            <?php if ($isEnrolled && $isVerified): ?>
                <li class="nav-item">
                    <a class="nav-link text-white d-flex align-items-center gap-3 <?php echo $activePage === 'dashboard' ? 'active' : ''; ?>" href="<?php echo APP_URL; ?>/student/dashboard">
                        <i class="fa-solid fa-chart-line w-20"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-white d-flex align-items-center gap-3 <?php echo $activePage === 'history' ? 'active' : ''; ?>" href="<?php echo APP_URL; ?>/student/history">
                        <i class="fa-solid fa-clock-rotate-left w-20"></i>
                        <span>Verification History</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-white d-flex align-items-center gap-3 <?php echo $activePage === 'profile' ? 'active' : ''; ?>" href="<?php echo APP_URL; ?>/student/profile">
                        <i class="fa-solid fa-id-card-clip w-20"></i>
                        <span>My Profile</span>
                    </a>
                </li>
            <?php else: ?>
                <!-- Gated access before face enrollment/verification -->
                <?php if (!$isEnrolled): ?>
                    <li class="nav-item">
                        <a class="nav-link text-white d-flex align-items-center gap-3 <?php echo $activePage === 'enroll' ? 'active' : ''; ?>" href="<?php echo APP_URL; ?>/student/enroll">
                            <i class="fa-solid fa-camera w-20"></i>
                            <span>Enroll Face</span>
                        </a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link text-white d-flex align-items-center gap-3 <?php echo $activePage === 'verify' ? 'active' : ''; ?>" href="<?php echo APP_URL; ?>/student/verify">
                            <i class="fa-solid fa-shield-halved w-20"></i>
                            <span>Verify Face</span>
                        </a>
                    </li>
                <?php endif; ?>
            <?php endif; ?>
        </ul>
    </nav>
    
    <div class="sidebar-footer p-3 border-top border-secondary-dark text-center">
        <a href="<?php echo APP_URL; ?>/logout" class="btn btn-outline-danger btn-sm w-100 d-flex align-items-center justify-content-center gap-2 font-outfit">
            <i class="fa-solid fa-power-off"></i>
            <span>Logout</span>
        </a>
    </div>
</aside>
