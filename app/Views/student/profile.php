<?php
require_once APP_PATH . '/Views/layout/header.php';
require_once APP_PATH . '/Views/layout/sidebar_student.php';
use App\Helpers\CSRF;
?>

<main class="main-content">
    <!-- Navbar Top -->
    <div class="navbar-top">
        <button class="btn d-md-none border-0 text-muted me-2" onclick="toggleSidebar()">
            <i class="fa-solid fa-bars fs-4"></i>
        </button>
        <h4 class="font-outfit fw-bold m-0 text-dark-theme-white">My Profile</h4>
    </div>

    <!-- Main Container -->
    <div class="container-fluid p-0">
        <div class="row">
            <div class="col-12 col-xl-10">
                
                <div class="card glass-card border-0 p-4 shadow-sm mb-4">
                    <h5 class="font-outfit fw-semibold mb-4 text-dark-theme-white">Update Academic Profile Details</h5>
                    
                    <form action="<?php echo APP_URL; ?>/student/profile/update" method="POST" autocomplete="off">
                        <?php echo CSRF::field(); ?>

                        <div class="row">
                            <!-- Full Name (read-only) -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label text-dark-theme-white">Full Name</label>
                                <input type="text" class="form-control bg-light-gray border-color text-muted font-outfit" value="<?php echo htmlspecialchars($profile['full_name']); ?>" name="full_name" required>
                            </div>

                            <!-- Matric (read-only) -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label text-dark-theme-white">Matric Number</label>
                                <input type="text" class="form-control bg-light-gray border-color text-muted font-outfit" value="<?php echo htmlspecialchars($profile['matric_number']); ?>" readonly disabled>
                            </div>

                            <!-- Email (read-only) -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label text-dark-theme-white">Email Address</label>
                                <input type="email" class="form-control bg-light-gray border-color text-muted" value="<?php echo htmlspecialchars($profile['email']); ?>" readonly disabled>
                            </div>

                            <!-- Phone -->
                            <div class="col-md-6 mb-3">
                                <label for="phone_number" class="form-label text-dark-theme-white">Phone Number</label>
                                <input type="tel" class="form-control bg-transparent border-color text-dark-theme-white font-outfit" id="phone_number" name="phone_number" value="<?php echo htmlspecialchars($profile['phone_number']); ?>" required>
                            </div>

                            <!-- Faculty -->
                            <div class="col-md-6 mb-3">
                                <label for="faculty_id" class="form-label text-dark-theme-white">Faculty</label>
                                <select class="form-select bg-transparent border-color text-dark-theme-white" id="faculty_id" name="faculty_id" required onchange="filterDepartments()">
                                    <?php foreach ($faculties as $f): ?>
                                        <option value="<?php echo $f['id']; ?>" class="text-dark" <?php echo $f['id'] == $profile['faculty_id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($f['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Department -->
                            <div class="col-md-6 mb-3">
                                <label for="department_id" class="form-label text-dark-theme-white">Department</label>
                                <select class="form-select bg-transparent border-color text-dark-theme-white" id="department_id" name="department_id" required>
                                    <?php foreach ($departments as $d): ?>
                                        <option value="<?php echo $d['id']; ?>" data-faculty="<?php echo $d['faculty_id']; ?>" class="text-dark" <?php echo $d['id'] == $profile['department_id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($d['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Programme -->
                            <div class="col-md-6 mb-3">
                                <label for="programme" class="form-label text-dark-theme-white">Programme of Study</label>
                                <input type="text" class="form-control bg-transparent border-color text-dark-theme-white" id="programme" name="programme" value="<?php echo htmlspecialchars($profile['programme']); ?>" required>
                            </div>

                            <!-- Level -->
                            <div class="col-md-6 mb-4">
                                <label for="level" class="form-label text-dark-theme-white">Academic Level</label>
                                <select class="form-select bg-transparent border-color text-dark-theme-white font-outfit" id="level" name="level" required>
                                    <option value="100" class="text-dark font-outfit" <?php echo $profile['level'] == '100' ? 'selected' : ''; ?>>100 Level</option>
                                    <option value="200" class="text-dark font-outfit" <?php echo $profile['level'] == '200' ? 'selected' : ''; ?>>200 Level</option>
                                    <option value="300" class="text-dark font-outfit" <?php echo $profile['level'] == '300' ? 'selected' : ''; ?>>300 Level</option>
                                    <option value="400" class="text-dark font-outfit" <?php echo $profile['level'] == '400' ? 'selected' : ''; ?>>400 Level</option>
                                    <option value="500" class="text-dark font-outfit" <?php echo $profile['level'] == '500' ? 'selected' : ''; ?>>500 Level</option>
                                </select>
                            </div>

                            <hr class="border-color my-4">

                            <!-- Password Update -->
                            <h6 class="font-outfit fw-semibold mb-3 text-dark-theme-white">Change Password (leave blank to keep current)</h6>
                            
                            <div class="col-md-6 mb-4">
                                <label for="password" class="form-label text-dark-theme-white">New Password</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-transparent border-end-0 border-color text-muted">
                                        <i class="fa-solid fa-lock"></i>
                                    </span>
                                    <input type="password" class="form-control bg-transparent border-start-0 border-end-0 border-color text-dark-theme-white" id="password" name="password" placeholder="Create password">
                                    <button class="btn btn-outline-secondary border-start-0 border-color password-toggle" type="button">
                                        <i class="fa-solid fa-eye text-muted"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="col-md-6 mb-4">
                                <label for="confirm_password" class="form-label text-dark-theme-white">Confirm New Password</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-transparent border-end-0 border-color text-muted">
                                        <i class="fa-solid fa-circle-check"></i>
                                    </span>
                                    <input type="password" class="form-control bg-transparent border-start-0 border-end-0 border-color text-dark-theme-white" id="confirm_password" placeholder="Confirm password">
                                    <button class="btn btn-outline-secondary border-start-0 border-color password-toggle" type="button">
                                        <i class="fa-solid fa-eye text-muted"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary px-4 py-2.5 rounded-3 fw-medium hover-scale font-outfit shadow-sm">
                            <i class="fa-solid fa-floppy-disk me-2"></i>Save Changes
                        </button>
                    </form>
                </div>

            </div>
        </div>
    </div>
</main>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        filterDepartments();
    });

    // Filters departments select box depending on selected faculty
    function filterDepartments() {
        const facultySelect = document.getElementById('faculty_id');
        const deptSelect = document.getElementById('department_id');
        const selectedFacultyId = facultySelect.value;
        const currentDeptId = "<?php echo $profile['department_id']; ?>";

        const options = deptSelect.options;
        let found = false;

        for (let i = 0; i < options.length; i++) {
            const opt = options[i];
            const facId = opt.getAttribute('data-faculty');
            
            if (facId === selectedFacultyId) {
                opt.classList.remove('d-none');
                if (opt.value == currentDeptId && !found) {
                    opt.selected = true;
                    found = true;
                }
            } else {
                opt.classList.add('d-none');
            }
        }
    }
</script>

<?php
require_once APP_PATH . '/Views/layout/footer.php';
?>
