<?php
require_once APP_PATH . '/Views/layout/header.php';
require_once APP_PATH . '/Views/layout/sidebar_admin.php';
?>

<main class="main-content">
    <!-- Navbar Top -->
    <div class="navbar-top">
        <button class="btn d-md-none border-0 text-muted me-2" onclick="toggleSidebar()">
            <i class="fa-solid fa-bars fs-4"></i>
        </button>
        <h4 class="font-outfit fw-bold m-0 text-dark-theme-white">System Reports Generator</h4>
    </div>

    <!-- Main Container -->
    <div class="container-fluid p-0">
        
        <div class="row g-4">
            <!-- Card: Verification Reports -->
            <div class="col-md-6">
                <div class="card glass-card border-0 p-4 shadow-sm h-100">
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <div class="bg-primary-light text-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                            <i class="fa-solid fa-clock-rotate-left fs-5"></i>
                        </div>
                        <div>
                            <h5 class="m-0 font-outfit fw-semibold text-dark-theme-white">Verification Reports</h5>
                            <small class="text-muted">Export biometric access logs</small>
                        </div>
                    </div>

                    <form action="<?php echo APP_URL; ?>/admin/reports/export" method="GET" target="_blank">
                        <div class="mb-3">
                            <label class="form-label text-dark-theme-white style-label">Date Filter</label>
                            <select name="date_range" class="form-select bg-transparent border-color text-dark-theme-white">
                                <option value="">All Time</option>
                                <option value="today">Today</option>
                                <option value="yesterday">Yesterday</option>
                                <option value="week">This Week</option>
                                <option value="month">This Month</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-dark-theme-white style-label">Department Filter</label>
                            <select name="department_id" class="form-select bg-transparent border-color text-dark-theme-white">
                                <option value="">All Departments</option>
                                <?php foreach ($departments as $d): ?>
                                    <option value="<?php echo $d['id']; ?>"><?php echo htmlspecialchars($d['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-4">
                            <label class="form-label text-dark-theme-white style-label">Status</label>
                            <select name="status" class="form-select bg-transparent border-color text-dark-theme-white">
                                <option value="">All Statuses</option>
                                <option value="success">Approved only</option>
                                <option value="failed">Rejected only</option>
                            </select>
                        </div>

                        <div class="row g-2">
                            <div class="col-6">
                                <button type="submit" name="format" value="csv" class="btn btn-outline-primary w-100 py-2.5 font-outfit btn-sm">
                                    <i class="fa-solid fa-file-csv me-1"></i>Export CSV
                                </button>
                            </div>
                            <div class="col-6">
                                <button type="submit" name="format" value="pdf" class="btn btn-primary w-100 py-2.5 font-outfit btn-sm">
                                    <i class="fa-solid fa-file-pdf me-1"></i>Print PDF
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Card: General Information Tips -->
            <div class="col-md-6">
                <div class="card glass-card border-0 p-4 shadow-sm h-100 d-flex flex-column justify-content-between">
                    <div>
                        <h5 class="font-outfit fw-semibold mb-4 text-dark-theme-white">Report Information</h5>
                        <p class="text-muted" style="font-size: 0.9rem; line-height: 1.6;">
                            System reports enable auditing verification volumes, auditing daily pass/fail statistics, checking specific department enrollment numbers, and auditing security logs.
                        </p>
                        <p class="text-muted" style="font-size: 0.9rem; line-height: 1.6;">
                            Exported spreadsheets contain student profiles information, timestamp details, IP tracking, browser client tags, and calculated similarity metric scores.
                        </p>
                    </div>

                    <div class="alert alert-info border-0 rounded-3 mb-0" style="font-size: 0.85rem;">
                        <i class="fa-solid fa-circle-info me-2 text-info"></i>
                        PDF printing utilizes the browser print engine with styled layout optimization. Keep background graphics active when saving.
                    </div>
                </div>
            </div>
        </div>

    </div>
</main>

<style>
    .style-label {
        font-size: 0.8rem;
        margin-bottom: 0.35rem;
    }
</style>

<?php
require_once APP_PATH . '/Views/layout/footer.php';
?>
