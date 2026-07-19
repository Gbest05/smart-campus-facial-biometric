<?php
$currentUri = $_SERVER['REQUEST_URI'] ?? '';
$activePage = '';

if (strpos($currentUri, '/admin/dashboard') !== false) $activePage = 'dashboard';
elseif (strpos($currentUri, '/admin/students') !== false) $activePage = 'students';
elseif (strpos($currentUri, '/admin/departments') !== false) $activePage = 'departments';
elseif (strpos($currentUri, '/admin/faculties') !== false) $activePage = 'faculties';
elseif (strpos($currentUri, '/admin/logs') !== false) $activePage = 'logs';
elseif (strpos($currentUri, '/admin/reports') !== false) $activePage = 'reports';
elseif (strpos($currentUri, '/admin/settings') !== false) $activePage = 'settings';
?>
<!-- Admin Sidebar -->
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
    
    <div class="sidebar-user p-3 mx-3 my-2 bg-glass-dark rounded-3 d-flex align-items-center gap-3">
        <div class="user-avatar bg-primary-light text-primary rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 40px; height: 40px;">
            AD
        </div>
        <div class="user-meta overflow-hidden">
            <span class="d-block fw-semibold text-truncate font-outfit" style="font-size: 0.9rem;"><?php echo htmlspecialchars($_SESSION['user_email'] ?? 'Administrator'); ?></span>
            <span class="badge bg-danger text-uppercase font-outfit" style="font-size: 0.65rem;">Admin Role</span>
        </div>
    </div>
    
    <nav class="sidebar-nav flex-grow-1 px-3 py-2 overflow-y-auto">
        <ul class="nav nav-pills flex-column gap-1">
            <li class="nav-item">
                <a class="nav-link text-white d-flex align-items-center gap-3 <?php echo $activePage === 'dashboard' ? 'active' : ''; ?>" href="<?php echo APP_URL; ?>/admin/dashboard">
                    <i class="fa-solid fa-chart-line w-20"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white d-flex align-items-center gap-3 <?php echo $activePage === 'students' ? 'active' : ''; ?>" href="<?php echo APP_URL; ?>/admin/students">
                    <i class="fa-solid fa-user-group w-20"></i>
                    <span>Students</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white d-flex align-items-center gap-3 <?php echo $activePage === 'departments' ? 'active' : ''; ?>" href="<?php echo APP_URL; ?>/admin/departments">
                    <i class="fa-solid fa-building w-20"></i>
                    <span>Departments</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white d-flex align-items-center gap-3 <?php echo $activePage === 'logs' ? 'active' : ''; ?>" href="<?php echo APP_URL; ?>/admin/logs">
                    <i class="fa-solid fa-clock-rotate-left w-20"></i>
                    <span>Verification Logs</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white d-flex align-items-center gap-3 <?php echo $activePage === 'reports' ? 'active' : ''; ?>" href="<?php echo APP_URL; ?>/admin/reports">
                    <i class="fa-solid fa-file-invoice w-20"></i>
                    <span>Reports</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white d-flex align-items-center gap-3 <?php echo $activePage === 'settings' ? 'active' : ''; ?>" href="<?php echo APP_URL; ?>/admin/settings">
                    <i class="fa-solid fa-gears w-20"></i>
                    <span>Settings</span>
                </a>
            </li>
        </ul>
    </nav>
    
    <div class="sidebar-footer p-3 border-top border-secondary-dark text-center">
        <a href="<?php echo APP_URL; ?>/logout" class="btn btn-outline-danger btn-sm w-100 d-flex align-items-center justify-content-center gap-2 font-outfit">
            <i class="fa-solid fa-power-off"></i>
            <span>Logout</span>
        </a>
    </div>
</aside>
