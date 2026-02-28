<!-- Windows path: D:\xamp\htdocs\attendance-system\application\views\auth\teacher_login.php -->
    <div class="card-body">
        <h4 class="card-title text-center mb-4">Teacher Login</h4>
        
        <?php echo form_open('auth/teacher_login', ['class' => 'auth-form']); ?>
            <div class="mb-3">
                <label for="identity" class="form-label">Teacher ID (NIG) or Email</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-id-card"></i></span>
                    <input type="text" class="form-control" id="identity" name="identity" value="<?= set_value('identity') ?>" placeholder="Enter your NIG or email" required>
                </div>
                <?php echo form_error('identity', '<div class="text-danger small mt-1">', '</div>'); ?>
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
            
            <div class="mb-3 form-check">
                <input type="checkbox" class="form-check-input" id="remember" name="remember">
                <label class="form-check-label" for="remember">Remember me</label>
            </div>
            
            <div class="d-grid gap-2 mb-3">
                <button type="submit" class="btn btn-teacher-primary">
                    <i class="fas fa-sign-in-alt me-2"></i> Login
                </button>
            </div>
            
            <div class="text-center mb-3">
                <a href="<?= base_url('auth/forgot_password') ?>" class="text-decoration-none">Forgot your password?</a>
            </div>
        <?php echo form_close(); ?>
        
        <div class="divider">
            <span>OR</span>
        </div>
        
        <div class="text-center mt-3">
            <p>Don't have an account? <a href="<?= base_url('auth/register_teacher') ?>" class="text-decoration-none">Register now</a></p>
        </div>
        
        <div class="mt-4 text-center">
            <p><a href="<?= base_url('auth/login') ?>" class="text-decoration-none"><i class="fas fa-arrow-left me-1"></i> Back to Student Login</a></p>
        </div>
    </div>
</div>

<script>
// Password toggle functionality
document.querySelectorAll(".toggle-password").forEach(function(button) {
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
</script>