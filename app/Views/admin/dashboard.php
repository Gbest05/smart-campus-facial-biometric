<?php
require_once APP_PATH . '/Views/layout/header.php';
require_once APP_PATH . '/Views/layout/sidebar_admin.php';
use App\Helpers\CSRF;
?>

<main class="main-content">
    <!-- Navbar Top -->
    <div class="navbar-top d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center">
            <button class="btn d-md-none border-0 text-muted me-2" onclick="toggleSidebar()">
                <i class="fa-solid fa-bars fs-4"></i>
            </button>
            <h4 class="font-outfit fw-bold m-0 text-dark-theme-white">System Administrator Dashboard</h4>
        </div>
        <div>
            <span class="text-muted font-outfit" style="font-size: 0.9rem;"><?php echo date('l, F j, Y'); ?></span>
        </div>
    </div>

    <!-- Main Container -->
    <div class="container-fluid p-0">
        
        <!-- Numerical Stats Grid -->
        <div class="row g-3 mb-4">
            <!-- Card: Total Students -->
            <div class="col-12 col-sm-6 col-md-4 col-xl-2.4">
                <div class="card glass-card border-0 p-3 h-100 shadow-sm border-start border-primary border-4 hover-scale">
                    <span class="d-block text-muted mb-1" style="font-size: 0.8rem;">TOTAL STUDENTS</span>
                    <h3 class="m-0 fw-bold text-dark-theme-white font-outfit"><?php echo $stats['total_students']; ?></h3>
                </div>
            </div>
            <!-- Card: Verified Students -->
            <div class="col-12 col-sm-6 col-md-4 col-xl-2.4">
                <div class="card glass-card border-0 p-3 h-100 shadow-sm border-start border-success border-4 hover-scale">
                    <span class="d-block text-muted mb-1" style="font-size: 0.8rem;">BIOMETRIC ENROLLED</span>
                    <h3 class="m-0 fw-bold text-success font-outfit"><?php echo $stats['verified_students']; ?></h3>
                </div>
            </div>
            <!-- Card: Failed Verifications -->
            <div class="col-12 col-sm-6 col-md-4 col-xl-2.4">
                <div class="card glass-card border-0 p-3 h-100 shadow-sm border-start border-danger border-4 hover-scale">
                    <span class="d-block text-muted mb-1" style="font-size: 0.8rem;">FAILED LOGINS</span>
                    <h3 class="m-0 fw-bold text-danger font-outfit"><?php echo $stats['failed_verifications']; ?></h3>
                </div>
            </div>
            <!-- Card: Today's Attempts -->
            <div class="col-12 col-sm-6 col-md-4 col-xl-2.4">
                <div class="card glass-card border-0 p-3 h-100 shadow-sm border-start border-warning border-4 hover-scale">
                    <span class="d-block text-muted mb-1" style="font-size: 0.8rem;">TODAY'S ATTEMPTS</span>
                    <h3 class="m-0 fw-bold text-warning font-outfit"><?php echo $stats['today_verifications']; ?></h3>
                </div>
            </div>
            <!-- Card: Total Departments -->
            <div class="col-12 col-sm-6 col-md-4 col-xl-2.4">
                <div class="card glass-card border-0 p-3 h-100 shadow-sm border-start border-info border-4 hover-scale">
                    <span class="d-block text-muted mb-1" style="font-size: 0.8rem;">DEPARTMENTS</span>
                    <h3 class="m-0 fw-bold text-info font-outfit"><?php echo $stats['total_departments']; ?></h3>
                </div>
            </div>
        </div>

        <!-- Charts Section -->
        <div class="row g-4 mb-4">
            <!-- Chart: Success Rates & Weekly Activity -->
            <div class="col-lg-8">
                <div class="card glass-card border-0 p-4 shadow-sm h-100">
                    <h5 class="font-outfit fw-semibold mb-4 text-dark-theme-white">Verification Activity Analysis (Last 7 Days)</h5>
                    <div class="chart-container">
                        <canvas id="weeklyActivityChart"></canvas>
                    </div>
                </div>
            </div>
            <!-- Chart: Success/Fail Rate -->
            <div class="col-lg-4">
                <div class="card glass-card border-0 p-4 shadow-sm h-100">
                    <h5 class="font-outfit fw-semibold mb-4 text-dark-theme-white">Overall Success Rate</h5>
                    <div class="chart-container">
                        <canvas id="successRateChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <!-- Chart: Departments stats -->
            <div class="col-md-6">
                <div class="card glass-card border-0 p-4 shadow-sm">
                    <h5 class="font-outfit fw-semibold mb-4 text-dark-theme-white">Enrollment by Department</h5>
                    <div class="chart-container">
                        <canvas id="deptStatsChart"></canvas>
                    </div>
                </div>
            </div>
            <!-- Chart: Monthly logs -->
            <div class="col-md-6">
                <div class="card glass-card border-0 p-4 shadow-sm">
                    <h5 class="font-outfit fw-semibold mb-4 text-dark-theme-white">Verification Volume (Monthly)</h5>
                    <div class="chart-container">
                        <canvas id="monthlyVolumeChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Recent Verifications logs -->
            <div class="col-lg-6">
                <div class="card glass-card border-0 p-4 shadow-sm h-100">
                    <div class="d-flex align-items-center justify-content-between mb-4">
                        <h5 class="font-outfit fw-semibold text-dark-theme-white m-0">Recent Verification Logins</h5>
                        <a href="<?php echo APP_URL; ?>/admin/logs" class="text-primary text-decoration-none fw-semibold" style="font-size: 0.85rem;">View All</a>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-hover align-middle border-color">
                            <tbody>
                                <?php if (empty($recentVerifications)): ?>
                                    <tr><td class="text-center py-4 text-muted">No logins logged.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($recentVerifications as $log): ?>
                                        <tr class="text-dark-theme-white">
                                            <td>
                                                <span class="d-block fw-semibold"><?php echo htmlspecialchars($log['full_name']); ?></span>
                                                <small class="text-muted font-outfit"><?php echo htmlspecialchars($log['matric_number']); ?></small>
                                            </td>
                                            <td class="text-end">
                                                <span class="d-block font-outfit fw-semibold" style="font-size: 0.85rem;"><?php echo date('j M, Y', strtotime($log['date'])); ?></span>
                                                <small class="text-muted font-outfit" style="font-size: 0.75rem;"><?php echo date('h:i A', strtotime($log['time'])); ?></small>
                                            </td>
                                            <td class="text-end">
                                                <?php if ($log['status'] === 'success'): ?>
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">Success</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill">Failed</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Publish Announcements & Security Logs -->
            <div class="col-lg-6">
                <div class="card glass-card border-0 p-4 shadow-sm mb-4">
                    <h5 class="font-outfit fw-semibold mb-3 text-dark-theme-white">Publish New Announcement</h5>
                    
                    <form action="<?php echo APP_URL; ?>/admin/announcements/add" method="POST">
                        <?php echo CSRF::field(); ?>
                        <div class="mb-3">
                            <input type="text" class="form-control bg-transparent border-color text-dark-theme-white" name="title" required placeholder="Announcement Title">
                        </div>
                        <div class="mb-3">
                            <textarea class="form-control bg-transparent border-color text-dark-theme-white" name="content" rows="3" required placeholder="Write message details..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm px-4 py-2 font-outfit hover-scale">
                            <i class="fa-solid fa-bullhorn me-1"></i>Publish Notice
                        </button>
                    </form>
                </div>

                <div class="card glass-card border-0 p-4 shadow-sm">
                    <h5 class="font-outfit fw-semibold mb-3 text-dark-theme-white">Recent Security Logs</h5>
                    <div class="d-flex flex-column gap-3">
                        <?php if (empty($recentAudits)): ?>
                            <p class="text-muted m-0">No security logs recorded.</p>
                        <?php else: ?>
                            <?php foreach ($recentAudits as $aud): ?>
                                <div class="d-flex justify-content-between align-items-start border-bottom border-color pb-2 last-border-0">
                                    <div>
                                        <span class="badge bg-secondary font-outfit mb-1" style="font-size: 0.65rem;"><?php echo htmlspecialchars($aud['action']); ?></span>
                                        <p class="m-0 text-muted" style="font-size: 0.8rem;"><?php echo htmlspecialchars($aud['details']); ?></p>
                                    </div>
                                    <small class="text-muted font-outfit" style="font-size: 0.75rem;"><?php echo date('M j, H:i', strtotime($aud['created_at'])); ?></small>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

    </div>
</main>

<style>
    .col-xl-2.4 {
        width: 20%;
    }
    @media (max-width: 1200px) {
        .col-xl-2.4 {
            width: 33.33%;
        }
    }
    @media (max-width: 768px) {
        .col-xl-2.4 {
            width: 50%;
        }
    }
    @media (max-width: 576px) {
        .col-xl-2.4 {
            width: 100%;
        }
    }
    .last-border-0:last-child {
        border-bottom: 0 !important;
        padding-bottom: 0 !important;
    }
</style>

<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Check Dark Mode to apply theme colors to charts
    const isDark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
    const textThemeColor = isDark ? '#f3f4f6' : '#212529';
    const gridThemeColor = isDark ? 'rgba(255,255,255,0.08)' : 'rgba(0,0,0,0.05)';

    window.myCharts = [];

    // 1. Success Rate Donut Chart
    const ratesCtx = document.getElementById('successRateChart').getContext('2d');
    const chart1 = new Chart(ratesCtx, {
        type: 'doughnut',
        data: {
            labels: ['Success', 'Failed'],
            datasets: [{
                data: [<?php echo $chartRates['success']; ?>, <?php echo $chartRates['failed']; ?>],
                backgroundColor: ['#198754', '#dc3545'],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { color: textThemeColor }
                }
            }
        }
    });
    window.myCharts.push(chart1);

    // 2. Weekly Activity Bar Chart
    const dailyCtx = document.getElementById('weeklyActivityChart').getContext('2d');
    const chart2 = new Chart(dailyCtx, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($chartDaily['dates']); ?>,
            datasets: [
                {
                    label: 'Approved',
                    data: <?php echo json_encode($chartDaily['success']); ?>,
                    backgroundColor: '#198754'
                },
                {
                    label: 'Rejected',
                    data: <?php echo json_encode($chartDaily['failed']); ?>,
                    backgroundColor: '#dc3545'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: {
                    grid: { color: gridThemeColor },
                    ticks: { color: textThemeColor }
                },
                y: {
                    grid: { color: gridThemeColor },
                    ticks: { color: textThemeColor, stepSize: 1 }
                }
            },
            plugins: {
                legend: {
                    labels: { color: textThemeColor }
                }
            }
        }
    });
    window.myCharts.push(chart2);

    // 3. Department statistics
    const deptLabels = [];
    const deptCounts = [];
    <?php foreach ($deptDistribution as $d): ?>
        deptLabels.push("<?php echo $d['code']; ?>");
        deptCounts.push(<?php echo $d['count']; ?>);
    <?php endforeach; ?>

    const deptCtx = document.getElementById('deptStatsChart').getContext('2d');
    const chart3 = new Chart(deptCtx, {
        type: 'polarArea',
        data: {
            labels: deptLabels,
            datasets: [{
                data: deptCounts,
                backgroundColor: ['#0d6efd', '#20c997', '#ffc107', '#0dcaf0', '#6610f2']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'right',
                    labels: { color: textThemeColor }
                }
            },
            scales: {
                r: {
                    grid: { color: gridThemeColor },
                    ticks: { backdropColor: 'transparent', color: textThemeColor }
                }
            }
        }
    });
    window.myCharts.push(chart3);

    // 4. Monthly Line Chart
    const volCtx = document.getElementById('monthlyVolumeChart').getContext('2d');
    const chart4 = new Chart(volCtx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($chartMonthly['months']); ?>,
            datasets: [{
                label: 'Verification Volume',
                data: <?php echo json_encode($chartMonthly['counts']); ?>,
                borderColor: '#0d6efd',
                backgroundColor: 'rgba(13, 110, 253, 0.1)',
                fill: true,
                tension: 0.3
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: {
                    grid: { color: gridThemeColor },
                    ticks: { color: textThemeColor }
                },
                y: {
                    grid: { color: gridThemeColor },
                    ticks: { color: textThemeColor, stepSize: 1 }
                }
            },
            plugins: {
                legend: {
                    labels: { color: textThemeColor }
                }
            }
        }
    });
    window.myCharts.push(chart4);

    // Dynamic Theme Listener
    window.addEventListener('themeChanged', function(e) {
        const isDarkTheme = e.detail.theme === 'dark';
        const newText = isDarkTheme ? '#f3f4f6' : '#212529';
        const newGrid = isDarkTheme ? 'rgba(255,255,255,0.08)' : 'rgba(0,0,0,0.05)';

        window.myCharts.forEach(c => {
            if (c.options.scales) {
                // Update axes
                for (let scaleKey in c.options.scales) {
                    const scale = c.options.scales[scaleKey];
                    if (scale.ticks) scale.ticks.color = newText;
                    if (scale.grid) scale.grid.color = newGrid;
                }
            }
            if (c.options.plugins && c.options.plugins.legend) {
                if (c.options.plugins.legend.labels) {
                    c.options.plugins.legend.labels.color = newText;
                }
            }
            c.update();
        });
    });
});
</script>

<?php
require_once APP_PATH . '/Views/layout/footer.php';
?>
