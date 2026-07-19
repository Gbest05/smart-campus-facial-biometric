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
            <h4 class="font-outfit fw-bold m-0 text-dark-theme-white">Student Directory Management</h4>
        </div>
        <div class="d-flex align-items-center gap-2">
            <button class="btn btn-outline-secondary btn-sm px-2.5 py-2 rounded-3 hover-scale font-outfit text-dark-theme-white" data-bs-toggle="modal" data-bs-target="#importStudentsModal" title="Bulk Import">
                <i class="fa-solid fa-file-import"></i><span class="d-none d-sm-inline ms-1">Bulk Import</span>
            </button>
            <button class="btn btn-primary btn-sm px-2.5 py-2 rounded-3 hover-scale font-outfit" data-bs-toggle="modal" data-bs-target="#addStudentModal" title="Add Student">
                <i class="fa-solid fa-user-plus"></i><span class="d-none d-sm-inline ms-1">Add Student</span>
            </button>
        </div>
    </div>

    <!-- Main Container -->
    <div class="container-fluid p-0">
        
        <!-- Filter and Search Toolbar -->
        <div class="card glass-card border-0 p-3 shadow-sm mb-4">
            <div class="row g-2">
                <!-- Search bar -->
                <div class="col-12 col-md-4">
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-end-0 border-color text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
                        <input type="text" id="search-bar" class="form-control bg-transparent border-start-0 border-color text-dark-theme-white" placeholder="Search by name, matric, email..." onkeyup="loadStudents()">
                    </div>
                </div>
                <!-- Faculty filter -->
                <div class="col-6 col-sm-3 col-md-2">
                    <select id="filter-faculty" class="form-select bg-transparent border-color text-dark-theme-white" onchange="filterFacultyChange()">
                        <option value="">All Faculties</option>
                        <?php foreach ($faculties as $f): ?>
                            <option value="<?php echo $f['id']; ?>"><?php echo htmlspecialchars($f['code']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <!-- Department filter -->
                <div class="col-6 col-sm-3 col-md-2">
                    <select id="filter-dept" class="form-select bg-transparent border-color text-dark-theme-white" onchange="loadStudents()">
                        <option value="">All Departments</option>
                        <?php foreach ($departments as $d): ?>
                            <option value="<?php echo $d['id']; ?>" data-faculty="<?php echo $d['faculty_id']; ?>"><?php echo htmlspecialchars($d['code']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <!-- Level filter -->
                <div class="col-6 col-sm-3 col-md-2">
                    <select id="filter-level" class="form-select bg-transparent border-color text-dark-theme-white" onchange="loadStudents()">
                        <option value="">All Levels</option>
                        <option value="100">100 L</option>
                        <option value="200">200 L</option>
                        <option value="300">300 L</option>
                        <option value="400">400 L</option>
                        <option value="500">500 L</option>
                    </select>
                </div>
                <!-- Status filter -->
                <div class="col-6 col-sm-3 col-md-2">
                    <select id="filter-status" class="form-select bg-transparent border-color text-dark-theme-white" onchange="loadStudents()">
                        <option value="">All Statuses</option>
                        <option value="active">Active</option>
                        <option value="suspended">Suspended</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Student Data Grid -->
        <div class="card glass-card border-0 p-4 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle border-color">
                    <thead>
                        <tr class="text-muted" style="font-size: 0.85rem;">
                            <th>STUDENT INFO</th>
                            <th>MATRIC NUMBER</th>
                            <th>FACULTY / DEPT</th>
                            <th>LEVEL</th>
                            <th>BIOMETRICS</th>
                            <th>STATUS</th>
                            <th class="text-end">ACTIONS</th>
                        </tr>
                    </thead>
                    <tbody id="student-table-body">
                        <!-- Loaded dynamically via AJAX -->
                        <tr>
                            <td colspan="7" class="text-center py-4">
                                <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                                <span class="ms-2 text-muted">Retrieving records...</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</main>

<!-- Modal: Add Student -->
<div class="modal fade" id="addStudentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content glass-card border-0 p-3">
            <div class="modal-header border-0">
                <h5 class="modal-title font-outfit fw-bold text-dark-theme-white">Manually Add Student</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?php echo APP_URL; ?>/admin/students/add" method="POST" autocomplete="off">
                <?php echo CSRF::field(); ?>
                <div class="modal-body border-0 row g-3">
                    <div class="col-md-6">
                        <label class="form-label text-dark-theme-white">Full Name</label>
                        <input type="text" class="form-control bg-transparent border-color text-dark-theme-white" name="full_name" required placeholder="e.g. John Doe">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-dark-theme-white">Matric Number</label>
                        <input type="text" class="form-control bg-transparent border-color text-dark-theme-white" name="matric_number" required placeholder="e.g. CSC/2026/001">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-dark-theme-white">Email Address</label>
                        <input type="email" class="form-control bg-transparent border-color text-dark-theme-white" name="email" required placeholder="e.g. email@student.edu">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-dark-theme-white">Phone Number</label>
                        <input type="tel" class="form-control bg-transparent border-color text-dark-theme-white" name="phone_number" required placeholder="e.g. 08012345678">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-dark-theme-white">Faculty</label>
                        <select class="form-select bg-transparent border-color text-dark-theme-white" id="modal-add-fac" name="faculty_id" required onchange="filterModalDepts('add')">
                            <option value="">Select Faculty</option>
                            <?php foreach ($faculties as $f): ?>
                                <option value="<?php echo $f['id']; ?>"><?php echo htmlspecialchars($f['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-dark-theme-white">Department</label>
                        <select class="form-select bg-transparent border-color text-dark-theme-white" id="modal-add-dept" name="department_id" required disabled>
                            <option value="">Select Department</option>
                            <?php foreach ($departments as $d): ?>
                                <option value="<?php echo $d['id']; ?>" data-faculty="<?php echo $d['faculty_id']; ?>"><?php echo htmlspecialchars($d['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-dark-theme-white">Programme</label>
                        <input type="text" class="form-control bg-transparent border-color text-dark-theme-white" name="programme" required placeholder="e.g. B.Sc. Computer Science">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-dark-theme-white">Academic Level</label>
                        <select class="form-select bg-transparent border-color text-dark-theme-white" name="level" required>
                            <option value="100">100 Level</option>
                            <option value="200">200 Level</option>
                            <option value="300">300 Level</option>
                            <option value="400">400 Level</option>
                            <option value="500">500 Level</option>
                        </select>
                    </div>
                    <div class="col-md-12">
                        <label class="form-label text-dark-theme-white">Password</label>
                        <div class="input-group">
                            <span class="input-group-text bg-transparent border-end-0 border-color text-muted">
                                <i class="fa-solid fa-lock"></i>
                            </span>
                            <input type="password" class="form-control bg-transparent border-start-0 border-end-0 border-color text-dark-theme-white" name="password" required placeholder="Create temporary password">
                            <button class="btn btn-outline-secondary border-start-0 border-color password-toggle" type="button">
                                <i class="fa-solid fa-eye text-muted"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-4">Create Student</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Bulk Import Students -->
<div class="modal fade" id="importStudentsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content glass-card border-0 p-3">
            <div class="modal-header border-0">
                <h5 class="modal-title font-outfit fw-bold text-dark-theme-white">Bulk Student Import</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?php echo APP_URL; ?>/admin/students/import" method="POST" enctype="multipart/form-data">
                <?php echo CSRF::field(); ?>
                <div class="modal-body border-0">
                    <p class="text-muted small mb-4">
                        Upload a CSV file containing your student list. Make sure the headers map exactly to our template.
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
                            <a href="<?php echo APP_URL; ?>/public/templates/students_template.csv" class="btn btn-sm btn-outline-primary py-1 px-3 rounded-pill" download>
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

<!-- Modal: Edit Student -->
<div class="modal fade" id="editStudentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content glass-card border-0 p-3">
            <div class="modal-header border-0">
                <h5 class="modal-title font-outfit fw-bold text-dark-theme-white">Edit Student Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="edit-student-form" action="" method="POST" autocomplete="off">
                <?php echo CSRF::field(); ?>
                <div class="modal-body border-0 row g-3">
                    <div class="col-md-6">
                        <label class="form-label text-dark-theme-white">Full Name</label>
                        <input type="text" id="edit-name" class="form-control bg-transparent border-color text-dark-theme-white" name="full_name" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-dark-theme-white">Matric Number</label>
                        <input type="text" id="edit-matric" class="form-control bg-light-gray border-color text-muted" readonly disabled>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-dark-theme-white">Email Address</label>
                        <input type="email" id="edit-email" class="form-control bg-light-gray border-color text-muted" readonly disabled>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-dark-theme-white">Phone Number</label>
                        <input type="tel" id="edit-phone" class="form-control bg-transparent border-color text-dark-theme-white" name="phone_number" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-dark-theme-white">Faculty</label>
                        <select class="form-select bg-transparent border-color text-dark-theme-white" id="modal-edit-fac" name="faculty_id" required onchange="filterModalDepts('edit')">
                            <?php foreach ($faculties as $f): ?>
                                <option value="<?php echo $f['id']; ?>"><?php echo htmlspecialchars($f['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-dark-theme-white">Department</label>
                        <select class="form-select bg-transparent border-color text-dark-theme-white" id="modal-edit-dept" name="department_id" required>
                            <?php foreach ($departments as $d): ?>
                                <option value="<?php echo $d['id']; ?>" data-faculty="<?php echo $d['faculty_id']; ?>"><?php echo htmlspecialchars($d['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-dark-theme-white">Programme</label>
                        <input type="text" id="edit-programme" class="form-control bg-transparent border-color text-dark-theme-white" name="programme" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-dark-theme-white">Academic Level</label>
                        <select class="form-select bg-transparent border-color text-dark-theme-white font-outfit" id="edit-level" name="level" required>
                            <option value="100">100 Level</option>
                            <option value="200">200 Level</option>
                            <option value="300">300 Level</option>
                            <option value="400">400 Level</option>
                            <option value="500">500 Level</option>
                        </select>
                    </div>
                    <div class="col-md-12">
                        <label class="form-label text-dark-theme-white">New Password (leave blank to keep current)</label>
                        <div class="input-group">
                            <span class="input-group-text bg-transparent border-end-0 border-color text-muted">
                                <i class="fa-solid fa-lock"></i>
                            </span>
                            <input type="password" class="form-control bg-transparent border-start-0 border-end-0 border-color text-dark-theme-white" name="password" placeholder="Change password">
                            <button class="btn btn-outline-secondary border-start-0 border-color password-toggle" type="button">
                                <i class="fa-solid fa-eye text-muted"></i>
                            </button>
                        </div>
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
    let localStudents = [];

    document.addEventListener('DOMContentLoaded', function() {
        loadStudents();
    });

    // Fetches student list from PHP AJAX endpoint
    async function loadStudents() {
        const search = document.getElementById('search-bar').value;
        const facId = document.getElementById('filter-faculty').value;
        const deptId = document.getElementById('filter-dept').value;
        const level = document.getElementById('filter-level').value;
        const status = document.getElementById('filter-status').value;

        const url = `/admin/students?search=${encodeURIComponent(search)}&faculty_id=${facId}&department_id=${deptId}&level=${level}&status=${status}`;
        
        const response = await Api.get(url);
        const tbody = document.getElementById('student-table-body');
        
        if (response && response.success) {
            localStudents = response.students;
            renderStudentTable(response.students);
        } else {
            tbody.innerHTML = `<tr><td colspan="7" class="text-center text-danger">Failed to retrieve database records.</td></tr>`;
        }
    }

    function renderStudentTable(students) {
        const tbody = document.getElementById('student-table-body');
        tbody.innerHTML = '';

        if (students.length === 0) {
            tbody.innerHTML = `<tr><td colspan="7" class="text-center py-4 text-muted">No student profiles match filter options.</td></tr>`;
            return;
        }

        students.forEach(st => {
            const tr = document.createElement('tr');
            tr.className = 'text-dark-theme-white';
            tr.style.fontSize = '0.9rem';

            // Biometric badge
            const bioBadge = st.face_enrolled == 1 
                ? `<span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">Enrolled</span>`
                : `<span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill">Not Enrolled</span>`;

            // Status toggle label
            const statusBadge = st.status === 'active'
                ? `<span class="badge bg-success rounded-pill">Active</span>`
                : `<span class="badge bg-danger rounded-pill">Suspended</span>`;

            const statusBtnText = st.status === 'active' ? 'Suspend' : 'Activate';
            const statusBtnClass = st.status === 'active' ? 'btn-outline-warning' : 'btn-outline-success';

            tr.innerHTML = `
                <td>
                    <span class="d-block fw-semibold">${st.full_name}</span>
                    <small class="text-muted">${st.email}</small>
                </td>
                <td class="font-outfit fw-medium">${st.matric_number}</td>
                <td>
                    <span class="d-block text-uppercase">${st.faculty_name}</span>
                    <small class="text-muted">${st.department_name}</small>
                </td>
                <td class="font-outfit">${st.level} L</td>
                <td>${bioBadge}</td>
                <td id="status-badge-${st.id}">${statusBadge}</td>
                <td class="text-end">
                    <div class="d-inline-flex gap-1.5">
                        <button class="btn ${statusBtnClass} btn-xs" id="status-btn-${st.id}" onclick="toggleStatus(${st.id})">${statusBtnText}</button>
                        <button class="btn btn-outline-primary btn-xs" onclick="openEditModal(${st.id})">Edit</button>
                        <form action="${Api.appUrl()}/admin/students/delete/${st.user_id}" method="POST" onsubmit="return confirmDelete('${st.full_name}')" style="display:inline;">
                            <input type="hidden" name="csrf_token" value="${Api.csrfToken()}">
                            <button type="submit" class="btn btn-outline-danger btn-xs">Delete</button>
                        </form>
                    </div>
                </td>
            `;
            tbody.appendChild(tr);
        });
    }

    // Handles dynamic filtering of department dropdown depending on faculty choice
    function filterFacultyChange() {
        const facSelect = document.getElementById('filter-faculty');
        const deptSelect = document.getElementById('filter-dept');
        const selectedId = facSelect.value;

        deptSelect.value = "";

        const options = deptSelect.options;
        for (let i = 0; i < options.length; i++) {
            const opt = options[i];
            if (opt.value === "") continue;

            const facId = opt.getAttribute('data-faculty');
            if (!selectedId || facId === selectedId) {
                opt.classList.remove('d-none');
            } else {
                opt.classList.add('d-none');
            }
        }
        loadStudents();
    }

    // Modal forms department filter
    function filterModalDepts(action) {
        const facSelect = document.getElementById(`modal-${action}-fac`);
        const deptSelect = document.getElementById(`modal-${action}-dept`);
        const selectedId = facSelect.value;

        deptSelect.value = "";
        
        if (!selectedId) {
            deptSelect.disabled = true;
            return;
        }

        deptSelect.disabled = false;
        const options = deptSelect.options;
        for (let i = 0; i < options.length; i++) {
            const opt = options[i];
            if (opt.value === "") continue;

            const facId = opt.getAttribute('data-faculty');
            if (facId === selectedId) {
                opt.classList.remove('d-none');
            } else {
                opt.classList.add('d-none');
            }
        }
    }

    // Handles user suspend/activate toggle AJAX
    async function toggleStatus(userId) {
        const response = await Api.post(`/admin/students/toggle-status/${userId}`);
        if (response && response.success) {
            // Reload logs
            loadStudents();
            Swal.fire({
                icon: 'success',
                title: 'Status Updated',
                text: response.message,
                timer: 2000,
                showConfirmButton: false
            });
        }
    }

    // Opens edit modal and binds student attributes
    function openEditModal(profileId) {
        const student = localStudents.find(s => s.id == profileId);
        if (!student) return;

        document.getElementById('edit-student-form').action = Api.appUrl() + `/admin/students/edit/${student.id}`;
        document.getElementById('edit-name').value = student.full_name;
        document.getElementById('edit-matric').value = student.matric_number;
        document.getElementById('edit-email').value = student.email;
        document.getElementById('edit-phone').value = student.phone_number;
        document.getElementById('modal-edit-fac').value = student.faculty_id;
        
        // Filter department list and select correct one
        filterModalDepts('edit');
        document.getElementById('modal-edit-dept').value = student.department_id;
        document.getElementById('edit-programme').value = student.programme;
        document.getElementById('edit-level').value = student.level;

        const modal = new bootstrap.Modal(document.getElementById('editStudentModal'));
        modal.show();
    }

    function confirmDelete(name) {
        return confirm(`Are you sure you want to permanently delete student profile ${name}? This will erase all logs and biometric data.`);
    }
</script>

<style>
    .btn-xs {
        padding: 0.25rem 0.5rem;
        font-size: 0.75rem;
        border-radius: 4px;
    }
    .gap-1.5 {
        gap: 0.35rem;
    }
</style>

<?php
require_once APP_PATH . '/Views/layout/footer.php';
?>
