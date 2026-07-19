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
        <h4 class="font-outfit fw-bold m-0 text-dark-theme-white">Verification History Logs</h4>
    </div>

    <!-- Main Container -->
    <div class="container-fluid p-0">
        
        <!-- Filter Toolbar -->
        <div class="card glass-card border-0 p-3 shadow-sm mb-4">
            <form action="<?php echo APP_URL; ?>/admin/logs" method="GET">
                <div class="row g-2 align-items-end">
                    <div class="col-12 col-md-3">
                        <label class="form-label text-dark-theme-white style-label">Search Query</label>
                        <input type="text" name="search" class="form-control bg-transparent border-color text-dark-theme-white" placeholder="Matric, email, or name..." value="<?php echo htmlspecialchars($filters['search'] ?? ''); ?>">
                    </div>
                    <div class="col-6 col-sm-3 col-md-2">
                        <label class="form-label text-dark-theme-white style-label">Time Period</label>
                        <select name="date_range" class="form-select bg-transparent border-color text-dark-theme-white">
                            <option value="">All Time</option>
                            <option value="today" <?php echo ($filters['date_range'] ?? '') === 'today' ? 'selected' : ''; ?>>Today</option>
                            <option value="yesterday" <?php echo ($filters['date_range'] ?? '') === 'yesterday' ? 'selected' : ''; ?>>Yesterday</option>
                            <option value="week" <?php echo ($filters['date_range'] ?? '') === 'week' ? 'selected' : ''; ?>>This Week</option>
                            <option value="month" <?php echo ($filters['date_range'] ?? '') === 'month' ? 'selected' : ''; ?>>This Month</option>
                        </select>
                    </div>
                    <div class="col-6 col-sm-3 col-md-3">
                        <label class="form-label text-dark-theme-white style-label">Department</label>
                        <select name="department_id" class="form-select bg-transparent border-color text-dark-theme-white">
                            <option value="">All Departments</option>
                            <?php foreach ($departments as $d): ?>
                                <option value="<?php echo $d['id']; ?>" <?php echo ($filters['department_id'] ?? '') == $d['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($d['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6 col-sm-3 col-md-2">
                        <label class="form-label text-dark-theme-white style-label">Status</label>
                        <select name="status" class="form-select bg-transparent border-color text-dark-theme-white">
                            <option value="">All Statuses</option>
                            <option value="success" <?php echo ($filters['status'] ?? '') === 'success' ? 'selected' : ''; ?>>Approved</option>
                            <option value="failed" <?php echo ($filters['status'] ?? '') === 'failed' ? 'selected' : ''; ?>>Rejected</option>
                        </select>
                    </div>
                    <div class="col-6 col-sm-3 col-md-2">
                        <button type="submit" class="btn btn-primary w-100 py-2 font-outfit">
                            <i class="fa-solid fa-filter me-1"></i>Filter
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Logs Table -->
        <div class="card glass-card border-0 p-4 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle border-color">
                    <thead>
                        <tr class="text-muted" style="font-size: 0.85rem;">
                            <th>STUDENT INFO</th>
                            <th>MATRIC NUMBER</th>
                            <th>DEPARTMENT</th>
                            <th>TIMESTAMP</th>
                            <th>IP ADDRESS & CLIENT</th>
                            <th>SCORE</th>
                            <th>STATUS</th>
                            <th class="text-end">SNAP</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($logs)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-4 text-muted">No verification logs found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($logs as $log): ?>
                                <tr class="text-dark-theme-white" style="font-size: 0.9rem;">
                                    <td>
                                        <span class="d-block fw-semibold"><?php echo htmlspecialchars($log['full_name']); ?></span>
                                        <small class="text-muted"><?php echo htmlspecialchars($log['email']); ?></small>
                                    </td>
                                    <td class="font-outfit fw-medium"><?php echo htmlspecialchars($log['matric_number']); ?></td>
                                    <td><?php echo htmlspecialchars($log['department_name']); ?></td>
                                    <td class="font-outfit">
                                        <span class="d-block fw-semibold"><?php echo date('M j, Y', strtotime($log['date'])); ?></span>
                                        <small class="text-muted"><?php echo date('h:i A', strtotime($log['time'])); ?></small>
                                    </td>
                                    <td>
                                        <span class="d-block font-outfit fw-medium"><?php echo htmlspecialchars($log['ip_address']); ?></span>
                                        <small class="text-muted"><?php echo htmlspecialchars($log['device']); ?> &bull; <?php echo htmlspecialchars($log['browser']); ?></small>
                                    </td>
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
                                    <td class="text-end">
                                        <?php if (!empty($log['photo_path'])): ?>
                                            <button class="btn btn-outline-secondary btn-sm px-2.5 py-1 border-color" onclick="viewPhoto('<?php echo APP_URL . $log['photo_path']; ?>', '<?php echo htmlspecialchars($log['full_name']); ?>')">
                                                <i class="fa-solid fa-camera"></i>
                                            </button>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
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
</main>

<script>
    // Displays modal containing failure snap
    function viewPhoto(url, name) {
        Swal.fire({
            title: `Snapshot: ${name}`,
            imageUrl: url,
            imageWidth: 400,
            imageHeight: 300,
            imageAlt: 'Failed Verification Snap',
            confirmButtonColor: '#3085d6'
        });
    }
</script>

<style>
    .style-label {
        font-size: 0.8rem;
        margin-bottom: 0.35rem;
    }
</style>

<?php
require_once APP_PATH . '/Views/layout/footer.php';
?>
