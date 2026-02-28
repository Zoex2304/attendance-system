<!-- Windows path: D:\xamp\htdocs\attendance-system\application\views\admin\admins\edit.php -->
    <div class="card">
        <div class="card-header">
            <h5 class="card-title">Edit Admin User</h5>
        </div>
        <div class="card-body">
            <?php if (validation_errors()): ?>
                <div class="alert alert-danger">
                    <?= validation_errors() ?>
                </div>
            <?php endif; ?>

            <?= form_open('admin/admins/edit/' . $admin->id, ['class' => 'admin-edit-form']) ?>
                <div class="row">
                    <!-- Account Information -->
                    <div class="col-md-6">
                        <h4 class="mb-3">Account Information</h4>
                        
                        <div class="mb-3">
                            <label for="username" class="form-label">Username</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-user"></i></span>
                                <input type="text" class="form-control" id="username" name="username" 
                                    value="<?= set_value('username', $admin->user->username) ?>" required>
                            </div>
                            <div class="form-text">Username must be at least 4 characters long.</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                <input type="email" class="form-control" id="email" name="email" 
                                    value="<?= set_value('email', $admin->user->email) ?>" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                <input type="password" class="form-control" id="password" name="password" 
                                    placeholder="Leave blank to keep current password">
                                <button type="button" class="btn btn-outline-secondary password-toggle" tabindex="-1">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <div class="form-text">Password must be at least 8 characters long.</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">Confirm Password</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                                    placeholder="Confirm new password">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input type="checkbox" class="form-check-input" id="is_active" name="is_active" 
                                    value="1" <?= $admin->user->is_active ? 'checked' : '' ?> 
                                    <?= $admin->user_id == $user->id ? 'disabled' : '' ?>>
                                <label class="form-check-label" for="is_active">Active Account</label>
                            </div>
                            <?php if ($admin->user_id == $user->id): ?>
                                <div class="form-text text-info">You cannot deactivate your own account.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Profile Information -->
                    <div class="col-md-6">
                        <h4 class="mb-3">Profile Information</h4>
                        
                        <div class="mb-3">
                            <label for="full_name" class="form-label">Full Name</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-id-card"></i></span>
                                <input type="text" class="form-control" id="full_name" name="full_name" 
                                    value="<?= set_value('full_name', $admin->full_name) ?>" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="position" class="form-label">Position</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-briefcase"></i></span>
                                <select class="form-select" id="position" name="position" required
                                    <?= $admin->position === 'Super Admin' && $admin->user_id !== $user->id ? 'disabled' : '' ?>>
                                    <?php foreach ($positions as $key => $value): ?>
                                        <option value="<?= $key ?>" <?= $admin->position === $key ? 'selected' : '' ?>><?= $value ?></option>
                                    <?php endforeach; ?>
                                    <?php if ($admin->position === 'Super Admin' && !in_array('Super Admin', array_keys($positions))): ?>
                                        <option value="Super Admin" selected>Super Admin</option>
                                    <?php endif; ?>
                                </select>
                            </div>
                            <?php if ($admin->position === 'Super Admin' && $admin->user_id !== $user->id): ?>
                                <div class="form-text text-info">Only a Super Admin can modify another Super Admin's position.</div>
                                <input type="hidden" name="position" value="Super Admin">
                            <?php endif; ?>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Profile Photo</label>
                            <div class="d-flex align-items-center">
                                <div class="avatar-md me-3 bg-primary rounded-circle d-flex align-items-center justify-content-center">
                                    <span class="text-white h3 m-0">
                                        <?= strtoupper(substr($admin->full_name, 0, 1)) ?>
                                    </span>
                                </div>
                                <button type="button" class="btn btn-outline-primary" disabled>
                                    <i class="fas fa-upload me-1"></i> Upload Photo
                                </button>
                            </div>
                            <div class="form-text">Profile photo upload functionality coming soon.</div>
                        </div>
                    </div>
                </div>
                
                <hr class="my-4">
                
                <div class="d-flex justify-content-between">
                    <a href="<?= base_url('admin/admins/view/' . $admin->id) ?>" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-1"></i> Back
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i> Save Changes
                    </button>
                </div>
            <?= form_close() ?>
        </div>
    </div>
</div>

<!-- Page specific styles -->
<?php
$header_scripts = '
<style>
    .avatar-md {
        width: 4rem;
        height: 4rem;
    }
</style>
';

$footer_scripts = '
<script>
    document.addEventListener("DOMContentLoaded", function() {
        // Initialize password toggle
        const toggleButtons = document.querySelectorAll(".password-toggle");
        
        toggleButtons.forEach(button => {
            button.addEventListener("click", function() {
                const passwordInput = this.previousElementSibling;
                const icon = this.querySelector("i");
                
                if (passwordInput.type === "password") {
                    passwordInput.type = "text";
                    icon.classList.remove("fa-eye");
                    icon.classList.add("fa-eye-slash");
                } else {
                    passwordInput.type = "password";
                    icon.classList.remove("fa-eye-slash");
                    icon.classList.add("fa-eye");
                }
            });
        });
        
        // Form validation
        const form = document.querySelector(".admin-edit-form");
        
        form.addEventListener("submit", function(e) {
            const password = document.getElementById("password").value;
            const confirmPassword = document.getElementById("confirm_password").value;
            
            if (password && password.length < 8) {
                e.preventDefault();
                alert("Password must be at least 8 characters long.");
                return;
            }
            
            if (password && password !== confirmPassword) {
                e.preventDefault();
                alert("Passwords do not match.");
                return;
            }
        });
    });
</script>
';
?>