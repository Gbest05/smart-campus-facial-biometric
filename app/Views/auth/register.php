<?php
require_once APP_PATH . '/Views/layout/header.php';
use App\Helpers\CSRF;
?>

<div class="auth-bg">
    <div class="container my-5">
        <div class="row justify-content-center">
            <div class="col-12 col-sm-10 col-md-8 col-lg-7 col-xl-6">
                
                <!-- Logo & Brand Header -->
                <div class="text-center mb-3">
                    <a href="<?php echo APP_URL; ?>/" class="text-decoration-none d-inline-block hover-scale">
                        <div class="d-inline-flex align-items-center justify-content-center bg-primary text-white rounded-circle shadow-lg mb-2" style="width: 50px; height: 50px;">
                            <i class="fa-solid fa-graduation-cap fs-4"></i>
                        </div>
                    </a>
                    <h3 class="font-outfit fw-bold tracking-tight text-dark-theme-white m-0">
                        <a href="<?php echo APP_URL; ?>/" class="text-decoration-none text-dark-theme-white">Student Registration</a>
                    </h3>
                    <p class="text-muted small m-0">Enroll your biometrics to access campus portals</p>
                </div>

                <!-- Glassmorphism Card -->
                <div class="card glass-card border-0 p-4 p-sm-5">
                    <form action="<?php echo APP_URL; ?>/register" method="POST" autocomplete="off" onsubmit="return validatePasswords()">
                        <?php echo CSRF::field(); ?>

                        <div class="row">
                            <!-- Full Name -->
                            <div class="col-12 col-md-6 mb-3">
                                <label for="full_name" class="form-label text-dark-theme-white">Full Name</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-transparent border-end-0 border-color text-muted">
                                        <i class="fa-solid fa-user"></i>
                                    </span>
                                    <input type="text" class="form-control bg-transparent border-start-0 border-color text-dark-theme-white" id="full_name" name="full_name" required placeholder="John Doe">
                                </div>
                            </div>

                            <!-- Matric Number -->
                            <div class="col-12 col-md-6 mb-3">
                                <label for="matric_number" class="form-label text-dark-theme-white">Matric Number</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-transparent border-end-0 border-color text-muted">
                                        <i class="fa-solid fa-address-card"></i>
                                    </span>
                                    <input type="text" class="form-control bg-transparent border-start-0 border-color text-dark-theme-white" id="matric_number" name="matric_number" required placeholder="e.g. CSC/2026/001">
                                </div>
                            </div>

                            <!-- Email -->
                            <div class="col-12 col-md-6 mb-3">
                                <label for="email" class="form-label text-dark-theme-white">Email Address</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-transparent border-end-0 border-color text-muted">
                                        <i class="fa-solid fa-envelope"></i>
                                    </span>
                                    <input type="email" class="form-control bg-transparent border-start-0 border-color text-dark-theme-white" id="email" name="email" required placeholder="e.g. name@domain.com">
                                </div>
                            </div>

                            <!-- Phone -->
                            <div class="col-12 col-md-6 mb-3">
                                <label for="phone_number" class="form-label text-dark-theme-white">Phone Number</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-transparent border-end-0 border-color text-muted">
                                        <i class="fa-solid fa-phone"></i>
                                    </span>
                                    <input type="tel" class="form-control bg-transparent border-start-0 border-color text-dark-theme-white" id="phone_number" name="phone_number" required placeholder="e.g. 08012345678">
                                </div>
                            </div>

                            <!-- Faculty -->
                            <div class="col-12 col-md-6 mb-3">
                                <label for="faculty_id" class="form-label text-dark-theme-white">Faculty</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-transparent border-end-0 border-color text-muted">
                                        <i class="fa-solid fa-hotel"></i>
                                    </span>
                                    <select class="form-select bg-transparent border-start-0 border-color text-dark-theme-white" id="faculty_id" name="faculty_id" required onchange="filterDepartments()">
                                        <option value="" class="text-dark bg-transparent">Select Faculty</option>
                                        <?php foreach ($faculties as $f): ?>
                                            <option value="<?php echo $f['id']; ?>" class="text-dark"><?php echo htmlspecialchars($f['name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <!-- Department -->
                            <div class="col-12 col-md-6 mb-3">
                                <label for="department_id" class="form-label text-dark-theme-white">Department</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-transparent border-end-0 border-color text-muted">
                                        <i class="fa-solid fa-building"></i>
                                    </span>
                                    <select class="form-select bg-transparent border-start-0 border-color text-dark-theme-white" id="department_id" name="department_id" required disabled>
                                        <option value="" class="text-dark">Select Department</option>
                                        <?php foreach ($departments as $d): ?>
                                            <option value="<?php echo $d['id']; ?>" data-faculty="<?php echo $d['faculty_id']; ?>" class="text-dark d-none"><?php echo htmlspecialchars($d['name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <!-- Level -->
                            <div class="col-12 col-md-6 mb-4">
                                <label for="level" class="form-label text-dark-theme-white">Academic Level</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-transparent border-end-0 border-color text-muted">
                                        <i class="fa-solid fa-layer-group"></i>
                                    </span>
                                    <select class="form-select bg-transparent border-start-0 border-color text-dark-theme-white" id="level" name="level" required>
                                        <option value="" class="text-dark">Select Level</option>
                                        <option value="100" class="text-dark">100 Level</option>
                                        <option value="200" class="text-dark">200 Level</option>
                                        <option value="300" class="text-dark">300 Level</option>
                                        <option value="400" class="text-dark">400 Level</option>
                                        <option value="500" class="text-dark">500 Level</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Password -->
                            <div class="col-12 col-md-6 mb-4">
                                <label for="password" class="form-label text-dark-theme-white">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-transparent border-end-0 border-color text-muted">
                                        <i class="fa-solid fa-lock"></i>
                                    </span>
                                    <input type="password" class="form-control bg-transparent border-start-0 border-end-0 border-color text-dark-theme-white" id="password" name="password" required placeholder="Create password">
                                    <button class="btn btn-outline-secondary border-start-0 border-color password-toggle" type="button">
                                        <i class="fa-solid fa-eye text-muted"></i>
                                    </button>
                                </div>
                                <div class="form-text text-muted" style="font-size: 0.75rem;">Min. 6 chars, letters & numbers.</div>
                            </div>

                            <!-- Confirm Password -->
                            <div class="col-12 col-md-6 mb-4">
                                <label for="confirm_password" class="form-label text-dark-theme-white">Confirm Password</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-transparent border-end-0 border-color text-muted">
                                        <i class="fa-solid fa-circle-check"></i>
                                    </span>
                                    <input type="password" class="form-control bg-transparent border-start-0 border-end-0 border-color text-dark-theme-white" id="confirm_password" name="confirm_password" required placeholder="Re-enter password">
                                    <button class="btn btn-outline-secondary border-start-0 border-color password-toggle" type="button">
                                        <i class="fa-solid fa-eye text-muted"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2.5 rounded-3 fw-medium hover-scale font-outfit shadow-sm">
                            <i class="fa-solid fa-user-plus me-2"></i>Register Profile
                        </button>
                    </form>

                    <div class="text-center mt-4">
                        <span class="text-muted" style="font-size: 0.9rem;">Already have a profile? </span>
                        <a href="<?php echo APP_URL; ?>/login" class="text-primary text-decoration-none fw-semibold" style="font-size: 0.9rem;">Sign In</a>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
    // Filters departments select box depending on selected faculty
    function filterDepartments() {
        const facultySelect = document.getElementById('faculty_id');
        const deptSelect = document.getElementById('department_id');
        const selectedFacultyId = facultySelect.value;

        deptSelect.value = "";
        
        if (!selectedFacultyId) {
            deptSelect.disabled = true;
            return;
        }

        deptSelect.disabled = false;
        const options = deptSelect.options;

        for (let i = 0; i < options.length; i++) {
            const opt = options[i];
            if (opt.value === "") continue;

            const facId = opt.getAttribute('data-faculty');
            if (facId === selectedFacultyId) {
                opt.classList.remove('d-none');
            } else {
                opt.classList.add('d-none');
            }
        }
    }

    // Client-side password validation
    function validatePasswords() {
        const pass = document.getElementById('password').value;
        const conf = document.getElementById('confirm_password').value;

        if (pass !== conf) {
            Swal.fire({
                icon: 'error',
                title: 'Mismatch',
                text: 'Passwords do not match.',
                confirmButtonColor: '#dc3545'
            });
            return false;
        }
        return true;
    }
</script>

<?php
require_once APP_PATH . '/Views/layout/footer.php';
?>
