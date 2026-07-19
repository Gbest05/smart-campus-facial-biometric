<?php
require_once APP_PATH . '/Views/layout/header.php';
require_once APP_PATH . '/Views/layout/sidebar_admin.php';
use App\Helpers\CSRF;
?>

<main class="main-content">
    <div class="navbar-top d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center">
            <button class="btn d-md-none border-0 text-muted me-2" onclick="toggleSidebar()">
                <i class="fa-solid fa-bars fs-4"></i>
            </button>
            <h4 class="font-outfit fw-bold m-0 text-dark-theme-white">Academic Departments & Faculties</h4>
        </div>
        <button class="btn btn-outline-secondary btn-sm px-2.5 py-2 rounded-3 hover-scale font-outfit text-dark-theme-white animate-fade-in" data-bs-toggle="modal" data-bs-target="#importDeptsModal" title="Bulk Import">
            <i class="fa-solid fa-file-import"></i><span class="d-none d-sm-inline ms-1">Bulk Import</span>
        </button>
    </div>

    <!-- Main Container -->
    <div class="container-fluid p-0">
        
        <div class="row g-4">
            <!-- Left Column: Departments List and Create -->
            <div class="col-lg-7">
                <!-- Create Department Form -->
                <div class="card glass-card border-0 p-4 shadow-sm mb-4">
                    <h5 class="font-outfit fw-semibold mb-3 text-dark-theme-white">Add New Department</h5>
                    
                    <form action="<?php echo APP_URL; ?>/admin/departments/add" method="POST" autocomplete="off">
                        <?php echo CSRF::field(); ?>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label text-dark-theme-white">Department Name</label>
                                <input type="text" class="form-control bg-transparent border-color text-dark-theme-white" name="name" required placeholder="e.g. Computer Science">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label text-dark-theme-white">Dept Code</label>
                                <input type="text" class="form-control bg-transparent border-color text-dark-theme-white font-outfit" name="code" required placeholder="e.g. CSC">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label text-dark-theme-white">Faculty</label>
                                <select class="form-select bg-transparent border-color text-dark-theme-white" name="faculty_id" required>
                                    <option value="">Select...</option>
                                    <?php foreach ($faculties as $fac): ?>
                                        <option value="<?php echo $fac['id']; ?>"><?php echo htmlspecialchars($fac['code']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm px-4 py-2 mt-3 font-outfit hover-scale">
                            <i class="fa-solid fa-plus me-1"></i>Create Department
                        </button>
                    </form>
                </div>

                <!-- Departments Table -->
                <div class="card glass-card border-0 p-4 shadow-sm">
                    <h5 class="font-outfit fw-semibold mb-3 text-dark-theme-white">Departments Directory</h5>
                    
                    <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                        <table class="table table-hover align-middle border-color">
                            <thead>
                                <tr class="text-muted" style="font-size: 0.8rem;">
                                    <th>DEPARTMENT</th>
                                    <th>CODE</th>
                                    <th>FACULTY</th>
                                    <th class="text-end">ACTION</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($departments)): ?>
                                    <tr><td colspan="4" class="text-center text-muted">No departments configured.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($departments as $dept): ?>
                                        <tr class="text-dark-theme-white" style="font-size: 0.9rem;">
                                            <td class="fw-semibold"><?php echo htmlspecialchars($dept['name']); ?></td>
                                            <td class="font-outfit fw-medium"><?php echo htmlspecialchars($dept['code']); ?></td>
                                            <td><span class="badge bg-secondary font-outfit"><?php echo htmlspecialchars($dept['faculty_code']); ?></span></td>
                                            <td class="text-end">
                                                <button class="btn btn-outline-primary btn-xs me-1 font-outfit" 
                                                        onclick="openEditDeptModal(<?php echo $dept['id']; ?>, '<?php echo htmlspecialchars($dept['name'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($dept['code'], ENT_QUOTES); ?>', <?php echo $dept['faculty_id']; ?>)">
                                                    Edit
                                                </button>
                                                <form action="<?php echo APP_URL; ?>/admin/departments/delete/<?php echo $dept['id']; ?>" method="POST" onsubmit="return confirm('Delete department <?php echo htmlspecialchars($dept['code']); ?>? This cascades to all students in it!')" style="display:inline;">
                                                    <?php echo CSRF::field(); ?>
                                                    <button type="submit" class="btn btn-outline-danger btn-xs">Delete</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Right Column: Faculty Configuration CRUD -->
            <div class="col-lg-5">
                <!-- Add Faculty Form -->
                <div class="card glass-card border-0 p-4 shadow-sm mb-4">
                    <h5 class="font-outfit fw-semibold mb-3 text-dark-theme-white">Add New Faculty</h5>
                    
                    <form action="<?php echo APP_URL; ?>/admin/faculties/add" method="POST" autocomplete="off">
                        <?php echo CSRF::field(); ?>
                        <div class="row g-3">
                            <div class="col-sm-8">
                                <label class="form-label text-dark-theme-white">Faculty Name</label>
                                <input type="text" class="form-control bg-transparent border-color text-dark-theme-white" name="name" required placeholder="e.g. Science">
                            </div>
                            <div class="col-sm-4">
                                <label class="form-label text-dark-theme-white">Code</label>
                                <input type="text" class="form-control bg-transparent border-color text-dark-theme-white font-outfit" name="code" required placeholder="e.g. SCI">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm px-4 py-2 mt-3 font-outfit hover-scale">
                            <i class="fa-solid fa-plus me-1"></i>Create Faculty
                        </button>
                    </form>
                </div>

                <!-- Faculties Directory -->
                <div class="card glass-card border-0 p-4 shadow-sm">
                    <h5 class="font-outfit fw-semibold mb-3 text-dark-theme-white">Faculties Directory</h5>
                    
                    <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                        <table class="table table-hover align-middle border-color">
                            <thead>
                                <tr class="text-muted" style="font-size: 0.8rem;">
                                    <th>FACULTY</th>
                                    <th>CODE</th>
                                    <th class="text-end">ACTION</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($faculties)): ?>
                                    <tr><td colspan="3" class="text-center text-muted">No faculties configured.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($faculties as $fac): ?>
                                        <tr class="text-dark-theme-white" style="font-size: 0.9rem;">
                                            <td class="fw-semibold"><?php echo htmlspecialchars($fac['name']); ?></td>
                                            <td class="font-outfit fw-medium"><?php echo htmlspecialchars($fac['code']); ?></td>
                                            <td class="text-end">
                                                <button class="btn btn-outline-primary btn-xs me-1 font-outfit" 
                                                        onclick="openEditFacultyModal(<?php echo $fac['id']; ?>, '<?php echo htmlspecialchars($fac['name'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($fac['code'], ENT_QUOTES); ?>')">
                                                    Edit
                                                </button>
                                                <form action="<?php echo APP_URL; ?>/admin/faculties/delete/<?php echo $fac['id']; ?>" method="POST" onsubmit="return confirm('Delete faculty <?php echo htmlspecialchars($fac['code']); ?>? This cascades and deletes departments and student records!')" style="display:inline;">
                                                    <?php echo CSRF::field(); ?>
                                                    <button type="submit" class="btn btn-outline-danger btn-xs">Delete</button>
                                                </form>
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

<!-- Modal: Bulk Import Departments & Faculties -->
<div class="modal fade" id="importDeptsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content glass-card border-0 p-3">
            <div class="modal-header border-0">
                <h5 class="modal-title font-outfit fw-bold text-dark-theme-white">Bulk Faculties & Departments Import</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?php echo APP_URL; ?>/admin/departments/import" method="POST" enctype="multipart/form-data">
                <?php echo CSRF::field(); ?>
                <div class="modal-body border-0">
                    <p class="text-muted small mb-4">
                        Upload a CSV file containing your faculties and departments. If a faculty code doesn't exist, it will be automatically created first.
                    </p>
                    
                    <div class="mb-4">
                        <label class="form-label text-dark-theme-white small">Choose CSV File</label>
                        <input type="file" class="form-control bg-transparent border-color text-dark-theme-white" name="csv_file" accept=".csv" required>
                    </div>

                    <div class="bg-light-gray p-3 rounded-3 border border-color mb-2">
                        <div class="d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center gap-2">
                                <i class="fa-solid fa-file-csv fs-4 text-success"></i>
                                <div>
                                    <span class="d-block fw-semibold text-dark-theme-white" style="font-size: 0.85rem;">CSV Template Guide</span>
                                    <small class="text-muted font-outfit" style="font-size: 0.75rem;">Download standard structure</small>
                                </div>
                            </div>
                            <a href="<?php echo APP_URL; ?>/public/templates/faculties_departments_template.csv" class="btn btn-sm btn-outline-primary py-1 px-3 rounded-pill" download>
                                <i class="fa-solid fa-download me-1"></i>Download
                            </a>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-4">Start Import</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Edit Department -->
<div class="modal fade" id="editDeptModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content glass-card border-0 p-3">
            <div class="modal-header border-0">
                <h5 class="modal-title font-outfit fw-bold text-dark-theme-white">Edit Department</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="edit-dept-form" action="" method="POST" autocomplete="off">
                <?php echo CSRF::field(); ?>
                <div class="modal-body border-0 row g-3">
                    <div class="col-md-12">
                        <label class="form-label text-dark-theme-white">Department Name</label>
                        <input type="text" id="edit-dept-name" class="form-control bg-transparent border-color text-dark-theme-white" name="name" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-dark-theme-white">Dept Code</label>
                        <input type="text" id="edit-dept-code" class="form-control bg-transparent border-color text-dark-theme-white font-outfit" name="code" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-dark-theme-white">Faculty</label>
                        <select class="form-select bg-transparent border-color text-dark-theme-white" id="edit-dept-faculty" name="faculty_id" required>
                            <?php foreach ($faculties as $fac): ?>
                                <option value="<?php echo $fac['id']; ?>"><?php echo htmlspecialchars($fac['code']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-4">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Edit Faculty -->
<div class="modal fade" id="editFacultyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content glass-card border-0 p-3">
            <div class="modal-header border-0">
                <h5 class="modal-title font-outfit fw-bold text-dark-theme-white">Edit Faculty</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="edit-faculty-form" action="" method="POST" autocomplete="off">
                <?php echo CSRF::field(); ?>
                <div class="modal-body border-0 row g-3">
                    <div class="col-md-8">
                        <label class="form-label text-dark-theme-white">Faculty Name</label>
                        <input type="text" id="edit-fac-name" class="form-control bg-transparent border-color text-dark-theme-white" name="name" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label text-dark-theme-white">Code</label>
                        <input type="text" id="edit-fac-code" class="form-control bg-transparent border-color text-dark-theme-white font-outfit" name="code" required>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-4">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function openEditDeptModal(id, name, code, facultyId) {
        document.getElementById('edit-dept-form').action = '<?php echo APP_URL; ?>/admin/departments/edit/' + id;
        document.getElementById('edit-dept-name').value = name;
        document.getElementById('edit-dept-code').value = code;
        document.getElementById('edit-dept-faculty').value = facultyId;
        
        const modal = new bootstrap.Modal(document.getElementById('editDeptModal'));
        modal.show();
    }

    function openEditFacultyModal(id, name, code) {
        document.getElementById('edit-faculty-form').action = '<?php echo APP_URL; ?>/admin/faculties/edit/' + id;
        document.getElementById('edit-fac-name').value = name;
        document.getElementById('edit-fac-code').value = code;
        
        const modal = new bootstrap.Modal(document.getElementById('editFacultyModal'));
        modal.show();
    }
</script>

<style>
    .btn-xs {
        padding: 0.25rem 0.5rem;
        font-size: 0.75rem;
        border-radius: 4px;
    }
</style>

<?php
require_once APP_PATH . '/Views/layout/footer.php';
?>
