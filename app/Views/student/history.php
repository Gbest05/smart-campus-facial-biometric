<?php
require_once APP_PATH . '/Views/layout/header.php';
require_once APP_PATH . '/Views/layout/sidebar_student.php';
?>

<main class="main-content">
    <!-- Navbar Top -->
    <div class="navbar-top">
        <button class="btn d-md-none border-0 text-muted me-2" onclick="toggleSidebar()">
            <i class="fa-solid fa-bars fs-4"></i>
        </button>
        <h4 class="font-outfit fw-bold m-0 text-dark-theme-white">Verification History</h4>
    </div>

    <!-- Main Container -->
    <div class="container-fluid p-0">
        <div class="row">
            <div class="col-12">
                <div class="card glass-card border-0 p-4 shadow-sm">
                    <h5 class="font-outfit fw-semibold mb-4 text-dark-theme-white">My Biometric Verification Logs</h5>
                    
                    <div class="table-responsive">
                        <table class="table table-hover align-middle border-color">
                            <thead>
                                <tr class="text-muted" style="font-size: 0.85rem;">
                                    <th>DATE</th>
                                    <th>TIME</th>
                                    <th>DEVICE TYPE</th>
                                    <th>CLIENT BROWSER</th>
                                    <th>IP ADDRESS</th>
                                    <th>SIMILARITY SCORE</th>
                                    <th>STATUS</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($logs)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-4 text-muted">No biometric records found.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($logs as $log): ?>
                                        <tr style="font-size: 0.9rem;" class="text-dark-theme-white">
                                            <td class="font-outfit fw-semibold"><?php echo date('M j, Y', strtotime($log['date'])); ?></td>
                                            <td class="font-outfit"><?php echo date('h:i A', strtotime($log['time'])); ?></td>
                                            <td>
                                                <?php if ($log['device'] === 'Mobile'): ?>
                                                    <span class="badge bg-secondary"><i class="fa-solid fa-mobile-screen me-1"></i> Mobile</span>
                                                <?php elseif ($log['device'] === 'Tablet'): ?>
                                                    <span class="badge bg-secondary"><i class="fa-solid fa-tablet-screen-button me-1"></i> Tablet</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary"><i class="fa-solid fa-desktop me-1"></i> Desktop</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($log['browser']); ?></td>
                                            <td class="font-outfit"><?php echo htmlspecialchars($log['ip_address']); ?></td>
                                            <td class="font-outfit fw-medium">
                                                <?php echo $log['score'] > 0 ? round($log['score'] * 100, 1) . '%' : 'N/A'; ?>
                                            </td>
                                            <td>
                                                <?php if ($log['status'] === 'success'): ?>
                                                    <span class="badge bg-success"><i class="fa-solid fa-circle-check me-1"></i> Approved</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger"><i class="fa-solid fa-circle-xmark me-1"></i> Rejected</span>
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
        </div>
    </div>
</main>

<?php
require_once APP_PATH . '/Views/layout/footer.php';
?>
