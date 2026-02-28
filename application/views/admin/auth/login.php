<!-- Windows path: D:\xamp\htdocs\attendance-system\application\views\admin\auth\login.php -->
    <div class="card-body">
        <div class="text-center mb-4">
            <h4 class="card-title">Administrator Login</h4>
            <p class="text-muted">Enter your credentials to access the admin dashboard</p>
        </div>
        
        <?php echo form_open('admin/login', ['class' => 'auth-form']); ?>
            <div class="mb-3">
                <label for="email" class="form-label">Email Address</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                    <input type="email" class="form-control" id="email" name="email" value="<?= set_value('email') ?>" placeholder="Enter your email" required>
                </div>
                <?php echo form_error('email', '<div class="text-danger small mt-1">', '</div>'); ?>
            </div>
            
            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                    <input type="password" class="form-control" id="password" name="password" placeholder="Enter your password" required>
                    <button class="btn btn-outline-secondary toggle-password" type="button">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
                <?php echo form_error('password', '<div class="text-danger small mt-1">', '</div>'); ?>
            </div>
            
            <div class="mb-4 form-check">
                <input type="checkbox" class="form-check-input" id="remember" name="remember">
                <label class="form-check-label" for="remember">Remember me</label>
            </div>
            
            <div class="d-grid gap-2 mb-3">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-sign-in-alt me-2"></i> Login as Administrator
                </button>
            </div>
            
            <div class="text-center mb-3">
                <a href="<?= base_url('auth/forgot_password') ?>" class="text-decoration-none">Forgot your password?</a>
            </div>
            
            <div class="text-center mt-4">
                <p class="mb-0">Not an administrator? Login as:</p>
                <div class="mt-2">
                    <a href="<?= base_url('login') ?>" class="btn btn-sm btn-outline-secondary me-2">
                        <i class="fas fa-user-graduate me-1"></i> Student
                    </a>
                    <a href="<?= base_url('login') ?>" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-chalkboard-teacher me-1"></i> Teacher
                    </a>
                </div>
            </div>
        <?php echo form_close(); ?>
    </div>
</div>

<style>
.admin-auth-card {
    max-width: 450px;
    margin: 0 auto;
    border: none;
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
}

.admin-auth-card .card-title {
    font-size: 1.5rem;
    font-weight: 700;
    color: #3a3a3a;
}

.admin-auth-card .input-group-text {
    background-color: #f8f9fa;
    border-right: none;
}

.admin-auth-card .form-control {
    border-left: none;
}

.admin-auth-card .toggle-password {
    border-left: none;
}

.admin-auth-card .btn-primary {
    background-color: #4e73df;
    border-color: #4e73df;
    font-weight: 600;
    padding: 0.5rem 1.25rem;
}

.admin-auth-card .btn-primary:hover {
    background-color: #2e59d9;
    border-color: #2e59d9;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Password toggle functionality
    const togglePasswordButton = document.querySelector('.toggle-password');
    if (togglePasswordButton) {
        togglePasswordButton.addEventListener('click', function() {
            const passwordInput = document.getElementById('password');
            const icon = this.querySelector('i');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });
    }
});
</script>