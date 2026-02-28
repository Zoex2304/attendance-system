<!-- Windows path: D:\xamp\htdocs\attendance-system\application\views\student\profile\change_password.php -->
<div class="row justify-content-center">
    <div class="col-lg-8 col-md-10">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Change Password</h5>
            </div>
            <div class="card-body">
                <div class="alert alert-info mb-4">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-info-circle me-3 fa-lg"></i>
                        <div>
                            <strong>Password Requirements:</strong>
                            <ul class="mb-0 mt-1">
                                <li>Minimum 8 characters</li>
                                <li>Include at least one uppercase letter</li>
                                <li>Include at least one number</li>
                                <li>Include at least one special character</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <?= form_open(current_url(), ['class' => 'needs-validation', 'novalidate' => true]) ?>
                
                <div class="mb-3">
                    <label for="current_password" class="form-label">Current Password <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <input type="password" class="form-control <?= form_error('current_password') ? 'is-invalid' : '' ?>" id="current_password" name="current_password" required>
                        <button class="btn btn-outline-secondary password-toggle" type="button" tabindex="-1">
                            <i class="fas fa-eye"></i>
                        </button>
                        <div class="invalid-feedback"><?= form_error('current_password') ?: 'Please enter your current password.' ?></div>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="new_password" class="form-label">New Password <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <input type="password" class="form-control <?= form_error('new_password') ? 'is-invalid' : '' ?>" id="new_password" name="new_password" required>
                        <button class="btn btn-outline-secondary password-toggle" type="button" tabindex="-1">
                            <i class="fas fa-eye"></i>
                        </button>
                        <div class="invalid-feedback"><?= form_error('new_password') ?: 'Please enter your new password.' ?></div>
                    </div>
                </div>
                
                <div class="mb-4">
                    <label for="confirm_password" class="form-label">Confirm New Password <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <input type="password" class="form-control <?= form_error('confirm_password') ? 'is-invalid' : '' ?>" id="confirm_password" name="confirm_password" required>
                        <button class="btn btn-outline-secondary password-toggle" type="button" tabindex="-1">
                            <i class="fas fa-eye"></i>
                        </button>
                        <div class="invalid-feedback"><?= form_error('confirm_password') ?: 'Please confirm your new password.' ?></div>
                    </div>
                </div>
                
                <div class="password-strength mb-4 d-none">
                    <label class="form-label">Password Strength</label>
                    <div class="progress mb-2">
                        <div class="progress-bar" role="progressbar" style="width: 0%" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                    <div class="password-feedback text-muted small">Start typing to see password strength</div>
                </div>

                <div class="d-flex justify-content-between">
                    <a href="<?= base_url('student/profile') ?>" class="btn btn-outline-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">Change Password</button>
                </div>

                <?= form_close() ?>
            </div>
        </div>
    </div>
</div>

<!-- Password toggle and strength validation scripts -->

<script>
// Password toggle functionality
document.querySelectorAll(".password-toggle").forEach(function(button) {
    button.addEventListener("click", function() {
        const input = this.previousElementSibling;
        const icon = this.querySelector("i");
        
        if (input.type === "password") {
            input.type = "text";
            icon.classList.remove("fa-eye");
            icon.classList.add("fa-eye-slash");
        } else {
            input.type = "password";
            icon.classList.remove("fa-eye-slash");
            icon.classList.add("fa-eye");
        }
    });
});

// Password match validation
document.getElementById("confirm_password").addEventListener("input", function() {
    const newPassword = document.getElementById("new_password").value;
    if (this.value !== newPassword) {
        this.setCustomValidity("Passwords do not match");
    } else {
        this.setCustomValidity("");
    }
});

// Password strength meter (basic implementation)
document.getElementById("new_password").addEventListener("input", function() {
    const passwordStrength = document.querySelector(".password-strength");
    const progressBar = passwordStrength.querySelector(".progress-bar");
    const feedback = passwordStrength.querySelector(".password-feedback");
    
    // Show the strength meter
    passwordStrength.classList.remove("d-none");
    
    // Calculate strength
    const password = this.value;
    let strength = 0;
    
    // Length check
    if (password.length >= 8) strength += 25;
    
    // Character type checks
    if (/[A-Z]/.test(password)) strength += 25; // Uppercase
    if (/[0-9]/.test(password)) strength += 25; // Numbers
    if (/[^A-Za-z0-9]/.test(password)) strength += 25; // Special characters
    
    // Update progress bar
    progressBar.style.width = strength + "%";
    progressBar.setAttribute("aria-valuenow", strength);
    
    // Update color
    if (strength < 25) {
        progressBar.className = "progress-bar bg-danger";
        feedback.textContent = "Very weak password";
    } else if (strength < 50) {
        progressBar.className = "progress-bar bg-warning";
        feedback.textContent = "Weak password";
    } else if (strength < 75) {
        progressBar.className = "progress-bar bg-info";
        feedback.textContent = "Moderate password";
    } else {
        progressBar.className = "progress-bar bg-success";
        feedback.textContent = "Strong password";
    }
});
</script>
